<?php
/**
 * KF Digitals Sales Portal - Custom 404 Page
 */
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found | KF Digitals</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .navbar {
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .navbar-brand {
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn-glass {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            background: rgba(255,255,255,0.15);
            color: white;
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.2s;
        }
        .btn-glass:hover {
            background: rgba(255,255,255,0.25);
        }
        .container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .error-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 3rem;
            max-width: 500px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.2);
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
        }
        .error-code {
            font-size: 8rem;
            font-weight: 800;
            color: rgba(255,255,255,0.2);
            line-height: 1;
            margin-bottom: 1rem;
        }
        .error-title {
            font-size: 2rem;
            font-weight: 700;
            color: white;
            margin-bottom: 1rem;
        }
        .error-message {
            color: rgba(255,255,255,0.8);
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 2rem;
        }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 1rem 2rem;
            background: white;
            color: var(--primary);
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .help-text {
            margin-top: 2rem;
            color: rgba(255,255,255,0.6);
            font-size: 0.875rem;
        }
        .help-text a {
            color: white;
            text-decoration: underline;
        }
        .footer {
            text-align: center;
            padding: 2rem;
            color: rgba(255,255,255,0.7);
        }
        .footer a {
            color: white;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="/" class="navbar-brand">
            <i class="fas fa-code"></i>
            KF Digitals
        </a>
        <a href="https://kfdigitals.com" class="btn-glass">
            <i class="fas fa-arrow-left"></i> Main Site
        </a>
    </nav>

    <div class="container">
        <div class="error-card">
            <div class="error-code">404</div>
            <h1 class="error-title">Page Not Found</h1>
            <p class="error-message">
                The preview you're looking for doesn't exist or hasn't been published yet. 
                This could mean the website is still being built.
            </p>
            <a href="/" class="btn-primary">
                <i class="fas fa-home"></i>
                Back to Home
            </a>
            <p class="help-text">
                Need help? <a href="https://kfdigitals.com/contact">Contact our support team</a>
            </p>
        </div>
    </div>

    <footer class="footer">
        <p>&copy; <?= date('Y') ?> KF Digitals. All rights reserved. | <a href="https://kfdigitals.com">Visit Main Site</a></p>
    </footer>
</body>
</html>
