<?php
/**
 * KF Digitals 2.0 - API Router
 * Handles all AJAX requests and API endpoints
 */

// Always suppress HTML error output for API endpoints so JSON is never corrupted.
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

// Note: mysqli_report(MYSQLI_REPORT_OFF) is now set centrally in config.php
// so every entry point (router, va/dashboard.php, etc.) gets uniform behavior.

// Prevent caching
header("Cache-Control: no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: Wed, 11 Jan 1984 05:00:00 GMT");

// Initialize session
init_session();

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// CORS handling for public booking endpoints (cross-origin from user subdomains)
$publicActions = ['submit_booking'];
if (in_array($action, $publicActions)) {
    // Allow requests from any kfdigitals.com subdomain
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (preg_match('/\.kfdigitals\.com$/', $origin) || $origin === 'https://kfdigitals.com') {
        header("Access-Control-Allow-Origin: $origin");
        header('Access-Control-Allow-Credentials: true');
    } else {
        header('Access-Control-Allow-Origin: *');
    }
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    
    // Handle preflight OPTIONS request
    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

// CSRF validation for POST/PUT/DELETE requests (skip for public actions)
if (in_array($method, ['POST', 'PUT', 'DELETE']) && !in_array($action, ['login', ...$publicActions])) {
    $csrf_token = $_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        json_response(['success' => false, 'message' => 'Invalid CSRF token'], 403);
    }
}

