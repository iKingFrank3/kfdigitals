<?php
/**
 * Create Stripe Checkout Session
 * Handles template purchase with deferred care plan subscription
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

$templateId = $input['template_id'] ?? null;
$carePlanId = $input['care_plan_id'] ?? null;
$prospectId = $input['prospect_id'] ?? null;
$customerEmail = $input['customer_email'] ?? null;

// Validate required fields
if (!$templateId || !$carePlanId) {
    echo json_encode(['success' => false, 'message' => 'Template and care plan are required']);
    exit;
}

// Validate template ID
if (!isValidTemplateId($templateId)) {
    echo json_encode(['success' => false, 'message' => 'Invalid template selected']);
    exit;
}

// Validate care plan ID
if (!isValidCarePlanId($carePlanId)) {
    echo json_encode(['success' => false, 'message' => 'Invalid care plan selected']);
    exit;
}

// Get price IDs
$templatePriceId = getTemplatePriceId($templateId);
$carePlanPriceId = getCarePlanPriceId($carePlanId);

if (!$templatePriceId || !$carePlanPriceId) {
    echo json_encode(['success' => false, 'message' => 'Price configuration error']);
    exit;
}

// Get template and care plan details for display
$templateDetails = [
    'landing-page' => ['name' => 'Landing Page', 'price' => 297],
    'full-website' => ['name' => 'Full Website', 'price' => 547],
    'full-website-marie' => ['name' => 'Full Website (Special)', 'price' => 427]
];

$carePlanDetails = getCarePlanDetails($carePlanId);

try {
    // Initialize Stripe
    \Stripe\Stripe::setApiKey(getStripeSecretKey());

    // Calculate deferred subscription start date (1 month from now)
    $subscriptionStartDate = getCarePlanStartDate();

    // Build checkout session parameters
    $sessionParams = [
        'mode' => 'payment',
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
            'prospect_id' => $prospectId
        ],
        'payment_intent_data' => [
            'metadata' => [
                'template_id' => $templateId,
                'care_plan_id' => $carePlanId,
                'care_plan_price_id' => $carePlanPriceId,
                'subscription_start_date' => $subscriptionStartDate,
                'prospect_id' => $prospectId
            ]
        ]
    ];

    // Add customer email if provided
    if ($customerEmail) {
        $sessionParams['customer_email'] = $customerEmail;
    }

    // Create checkout session
    $session = \Stripe\Checkout\Session::create($sessionParams);

    // Log checkout attempt
    logCheckoutAttempt($templateId, $carePlanId, $prospectId, $session->id);

    echo json_encode([
        'success' => true,
        'session_id' => $session->id,
        'checkout_url' => $session->url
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
        // Silently fail - logging shouldn't break checkout
        error_log('Checkout logging error: ' . $e->getMessage());
    }
}
