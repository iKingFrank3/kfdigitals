<?php
/**
 * Template Preview Page
 * Renders template previews with prospect data or default content
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get template type from URL
$templateType = $_GET['type'] ?? null;
$hasExplicitType = ($templateType !== null);
$templateType = $templateType ?? 'landing-page';
$prospectId  = $_GET['prospect_id'] ?? null;
$kfUsername  = isset($_GET['kf_username']) ? preg_replace('/[^a-zA-Z0-9_\-.]/', '', $_GET['kf_username']) : null;

// Check if prospect is logged in
$prospect = $_SESSION['prospect'] ?? null;
$isLoggedIn = !empty($prospect);

// If prospect_id provided, use that; otherwise use session
if (!$prospectId && $isLoggedIn) {
    $prospectId = $prospect['id'];
}

// Initialize page data with defaults
$page = [];
$loadedFromDb = false;

/**
 * Normalize page data saved by the user dashboard form.
 * 1. Recursively decode double-encoded JSON strings.
 * 2. Restructure flat item_N_field keys into proper indexed arrays.
 *    e.g. { services: { title: 'x', item_1_title: 'a', item_1_desc: 'b', item_2_title: 'c' } }
 *    becomes { services: [ { title: 'a', description: 'b' }, { title: 'c' } ] }
 *    with section-level keys (title, description) preserved separately.
 */
function normalize_page_data($data) {
    if (!is_array($data)) return $data;

    foreach ($data as $key => &$value) {
        // Decode double-encoded JSON strings
        if (is_string($value) && strlen($value) > 1 && ($value[0] === '[' || $value[0] === '{')) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $value = normalize_page_data($decoded);
                continue;
            }
        }
        if (is_array($value)) {
            $value = normalize_page_data($value);
        }
    }
    unset($value);

    // Restructure flat item_N_field keys into indexed arrays
    foreach ($data as $section => $val) {
        if (!is_array($val)) continue;
        // Check if this section has item_N_ keys
        $items = [];
        $sectionMeta = [];
        $hasItems = false;
        foreach ($val as $k => $v) {
            if (is_string($k) && preg_match('/^item_(\d+)_(.+)$/', $k, $m)) {
                $hasItems = true;
                $idx = (int)$m[1] - 1; // item_1 → index 0
                $field = $m[2];
                // Map flat field names to template field names
                $fieldMap = [
                    'desc' => 'description',
                    'page_hero_text' => 'page_hero_text',
                    'page_detail' => 'page_detail',
                    'page_services' => 'page_services',
                ];
                $field = $fieldMap[$field] ?? $field;
                if (!isset($items[$idx])) $items[$idx] = [];
                $items[$idx][$field] = $v;
            } elseif (is_int($k)) {
                // Already has numeric indexed items (template default format)
                // Skip restructuring for this section
                $hasItems = false;
                break;
            } else {
                $sectionMeta[$k] = $v;
            }
        }
        if ($hasItems && !empty($items)) {
            ksort($items);
            $data[$section] = array_values($items);
        }
    }

    return $data;
}

