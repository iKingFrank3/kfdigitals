<?php
/**
 * Create Chatbot Subscription
 * Handles AI chatbot add-on subscription ($97/month)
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

$purchaseId = $input['purchase_id'] ?? null;
$prospectId = $input['prospect_id'] ?? null;
$customerEmail = $input['customer_email'] ?? null;
$stripeCustomerId = $input['stripe_customer_id'] ?? null;

// Validate required fields
if (!$purchaseId && !$prospectId) {
    echo json_encode(['success' => false, 'message' => 'Purchase ID or Prospect ID is required']);
    exit;
}

try {
    // Initialize Stripe
    \Stripe\Stripe::setApiKey(getStripeSecretKey());

    // Get chatbot price ID
    $chatbotPriceId = getChatbotPriceId();
    
    if (!$chatbotPriceId) {
        echo json_encode(['success' => false, 'message' => 'Chatbot pricing not configured']);
        exit;
    }

    // Create or retrieve customer
    if (!$stripeCustomerId && $customerEmail) {
        // Search for existing customer
        $customers = \Stripe\Customer::search([
            'query' => "email:'{$customerEmail}'"
        ]);
        
        if (count($customers->data) > 0) {
            $stripeCustomerId = $customers->data[0]->id;
        } else {
            // Create new customer
            $customer = \Stripe\Customer::create([
                'email' => $customerEmail,
                'metadata' => [
                    'prospect_id' => $prospectId,
                    'purchase_id' => $purchaseId
                ]
            ]);
            $stripeCustomerId = $customer->id;
        }
    }

    if (!$stripeCustomerId) {
        echo json_encode(['success' => false, 'message' => 'Customer information required']);
        exit;
    }

    // Create checkout session for chatbot subscription
    $session = \Stripe\Checkout\Session::create([
        'customer' => $stripeCustomerId,
        'mode' => 'subscription',
        'line_items' => [
            [
                'price' => $chatbotPriceId,
                'quantity' => 1,
            ]
        ],
        'success_url' => str_replace('{CHECKOUT_SESSION_ID}', '{CHECKOUT_SESSION_ID}', CHECKOUT_SUCCESS_URL) . '&type=chatbot',
        'cancel_url' => CHECKOUT_CANCEL_URL,
        'metadata' => [
            'type' => 'chatbot_addon',
            'purchase_id' => $purchaseId,
            'prospect_id' => $prospectId
        ],
        'subscription_data' => [
            'metadata' => [
                'type' => 'chatbot_addon',
                'purchase_id' => $purchaseId,
                'prospect_id' => $prospectId
            ]
        ]
    ]);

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
    error_log('Chatbot Subscription Error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again.'
    ]);
}
