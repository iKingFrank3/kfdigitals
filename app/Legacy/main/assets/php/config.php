<?php
/**
 * KF Digitals 2.0 - Configuration File
 * Database connection and application settings
 * 
 * All sensitive values are loaded from .env file
 * See .env.example for configuration template
 */

// Prevent direct access
if (!defined('KFDIGITALS')) {
    define('KFDIGITALS', true);
}

// Load environment variables
require_once __DIR__ . '/env.php';

// ============================================
// ENVIRONMENT CONFIGURATION
// ============================================

define('APP_ENV', env('APP_ENV', 'production'));
define('APP_DEBUG', env('APP_DEBUG', false));
define('APP_URL', env('APP_URL', 'https://kfdigitals.com'));
define('SALES_URL', env('SALES_URL', 'https://sales.kfdigitals.com'));

// ============================================
// DATABASE CONFIGURATION
// ============================================

define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_NAME', env('DB_NAME', ''));
define('DB_USER', env('DB_USER', ''));
define('DB_PASS', env('DB_PASS', ''));
define('DB_CHARSET', env('DB_CHARSET', 'utf8mb4'));

// Connection resilience (handles transient "Too many connections" / 1040 bursts)
define('DB_CONNECT_TIMEOUT', (int) env('DB_CONNECT_TIMEOUT', 5));
define('DB_CONNECT_RETRIES', (int) env('DB_CONNECT_RETRIES', 3));
define('DB_CONNECT_RETRY_BASE_MS', (int) env('DB_CONNECT_RETRY_BASE_MS', 150));

// ============================================
// SESSION CONFIGURATION
// ============================================

define('SESSION_NAME', env('SESSION_NAME', 'kfdigitals_session'));
define('SESSION_LIFETIME', (int) env('SESSION_LIFETIME', 86400 * 7)); // 7 days
define('SESSION_PATH', '/');
define('SESSION_SECURE', APP_ENV === 'production');
define('SESSION_HTTPONLY', true);

// ============================================
// SECURITY CONFIGURATION
// ============================================

define('HASH_ALGO', PASSWORD_BCRYPT);
define('HASH_COST', 12);
define('CSRF_TOKEN_NAME', 'csrf_token');

// ============================================
// FILE PATHS
// ============================================

define('ROOT_PATH', dirname(dirname(__DIR__)));
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('TEMPLATES_PATH', ROOT_PATH . '/templates');
define('UPLOADS_PATH', env('UPLOADS_PATH', (defined('FCPATH') ? FCPATH : ROOT_PATH . '/') . 'uploads'));

// ============================================
// UPLOAD CONFIGURATION
// ============================================

define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// ============================================
// GOOGLE PLACES API
// ============================================

define('GOOGLE_PLACES_API_KEY', env('GOOGLE_PLACES_API_KEY', ''));

// ============================================
// STRIPE CONFIGURATION
// ============================================

define('STRIPE_PUBLIC_KEY', env('STRIPE_PUBLIC_KEY', env('STRIPE_PUBLISHABLE_KEY', '')));
define('STRIPE_SECRET_KEY', env('STRIPE_SECRET_KEY', ''));
define('STRIPE_WEBHOOK_SECRET', env('STRIPE_WEBHOOK_SECRET', ''));

// ============================================
// DATABASE CONNECTION
// ============================================

$db_connection = null;

// Disable mysqli strict exception mode globally (PHP 8.1+ enables it by default).
// We handle DB errors explicitly via connect_errno / if-else throughout the app.
mysqli_report(MYSQLI_REPORT_OFF);

/**
 * Transient MySQL connect error codes worth retrying.
 *  1040 = Too many connections
 *  1203 = User already has more than 'max_user_connections' active connections
 *  2002 = Can't connect (socket / refused)
 *  2006 = MySQL server has gone away
 *  2013 = Lost connection during query
 */
function db_is_transient_connect_error($errno) {
    return in_array((int) $errno, [1040, 1203, 2002, 2006, 2013], true);
}

/**
 * Get database connection (singleton pattern) with retry/backoff
 * on transient "Too many connections" style errors.
 * @return mysqli|null
 */
