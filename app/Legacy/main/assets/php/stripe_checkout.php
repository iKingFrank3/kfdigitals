<?php
/**
 * KF Digitals - Stripe Checkout Session Creator
 * Called by AJAX from the user dashboard to create hosted Stripe checkout sessions.
 *
 * Actions:
 *   create_subscription_checkout  – Start / upgrade a recurring care-plan subscription
 *   create_addon_checkout         – Purchase a one-time or recurring add-on
 *
 * Response: JSON { success, url } on success  |  JSON { success, message } on error
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/stripe_config.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Stripe\Stripe;
use Stripe\Checkout\Session;
use Stripe\Customer;

// Allow only POST via AJAX
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

init_session();

// Require authenticated user
$user = get_logged_in_user();
if (!$user) {
    json_response(['success' => false, 'message' => 'Authentication required'], 401);
}

// CSRF check
$csrf = $_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!verify_csrf_token($csrf)) {
    json_response(['success' => false, 'message' => 'Invalid request'], 403);
}

$action = $_POST['action'] ?? '';
Stripe::setApiKey(getStripeSecretKey());

// ─── Helper: get or create Stripe customer ───────────────────────────────────
function getOrCreateStripeCustomer(array $user): string {
    $connection = get_db_connection();
    $stmt = $connection->prepare("SELECT stripe_customer_id FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($customerId);
    $stmt->fetch();
    $stmt->close();

    if ($customerId) {
        return $customerId;
    }

    // Create new Stripe customer
    $customer = Customer::create([
        'email' => $user['email'],
        'name'  => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
        'metadata' => ['user_id' => $user['id']],
    ]);

    // Persist stripe_customer_id (column may not exist yet — add gracefully)
    $upd = $connection->prepare("UPDATE users SET stripe_customer_id = ? WHERE id = ?");
    if ($upd) {
        $upd->bind_param('si', $customer->id, $user['id']);
        $upd->execute();
        $upd->close();
    }
    close_db_connection($connection);

    return $customer->id;
}

// ─── Action: subscription plan checkout ──────────────────────────────────────
if ($action === 'create_subscription_checkout') {
    $planSlug = trim($_POST['plan_slug'] ?? '');
    if (!isValidCarePlanSlug($planSlug)) {
        json_response(['success' => false, 'message' => 'Invalid plan selected'], 400);
    }

    $priceId = getCarePlanPriceId($planSlug);

    try {
        $customerId = getOrCreateStripeCustomer($user);
        $session = Session::create([
            'customer'   => $customerId,
            'mode'       => 'subscription',
            'line_items' => [['price' => $priceId, 'quantity' => 1]],
            'success_url' => CHECKOUT_SUCCESS_URL,
            'cancel_url'  => CHECKOUT_CANCEL_URL,
            'metadata'    => [
                'user_id'   => $user['id'],
                'plan_slug' => $planSlug,
                'type'      => 'subscription',
            ],
        ]);
        json_response(['success' => true, 'url' => $session->url]);
    } catch (\Stripe\Exception\AuthenticationException $e) {
        error_log('[stripe_checkout] Auth error: ' . $e->getMessage());
        json_response(['success' => false, 'message' => 'Payment system misconfiguration. Please contact support.'], 500);
    } catch (\Stripe\Exception\InvalidRequestException $e) {
        error_log('[stripe_checkout] Invalid request: ' . $e->getMessage());
        json_response(['success' => false, 'message' => 'Invalid payment request: ' . $e->getMessage()], 400);
    } catch (\Stripe\Exception\ApiErrorException $e) {
        error_log('[stripe_checkout] Stripe API error: ' . $e->getMessage());
        json_response(['success' => false, 'message' => 'Payment error. Please try again or contact support.'], 500);
    }
}

// ─── Action: add-on checkout ──────────────────────────────────────────────────
if ($action === 'create_addon_checkout') {
    $addonSlug = trim($_POST['addon_slug'] ?? '');
    if (!isValidAddonSlug($addonSlug)) {
        json_response(['success' => false, 'message' => 'Invalid add-on selected'], 400);
    }

    $priceId       = getAddonPriceId($addonSlug);
    $oneTimeAddons = ['web-consultation', 'web-setup-fee'];
    $mode          = in_array($addonSlug, $oneTimeAddons) ? 'payment' : 'subscription';

    try {
        $customerId = getOrCreateStripeCustomer($user);
        $session = Session::create([
            'customer'   => $customerId,
            'mode'       => $mode,
            'line_items' => [['price' => $priceId, 'quantity' => 1]],
            'success_url' => CHECKOUT_SUCCESS_URL,
            'cancel_url'  => CHECKOUT_CANCEL_URL,
            'metadata'    => [
                'user_id'    => $user['id'],
                'addon_slug' => $addonSlug,
                'type'       => 'addon',
            ],
        ]);
        json_response(['success' => true, 'url' => $session->url]);
    } catch (\Stripe\Exception\AuthenticationException $e) {
        error_log('[stripe_checkout] Auth error: ' . $e->getMessage());
        json_response(['success' => false, 'message' => 'Payment system misconfiguration. Please contact support.'], 500);
    } catch (\Stripe\Exception\InvalidRequestException $e) {
        error_log('[stripe_checkout] Invalid request: ' . $e->getMessage());
        json_response(['success' => false, 'message' => 'Invalid payment request: ' . $e->getMessage()], 400);
    } catch (\Stripe\Exception\ApiErrorException $e) {
        error_log('[stripe_checkout] Stripe API error: ' . $e->getMessage());
        json_response(['success' => false, 'message' => 'Payment error. Please try again or contact support.'], 500);
    }
}

// Unrecognised action
json_response(['success' => false, 'message' => 'Unknown action'], 400);