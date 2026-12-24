<?php

namespace App\Controllers;

/**
 * Public booking API for published customer sites.
 *
 *   GET  /api/booking/slots?service=…&date=YYYY-MM-DD[&username=u]
 *   POST /api/booking          {service,date,time,name,phone,email,notes,kf_hp}
 *
 * Registered in ALL host contexts (main domain, customer subdomain,
 * custom domain). The site owner is resolved from the HOST on
 * subdomain/domain requests — never trusted from the request body there.
 * Path-mode sites (kfdigitals.com/{username}) must pass ?username=.
 */
class BookingApi extends BaseController
{
    public function slots()
    {
        $site = $this->resolveSite();
        if ($site === null) {
            return $this->fail('Site not found', 404);
        }
        if (! $this->bookingOn($site)) {
            return $this->fail('Booking is not enabled', 403);
        }
        $svc = new \App\Services\BookingService();
        $service  = trim((string) $this->request->getGet('service'));
        $date     = (string) $this->request->getGet('date');
        $minutes  = \App\Services\BookingService::DEFAULT_MINS;
        foreach ($svc->services((int) $site['user_id'], $site['content']) as $s) {
            if (strcasecmp($s['name'], $service) === 0) {
                $minutes = $s['minutes'];
                break;
            }
        }
        return $this->ok([
            'slots'    => $svc->slots((int) $site['user_id'], $date, $minutes),
            'services' => $svc->services((int) $site['user_id'], $site['content']),
            'date'     => $date,
        ]);
    }

    public function book()
    {
        // Honeypot — bots fill the hidden field; pretend success, save nothing.
        if (trim((string) $this->request->getPost('kf_hp')) !== '') {
            return $this->ok(['message' => 'Booking request received']);
        }
        if (! $this->throttle('booking', 15)) {
            return $this->fail('Too many attempts — try again shortly', 429);
        }

        $site = $this->resolveSite();
        if ($site === null) {
            return $this->fail('Site not found', 404);
        }
        if (! $this->bookingOn($site)) {
            return $this->fail('Booking is not enabled', 403);
        }

        $svc = new \App\Services\BookingService();
        $r   = $svc->book((int) $site['user_id'], (int) $site['site_id'] ?: null, [
            'name'      => $this->request->getPost('name'),
            'phone'     => $this->request->getPost('phone'),
            'email'     => $this->request->getPost('email'),
            'service'   => $this->request->getPost('service'),
            'date'      => $this->request->getPost('date'),
            'time'      => $this->request->getPost('time'),
            'notes'     => $this->request->getPost('notes'),
            '_content'  => $site['content'],
        ]);
        if (! $r['ok']) {
            return $this->fail($r['message'], $r['code']);
        }
        return $this->ok(['message' => $r['message'], 'booking_id' => $r['booking_id'] ?? null]);
    }

    // ------------------------------------------------------------ resolve --

