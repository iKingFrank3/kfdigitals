<?php
/**
 * Post-Payment Signup Page
 * Allows customers to create their account after successful payment
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../assets/php/config.php';

$error = '';
$success = false;
$signupData = null;

// Get token from URL
$token = $_GET['token'] ?? '';

if (empty($token)) {
    $error = 'Invalid signup link. Please check your email for the correct link.';
} else {
    // Verify token
    $stmt = $connection->prepare("
        SELECT ps.*, l.phone, l.address, l.website
        FROM paid_signups ps
        LEFT JOIN leads l ON ps.lead_id = l.id
        WHERE ps.signup_token = ? AND ps.is_used = 0 AND ps.expires_at > NOW()
    ");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows === 0) {
        $error = 'This signup link has expired or already been used. Please contact support.';
    } else {
        $stmt->bind_result(
            $id, $lead_id, $signup_token, $email, $business_name, $template_type, 
            $care_plan, $amount_paid, $stripe_session_id, $is_used, $expires_at, 
            $created_at, $used_at, $phone, $address, $website
        );
        $stmt->fetch();
        $signupData = [
            'id' => $id,
            'lead_id' => $lead_id,
            'email' => $email,
            'business_name' => $business_name,
            'template_type' => $template_type,
            'care_plan' => $care_plan,
            'amount_paid' => $amount_paid,
            'phone' => $phone,
            'address' => $address,
            'website' => $website
        ];
    }
    $stmt->close();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $signupData) {
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $customUsername = trim($_POST['custom_username'] ?? '');
    
    if (empty($password) || strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (empty($firstName)) {
        $error = 'First name is required.';
    } elseif ($customUsername && !preg_match('/^[a-z0-9_-]+$/', $customUsername)) {
        $error = 'Username can only contain lowercase letters, numbers, hyphens, and underscores.';
    } else {
        // Check if email already exists as user
        $stmt = $connection->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $signupData['email']);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $error = 'An account with this email already exists. Please login instead.';
        } else {
            $stmt->close();
            
            // Create user account with custom or auto-generated username
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            if ($customUsername) {
                // Check if custom username is available
                $stmt = $connection->prepare("SELECT id FROM users WHERE username = ?");
                $stmt->bind_param("s", $customUsername);
                $stmt->execute();
                $stmt->store_result();
                if ($stmt->num_rows > 0) {
                    $error = 'This username is already taken. Please choose another.';
                    $stmt->close();
                } else {
                    $stmt->close();
                    $username = $customUsername;
                }
            } else {
                // Auto-generate username from business name
                $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $signupData['business_name']));
                $username = preg_replace('/_+/', '_', $username); // Remove duplicate underscores
                $username = trim($username, '_');
                $username = substr($username, 0, 20);
                
                // Ensure uniqueness
                $baseUsername = $username;
                $counter = 1;
                while (true) {
                    $stmt = $connection->prepare("SELECT id FROM users WHERE username = ?");
                    $stmt->bind_param("s", $username);
                    $stmt->execute();
                    $stmt->store_result();
                    if ($stmt->num_rows === 0) {
                        $stmt->close();
                        break;
                    }
                    $stmt->close();
                    $username = $baseUsername . '_' . $counter++;
                }
            }
            
            $stmt = $connection->prepare("
                INSERT INTO users (username, email, password, first_name, last_name, role, created_at)
                VALUES (?, ?, ?, ?, ?, 'user', NOW())
            ");
            $stmt->bind_param("sssss", $username, $signupData['email'], $hashedPassword, $firstName, $lastName);
            
            if ($stmt->execute()) {
                $userId = $connection->insert_id;
                $stmt->close();
                
                // Mark signup token as used
                $stmt = $connection->prepare("UPDATE paid_signups SET is_used = 1, used_at = NOW() WHERE id = ?");
                $stmt->bind_param("i", $signupData['id']);
                $stmt->execute();
                $stmt->close();
                
                // Update lead status to 'won'
                $stmt = $connection->prepare("UPDATE leads SET lead_status = 'won' WHERE id = ?");
                $stmt->bind_param("i", $signupData['lead_id']);
                $stmt->execute();
                $stmt->close();
                
                // Create user_template entry from prospect_preview if exists
                $stmt = $connection->prepare("
                    SELECT template_id, preview_content 
                    FROM prospect_previews 
                    WHERE prospect_id = ? AND is_active = 1
                    ORDER BY created_at DESC LIMIT 1
                ");
                $stmt->bind_param("i", $signupData['lead_id']);
                $stmt->execute();
                $stmt->store_result();
                
                if ($stmt->num_rows > 0) {
                    $stmt->bind_result($templateId, $previewContent);
                    $stmt->fetch();
                    $stmt->close();
                    
                    // Create user template
                    $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '-', $signupData['business_name']));
                    $stmt = $connection->prepare("
                        INSERT INTO user_templates (user_id, template_id, slug, content, status, created_at)
                        VALUES (?, ?, ?, ?, 'draft', NOW())
                    ");
                    $stmt->bind_param("iiss", $userId, $templateId, $slug, $previewContent);
                    $stmt->execute();
                    $stmt->close();
                }
                
                $success = true;
                
                // Auto-login the user
                $_SESSION['user'] = [
                    'id' => $userId,
                    'username' => $username,
                    'email' => $signupData['email'],
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'role' => 'user'
                ];
            } else {
                $error = 'Failed to create account. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Your Signup | KF Digitals</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'surface': { 800: '#1a1a2e', 900: '#0f0f1a' },
                        'brand': { 400: '#818cf8', 500: '#6366f1', 600: '#4f46e5' }
                    }
                }
            }
        }
    </script>
    <style>
        body { background: linear-gradient(135deg, #0f0f1a 0%, #1a1a2e 100%); }
        .glass { background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); }
        .gradient-accent { background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); }
    </style>
</head>
<body class="min-h-screen text-white flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Logo -->
        <div class="text-center mb-8">
            <a href="/" class="inline-flex items-center gap-2 text-2xl font-bold">
                <div class="w-10 h-10 rounded-xl gradient-accent flex items-center justify-center">
                    <i class="fas fa-bolt text-white"></i>
                </div>
                <span>KF Digitals</span>
            </a>
        </div>

        <?php if ($success): ?>
        <!-- Success State -->
        <div class="glass rounded-2xl p-8 text-center">
            <div class="w-16 h-16 rounded-full bg-green-500/20 flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-check text-3xl text-green-400"></i>
            </div>
            <h1 class="text-2xl font-bold mb-2">Welcome to KF Digitals!</h1>
            <p class="text-gray-400 mb-6">Your account has been created successfully. You can now access your dashboard.</p>
            <a href="https://kfdigitals.com/account" class="block w-full py-3 rounded-xl gradient-accent text-white font-semibold hover:opacity-90 transition-opacity text-center">
                <i class="fas fa-arrow-right mr-2"></i>Go to Dashboard
            </a>
        </div>

        <?php elseif ($error && !$signupData): ?>
        <!-- Error State -->
        <div class="glass rounded-2xl p-8 text-center">
            <div class="w-16 h-16 rounded-full bg-red-500/20 flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-exclamation-triangle text-3xl text-red-400"></i>
            </div>
            <h1 class="text-2xl font-bold mb-2">Signup Link Invalid</h1>
            <p class="text-gray-400 mb-6"><?= htmlspecialchars($error) ?></p>
            <a href="/" class="block w-full py-3 rounded-xl border border-white/20 text-gray-300 font-medium hover:bg-white/5 transition-colors text-center">
                <i class="fas fa-home mr-2"></i>Return Home
            </a>
        </div>

        <?php else: ?>
        <!-- Signup Form -->
        <div class="glass rounded-2xl p-8">
            <div class="text-center mb-6">
                <h1 class="text-2xl font-bold mb-2">Complete Your Signup</h1>
                <p class="text-gray-400">Create your account to access your website dashboard</p>
            </div>

            <?php if ($error): ?>
            <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/30 text-red-300 text-sm">
                <i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <!-- Order Summary -->
            <div class="mb-6 p-4 rounded-xl bg-brand-500/10 border border-brand-500/30">
                <h3 class="text-sm font-semibold text-brand-400 mb-3"><i class="fas fa-receipt mr-2"></i>Your Order</h3>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-400">Business:</span>
                        <span class="font-medium"><?= htmlspecialchars($signupData['business_name']) ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Template:</span>
                        <span class="font-medium"><?= htmlspecialchars(ucfirst(str_replace('-', ' ', $signupData['template_type']))) ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Care Plan:</span>
                        <span class="font-medium"><?= htmlspecialchars(ucfirst($signupData['care_plan'])) ?></span>
                    </div>
                    <div class="flex justify-between pt-2 border-t border-white/10">
                        <span class="text-gray-400">Amount Paid:</span>
                        <span class="font-bold text-green-400">$<?= number_format($signupData['amount_paid'], 2) ?></span>
                    </div>
                </div>
            </div>

            <form method="POST" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-400 mb-1">First Name</label>
                        <input type="text" name="first_name" required class="w-full px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="John">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-400 mb-1">Last Name</label>
                        <input type="text" name="last_name" class="w-full px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Smith">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-400 mb-1">Username <span class="text-gray-500">(optional)</span></label>
                    <div class="flex items-center">
                        <span class="px-3 py-3 bg-white/5 border border-r-0 border-white/10 rounded-l-xl text-gray-500 text-sm">sales.kfdigitals.com/</span>
                        <input type="text" name="custom_username" pattern="[a-z0-9_-]+" class="flex-1 px-4 py-3 bg-white/5 border border-white/10 rounded-r-xl text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="your-business-name">
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Leave blank to auto-generate from your business name. Lowercase letters, numbers, hyphens only.</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-400 mb-1">Email</label>
                    <input type="email" value="<?= htmlspecialchars($signupData['email']) ?>" disabled class="w-full px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-gray-400 cursor-not-allowed">
                    <p class="text-xs text-gray-500 mt-1">This is the email from your purchase</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-400 mb-1">Password</label>
                    <input type="password" name="password" required minlength="8" class="w-full px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Min 8 characters">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-400 mb-1">Confirm Password</label>
                    <input type="password" name="confirm_password" required class="w-full px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:border-brand-500" placeholder="Confirm your password">
                </div>

                <button type="submit" class="w-full py-3 rounded-xl gradient-accent text-white font-semibold hover:opacity-90 transition-opacity">
                    <i class="fas fa-user-plus mr-2"></i>Create Account
                </button>
            </form>

            <p class="text-center text-gray-500 text-sm mt-6">
                Already have an account? <a href="https://kfdigitals.com/login.php" class="text-brand-400 hover:underline">Login here</a>
            </p>
        </div>
        <?php endif; ?>

        <p class="text-center text-gray-500 text-xs mt-6">
            &copy; <?= date('Y') ?> KF Digitals. All rights reserved.
        </p>
    </div>
</body>
</html>
