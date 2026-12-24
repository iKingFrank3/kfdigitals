<?php
/**
 * Create Lead + Prospect and Stripe Checkout Session
 * Used by the template showcase checkout modal for anonymous visitors.
 * 1) Creates or finds a lead by email
 * 2) Creates a prospect record
 * 3) Creates a Stripe checkout session
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/stripe_config.php';
require_once __DIR__ . '/../assets/php/config.php';

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}

$name = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');
$phone = trim($input['phone'] ?? '');
$templateId = $input['template_id'] ?? null;
$carePlanId = $input['care_plan_id'] ?? null;
$industry = trim($input['industry'] ?? 'lawyers');

// Validate required fields
if (empty($name) || empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Name and email are required']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}
if (!$templateId || !$carePlanId) {
    echo json_encode(['success' => false, 'message' => 'Template and care plan are required']);
    exit;
}
if (!isValidTemplateId($templateId)) {
    echo json_encode(['success' => false, 'message' => 'Invalid template selected']);
    exit;
}
if (!isValidCarePlanId($carePlanId)) {
    echo json_encode(['success' => false, 'message' => 'Invalid care plan selected']);
    exit;
}

$templatePriceId = getTemplatePriceId($templateId);
$carePlanPriceId = getCarePlanPriceId($carePlanId);

if (!$templatePriceId || !$carePlanPriceId) {
    echo json_encode(['success' => false, 'message' => 'Price configuration error']);
    exit;
}

try {
    $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($connection->connect_error) {
        throw new Exception('Database connection failed');
    }
    $connection->set_charset(DB_CHARSET);

    // Step 1: Find or create lead by email
    $leadId = null;
    $stmt = $connection->prepare("SELECT id FROM leads WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($existingLeadId);

    if ($stmt->fetch()) {
        $leadId = $existingLeadId;
        $stmt->close();
        // Update existing lead with latest info
        $upd = $connection->prepare("UPDATE leads SET business_name = ?, phone = ? WHERE id = ?");
        $upd->bind_param("ssi", $name, $phone, $leadId);
        $upd->execute();
        $upd->close();
    } else {
        $stmt->close();
        // Create new lead
        $ins = $connection->prepare("INSERT INTO leads (business_name, email, phone, lead_status, created_at) VALUES (?, ?, ?, 'new', NOW())");
        $ins->bind_param("sss", $name, $email, $phone);
        $ins->execute();
        $leadId = $connection->insert_id;
        $ins->close();
    }

    // Step 2: Find or create prospect
    $prospectId = null;
    $username = strtolower(preg_replace('/[^a-z0-9]+/i', '', $name));
    $stmt2 = $connection->prepare("SELECT id FROM prospects WHERE leads_id = ? LIMIT 1");
    $stmt2->bind_param("i", $leadId);
    $stmt2->execute();
    $stmt2->store_result();
    $stmt2->bind_result($existingProspectId);

    if ($stmt2->fetch()) {
        $prospectId = $existingProspectId;
    } else {
        // Ensure unique username
        $baseUsername = $username;
        $counter = 1;
        $usernameExists = true;
        while ($usernameExists) {
            $chk = $connection->prepare("SELECT id FROM prospects WHERE username = ? LIMIT 1");
            $chk->bind_param("s", $username);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows === 0) {
                $usernameExists = false;
            } else {
                $username = $baseUsername . $counter;
                $counter++;
            }
            $chk->close();
        }

        $ins2 = $connection->prepare("INSERT INTO prospects (leads_id, username, created_at) VALUES (?, ?, NOW())");
        $ins2->bind_param("is", $leadId, $username);
        $ins2->execute();
        $prospectId = $connection->insert_id;
        $ins2->close();
    }
    $stmt2->close();

    $connection->close();

    // Step 3: Create Stripe checkout session
    \Stripe\Stripe::setApiKey(getStripeSecretKey());

    $subscriptionStartDate = getCarePlanStartDate();

    $sessionParams = [
        'mode' => 'payment',
        'customer_email' => $email,
        'line_items' => [
            [
                'price' => $templatePriceId,
                'quantity' => 1,
            ]
        ],
        'success_url' => CHECKOUT_SUCCESS_URL,
        'cancel_url' => CHECKOUT_CANCEL_URL,
        'metadata' => [
            'template_id' => $templateId,
            'care_plan_id' => $carePlanId,
            'care_plan_price_id' => $carePlanPriceId,
            'subscription_start_date' => $subscriptionStartDate,
            'prospect_id' => $prospectId,
            'lead_id' => $leadId,
            'industry' => $industry
        ],
        'payment_intent_data' => [
            'metadata' => [
                'template_id' => $templateId,
                'care_plan_id' => $carePlanId,
                'care_plan_price_id' => $carePlanPriceId,
                'subscription_start_date' => $subscriptionStartDate,
                'prospect_id' => $prospectId,
                'lead_id' => $leadId
            ]
        ]
    ];

    $session = \Stripe\Checkout\Session::create($sessionParams);

    // Log checkout attempt
    logCheckoutAttempt($templateId, $carePlanId, $prospectId, $session->id);

    echo json_encode([
        'success' => true,
        'session_id' => $session->id,
        'checkout_url' => $session->url,
        'prospect_id' => $prospectId,
        'lead_id' => $leadId
    ]);

} catch (\Stripe\Exception\ApiErrorException $e) {
    error_log('Stripe API Error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Payment processing error. Please try again.'
    ]);
} catch (Exception $e) {
    error_log('Checkout Error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again.'
    ]);
}

/**
 * Log checkout attempt to database
 */
function logCheckoutAttempt($templateId, $carePlanId, $prospectId, $sessionId) {
    try {
        $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($connection->connect_error) {
            return;
        }
        $connection->set_charset(DB_CHARSET);

        $stmt = $connection->prepare("
            INSERT INTO checkout_logs (template_id, care_plan_id, prospect_id, stripe_session_id, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");

        if ($stmt) {
            $stmt->bind_param("ssis", $templateId, $carePlanId, $prospectId, $sessionId);
            $stmt->execute();
            $stmt->close();
        }

        $connection->close();
    } catch (Exception $e) {
        error_log('Checkout logging error: ' . $e->getMessage());
    }
}
