<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Staff-portal auth gate.
 *
 * Same legacy session as the customer portal ($_SESSION['user']) but
 * additionally requires users.role IN ('admin','va'). Role is re-read
 * from the DB each request so a demotion takes effect immediately
 * rather than waiting for the session row to refresh.
 *
 * Filter argument 'admin' restricts a route to the admin role —
 * e.g. $routes->post('impersonate', '...', ['filter' => 'staff:admin']).
 */
class StaffAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Optional IP allowlist for the staff surface — empty env = open.
        // Value: comma-separated IPv4/IPv6 addresses or IPv4 CIDRs
        // (e.g. "203.0.113.9,198.51.100.0/24").
        if (! self::ipAllowed($request)) {
            return service('response')->setStatusCode(403)
                ->setBody('<!DOCTYPE html><title>403</title><body style="background:#0f172a;color:#e2e8f0;font-family:system-ui;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0"><div style="text-align:center"><h1 style="font-size:3rem;margin:0">403</h1><p>Staff portal is restricted.</p></div></body>');
        }

        AccountAuth::bootSession();

        if (empty($_SESSION['user']['id'])) {
            $path = $request->getUri()->getPath();
            return redirect()->to('/login?redirect=' . urlencode('/' . ltrim($path, '/')));
        }

        $role = (string) (\Config\Database::connect()
            ->table('users')->select('role')
            ->where('id', (int) $_SESSION['user']['id'])
            ->get()->getRow('role') ?? 'user');

        if (! in_array($role, ['admin', 'va'], true)) {
            // Logged in but a customer — send them to their own portal.
            return redirect()->to('/account');
        }
        $_SESSION['staff_role'] = $role;

        // ---- VA onboarding gate ----------------------------------------
        // A VA whose va_onboarding.status isn't 'complete' is locked to
        // the Academy plus read-only tour pages until an admin signs off.
        if ($role === 'va') {
            $gate = $this->onboardingGate($request, (int) $_SESSION['user']['id']);
            if ($gate !== null) {
                return $gate;
            }
        }

        if (in_array('admin', (array) $arguments, true) && $role !== 'admin') {
            if ($request->isAJAX() || $request->getMethod() === 'post') {
                return service('response')->setStatusCode(403)
                    ->setJSON(['success' => false, 'message' => 'Admin role required']);
            }
            return service('response')->setStatusCode(403)
                ->setBody('<!DOCTYPE html><title>403</title><body style="background:#0f172a;color:#e2e8f0;font-family:system-ui;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0"><div style="text-align:center"><h1 style="font-size:3rem;margin:0">403</h1><p>Admin role required for this action.</p><a href="/staff" style="color:#818cf8">← Staff portal</a></div></body>');
        }

        // staff:cap:{capability} — admins always pass; a VA needs a live
        // staff_capabilities row (per-request read = instant revocation).
        foreach (self::capArgs((array) $arguments) as $cap) {
            if ($role === 'admin') {
                continue;
            }
            $has = \Config\Database::connect()
                ->table('staff_capabilities')
                ->where('user_id', (int) $_SESSION['user']['id'])
                ->where('capability', $cap)
                ->countAllResults() > 0;
            if (! $has) {
                if ($request->isAJAX() || $request->getMethod() === 'post') {
                    return service('response')->setStatusCode(403)
                        ->setJSON(['success' => false, 'message' => "Missing capability: {$cap}"]);
                }
                return service('response')->setStatusCode(403)
                    ->setBody('<!DOCTYPE html><title>403</title><body style="background:#0f172a;color:#e2e8f0;font-family:system-ui;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0"><div style="text-align:center"><h1 style="font-size:3rem;margin:0">403</h1><p>You don\'t have this capability yet.</p><a href="/staff" style="color:#818cf8">← Staff portal</a></div></body>');
            }
        }

        return null;
    }

    /**
     * VA onboarding gate. Returns a redirect/403 response when the VA is
     * still in training, or null when they may proceed (complete VAs and
     * requests on the training allowlist).
     *
     * Allowlist:
     *   GET  /staff, /staff/academy*, /staff/today, /staff/scripts,
     *        /staff/leads (+/{id}/detail), /staff/production,
     *        /staff/domains, /staff/services   — read-only tour pages
     *   POST /staff/academy/*                 — progress + quiz writes
     * Everything else: GET → /staff/academy redirect, POST → 403 JSON.
     */
    private function onboardingGate(RequestInterface $request, int $userId)
    {
        $gated = (new \App\Services\AcademyService(\Config\Database::connect()))->isGated($userId);
        if (! $gated) {
            unset($_SESSION['va_training']);
            return null;
        }
        $_SESSION['va_training'] = true;

        $path = trim($request->getUri()->getPath(), '/');
        $allowedGet = static function (string $p): bool {
            if (in_array($p, ['staff', 'staff/today', 'staff/scripts',
                              'staff/leads', 'staff/production',
                              'staff/domains', 'staff/services'], true)) {
                return true;
            }
            return str_starts_with($p, 'staff/academy')
                || (str_starts_with($p, 'staff/leads/') && str_ends_with($p, '/detail'));
        };

        $method = strtoupper($request->getMethod());
        if (! in_array($method, ['GET', 'HEAD'], true)) {
            if (str_starts_with($path, 'staff/academy')) {
                return null;
            }
            return service('response')->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Finish onboarding first — the Academy unlocks your working tools.',
            ]);
        }
        if ($allowedGet($path)) {
            return null;
        }
        // Relative redirect — redirect()->to() builds an absolute URL from
        // app.baseURL, which would bounce a gated VA off the current host
        // (staging baseURL points at the primary domain) and lose the session.
        return service('response')
            ->setStatusCode(302)
            ->setHeader('Location', '/staff/academy');
    }

    /**
     * staff.allowedIPs env gate — empty/unset means the staff surface is
     * open (default). Non-empty = comma-separated entries; each is an
     * exact IP or an IPv4 CIDR ("203.0.113.0/24"). Local loopback always
     * passes so staging/dev work can't lock itself out.
     */
    private static function ipAllowed(RequestInterface $request): bool
    {
        $list = trim((string) env('staff.allowedIPs', ''));
        if ($list === '') {
            return true;
        }
        $ip = $request->getIPAddress();
        if ($ip === '127.0.0.1' || $ip === '::1') {
            return true;
        }
        foreach (explode(',', $list) as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }
            if ($ip === $entry) {
                return true;
            }
            if (str_contains($entry, '/')) {
                [$net, $bits] = explode('/', $entry, 2);
                $mask = (int) $bits;
                if ($mask >= 0 && $mask <= 32
                    && filter_var($net, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                    && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    if ((ip2long($ip) & (-1 << (32 - $mask))) === (ip2long($net) & (-1 << (32 - $mask)))) {
                        return true;
                    }
                }
            }
        }
        log_message('warning', 'staff IP denied :: ' . $ip);
        return false;
    }

    /**
     * Normalize capability arguments. CI4 splits 'staff:cap:x' on ':' so
     * the filter receives ['cap','x']; a route may also pass 'cap:x'
     * intact. Accept both forms; returns the capability names to check.
     */
    public static function capArgs(array $arguments): array
    {
        $caps = [];
        for ($i = 0; $i < count($arguments); $i++) {
            $arg = $arguments[$i];
            if ($arg === 'cap' && isset($arguments[$i + 1])) {
                $caps[] = (string) $arguments[++$i];
            } elseif (is_string($arg) && str_starts_with($arg, 'cap:')) {
                $caps[] = substr($arg, 4);
            }
        }
        return array_filter($caps, static fn ($c) => $c !== '');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
