<?php
/**
 * Sales Portal - Public Blog API
 * Serves a site owner's published blog content to their live template pages.
 * Called internally by index.php for /api/blog/* requests.
 *
 * Endpoints (all GET, all public — only published content is exposed):
 *   /api/blog/posts?user_id=&page=&limit=&category=&search=&slug=
 *   /api/blog/categories?user_id=
 *   /api/blog/settings?user_id=
 */

require_once __DIR__ . '/../assets/php/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Resolve sub-route from the request path: /api/blog/<resource>
$uri = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$resource = preg_replace('#^api/blog/?#', '', $uri);
$resource = trim($resource, '/');

function blog_db() {
    $c = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($c->connect_error) { return null; }
    $c->set_charset(DB_CHARSET);
    return $c;
}

function blog_json($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$conn = blog_db();
if (!$conn) {
    blog_json(['success' => false, 'message' => 'Service unavailable'], 503);
}

$userId = (int) ($_GET['user_id'] ?? 0);
if ($userId <= 0) {
    blog_json(['success' => false, 'message' => 'user_id required'], 400);
}

// Blog is only served when the owner has the blog add-on AND it is enabled.
$hasBlog = false;
$stmt = $conn->prepare("SELECT COUNT(*) FROM user_addons ua JOIN addons a ON ua.addon_id = a.id WHERE ua.user_id = ? AND a.slug = 'blog' AND ua.status = 'active'");
$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result($cnt);
$stmt->fetch();
$stmt->close();
$hasBlog = $cnt > 0;

$settings = null;
$stmt = $conn->prepare("SELECT blog_name, blog_description, posts_per_page, blog_enabled FROM blog_settings WHERE user_id = ? LIMIT 1");
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($bn, $bd, $ppp, $be);
    if ($stmt->fetch()) {
        $settings = ['blog_name' => $bn, 'blog_description' => $bd, 'posts_per_page' => (int) $ppp, 'blog_enabled' => (int) $be];
    }
    $stmt->close();
}

if ($settings && !$settings['blog_enabled']) {
    $hasBlog = false;
}

switch ($resource) {
    case 'posts':
        if (!$hasBlog) {
            blog_json(['success' => false, 'message' => 'Blog not enabled'], 403);
        }
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = $settings['posts_per_page'] ?? 10;
        $perPage = max(1, min(50, (int) ($_GET['limit'] ?? $perPage)));
        $offset  = ($page - 1) * $perPage;

        $where  = 'user_id = ? AND status = \'published\'';
        $types  = 'i';
        $params = [$userId];

        if (!empty($_GET['category'])) {
            $where .= ' AND category_id = ?';
            $types .= 'i';
            $params[] = (int) $_GET['category'];
        }
        if (!empty($_GET['slug'])) {
            $where .= ' AND slug = ?';
            $types .= 's';
            $params[] = $_GET['slug'];
        }
        if (!empty($_GET['search'])) {
            $where .= ' AND (title LIKE ? OR excerpt LIKE ?)';
            $types .= 'ss';
            $s = '%' . $_GET['search'] . '%';
            $params[] = $s;
            $params[] = $s;
        }

        $total = 0;
        $cnt = $conn->prepare("SELECT COUNT(*) FROM blog_posts WHERE $where");
        $cnt->bind_param($types, ...$params);
        $cnt->execute();
        $cnt->bind_result($total);
        $cnt->fetch();
        $cnt->close();

        $sql = "SELECT id, title, slug, excerpt, content, featured_image, category_id, published_at, created_at
                FROM blog_posts WHERE $where
                ORDER BY COALESCE(published_at, created_at) DESC
                LIMIT ? OFFSET ?";
        $types .= 'ii';
        $params[] = $perPage;
        $params[] = $offset;
        $q = $conn->prepare($sql);
        $q->bind_param($types, ...$params);
        $q->execute();
        $meta = $q->result_metadata();
        $row = [];
        $fields = [];
        while ($f = $meta->fetch_field()) { $row[$f->name] = null; $fields[] = &$row[$f->name]; }
        $q->store_result();
        call_user_func_array([$q, 'bind_result'], $fields);
        $posts = [];
        while ($q->fetch()) { $r = []; foreach ($row as $k => $v) { $r[$k] = $v; } $posts[] = $r; }
        $q->close();

        blog_json([
            'success' => true,
            'posts'   => $posts,
            'pagination' => [
                'page'  => $page,
                'limit' => $perPage,
                'total' => $total,
                'pages' => (int) ceil($total / $perPage),
            ],
        ]);
        break;

    case 'categories':
        if (!$hasBlog) {
            blog_json(['success' => false, 'message' => 'Blog not enabled'], 403);
        }
        $q = $conn->prepare("SELECT c.id, c.name, c.slug, COUNT(p.id) AS post_count
                             FROM blog_categories c
                             LEFT JOIN blog_posts p ON p.category_id = c.id AND p.status = 'published'
                             WHERE c.user_id = ?
                             GROUP BY c.id ORDER BY c.name");
        $q->bind_param('i', $userId);
        $q->execute();
        $meta = $q->result_metadata();
        $row = [];
        $fields = [];
        while ($f = $meta->fetch_field()) { $row[$f->name] = null; $fields[] = &$row[$f->name]; }
        $q->store_result();
        call_user_func_array([$q, 'bind_result'], $fields);
        $cats = [];
        while ($q->fetch()) { $r = []; foreach ($row as $k => $v) { $r[$k] = $v; } $cats[] = $r; }
        $q->close();
        blog_json(['success' => true, 'categories' => $cats]);
        break;

    case 'settings':
        if (!$hasBlog) {
            blog_json(['success' => false, 'message' => 'Blog not enabled'], 403);
        }
        blog_json(['success' => true, 'settings' => $settings ?? (object) []]);
        break;

    default:
        blog_json(['success' => false, 'message' => 'Unknown blog endpoint'], 404);
}
