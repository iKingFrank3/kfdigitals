<?php

/**
 * Standalone website export — contact message inbox (template v1).
 *
 * Password-gated read-only list of `contact_messages`. Set
 * ADMIN_PASSWORD_HASH in config.php:
 *   php -r "echo password_hash('your-password', PASSWORD_DEFAULT), PHP_EOL;"
 */

declare(strict_types=1);
session_start();

$configFile = dirname(__DIR__) . '/config.php';
if (! is_file($configFile)) {
    $configFile = __DIR__ . '/config.php';
}
$config = is_file($configFile) ? require $configFile : [];
$hash = (string) ($config['admin_password_hash'] ?? '');

$authed = ! empty($_SESSION['site_admin']);
$error  = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (isset($_POST['logout'])) {
        session_destroy();
        header('Location: admin.php');
        exit;
    }
    $pw = (string) ($_POST['password'] ?? '');
    if ($hash !== '' && password_verify($pw, $hash)) {
        session_regenerate_id(true);
        $_SESSION['site_admin'] = true;
        header('Location: admin.php');
        exit;
    }
    $error = 'Incorrect password';
}

$rows = [];
if ($authed) {
    try {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $config['db_host'] ?? '127.0.0.1', $config['db_port'] ?? '3306', $config['db_name'] ?? ''),
            $config['db_user'] ?? '',
            $config['db_pass'] ?? '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        $rows = $pdo->query('SELECT id, name, email, phone, message, created_at FROM contact_messages ORDER BY id DESC LIMIT 500')->fetchAll();
    } catch (Throwable $e) {
        $error = 'Could not load messages — check database settings in config.php';
        $authed = false;
    }
}

header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Site messages</title>
<style>
  body{font-family:system-ui,sans-serif;max-width:56rem;margin:2rem auto;padding:0 1rem;color:#0f172a}
  table{width:100%;border-collapse:collapse;font-size:.875rem}
  th,td{text-align:left;padding:.5rem;border-bottom:1px solid #e2e8f0;vertical-align:top}
  input,button{font:inherit;padding:.5rem}
  .err{color:#b91c1c}
</style>
</head>
<body>
<h1>Site messages</h1>
<?php if ($error !== ''): ?><p class="err"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<?php if (! $authed): ?>
  <?php if ($hash === ''): ?>
    <p>Set <code>admin_password_hash</code> in config.php first — see README.md.</p>
  <?php endif; ?>
  <form method="post" action="admin.php">
    <input type="password" name="password" placeholder="Admin password" required autofocus>
    <button type="submit">Sign in</button>
  </form>
<?php else: ?>
  <form method="post" action="admin.php"><button type="submit" name="logout" value="1">Sign out</button></form>
  <?php if ($rows === []): ?><p>No messages yet.</p><?php else: ?>
  <table>
    <thead><tr><th>When (UTC)</th><th>Name</th><th>Email</th><th>Phone</th><th>Message</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= htmlspecialchars((string) $r['created_at']) ?></td>
        <td><?= htmlspecialchars((string) $r['name']) ?></td>
        <td><?= htmlspecialchars((string) $r['email']) ?></td>
        <td><?= htmlspecialchars((string) $r['phone']) ?></td>
        <td><?= nl2br(htmlspecialchars((string) $r['message'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
<?php endif; ?>
</body>
</html>
