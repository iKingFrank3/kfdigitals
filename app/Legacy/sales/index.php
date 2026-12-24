<?php
/**
 * KF Digitals Sales Portal - Public Preview Router
 * Routes: sales.kfdigitals.com/[username]
 * Handles prospect login and template previews
 * 
 * Access Control:
 * - /[username] = Live site (paid users only, or authenticated access)
 * - /pages/[username] = Preview/showcase for unpaid prospects
 */

// Prevent caching
header("Cache-Control: no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/assets/php/config.php';

// ---- Preview Token Auto-Auth (?pt=) ----
// VA/Admin generate a single-use 15-min token from kfdigitals.com dashboard.
// When present, validate it, set session, then redirect to the clean URL.
if (!empty($_GET['pt'])) {
    $pt_raw = $_GET['pt'];
    // Only process hex tokens of the expected length
    if (preg_match('/^[a-f0-9]{64}$/', $pt_raw)) {
        $ptConn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if (!$ptConn->connect_error) {
            $ptConn->set_charset(DB_CHARSET);
            $stmt = $ptConn->prepare("SELECT username FROM preview_tokens WHERE token = ? AND expires_at > NOW() AND used_at IS NULL LIMIT 1");
            $stmt->bind_param('s', $pt_raw);
            $stmt->execute();
            $stmt->bind_result($pt_granted_username);
            if ($stmt->fetch()) {
                $stmt->close();
                // Mark token used so it can't be replayed
                $upd = $ptConn->prepare("UPDATE preview_tokens SET used_at = NOW() WHERE token = ?");
                $upd->bind_param('s', $pt_raw);
                $upd->execute();
                $upd->close();
                // Store access grant in session (15-min expiry matching token)
                $_SESSION['preview_access'] = [
                    'username' => $pt_granted_username,
                    'expires'  => time() + 900
                ];

                // If draft content was POSTed alongside the token, store in session
                if (!empty($_POST['draft_content'])) {
                    $draftJson = json_decode($_POST['draft_content'], true);
                    if (is_array($draftJson)) {
                        $ptSlug = preg_replace('/[^a-z0-9_-]/', '', strtolower(trim($_POST['template_slug'] ?? '')));
                        $ptType = in_array($_POST['template_type'] ?? '', ['landing-page', 'full-site']) ? $_POST['template_type'] : 'landing-page';
                        $_SESSION['preview_draft'] = [
                            'content'       => $_POST['draft_content'],
                            'template_slug' => $ptSlug,
                            'template_type' => $ptType,
                            'expires'       => time() + 900
                        ];
                    }
                }
            } else {
                $stmt->close();
            }
            $ptConn->close();
        }
        // Redirect to clean URL (strip ?pt= query param)
        $cleanUri = strtok($_SERVER['REQUEST_URI'], '?');
        header('Location: ' . $cleanUri);
        exit;
    }
}

// Get request URI
$uri = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

// Route handling
if (empty($uri) || $uri === 'index.php') {
    // Homepage - show login or template showcase
    include __DIR__ . '/pages/home.php';
    exit;
}

// Route /api/blog/* to local blog API (also reachable via CI4 SalesApi::blog)
if (str_starts_with($uri, 'api/blog/')) {
    require __DIR__ . '/api/blog_api.php';
    exit;
}

// Route /api/shop/* to local shop API (also reachable via CI4 SalesApi::shop)
if (str_starts_with($uri, 'api/shop/')) {
    require __DIR__ . '/api/shop_api.php';
    exit;
}

if ($uri === 'login') {
    include __DIR__ . '/pages/login.php';
    exit;
}

if ($uri === 'logout') {
    session_destroy();
    header('Location: /');
    exit;
}

// Template showcase routes: /templates/[industry]
if (preg_match('#^templates/([a-z0-9_-]+)/?$#', $uri, $tplMatches)) {
    $industry = $tplMatches[1];
    $templateShowcasePage = __DIR__ . '/pages/template_showcase.php';
    if (file_exists($templateShowcasePage)) {
        $_GET['industry'] = $industry;
        include $templateShowcasePage;
    } else {
        http_response_code(404);
        include __DIR__ . '/pages/404.php';
    }
    exit;
}

// Check if this is a /pages/[username] route (preview for unpaid)
$isPageRoute = false;
$username = $uri;

if (strpos($uri, 'pages/') === 0) {
    $pathParts = explode('/', $uri);
    if (count($pathParts) >= 2 && !empty($pathParts[1])) {
        // This is /pages/[username] - preview route
        $isPageRoute = true;
        $username = $pathParts[1];

        // If it's a known page file, include it directly (no auth needed)
        $knownPages = ['home.php', 'login.php', 'signup.php', 'preview.php', '404.php'];
        if (in_array($username, $knownPages)) {
            include __DIR__ . '/pages/' . $username;
            exit;
        }

        // Access control: must have valid VA/Admin preview session for this username
        $previewAccess = $_SESSION['preview_access'] ?? null;
        if (!$previewAccess || $previewAccess['username'] !== $username || $previewAccess['expires'] <= time()) {
            header('Location: /');
            exit;
        }
        
        // This is /pages/[username] - show home.php with prospect preview
        // Set the prospect username for home.php to use
        $_GET['prospect_username'] = $username;
        include __DIR__ . '/pages/home.php';
        exit;
    }
}

// Get database connection
$connection = get_db_connection();
if (!$connection) {
    show_error_page('Service temporarily unavailable');
    exit;
}

$user = null;
$isProspect = false;

// First, try to look up as a regular user
$stmt = $connection->prepare("
    SELECT u.id, u.username, u.first_name, u.last_name,
           ut.id as template_id, ut.content, ut.status, ut.template_id as base_template_id,
           t.name as template_name, t.slug as template_slug, t.template_type
    FROM users u
    LEFT JOIN user_templates ut ON u.id = ut.user_id
    LEFT JOIN templates t ON ut.template_id = t.id
    WHERE u.username = ? AND u.is_active = 1
    LIMIT 1
");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();
$stmt->bind_result($u_id, $u_username, $u_first_name, $u_last_name, $ut_id, $ut_content, $ut_status, $ut_base_template_id, $t_name, $t_slug, $t_template_type);
if ($stmt->fetch()) {
    $user = [
        'id' => $u_id,
        'username' => $u_username,
        'first_name' => $u_first_name,
        'last_name' => $u_last_name,
        'template_id' => $ut_id,
        'content' => $ut_content,
        'status' => $ut_status,
        'base_template_id' => $ut_base_template_id,
        'template_name' => $t_name,
        'template_slug' => $t_slug,
        'template_type' => $t_template_type
    ];
}
$stmt->close();

// If not found as user, try to look up as a prospect (leads with username set)
if (!$user) {
    $stmt = $connection->prepare("
        SELECT l.id, l.username, l.business_name, l.email, l.phone, l.lead_status,
               pp.id as preview_id, pp.preview_content, pp.template_id as base_template_id, pp.is_active,
               t.name as template_name, t.slug as template_slug, t.template_type,
               tp.status as purchase_status
        FROM leads l
        LEFT JOIN prospects pr ON l.id = pr.leads_id
        LEFT JOIN prospect_previews pp ON pr.id = pp.prospect_id
        LEFT JOIN templates t ON pp.template_id = t.id
        LEFT JOIN template_purchases tp ON pr.id = tp.prospect_id AND tp.status = 'completed'
        WHERE l.username = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($l_id, $l_username, $l_business_name, $l_email, $l_phone, $l_lead_status, $pp_id, $pp_content, $pp_base_template_id, $pp_is_active, $t_name, $t_slug, $t_template_type, $tp_status);
    if ($stmt->fetch()) {
        $isProspect = true;
        $isPaid = ($tp_status === 'completed' || $l_lead_status === 'won');
        $user = [
            'id' => $l_id,
            'username' => $l_username,
            'first_name' => $l_business_name,
            'last_name' => '',
            'business_name' => $l_business_name,
            'email' => $l_email,
            'template_id' => $pp_id,
            'content' => $pp_content,
            'status' => $pp_is_active ? 'published' : 'draft',
            'base_template_id' => $pp_base_template_id,
            'template_name' => $t_name,
            'template_slug' => $t_slug,
            'template_type' => $t_template_type,
            'is_prospect' => true,
            'is_paid' => $isPaid
        ];
    }
    $stmt->close();
}

// Access control for /[username] route (not /pages/[username])
// Only valid VA/Admin preview sessions may access this route.
if (!$isPageRoute) {
    $previewAccess = $_SESSION['preview_access'] ?? null;
    $hasAccess = $previewAccess
        && $previewAccess['username'] === $username
        && $previewAccess['expires'] > time();

    if (!$hasAccess) {
        if ($connection) close_db_connection($connection);
        header('Location: /');
        exit;
    }
}

if (!$user) {
    close_db_connection($connection);
    show_404_page();
    exit;
}

// Check if user/prospect has a published template
// Allow draft preview override to bypass this check
$hasDraftOverride = isset($_SESSION['preview_draft']) && ($_SESSION['preview_draft']['expires'] ?? 0) > time();
if (!$hasDraftOverride && (!$user['template_id'] || $user['status'] !== 'published')) {
    close_db_connection($connection);
    show_coming_soon_page($user);
    exit;
}

// Parse template content
$content = json_decode($user['content'], true);

// Override with preview draft content if available
$draftOverride = $_SESSION['preview_draft'] ?? null;
if ($draftOverride && ($draftOverride['expires'] ?? 0) > time()) {
    $draftContent = json_decode($draftOverride['content'], true);
    if (is_array($draftContent)) {
        $content = $draftContent;
        // Use draft's template slug/type if provided
        if (!empty($draftOverride['template_slug'])) {
            $user['template_slug'] = $draftOverride['template_slug'];
        }
        if (!empty($draftOverride['template_type'])) {
            $user['template_type'] = $draftOverride['template_type'];
        }
    }
}

if (!$content) {
    close_db_connection($connection);
    show_error_page('Template data error');
    exit;
}

// Track page view
$entityType = $isProspect ? 'prospect_preview' : 'user_template';
track_page_view($user['template_id'], $connection, $entityType);

// Determine chatbot_active: true if user has the chatbot add-on OR is on Growth/Pro plan
$chatbot_active = false;
// Determine ecommerce_active: true if user has the ecommerce add-on
$ecommerce_active = false;
// Determine blog_active: true if user has the blog add-on AND blog_enabled is on
$blog_active = false;
// Determine booking_active: true if user has the admin-booking add-on
$booking_active = false;

if ($isProspect) {
    // For prospects viewed via preview token, enable add-on features
    // so VAs/admins can see the full template nav (Blog, Shop, Chatbot)
    $chatbot_active = true;
    $ecommerce_active = true;
    $blog_active = true;
} elseif (isset($user['id'])) {
    $u_id_check = (int) $user['id'];
    // Check chatbot add-on
    $cbStmt = $connection->prepare("SELECT COUNT(*) FROM user_addons ua JOIN addons a ON ua.addon_id = a.id WHERE ua.user_id = ? AND a.slug = 'chatbot' AND ua.status = 'active'");
    if ($cbStmt) {
        $cbStmt->bind_param('i', $u_id_check);
        $cbStmt->execute();
        $cbStmt->bind_result($cbCount);
        $cbStmt->fetch();
        $cbStmt->close();
        if ($cbCount > 0) { $chatbot_active = true; }
    }
    // Check Growth / Pro plan (includes chatbot)
    if (!$chatbot_active) {
        $planStmt = $connection->prepare("SELECT pp.slug FROM user_subscriptions us JOIN pricing_plans pp ON us.plan_id = pp.id WHERE us.user_id = ? AND us.status = 'active' LIMIT 1");
        if ($planStmt) {
            $planStmt->bind_param('i', $u_id_check);
            $planStmt->execute();
            $planStmt->bind_result($planSlugCheck);
            $planStmt->fetch();
            $planStmt->close();
            if (in_array($planSlugCheck ?? '', ['growth', 'pro'])) { $chatbot_active = true; }
        }
    }

    // Check ecommerce add-on
    $ec_uid = (int) $user['id'];
    $ecStmt = $connection->prepare("SELECT COUNT(*) FROM user_addons ua JOIN addons a ON ua.addon_id = a.id WHERE ua.user_id = ? AND a.slug = 'ecommerce' AND ua.status = 'active'");
    if ($ecStmt) {
        $ecStmt->bind_param('i', $ec_uid);
        $ecStmt->execute();
        $ecStmt->bind_result($ecCount);
        $ecStmt->fetch();
        $ecStmt->close();
        if ($ecCount > 0) { $ecommerce_active = true; }
    }

    // Check blog add-on
    $blog_uid = (int) $user['id'];
    $blogStmt = $connection->prepare("SELECT COUNT(*) FROM user_addons ua JOIN addons a ON ua.addon_id = a.id WHERE ua.user_id = ? AND a.slug = 'blog' AND ua.status = 'active'");
    if ($blogStmt) {
        $blogStmt->bind_param('i', $blog_uid);
        $blogStmt->execute();
        $blogStmt->bind_result($blogCount);
        $blogStmt->fetch();
        $blogStmt->close();
        if ($blogCount > 0) {
            // Check if the user has disabled blog visibility via the dashboard toggle
            $blog_active = true;
            $beStmt = $connection->prepare("SELECT blog_enabled FROM blog_settings WHERE user_id = ? LIMIT 1");
            if ($beStmt) {
                $beStmt->bind_param('i', $blog_uid);
                $beStmt->execute();
                $beStmt->bind_result($beVal);
                if ($beStmt->fetch() && !$beVal) {
                    $blog_active = false;
                }
                $beStmt->close();
            }
        }
    }
}

// Check booking add-on (same pattern as blog)
if ($isProspect) {
    // For prospects viewed via preview token, enable booking features
    $booking_active = true;
} elseif (isset($user['id'])) {
    $b_uid = (int) $user['id'];
    $bStmt = $connection->prepare("SELECT COUNT(*) FROM user_addons ua JOIN addons a ON ua.addon_id = a.id WHERE ua.user_id = ? AND a.slug = 'admin-booking' AND ua.status = 'active'");
    if ($bStmt) {
        $bStmt->bind_param('i', $b_uid);
        $bStmt->execute();
        $bStmt->bind_result($bCount);
        $bStmt->fetch();
        $bStmt->close();
        if ($bCount > 0) {
            // Check if the user has disabled booking via the dashboard toggle
            $booking_active = true;
            $bsStmt = $connection->prepare("SELECT is_enabled FROM booking_settings WHERE user_id = ? LIMIT 1");
            if ($bsStmt) {
                $bsStmt->bind_param('i', $b_uid);
                $bsStmt->execute();
                $bsStmt->bind_result($bsVal);
                if ($bsStmt->fetch() && !$bsVal) {
                    $booking_active = false;
                }
                $bsStmt->close();
            }
        }
    }
}

close_db_connection($connection);

// Render the template
$templateSlug = $user['template_slug'] ?? 'lawyers';

// Determine template type (landing-page vs full-site)
// Priority: 1) user array from DB, 2) JSON content, 3) default
$templateType = $user['template_type'] ?? $content['template_type'] ?? 'landing-page';
$templatePath = __DIR__ . "/templates/{$templateSlug}/{$templateType}.php";

// Fallback paths
if (!file_exists($templatePath)) {
    $templatePath = __DIR__ . "/templates/{$templateSlug}/landing-page.php";
}
if (!file_exists($templatePath)) {
    $templatePath = __DIR__ . "/templates/lawyers/landing-page.php";
}

// Inject template ID into content for chatbot analytics logging
$content['_template_id'] = $user['template_id'] ?? 0;

// Load booking settings if booking is active
$booking_settings = [];
if ($booking_active && isset($user['id'])) {
    // Use a fresh connection because the static helper returns a closed one
    $bConn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$bConn->connect_error) {
        $bConn->set_charset('utf8mb4');
        $bsStmt = $bConn->prepare("SELECT * FROM booking_settings WHERE user_id = ? LIMIT 1");
        if ($bsStmt) {
            $bsStmt->bind_param('i', $user['id']);
            $bsStmt->execute();
            $booking_settings = stmt_fetch_assoc($bsStmt);
            $bsStmt->close();
        }
        // Decode JSON fields
        if ($booking_settings) {
            $booking_settings['services_json'] = json_decode($booking_settings['services_json'] ?? '[]', true) ?? [];
            $booking_settings['available_days_json'] = json_decode($booking_settings['available_days_json'] ?? '[]', true) ?? [];
            $booking_settings['available_hours_json'] = json_decode($booking_settings['available_hours_json'] ?? '[]', true) ?? [];
            $booking_settings['consultation_types_json'] = json_decode($booking_settings['consultation_types_json'] ?? '[]', true) ?? [];
        }
        $bConn->close();
    }
}

// Make content available to template
$page = $content;
$page['user'] = $user;
$page['is_prospect'] = $isProspect;
// $chatbot_active, $booking_active, and $booking_settings are available in template scope

include $templatePath;
exit;

// ============================================
// HELPER FUNCTIONS
// ============================================

/**
 * Fetch single row as associative array from a prepared statement (no mysqlnd required)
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

function get_db_connection() {
    static $connection = null;
    
    if ($connection === null) {
        $connection = new mysqli(
            defined('DB_HOST') ? DB_HOST : 'localhost',
            defined('DB_USER') ? DB_USER : 'root',
            defined('DB_PASS') ? DB_PASS : '',
            defined('DB_NAME') ? DB_NAME : 'kfdigitals_v2'
        );
        
        if ($connection->connect_error) {
            error_log('Database connection failed: ' . $connection->connect_error);
            return null;
        }
        
        $connection->set_charset('utf8mb4');
    }
    
    return $connection;
}

function close_db_connection($connection) {
    if ($connection) {
        $connection->close();
    }
}

function track_page_view($template_id, $connection, $entity_type = 'user_template') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $ref = $_SERVER['HTTP_REFERER'] ?? null;
    
    if ($ua && strlen($ua) > 500) $ua = substr($ua, 0, 500);
    if ($ref && strlen($ref) > 500) $ref = substr($ref, 0, 500);
    
    $stmt = $connection->prepare("
        INSERT INTO activity_log (action, entity_type, entity_id, details, ip_address, user_agent)
        VALUES ('preview_view', ?, ?, ?, ?, ?)
    ");
    $details = json_encode(['referrer' => $ref]);
    $stmt->bind_param("sisss", $entity_type, $template_id, $details, $ip, $ua);
    $stmt->execute();
    $stmt->close();
}

function show_404_page() {
    include __DIR__ . '/pages/404.php';
}

function show_coming_soon_page($user) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Coming Soon | KF Digitals</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'Inter', sans-serif;
                background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                color: #fff;
            }
            .container { text-align: center; padding: 2rem; max-width: 500px; }
            .icon { font-size: 4rem; margin-bottom: 1.5rem; }
            h1 { font-size: 2.5rem; margin-bottom: 1rem; }
            p { opacity: 0.8; margin-bottom: 2rem; line-height: 1.6; }
            .badge {
                display: inline-block;
                padding: 0.5rem 1rem;
                background: rgba(255,255,255,0.1);
                border-radius: 50px;
                font-size: 0.875rem;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="icon">🚀</div>
            <h1>Coming Soon</h1>
            <p>This website is currently being built with KF Digitals. Check back soon for an amazing new site!</p>
            <div class="badge">Powered by KF Digitals</div>
        </div>
    </body>
    </html>
    <?php
}

function show_error_page($message) {
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error | KF Digitals</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: -apple-system, sans-serif;
                background: #f5f5f5;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .container { text-align: center; padding: 2rem; }
            h1 { color: #e53e3e; margin-bottom: 1rem; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>Oops!</h1>
            <p><?= htmlspecialchars($message) ?></p>
        </div>
    </body>
    </html>
    <?php
}