// Load prospect-specific preview data if available
if ($prospectId) {
    require_once __DIR__ . '/../assets/php/config.php';
    
    $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$connection->connect_error) {
        $connection->set_charset(DB_CHARSET);
        
        // Use direct query — $prospectId is already intval'd so safe to interpolate
        $safeId = (int)$prospectId;
        $pResult = $connection->query("
            SELECT l.business_name, l.email, l.phone,
                   pp.preview_content, t.slug, t.template_type
            FROM leads l
            LEFT JOIN prospects pr ON l.id = pr.leads_id
            LEFT JOIN prospect_previews pp ON pr.id = pp.prospect_id AND pp.is_active = 1
            LEFT JOIN templates t ON pp.template_id = t.id
            WHERE l.id = $safeId
            ORDER BY pp.created_at DESC
            LIMIT 1
        ");
        if ($pResult && ($pRow = $pResult->fetch_assoc())) {
            $businessName = $pRow['business_name'] ?? null;
            $email = $pRow['email'] ?? null;
            $phone = $pRow['phone'] ?? null;
            $previewContent = $pRow['preview_content'] ?? null;
            $templateSlug = $pRow['slug'] ?? null;
            $dbTemplateType = $pRow['template_type'] ?? null;

            // Start with preview_content JSON as the base (richest data source)
            if ($previewContent) {
                $previewData = json_decode($previewContent, true);
                if ($previewData && is_array($previewData)) {
                    // If saved data is from a different template/industry, only apply universal
                    // fields (branding, contact, meta, hero text) — NOT template-specific sections
                    // like services, gallery, stats, testimonials which differ per template.
                    $currentIndustry = preg_replace('/[^a-z0-9_-]/', '', $_GET['industry'] ?? 'lawyers');
                    $savedSlug = $pRow['slug'] ?? '';
                    if ($savedSlug && $savedSlug !== $currentIndustry) {
                        // Cross-template: only carry over universal fields
                        $universalKeys = ['meta', 'branding', 'contact', 'hero', 'about', 'page_structure', 'navigation', 'custom_pages'];
                        foreach ($universalKeys as $uk) {
                            if (isset($previewData[$uk])) {
                                $page[$uk] = $previewData[$uk];
                            }
                        }
                    } else {
                        // Same template or no slug info: apply all data
                        $page = $previewData;
                    }
                    $loadedFromDb = true;
                }
            }
            
            // Layer lead table values on top only if non-empty
            if (!empty($businessName)) {
                $page['meta']['business_name'] = $businessName;
                if (empty($page['meta']['page_title'])) {
                    $page['meta']['page_title'] = $businessName . ' - Professional Services';
                }
            }
            if (!empty($email)) {
                if (empty($page['contact']['email'])) {
                    $page['contact']['email'] = $email;
                }
                if (empty($page['hero']['email'])) {
                    $page['hero']['email'] = $email;
                }
            }
            if (!empty($phone)) {
                if (empty($page['contact']['phone'])) {
                    $page['contact']['phone'] = $phone;
                }
            }
            
            // Use template type from database only if URL didn't specify one
            if ($dbTemplateType && !$hasExplicitType) {
                $templateType = $dbTemplateType;
            }
            
            error_log("preview.php: prospect_id=$prospectId, templateType=$templateType, page keys=" . implode(',', array_keys($page)));
        }
        $connection->close();
    }
}

// Load KF Digitals signed-in user's real content when kf_username is provided
if (!$prospectId && $kfUsername) {
    if (!isset($connection)) {
        require_once __DIR__ . '/../assets/php/config.php';
    }
    $kfConn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$kfConn->connect_error) {
        $kfConn->set_charset(DB_CHARSET);
        // $kfUsername is already regex-stripped to [a-zA-Z0-9_-.] — safe to escape and interpolate
        $safeName = $kfConn->real_escape_string($kfUsername);
        $kfResult = $kfConn->query("
            SELECT ut.content, t.slug, t.template_type
            FROM user_templates ut
            JOIN templates t ON ut.template_id = t.id
            JOIN users u ON ut.user_id = u.id
            WHERE u.username = '$safeName' AND u.is_active = 1
            ORDER BY ut.updated_at DESC
            LIMIT 1
        ");
        if ($kfResult && ($kfRow = $kfResult->fetch_assoc())) {
            $utContent = $kfRow['content'] ?? null;
            $utSlug = $kfRow['slug'] ?? null;
            $utTemplateType = $kfRow['template_type'] ?? null;
            if ($utContent) {
                $parsed = json_decode($utContent, true);
                if (is_array($parsed)) {
                    // If saved user template is from a different industry, only apply universal fields
                    $currentIndustry = preg_replace('/[^a-z0-9_-]/', '', $_GET['industry'] ?? 'lawyers');
                    if ($utSlug && $utSlug !== $currentIndustry) {
                        $universalKeys = ['meta', 'branding', 'contact', 'hero', 'about', 'page_structure', 'navigation', 'custom_pages'];
                        foreach ($universalKeys as $uk) {
                            if (isset($parsed[$uk])) {
                                $page[$uk] = $parsed[$uk];
                            }
                        }
                    } else {
                        $page = $parsed;
                    }
                    $loadedFromDb = true;
                }
            }
            if ($utTemplateType && !$hasExplicitType) {
                $templateType = $utTemplateType;
            }
        }
        $kfConn->close();
    }
}

// Apply query-param overrides (from Make It For Me / edit form on showcase page)
if (!empty($_GET['bname'])) {
    $page['branding']['business_name'] = $_GET['bname'];
    $page['meta']['title'] = $_GET['bname'] . ' - Professional Services';
    $page['meta']['business_name'] = $_GET['bname'];
}
if (!empty($_GET['tagline'])) {
    $page['branding']['tagline'] = $_GET['tagline'];
    $page['hero']['tagline'] = $_GET['tagline'];
    $page['hero']['subheadline'] = $_GET['tagline'];
}
if (!empty($_GET['phone'])) {
    $page['contact']['phone'] = $_GET['phone'];
}
if (!empty($_GET['email'])) {
    $page['contact']['email'] = $_GET['email'];
    $page['hero']['email'] = $_GET['email'];
}
if (!empty($_GET['address'])) {
    $page['contact']['address_1'] = $_GET['address'];
    $page['contact']['address'] = ['line1' => $_GET['address'], 'line2' => ''];
}
if (!empty($_GET['bio'])) {
    $page['about']['bio'] = $_GET['bio'];
    $page['about']['description'] = $_GET['bio'];
}

