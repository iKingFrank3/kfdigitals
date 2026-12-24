<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Material-change re-acceptance gate for the customer portal.
 *
 * When a staff member publishes a MATERIAL new version of a required
 * document, customers must affirmatively accept it before continuing to
 * use the service. This filter redirects portal page loads to the
 * interstitial at /account/reaccept and hard-blocks AJAX POSTs with a
 * 428 JSON error until acceptance is recorded.
 *
 * Exemptions:
 *   - the reaccept endpoints themselves (else redirect loop)
 *   - staff impersonation sessions (consent must come from the customer
 *     themselves — they hit the gate at their own next login)
 *   - any failure reading the tables fails OPEN with a logged error —
 *     a compliance-table hiccup must never lock paying customers out
 */
class ReacceptanceFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return null; // AccountAuth boots the session — run order guaranteed by filter declaration order
        }
        $user = $_SESSION['user'] ?? null;
        if (empty($user['id'])) {
            return null; // AccountAuth handles the login redirect
        }
        if (! empty($_SESSION['impersonator_id'])) {
            return null; // see docblock — consent must be the customer's own
        }

        $path = trim($request->getUri()->getPath(), '/');
        if (str_starts_with($path, 'account/reaccept')) {
            return null;
        }

        try {
            $pending = (new \App\Compliance\Services\LegalDocuments())
                ->pendingAcceptances('reaccept', (int) $user['id'], (string) ($user['email'] ?? ''));
        } catch (\Throwable $e) {
            log_message('error', 'reacceptance check failed open :: ' . $e->getMessage());
            return null;
        }
        if ($pending === []) {
            return null;
        }

        $method = strtoupper($request->getMethod());
        if ($method === 'GET' || $method === 'HEAD') {
            return redirect()->to('/account/reaccept?next=' . urlencode('/' . $path));
        }
        return service('response')->setStatusCode(428)->setJSON([
            'success'  => false,
            'message'  => 'Please review and accept the updated legal terms before continuing.',
            'reaccept' => '/account/reaccept',
        ]);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
