<?php
/**
 * Contact Submission Handler
 * Receives form submissions from Help Center (sales form + chat agent)
 * Stores in contact_submissions table with spam/duplicate throttling
 */

header('Content-Type: application/json');
$__o = $_SERVER['HTTP_ORIGIN'] ?? '';
$__origin_ok = (bool) preg_match('#^https://(?:[a-z0-9-]+\.)*kfdigitals\.com$#i', $__o);
header('Access-Control-Allow-Origin: ' . ($__origin_ok ? $__o : 'https://kfdigitals.com'));
header('Access-Control-Allow-Methods: POST');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

require_once __DIR__ . '/config.php';

// Collect and sanitize input
$name    = trim($_POST['name'] ?? '');
$company = trim($_POST['company'] ?? '');
$email   = trim($_POST['email'] ?? '');
$phone   = trim($_POST['phone'] ?? '');
$message = trim($_POST['message'] ?? '');
$source  = trim($_POST['source'] ?? 'help_sales');

// Validate required fields (chat submissions may not have email)
if (empty($name) && empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Please provide your name and message.']);
    exit;
}

// Basic spam checks
if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please provide a valid email address.']);
    exit;
}

// Honeypot: reject if hidden field is filled (add hidden input named 'website' to form for extra protection)
if (!empty($_POST['website_hp'])) {
    echo json_encode(['success' => true, 'message' => 'Message sent!']);
    exit;
}

// Sanitize
$name    = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$company = htmlspecialchars($company, ENT_QUOTES, 'UTF-8');
$message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
$source  = htmlspecialchars($source, ENT_QUOTES, 'UTF-8');

// Truncate to reasonable lengths
if (strlen($name) > 255)    $name    = substr($name, 0, 255);
if (strlen($company) > 255) $company = substr($company, 0, 255);
if (strlen($email) > 255)   $email   = substr($email, 0, 255);
if (strlen($phone) > 20)    $phone   = substr($phone, 0, 20);
if (strlen($message) > 5000) $message = substr($message, 0, 5000);

$connection = get_db_connection();
if (!$connection) {
    echo json_encode(['success' => false, 'message' => 'Service temporarily unavailable.']);
    exit;
}

// Duplicate throttle: same email + source within 5 minutes
if (!empty($email)) {
    $throttleStmt = $connection->prepare("
        SELECT COUNT(*) FROM contact_submissions 
        WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
    ");
    if ($throttleStmt) {
        $throttleStmt->bind_param("s", $email);
        $throttleStmt->execute();
        $throttleStmt->store_result();
        $throttleStmt->bind_result($recentCount);
        $throttleStmt->fetch();
        $throttleStmt->close();
        if ($recentCount >= 3) {
            echo json_encode(['success' => false, 'message' => 'Too many submissions. Please wait a few minutes.']);
            exit;
        }
    }
}

// IP-based throttle: max 10 submissions per hour
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$ipStmt = $connection->prepare("
    SELECT COUNT(*) FROM contact_submissions 
    WHERE ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
");
if ($ipStmt) {
    $ipStmt->bind_param("s", $ip);
    $ipStmt->execute();
    $ipStmt->store_result();
    $ipStmt->bind_result($ipCount);
    $ipStmt->fetch();
    $ipStmt->close();
    if ($ipCount >= 10) {
        echo json_encode(['success' => false, 'message' => 'Too many submissions from your network. Please try again later.']);
        exit;
    }
}

// Insert submission
$stmt = $connection->prepare("
    INSERT INTO contact_submissions (name, company, email, phone, message, source, ip_address, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
");

if (!$stmt) {
    error_log('contact_submit prepare error: ' . $connection->error);
    echo json_encode(['success' => false, 'message' => 'Service error. Please try again.']);
    exit;
}

$stmt->bind_param("sssssss", $name, $company, $email, $phone, $message, $source, $ip);

if ($stmt->execute()) {
    $stmt->close();
    echo json_encode(['success' => true, 'message' => 'Message sent! We\'ll get back to you within 24 hours.']);
} else {
    error_log('contact_submit execute error: ' . $stmt->error);
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'Failed to submit. Please try again.']);
}
