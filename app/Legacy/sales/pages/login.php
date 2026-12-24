<?php
/**
 * Sales Portal - Prospect Login Handler
 * Login using Username + Created Date (from prospects table)
 * 
 * Also checks for incomplete signups (paid but not completed account setup)
 */

require_once __DIR__ . '/../assets/php/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /');
    exit;
}

$username = trim($_POST['username'] ?? '');
$created_date = $_POST['contact_date'] ?? ''; // Form field still named contact_date for backwards compat

if (empty($username) || empty($created_date)) {
    header('Location: /?error=' . urlencode('Please fill in all fields'));
    exit;
}

// Connect to database
$connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($connection->connect_error) {
    header('Location: /?error=' . urlencode('Service temporarily unavailable'));
    exit;
}
$connection->set_charset(DB_CHARSET);

// Look up prospect by prospects.username and prospect_previews.created_at date
// prospect_previews.prospect_id now references prospects.id
$stmt = $connection->prepare("
    SELECT p.id as prospect_id, p.leads_id, p.username, pp.created_at,
           l.business_name, l.email, l.phone, l.lead_status
    FROM prospects p
    JOIN leads l ON p.leads_id = l.id
    JOIN prospect_previews pp ON pp.prospect_id = p.id AND pp.is_active = 1
    WHERE LOWER(p.username) = LOWER(?) AND DATE(pp.created_at) = ?
    LIMIT 1
");
$stmt->bind_param("ss", $username, $created_date);
$stmt->execute();
$stmt->store_result();
$stmt->bind_result($p_id, $leads_id, $p_username, $p_created_at, $business_name, $email, $phone, $lead_status);
$prospect = null;
if ($stmt->fetch()) {
    $prospect = [
        'id' => $p_id,
        'leads_id' => $leads_id,
        'username' => $p_username,
        'created_at' => $p_created_at,
        'business_name' => $business_name,
        'email' => $email,
        'phone' => $phone,
        'lead_status' => $lead_status
    ];
}
$stmt->close();

if (!$prospect) {
    $connection->close();
    header('Location: /?error=' . urlencode('No matching record found. Please check your username and date.'));
    exit;
}

// Check if this prospect has an incomplete signup (paid but not finished account setup)
$stmt = $connection->prepare("
    SELECT ps.id, ps.signup_token, ps.email, ps.token_expires
    FROM paid_signups ps
    WHERE ps.lead_id = ? AND ps.completed = 0
    ORDER BY ps.created_at DESC
    LIMIT 1
");
$stmt->bind_param("i", $prospect['leads_id']);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->bind_result($ps_id, $ps_token, $ps_email, $ps_expires);
    $stmt->fetch();
    $stmt->close();
    
    // Check if token is expired
    $isExpired = strtotime($ps_expires) < time();
    
    if ($isExpired) {
        // Generate new token and send new email
        $newToken = bin2hex(random_bytes(32));
        $newExpires = date('Y-m-d H:i:s', strtotime('+7 days'));
        
        $stmt = $connection->prepare("UPDATE paid_signups SET signup_token = ?, token_expires = ? WHERE id = ?");
        $stmt->bind_param("ssi", $newToken, $newExpires, $ps_id);
        $stmt->execute();
        $stmt->close();
        
        $ps_token = $newToken;
    }
    
    // Send reminder email
    $signupUrl = "https://sales.kfdigitals.com/pages/signup.php?token=" . $ps_token;
    $subject = "Complete Your KF Digitals Account Setup";
    $headers = "From: noreply@kfdigitals.com\r\n";
    $headers .= "Reply-To: support@kfdigitals.com\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    $message = "
    <html>
    <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <div style='background: linear-gradient(135deg, #6366f1, #8b5cf6); padding: 30px; text-align: center;'>
            <h1 style='color: white; margin: 0;'>Complete Your Signup</h1>
        </div>
        <div style='padding: 30px; background: #f8f9fa;'>
            <p>Hi there,</p>
            <p>You've paid for your KF Digitals website, but you haven't finished setting up your account yet.</p>
            <p>Please click the button below to complete your signup and access your dashboard:</p>
            <p style='text-align: center; margin: 30px 0;'>
                <a href='{$signupUrl}' style='background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: bold;'>Complete Signup</a>
            </p>
            <p style='color: #666; font-size: 14px;'>If the button doesn't work, copy and paste this link into your browser:</p>
            <p style='color: #6366f1; font-size: 12px; word-break: break-all;'>{$signupUrl}</p>
        </div>
        <div style='padding: 20px; text-align: center; color: #999; font-size: 12px;'>
            <p>&copy; " . date('Y') . " KF Digitals. All rights reserved.</p>
        </div>
    </body>
    </html>
    ";
    
    @mail($ps_email, $subject, $message, $headers);
    
    $connection->close();
    
    // Deny login and show message
    $errorMsg = "You must complete your account setup before logging in. We've sent a new signup link to your email. Please check your inbox (and spam folder) for an email with subject: \"Complete Your KF Digitals Account Setup\" from noreply@kfdigitals.com";
    header('Location: /?error=' . urlencode($errorMsg));
    exit;
}
$stmt->close();

// Log the login
$ip = $_SERVER['REMOTE_ADDR'] ?? null;
$stmt = $connection->prepare("
    INSERT INTO activity_log (action, entity_type, entity_id, ip_address)
    VALUES ('prospect_login', 'lead', ?, ?)
");
$stmt->bind_param("is", $prospect['leads_id'], $ip);
$stmt->execute();
$stmt->close();

$connection->close();

// Store prospect in session (use leads_id for prospect_previews queries)
$_SESSION['prospect'] = [
    'id' => $prospect['leads_id'],  // This is the leads.id used by prospect_previews
    'prospect_id' => $prospect['id'],
    'business_name' => $prospect['business_name'],
    'email' => $prospect['email'],
    'username' => $prospect['username']
];

// Redirect to template showcase page (home.php)
// User can view all template options and purchase
header('Location: /pages/home.php');
exit;
