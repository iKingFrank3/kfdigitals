<?php

/**
 * Standalone website export — page server (template v1).
 *
 * Serves pages stored in the `site_pages` table by the installer.
 * Pretty URLs (/about) are rewritten here by .htaccess on Apache;
 * on nginx use the try_files snippet from README.md, or append
 * ?p=about to index.php directly.
 */

declare(strict_types=1);

$configFile = dirname(__DIR__) . '/config.php';
if (! is_file($configFile)) {
    $configFile = __DIR__ . '/config.php'; // fallback: single-directory upload
}
if (! is_file($configFile)) {
    http_response_code(500);
    echo 'Site is not configured yet — copy config.example.php to config.php and fill in your database details.';
    exit;
}
$config = require $configFile;

try {
    $pdo = new PDO(
        sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config['db_host'] ?? '127.0.0.1',
            $config['db_port'] ?? '3306',
            $config['db_name'] ?? ''
        ),
        $config['db_user'] ?? '',
        $config['db_pass'] ?? '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (Throwable $e) {
    http_response_code(503);
    echo 'This site is temporarily unavailable.';
    exit;
}

$slug = strtolower(trim((string) ($_GET['p'] ?? ''), '/ '));
$slug = preg_replace('/[^a-z0-9\-]/', '', $slug) ?: '';

$stmt = $pdo->prepare('SELECT html FROM site_pages WHERE slug = :slug LIMIT 1');
$stmt->execute(['slug' => $slug === '' ? 'index' : $slug]);
$html = $stmt->fetchColumn();

if ($html === false) {
    // Last chance: serve the home page for unknown slugs only when the
    // request is for the root; otherwise an honest 404.
    http_response_code(404);
    $stmt->execute(['slug' => '404']);
    $html = $stmt->fetchColumn();
    if ($html === false) {
        $html = '<!doctype html><title>Page not found</title><p>Page not found.</p>';
    }
}

header('Content-Type: text/html; charset=utf-8');
echo $html;
