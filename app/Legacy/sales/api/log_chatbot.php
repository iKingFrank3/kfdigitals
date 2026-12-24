<?php
/**
 * Chatbot Interaction Logger
 * Receives chatbot messages from visitor-facing templates and stores them for analytics.
 * POST only, no auth (visitors aren't logged in).
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../assets/php/config.php';

// Rate limit: max 100 logs per IP per hour
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

$connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($connection->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
    exit;
}
$connection->set_charset('utf8mb4');

// Check rate limit
$safeIp = $connection->real_escape_string($ip);
$rlResult = $connection->query("SELECT COUNT(*) as cnt FROM chatbot_interactions WHERE visitor_ip = '{$safeIp}' AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)");
if ($rlResult) {
    $rlRow = $rlResult->fetch_assoc();
    if (($rlRow['cnt'] ?? 0) >= 100) {
        $connection->close();
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'Rate limit exceeded']);
        exit;
    }
}

// Parse input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    // Try form POST
    $input = $_POST;
}

$templateId = intval($input['user_template_id'] ?? 0);
$visitorMessage = trim($input['visitor_message'] ?? '');
$botResponse = trim($input['bot_response'] ?? '');
$intentMatched = trim($input['intent_matched'] ?? '');
$sessionId = trim($input['session_id'] ?? '');

if (!$templateId || !$visitorMessage) {
    $connection->close();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate template exists
$vtStmt = $connection->prepare("SELECT id FROM user_templates WHERE id = ? LIMIT 1");
$vtStmt->bind_param('i', $templateId);
$vtStmt->execute();
$vtStmt->bind_result($vtId);
$exists = $vtStmt->fetch();
$vtStmt->close();

if (!$exists) {
    $connection->close();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid template']);
    exit;
}

// Truncate fields for safety
$ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
if ($ua && strlen($ua) > 500) $ua = substr($ua, 0, 500);
if (strlen($visitorMessage) > 2000) $visitorMessage = substr($visitorMessage, 0, 2000);
if (strlen($botResponse) > 5000) $botResponse = substr($botResponse, 0, 5000);
if (strlen($intentMatched) > 100) $intentMatched = substr($intentMatched, 0, 100);
if (strlen($sessionId) > 64) $sessionId = substr($sessionId, 0, 64);

$intentOrNull = $intentMatched !== '' ? $intentMatched : null;

$stmt = $connection->prepare("INSERT INTO chatbot_interactions (user_template_id, visitor_ip, user_agent, visitor_message, bot_response, intent_matched, session_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param('issssss', $templateId, $ip, $ua, $visitorMessage, $botResponse, $intentOrNull, $sessionId);
$stmt->execute();
$stmt->close();
$connection->close();

echo json_encode(['success' => true]);