function get_db_connection() {
    global $db_connection;

    if ($db_connection instanceof mysqli) {
        try {
            if (@$db_connection->ping()) {
                return $db_connection;
            }
        } catch (Throwable $e) {
            // connection is dead/closed
        }
    
        $db_connection = null;
    }

    $attempts = max(1, DB_CONNECT_RETRIES);
    $last_errno = 0;
    $last_error = '';

    for ($i = 0; $i < $attempts; $i++) {
        $conn = mysqli_init();
        if (!$conn) {
            error_log('mysqli_init() failed');
            return null;
        }

        // Fail fast: don't tie up a PHP-FPM worker waiting on a saturated DB.
        @$conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, DB_CONNECT_TIMEOUT);

        // Suppressed: with MYSQLI_REPORT_OFF this populates connect_errno instead of throwing.
        $ok = @$conn->real_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

        if ($ok && !$conn->connect_errno) {
            @$conn->set_charset(DB_CHARSET);
            $db_connection = $conn;
            return $db_connection;
        }

        $last_errno = $conn->connect_errno ?: mysqli_connect_errno();
        $last_error = $conn->connect_error ?: mysqli_connect_error();

        // Non-transient failure (auth, unknown DB, etc.) — bail immediately.
        if (!db_is_transient_connect_error($last_errno)) {
            break;
        }

        // Last attempt: don't sleep again.
        if ($i < $attempts - 1) {
            $delay_ms = DB_CONNECT_RETRY_BASE_MS * (1 << $i); // 150, 300, 600, ...
            usleep($delay_ms * 1000);
        }
    }

    if (APP_DEBUG) {
        die('Database connection failed (' . $last_errno . '): ' . $last_error);
    }
    error_log(sprintf(
        'DB connect failed after %d attempt(s) [%d]: %s',
        $attempts,
        $last_errno,
        $last_error
    ));
    return null;
}

/**
 * Get a DB connection or short-circuit the request with a friendly 503.
 * Use this from page entry points that cannot proceed without a DB.
 * @return mysqli
 */
function require_db_or_503() {
    $c = get_db_connection();
    if ($c instanceof mysqli) {
        return $c;
    }

    http_response_code(503);
    header('Retry-After: 5');

    if (function_exists('is_ajax') && is_ajax()) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Service temporarily busy, please retry.',
        ]);
        exit;
    }

    echo '<!doctype html><meta charset="utf-8"><title>Busy</title>'
       . '<style>body{font-family:system-ui,-apple-system,Segoe UI,sans-serif;'
       . 'display:grid;place-items:center;height:100vh;margin:0;color:#333;'
       . 'background:#fafafa;text-align:center;padding:1rem}'
       . 'h1{margin:0 0 .5rem;font-size:1.5rem}p{margin:0;color:#666}</style>'
       . '<div><h1>We\'re a little busy</h1>'
       . '<p>Please refresh in a few seconds.</p></div>';
    exit;
}

/**
 * Close database connection
 * @param mysqli|null $connection
 */
function close_db_connection($connection = null) {
    global $db_connection;
    
    if ($connection !== null) {
        @$connection->close();

        if ($connection === $db_connection) {
            $db_connection = null;
        }

        return;
    }

    if ($db_connection instanceof mysqli) {
        @$db_connection->close();
        $db_connection = null;
    }
}

// ============================================
// SESSION MANAGEMENT
// ============================================

/**
 * Initialize session with secure settings
 */
function init_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path' => SESSION_PATH,
            'secure' => SESSION_SECURE,
            'httponly' => SESSION_HTTPONLY,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

/**
 * Regenerate session ID for security
 */
function regenerate_session() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/**
 * Destroy session completely
 */
function destroy_session() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        
        session_destroy();
    }
}

// ============================================
// CSRF PROTECTION
// ============================================

/**
 * Generate CSRF token
 * @return string
 */
function generate_csrf_token() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Verify CSRF token
 * @param string $token
 * @return bool
 */
