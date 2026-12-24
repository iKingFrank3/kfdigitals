<?php
/**
 * KF Digitals — Stripe Connect Handler
 * Actions: get_status, get_oauth_url, disconnect
 * Called via AJAX from the E-Commerce dashboard page.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/stripe_connect_config.php';

header('Content-Type: application/json');

init_session();

$user = get_logged_in_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

// CSRF check
$csrf = $_POST[CSRF_TOKEN_NAME] ?? $_GET[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!verify_csrf_token($csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_oauth_url':
        handleGetOAuthUrl($user);
        break;
    case 'disconnect':
        handleDisconnect($user);
        break;
    case 'get_status':
        handleGetStatus($user);
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

// ─── get_oauth_url ──────────────────────────────────────────────────────────
function handleGetOAuthUrl($user) {
    if (empty(STRIPE_CONNECT_CLIENT_ID)) {
        echo json_encode(['success' => false, 'message' => 'Stripe Connect is not configured. Please contact support.']);
        return;
    }
    
    $state = bin2hex(random_bytes(16));
    $_SESSION['stripe_oauth_state'] = $state;
    $_SESSION['stripe_oauth_user_id'] = $user['id'];

    $params = [
        'response_type' => 'code',
        'client_id'     => STRIPE_CONNECT_CLIENT_ID,
        'state'         => $state,
        'scope'         => 'read_write',
        'redirect_uri'  => STRIPE_OAUTH_REDIRECT_URI,
        'stripe_user'   => [
            'email' => $user['email'] ?? '',
        ]
    ];

    $url = 'https://connect.stripe.com/oauth/authorize?' . http_build_query($params);
    echo json_encode(['success' => true, 'oauth_url' => $url]);
}

// ─── disconnect ─────────────────────────────────────────────────────────────
function handleDisconnect($user) {
    $connection = get_db_connection();
    if (!$connection) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        return;
    }

    try {
        $stmt = $connection->prepare("SELECT stripe_account_id FROM users WHERE id = ?");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $stmt->bind_result($accountId);
        $stmt->fetch();
        $stmt->close();

        if ($accountId) {
            try {
                \Stripe\OAuth::deauthorize(['stripe_user_id' => $accountId]);
            } catch (\Stripe\Exception\OAuth\OAuthErrorException $e) {
                error_log('[stripe_connect] Deauthorize error: ' . $e->getMessage());
            }
        }

        $stmt = $connection->prepare("UPDATE users SET stripe_account_id = NULL, stripe_connected_at = NULL, stripe_charges_enabled = 0, stripe_payouts_enabled = 0 WHERE id = ?");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $stmt->close();

        echo json_encode(['success' => true, 'message' => 'Stripe account disconnected']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    } finally {
        close_db_connection($connection);
    }
}

// ─── get_status ─────────────────────────────────────────────────────────────
function handleGetStatus($user) {
    $connection = get_db_connection();
    if (!$connection) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        return;
    }

    try {
        $stmt = $connection->prepare("SELECT stripe_account_id, stripe_connected_at, stripe_charges_enabled, stripe_payouts_enabled FROM users WHERE id = ?");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $stmt->bind_result($accountId, $connectedAt, $chargesEnabled, $payoutsEnabled);

        if ($stmt->fetch()) {
            $stmt->close();
            $isConnected = !empty($accountId);

            if ($isConnected) {
                try {
                    $account = \Stripe\Account::retrieve($accountId);
                    $charges = $account->charges_enabled ? 1 : 0;
                    $payouts = $account->payouts_enabled ? 1 : 0;

                    $upd = $connection->prepare("UPDATE users SET stripe_charges_enabled = ?, stripe_payouts_enabled = ? WHERE id = ?");
                    $upd->bind_param('iii', $charges, $payouts, $user['id']);
                    $upd->execute();
                    $upd->close();

                    $chargesEnabled = $account->charges_enabled;
                    $payoutsEnabled = $account->payouts_enabled;
                } catch (\Stripe\Exception\PermissionException $e) {
                    error_log('[stripe_connect] Account access revoked: ' . $e->getMessage());
                    $clear = $connection->prepare("UPDATE users SET stripe_account_id = NULL, stripe_connected_at = NULL, stripe_charges_enabled = 0, stripe_payouts_enabled = 0 WHERE id = ?");
                    $clear->bind_param('i', $user['id']);
                    $clear->execute();
                    $clear->close();
                    $isConnected = false;
                    $accountId = null;
                } catch (\Stripe\Exception\ApiErrorException $e) {
                    error_log('[stripe_connect] API error: ' . $e->getMessage());
                }
            }

            echo json_encode([
                'success'          => true,
                'connected'        => $isConnected,
                'account_id'       => $accountId,
                'connected_at'     => $connectedAt,
                'charges_enabled'  => (bool)$chargesEnabled,
                'payouts_enabled'  => (bool)$payoutsEnabled,
            ]);
        } else {
            $stmt->close();
            echo json_encode(['success' => true, 'connected' => false]);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    } finally {
        close_db_connection($connection);
    }
}
