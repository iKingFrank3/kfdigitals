<?php
/**
 * KF Digitals Sales Portal - Configuration
 *
 * DB credentials are read from the project .env via the shared env helper —
 * no credentials are stored in source control.
 */

// Load env helper from the shared main tree (idempotent).
if (!function_exists('env')) {
    require_once __DIR__ . '/../../../main/assets/php/env.php';
}

define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_NAME', env('DB_NAME', ''));
define('DB_USER', env('DB_USER', ''));
define('DB_PASS', env('DB_PASS', ''));
define('DB_CHARSET', env('DB_CHARSET', 'utf8mb4'));

define('SALES_URL', env('SALES_URL', 'https://sales.kfdigitals.com'));
define('MAIN_URL', env('MAIN_URL', env('APP_URL', 'https://kfdigitals.com')));

if (session_status() === PHP_SESSION_NONE) {
    session_name(env('SESSION_NAME', 'kfdigitals_session'));
    session_set_cookie_params([
        'lifetime' => (int) env('SESSION_LIFETIME', 86400 * 7),
        'path'     => '/',
        'secure'   => env('APP_ENV', 'production') === 'production',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
