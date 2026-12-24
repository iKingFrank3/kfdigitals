<?php
/**
 * Complete Signup API
 * POST: Creates user account from post-payment signup form.
 * - Validates username uniqueness
 * - Creates users row (role=user)
 * - Copies prospect_previews → user_templates
 * - Updates leads.lead_status to 'won'
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../assets/php/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$sessionId   = trim($_POST['session_id'] ?? '');
$purchaseId  = (int)($_POST['purchase_id'] ?? 0);
$username    = trim($_POST['username'] ?? '');
$email       = trim($_POST['email'] ?? '');
$password    = $_POST['password'] ?? '';

// Validation
if (!$sessionId || !$purchaseId) {
    echo json_encode(['success' => false, 'message' => 'Invalid session data']);
    exit;
}
if (!$username || !preg_match('/^[a-z0-9_]+$/', $username)) {
    echo json_encode(['success' => false, 'message' => 'Username must be lowercase letters, numbers, and underscores only']);
    exit;
}
if (strlen($username) < 3 || strlen($username) > 30) {
    echo json_encode(['success' => false, 'message' => 'Username must be 3-30 characters']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}
if (strlen($password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Service unavailable']);
    exit;
}
$conn->set_charset(DB_CHARSET);

// Verify purchase exists and matches session
// tp.prospect_id and pp.prospect_id both now reference prospects.id
$stmt = $conn->prepare("
    SELECT tp.id, tp.prospect_id, tp.template_id, tp.care_plan_type, tp.status,
           pp.preview_content, pp.template_id as preview_template_id
    FROM template_purchases tp
    LEFT JOIN prospect_previews pp ON tp.prospect_id = pp.prospect_id AND pp.is_active = 1
    WHERE tp.id = ? AND tp.stripe_session_id = ?
    LIMIT 1
");
$stmt->bind_param("is", $purchaseId, $sessionId);
$stmt->execute();
$stmt->store_result();
$stmt->bind_result($tp_id, $tp_prospect_id, $tp_template_id, $tp_care_plan, $tp_status, $pp_content, $pp_template_id);

if (!$stmt->fetch()) {
    $stmt->close();
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Purchase not found']);
    exit;
}
$stmt->close();

$prospectId = $tp_prospect_id;
$previewContent = $pp_content;
$previewTemplateId = $pp_template_id ?? $tp_template_id;

// Check username uniqueness
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    $stmt->close();
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Username already taken. Please choose another.']);
    exit;
}
$stmt->close();

// Check email uniqueness
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    $stmt->close();
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Email already registered. Please log in or use a different email.']);
    exit;
}
$stmt->close();

// Begin transaction
$conn->begin_transaction();

try {
    // 1. Create user
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("
        INSERT INTO users (username, email, password, role, is_active, created_at)
        VALUES (?, ?, ?, 'user', 1, NOW())
    ");
    $stmt->bind_param("sss", $username, $email, $hashedPassword);
    $stmt->execute();
    $newUserId = $conn->insert_id;
    $stmt->close();

    if (!$newUserId) {
        throw new Exception('Failed to create user account');
    }

    // 2. Copy prospect_previews → user_templates
    if ($previewContent && $previewTemplateId) {
        $utStatus = 'published';
        $stmt = $conn->prepare("
            INSERT INTO user_templates (user_id, template_id, content, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, NOW(), NOW())
        ");
        $stmt->bind_param("iiss", $newUserId, $previewTemplateId, $previewContent, $utStatus);
        $stmt->execute();
        $stmt->close();
    }

    // 3. Update lead status to 'won'
    if ($prospectId) {
        $stmt = $conn->prepare("UPDATE leads SET lead_status = 'won', updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $prospectId);
        $stmt->execute();
        $stmt->close();

        // Log activity
        $desc = "Prospect signed up as user @{$username} after purchasing template";
        $actType = 'status_change';
        $stmt = $conn->prepare("
            INSERT INTO lead_activity (lead_id, activity_type, description, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->bind_param("iss", $prospectId, $actType, $desc);
        $stmt->execute();
        $stmt->close();
    }

    // 4. Update purchase record with user_id
    $stmt = $conn->prepare("UPDATE template_purchases SET user_id = ? WHERE id = ?");
    $stmt->bind_param("ii", $newUserId, $purchaseId);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Account created successfully!',
        'redirect' => 'https://kfdigitals.com/login.php',
        'username' => $username
    ]);

} catch (Exception $e) {
    $conn->rollback();
    error_log('Signup error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to create account. Please try again or contact support.']);
}

$conn->close();
