<?php
require_once __DIR__ . '/assets/php/config.php';
require_once __DIR__ . '/assets/php/auth.php';

// The CI4 csrf route filter now covers login* — the form must emit the
// CI4 token (csrf_field) alongside the legacy csrf_token field.
if (function_exists('helper')) {
    helper('form');
}

init_session();

if (is_logged_in()) {
    $user = get_logged_in_user();
    $redirect = match($user['role']) {
        'admin', 'va' => '/staff',
        default => '/account'
    };
    legacy_redirect($redirect);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (! verify_csrf_token($_POST[CSRF_TOKEN_NAME] ?? '')) {
        http_response_code(403);
        $error = 'Invalid request. Please try again.';
    } elseif (! login_attempt_allowed()) {
        $error = 'Too many login attempts — please try again in a minute.';
    } else {
        $result = login($email, $password, $remember);
        if ($result['success']) {
            $user = $result['user'];
            $redirect = $_GET['redirect'] ?? match($user['role']) {
                'admin', 'va' => '/staff',
                default => '/account'
            };
            legacy_redirect($redirect);
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf_token" content="<?= generate_csrf_token() ?>">
    <title>Login | KF Digitals</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/main.css">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--gradient-hero);
        }
        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 1rem;
        }
        .login-card {
            background: white;
            border-radius: var(--radius-2xl);
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
            overflow: hidden;
        }
        .login-header {
            background: var(--gradient-primary);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .login-header h1 {
            font-size: 1.5rem;
            margin: 0;
        }
        .login-body {
            padding: 2rem;
        }
        .login-footer {
            padding: 1.5rem 2rem;
            background: var(--gray-50);
            text-align: center;
            border-top: 1px solid var(--gray-200);
        }
        .alert {
            padding: 0.75rem 1rem;
            border-radius: var(--radius-md);
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
        .alert-error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        .form-check {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .form-check input {
            width: 1rem;
            height: 1rem;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <a href="/" style="color:white;text-decoration:none;">
                    <i class="fas fa-code" style="font-size:2rem;margin-bottom:0.5rem;display:block;"></i>
                    <h1>KF Digitals</h1>
                </a>
                <p style="opacity:0.9;margin:0.5rem 0 0;">Sign in to your account</p>
            </div>
            <div class="login-body">
                <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <?= legacy_csrf_field() ?>
                    <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-input" placeholder="you@example.com" required autofocus>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-input" placeholder="••••••••" required>
                    </div>
                    <div class="form-group">
                        <label class="form-check">
                            <input type="checkbox" name="remember">
                            <span>Remember me</span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">
                        <i class="fas fa-sign-in-alt"></i> Sign In
                    </button>
                </form>
            </div>
            <div class="login-footer">
                <a href="/forgot-password" class="text-muted">Forgot your password?</a>
            </div>
        </div>
        <p class="text-center mt-3" style="color:rgba(255,255,255,0.8);">
            <a href="/" style="color:white;"><i class="fas fa-arrow-left"></i> Back to Homepage</a>
        </p>
    </div>
</body>
</html>
