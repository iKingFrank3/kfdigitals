<?php
/**
 * KF Digitals 2.0 - Authentication System
 * Handles login, logout, password management, and session handling
 */

require_once __DIR__ . '/config.php';

/**
 * Rate-limit login attempts — 5 per minute per client IP via the CI4
 * Throttler (cache-backed). Fails OPEN if the cache layer is
 * unavailable so a cache outage can't lock out every user.
 *
 * @return bool true while the caller still has attempts left
 */
function login_attempt_allowed() {
    try {
        $ip  = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = 'login-' . trim(explode(',', (string) $ip)[0]);
        return \Config\Services::throttler()->check($key, 5, 60);
    } catch (\Throwable $e) {
        error_log('login throttle unavailable: ' . $e->getMessage());
        return true;
    }
}

/**
 * Attempt to log in a user
 * @param string $email
 * @param string $password
 * @param bool $remember
 * @return array ['success' => bool, 'message' => string, 'user' => array|null]
 */
function login($email, $password, $remember = false) {
    $connection = get_db_connection();
    if (!$connection) {
        return ['success' => false, 'message' => 'Database connection failed', 'user' => null];
    }
    
    $email = sanitize($email);
    
    $stmt = $connection->prepare("
        SELECT id, username, email, password_hash, role, first_name, last_name, is_active
        FROM users 
        WHERE email = ? 
        LIMIT 1
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($id, $username, $db_email, $password_hash, $role, $first_name, $last_name, $is_active);
    $stmt->fetch();
    $stmt->close();
    
    $user = $id ? [
        'id' => $id,
        'username' => $username,
        'email' => $db_email,
        'password_hash' => $password_hash,
        'role' => $role,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'is_active' => $is_active
    ] : null;
    
    if (!$user) {
        log_activity('login_failed', 'user', null, ['email' => $email, 'reason' => 'user_not_found']);
        return ['success' => false, 'message' => 'Invalid email or password', 'user' => null];
    }
    
    if (!$user['is_active']) {
        log_activity('login_failed', 'user', $user['id'], ['reason' => 'account_inactive']);
        return ['success' => false, 'message' => 'Your account has been deactivated', 'user' => null];
    }
    
    if (!password_verify($password, $user['password_hash'])) {
        log_activity('login_failed', 'user', $user['id'], ['reason' => 'invalid_password']);
        return ['success' => false, 'message' => 'Invalid email or password', 'user' => null];
    }
    
    // Remove sensitive data
    unset($user['password_hash']);
    
    // Initialize session
    init_session();
    regenerate_session();
    
    // Store user in session
    $_SESSION['user'] = $user;
    $_SESSION['login_time'] = time();
    
    // Update last login
    $stmt = $connection->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    $stmt->close();
    
    // Store session in database
    store_session($user['id']);
    
    log_activity('login_success', 'user', $user['id']);
    
    return ['success' => true, 'message' => 'Login successful', 'user' => $user];
}

/**
 * Log out the current user
 */
function logout() {
    $user = get_logged_in_user();
    
    if ($user) {
        // Remove session from database
        remove_session();
        log_activity('logout', 'user', $user['id']);
    }
    
    destroy_session();
}

/**
 * Store session in database
 * @param int $user_id
 */
function store_session($user_id) {
    $connection = get_db_connection();
    if (!$connection) return;
    
    $session_id = session_id();
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    
    if ($user_agent && strlen($user_agent) > 500) {
        $user_agent = substr($user_agent, 0, 500);
    }
    
    $last_activity = time();
    
    // Delete existing session for this ID
    $stmt = $connection->prepare("DELETE FROM sessions WHERE id = ?");
    $stmt->bind_param("s", $session_id);
    $stmt->execute();
    $stmt->close();
    
    // Insert new session
    $stmt = $connection->prepare("
        INSERT INTO sessions (id, user_id, ip_address, user_agent, last_activity)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("sissi", $session_id, $user_id, $ip_address, $user_agent, $last_activity);
    $stmt->execute();
    $stmt->close();
}

/**
 * Remove current session from database
 */
function remove_session() {
    $connection = get_db_connection();
    if (!$connection) return;
    
    $session_id = session_id();
    
    $stmt = $connection->prepare("DELETE FROM sessions WHERE id = ?");
    $stmt->bind_param("s", $session_id);
    $stmt->execute();
    $stmt->close();
}

/**
 * Update session activity timestamp
 */
function update_session_activity() {
    $connection = get_db_connection();
    if (!$connection) return;
    
    $session_id = session_id();
    $last_activity = time();
    
    $stmt = $connection->prepare("UPDATE sessions SET last_activity = ? WHERE id = ?");
    $stmt->bind_param("is", $last_activity, $session_id);
    $stmt->execute();
    $stmt->close();
}

/**
 * Register a new user
 * @param array $data
 * @return array ['success' => bool, 'message' => string, 'user_id' => int|null]
 */
function register_user($data) {
    $connection = get_db_connection();
    if (!$connection) {
        return ['success' => false, 'message' => 'Database connection failed', 'user_id' => null];
    }
    
    // Validate required fields
    $required = ['username', 'email', 'password'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            return ['success' => false, 'message' => ucfirst($field) . ' is required', 'user_id' => null];
        }
    }
    
    $username = sanitize($data['username']);
    $email = sanitize($data['email']);
    $password = $data['password'];
    $role = $data['role'] ?? 'user';
    $first_name = sanitize($data['first_name'] ?? '');
    $last_name = sanitize($data['last_name'] ?? '');
    $phone = sanitize($data['phone'] ?? '');
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Invalid email format', 'user_id' => null];
    }
    
    // Validate username (alphanumeric, underscores, 3-50 chars)
    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        return ['success' => false, 'message' => 'Username must be 3-50 characters (letters, numbers, underscores only)', 'user_id' => null];
    }
    
    // Validate password strength
    if (strlen($password) < 8) {
        return ['success' => false, 'message' => 'Password must be at least 8 characters', 'user_id' => null];
    }
    
    // Check if username exists
    $stmt = $connection->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($existing_id);
    $stmt->fetch();
    $stmt->close();
    if ($existing_id) {
        return ['success' => false, 'message' => 'Username already taken', 'user_id' => null];
    }
    
    // Check if email exists
    $stmt = $connection->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($email_id);
    $stmt->fetch();
    $stmt->close();
    if ($email_id) {
        return ['success' => false, 'message' => 'Email already registered', 'user_id' => null];
    }
    
    // Hash password
    $password_hash = password_hash($password, HASH_ALGO, ['cost' => HASH_COST]);
    
    // Insert user
    $stmt = $connection->prepare("
        INSERT INTO users (username, email, password_hash, role, first_name, last_name, phone)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("sssssss", $username, $email, $password_hash, $role, $first_name, $last_name, $phone);
    
    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;
        $stmt->close();
        
        log_activity('user_registered', 'user', $user_id, ['role' => $role]);
        
        return ['success' => true, 'message' => 'User registered successfully', 'user_id' => $user_id];
    } else {
        $error = $stmt->error;
        $stmt->close();
        return ['success' => false, 'message' => 'Registration failed: ' . $error, 'user_id' => null];
    }
}