    /**
     * Site owner for this request. Customer-host contexts resolve by
     * hostname (subdomain label / custom domain); on the main domain the
     * request supplies username (path-mode sites) or a query hint.
     * Returns {user_id, site_id, content} or null.
     */
    private function resolveSite(): ?array
    {
        $host = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
        $base = parse_url(env('app.baseURL'), PHP_URL_HOST) ?: 'kfdigitals.com';
        $db   = \Config\Database::connect();

        $username = '';
        $siteId   = 0;

        $suffix = '.' . $base;
        $onCustomerSub = str_ends_with($host, $suffix)
            && ! in_array(strtok($host, '.'), ['www', 'new', 'newsales', 'staging', 'api', 'app', 'sales', 'mail', 'cpanel'], true);
        $onMain = $host === $base || $host === 'www.' . $base || $host === 'localhost' || $host === '127.0.0.1';

        if ($onCustomerSub) {
            $label = substr($host, 0, -strlen($suffix));
            if (preg_match('/^[a-z0-9-]+$/', $label)) {
                // Primary site: label = username. Multi-site: label = ut.slug.
                $u = $db->table('users')->select('id')->where('username', $label)
                    ->where('is_active', 1)->get()->getRowArray();
                if ($u) {
                    $username = $label;
                } else {
                    $row = $db->table('user_templates ut')
                        ->select('u.username, ut.id AS site_id')
                        ->join('users u', 'u.id = ut.user_id')
                        ->where('ut.slug', $label)->where('u.is_active', 1)
                        ->get()->getRowArray();
                    if ($row) {
                        $username = $row['username'];
                        $siteId   = (int) $row['site_id'];
                    }
                }
            }
        } elseif (! $onMain && $host !== '') {
            // Custom domain → user_templates.domain.
            $row = $db->table('user_templates ut')
                ->select('u.username, ut.id AS site_id')
                ->join('users u', 'u.id = ut.user_id')
                ->where('ut.domain', preg_replace('/^www\./', '', $host))
                ->where('u.is_active', 1)
                ->get()->getRowArray();
            if ($row) {
                $username = $row['username'];
                $siteId   = (int) $row['site_id'];
            }
        } else {
            // Main host: path-mode sites identify themselves. (getGetPost is
            // a CLI no-op — check POST then GET explicitly.)
            $u = trim((string) ($this->request->getPost('username')
                ?? $this->request->getGet('username') ?? ''));
            if (preg_match('/^[a-z0-9_.-]+$/', $u)) {
                $username = $u;
            }
        }

        if ($username === '') {
            return null;
        }

        $q = $db->table('user_templates ut')
            ->select('ut.id AS site_id, ut.user_id, ut.content, ut.plan, u.hosting_tier, t.slug AS template_slug, t.template_type')
            ->join('users u', 'u.id = ut.user_id')
            ->join('templates t', 't.id = ut.template_id', 'left')
            ->where('u.username', $username)
            ->where('u.is_active', 1)
            ->where('ut.status', 'published');
        if ($siteId > 0) {
            $q->where('ut.id', $siteId);
        }
        $row = $q->orderBy('ut.id', 'ASC')->get()->getRowArray();
        if (! $row) {
            return null;
        }
        // Same normalization as SiteController::siteUser — user_templates.plan
        // holds a new-model slug; hosting_tier is legacy ('pro' = business).
        $plan = strtolower((string) ($row['plan'] ?? ''));
        if (! in_array($plan, ['starter', 'business', 'pro'], true)) {
            $plan = \App\Services\SiteFeatures::planSlug($row['hosting_tier'] ?? 'starter');
        }
        return [
            'user_id'       => (int) $row['user_id'],
            'site_id'       => (int) $row['site_id'],
            'plan'          => $plan,
            'template_slug' => (string) ($row['template_slug'] ?? ''),
            'content'       => json_decode((string) ($row['content'] ?? ''), true) ?: [],
        ];
    }

    /** Plan gate + dashboard kill-switch (mirrors renderEngineSite). */
    private function bookingOn(array $site): bool
    {
        $slug = (string) ($site['template_slug'] ?? '');
        if ($slug === '' || ! \App\Templates\Manifest::exists($slug)) {
            // Legacy templates still book via the old injectFormCapture path.
            return false;
        }
        $db = \Config\Database::connect();
        $features = (new \App\Services\SiteFeatures($db))
            ->for($site['plan'] ?? 'starter', \App\Templates\Manifest::load($slug), []);
        if (empty($features['booking'])) {
            return false;
        }
        $row = $db->table('booking_settings')->select('is_enabled')
            ->where('user_id', (int) $site['user_id'])->get()->getRowArray();
        if (getenv('BK_DEBUG')) {
            fwrite(STDERR, "\nBK site=" . json_encode([$site['user_id'], $site['plan'], $slug])
                . " feat=" . var_export(! empty($features['booking']), true)
                . " enabled=" . json_encode($row) . "\n");
        }
        return $row === null || (bool) $row['is_enabled'];
    }

    // ------------------------------------------------------------ helpers --

    private function throttle(string $key, int $max): bool
    {
        $cache = \Config\Services::cache();
        $k     = 'rl_' . $key . '_' . md5($this->request->getIPAddress());
        $n     = (int) ($cache->get($k) ?? 0);
        $cache->save($k, $n + 1, 60);
        return $n < $max;
    }

    private function ok(array $d = [])
    {
        return $this->response->setJSON(['success' => true] + $d);
    }

    private function fail(string $m, int $c = 400)
    {
        return $this->response->setStatusCode($c)->setJSON(['success' => false, 'message' => $m]);
    }
}
