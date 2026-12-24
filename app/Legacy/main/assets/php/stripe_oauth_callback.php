<?php
/**
 * KF Digitals — Stripe Connect OAuth Callback
 * Handles the redirect from Stripe after the user authorizes their account.
 * Stores the connected account ID and redirects back to the dashboard.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/stripe_connect_config.php';

init_session();

$state = $_GET['state'] ?? '';
$code  = $_GET['code'] ?? '';
$error = $_GET['error'] ?? '';
$errorDesc = $_GET['error_description'] ?? '';

// Handle OAuth errors
if ($error) {
    error_log("[stripe_oauth] Error: $error - $errorDesc");
    if ($error === 'access_denied' || stripos($errorDesc, 'denied') !== false) {
        header('Location: /account/shop');
        exit;
    }
    header('Location: /account/shop?stripe_error=' . urlencode($errorDesc));
    exit;
}

// Verify state matches session
if (!isset($_SESSION['stripe_oauth_state']) || $state !== $_SESSION['stripe_oauth_state']) {
    error_log('[stripe_oauth] State mismatch');
    header('Location: /account/shop?stripe_error=invalid_state');
    exit;
}

$userId = $_SESSION['stripe_oauth_user_id'] ?? null;
if (!$userId) {
    error_log('[stripe_oauth] Missing user_id in session');
    header('Location: /account/shop?stripe_error=session_expired');
    exit;
}

// Exchange authorization code for access token
try {
    $response = \Stripe\OAuth::token([
        'grant_type' => 'authorization_code',
        'code'       => $code,
    ]);

    $connectedAccountId = $response->stripe_user_id;
    $account = \Stripe\Account::retrieve($connectedAccountId);

    $connection = get_db_connection();
    if (!$connection) {
        throw new Exception('Database connection failed');
    }

    $chargesEnabled = $account->charges_enabled ? 1 : 0;
    $payoutsEnabled = $account->payouts_enabled ? 1 : 0;

    $stmt = $connection->prepare("UPDATE users SET stripe_account_id = ?, stripe_connected_at = NOW(), stripe_charges_enabled = ?, stripe_payouts_enabled = ? WHERE id = ?");
    $stmt->bind_param('siii', $connectedAccountId, $chargesEnabled, $payoutsEnabled, $userId);
    $stmt->execute();
    $stmt->close();
    close_db_connection($connection);

    // Clear OAuth session data
    unset($_SESSION['stripe_oauth_state'], $_SESSION['stripe_oauth_user_id']);

    header('Location: /account/shop?stripe_connected=1');
    exit;

} catch (\Stripe\Exception\OAuth\OAuthErrorException $e) {
    error_log('[stripe_oauth] Token exchange error: ' . $e->getMessage());
    header('Location: /account/shop?stripe_error=' . urlencode($e->getMessage()));
    exit;
} catch (Exception $e) {
    error_log('[stripe_oauth] Callback error: ' . $e->getMessage());
    header('Location: /account/shop?stripe_error=connection_failed');
    exit;
}