function verify_csrf_token($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && 
           hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Get CSRF token input field HTML
 * @return string
 */
function legacy_csrf_field() {
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . generate_csrf_token() . '">';
}

// ============================================
// UTILITY FUNCTIONS
// ============================================

/**
 * Sanitize input string
 * @param string $input
 * @return string
 */
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to URL
 * @param string $url
 * @param int $status
 */
function legacy_redirect($url, $status = 302) {
    header('Location: ' . $url, true, $status);
    exit;
}

/**
 * Return JSON response
 * @param array $data
 * @param int $status
 */
function json_response($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Fetch one associative row from a prepared statement (no mysqlnd required)
 * @param mysqli_stmt $stmt - executed statement
 * @return array|null
 */
function stmt_fetch_assoc($stmt) {
    $meta = $stmt->result_metadata();
    if (!$meta) return null;
    $fields = [];
    $row = [];
    while ($field = $meta->fetch_field()) {
        $fields[] = $field->name;
        $row[$field->name] = null;
    }
    $refs = [];
    foreach ($fields as $f) {
        $refs[] = &$row[$f];
    }
    $stmt->store_result();
    call_user_func_array([$stmt, 'bind_result'], $refs);
    if ($stmt->fetch()) {
        $result = [];
        foreach ($row as $k => $v) {
            $result[$k] = $v;
        }
        return $result;
    }
    return null;
}

/**
 * Fetch all rows as associative arrays from a prepared statement (no mysqlnd required)
 * @param mysqli_stmt $stmt - executed statement
 * @return array
 */
function stmt_fetch_all($stmt) {
    $meta = $stmt->result_metadata();
    if (!$meta) return [];
    $fields = [];
    $row = [];
    while ($field = $meta->fetch_field()) {
        $fields[] = $field->name;
        $row[$field->name] = null;
    }
    $refs = [];
    foreach ($fields as $f) {
        $refs[] = &$row[$f];
    }
    $stmt->store_result();
    call_user_func_array([$stmt, 'bind_result'], $refs);
    $results = [];
    while ($stmt->fetch()) {
        $r = [];
        foreach ($row as $k => $v) {
            $r[$k] = $v;
        }
        $results[] = $r;
    }
    return $results;
}

/**
 * Check if request is AJAX
 * @return bool
 */
function is_ajax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Get current user from session
 * @return array|null
 */
function get_logged_in_user() {
    init_session();
    return $_SESSION['user'] ?? null;
}

/**
 * Check if user is logged in
 * @return bool
 */
function is_logged_in() {
    return get_logged_in_user() !== null;
}

/**
 * Check if current user has specific role
 * @param string|array $roles
 * @return bool
 */
function has_role($roles) {
    $user = get_logged_in_user();
    if (!$user) return false;
    
    if (is_string($roles)) {
        $roles = [$roles];
    }
    
    return in_array($user['role'], $roles);
}

/**
 * Require authentication for API routes - returns JSON error instead of redirect
 * @param string|array|null $roles Required roles (optional)
 */
function require_auth_api($roles = null) {
    if (!is_logged_in()) {
        json_response(['success' => false, 'message' => 'Authentication required'], 401);
        exit;
    }
    if ($roles !== null && !has_role($roles)) {
        json_response(['success' => false, 'message' => 'Unauthorized'], 403);
        exit;
    }
}

/**
 * Require authentication - redirect if not logged in
 * @param string|array|null $roles Required roles (optional)
 */
function require_auth($roles = null) {
    if (!is_logged_in()) {
        legacy_redirect('/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }
    
    if ($roles !== null && !has_role($roles)) {
        legacy_redirect('/unauthorized.php');
    }
}

/**
 * Log activity
 * @param string $action
 * @param string|null $entity_type
 * @param int|null $entity_id
 * @param array|null $details
 */
function log_activity($action, $entity_type = null, $entity_id = null, $details = null) {
    $connection = get_db_connection();
    if (!$connection) return;
    
    $user = get_logged_in_user();
    $user_id = $user ? $user['id'] : null;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    
    if ($user_agent && strlen($user_agent) > 500) {
        $user_agent = substr($user_agent, 0, 500);
    }
    
    $details_json = $details ? json_encode($details) : null;
    
    $stmt = $connection->prepare("
        INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("ississs", $user_id, $action, $entity_type, $entity_id, $details_json, $ip_address, $user_agent);
    $stmt->execute();
    $stmt->close();
}

// ============================================
// ERROR HANDLING
// ============================================

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set timezone
date_default_timezone_set('America/New_York');

// Release the DB slot as early as possible at end of request (helps under PHP-FPM bursts).
register_shutdown_function(function () {
    global $db_connection;
    if ($db_connection instanceof mysqli) {
        @$db_connection->close();
        $db_connection = null;
    }
});