// Normalize any double-encoded JSON strings and flat item_N_ keys from saved template content
require_once __DIR__ . '/../assets/php/normalize_content.php';
if (!empty($page)) {
    $page = normalize_template_content($page);
    $page['_from_db'] = $loadedFromDb;
}

// Determine which template to load based on type
$industry = preg_replace('/[^a-z0-9_-]/', '', $_GET['industry'] ?? 'lawyers');
$templateFile = '';
switch ($templateType) {
    case 'full-site':
    case 'full-website':
        $templateFile = __DIR__ . "/../templates/{$industry}/full-site.php";
        break;
    case 'landing-page':
    default:
        $templateFile = __DIR__ . "/../templates/{$industry}/landing-page.php";
        break;
}

// Fallback to lawyers if industry template doesn't exist
if (!file_exists($templateFile)) {
    switch ($templateType) {
        case 'full-site':
        case 'full-website':
            $templateFile = __DIR__ . '/../templates/lawyers/full-site.php';
            break;
        case 'landing-page':
        default:
            $templateFile = __DIR__ . '/../templates/lawyers/landing-page.php';
            break;
    }
}

// Check if template file exists
if (!file_exists($templateFile)) {
    // Fallback to a simple error page
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Template Not Found</title>
        <style>
            body {
                font-family: 'Inter', sans-serif;
                background: linear-gradient(135deg, #0a0a0a 0%, #111827 100%);
                color: white;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0;
            }
            .error-card {
                background: rgba(255,255,255,0.1);
                padding: 3rem;
                border-radius: 20px;
                text-align: center;
                max-width: 500px;
            }
            h1 { color: #00D4FF; margin-bottom: 1rem; }
            p { color: #9CA3AF; margin-bottom: 2rem; }
            a {
                display: inline-block;
                background: linear-gradient(135deg, #00D4FF, #8B5CF6);
                color: white;
                padding: 0.75rem 2rem;
                border-radius: 10px;
                text-decoration: none;
                font-weight: 600;
            }
        </style>
    </head>
    <body>
        <div class="error-card">
            <h1>Template Not Found</h1>
            <p>The requested template "<?= htmlspecialchars($templateType) ?>" could not be found.</p>
            <a href="/pages/home.php">Back to Templates</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Set add-on feature flags for preview mode
// Enable blog/shop/chatbot nav items so the full template is showcased
$chatbot_active = true;
$ecommerce_active = true;
$blog_active = true;

// Preview mock data (industry-aware) — shared with FunnelController previews
require_once __DIR__ . '/../assets/php/preview_mock_data.php';
$mockBlogPosts    = preview_mock_blog_posts($industry);
$mockShopProducts = preview_mock_shop_products($industry);

// Capture template output and inject mock data before blog/shop JS loads
ob_start();
include $templateFile;
$previewOutput = ob_get_clean();

$blogMockScript = '<script>
(function(){
  var bp = ' . json_encode($mockBlogPosts) . ';
  if (window.BLOG_DATA) { window.BLOG_DATA.mock_posts = bp; window.BLOG_DATA.mock_categories = []; }
})();
</script>';

$shopMockScript = '<script>
(function(){
  var sp = ' . json_encode($mockShopProducts) . ';
  if (window.SHOP_DATA) { window.SHOP_DATA.mock_products = sp; }
})();
</script>';

// Inject each mock script immediately before its respective JS file
$previewOutput = preg_replace(
    '/<script src="https:\/\/test\.kfdigitals\.com\/assets\/js\/template-blog\.js"><\/script>/',
    $blogMockScript . "\n    " . '<script src="https://test.kfdigitals.com/assets-sales/js/template-blog.js"></script>',
    $previewOutput, 1
);
echo preg_replace(
    '/<script src="https:\/\/test\.kfdigitals\.com\/assets\/js\/template-shop\.js"><\/script>/',
    $shopMockScript . "\n    " . '<script src="https://test.kfdigitals.com/assets-sales/js/template-shop.js"></script>',
    $previewOutput, 1
);
exit;