/**
 * Update user password
 * @param int $user_id
 * @param string $current_password
 * @param string $new_password
 * @return array ['success' => bool, 'message' => string]
 */
function update_password($user_id, $current_password, $new_password) {
    $connection = get_db_connection();
    if (!$connection) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Get current password hash
    $stmt = $connection->prepare("SELECT password_hash FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($password_hash);
    $stmt->fetch();
    $stmt->close();
    
    if (!$password_hash) {
        return ['success' => false, 'message' => 'User not found'];
    }
    
    // Verify current password
    if (!password_verify($current_password, $password_hash)) {
        return ['success' => false, 'message' => 'Current password is incorrect'];
    }
    
    // Validate new password
    if (strlen($new_password) < 8) {
        return ['success' => false, 'message' => 'New password must be at least 8 characters'];
    }
    
    // Hash and update
    $new_hash = password_hash($new_password, HASH_ALGO, ['cost' => HASH_COST]);
    
    $stmt = $connection->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $stmt->bind_param("si", $new_hash, $user_id);
    
    if ($stmt->execute()) {
        $stmt->close();
        log_activity('password_changed', 'user', $user_id);
        return ['success' => true, 'message' => 'Password updated successfully'];
    } else {
        $stmt->close();
        return ['success' => false, 'message' => 'Failed to update password'];
    }
}

/**
 * Get user by ID
 * @param int $user_id
 * @return array|null
 */
function get_user_by_id($user_id) {
    $connection = get_db_connection();
    if (!$connection) return null;
    
    $stmt = $connection->prepare("
        SELECT id, username, email, role, first_name, last_name, phone, avatar_url, is_active, last_login, created_at
        FROM users 
        WHERE id = ? 
        LIMIT 1
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($id, $username, $email, $role, $first_name, $last_name, $phone, $avatar_url, $is_active, $last_login, $created_at);
    $stmt->fetch();
    $stmt->close();
    
    return $id ? [
        'id' => $id,
        'username' => $username,
        'email' => $email,
        'role' => $role,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'phone' => $phone,
        'avatar_url' => $avatar_url,
        'is_active' => $is_active,
        'last_login' => $last_login,
        'created_at' => $created_at
    ] : null;
}

/**
 * Get user by username
 * @param string $username
 * @return array|null
 */
function get_user_by_username($username) {
    $connection = get_db_connection();
    if (!$connection) return null;
    
    $stmt = $connection->prepare("
        SELECT id, username, email, role, first_name, last_name, phone, avatar_url, is_active, last_login, created_at
        FROM users 
        WHERE username = ? 
        LIMIT 1
    ");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($id, $username, $email, $role, $first_name, $last_name, $phone, $avatar_url, $is_active, $last_login, $created_at);
    $stmt->fetch();
    $stmt->close();
    
    return $id ? [
        'id' => $id,
        'username' => $username,
        'email' => $email,
        'role' => $role,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'phone' => $phone,
        'avatar_url' => $avatar_url,
        'is_active' => $is_active,
        'last_login' => $last_login,
        'created_at' => $created_at
    ] : null;
}

/**
 * Check if user has permission
 * @param int $user_id
 * @param string $permission_key
 * @return bool
 */
function has_permission($user_id, $permission_key) {
    $connection = get_db_connection();
    if (!$connection) return false;
    
    // Admins have all permissions
    $user = get_user_by_id($user_id);
    if ($user && $user['role'] === 'admin') {
        return true;
    }
    
    $stmt = $connection->prepare("
        SELECT is_granted 
        FROM user_permissions 
        WHERE user_id = ? AND permission_key = ? 
        LIMIT 1
    ");
    $stmt->bind_param("is", $user_id, $permission_key);
    $stmt->execute();
    $stmt->bind_result($is_granted);
    $stmt->fetch();
    $stmt->close();
    
    return $is_granted;
}

/**
 * Grant permission to user
 * @param int $user_id
 * @param string $permission_key
 * @param int|null $granted_by
 * @return bool
 */
function grant_permission($user_id, $permission_key, $granted_by = null) {
    $connection = get_db_connection();
    if (!$connection) return false;
    
    $stmt = $connection->prepare("
        INSERT INTO user_permissions (user_id, permission_key, is_granted, granted_by)
        VALUES (?, ?, 1, ?)
        ON DUPLICATE KEY UPDATE is_granted = 1, granted_by = ?, updated_at = NOW()
    ");
    $stmt->bind_param("isii", $user_id, $permission_key, $granted_by, $granted_by);
    $result = $stmt->execute();
    $stmt->close();
    
    if ($result) {
        log_activity('permission_granted', 'user', $user_id, ['permission' => $permission_key]);
    }
    
    return $result;
}

/**
 * Revoke permission from user
 * @param int $user_id
 * @param string $permission_key
 * @return bool
 */
function revoke_permission($user_id, $permission_key) {
    $connection = get_db_connection();
    if (!$connection) return false;
    
    $stmt = $connection->prepare("
        UPDATE user_permissions 
        SET is_granted = 0, updated_at = NOW() 
        WHERE user_id = ? AND permission_key = ?
    ");
    $stmt->bind_param("is", $user_id, $permission_key);
    $result = $stmt->execute();
    $stmt->close();
    
    if ($result) {
        log_activity('permission_revoked', 'user', $user_id, ['permission' => $permission_key]);
    }
    
    return $result;
}

/**
 * Assign VA to user
 * @param int $va_id
 * @param int $user_id
 * @param array $permissions
 * @param int|null $assigned_by
 * @return array ['success' => bool, 'message' => string]
 */
function assign_va_to_user($va_id, $user_id, $permissions = [], $assigned_by = null) {
    $connection = get_db_connection();
    if (!$connection) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    // Verify VA role
    $va = get_user_by_id($va_id);
    if (!$va || $va['role'] !== 'va') {
        return ['success' => false, 'message' => 'Invalid VA user'];
    }
    
    // Verify user role
    $user = get_user_by_id($user_id);
    if (!$user || $user['role'] !== 'user') {
        return ['success' => false, 'message' => 'Invalid user'];
    }
    
    $can_edit_templates = $permissions['can_edit_templates'] ?? 1;
    $can_view_analytics = $permissions['can_view_analytics'] ?? 0;
    $can_manage_subscription = $permissions['can_manage_subscription'] ?? 0;
    
    $stmt = $connection->prepare("
        INSERT INTO va_user_assignments (va_id, user_id, can_edit_templates, can_view_analytics, can_manage_subscription, assigned_by)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            can_edit_templates = ?, 
            can_view_analytics = ?, 
            can_manage_subscription = ?,
            updated_at = NOW()
    ");
    $stmt->bind_param("iiiiiiii", 
        $va_id, $user_id, $can_edit_templates, $can_view_analytics, $can_manage_subscription, $assigned_by,
        $can_edit_templates, $can_view_analytics, $can_manage_subscription
    );
    
    if ($stmt->execute()) {
        $stmt->close();
        log_activity('va_assigned', 'user', $user_id, ['va_id' => $va_id]);
        return ['success' => true, 'message' => 'VA assigned successfully'];
    } else {
        $stmt->close();
        return ['success' => false, 'message' => 'Failed to assign VA'];
    }
}

/**
 * Remove VA assignment from user
 * @param int $va_id
 * @param int $user_id
 * @return bool
 */
function remove_va_assignment($va_id, $user_id) {
    $connection = get_db_connection();
    if (!$connection) return false;
    
    $stmt = $connection->prepare("DELETE FROM va_user_assignments WHERE va_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $va_id, $user_id);
    $result = $stmt->execute();
    $stmt->close();
    
    if ($result) {
        log_activity('va_unassigned', 'user', $user_id, ['va_id' => $va_id]);
    }
    
    return $result;
}

/**
 * Get users assigned to a VA
 * @param int $va_id
 * @return array
 */
function get_va_assigned_users($va_id) {
    $connection = get_db_connection();
    if (!$connection) return [];
    
    $stmt = $connection->prepare("
        SELECT u.id, u.username, u.email, u.first_name, u.last_name, u.is_active,
               a.can_edit_templates, a.can_view_analytics, a.can_manage_subscription, a.created_at as assigned_at
        FROM va_user_assignments a
        JOIN users u ON a.user_id = u.id
        WHERE a.va_id = ?
        ORDER BY u.username ASC
    ");
    $stmt->bind_param("i", $va_id);
    $stmt->execute();
    
    $users = [];
    $stmt->bind_result($id, $username, $email, $first_name, $last_name, $is_active, 
                       $can_edit_templates, $can_view_analytics, $can_manage_subscription, $assigned_at);
    
    while ($stmt->fetch()) {
        $users[] = [
            'id' => $id,
            'username' => $username,
            'email' => $email,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'is_active' => $is_active,
            'can_edit_templates' => $can_edit_templates,
            'can_view_analytics' => $can_view_analytics,
            'can_manage_subscription' => $can_manage_subscription,
            'assigned_at' => $assigned_at
        ];
    }
    $stmt->close();
    
    return $users;
}

/**
 * Check if VA can access user
 * @param int $va_id
 * @param int $user_id
 * @return array|false Assignment details or false
 */
function can_va_access_user($va_id, $user_id) {
    $connection = get_db_connection();
    if (!$connection) return false;
    
    $stmt = $connection->prepare("
        SELECT can_edit_templates, can_view_analytics, can_manage_subscription
        FROM va_user_assignments
        WHERE va_id = ? AND user_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("ii", $va_id, $user_id);
    $stmt->execute();
    $stmt->bind_result($can_edit_templates, $can_view_analytics, $can_manage_subscription);
    $stmt->fetch();
    $stmt->close();
    
    if ($can_edit_templates !== null) {
        return [
            'can_edit_templates' => $can_edit_templates,
            'can_view_analytics' => $can_view_analytics,
            'can_manage_subscription' => $can_manage_subscription
        ];
    }
    
    return false;
}