// Route the request
switch ($action) {
    // ============================================
    // AUTHENTICATION
    // ============================================
    
    case 'login':
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);
        
        $result = login($email, $password, $remember);

        // Auto-provision the blog add-on for new/existing users (it's free)
        if ($result['success'] && !empty($result['user_id'])) {
            $provision_uid = intval($result['user_id']);
            $pconn = get_db_connection();
            $pstmt = $pconn->prepare("
                INSERT IGNORE INTO user_addons (user_id, addon_id, status)
                SELECT ?, a.id, 'active'
                FROM addons a
                WHERE a.slug = 'blog' AND a.is_active = 1
                  AND NOT EXISTS (
                      SELECT 1 FROM user_addons ua2
                      WHERE ua2.user_id = ? AND ua2.addon_id = a.id AND ua2.status = 'active'
                  )
            ");
            if ($pstmt) {
                $pstmt->bind_param('ii', $provision_uid, $provision_uid);
                $pstmt->execute();
                $pstmt->close();
            }
            close_db_connection($pconn);
        }

        json_response($result, $result['success'] ? 200 : 401);
        break;
        
    case 'logout':
        logout();
        json_response(['success' => true, 'message' => 'Logged out successfully']);
        break;
        
    case 'check_auth':
        $user = get_logged_in_user();
        json_response([
            'success' => true,
            'authenticated' => $user !== null,
            'user' => $user
        ]);
        break;
        
    case 'update_password':
        require_auth_api();
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $user = get_logged_in_user();
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        
        $result = update_password($user['id'], $current, $new);
        json_response($result, $result['success'] ? 200 : 400);
        break;
    
    // ============================================
    // USER MANAGEMENT (Admin only)
    // ============================================
    
    case 'get_users':
        require_auth_api();
        $auth_user = get_logged_in_user();
        if ($auth_user['role'] !== 'admin') {
            json_response(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        
        $connection = get_db_connection();
        $role_filter = $_GET['role'] ?? null;
        $search = $_GET['search'] ?? '';
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = min(100, max(10, intval($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        
        $where = "1=1";
        $params = [];
        $types = "";
        
        if ($role_filter) {
            $where .= " AND role = ?";
            $params[] = $role_filter;
            $types .= "s";
        }
        
        if ($search) {
            $where .= " AND (username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
            $search_param = "%$search%";
            $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
            $types .= "ssss";
        }
        
        // Get total count
        $count_sql = "SELECT COUNT(*) as total FROM users WHERE $where";
        $stmt = $connection->prepare($count_sql);
        if ($params) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $stmt->bind_result($total);
        $stmt->fetch();
        $stmt->close();
        
        // Get users
        $sql = "SELECT id, username, email, role, first_name, last_name, phone, is_active, last_login, created_at 
                FROM users WHERE $where ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= "ii";
        
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $users = stmt_fetch_all($stmt);
        $stmt->close();
        
        json_response([
            'success' => true,
            'users' => $users,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
        break;
        
    case 'create_user':
        require_auth_api('admin');
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $result = register_user($_POST);
        json_response($result, $result['success'] ? 201 : 400);
        break;
        
    case 'update_user':
        require_auth_api('admin');
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $user_id = intval($_POST['user_id'] ?? 0);
        if (!$user_id) {
            json_response(['success' => false, 'message' => 'User ID required'], 400);
        }
        
        $connection = get_db_connection();
        $updates = [];
        $params = [];
        $types = "";
        
        $allowed_fields = ['first_name', 'last_name', 'phone', 'role', 'is_active'];
        foreach ($allowed_fields as $field) {
            if (isset($_POST[$field])) {
                $updates[] = "$field = ?";
                $params[] = $_POST[$field];
                $types .= $field === 'is_active' ? 'i' : 's';
            }
        }
        
        if (empty($updates)) {
            json_response(['success' => false, 'message' => 'No fields to update'], 400);
        }
        
        $params[] = $user_id;
        $types .= "i";
        
        $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            $stmt->close();
            log_activity('user_updated', 'user', $user_id);
            json_response(['success' => true, 'message' => 'User updated successfully']);
        } else {
            $stmt->close();
            json_response(['success' => false, 'message' => 'Failed to update user'], 500);
        }
        break;
        
    case 'delete_user':
        require_auth_api('admin');
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $user_id = intval($_POST['user_id'] ?? 0);
        $current_user = get_logged_in_user();
        
        if ($user_id === $current_user['id']) {
            json_response(['success' => false, 'message' => 'Cannot delete your own account'], 400);
        }
        
        $connection = get_db_connection();
        $stmt = $connection->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $stmt->close();
            log_activity('user_deleted', 'user', $user_id);
            json_response(['success' => true, 'message' => 'User deleted successfully']);
        } else {
            $stmt->close();
            json_response(['success' => false, 'message' => 'User not found or already deleted'], 404);
        }
        break;
    
    // ============================================
    // VA ASSIGNMENTS (Admin only)
    // ============================================
    
    case 'get_va_assignments':
        require_auth_api('admin');
        
        $va_id = intval($_GET['va_id'] ?? 0);
        if (!$va_id) {
            json_response(['success' => false, 'message' => 'VA ID required'], 400);
        }
        
        $users = get_va_assigned_users($va_id);
        json_response(['success' => true, 'users' => $users]);
        break;
        
    case 'assign_va':
        require_auth_api('admin');
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $va_id = intval($_POST['va_id'] ?? 0);
        $user_id = intval($_POST['user_id'] ?? 0);
        $current_user = get_logged_in_user();
        
        $permissions = [
            'can_edit_templates' => isset($_POST['can_edit_templates']) ? 1 : 0,
            'can_view_analytics' => isset($_POST['can_view_analytics']) ? 1 : 0,
            'can_manage_subscription' => isset($_POST['can_manage_subscription']) ? 1 : 0
        ];
        
        $result = assign_va_to_user($va_id, $user_id, $permissions, $current_user['id']);
        json_response($result, $result['success'] ? 200 : 400);
        break;
        
    case 'remove_va_assignment':
        require_auth_api('admin');
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $va_id = intval($_POST['va_id'] ?? 0);
        $user_id = intval($_POST['user_id'] ?? 0);
        
        if (remove_va_assignment($va_id, $user_id)) {
            json_response(['success' => true, 'message' => 'Assignment removed']);
        } else {
            json_response(['success' => false, 'message' => 'Failed to remove assignment'], 500);
        }
        break;

    case 'get_va_permissions':
        require_auth_api();
        $va_id = intval($_GET['va_id'] ?? 0);
        if (!$va_id) { json_response(['success' => false, 'message' => 'VA ID required'], 400); }

        $connection = get_db_connection();
        $stmt = $connection->prepare("SELECT can_view_leads, can_edit_leads, can_add_leads, can_view_templates, can_edit_templates, can_view_activity, can_view_calendar FROM va_permissions WHERE va_id = ?");
        $stmt->bind_param('i', $va_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($vl, $el, $al, $vt, $et, $va, $vc);
            $stmt->fetch();
            $perms = ['can_view_leads'=>$vl,'can_edit_leads'=>$el,'can_add_leads'=>$al,'can_view_templates'=>$vt,'can_edit_templates'=>$et,'can_view_activity'=>$va,'can_view_calendar'=>$vc];
        } else {
            $perms = ['can_view_leads'=>1,'can_edit_leads'=>1,'can_add_leads'=>0,'can_view_templates'=>1,'can_edit_templates'=>1,'can_view_activity'=>1,'can_view_calendar'=>1];
        }
        $stmt->close();
        close_db_connection($connection);
        json_response(['success' => true, 'permissions' => $perms]);
        break;

    case 'update_va_permissions':
        require_auth_api('admin');
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $va_id = intval($_POST['va_id'] ?? 0);
        if (!$va_id) { json_response(['success' => false, 'message' => 'VA ID required'], 400); }

        $can_view_leads = isset($_POST['can_view_leads']) ? intval($_POST['can_view_leads']) : 1;
        $can_edit_leads = isset($_POST['can_edit_leads']) ? intval($_POST['can_edit_leads']) : 1;
        $can_add_leads = isset($_POST['can_add_leads']) ? intval($_POST['can_add_leads']) : 0;
        $can_view_templates = isset($_POST['can_view_templates']) ? intval($_POST['can_view_templates']) : 1;
        $can_edit_templates = isset($_POST['can_edit_templates']) ? intval($_POST['can_edit_templates']) : 1;
        $can_view_activity = isset($_POST['can_view_activity']) ? intval($_POST['can_view_activity']) : 1;
        $can_view_calendar = isset($_POST['can_view_calendar']) ? intval($_POST['can_view_calendar']) : 1;

        $connection = get_db_connection();
        $stmt = $connection->prepare("INSERT INTO va_permissions (va_id, can_view_leads, can_edit_leads, can_add_leads, can_view_templates, can_edit_templates, can_view_activity, can_view_calendar) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE can_view_leads=VALUES(can_view_leads), can_edit_leads=VALUES(can_edit_leads), can_add_leads=VALUES(can_add_leads), can_view_templates=VALUES(can_view_templates), can_edit_templates=VALUES(can_edit_templates), can_view_activity=VALUES(can_view_activity), can_view_calendar=VALUES(can_view_calendar)");
        $stmt->bind_param('iiiiiiii', $va_id, $can_view_leads, $can_edit_leads, $can_add_leads, $can_view_templates, $can_edit_templates, $can_view_activity, $can_view_calendar);
        $stmt->execute();
        $stmt->close();
        close_db_connection($connection);
        json_response(['success' => true, 'message' => 'VA permissions updated']);
        break;
    
    // ============================================
    // PERMISSIONS (Admin only)
    // ============================================
    
    case 'get_permissions':
        require_auth_api('admin');
        
        $user_id = intval($_GET['user_id'] ?? 0);
        if (!$user_id) {
            json_response(['success' => false, 'message' => 'User ID required'], 400);
        }
        
        $connection = get_db_connection();
        $stmt = $connection->prepare("SELECT permission_key, is_granted FROM user_permissions WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        $permissions = [];
        $stmt->bind_result($permission_key, $is_granted);
        
        while ($stmt->fetch()) {
            $permissions[] = [
                'permission_key' => $permission_key,
                'is_granted' => $is_granted
            ];
        }
        $stmt->close();
        
        json_response(['success' => true, 'permissions' => $permissions]);
        break;
        
    case 'update_permission':
        require_auth_api('admin');
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $user_id = intval($_POST['user_id'] ?? 0);
        $permission_key = $_POST['permission_key'] ?? '';
        $is_granted = isset($_POST['is_granted']) && $_POST['is_granted'];
        $current_user = get_logged_in_user();
        
        if ($is_granted) {
            $result = grant_permission($user_id, $permission_key, $current_user['id']);
        } else {
            $result = revoke_permission($user_id, $permission_key);
        }
        
        json_response([
            'success' => $result,
            'message' => $result ? 'Permission updated' : 'Failed to update permission'
        ]);
        break;
    
    // ============================================
    // TEMPLATES
    // ============================================
    
    case 'get_templates':
        $connection = get_db_connection();
        $industry = $_GET['industry'] ?? null;
        
        $sql = "SELECT t.*, i.name as industry_name, i.slug as industry_slug 
                FROM templates t 
                JOIN industries i ON t.industry_id = i.id 
                WHERE t.is_active = 1";
        
        if ($industry) {
            $sql .= " AND i.slug = ?";
            $stmt = $connection->prepare($sql . " ORDER BY t.sort_order ASC");
            $stmt->bind_param("s", $industry);
        } else {
            $stmt = $connection->prepare($sql . " ORDER BY t.sort_order ASC");
        }
        
        $stmt->execute();
        $templates = stmt_fetch_all($stmt);
        $stmt->close();
        
        // Parse JSON fields
        foreach ($templates as &$template) {
            if (isset($template['base_content'])) $template['base_content'] = json_decode($template['base_content'], true);
            if (isset($template['default_colors'])) $template['default_colors'] = json_decode($template['default_colors'], true);
        }
        
        json_response(['success' => true, 'templates' => $templates]);
        break;
        
    case 'get_template':
        $template_id = intval($_GET['id'] ?? 0);
        if (!$template_id) {
            json_response(['success' => false, 'message' => 'Template ID required'], 400);
        }
        
        $connection = get_db_connection();
        $stmt = $connection->prepare("
            SELECT t.*, i.name as industry_name, i.slug as industry_slug 
            FROM templates t 
            JOIN industries i ON t.industry_id = i.id 
            WHERE t.id = ? AND t.is_active = 1
        ");
        $stmt->bind_param("i", $template_id);
        $stmt->execute();
        $template = stmt_fetch_assoc($stmt);
        $stmt->close();
        
        if (!$template) {
            json_response(['success' => false, 'message' => 'Template not found'], 404);
        }
        
        $template['base_content'] = json_decode($template['base_content'], true);
        $template['default_colors'] = json_decode($template['default_colors'], true);
        
        json_response(['success' => true, 'template' => $template]);
        break;

    case 'create_template':
        require_auth_api('admin');
        $connection = get_db_connection();

        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $industry_id = (int)($_POST['industry_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $thumbnail_url = trim($_POST['thumbnail_url'] ?? '');
        $base_content = $_POST['base_content'] ?? '{}';
        $default_colors = $_POST['default_colors'] ?? null;
        $is_featured = (int)($_POST['is_featured'] ?? 0);

        if (empty($name) || empty($slug) || !$industry_id) {
            json_response(['success' => false, 'message' => 'Name, slug, and industry are required'], 400);
        }

        // Validate JSON
        json_decode($base_content);
        if (json_last_error() !== JSON_ERROR_NONE) {
            json_response(['success' => false, 'message' => 'Invalid base_content JSON'], 400);
        }

        // Check slug uniqueness
        $stmt = $connection->prepare("SELECT id FROM templates WHERE slug = ?");
        $stmt->bind_param('s', $slug);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $stmt->close();
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Template slug already exists'], 400);
        }
        $stmt->close();

        $stmt = $connection->prepare("INSERT INTO templates (industry_id, name, slug, description, thumbnail_url, base_content, default_colors, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('issssssi', $industry_id, $name, $slug, $description, $thumbnail_url, $base_content, $default_colors, $is_featured);
        $stmt->execute();
        $new_id = $stmt->insert_id;
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'message' => 'Template created', 'id' => $new_id]);
        break;
    
    // ============================================
    // USER TEMPLATES
    // ============================================
    
    case 'get_user_template':
        require_auth_api();
        
        $user = get_logged_in_user();
        $target_user_id = intval($_GET['user_id'] ?? $user['id']);
        
        // Check access
        if ($user['role'] === 'user' && $target_user_id !== $user['id']) {
            json_response(['success' => false, 'message' => 'Access denied'], 403);
        }
        
        if ($user['role'] === 'va') {
            $access = can_va_access_user($user['id'], $target_user_id);
            if (!$access) {
                json_response(['success' => false, 'message' => 'Access denied'], 403);
            }
        }
        
        $connection = get_db_connection();
        $stmt = $connection->prepare("
            SELECT ut.*, t.name as template_name, t.slug as template_slug, t.template_type
            FROM user_templates ut
            JOIN templates t ON ut.template_id = t.id
            WHERE ut.user_id = ?
            ORDER BY ut.updated_at DESC
        ");
        $stmt->bind_param("i", $target_user_id);
        $stmt->execute();
        $all_templates = stmt_fetch_all($stmt);
        $stmt->close();

        // Decode content for each template
        $user_templates = [];
        foreach ($all_templates as $ut) {
            $ut['content'] = json_decode($ut['content'], true);
            $user_templates[] = $ut;
        }

        // Primary template (backward compat)
        $user_template = !empty($user_templates) ? $user_templates[0] : null;
        
        json_response(['success' => true, 'user_template' => $user_template, 'user_templates' => $user_templates]);
        break;
        
    case 'create_user_template':
        require_auth_api();
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $user = get_logged_in_user();
        $user_id_param = $_POST['user_id'] ?? '';
        $template_id = intval($_POST['template_id'] ?? 0);
        $meta = $_POST['meta'] ?? [];
        
        // Parse user_id (can be "prospect_123" or numeric)
        if (strpos($user_id_param, 'prospect_') === 0) {
            $target_user_id = intval(substr($user_id_param, 9)); // Extract number from "prospect_123"
            $is_prospect = true;
        } else {
            $target_user_id = intval($user_id_param);
            $is_prospect = false;
        }
        
        if (!$target_user_id || !$template_id) {
            json_response(['success' => false, 'message' => 'User ID and Template ID are required'], 400);
        }
        
        // Check access
        if ($user['role'] === 'user' && $target_user_id !== $user['id']) {
            json_response(['success' => false, 'message' => 'Access denied'], 403);
        }
        
        if ($user['role'] === 'va') {
            if ($is_prospect) {
                // For prospects, check if VA is assigned to this lead
                $connection = get_db_connection();
                $check = $connection->prepare("SELECT id FROM leads WHERE id = ? AND assigned_va = ?");
                $check->bind_param('ii', $target_user_id, $user['id']);
                $check->execute();
                $check->store_result();
                if ($check->num_rows === 0) {
                    $check->close();
                    close_db_connection($connection);
                    json_response(['success' => false, 'message' => 'Access denied - lead not assigned to you'], 403);
                }
                $check->close();
            } else {
                $access = can_va_access_user($user['id'], $target_user_id);
                if (!$access || !$access['can_edit_templates']) {
                    json_response(['success' => false, 'message' => 'Access denied'], 403);
                }
            }
        }
        
        $connection = get_db_connection();
        
        // Get base template content
        $stmt = $connection->prepare("SELECT base_content FROM templates WHERE id = ?");
        $stmt->bind_param('i', $template_id);
        $stmt->execute();
        $template_result = stmt_fetch_assoc($stmt);
        $stmt->close();
        
        if (!$template_result) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Template not found'], 404);
        }
        
        $base_content = $template_result['base_content'];
        
        // Merge meta data into template content if provided
        if (!empty($meta) && is_array($meta)) {
            $content_array = json_decode($base_content, true);
            if ($content_array) {
                if (isset($meta['business_name'])) {
                    $content_array['meta']['business_name'] = $meta['business_name'];
                }
                $base_content = json_encode($content_array);
            }
        }
        
        // Create new user template
        $slug = $is_prospect ? 'home' : 'home'; // Default slug
        $status = 'draft';
        
        $stmt = $connection->prepare("INSERT INTO user_templates (user_id, template_id, slug, content, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('iisss', $target_user_id, $template_id, $slug, $base_content, $status);
        $stmt->execute();
        $new_id = $stmt->insert_id;
        $stmt->close();
        
        close_db_connection($connection);
        
        json_response(['success' => true, 'message' => 'Template created successfully', 'user_template_id' => $new_id]);
        break;
        
    case 'save_user_template':
        require_auth_api();
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $user = get_logged_in_user();
        $target_user_id = intval($_POST['user_id'] ?? $user['id']);
        $template_id = intval($_POST['template_id'] ?? 0);
        $content = $_POST['content'] ?? '';
        $slug = trim($_POST['slug'] ?? 'home');
        $domain_provided = array_key_exists('domain', $_POST);
        $domain = trim($_POST['domain'] ?? '');
        if (empty($slug)) $slug = 'home';
        if ($domain !== '') {
            // Add scheme so parse_url works on bare hostnames like "example.com"
            $domainInput = preg_match('#^https?://#i', $domain) ? $domain : 'https://' . $domain;
            $parsed = parse_url($domainInput);
            $host = strtolower(trim($parsed['host'] ?? ''));
            // Reject anything that isn't a plain valid hostname (no paths, ports, fragments)
            if (!$host || !preg_match('/^(?:[a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i', $host)) {
                json_response(['success' => false, 'message' => 'Invalid domain — enter just the hostname, e.g. example.com'], 400);
            }
            $domain = $host;
        } else {
            // When domain key is absent from POST, preserve existing domain (set later after SELECT)
            $domain = null;
        }
        
        // Check access
        if ($user['role'] === 'user' && $target_user_id !== $user['id']) {
            json_response(['success' => false, 'message' => 'Access denied'], 403);
        }
        
        if ($user['role'] === 'va') {
            $access = can_va_access_user($user['id'], $target_user_id);
            if (!$access || !$access['can_edit_templates']) {
                json_response(['success' => false, 'message' => 'Access denied'], 403);
            }
        }
        
        // Validate content JSON
        $content_array = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            json_response(['success' => false, 'message' => 'Invalid content JSON'], 400);
        }
        
        $connection = get_db_connection();
        if (!$connection) {
            json_response(['success' => false, 'message' => 'Database unavailable, please try again'], 503);
        }

        try {

        // Detect whether the domain column exists yet (migration may not have run)
        $col_check = $connection->query("SHOW COLUMNS FROM user_templates LIKE 'domain'");
        $has_domain_col = $col_check && $col_check->num_rows > 0;

        // Check if user already has a template with this slug.
        // Intentionally exclude the `content` LONGTEXT column — bind_result() without
        // store_result() causes PHP to pre-allocate the full 4 GB LONGTEXT max buffer.
        $select_cols = $has_domain_col ? 'id, status, domain' : 'id, status';
        $stmt = $connection->prepare("SELECT {$select_cols} FROM user_templates WHERE user_id = ? AND slug = ? LIMIT 1");
        if (!$stmt) {
            json_response(['success' => false, 'message' => 'Query prepare failed: ' . $connection->error], 500);
        }
        $stmt->bind_param('is', $target_user_id, $slug);
        $stmt->execute();
        $stmt->store_result();
        if ($has_domain_col) {
            $stmt->bind_result($ex_id, $ex_status, $ex_domain);
        } else {
            $stmt->bind_result($ex_id, $ex_status);
            $ex_domain = null;
        }
        $found = $stmt->fetch();
        $stmt->close();

        $existing = $found ? [
            'id'     => $ex_id,
            'status' => $ex_status,
            'domain' => $ex_domain,
        ] : null;

        // Preserve existing domain when the 'domain' key was not sent in POST at all
        if ($existing && !$domain_provided && $existing['domain']) {
            $domain = $existing['domain'];
        }

        if ($existing) {
            // Update existing
            if ($has_domain_col) {
                $stmt = $connection->prepare("
                    UPDATE user_templates
                    SET content = ?, template_id = ?, domain = ?, last_edited_by = ?, updated_at = NOW()
                    WHERE user_id = ? AND slug = ?
                ");
                $stmt->bind_param('sisiis', $content, $template_id, $domain, $user['id'], $target_user_id, $slug);
            } else {
                $stmt = $connection->prepare("
                    UPDATE user_templates
                    SET content = ?, template_id = ?, last_edited_by = ?, updated_at = NOW()
                    WHERE user_id = ? AND slug = ?
                ");
                $stmt->bind_param('siiis', $content, $template_id, $user['id'], $target_user_id, $slug);
            }
        } else {
            // Create new
            if ($has_domain_col) {
                $stmt = $connection->prepare("
                    INSERT INTO user_templates (user_id, template_id, slug, content, domain, last_edited_by)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param('iisssi', $target_user_id, $template_id, $slug, $content, $domain, $user['id']);
            } else {
                $stmt = $connection->prepare("
                    INSERT INTO user_templates (user_id, template_id, slug, content, last_edited_by)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->bind_param('iissi', $target_user_id, $template_id, $slug, $content, $user['id']);
            }
        }

        if ($stmt->execute()) {
            $template_id = $existing ? $existing['id'] : $stmt->insert_id;
            $stmt->close();

            // Log edit history (non-fatal — if the table doesn't exist yet, skip gracefully)
            try {
                $changes = json_encode(['content' => $content_array]);
                $hist = $connection->prepare("
                    INSERT INTO template_edit_history (user_template_id, edited_by, changes)
                    VALUES (?, ?, ?)
                ");
                $ut_id = $existing ? $existing['id'] : $template_id;
                if ($hist) {
                    $hist->bind_param('iis', $ut_id, $user['id'], $changes);
                    $hist->execute();
                    $hist->close();
                }
            } catch (\Throwable $histErr) {
                error_log('template_edit_history insert skipped: ' . $histErr->getMessage());
            }

            // Log activity (non-fatal — activity_log table may not exist on all environments)
            try {
                log_activity('template_saved', 'user_template', $target_user_id);
            } catch (\Throwable $logErr) {
                error_log('log_activity skipped in save_user_template: ' . $logErr->getMessage());
            }

            json_response([
                'success'    => true,
                'message'    => 'Template saved successfully',
                'domain'     => $domain,
                'content'    => $content_array,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        } else {
            $dbErr = $connection->error;
            $stmt->close();
            json_response(['success' => false, 'message' => 'Failed to save template: ' . $dbErr], 500);
        }

        } catch (\Throwable $e) {
            error_log('save_user_template error: ' . $e->getMessage());
            json_response(['success' => false, 'message' => 'Save failed: ' . $e->getMessage()], 500);
        }
        break;
        
    case 'publish_user_template':
        require_auth_api();
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $user = get_logged_in_user();
        $target_user_id = intval($_POST['user_id'] ?? $user['id']);
        
        // Check access (same as save)
        if ($user['role'] === 'user' && $target_user_id !== $user['id']) {
            json_response(['success' => false, 'message' => 'Access denied'], 403);
        }
        
        if ($user['role'] === 'va') {
            $access = can_va_access_user($user['id'], $target_user_id);
            if (!$access || !$access['can_edit_templates']) {
                json_response(['success' => false, 'message' => 'Access denied'], 403);
            }
        }
        
        $connection = get_db_connection();
        $stmt = $connection->prepare("
            UPDATE user_templates 
            SET status = 'published', published_at = NOW(), updated_at = NOW()
            WHERE user_id = ?
        ");
        $stmt->bind_param("i", $target_user_id);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $stmt->close();
            log_activity('template_published', 'user_template', $target_user_id);
            json_response(['success' => true, 'message' => 'Template published successfully']);
        } else {
            $stmt->close();
            json_response(['success' => false, 'message' => 'No template found to publish'], 404);
        }
        break;
    
    // ============================================
    // INDUSTRIES
    // ============================================
    
    case 'get_industries':
        $connection = get_db_connection();
        $stmt = $connection->prepare("SELECT * FROM industries WHERE is_active = 1 ORDER BY sort_order ASC");
        $stmt->execute();
        $industries = stmt_fetch_all($stmt);
        $stmt->close();
        
        json_response(['success' => true, 'industries' => $industries]);
        break;
    
    // ============================================
    // PRICING
    // ============================================
    
    case 'get_pricing':
        $connection = get_db_connection();
        
        $stmt = $connection->prepare("SELECT * FROM pricing_plans WHERE is_active = 1 ORDER BY sort_order ASC");
        $stmt->execute();
        $plans = stmt_fetch_all($stmt);
        $stmt->close();
        
        $stmt = $connection->prepare("SELECT * FROM addons WHERE is_active = 1 ORDER BY sort_order ASC");
        $stmt->execute();
        $addons = stmt_fetch_all($stmt);
        $stmt->close();
        
        // Parse JSON features
        foreach ($plans as &$plan) {
            $plan['features'] = json_decode($plan['features'], true);
        }
        
        json_response(['success' => true, 'plans' => $plans, 'addons' => $addons]);
        break;

    case 'cancel_subscription':
        require_auth_api();
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }

        // Downgrade = no payment page. Ends the Stripe sub server-side,
        // cancels the local subscription, drops the account to free and
        // blocks the published site off.
        $user = get_logged_in_user();
        $connection = get_db_connection();

        // Find the Stripe subscription to end (user row first, then the
        // active subscription row — both are written at provision time).
        $stripeSubId = null;
        $stmt = $connection->prepare("SELECT stripe_subscription_id FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $stmt->bind_result($uSub);
        if ($stmt->fetch() && $uSub) $stripeSubId = $uSub;
        $stmt->close();
        if (!$stripeSubId) {
            $stmt = $connection->prepare("SELECT stripe_subscription_id FROM user_subscriptions WHERE user_id = ? AND status = 'active' AND stripe_subscription_id IS NOT NULL LIMIT 1");
            $stmt->bind_param('i', $user['id']);
            $stmt->execute();
            $stmt->bind_result($sSub);
            if ($stmt->fetch() && $sSub) $stripeSubId = $sSub;
            $stmt->close();
        }

        if ($stripeSubId) {
            try {
                require_once __DIR__ . '/stripe_config.php';
                require_once __DIR__ . '/../../vendor/autoload.php';
                \Stripe\Stripe::setApiKey(getStripeSecretKey());
                \Stripe\Subscription::cancel($stripeSubId);
            } catch (\Throwable $e) {
                // If the subscription is already gone upstream, the cancel
                // effectively succeeded — proceed. Any other failure aborts
                // the downgrade so the customer can't "cancel" yet keep
                // getting billed.
                $stillActive = false;
                try {
                    $sub = \Stripe\Subscription::retrieve($stripeSubId);
                    $stillActive = ($sub && !in_array($sub->status ?? '', ['canceled', 'incomplete_expired'], true));
                } catch (\Throwable $e2) {
                    $stillActive = true; // couldn't verify — don't strand billing
                }
                if ($stillActive) {
                    error_log('[cancel_subscription] Stripe cancel failed for sub ' . $stripeSubId . ': ' . $e->getMessage());
                    close_db_connection($connection);
                    json_response(['success' => false, 'message' => 'Could not end the subscription — please try again or contact support. Your plan is unchanged.'], 502);
                }
                error_log('[cancel_subscription] Stripe sub ' . $stripeSubId . ' already cancelled upstream');
            }
        }

        // Grab the published host before we archive it (for vhost removal).
        $publishedDomain = null;
        $wasPremium = false;
        $stmt = $connection->prepare("SELECT hosting_tier FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $stmt->bind_result($uTier);
        if ($stmt->fetch()) $wasPremium = ($uTier === 'premium');
        $stmt->close();
        $stmt = $connection->prepare("SELECT domain FROM user_templates WHERE user_id = ? AND status = 'published' AND domain IS NOT NULL ORDER BY updated_at DESC LIMIT 1");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $stmt->bind_result($pubDom);
        if ($stmt->fetch()) $publishedDomain = $pubDom;
        $stmt->close();

        // End the subscription locally.
        $stmt = $connection->prepare("
            UPDATE user_subscriptions
            SET status = 'cancelled', cancelled_at = NOW(), updated_at = NOW()
            WHERE user_id = ? AND status = 'active'
        ");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        // Always normalize the account down to free and clear the Stripe
        // linkage — even when no user_subscriptions row existed (funnel
        // users may carry stripe ids straight on the user row).
        $stmt = $connection->prepare("UPDATE users SET hosting_tier = 'free', stripe_subscription_id = NULL WHERE id = ?");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $stmt->close();

        // The site stays live at the free path URL — strip the paid
        // subdomain/custom domain instead of archiving the template.
        $stmt = $connection->prepare("UPDATE user_templates SET domain = NULL, updated_at = NOW() WHERE user_id = ? AND status = 'published'");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $sites = $stmt->affected_rows;
        $stmt->close();

        // Add-ons ride the same Stripe subscription — their billing ended
        // with it, so they deactivate with the plan (rows kept for
        // re-upgrade).
        $stmt = $connection->prepare("UPDATE user_addons SET status = 'cancelled', expires_at = NOW() WHERE user_id = ? AND status = 'active'");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $stmt->close();

        // Queue the subdomain/addon-domain vhost for removal.
        if ($publishedDomain) {
            $kind = $wasPremium ? 'domain' : 'subdomain';
            $stmt = $connection->prepare("INSERT INTO domain_requests (user_id, kind, host, action, status, detail, created_at) VALUES (?, ?, ?, 'delete', 'pending', 'queued by cancel_subscription', NOW())");
            if ($stmt) {
                $stmt->bind_param('iss', $user['id'], $kind, $publishedDomain);
                $stmt->execute();
                $stmt->close();
            }
        }

        close_db_connection($connection);

        if ($affected > 0 || $stripeSubId || $sites > 0) {
            log_activity('subscription_cancelled', 'user_subscription', $user['id']);
            json_response(['success' => true, 'message' => 'Plan ended — your site is still live on the free address']);
        }

        json_response(['success' => false, 'message' => 'No active subscription found'], 404);
        break;

    case 'cancel_addon':
        require_auth_api();
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }

        $user = get_logged_in_user();
        $addon_id = intval($_POST['addon_id'] ?? 0);
        if (!$addon_id) {
            json_response(['success' => false, 'message' => 'Addon ID required'], 400);
        }

        $connection = get_db_connection();
        $stmt = $connection->prepare("
            UPDATE user_addons
            SET status = 'cancelled'
            WHERE user_id = ? AND addon_id = ? AND status = 'active'
        ");
        $stmt->bind_param('ii', $user['id'], $addon_id);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        close_db_connection($connection);

        if ($affected > 0) {
            log_activity('addon_cancelled', 'user_addon', $user['id']);
            json_response(['success' => true, 'message' => 'Add-on removed']);
        }

        json_response(['success' => false, 'message' => 'No active add-on found'], 404);
        break;
    
    // ============================================
    // CLIENTS (for homepage)
    // ============================================
    
    case 'get_clients':
        $connection = get_db_connection();
        $featured_only = isset($_GET['featured']);
        
        $sql = "SELECT * FROM clients WHERE is_active = 1";
        if ($featured_only) {
            $sql .= " AND is_featured = 1";
        }
        $sql .= " ORDER BY sort_order ASC";
        
        $stmt = $connection->prepare($sql);
        $stmt->execute();
        $clients = stmt_fetch_all($stmt);
        $stmt->close();
        
        json_response(['success' => true, 'clients' => $clients]);
        break;
    
    // ============================================
    // SERVICES (for homepage)
    // ============================================
    
    case 'get_services':
        $connection = get_db_connection();
        $stmt = $connection->prepare("SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order ASC");
        $stmt->execute();
        $services = stmt_fetch_all($stmt);
        $stmt->close();
        
        json_response(['success' => true, 'services' => $services]);
        break;
    
    // ============================================
    // LEADS / CRM
    // ============================================

    case 'get_leads':
        require_auth_api();
        $connection = get_db_connection();

        $where = ['1=1'];
        $params = [];
        $types = '';

        $search = $_GET['search'] ?? '';
        if ($search) {
            $where[] = "(l.business_name LIKE ? OR l.email LIKE ? OR l.phone LIKE ?)";
            $s = "%{$search}%";
            $params[] = $s; $params[] = $s; $params[] = $s;
            $types .= 'sss';
        }
        $status = $_GET['status'] ?? '';
        if ($status) { $where[] = "l.lead_status = ?"; $params[] = $status; $types .= 's'; }
        $priority = $_GET['priority'] ?? '';
        if ($priority) { $where[] = "l.contact_priority = ?"; $params[] = $priority; $types .= 's'; }
        $assigned_to = $_GET['assigned_to'] ?? '';
        if ($assigned_to) { $where[] = "l.assigned_to = ?"; $params[] = (int)$assigned_to; $types .= 'i'; }
        $assigned_va = $_GET['assigned_va'] ?? '';
        if ($assigned_va) { $where[] = "l.assigned_va = ?"; $params[] = (int)$assigned_va; $types .= 'i'; }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int)($_GET['limit'] ?? 15)));
        $offset = ($page - 1) * $limit;

        $where_sql = implode(' AND ', $where);

        // Count total
        $count_sql = "SELECT COUNT(*) as total FROM leads l WHERE {$where_sql}";
        $stmt = $connection->prepare($count_sql);
        if ($types) { $stmt->bind_param($types, ...$params); }
        $stmt->execute();
        $total_row = stmt_fetch_assoc($stmt);
        $total = $total_row['total'] ?? 0;
        $stmt->close();

        // Fetch leads
        $sql = "SELECT l.* FROM leads l WHERE {$where_sql} ORDER BY l.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';

        $stmt = $connection->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $leads = stmt_fetch_all($stmt);
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => true, 'leads' => $leads, 'total' => (int)$total, 'page' => $page]);
        break;

    case 'create_lead':
        require_auth_api();
        $user = get_logged_in_user();
        $connection = get_db_connection();

        // VA users must have can_add_leads permission
        if (($user['role'] ?? '') === 'va') {
            $pstmt = $connection->prepare("SELECT can_add_leads FROM va_permissions WHERE va_id = ?");
            $can_add = 0;
            if ($pstmt) {
                $pstmt->bind_param('i', $user['id']);
                $pstmt->execute();
                $pstmt->store_result();
                if ($pstmt->num_rows > 0) { $pstmt->bind_result($can_add); $pstmt->fetch(); }
                $pstmt->close();
            }
            if (empty($can_add)) {
                close_db_connection($connection);
                json_response(['success' => false, 'message' => 'Permission denied'], 403);
            }
        }

        $business_name = trim($_POST['business_name'] ?? '');
        if (empty($business_name)) {
            json_response(['success' => false, 'message' => 'Business name is required'], 400);
        }

        $assigned_va = !empty($_POST['assigned_va']) ? (int)$_POST['assigned_va'] : null;
        // VA users are always assigned to themselves
        if (($user['role'] ?? '') === 'va') { $assigned_va = $user['id']; }
        $lead_status = $_POST['lead_status'] ?? 'new';
        $valid_statuses = ['new','contacted','qualified','proposal_sent','needs_template','won','lost','not_interested'];
        if (!in_array($lead_status, $valid_statuses)) { $lead_status = 'new'; }

        // Extract all POST values into variables for bind_param (must be pass-by-reference)
        $phone    = $_POST['phone']            ?? null;
        $email    = $_POST['email']            ?? null;
        $website  = $_POST['website']          ?? null;
        $address  = $_POST['address']          ?? null;
        $city     = $_POST['city']             ?? null;
        $state    = $_POST['state']            ?? null;
        $zip      = $_POST['zip']              ?? null;
        $industry = $_POST['industry']         ?? null;
        $priority = $_POST['contact_priority'] ?? 'medium';
        $notes    = $_POST['notes']            ?? null;
        $place_id = $_POST['google_place_id']  ?? null;

        $stmt = $connection->prepare("INSERT INTO leads (business_name, phone, email, website, address, city, state, zip, industry, contact_priority, notes, google_place_id, assigned_va, lead_status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssssssssssisi',
            $business_name,
            $phone,
            $email,
            $website,
            $address,
            $city,
            $state,
            $zip,
            $industry,
            $priority,
            $notes,
            $place_id,
            $assigned_va,
            $lead_status,
            $user['id']
        );
        $stmt->execute();
        $lead_id = $stmt->insert_id;
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => true, 'message' => 'Lead created', 'id' => $lead_id]);
        break;

    case 'update_lead_status':
        require_auth_api();
        $connection = get_db_connection();

        $id = (int)($_POST['id'] ?? 0);
        $lead_status = trim($_POST['lead_status'] ?? '');
        $valid = ['new','contacted','qualified','proposal_sent','needs_template','won','lost','not_interested'];
        if (!$id || !in_array($lead_status, $valid)) {
            json_response(['success' => false, 'message' => 'Invalid lead ID or status'], 400);
        }

        $stmt = $connection->prepare("UPDATE leads SET lead_status = ?, last_contact_date = NOW() WHERE id = ?");
        $stmt->bind_param('si', $lead_status, $id);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        // Log activity
        $user = get_logged_in_user();
        $desc = "Status changed to {$lead_status}";
        $stmt = $connection->prepare("INSERT INTO lead_activity (lead_id, user_id, activity_type, description) VALUES (?, ?, 'status_change', ?)");
        $stmt->bind_param('iis', $id, $user['id'], $desc);
        $stmt->execute();
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => $affected > 0, 'message' => $affected > 0 ? 'Status updated' : 'Lead not found']);
        break;

    case 'update_lead_notes':
        require_auth_api();
        $connection = get_db_connection();

        $id = (int)($_POST['id'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');
        if (!$id) {
            json_response(['success' => false, 'message' => 'Invalid lead ID'], 400);
        }

        $stmt = $connection->prepare("UPDATE leads SET notes = ? WHERE id = ?");
        $stmt->bind_param('si', $notes, $id);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        // Log activity
        $user = get_logged_in_user();
        $stmt = $connection->prepare("INSERT INTO lead_activity (lead_id, user_id, activity_type, description) VALUES (?, ?, 'note', 'Notes updated')");
        $stmt->bind_param('ii', $id, $user['id']);
        $stmt->execute();
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'message' => 'Notes saved']);
        break;

    case 'get_lead':
        require_auth_api();
        $connection = get_db_connection();
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { json_response(['success' => false, 'message' => 'Lead ID required'], 400); }

        $stmt = $connection->prepare("SELECT * FROM leads WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $lead = stmt_fetch_assoc($stmt);
        $stmt->close();

        if (!$lead) { json_response(['success' => false, 'message' => 'Lead not found'], 404); }

        // Get key people
        $stmt = $connection->prepare("SELECT * FROM lead_key_people WHERE lead_id = ? ORDER BY is_primary DESC, name ASC");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $key_people = stmt_fetch_all($stmt);
        $stmt->close();

        // Get activity
        $stmt = $connection->prepare("SELECT la.*, u.username FROM lead_activity la LEFT JOIN users u ON la.user_id = u.id WHERE la.lead_id = ? ORDER BY la.created_at DESC LIMIT 50");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $activity = stmt_fetch_all($stmt);
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'lead' => $lead, 'key_people' => $key_people, 'activity' => $activity]);
        break;

    // ============================================
    // UPDATE LEAD (notes, followup, priority)
    // ============================================

    case 'update_lead':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $user = get_logged_in_user();
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { json_response(['success' => false, 'message' => 'Lead ID required'], 400); }

        $updates = [];
        $params = [];
        $types = '';

        $allowed_string = ['notes', 'contact_priority', 'next_followup_date', 'template_details', 'phone', 'email'];
        foreach ($allowed_string as $field) {
            if (isset($_POST[$field])) {
                $val = trim($_POST[$field]);
                if ($field === 'next_followup_date' && empty($val)) {
                    $updates[] = "`$field` = NULL";
                } else {
                    $updates[] = "`$field` = ?";
                    $params[] = $val;
                    $types .= 's';
                }
            }
        }

        // Validate email if being updated
        if (isset($_POST['email']) && !empty($_POST['email'])) {
            if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
                close_db_connection($connection);
                json_response(['success' => false, 'message' => 'Invalid email address'], 400);
            }
        }

        // Trim phone length if being updated
        if (isset($_POST['phone'])) {
            $phoneKey = array_search('phone', $allowed_string);
            if ($phoneKey !== false && isset($params[$phoneKey])) {
                $params[$phoneKey] = substr($params[$phoneKey], 0, 50);
            }
        }

        if (empty($updates)) {
            json_response(['success' => false, 'message' => 'No fields to update'], 400);
        }

        $params[] = $id;
        $types .= 'i';
        $sql = "UPDATE leads SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        // Log activity for contact info updates
        $contactFieldsUpdated = [];
        if (isset($_POST['phone'])) $contactFieldsUpdated[] = 'phone';
        if (isset($_POST['email'])) $contactFieldsUpdated[] = 'email';
        if (!empty($contactFieldsUpdated)) {
            $desc = 'Contact info updated: ' . implode(', ', $contactFieldsUpdated);
            $stmt = $connection->prepare("INSERT INTO lead_activity (lead_id, user_id, activity_type, description) VALUES (?, ?, 'note', ?)");
            $stmt->bind_param('iis', $id, $user['id'], $desc);
            $stmt->execute();
            $stmt->close();
        }

        // Auto-create calendar event if next_followup_date was set
        if (!empty($_POST['next_followup_date'])) {
            $followup_date = trim($_POST['next_followup_date']);
            // Get business name for event title
            $stmt = $connection->prepare("SELECT business_name FROM leads WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->bind_result($biz_name);
            $stmt->fetch();
            $stmt->close();

            $event_title = "Follow-up: " . ($biz_name ?: "Lead #$id");
            $stmt = $connection->prepare("INSERT INTO calendar_events (user_id, lead_id, title, event_type, start_time, color, status) VALUES (?, ?, ?, 'follow_up', ?, '#22c55e', 'scheduled')");
            $stmt->bind_param('iiss', $user['id'], $id, $event_title, $followup_date);
            $stmt->execute();
            $stmt->close();
        }

        close_db_connection($connection);
        json_response(['success' => true, 'message' => 'Lead updated']);
        break;

    // ============================================
    // ASSIGN VA TO LEAD
    // ============================================

    case 'assign_lead_va':
        require_auth_api('admin');
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $lead_id = (int)($_POST['lead_id'] ?? 0);
        $va_id = trim($_POST['va_id'] ?? '');

        if (!$lead_id) {
            json_response(['success' => false, 'message' => 'Lead ID required'], 400);
        }

        if ($va_id === '') {
            // Unassign VA
            $stmt = $connection->prepare("UPDATE leads SET assigned_va = NULL WHERE id = ?");
            $stmt->bind_param('i', $lead_id);
        } else {
            $va_id_int = (int)$va_id;
            // Verify the user is actually a VA
            $check = $connection->prepare("SELECT id FROM users WHERE id = ? AND role = 'va'");
            $check->bind_param('i', $va_id_int);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $check->close();
                close_db_connection($connection);
                json_response(['success' => false, 'message' => 'Selected user is not a VA'], 400);
            }
            $check->close();

            $stmt = $connection->prepare("UPDATE leads SET assigned_va = ? WHERE id = ?");
            $stmt->bind_param('ii', $va_id_int, $lead_id);
        }

        $stmt->execute();
        $stmt->close();

        // Log activity
        $user = get_logged_in_user();
        $desc = $va_id === '' ? 'VA unassigned from lead' : 'Lead assigned to VA #' . $va_id;
        $act_type = 'note';
        $stmt = $connection->prepare("INSERT INTO lead_activity (lead_id, user_id, activity_type, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('iiss', $lead_id, $user['id'], $act_type, $desc);
        $stmt->execute();
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'message' => $va_id === '' ? 'VA unassigned' : 'Lead assigned to VA']);
        break;

    // ============================================
    // LEAD ACTIVITY LOGGING
    // ============================================

    case 'log_lead_activity':
        require_auth_api();
        $connection = get_db_connection();
        $user = get_logged_in_user();

        $lead_id = (int)($_POST['lead_id'] ?? 0);
        $activity_type = trim($_POST['activity_type'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $valid_types = ['call','email','note','template_sent','status_change','meeting','follow_up','website_analyzed'];

        if (!$lead_id || !in_array($activity_type, $valid_types)) {
            json_response(['success' => false, 'message' => 'Invalid lead ID or activity type'], 400);
        }

        $duration = !empty($_POST['duration_seconds']) ? (int)$_POST['duration_seconds'] : null;

        $stmt = $connection->prepare("INSERT INTO lead_activity (lead_id, user_id, activity_type, description, duration_seconds) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('iissi', $lead_id, $user['id'], $activity_type, $description, $duration);
        $stmt->execute();
        $stmt->close();

        // Update last_contact_date on the lead
        $stmt = $connection->prepare("UPDATE leads SET last_contact_date = NOW() WHERE id = ?");
        $stmt->bind_param('i', $lead_id);
        $stmt->execute();
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'message' => 'Activity logged']);
        break;

    // ============================================
    // UPDATE PROFILE
    // ============================================

    case 'update_profile':
        require_auth_api();
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        $user = get_logged_in_user();
        $connection = get_db_connection();

        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_response(['success' => false, 'message' => 'Valid email required'], 400);
        }

        // Check email uniqueness
        $stmt = $connection->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->bind_param('si', $email, $user['id']);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $stmt->close();
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Email already in use'], 400);
        }
        $stmt->close();

        $stmt = $connection->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?");
        $stmt->bind_param('sssi', $first_name, $last_name, $email, $user['id']);
        $stmt->execute();
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => true, 'message' => 'Profile updated']);
        break;

    // ============================================
    // SELECT TEMPLATE (User picks a base template)
    // ============================================

    case 'select_template':
        require_auth_api();
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        $user = get_logged_in_user();
        $connection = get_db_connection();
        $template_id = (int)($_POST['template_id'] ?? 0);

        if (!$template_id) {
            json_response(['success' => false, 'message' => 'Template ID required'], 400);
        }

        // Verify template exists
        $stmt = $connection->prepare("SELECT id, base_content FROM templates WHERE id = ? AND is_active = 1");
        $stmt->bind_param('i', $template_id);
        $stmt->execute();
        $tpl = stmt_fetch_assoc($stmt);
        $stmt->close();

        if (!$tpl) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Template not found'], 404);
        }

        // Check if user already has a template with this same base template_id
        $stmt = $connection->prepare("SELECT id FROM user_templates WHERE user_id = ? AND template_id = ?");
        $stmt->bind_param('ii', $user['id'], $template_id);
        $stmt->execute();
        $stmt->store_result();
        $has_same_template = $stmt->num_rows > 0;
        $stmt->close();

        if ($has_same_template) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'You already have this template. Edit it from your dashboard.'], 400);
        }

        $base = $tpl['base_content'] ?? '{}';
        $status = 'draft';

        // Always insert a new row to support multiple templates per user
        $stmt = $connection->prepare("INSERT INTO user_templates (user_id, template_id, content, status) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('iiss', $user['id'], $template_id, $base, $status);
        $stmt->execute();
        $new_id = $stmt->insert_id;
        $stmt->close();

        // Propagate new template type to any already-published rows so the live site
        // immediately reflects the switch without requiring a separate Save action.
        // Content is NOT reset — only template_id (which controls which PHP file renders).
        $updStmt = $connection->prepare("UPDATE user_templates SET template_id = ? WHERE user_id = ? AND status = 'published'");
        $updStmt->bind_param('ii', $template_id, $user['id']);
        $updStmt->execute();
        $updStmt->close();

        close_db_connection($connection);

        json_response(['success' => true, 'message' => 'Template selected', 'user_template_id' => $new_id]);
        break;

    // ============================================
    // GOOGLE PLACES SEARCH
    // ============================================

    case 'search_google_places':
        require_auth_api();
        require_once __DIR__ . '/google_places.php';

        $gp = new GooglePlacesAPI();
        if (!$gp->hasApiKey()) {
            json_response(['success' => false, 'message' => 'Google Places API key not configured. Set it in config/api_config.php']);
            break;
        }

        $keyword = $_GET['keyword'] ?? '';
        $location = $_GET['location'] ?? '';
        $radius_miles = intval($_GET['radius_miles'] ?? 10);
        $target_industry = $_GET['target_industry'] ?? '';

        // Map target_industry to keyword if provided
        if (!empty($target_industry) && empty($keyword)) {
            $niche_keywords = [
                'legal' => 'lawyer attorney law firm legal services',
                'medical' => 'family physician dentist chiropractor medical clinic'
            ];
            $keyword = $niche_keywords[$target_industry] ?? $target_industry;
        }

        if (empty($keyword) || empty($location)) {
            json_response(['success' => false, 'message' => 'Keyword/niche and location are required'], 400);
        }

        $radius_meters = min($radius_miles * 1609, 32187); // Cap at 20 miles

        // Check if location is a ZIP code
        $coords = null;
        if (preg_match('/^\d{5}$/', $location)) {
            $coords = $gp->zipToCoordinates($location);
        }

        $results = [];
        if ($coords) {
            $results = $gp->nearbySearch($coords['lat'], $coords['lng'], $radius_meters, $keyword);
        } else {
            $results = $gp->textSearch("{$keyword} near {$location}");
        }

        json_response(['success' => true, 'results' => $results]);
        break;

    case 'capture_google_lead':
        require_auth_api();
        require_once __DIR__ . '/google_places.php';

        $place_id = $_POST['place_id'] ?? '';
        if (empty($place_id)) {
            json_response(['success' => false, 'message' => 'Place ID required'], 400);
        }

        $gp = new GooglePlacesAPI();
        if (!$gp->hasApiKey()) {
            json_response(['success' => false, 'message' => 'Google Places API key not configured']);
            break;
        }

        // Check if already captured
        $connection = get_db_connection();
        $stmt = $connection->prepare("SELECT id FROM leads WHERE google_place_id = ?");
        $stmt->bind_param('s', $place_id);
        $stmt->execute();
        $existing = stmt_fetch_assoc($stmt);
        $stmt->close();

        if ($existing) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'This lead has already been captured']);
            break;
        }

        $details = $gp->getPlaceDetails($place_id);
        if (!$details) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Could not fetch place details']);
            break;
        }

        $user = get_logged_in_user();
        $business_name = $details['name'] ?? 'Unknown';
        $address = $details['formatted_address'] ?? null;
        $phone = $details['formatted_phone_number'] ?? null;
        $website = $details['website'] ?? null;

        // Analyze website
        $ws = null;
        $ws_score = null;
        if ($website) {
            $analysis = WebsiteAnalyzer::checkWebsite($website);
            $ws = $analysis['status'];
            $ws_score = $analysis['score'];
        }

        $stmt = $connection->prepare("INSERT INTO leads (business_name, address, phone, website, google_place_id, website_status, website_score, lead_status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, 'new', ?)");
        $stmt->bind_param('ssssssii', $business_name, $address, $phone, $website, $place_id, $ws, $ws_score, $user['id']);
        $stmt->execute();
        $lead_id = $stmt->insert_id;
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => true, 'message' => 'Lead captured', 'id' => $lead_id]);
        break;

    case 'search_leads_bulk':
        require_auth_api();
        set_time_limit(120);
        require_once __DIR__ . '/google_places.php';

        $user = get_logged_in_user();
        if ($user['role'] !== 'admin') {
            json_response(['success' => false, 'message' => 'Admin only'], 403);
        }

        $zip_code = trim($_POST['zip_code'] ?? '');
        $radius_miles = intval($_POST['radius_miles'] ?? 10);
        $target_industry = trim($_POST['target_industry'] ?? 'legal');

        if (empty($zip_code) || !preg_match('/^\d{5}(-\d{4})?$/', $zip_code)) {
            json_response(['success' => false, 'message' => 'Valid ZIP code is required'], 400);
        }

        $gp = new GooglePlacesAPI();
        if (!$gp->hasApiKey()) {
            json_response(['success' => false, 'message' => 'Google Places API key not configured']);
            break;
        }

        // Step 1: Geocode ZIP
        $coords = $gp->zipToCoordinates($zip_code);
        if (!$coords) {
            json_response(['success' => false, 'message' => 'Could not geocode ZIP code ' . $zip_code]);
            break;
        }

        // Step 2: Build niche queries
        $niche_queries = [];
        if ($target_industry === 'legal') {
            $niche_queries = ['criminal defense attorney', 'law firm', 'legal services', 'attorney', 'lawyer'];
        } elseif ($target_industry === 'medical') {
            $niche_queries = ['family physician', 'dentist office', 'medical clinic', 'chiropractor', 'naturopathic doctor'];
        } else {
            $niche_queries = ['local business'];
        }

        $radius_meters = min($radius_miles * 1609, 32187);
        $all_results = [];
        $seen_place_ids = [];
        $api_calls = 0;

        // Step 3: Search using first 2 niche queries via text search
        $max_queries = min(2, count($niche_queries));
        for ($qi = 0; $qi < $max_queries; $qi++) {
            $query = $niche_queries[$qi];
            $location_str = $coords['lat'] . ',' . $coords['lng'];
            $results = $gp->textSearch($query, $location_str, $radius_meters);
            $api_calls++;

            if (!empty($results)) {
                foreach ($results as $r) {
                    $pid = $r['place_id'] ?? '';
                    if ($pid && !isset($seen_place_ids[$pid])) {
                        $seen_place_ids[$pid] = true;
                        $all_results[] = $r;
                    }
                }
            }
            if (count($all_results) >= 40) break;
        }

        // Step 4: Get details, filter, and insert
        $connection = get_db_connection();
        $leads_added = 0;
        $duplicates_skipped = 0;

        foreach ($all_results as $biz) {
            $place_id = $biz['place_id'] ?? '';
            if (empty($place_id)) continue;

            // Check duplicate by google_place_id
            $stmt = $connection->prepare("SELECT id FROM leads WHERE google_place_id = ?");
            $stmt->bind_param('s', $place_id);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $duplicates_skipped++;
                $stmt->close();
                continue;
            }
            $stmt->close();

            // Get place details
            $details = $gp->getPlaceDetails($place_id);
            $api_calls++;
            if (!$details) continue;

            $business_name = $details['name'] ?? ($biz['name'] ?? 'Unknown');
            $address = $details['formatted_address'] ?? ($biz['formatted_address'] ?? null);
            $phone = $details['formatted_phone_number'] ?? null;
            $website = $details['website'] ?? null;

            // Also check duplicate by name + phone
            if (!empty($phone)) {
                $stmt = $connection->prepare("SELECT id FROM leads WHERE phone = ? LIMIT 1");
                $stmt->bind_param('s', $phone);
                $stmt->execute();
                $stmt->store_result();
                if ($stmt->num_rows > 0) {
                    $duplicates_skipped++;
                    $stmt->close();
                    continue;
                }
                $stmt->close();
            }

            // Analyze website
            $ws_status = null;
            $ws_score = null;
            if ($website) {
                $analysis = WebsiteAnalyzer::checkWebsite($website);
                $ws_status = $analysis['status'];
                $ws_score = $analysis['score'];
            }

            // Determine industry from business types
            $types = $details['types'] ?? ($biz['types'] ?? []);
            $industry = $target_industry === 'legal' ? 'Legal' : ($target_industry === 'medical' ? 'Medical' : 'Other');

            // Insert lead
            $stmt = $connection->prepare("INSERT INTO leads (business_name, address, phone, website, google_place_id, website_status, website_score, industry, lead_status, contact_priority, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'new', 'medium', ?)");
            $stmt->bind_param('ssssssisi',
                $business_name,
                $address,
                $phone,
                $website,
                $place_id,
                $ws_status,
                $ws_score,
                $industry,
                $user['id']
            );

            if ($stmt->execute()) {
                $leads_added++;
            }
            $stmt->close();

            // Safety: don't exceed 50 detail lookups
            if ($api_calls > 50) break;
        }

        close_db_connection($connection);

        json_response([
            'success' => true,
            'total_found' => count($all_results),
            'leads_added' => $leads_added,
            'duplicates_skipped' => $duplicates_skipped,
            'api_cost' => '0',
            'api_calls' => $api_calls
        ]);
        break;

    // ============================================
    // PROSPECTS (leads with needs_template or proposal_sent)
    // ============================================

    case 'get_prospects':
        require_auth_api();
        $connection = get_db_connection();

        $search = $_GET['search'] ?? '';
        $where = ["l.lead_status IN ('needs_template','proposal_sent')"];
        $params = [];
        $types = '';

        if ($search) {
            $where[] = "(l.business_name LIKE ? OR l.email LIKE ? OR l.phone LIKE ? OR l.username LIKE ?)";
            $s = "%{$search}%";
            $params[] = $s; $params[] = $s; $params[] = $s; $params[] = $s;
            $types .= 'ssss';
        }

        // VA can only see leads assigned to them
        $assigned_va = $_GET['assigned_va'] ?? '';
        if ($assigned_va) {
            $where[] = "l.assigned_va = ?";
            $params[] = (int)$assigned_va;
            $types .= 'i';
        }

        $where_sql = implode(' AND ', $where);
        // Include username, preview, and funnel info
        $sql = "SELECT l.*, p.id as prospects_id, pp.id as preview_id, 
                       sf.id as funnel_id, sf.status as funnel_status, sf.current_day as funnel_day, sf.paused_until as funnel_paused_until
                FROM leads l 
                LEFT JOIN prospects p ON l.id = p.leads_id
                LEFT JOIN prospect_previews pp ON p.id = pp.prospect_id 
                LEFT JOIN sales_funnels sf ON l.id = sf.lead_id
                WHERE {$where_sql} 
                ORDER BY l.updated_at DESC LIMIT 200";
        $stmt = $connection->prepare($sql);
        if ($types) { $stmt->bind_param($types, ...$params); }
        $stmt->execute();
        $prospects = stmt_fetch_all($stmt);
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => true, 'prospects' => $prospects]);
        break;

    case 'update_prospect':
        require_auth_api(['admin', 'va']);
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { json_response(['success' => false, 'message' => 'Prospect ID required'], 400); }

        // VA can only update leads assigned to them
        $user = get_logged_in_user();
        if ($user['role'] === 'va') {
            $check = $connection->prepare("SELECT id FROM leads WHERE id = ? AND assigned_va = ?");
            $check->bind_param('ii', $id, $user['id']);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $check->close();
                json_response(['success' => false, 'message' => 'Access denied - lead not assigned to you'], 403);
            }
            $check->close();
        }

        $updates = [];
        $params = [];
        $types = '';

        // Map fields - leads table uses different column names
        $allowed = ['username', 'notes', 'contact_priority', 'email', 'phone'];
        foreach ($allowed as $field) {
            if (isset($_POST[$field])) {
                $updates[] = "`$field` = ?";
                $params[] = trim($_POST[$field]);
                $types .= 's';
            }
        }

        // When username is set, update updated_at to current timestamp (leads table uses updated_at)
        if (!empty($_POST['username'])) {
            $updates[] = "`updated_at` = NOW()";
        }

        if (empty($updates)) {
            json_response(['success' => false, 'message' => 'No fields to update'], 400);
        }

        $params[] = $id;
        $types .= 'i';
        // Use leads table since get_prospects queries leads
        $sql = "UPDATE leads SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        // When username is set, also insert/update the prospects table for login
        if (!empty($_POST['username'])) {
            $username = trim($_POST['username']);
            
            // Check if prospect record already exists for this lead
            $check = $connection->prepare("SELECT id FROM prospects WHERE leads_id = ?");
            $check->bind_param('i', $id);
            $check->execute();
            $check->store_result();
            $prospectExists = $check->num_rows > 0;
            $check->close();

            if ($prospectExists) {
                // Update existing prospect record (updated_at auto-updates)
                $stmt = $connection->prepare("UPDATE prospects SET username = ? WHERE leads_id = ?");
                $stmt->bind_param('si', $username, $id);
            } else {
                // Insert new prospect record (created_at set to NOW)
                $created_by = $user['id'];
                $stmt = $connection->prepare("INSERT INTO prospects (leads_id, username, created_by, created_at) VALUES (?, ?, ?, NOW())");
                $stmt->bind_param('isi', $id, $username, $created_by);
            }
            $stmt->execute();
            $stmt->close();
        }

        close_db_connection($connection);
        json_response(['success' => $affected >= 0, 'message' => 'Prospect updated']);
        break;

    // ============================================
    // SUPPORT TICKETS & CONTACT SUBMISSIONS
    // ============================================

    case 'get_support_tickets':
        require_auth_api();
        $connection = get_db_connection();

        $status = $_GET['status'] ?? '';
        $priority = $_GET['priority'] ?? '';
        $search = $_GET['search'] ?? '';

        $where = ['1=1'];
        $params = [];
        $types = '';

        if ($status) { $where[] = "st.status = ?"; $params[] = $status; $types .= 's'; }
        if ($priority) { $where[] = "st.priority = ?"; $params[] = $priority; $types .= 's'; }
        if ($search) {
            $where[] = "(st.customer_name LIKE ? OR st.customer_email LIKE ? OR st.subject LIKE ? OR st.ticket_number LIKE ?)";
            $s = "%{$search}%";
            $params[] = $s; $params[] = $s; $params[] = $s; $params[] = $s;
            $types .= 'ssss';
        }

        $where_sql = implode(' AND ', $where);
        $sql = "SELECT st.* FROM support_tickets st WHERE {$where_sql} ORDER BY st.created_at DESC LIMIT 100";
        $stmt = $connection->prepare($sql);
        if ($types) { $stmt->bind_param($types, ...$params); }
        $stmt->execute();
        $tickets = stmt_fetch_all($stmt);
        $stmt->close();

        // Get counts by status
        $stmt = $connection->prepare("SELECT status, COUNT(*) as c FROM support_tickets GROUP BY status");
        $stmt->execute();
        $status_counts = [];
        $rows = stmt_fetch_all($stmt);
        foreach ($rows as $r) { $status_counts[$r['status']] = (int)$r['c']; }
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'tickets' => $tickets, 'status_counts' => $status_counts]);
        break;

    case 'get_ticket_replies':
        require_auth_api();
        $ticket_id = (int)($_GET['ticket_id'] ?? 0);
        if (!$ticket_id) { json_response(['success' => false, 'message' => 'Ticket ID required'], 400); }

        $connection = get_db_connection();
        $stmt = $connection->prepare("SELECT * FROM support_ticket_replies WHERE ticket_id = ? ORDER BY created_at ASC");
        $stmt->bind_param('i', $ticket_id);
        $stmt->execute();
        $replies = stmt_fetch_all($stmt);
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => true, 'replies' => $replies]);
        break;

    case 'update_ticket':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { json_response(['success' => false, 'message' => 'Ticket ID required'], 400); }

        $updates = [];
        $params = [];
        $types = '';

        $allowed = ['status', 'priority', 'admin_notes', 'resolution', 'category'];
        foreach ($allowed as $field) {
            if (isset($_POST[$field])) {
                $updates[] = "`$field` = ?";
                $params[] = $_POST[$field];
                $types .= 's';
            }
        }

        if ($_POST['status'] === 'resolved' || $_POST['status'] === 'closed') {
            $updates[] = "`resolved_at` = NOW()";
        }

        if (empty($updates)) { json_response(['success' => false, 'message' => 'No fields to update'], 400); }

        $params[] = $id;
        $types .= 'i';

        $sql = "UPDATE support_tickets SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => $affected >= 0, 'message' => 'Ticket updated']);
        break;

    case 'reply_ticket':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $ticket_id = (int)($_POST['ticket_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');

        if (!$ticket_id || empty($message)) {
            json_response(['success' => false, 'message' => 'Ticket ID and message required'], 400);
        }

        $user = get_logged_in_user();
        $author_name = ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '');
        $author_name = trim($author_name) ?: $user['username'];
        $author_email = $user['email'];
        $reply_type = 'admin';
        $is_internal = isset($_POST['is_internal']) ? 1 : 0;

        $stmt = $connection->prepare("INSERT INTO support_ticket_replies (ticket_id, reply_type, author_name, author_email, message, is_internal) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('issssi', $ticket_id, $reply_type, $author_name, $author_email, $message, $is_internal);
        $stmt->execute();
        $reply_id = $stmt->insert_id;
        $stmt->close();

        // Update ticket status to in_progress if it was open
        $stmt = $connection->prepare("UPDATE support_tickets SET status = 'in_progress' WHERE id = ? AND status = 'open'");
        $stmt->bind_param('i', $ticket_id);
        $stmt->execute();
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'message' => 'Reply added', 'id' => $reply_id]);
        break;

    case 'get_contacts':
        require_auth_api();
        $connection = get_db_connection();

        $status = $_GET['status'] ?? '';
        $search = $_GET['search'] ?? '';

        $where = ['1=1'];
        $params = [];
        $types = '';

        if ($status) { $where[] = "cs.status = ?"; $params[] = $status; $types .= 's'; }
        if ($search) {
            $where[] = "(cs.name LIKE ? OR cs.email LIKE ? OR cs.company LIKE ? OR cs.message LIKE ?)";
            $s = "%{$search}%";
            $params[] = $s; $params[] = $s; $params[] = $s; $params[] = $s;
            $types .= 'ssss';
        }

        $where_sql = implode(' AND ', $where);
        $sql = "SELECT cs.* FROM contact_submissions cs WHERE {$where_sql} ORDER BY cs.created_at DESC LIMIT 100";
        $stmt = $connection->prepare($sql);
        if ($types) { $stmt->bind_param($types, ...$params); }
        $stmt->execute();
        $contacts = stmt_fetch_all($stmt);
        $stmt->close();

        // Get counts by status
        $stmt = $connection->prepare("SELECT status, COUNT(*) as c FROM contact_submissions GROUP BY status");
        $stmt->execute();
        $status_counts = [];
        $rows = stmt_fetch_all($stmt);
        foreach ($rows as $r) { $status_counts[$r['status']] = (int)$r['c']; }
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'contacts' => $contacts, 'status_counts' => $status_counts]);
        break;

    case 'update_contact':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { json_response(['success' => false, 'message' => 'Contact ID required'], 400); }

        $updates = [];
        $params = [];
        $types = '';

        $allowed = ['status', 'priority', 'notes'];
        foreach ($allowed as $field) {
            if (isset($_POST[$field])) {
                $updates[] = "`$field` = ?";
                $params[] = $_POST[$field];
                $types .= 's';
            }
        }

        if (empty($updates)) { json_response(['success' => false, 'message' => 'No fields to update'], 400); }

        $params[] = $id;
        $types .= 'i';

        $sql = "UPDATE contact_submissions SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => $affected >= 0, 'message' => 'Contact updated']);
        break;

    // ============================================
    // ACTIVE PROJECTS (user templates with user info)
    // ============================================

    case 'get_active_projects':
        require_auth_api();
        $connection = get_db_connection();

        // Get user templates
        $sql = "SELECT ut.id, ut.user_id, ut.template_id, ut.slug as page_slug, ut.status, ut.published_at, ut.created_at, ut.updated_at,
                       u.username, u.email, u.first_name, u.last_name,
                       t.name as template_name, t.slug as template_slug, i.name as industry_name,
                       'user_template' as source_type
                FROM user_templates ut
                JOIN users u ON ut.user_id = u.id
                JOIN templates t ON ut.template_id = t.id
                LEFT JOIN industries i ON t.industry_id = i.id";
        $stmt = $connection->prepare($sql);
        $stmt->execute();
        $user_templates = stmt_fetch_all($stmt);
        $stmt->close();

        // Get prospect previews (prospect_previews.prospect_id references leads.id)
        $sql2 = "SELECT pp.id, pp.prospect_id, pp.template_id, 'home' as page_slug, 'preview' as status, 
                        NULL as published_at, pp.created_at, pp.updated_at,
                        p.username, l.email, l.business_name,
                        t.name as template_name, t.slug as template_slug, i.name as industry_name,
                        'prospect_preview' as source_type, pp.preview_content
                 FROM prospect_previews pp
                 JOIN leads l ON pp.prospect_id = l.id
                 LEFT JOIN prospects p ON p.leads_id = l.id
                 JOIN templates t ON pp.template_id = t.id
                 LEFT JOIN industries i ON t.industry_id = i.id
                 WHERE pp.is_active = 1
                 ORDER BY pp.updated_at DESC";
        $stmt2 = $connection->prepare($sql2);
        $stmt2->execute();
        $prospect_previews = stmt_fetch_all($stmt2);
        $stmt2->close();

        // Extract display name from preview_content JSON and set consistent fields
        foreach ($prospect_previews as &$pp) {
            $content = json_decode($pp['preview_content'] ?? '{}', true);
            $meta_name = $content['meta']['business_name'] ?? '';
            $pp['first_name'] = $pp['business_name'] ?: $meta_name ?: $pp['username'];
            $pp['last_name'] = '';
            unset($pp['preview_content']); // Don't send full content to listing
        }
        unset($pp);

        close_db_connection($connection);

        // Merge and sort by updated_at
        $projects = array_merge($user_templates, $prospect_previews);
        usort($projects, function($a, $b) {
            return strtotime($b['updated_at']) - strtotime($a['updated_at']);
        });

        json_response(['success' => true, 'projects' => $projects]);
        break;

    // ============================================
    // CALENDAR EVENTS
    // ============================================

    case 'get_calendar_events':
        require_auth_api();
        $connection = get_db_connection();
        $user = get_logged_in_user();

        $year = (int)($_GET['year'] ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('n'));
        $user_id = $_GET['user_id'] ?? '';

        $start = sprintf('%04d-%02d-01 00:00:00', $year, $month);
        $end = date('Y-m-t 23:59:59', strtotime($start));

        $where = ["ce.start_time >= ? AND ce.start_time <= ?"];
        $params = [$start, $end];
        $types = 'ss';

        if ($user_id) {
            $where[] = "ce.user_id = ?";
            $params[] = (int)$user_id;
            $types .= 'i';
        }

        $where_sql = implode(' AND ', $where);
        $sql = "SELECT ce.*, u.username, u.first_name, u.last_name, l.business_name as lead_name
                FROM calendar_events ce
                LEFT JOIN users u ON ce.user_id = u.id
                LEFT JOIN leads l ON ce.lead_id = l.id
                WHERE {$where_sql}
                ORDER BY ce.start_time ASC";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $events = stmt_fetch_all($stmt);
        $stmt->close();

        // Also fetch follow-up dates from leads table
        $followup_where = ["l.next_followup_date >= ? AND l.next_followup_date <= ?"];
        $followup_params = [$start, $end];
        $followup_types = 'ss';

        // Filter by assigned_to or assigned_va based on user role
        if ($user['role'] === 'va') {
            $followup_where[] = "l.assigned_va = ?";
            $followup_params[] = (int)$user['id'];
            $followup_types .= 'i';
        } elseif ($user['role'] === 'admin') {
            // Admin sees all follow-ups, or filter by user_id if provided
            if ($user_id) {
                $followup_where[] = "(l.assigned_to = ? OR l.assigned_va = ?)";
                $followup_params[] = (int)$user_id;
                $followup_params[] = (int)$user_id;
                $followup_types .= 'ii';
            }
        }

        $followup_where_sql = implode(' AND ', $followup_where);
        $followup_sql = "SELECT l.id as lead_id, l.business_name, l.next_followup_date, l.contact_priority,
                                l.assigned_to, l.assigned_va
                         FROM leads l
                         WHERE {$followup_where_sql} AND l.next_followup_date IS NOT NULL
                         ORDER BY l.next_followup_date ASC";
        $stmt = $connection->prepare($followup_sql);
        $stmt->bind_param($followup_types, ...$followup_params);
        $stmt->execute();
        $followups = stmt_fetch_all($stmt);
        $stmt->close();

        // Convert follow-ups to calendar event format
        foreach ($followups as $f) {
            $priority_colors = [
                'high' => '#ef4444',
                'medium' => '#f59e0b', 
                'low' => '#22c55e'
            ];
            $color = $priority_colors[$f['contact_priority']] ?? '#3b82f6';
            
            $events[] = [
                'id' => 'followup_' . $f['lead_id'],
                'title' => 'Follow-up: ' . $f['business_name'],
                'start_time' => $f['next_followup_date'],
                'end_time' => null,
                'event_type' => 'follow_up',
                'lead_id' => $f['lead_id'],
                'lead_name' => $f['business_name'],
                'color' => $color,
                'is_followup' => true,
                'status' => 'scheduled',
                'description' => 'Scheduled follow-up for ' . $f['business_name']
            ];
        }

        // Sort all events by start_time
        usort($events, function($a, $b) {
            return strtotime($a['start_time']) - strtotime($b['start_time']);
        });

        close_db_connection($connection);

        json_response(['success' => true, 'events' => $events]);
        break;

    case 'create_calendar_event':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $user = get_logged_in_user();
        $connection = get_db_connection();

        $title = trim($_POST['title'] ?? '');
        $event_type = $_POST['event_type'] ?? 'task';
        $start_time = $_POST['start_time'] ?? '';
        $end_time = $_POST['end_time'] ?? null;
        $description = $_POST['description'] ?? null;
        $lead_id = !empty($_POST['lead_id']) ? (int)$_POST['lead_id'] : null;
        $is_all_day = isset($_POST['is_all_day']) ? 1 : 0;
        $color = $_POST['color'] ?? null;

        if (empty($title) || empty($start_time)) {
            json_response(['success' => false, 'message' => 'Title and start time are required'], 400);
        }

        $valid_types = ['call','meeting','follow_up','demo','task','other'];
        if (!in_array($event_type, $valid_types)) {
            json_response(['success' => false, 'message' => 'Invalid event type'], 400);
        }

        $stmt = $connection->prepare("INSERT INTO calendar_events (user_id, lead_id, title, description, event_type, start_time, end_time, is_all_day, color) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('iisssssis', $user['id'], $lead_id, $title, $description, $event_type, $start_time, $end_time, $is_all_day, $color);
        $stmt->execute();
        $event_id = $stmt->insert_id;
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => true, 'message' => 'Event created', 'id' => $event_id]);
        break;

    case 'update_calendar_event':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { json_response(['success' => false, 'message' => 'Event ID required'], 400); }

        $updates = [];
        $params = [];
        $types = '';

        $allowed = ['title', 'description', 'event_type', 'start_time', 'end_time', 'status', 'color'];
        foreach ($allowed as $field) {
            if (isset($_POST[$field])) {
                $updates[] = "`$field` = ?";
                $params[] = $_POST[$field];
                $types .= 's';
            }
        }
        if (isset($_POST['is_all_day'])) {
            $updates[] = "`is_all_day` = ?";
            $params[] = (int)$_POST['is_all_day'];
            $types .= 'i';
        }
        if (isset($_POST['lead_id'])) {
            $updates[] = "`lead_id` = ?";
            $params[] = !empty($_POST['lead_id']) ? (int)$_POST['lead_id'] : null;
            $types .= 'i';
        }

        if (empty($updates)) { json_response(['success' => false, 'message' => 'No fields to update'], 400); }

        $params[] = $id;
        $types .= 'i';

        $sql = "UPDATE calendar_events SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => $affected >= 0, 'message' => 'Event updated']);
        break;

    case 'delete_calendar_event':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { json_response(['success' => false, 'message' => 'Event ID required'], 400); }

        $stmt = $connection->prepare("DELETE FROM calendar_events WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => $affected > 0, 'message' => $affected > 0 ? 'Event deleted' : 'Event not found']);
        break;

    // ============================================
    // PROSPECT PREVIEWS
    // ============================================

    case 'save_prospect_preview':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $lead_id = (int)($_POST['prospect_id'] ?? 0); // frontend sends leads.id
        $template_id = (int)($_POST['template_id'] ?? 0);
        $preview_content = $_POST['preview_content'] ?? '{}';

        if (!$lead_id || !$template_id) {
            json_response(['success' => false, 'message' => 'Prospect ID and Template ID are required'], 400);
        }

        // Validate JSON
        json_decode($preview_content);
        if (json_last_error() !== JSON_ERROR_NONE) {
            json_response(['success' => false, 'message' => 'Invalid JSON content'], 400);
        }

        // Ensure a prospects row exists for this lead; create one if not
        $stmt = $connection->prepare("SELECT id FROM prospects WHERE leads_id = ?");
        $stmt->bind_param('i', $lead_id);
        $stmt->execute();
        $stmt->bind_result($real_prospect_id);
        $found = $stmt->fetch();
        $stmt->close();

        if (!$found) {
            // Auto-create the prospects row
            $current_user = get_logged_in_user();
            $created_by = $current_user['id'] ?? 0;
            $stmt = $connection->prepare("INSERT INTO prospects (leads_id, created_by) VALUES (?, ?)");
            $stmt->bind_param('ii', $lead_id, $created_by);
            $stmt->execute();
            $real_prospect_id = $stmt->insert_id;
            $stmt->close();
        }

        // Check if preview already exists for this prospect (using prospects.id)
        $stmt = $connection->prepare("SELECT id FROM prospect_previews WHERE prospect_id = ?");
        $stmt->bind_param('i', $real_prospect_id);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();

        if ($exists) {
            // Update existing
            $stmt = $connection->prepare("UPDATE prospect_previews SET template_id = ?, preview_content = ?, updated_at = NOW() WHERE prospect_id = ?");
            $stmt->bind_param('isi', $template_id, $preview_content, $real_prospect_id);
        } else {
            // Insert new
            $stmt = $connection->prepare("INSERT INTO prospect_previews (prospect_id, template_id, preview_content) VALUES (?, ?, ?)");
            $stmt->bind_param('iis', $real_prospect_id, $template_id, $preview_content);
        }

        $stmt->execute();
        $preview_id = $exists ? null : $stmt->insert_id;
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => true, 'message' => 'Prospect preview saved', 'id' => $preview_id, 'prospect_id' => $real_prospect_id]);
        break;

    case 'get_prospect_preview':
        require_auth_api();
        $connection = get_db_connection();
        $prospect_id = (int)($_GET['prospect_id'] ?? 0);

        if (!$prospect_id) {
            json_response(['success' => false, 'message' => 'Prospect ID required'], 400);
        }

        // prospect_id parameter is actually leads.id, need to join through prospects table
        $stmt = $connection->prepare("
            SELECT pp.*, t.name as template_name, t.slug as template_slug, i.name as industry_name,
                   l.business_name, p.username, l.email, l.phone
            FROM prospect_previews pp
            JOIN prospects p ON pp.prospect_id = p.id
            JOIN leads l ON p.leads_id = l.id
            JOIN templates t ON pp.template_id = t.id
            LEFT JOIN industries i ON t.industry_id = i.id
            WHERE p.leads_id = ?
        ");
        $stmt->bind_param('i', $prospect_id);
        $stmt->execute();
        $preview = stmt_fetch_assoc($stmt);
        $stmt->close();
        close_db_connection($connection);

        if (!$preview) {
            json_response(['success' => false, 'message' => 'Preview not found'], 404);
        }

        json_response(['success' => true, 'preview' => $preview]);
        break;

    case 'update_prospect_preview':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $prospect_id = (int)($_POST['prospect_id'] ?? 0);
        $template_id = (int)($_POST['template_id'] ?? 0);
        $content = $_POST['content'] ?? '{}';

        if (!$prospect_id || !$template_id) {
            json_response(['success' => false, 'message' => 'Prospect ID and template ID required'], 400);
        }

        $connection = get_db_connection();

        // First get the prospects.id from leads.id (prospect_id parameter is actually leads.id)
        $stmt = $connection->prepare("SELECT id FROM prospects WHERE leads_id = ?");
        $stmt->bind_param('i', $prospect_id);
        $stmt->execute();
        $stmt->bind_result($real_prospect_id);
        if (!$stmt->fetch()) {
            $stmt->close();
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Prospect not found'], 404);
        }
        $stmt->close();

        // Check if preview exists for this prospect
        $stmt = $connection->prepare("SELECT id FROM prospect_previews WHERE prospect_id = ?");
        $stmt->bind_param('i', $real_prospect_id);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();

        if (!$exists) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Preview not found for this prospect'], 404);
        }

        // Update existing preview
        $stmt = $connection->prepare("UPDATE prospect_previews SET template_id = ?, preview_content = ?, updated_at = NOW() WHERE prospect_id = ?");
        $stmt->bind_param('isi', $template_id, $content, $real_prospect_id);
        $stmt->execute();
        $preview_id = $stmt->insert_id;
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => true, 'message' => 'Prospect preview updated successfully', 'id' => $preview_id]);
        break;

    case 'send_template_email':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $prospect_id = (int)($_POST['prospect_id'] ?? 0);
        $sender_type = $_POST['sender_type'] ?? 'admin'; // 'admin' or 'va'
        $sender_user_id = (int)($_POST['sender_user_id'] ?? 0);
        
        if (!$prospect_id) {
            json_response(['success' => false, 'message' => 'Prospect ID required'], 400);
        }

        $connection = get_db_connection();

        // Get lead info and preview info
        $stmt = $connection->prepare("SELECT l.*, pp.id as preview_id, pp.created_at as preview_created_at FROM leads l LEFT JOIN prospects p ON l.id = p.leads_id LEFT JOIN prospect_previews pp ON p.id = pp.prospect_id WHERE l.id = ?");
        $stmt->bind_param('i', $prospect_id);
        $stmt->execute();
        $prospect = stmt_fetch_assoc($stmt);
        $stmt->close();

        if (!$prospect) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Prospect not found'], 404);
        }

        if (empty($prospect['email'])) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Prospect has no email address'], 400);
        }

        if (empty($prospect['username'])) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Prospect has no username set. Set a username first.'], 400);
        }

        // Get sender info if VA
        $sender_email = 'noreply@kfdigitals.com';
        $sender_name = 'KF Digitals';
        if ($sender_type === 'va' && $sender_user_id > 0) {
            $stmt = $connection->prepare("SELECT email, first_name, last_name FROM users WHERE id = ? AND role = 'va'");
            $stmt->bind_param('i', $sender_user_id);
            $stmt->execute();
            $sender = stmt_fetch_assoc($stmt);
            $stmt->close();
            if ($sender && !empty($sender['email'])) {
                $sender_email = $sender['email'];
                $sender_name = trim(($sender['first_name'] ?? '') . ' ' . ($sender['last_name'] ?? '')) ?: 'KF Digitals Team';
            }
        }

        // Check if PHPMailer is available - try autoload first, fallback to direct require
        $autoload = __DIR__ . '/../../vendor/autoload.php';
        $phpmailer_dir = __DIR__ . '/../../vendor/phpmailer/phpmailer/src';
        
        if (file_exists($autoload)) {
            require_once $autoload;
        }
        
        // If autoloader didn't register the class, load PHPMailer files directly
        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            if (!is_dir($phpmailer_dir)) {
                close_db_connection($connection);
                json_response(['success' => false, 'message' => 'PHPMailer not found. Run composer install.'], 500);
            }
            require_once $phpmailer_dir . '/Exception.php';
            require_once $phpmailer_dir . '/PHPMailer.php';
            require_once $phpmailer_dir . '/SMTP.php';
        }
        
        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'PHPMailer class not available.'], 500);
        }

        // Load SMTP config
        $smtp_config = [];
        $smtp_config_path = __DIR__ . '/../../config/smtp_config.php';
        if (file_exists($smtp_config_path)) {
            $smtp_config = require $smtp_config_path;
        }

        if (empty($smtp_config['host']) || empty($smtp_config['username'])) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'SMTP not configured. See SMTP_README.md for setup instructions.'], 500);
        }

        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $smtp_config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $smtp_config['username'];
            $mail->Password = $smtp_config['password'];
            $mail->SMTPSecure = $smtp_config['encryption'] ?? 'tls';
            $mail->Port = $smtp_config['port'] ?? 587;

            // Set From based on sender type
            if ($sender_type === 'va' && $sender_email !== 'noreply@kfdigitals.com') {
                $mail->setFrom($sender_email, $sender_name);
            } else {
                $mail->setFrom($smtp_config['from_email'] ?? 'noreply@kfdigitals.com', $smtp_config['from_name'] ?? 'KF Digitals');
            }
            
            $mail->addAddress($prospect['email'], $prospect['contact_name'] ?? $prospect['business_name']);
            
            // CC the lead designer
            $mail->addCC('ah.franklin@kfdigitals.com', 'A.H. Franklin');

            $preview_url = 'https://sales.kfdigitals.com/';
            $username = htmlspecialchars($prospect['username']);
            $preview_date = !empty($prospect['preview_created_at']) ? date('F j, Y', strtotime($prospect['preview_created_at'])) : date('F j, Y');

            $mail->isHTML(true);
            $mail->Subject = 'Your Website Preview is Ready - ' . ($prospect['business_name'] ?? 'Preview');
            $mail->Body = "
                <html>
                <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                    <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                        <p>Hi there,</p>
                        
                        <p>I wanted to follow up and let you know I've completed several website template options for your business. Each one is fully built and ready to go—all that's left is your review and approval before we finalize.</p>
                        
                        <p>You can view the templates and access your account here:<br>
                        <a href='{$preview_url}' style='color: #6366f1;'>{$preview_url}</a></p>
                        
                        <p>To log in, simply use:</p>
                        <p style='background: #f5f5f5; padding: 15px; border-radius: 8px;'>
                            <strong>Username:</strong> {$username}<br>
                            <strong>Date:</strong> {$preview_date}
                        </p>
                        
                        <p>Once you've had a chance to look everything over, just let me know:</p>
                        <ul>
                            <li>Which version you prefer, or</li>
                            <li>Any changes or adjustments you'd like me to make</li>
                        </ul>
                        
                        <p>I can handle updates quickly and move straight into finalization.</p>
                        
                        <p>I've also cc'd our lead designer so they're in the loop and can assist if any technical questions come up.</p>
                        
                        <p>Looking forward to your feedback!</p>
                        
                        <p>Best regards,<br>
                        <strong>Riley</strong><br>
                        KF Digitals<br>
                        <a href='mailto:Riley@kfdigitals.com' style='color: #6366f1;'>Riley@kfdigitals.com</a><br>
                        (470) 944-9208<br>
                        <a href='https://kfdigitals.com' style='color: #6366f1;'>https://kfdigitals.com</a></p>
                    </div>
                </body>
                </html>
            ";
            $mail->AltBody = "Hi there,\n\nI wanted to follow up and let you know I've completed several website template options for your business.\n\nView your templates at: {$preview_url}\n\nUsername: {$username}\nDate: {$preview_date}\n\nLooking forward to your feedback!\n\nBest regards,\nRiley\nKF Digitals\nRiley@kfdigitals.com\n(470) 944-9208";

            $mail->send();

            // Update prospect status to proposal_sent if it was needs_template
            $stmt = $connection->prepare("UPDATE leads SET lead_status = 'proposal_sent' WHERE id = ? AND lead_status = 'needs_template'");
            $stmt->bind_param('i', $prospect_id);
            $stmt->execute();
            $stmt->close();

            close_db_connection($connection);
            json_response(['success' => true, 'message' => 'Email sent successfully']);

        } catch (Exception $e) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Failed to send email: ' . $e->getMessage()], 500);
        }
        break;

    // ============================================
    // PREVIEW TOKEN (for sales portal auto-auth)
    // ============================================

    case 'generate_preview_token':
        require_auth_api(); // Any authenticated user; role-based restriction applied below
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $pt_username = trim($_POST['username'] ?? '');
        if (!$pt_username) {
            json_response(['success' => false, 'message' => 'Username required'], 400);
        }

        // Regular users may only generate tokens for their own username
        $pt_caller = get_logged_in_user();
        if (!has_role(['admin', 'va']) && $pt_caller['username'] !== $pt_username) {
            json_response(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $connection = get_db_connection();

        // Verify username exists in leads or users table
        $stmt = $connection->prepare("SELECT id FROM leads WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $pt_username);
        $stmt->execute();
        $stmt->store_result();
        $pt_found = $stmt->num_rows > 0;
        $stmt->close();

        if (!$pt_found) {
            $stmt = $connection->prepare("SELECT id FROM users WHERE username = ? AND is_active = 1 LIMIT 1");
            $stmt->bind_param('s', $pt_username);
            $stmt->execute();
            $stmt->store_result();
            $pt_found = $stmt->num_rows > 0;
            $stmt->close();
        }

        if (!$pt_found) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Username not found'], 404);
        }

        // Create preview_tokens table if it doesn't exist
        $connection->query("
            CREATE TABLE IF NOT EXISTS preview_tokens (
                id INT AUTO_INCREMENT PRIMARY KEY,
                token VARCHAR(64) NOT NULL UNIQUE,
                username VARCHAR(255) NOT NULL,
                created_by INT NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME DEFAULT NULL,
                INDEX idx_token (token),
                INDEX idx_expires (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Prune expired tokens
        $connection->query("DELETE FROM preview_tokens WHERE expires_at < NOW()");

        // Issue a secure single-use token valid for 15 minutes
        $pt_token = bin2hex(random_bytes(32));
        $pt_created_by = $pt_caller['id'];
        $pt_expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        $stmt = $connection->prepare("INSERT INTO preview_tokens (token, username, created_by, expires_at) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssis', $pt_token, $pt_username, $pt_created_by, $pt_expires);
        $stmt->execute();
        $stmt->close();
        close_db_connection($connection);

        json_response(['success' => true, 'token' => $pt_token]);
        break;

    // ============================================
    // CONSULTATIONS (Phase 3)
    // ============================================

    case 'schedule_consultation':
        require_auth_api();
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }

        $user         = get_logged_in_user();
        $req_date     = trim($_POST['date']  ?? '');
        $req_time     = trim($_POST['time']  ?? '');
        $notes        = trim($_POST['notes'] ?? '');

        // Validate date format YYYY-MM-DD
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $req_date) || !strtotime($req_date)) {
            json_response(['success' => false, 'message' => 'Invalid date'], 400);
        }

        // Enforce 48-hour minimum from now
        $requested_ts = strtotime($req_date);
        if ($requested_ts < time() + 48 * 3600) {
            json_response(['success' => false, 'message' => 'Please choose a date at least 48 hours from now'], 400);
        }

        // Validate day of week (Mon–Fri)
        $dow = (int) date('N', $requested_ts); // 1=Mon … 7=Sun
        if ($dow > 5) {
            json_response(['success' => false, 'message' => 'Consultations are only available Monday through Friday'], 400);
        }

        // Validate time slot
        $allowed_times = ['9:00 AM','10:00 AM','11:00 AM','12:00 PM','1:00 PM','2:00 PM','3:00 PM','4:00 PM','5:00 PM'];
        if (!in_array($req_time, $allowed_times, true)) {
            json_response(['success' => false, 'message' => 'Invalid time slot'], 400);
        }

        // Truncate notes to 1000 chars
        $notes = mb_substr($notes, 0, 1000);

        $connection   = get_db_connection();
        $title        = 'Web Consultation';
        $start_dt     = $req_date . ' ' . date('H:i:s', strtotime($req_time));
        $end_dt       = date('Y-m-d H:i:s', strtotime($start_dt) + 30 * 60);
        $status       = 'scheduled';
        $event_type   = 'consult'; // Will fall back to 'other' if enum doesn't include 'consult' yet

        // Try with 'consult' first; on failure (enum constraint), retry with 'other'
        $inserted     = false;
        foreach (['consult', 'other'] as $et) {
            $stmt = $connection->prepare("
                INSERT INTO calendar_events (user_id, title, event_type, start_time, end_time, description, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            if (!$stmt) { continue; }
            $stmt->bind_param('issssss', $user['id'], $title, $et, $start_dt, $end_dt, $notes, $status);
            if ($stmt->execute()) {
                $consult_id = $stmt->insert_id;
                $stmt->close();
                $inserted = true;
                break;
            }
            $stmt->close();
        }
        close_db_connection($connection);
        if (!$inserted) {
            json_response(['success' => false, 'message' => 'Could not save consultation. Please contact support.'], 500);
        }

        try { log_activity('consultation_requested', 'calendar_events', $consult_id); } catch (\Throwable $_) {}
        json_response(['success' => true, 'message' => 'Consultation slot reserved', 'id' => $consult_id]);
        break;

    // ============================================
    // E-COMMERCE: PRODUCTS
    // ============================================

    case 'get_store_products':
        require_auth_api();
        $user = get_logged_in_user();
        $connection = get_db_connection();
        $stmt = $connection->prepare("SELECT * FROM store_products WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $products = stmt_fetch_all($stmt);
        $stmt->close();
        foreach ($products as &$p) {
            $p['images'] = json_decode($p['images'], true) ?: [];
        }
        unset($p);
        close_db_connection($connection);
        json_response(['success' => true, 'products' => $products]);
        break;

    case 'save_store_product':
        require_auth_api();
        if ($method !== 'POST') json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        $user = get_logged_in_user();

        $id            = intval($_POST['id'] ?? 0);
        $name          = trim($_POST['name'] ?? '');
        $description   = trim($_POST['description'] ?? '');
        $price         = floatval($_POST['price'] ?? 0);
        $sale_price    = isset($_POST['sale_price']) && $_POST['sale_price'] !== '' ? floatval($_POST['sale_price']) : null;
        $product_type  = in_array($_POST['product_type'] ?? '', ['physical','digital']) ? $_POST['product_type'] : 'physical';
        $images        = $_POST['images'] ?? '[]';
        $sku           = trim($_POST['sku'] ?? '');
        $stock_qty     = intval($_POST['stock_quantity'] ?? 0);
        $track_inv     = intval($_POST['track_inventory'] ?? 0);
        $is_active     = intval($_POST['is_active'] ?? 1);
        $digital_url   = trim($_POST['digital_file_url'] ?? '');
        $weight        = isset($_POST['weight']) && $_POST['weight'] !== '' ? floatval($_POST['weight']) : null;

        if (empty($name)) json_response(['success' => false, 'message' => 'Product name is required'], 400);
        if ($price < 0) json_response(['success' => false, 'message' => 'Price must be positive'], 400);

        $connection = get_db_connection();

        if ($id > 0) {
            // Verify ownership
            $chk = $connection->prepare("SELECT id FROM store_products WHERE id = ? AND user_id = ?");
            $chk->bind_param('ii', $id, $user['id']);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows === 0) { $chk->close(); close_db_connection($connection); json_response(['success' => false, 'message' => 'Product not found'], 404); }
            $chk->close();

            $stmt = $connection->prepare("UPDATE store_products SET name=?, description=?, price=?, sale_price=?, product_type=?, images=?, sku=?, stock_quantity=?, track_inventory=?, is_active=?, digital_file_url=?, weight=? WHERE id=? AND user_id=?");
            $stmt->bind_param('ssddsssiiisdii', $name, $description, $price, $sale_price, $product_type, $images, $sku, $stock_qty, $track_inv, $is_active, $digital_url, $weight, $id, $user['id']);
            $stmt->execute();
            $stmt->close();
            close_db_connection($connection);
            json_response(['success' => true, 'message' => 'Product updated', 'product_id' => $id]);
        } else {
            $stmt = $connection->prepare("INSERT INTO store_products (user_id, name, description, price, sale_price, product_type, images, sku, stock_quantity, track_inventory, is_active, digital_file_url, weight) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('issddsssiiisd', $user['id'], $name, $description, $price, $sale_price, $product_type, $images, $sku, $stock_qty, $track_inv, $is_active, $digital_url, $weight);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            close_db_connection($connection);
            json_response(['success' => true, 'message' => 'Product created', 'product_id' => $newId]);
        }
        break;

    case 'delete_store_product':
        require_auth_api();
        if ($method !== 'POST') json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        $user = get_logged_in_user();
        $id = intval($_POST['product_id'] ?? 0);
        if (!$id) json_response(['success' => false, 'message' => 'Product ID required'], 400);

        $connection = get_db_connection();
        $stmt = $connection->prepare("UPDATE store_products SET is_active = 0 WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $id, $user['id']);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        close_db_connection($connection);
        json_response($affected ? ['success' => true, 'message' => 'Product deleted'] : ['success' => false, 'message' => 'Product not found']);
        break;

    // ============================================
    // E-COMMERCE: ORDERS
    // ============================================

    case 'get_store_orders':
        require_auth_api();
        $user = get_logged_in_user();
        $connection = get_db_connection();

        $statusFilter = $_GET['status'] ?? '';
        $sql = "SELECT * FROM store_orders WHERE user_id = ?";
        $params = [$user['id']];
        $types = 'i';
        if ($statusFilter && in_array($statusFilter, ['pending','processing','shipped','delivered','cancelled','refunded'])) {
            $sql .= " AND status = ?";
            $params[] = $statusFilter;
            $types .= 's';
        }
        $sql .= " ORDER BY created_at DESC";

        $stmt = $connection->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $orders = stmt_fetch_all($stmt);
        $stmt->close();

        // Attach items to each order
        foreach ($orders as &$order) {
            $order['shipping_address'] = json_decode($order['shipping_address'], true) ?: null;
            $istmt = $connection->prepare("SELECT * FROM store_order_items WHERE order_id = ?");
            $istmt->bind_param('i', $order['id']);
            $istmt->execute();
            $order['items'] = stmt_fetch_all($istmt);
            $istmt->close();
        }
        unset($order);

        close_db_connection($connection);
        json_response(['success' => true, 'orders' => $orders]);
        break;

    case 'update_order_status':
        require_auth_api();
        if ($method !== 'POST') json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        $user = get_logged_in_user();

        $orderId   = intval($_POST['order_id'] ?? 0);
        $newStatus = $_POST['status'] ?? '';
        $tracking  = trim($_POST['tracking_number'] ?? '');
        $carrier   = trim($_POST['tracking_carrier'] ?? '');
        $notes     = trim($_POST['notes'] ?? '');

        $validStatuses = ['pending','processing','shipped','delivered','cancelled','refunded'];
        if (!$orderId) json_response(['success' => false, 'message' => 'Order ID required'], 400);
        if (!in_array($newStatus, $validStatuses)) json_response(['success' => false, 'message' => 'Invalid status'], 400);

        $connection = get_db_connection();
        $stmt = $connection->prepare("UPDATE store_orders SET status = ?, tracking_number = ?, tracking_carrier = ?, notes = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ssssii', $newStatus, $tracking, $carrier, $notes, $orderId, $user['id']);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        close_db_connection($connection);
        json_response($affected ? ['success' => true, 'message' => 'Order updated'] : ['success' => false, 'message' => 'Order not found']);
        break;

    // ============================================
    // E-COMMERCE: STORE SETTINGS
    // ============================================

    case 'get_store_settings':
        require_auth_api();
        $user = get_logged_in_user();
        $connection = get_db_connection();
        $stmt = $connection->prepare("SELECT * FROM store_settings WHERE user_id = ? LIMIT 1");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $settings = stmt_fetch_assoc($stmt);
        $stmt->close();
        close_db_connection($connection);
        json_response(['success' => true, 'settings' => $settings]);
        break;

    case 'save_store_settings':
        require_auth_api();
        if ($method !== 'POST') json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        $user = get_logged_in_user();

        $storeName     = trim($_POST['store_name'] ?? '');
        $storeDesc     = trim($_POST['store_description'] ?? '');
        $currency      = strtoupper(trim($_POST['currency'] ?? 'USD'));
        $shippingRate   = floatval($_POST['shipping_flat_rate'] ?? 0);
        $freeThreshold = isset($_POST['free_shipping_threshold']) && $_POST['free_shipping_threshold'] !== '' ? floatval($_POST['free_shipping_threshold']) : null;

        $connection = get_db_connection();
        // Upsert
        $chk = $connection->prepare("SELECT id FROM store_settings WHERE user_id = ?");
        $chk->bind_param('i', $user['id']);
        $chk->execute();
        $chk->store_result();
        $exists = $chk->num_rows > 0;
        $chk->close();

        if ($exists) {
            $stmt = $connection->prepare("UPDATE store_settings SET store_name=?, store_description=?, currency=?, shipping_flat_rate=?, free_shipping_threshold=? WHERE user_id=?");
            $stmt->bind_param('sssddi', $storeName, $storeDesc, $currency, $shippingRate, $freeThreshold, $user['id']);
        } else {
            $stmt = $connection->prepare("INSERT INTO store_settings (user_id, store_name, store_description, currency, shipping_flat_rate, free_shipping_threshold) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('isssdd', $user['id'], $storeName, $storeDesc, $currency, $shippingRate, $freeThreshold);
        }
        $stmt->execute();
        $stmt->close();
        close_db_connection($connection);
        json_response(['success' => true, 'message' => 'Store settings saved']);
        break;

    // ============================================
    // BLOG: POSTS
    // ============================================

    case 'get_blog_posts':
        require_auth_api();
        $user = get_logged_in_user();
        $connection = get_db_connection();
        $stmt = $connection->prepare("
            SELECT bp.*, bc.name as category_name 
            FROM blog_posts bp 
            LEFT JOIN blog_categories bc ON bp.category_id = bc.id 
            WHERE bp.user_id = ? 
            ORDER BY bp.created_at DESC
        ");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $posts = stmt_fetch_all($stmt);
        $stmt->close();
        close_db_connection($connection);
        json_response(['success' => true, 'posts' => $posts]);
        break;

    case 'save_blog_post':
        require_auth_api();
        if ($method !== 'POST') json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        $user = get_logged_in_user();

        $id = intval($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $excerpt = trim($_POST['excerpt'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $featured_image = trim($_POST['featured_image'] ?? '');
        $category_id = intval($_POST['category_id'] ?? 0) ?: null;
        $status = in_array($_POST['status'] ?? '', ['draft','published','archived']) ? $_POST['status'] : 'draft';

        if (empty($title)) json_response(['success' => false, 'message' => 'Title is required'], 400);
        if (empty($content)) json_response(['success' => false, 'message' => 'Content is required'], 400);

        // Auto-generate slug if empty
        if (empty($slug)) {
            $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $title));
            $slug = trim($slug, '-');
        }

        $connection = get_db_connection();

        if ($id > 0) {
            // Verify ownership
            $chk = $connection->prepare("SELECT id FROM blog_posts WHERE id = ? AND user_id = ?");
            $chk->bind_param('ii', $id, $user['id']);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows === 0) { $chk->close(); close_db_connection($connection); json_response(['success' => false, 'message' => 'Post not found'], 404); }
            $chk->close();

            $stmt = $connection->prepare("UPDATE blog_posts SET title=?, slug=?, excerpt=?, content=?, featured_image=?, category_id=?, status=?, published_at=? WHERE id=? AND user_id=?");
            $published_at = ($status === 'published' && !$post['published_at']) ? date('Y-m-d H:i:s') : null;
            $stmt->bind_param('sssssisssi', $title, $slug, $excerpt, $content, $featured_image, $category_id, $status, $published_at, $id, $user['id']);
            $stmt->execute();
            $stmt->close();
            close_db_connection($connection);
            json_response(['success' => true, 'message' => 'Post updated', 'post_id' => $id]);
        } else {
            $stmt = $connection->prepare("INSERT INTO blog_posts (user_id, title, slug, excerpt, content, featured_image, category_id, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $published_at = $status === 'published' ? date('Y-m-d H:i:s') : null;
            $stmt->bind_param('issssssis', $user['id'], $title, $slug, $excerpt, $content, $featured_image, $category_id, $status, $published_at);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            close_db_connection($connection);
            json_response(['success' => true, 'message' => 'Post created', 'post_id' => $newId]);
        }
        break;

    case 'delete_blog_post':
        require_auth_api();
        if ($method !== 'POST') json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        $user = get_logged_in_user();
        $id = intval($_POST['post_id'] ?? 0);
        if (!$id) json_response(['success' => false, 'message' => 'Post ID required'], 400);

        $connection = get_db_connection();
        $stmt = $connection->prepare("UPDATE blog_posts SET status = 'archived' WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $id, $user['id']);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        close_db_connection($connection);
        json_response($affected ? ['success' => true, 'message' => 'Post deleted'] : ['success' => false, 'message' => 'Post not found']);
        break;

    // ============================================
    // BLOG: CATEGORIES
    // ============================================

    case 'get_blog_categories':
        require_auth_api();
        $user = get_logged_in_user();
        $connection = get_db_connection();
        $stmt = $connection->prepare("
            SELECT bc.*, (SELECT COUNT(*) FROM blog_posts WHERE category_id = bc.id AND status = 'published') as post_count 
            FROM blog_categories bc 
            WHERE bc.user_id = ? 
            ORDER BY bc.name
        ");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $categories = stmt_fetch_all($stmt);
        $stmt->close();
        close_db_connection($connection);
        json_response(['success' => true, 'categories' => $categories]);
        break;

    case 'save_blog_category':
        require_auth_api();
        if ($method !== 'POST') json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        $user = get_logged_in_user();

        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');

        if (empty($name)) json_response(['success' => false, 'message' => 'Category name is required'], 400);

        // Auto-generate slug if empty
        if (empty($slug)) {
            $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $name));
            $slug = trim($slug, '-');
        }

        $connection = get_db_connection();

        if ($id > 0) {
            // Verify ownership
            $chk = $connection->prepare("SELECT id FROM blog_categories WHERE id = ? AND user_id = ?");
            $chk->bind_param('ii', $id, $user['id']);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows === 0) { $chk->close(); close_db_connection($connection); json_response(['success' => false, 'message' => 'Category not found'], 404); }
            $chk->close();

            $stmt = $connection->prepare("UPDATE blog_categories SET name=?, slug=? WHERE id=? AND user_id=?");
            $stmt->bind_param('ssii', $name, $slug, $id, $user['id']);
            $stmt->execute();
            $stmt->close();
            close_db_connection($connection);
            json_response(['success' => true, 'message' => 'Category updated', 'category_id' => $id]);
        } else {
            $stmt = $connection->prepare("INSERT INTO blog_categories (user_id, name, slug) VALUES (?, ?, ?)");
            $stmt->bind_param('iss', $user['id'], $name, $slug);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            close_db_connection($connection);
            json_response(['success' => true, 'message' => 'Category created', 'category_id' => $newId]);
        }
        break;

    case 'delete_blog_category':
        require_auth_api();
        if ($method !== 'POST') json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        $user = get_logged_in_user();
        $id = intval($_POST['category_id'] ?? 0);
        if (!$id) json_response(['success' => false, 'message' => 'Category ID required'], 400);

        $connection = get_db_connection();
        $stmt = $connection->prepare("DELETE FROM blog_categories WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $id, $user['id']);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        close_db_connection($connection);
        json_response($affected ? ['success' => true, 'message' => 'Category deleted'] : ['success' => false, 'message' => 'Category not found']);
        break;

    // ============================================
    // BLOG: SETTINGS
    // ============================================

    case 'get_blog_settings':
        require_auth_api();
        $user = get_logged_in_user();
        $connection = get_db_connection();
        $stmt = $connection->prepare("SELECT * FROM blog_settings WHERE user_id = ? LIMIT 1");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $settings = stmt_fetch_assoc($stmt);
        $stmt->close();
        close_db_connection($connection);
        // Ensure blog_enabled is always present (default ON if no row yet)
        if ($settings === null) $settings = [];
        if (!isset($settings['blog_enabled'])) $settings['blog_enabled'] = 1;
        json_response(['success' => true, 'settings' => $settings]);
        break;

    case 'save_blog_settings':
        require_auth_api();
        if ($method !== 'POST') json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        $user = get_logged_in_user();

        $blogName = trim($_POST['blog_name'] ?? '');
        $blogDesc = trim($_POST['blog_description'] ?? '');
        $postsPerPage = intval($_POST['posts_per_page'] ?? 10);
        $blogEnabled = isset($_POST['blog_enabled']) ? (intval($_POST['blog_enabled']) ? 1 : 0) : null;

        $connection = get_db_connection();
        
        // Upsert
        $chk = $connection->prepare("SELECT id, blog_enabled FROM blog_settings WHERE user_id = ?");
        $chk->bind_param('i', $user['id']);
        $chk->execute();
        $existing = stmt_fetch_assoc($chk);
        $chk->close();
        $exists = $existing !== null;

        // If only toggling blog_enabled, preserve existing name/description/posts_per_page
        if ($blogEnabled !== null && empty($blogName) && $exists) {
            $stmt = $connection->prepare("UPDATE blog_settings SET blog_enabled=? WHERE user_id=?");
            $stmt->bind_param('ii', $blogEnabled, $user['id']);
        } elseif ($exists) {
            $finalEnabled = $blogEnabled !== null ? $blogEnabled : intval($existing['blog_enabled'] ?? 1);
            $stmt = $connection->prepare("UPDATE blog_settings SET blog_name=?, blog_description=?, posts_per_page=?, blog_enabled=? WHERE user_id=?");
            $stmt->bind_param('ssiis', $blogName, $blogDesc, $postsPerPage, $finalEnabled, $user['id']);
        } else {
            $finalEnabled = $blogEnabled !== null ? $blogEnabled : 1;
            $stmt = $connection->prepare("INSERT INTO blog_settings (user_id, blog_name, blog_description, posts_per_page, blog_enabled) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('issii', $user['id'], $blogName, $blogDesc, $postsPerPage, $finalEnabled);
        }
        $stmt->execute();
        $stmt->close();
        close_db_connection($connection);
        json_response(['success' => true, 'message' => 'Blog settings saved']);
        break;

    // ============================================
    // BLOG: STATS
    // ============================================

    case 'get_blog_stats':
        require_auth_api();
        $user = get_logged_in_user();
        $connection = get_db_connection();

        // Total posts
        $stmt = $connection->prepare("SELECT COUNT(*) as total FROM blog_posts WHERE user_id = ?");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $row = stmt_fetch_assoc($stmt);
        $total = $row['total'];
        $stmt->close();

        // Published posts
        $stmt2 = $connection->prepare("SELECT COUNT(*) as published FROM blog_posts WHERE user_id = ? AND status = 'published'");
        $stmt2->bind_param('i', $user['id']);
        $stmt2->execute();
        $row2 = stmt_fetch_assoc($stmt2);
        $published = $row2['published'];
        $stmt2->close();

        // Draft posts
        $stmt3 = $connection->prepare("SELECT COUNT(*) as drafts FROM blog_posts WHERE user_id = ? AND status = 'draft'");
        $stmt3->bind_param('i', $user['id']);
        $stmt3->execute();
        $row3 = stmt_fetch_assoc($stmt3);
        $drafts = $row3['drafts'];
        $stmt3->close();

        // Categories
        $stmt4 = $connection->prepare("SELECT COUNT(*) as categories FROM blog_categories WHERE user_id = ?");
        $stmt4->bind_param('i', $user['id']);
        $stmt4->execute();
        $row4 = stmt_fetch_assoc($stmt4);
        $categories = $row4['categories'];
        $stmt4->close();

        close_db_connection($connection);
        json_response([
            'success' => true,
            'stats' => [
                'total_posts' => intval($total),
                'published_posts' => intval($published),
                'draft_posts' => intval($drafts),
                'total_categories' => intval($categories)
            ]
        ]);
        break;

    // ============================================
    // E-COMMERCE: STATS
    // ============================================

    case 'get_ecommerce_stats':
        require_auth_api();
        $user = get_logged_in_user();
        $connection = get_db_connection();

        // Total revenue (delivered orders)
        $stmt = $connection->prepare("SELECT COALESCE(SUM(total),0) as revenue, COUNT(*) as order_count FROM store_orders WHERE user_id = ? AND status NOT IN ('cancelled','refunded')");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $row = stmt_fetch_assoc($stmt);
        $stmt->close();

        // Product count
        $stmt2 = $connection->prepare("SELECT COUNT(*) as cnt FROM store_products WHERE user_id = ? AND is_active = 1");
        $stmt2->bind_param('i', $user['id']);
        $stmt2->execute();
        $pRow = stmt_fetch_assoc($stmt2);
        $stmt2->close();

        // Pending orders
        $stmt3 = $connection->prepare("SELECT COUNT(*) as cnt FROM store_orders WHERE user_id = ? AND status IN ('pending','processing')");
        $stmt3->bind_param('i', $user['id']);
        $stmt3->execute();
        $pendRow = stmt_fetch_assoc($stmt3);
        $stmt3->close();

        close_db_connection($connection);
        json_response([
            'success' => true,
            'stats' => [
                'revenue'        => floatval($row['revenue'] ?? 0),
                'order_count'    => intval($row['order_count'] ?? 0),
                'product_count'  => intval($pRow['cnt'] ?? 0),
                'pending_orders' => intval($pendRow['cnt'] ?? 0),
            ]
        ]);
        break;

    // ============================================
    // ANALYTICS
    // ============================================

    case 'get_analytics':
        require_auth_api();
        $user = get_logged_in_user();
        $connection = get_db_connection();

        // Plan gate: only Growth and Pro-Care subscribers
        $anStmt = $connection->prepare("SELECT pp.slug FROM user_subscriptions us JOIN pricing_plans pp ON us.plan_id = pp.id WHERE us.user_id = ? AND us.status = 'active' LIMIT 1");
        $anStmt->bind_param('i', $user['id']);
        $anStmt->execute();
        $anStmt->bind_result($anPlanSlug);
        $anStmt->fetch();
        $anStmt->close();
        if (!in_array($anPlanSlug ?? '', ['growth', 'pro-care', 'pro'])) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Analytics requires a Growth or Pro plan'], 403);
        }

        // Period parameter
        $period = $_GET['period'] ?? '30d';
        $days = 30;
        if ($period === '7d') $days = 7;
        elseif ($period === '90d') $days = 90;
        $dateBoundary = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        // Get user's template IDs
        $tplStmt = $connection->prepare("SELECT id FROM user_templates WHERE user_id = ?");
        $tplStmt->bind_param('i', $user['id']);
        $tplStmt->execute();
        $tplStmt->bind_result($tplId);
        $templateIds = [];
        while ($tplStmt->fetch()) {
            $templateIds[] = (int)$tplId;
        }
        $tplStmt->close();

        if (empty($templateIds)) {
            close_db_connection($connection);
            json_response([
                'success' => true,
                'analytics' => [
                    'total_views' => 0, 'unique_visitors' => 0,
                    'daily_views' => [], 'hourly_distribution' => array_fill(0, 24, 0),
                    'devices' => ['desktop' => 0, 'mobile' => 0, 'tablet' => 0],
                    'top_referrers' => [],
                    'chatbot' => ['total_messages' => 0, 'unique_sessions' => 0, 'top_intents' => []]
                ]
            ]);
        }

        // Build safe IN clause
        $idPlaceholders = implode(',', array_fill(0, count($templateIds), '?'));
        $idTypes = str_repeat('i', count($templateIds));

        // --- Total views ---
        $sql = "SELECT COUNT(*) FROM activity_log WHERE action='preview_view' AND entity_type='user_template' AND entity_id IN ($idPlaceholders) AND created_at >= ?";
        $stmt = $connection->prepare($sql);
        $paramTypes = $idTypes . 's';
        $params = array_merge($templateIds, [$dateBoundary]);
        $stmt->bind_param($paramTypes, ...$params);
        $stmt->execute();
        $stmt->bind_result($totalViews);
        $stmt->fetch();
        $stmt->close();

        // --- Unique visitors ---
        $sql = "SELECT COUNT(DISTINCT ip_address) FROM activity_log WHERE action='preview_view' AND entity_type='user_template' AND entity_id IN ($idPlaceholders) AND created_at >= ?";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($paramTypes, ...$params);
        $stmt->execute();
        $stmt->bind_result($uniqueVisitors);
        $stmt->fetch();
        $stmt->close();

        // --- Daily views ---
        $sql = "SELECT DATE(created_at) as day, COUNT(*) as cnt FROM activity_log WHERE action='preview_view' AND entity_type='user_template' AND entity_id IN ($idPlaceholders) AND created_at >= ? GROUP BY DATE(created_at) ORDER BY day";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($paramTypes, ...$params);
        $stmt->execute();
        $stmt->bind_result($dayVal, $dayCount);
        $dailyViews = [];
        while ($stmt->fetch()) {
            $dailyViews[] = ['date' => $dayVal, 'views' => (int)$dayCount];
        }
        $stmt->close();

        // --- Hourly distribution ---
        $sql = "SELECT HOUR(created_at) as hr, COUNT(*) as cnt FROM activity_log WHERE action='preview_view' AND entity_type='user_template' AND entity_id IN ($idPlaceholders) AND created_at >= ? GROUP BY HOUR(created_at)";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($paramTypes, ...$params);
        $stmt->execute();
        $stmt->bind_result($hrVal, $hrCount);
        $hourly = array_fill(0, 24, 0);
        while ($stmt->fetch()) {
            $hourly[(int)$hrVal] = (int)$hrCount;
        }
        $stmt->close();

        // --- Device breakdown (parse user_agent) ---
        $sql = "SELECT user_agent FROM activity_log WHERE action='preview_view' AND entity_type='user_template' AND entity_id IN ($idPlaceholders) AND created_at >= ? AND user_agent IS NOT NULL";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($paramTypes, ...$params);
        $stmt->execute();
        $stmt->store_result();
        $stmt->bind_result($uaString);
        $devices = ['desktop' => 0, 'mobile' => 0, 'tablet' => 0];
        while ($stmt->fetch()) {
            $ua = strtolower($uaString ?? '');
            if (preg_match('/ipad|tablet|kindle|silk|playbook/i', $ua)) {
                $devices['tablet']++;
            } elseif (preg_match('/mobile|iphone|android.*mobile|windows phone|opera mini|opera mobi/i', $ua)) {
                $devices['mobile']++;
            } else {
                $devices['desktop']++;
            }
        }
        $stmt->close();

        // --- Top referrers ---
        $sql = "SELECT details FROM activity_log WHERE action='preview_view' AND entity_type='user_template' AND entity_id IN ($idPlaceholders) AND created_at >= ? AND details IS NOT NULL";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($paramTypes, ...$params);
        $stmt->execute();
        $stmt->store_result();
        $stmt->bind_result($detailsJson);
        $refCounts = [];
        while ($stmt->fetch()) {
            $d = json_decode($detailsJson, true);
            $ref = $d['referrer'] ?? null;
            if ($ref) {
                $host = parse_url($ref, PHP_URL_HOST) ?: $ref;
                // Skip own domains
                if (stripos($host, 'kfdigitals.com') !== false) continue;
                $refCounts[$host] = ($refCounts[$host] ?? 0) + 1;
            }
        }
        $stmt->close();
        arsort($refCounts);
        $topReferrers = [];
        $refIdx = 0;
        foreach ($refCounts as $host => $cnt) {
            if ($refIdx >= 5) break;
            $topReferrers[] = ['source' => $host, 'count' => $cnt];
            $refIdx++;
        }

        // --- Chatbot stats ---
        $sql = "SELECT COUNT(*) FROM chatbot_interactions WHERE user_template_id IN ($idPlaceholders) AND created_at >= ?";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($paramTypes, ...$params);
        $stmt->execute();
        $stmt->bind_result($chatTotal);
        $stmt->fetch();
        $stmt->close();

        $sql = "SELECT COUNT(DISTINCT session_id) FROM chatbot_interactions WHERE user_template_id IN ($idPlaceholders) AND created_at >= ?";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($paramTypes, ...$params);
        $stmt->execute();
        $stmt->bind_result($chatSessions);
        $stmt->fetch();
        $stmt->close();

        $sql = "SELECT intent_matched, COUNT(*) as cnt FROM chatbot_interactions WHERE user_template_id IN ($idPlaceholders) AND created_at >= ? AND intent_matched IS NOT NULL GROUP BY intent_matched ORDER BY cnt DESC LIMIT 5";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param($paramTypes, ...$params);
        $stmt->execute();
        $stmt->bind_result($intentName, $intentCnt);
        $topIntents = [];
        while ($stmt->fetch()) {
            $topIntents[] = ['intent' => $intentName, 'count' => (int)$intentCnt];
        }
        $stmt->close();

        close_db_connection($connection);
        json_response([
            'success' => true,
            'analytics' => [
                'total_views' => (int)$totalViews,
                'unique_visitors' => (int)$uniqueVisitors,
                'daily_views' => $dailyViews,
                'hourly_distribution' => array_values($hourly),
                'devices' => $devices,
                'top_referrers' => $topReferrers,
                'chatbot' => [
                    'total_messages' => (int)$chatTotal,
                    'unique_sessions' => (int)$chatSessions,
                    'top_intents' => $topIntents
                ]
            ]
        ]);
        break;

    // ============================================
    // DEFAULT
    // ============================================
    // SALES FUNNEL
    // ============================================

    case 'start_sales_funnel':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $user = get_logged_in_user();
        $lead_id = (int)($_POST['lead_id'] ?? 0);
        if (!$lead_id) { json_response(['success' => false, 'message' => 'Lead ID required'], 400); }

        // Check if funnel already exists
        $check = $connection->prepare("SELECT id FROM sales_funnels WHERE lead_id = ?");
        $check->bind_param('i', $lead_id);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $check->close();
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Funnel already exists for this lead'], 400);
        }
        $check->close();

        // Create funnel
        $stmt = $connection->prepare("INSERT INTO sales_funnels (lead_id, started_by) VALUES (?, ?)");
        $stmt->bind_param('ii', $lead_id, $user['id']);
        $stmt->execute();
        $funnel_id = $stmt->insert_id;
        $stmt->close();

        // Pre-create all action rows for days 0-5
        $day_actions = [
            0 => ['sms', 'call', 'email'],
            1 => ['email', 'sms'],
            2 => ['call', 'sms'],
            3 => ['call', 'email'],
            4 => ['email']
        ];

        $stmt = $connection->prepare("INSERT INTO sales_funnel_actions (funnel_id, day, action_type) VALUES (?, ?, ?)");
        foreach ($day_actions as $day => $actions) {
            foreach ($actions as $action) {
                $stmt->bind_param('iis', $funnel_id, $day, $action);
                $stmt->execute();
            }
        }
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'funnel_id' => $funnel_id, 'message' => 'Sales funnel started']);
        break;

    case 'get_sales_funnel':
        require_auth_api();
        if ($method !== 'GET') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $lead_id = (int)($_GET['lead_id'] ?? 0);
        if (!$lead_id) { json_response(['success' => false, 'message' => 'Lead ID required'], 400); }

        // Get funnel info
        $stmt = $connection->prepare("SELECT sf.*, l.template_details, l.business_name FROM sales_funnels sf 
                                     LEFT JOIN leads l ON sf.lead_id = l.id 
                                     WHERE sf.lead_id = ?");
        $stmt->bind_param('i', $lead_id);
        $stmt->execute();
        $funnel = stmt_fetch_assoc($stmt);
        $stmt->close();

        if (!$funnel) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Funnel not found'], 404);
        }

        // Get all actions
        $stmt = $connection->prepare("SELECT sfa.*, u.username as completed_by_username 
                                     FROM sales_funnel_actions sfa 
                                     LEFT JOIN users u ON sfa.completed_by = u.id 
                                     WHERE sfa.funnel_id = ? 
                                     ORDER BY sfa.day, sfa.action_type");
        $stmt->bind_param('i', $funnel['id']);
        $stmt->execute();
        $actions = stmt_fetch_all($stmt);
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'funnel' => $funnel, 'actions' => $actions]);
        break;

    case 'complete_funnel_action':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $user = get_logged_in_user();
        $action_id = (int)($_POST['action_id'] ?? 0);
        $notes = $_POST['notes'] ?? '';
        $followup_date = trim($_POST['followup_date'] ?? '');
        $followup_time = trim($_POST['followup_time'] ?? '09:00');
        
        if (!$action_id) { json_response(['success' => false, 'message' => 'Action ID required'], 400); }

        // Get action and funnel info to check permissions
        $stmt = $connection->prepare("SELECT sfa.*, sf.current_day, sf.lead_id 
                                     FROM sales_funnel_actions sfa 
                                     JOIN sales_funnels sf ON sfa.funnel_id = sf.id 
                                     WHERE sfa.id = ?");
        $stmt->bind_param('i', $action_id);
        $stmt->execute();
        $action = stmt_fetch_assoc($stmt);
        $stmt->close();

        if (!$action) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Action not found'], 404);
        }

        // Permission check: VA can only complete VA days (0,2,4), admin can complete any
        $is_me_day = in_array($action['day'], [1, 3]);
        if ($user['role'] === 'va' && $is_me_day) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Access denied - this is an admin day'], 403);
        }

        // Update action
        $stmt = $connection->prepare("UPDATE sales_funnel_actions 
                                     SET completed_by = ?, completed_at = NOW(), notes = ? 
                                     WHERE id = ?");
        $stmt->bind_param('isi', $user['id'], $notes, $action_id);
        $stmt->execute();
        $stmt->close();

        // If follow-up date provided, schedule it and pause the funnel
        $paused = false;
        if (!empty($followup_date)) {
            $followup_datetime = $followup_date . ' ' . $followup_time . ':00';
            
            // Update lead's next_followup_date
            $stmt = $connection->prepare("UPDATE leads SET next_followup_date = ? WHERE id = ?");
            $stmt->bind_param('si', $followup_datetime, $action['lead_id']);
            $stmt->execute();
            $stmt->close();

            // Pause the funnel until follow-up date
            $stmt = $connection->prepare("UPDATE sales_funnels SET paused_until = ? WHERE id = ?");
            $stmt->bind_param('si', $followup_datetime, $action['funnel_id']);
            $stmt->execute();
            $stmt->close();
            $paused = true;

            // Create calendar event for the follow-up
            try {
                $stmt = $connection->prepare("INSERT INTO calendar_events (user_id, lead_id, title, event_type, start_datetime, end_datetime, color, description) 
                                             VALUES (?, ?, ?, 'follow_up', ?, DATE_ADD(?, INTERVAL 30 MINUTE), '#f59e0b', ?)");
                $title = 'Sales Funnel Follow-up';
                $desc = $notes ?: 'Scheduled follow-up from sales funnel Day ' . $action['day'];
                $stmt->bind_param('iissss', $user['id'], $action['lead_id'], $title, $followup_datetime, $followup_datetime, $desc);
                $stmt->execute();
                $stmt->close();
            } catch (\Throwable $e) {
                error_log('Calendar event creation failed: ' . $e->getMessage());
            }
        }

        // Check if all actions for current day are complete
        $stmt = $connection->prepare("SELECT COUNT(*) as total, COUNT(completed_at) as completed 
                                     FROM sales_funnel_actions 
                                     WHERE funnel_id = ? AND day = ?");
        $stmt->bind_param('ii', $action['funnel_id'], $action['day']);
        $stmt->execute();
        $day_check = stmt_fetch_assoc($stmt);
        $stmt->close();

        // Auto-advance to next day if all actions complete AND not paused
        if ($day_check['total'] == $day_check['completed'] && !$paused) {
            $new_day = $action['day'] + 1;
            if ($new_day <= 5) {
                $stmt = $connection->prepare("UPDATE sales_funnels SET current_day = ? WHERE id = ?");
                $stmt->bind_param('ii', $new_day, $action['funnel_id']);
                $stmt->execute();
                $stmt->close();
            } else {
                // Day 5 complete - move to nurture
                $stmt = $connection->prepare("UPDATE sales_funnels SET status = 'nurture', current_day = 6 WHERE id = ?");
                $stmt->bind_param('i', $action['funnel_id']);
                $stmt->execute();
                $stmt->close();
            }
        }

        close_db_connection($connection);
        json_response(['success' => true, 'message' => $paused ? 'Action completed - funnel paused until follow-up' : 'Action completed', 'paused' => $paused]);

    case 'end_sales_funnel':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $lead_id = (int)($_POST['lead_id'] ?? 0);
        if (!$lead_id) { json_response(['success' => false, 'message' => 'Lead ID required'], 400); }

        // Update funnel status
        $stmt = $connection->prepare("UPDATE sales_funnels SET status = 'ended', ended_at = NOW() WHERE lead_id = ?");
        $stmt->bind_param('i', $lead_id);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        // Update lead status to not_interested
        $stmt = $connection->prepare("UPDATE leads SET lead_status = 'not_interested' WHERE id = ?");
        $stmt->bind_param('i', $lead_id);
        $stmt->execute();
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'message' => 'Sales funnel ended']);

    case 'advance_funnel_nurture':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $funnel_id = (int)($_POST['funnel_id'] ?? 0);
        if (!$funnel_id) { json_response(['success' => false, 'message' => 'Funnel ID required'], 400); }

        $stmt = $connection->prepare("UPDATE sales_funnels SET status = 'nurture', current_day = 6 WHERE id = ?");
        $stmt->bind_param('i', $funnel_id);
        $stmt->execute();
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'message' => 'Moved to long-term nurture']);
        break;

    case 'restart_sales_funnel':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $user = get_logged_in_user();
        $lead_id = (int)($_POST['lead_id'] ?? 0);
        if (!$lead_id) { json_response(['success' => false, 'message' => 'Lead ID required'], 400); }

        // Delete existing funnel and actions
        $stmt = $connection->prepare("SELECT id FROM sales_funnels WHERE lead_id = ?");
        $stmt->bind_param('i', $lead_id);
        $stmt->execute();
        $old = stmt_fetch_assoc($stmt);
        $stmt->close();

        if ($old) {
            $stmt = $connection->prepare("DELETE FROM sales_funnel_actions WHERE funnel_id = ?");
            $stmt->bind_param('i', $old['id']);
            $stmt->execute();
            $stmt->close();

            $stmt = $connection->prepare("DELETE FROM sales_funnels WHERE id = ?");
            $stmt->bind_param('i', $old['id']);
            $stmt->execute();
            $stmt->close();
        }

        // Create new funnel
        $stmt = $connection->prepare("INSERT INTO sales_funnels (lead_id, started_by) VALUES (?, ?)");
        $stmt->bind_param('ii', $lead_id, $user['id']);
        $stmt->execute();
        $funnel_id = $stmt->insert_id;
        $stmt->close();

        // Pre-create all action rows for days 0-5
        $day_actions = [
            0 => ['sms', 'call', 'email'],
            1 => ['email', 'sms'],
            2 => ['call', 'sms'],
            3 => ['call', 'email'],
            4 => ['email']
        ];
        $stmt = $connection->prepare("INSERT INTO sales_funnel_actions (funnel_id, day, action_type) VALUES (?, ?, ?)");
        foreach ($day_actions as $day => $actions) {
            foreach ($actions as $action) {
                $stmt->bind_param('iis', $funnel_id, $day, $action);
                $stmt->execute();
            }
        }
        $stmt->close();

        // Reset lead status
        $stmt = $connection->prepare("UPDATE leads SET lead_status = 'needs_template', next_followup_date = NULL WHERE id = ?");
        $stmt->bind_param('i', $lead_id);
        $stmt->execute();
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'funnel_id' => $funnel_id, 'message' => 'Sales funnel restarted']);
        break;

    case 'resume_sales_funnel':
        require_auth_api();
        if ($method !== 'POST') { json_response(['success' => false, 'message' => 'Method not allowed'], 405); }

        $connection = get_db_connection();
        $lead_id = (int)($_POST['lead_id'] ?? 0);
        if (!$lead_id) { json_response(['success' => false, 'message' => 'Lead ID required'], 400); }

        // Clear the pause and check if day should advance
        $stmt = $connection->prepare("SELECT id, current_day FROM sales_funnels WHERE lead_id = ? AND status = 'active'");
        $stmt->bind_param('i', $lead_id);
        $stmt->execute();
        $funnel = stmt_fetch_assoc($stmt);
        $stmt->close();

        if (!$funnel) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Active funnel not found'], 404);
        }

        // Clear paused_until
        $stmt = $connection->prepare("UPDATE sales_funnels SET paused_until = NULL WHERE id = ?");
        $stmt->bind_param('i', $funnel['id']);
        $stmt->execute();
        $stmt->close();

        // Check if all actions for current day are done → advance
        $stmt = $connection->prepare("SELECT COUNT(*) as total, COUNT(completed_at) as completed 
                                     FROM sales_funnel_actions 
                                     WHERE funnel_id = ? AND day = ?");
        $stmt->bind_param('ii', $funnel['id'], $funnel['current_day']);
        $stmt->execute();
        $day_check = stmt_fetch_assoc($stmt);
        $stmt->close();

        if ($day_check['total'] == $day_check['completed'] && $day_check['total'] > 0) {
            $new_day = $funnel['current_day'] + 1;
            if ($new_day <= 5) {
                $stmt = $connection->prepare("UPDATE sales_funnels SET current_day = ? WHERE id = ?");
                $stmt->bind_param('ii', $new_day, $funnel['id']);
                $stmt->execute();
                $stmt->close();
            } else {
                $stmt = $connection->prepare("UPDATE sales_funnels SET status = 'nurture', current_day = 6 WHERE id = ?");
                $stmt->bind_param('i', $funnel['id']);
                $stmt->execute();
                $stmt->close();
            }
        }

        close_db_connection($connection);
        json_response(['success' => true, 'message' => 'Funnel resumed']);
        break;

    // ============================================
    // BOOKING PORTAL (Admin & Booking Portal Add-on)
    // ============================================

    case 'submit_booking':
        // Public endpoint - no auth required for visitors submitting booking requests
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }

        // Honeypot: real browsers leave this empty; bots fill it.
        // Respond success so bots don't retry differently, but store nothing.
        if (trim($_POST['kf_hp'] ?? '') !== '') {
            json_response(['success' => true, 'message' => 'Booking request received']);
        }

        $connection = get_db_connection();
        
        // Get user_id from the site this booking is for
        $username = trim($_POST['username'] ?? '');
        if (!$username) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Site username required'], 400);
        }

        // Find the user_id for this username
        $stmt = $connection->prepare("SELECT id FROM users WHERE username = ? AND is_active = 1 LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->bind_result($user_id);
        if (!$stmt->fetch()) {
            $stmt->close();
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Site not found'], 404);
        }
        $stmt->close();

        // Validate and sanitize input
        $visitor_name = trim($_POST['visitor_name'] ?? '');
        $visitor_email = trim($_POST['visitor_email'] ?? '');
        $visitor_phone = trim($_POST['visitor_phone'] ?? '');
        $service_type = trim($_POST['service_type'] ?? '');
        $preferred_date = trim($_POST['preferred_date'] ?? '');
        $preferred_time = trim($_POST['preferred_time'] ?? '');
        $consultation_type = trim($_POST['consultation_type'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        // Strict-mode MySQL rejects '' for DATE/ENUM columns — coerce to NULL.
        if ($preferred_date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $preferred_date)) {
            $preferred_date = null;
        }
        if (!in_array($consultation_type, ['in-person', 'video', 'phone'], true)) {
            $consultation_type = null;
        }

        // Basic validation
        if (empty($visitor_name) || empty($visitor_email)) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Name and email are required'], 400);
        }

        if (!filter_var($visitor_email, FILTER_VALIDATE_EMAIL)) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Invalid email address'], 400);
        }

        // Insert booking request
        $stmt = $connection->prepare("
            INSERT INTO booking_requests (
                user_id, visitor_name, visitor_email, visitor_phone, service_type,
                preferred_date, preferred_time, consultation_type, notes, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->bind_param('issssssss', 
            $user_id, $visitor_name, $visitor_email, $visitor_phone, $service_type,
            $preferred_date, $preferred_time, $consultation_type, $notes
        );
        
        if (!$stmt->execute()) {
            $stmt->close();
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Failed to save booking request'], 500);
        }

        $booking_id = $stmt->insert_id;
        $stmt->close();

        // Get user's notification email from booking settings
        $notify_email = null;
        $stmt = $connection->prepare("SELECT notify_email FROM booking_settings WHERE user_id = ? LIMIT 1");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $stmt->bind_result($notify_email);
        $stmt->fetch();
        $stmt->close();

        // TODO: Send email notification to business owner
        // This would use the existing SMTP configuration
        // For now, we'll just log that an email should be sent

        close_db_connection($connection);
        json_response(['success' => true, 'message' => 'Booking request submitted successfully', 'booking_id' => $booking_id]);
        break;

    case 'get_bookings':
        require_auth_api();
        $connection = get_db_connection();
        $user = get_logged_in_user();
        
        $status_filter = $_GET['status'] ?? 'all';
        $limit = intval($_GET['limit'] ?? 50);
        $offset = intval($_GET['offset'] ?? 0);

        $query = "SELECT * FROM booking_requests WHERE user_id = ?";
        $params = ['i', $user['id']];
        
        if ($status_filter !== 'all') {
            $query .= " AND status = ?";
            $params[0] .= 's';
            $params[] = $status_filter;
        }
        
        $query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[0] .= 'ii';
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $connection->prepare($query);
        $stmt->bind_param(...$params);
        $stmt->execute();
        $bookings = stmt_fetch_all($stmt);
        $stmt->close();

        // Get counts for stats
        $stmt = $connection->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status = 'rescheduled' THEN 1 ELSE 0 END) as rescheduled
            FROM booking_requests 
            WHERE user_id = ?
        ");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $stats = stmt_fetch_assoc($stmt);
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => true, 'bookings' => $bookings, 'stats' => $stats]);
        break;

    case 'update_booking':
        require_auth_api();
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }

        $connection = get_db_connection();
        $user = get_logged_in_user();
        
        $booking_id = intval($_POST['booking_id'] ?? 0);
        $action = trim($_POST['action'] ?? ''); // accept, cancel, reschedule
        $admin_notes = trim($_POST['admin_notes'] ?? '');
        $reschedule_date = trim($_POST['reschedule_date'] ?? '');
        $reschedule_time = trim($_POST['reschedule_time'] ?? '');

        if (!$booking_id || !in_array($action, ['accept', 'cancel', 'reschedule'])) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Invalid request'], 400);
        }

        // Verify this booking belongs to the user
        $stmt = $connection->prepare("SELECT id FROM booking_requests WHERE id = ? AND user_id = ? LIMIT 1");
        $stmt->bind_param('ii', $booking_id, $user['id']);
        $stmt->execute();
        $stmt->bind_result($check_id);
        if (!$stmt->fetch()) {
            $stmt->close();
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Booking not found'], 404);
        }
        $stmt->close();

        // Update based on action
        $new_status = $action === 'accept' ? 'confirmed' : ($action === 'cancel' ? 'cancelled' : 'rescheduled');
        
        $query = "UPDATE booking_requests SET status = ?, admin_notes = ?, updated_at = NOW()";
        $params = ['ssi', $new_status, $admin_notes, $booking_id];
        
        if ($action === 'reschedule' && $reschedule_date && $reschedule_time) {
            $query .= ", reschedule_date = ?, reschedule_time = ?";
            $params[0] = 'ssssi';
            array_splice($params, 2, 0, [$reschedule_date, $reschedule_time]);
        }

        $query .= " WHERE id = ?";
        
        $stmt = $connection->prepare($query);
        $stmt->bind_param(...$params);
        $success = $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        close_db_connection($connection);
        json_response(['success' => $success && $affected > 0, 'message' => $success ? 'Booking updated successfully' : 'Failed to update booking']);
        break;

    case 'get_booking_settings':
        require_auth_api();
        $connection = get_db_connection();
        $user = get_logged_in_user();

        $stmt = $connection->prepare("SELECT * FROM booking_settings WHERE user_id = ? LIMIT 1");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $settings = stmt_fetch_assoc($stmt);
        $stmt->close();

        // If no settings exist, return defaults
        if (!$settings) {
            $settings = [
                'form_title' => 'Schedule Your Consultation',
                'form_subtitle' => 'Get expert advice tailored to your needs',
                'services_json' => json_encode(['Consultation', 'Service Call', 'Estimate']),
                'available_days_json' => json_encode(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']),
                'available_hours_json' => json_encode(['9:00 AM', '10:00 AM', '11:00 AM', '12:00 PM', '1:00 PM', '2:00 PM', '3:00 PM', '4:00 PM', '5:00 PM']),
                'consultation_types_json' => json_encode([
                    ['value' => 'in-person', 'title' => 'In-Person Meeting', 'subtitle' => 'Meet at our office'],
                    ['value' => 'video', 'title' => 'Video Call', 'subtitle' => 'Zoom or similar platform'],
                    ['value' => 'phone', 'title' => 'Phone Call', 'subtitle' => 'Traditional call']
                ]),
                'notify_email' => $user['email'],
                'is_enabled' => 1
            ];
        } else {
            // Decode JSON fields
            $settings['services_json'] = json_decode($settings['services_json'] ?? '[]');
            $settings['available_days_json'] = json_decode($settings['available_days_json'] ?? '[]');
            $settings['available_hours_json'] = json_decode($settings['available_hours_json'] ?? '[]');
            $settings['consultation_types_json'] = json_decode($settings['consultation_types_json'] ?? '[]');
        }

        close_db_connection($connection);
        json_response(['success' => true, 'settings' => $settings]);
        break;

    case 'save_booking_settings':
        require_auth_api();
        if ($method !== 'POST') {
            json_response(['success' => false, 'message' => 'Method not allowed'], 405);
        }

        $connection = get_db_connection();
        $user = get_logged_in_user();

        $form_title = trim($_POST['form_title'] ?? 'Schedule Your Consultation');
        $form_subtitle = trim($_POST['form_subtitle'] ?? 'Get expert advice tailored to your needs');
        $services = json_decode($_POST['services_json'] ?? '[]') ?? [];
        $available_days = json_decode($_POST['available_days_json'] ?? '[]') ?? [];
        $available_hours = json_decode($_POST['available_hours_json'] ?? '[]') ?? [];
        $consultation_types = json_decode($_POST['consultation_types_json'] ?? '[]') ?? [];
        $notify_email = trim($_POST['notify_email'] ?? $user['email']);
        $is_enabled = intval($_POST['is_enabled'] ?? 1);

        // Validate email
        if (!filter_var($notify_email, FILTER_VALIDATE_EMAIL)) {
            close_db_connection($connection);
            json_response(['success' => false, 'message' => 'Invalid notification email'], 400);
        }

        // Use INSERT ... ON DUPLICATE KEY UPDATE for upsert
        $stmt = $connection->prepare("
            INSERT INTO booking_settings (
                user_id, form_title, form_subtitle, services_json, 
                available_days_json, available_hours_json, consultation_types_json, notify_email, is_enabled
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                form_title = VALUES(form_title),
                form_subtitle = VALUES(form_subtitle),
                services_json = VALUES(services_json),
                available_days_json = VALUES(available_days_json),
                available_hours_json = VALUES(available_hours_json),
                consultation_types_json = VALUES(consultation_types_json),
                notify_email = VALUES(notify_email),
                is_enabled = VALUES(is_enabled),
                updated_at = NOW()
        ");
        $services_json = json_encode($services);
        $days_json = json_encode($available_days);
        $hours_json = json_encode($available_hours);
        $consultation_types_json = json_encode($consultation_types);
        $stmt->bind_param('isssssssi', 
            $user['id'], $form_title, $form_subtitle, 
            $services_json, $days_json,
            $hours_json, $consultation_types_json, $notify_email, $is_enabled
        );

        $success = $stmt->execute();
        $stmt->close();
        close_db_connection($connection);
        
        json_response(['success' => $success, 'message' => $success ? 'Settings saved successfully' : 'Failed to save settings']);
        break;

    // ============================================
    
    default:
        json_response(['success' => false, 'message' => 'Unknown action'], 400);
}