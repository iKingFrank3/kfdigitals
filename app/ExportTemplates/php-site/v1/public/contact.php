<?php

/**
 * Standalone website export — contact form handler (template v1).
 *
 * Consumes the quote/contact form fields (name, email, phone, message),
 * stores the message in `contact_messages`, optionally emails the site
 * owner, and renders a minimal confirmation. No framework required.
 */

declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /');
    exit;
}

$configFile = dirname(__DIR__) . '/config.php';
if (! is_file($configFile)) {
    $configFile = __DIR__ . '/config.php';
}
$config = is_file($configFile) ? require $configFile : [];

$name    = trim((string) ($_POST['name'] ?? ''));
$email   = trim((string) ($_POST['email'] ?? ''));
$phone   = trim((string) ($_POST['phone'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));

$errors = [];
if ($name === '') {
    $errors[] = 'your name';
}
if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'a valid email address';
}
if (mb_strlen($message) > 5000) {
    $errors[] = 'a shorter message';
}

$sent = false;
if ($errors === []) {
    try {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $config['db_host'] ?? '127.0.0.1', $config['db_port'] ?? '3306', $config['db_name'] ?? ''),
            $config['db_user'] ?? '',
            $config['db_pass'] ?? '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $stmt = $pdo->prepare(
            'INSERT INTO contact_messages (name, email, phone, message, created_at)
             VALUES (:name, :email, :phone, :message, UTC_TIMESTAMP())'
        );
        $stmt->execute(['name' => $name, 'email' => $email, 'phone' => $phone, 'message' => $message]);
        $sent = true;
    } catch (Throwable $e) {
        $errors[] = 'a moment — the message store is unavailable, please try again';
    }

    if ($sent && ! empty($config['contact_to'])) {
        @mail(
            $config['contact_to'],
            'Website enquiry from ' . $name,
            "Name: {$name}\nEmail: {$email}\nPhone: {$phone}\n\n{$message}",
            'From: ' . ($config['mail_from'] ?? 'no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'))
        );
    }
}

$title   = $sent ? 'Message sent' : 'Something needs attention';
$body    = $sent
    ? 'Thanks — your message has been received. We will be in touch shortly.'
    : 'Please provide ' . implode(', ', $errors) . '.';
$siteUrl = rtrim((string) ($config['site_url'] ?? '/'), '/') ?: '/';

header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($title) ?></title>
<style>
  body{font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f8fafc;color:#0f172a}
  .card{max-width:26rem;padding:2rem;text-align:center}
  a{color:#2563eb}
</style>
</head>
<body>
<div class="card">
  <h1><?= htmlspecialchars($title) ?></h1>
  <p><?= htmlspecialchars($body) ?></p>
  <p><a href="<?= htmlspecialchars($siteUrl) ?>">&larr; Back to the site</a></p>
</div>
</body>
</html>
