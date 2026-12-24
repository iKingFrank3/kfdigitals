<?php

namespace App\Controllers;

/**
 * Renders published customer websites.
 *
 *  Free tier     kfdigitals.com/{username}        → SiteController::site()
 *  Pro tier      {username}.kfdigitals.com        → SiteController::subdomainSite()
 *  Premium tier  {their-domain}.tld (addon domain) → SiteController::domainSite()
 *
 * The username itself is resolved from the request host for subdomain/domain
 * modes, and from the URI segment for path mode. Rendering ports the legacy
 * sales front-controller logic (content JSON + add-on flags + booking
 * settings) while previews no longer trust a prospect_id query param —
 * drafts render only via unguessable /create/{code} links (FunnelController).
 */
class SiteController extends BaseController
{
    private const TEMPLATES_DIR = ROOTPATH . 'app/Legacy/sales/templates/';

    /** kfdigitals.com/{username}[/{page}…] — catch-all $any carries the
     *  whole path; first segment is the username, the rest is the site page. */
    public function site(string $any)
    {
        $parts    = explode('/', trim($any, '/'), 2);
        $username = $parts[0] ?? '';
        $pagePath = $parts[1] ?? '';
        return $this->renderFor($this->resolveUser($username), 'path', $pagePath);
    }

    /** {username}.kfdigitals.com — username comes from the host label,
     *  the page path from the route segment. */
    public function subdomainSite(string $pagePath = '')
    {
        $host     = strtolower($_SERVER['HTTP_HOST'] ?? '');
        $base     = parse_url(env('app.baseURL'), PHP_URL_HOST) ?: 'kfdigitals.com';
        $username = $this->subdomainLabel($host, $base);
        $user     = $this->resolveUser($username);
        // Multi-site: second sites answer to {site-slug}.kfdigitals.com.
        if ($user === null && $username !== '') {
            $row = \Config\Database::connect()->table('user_templates ut')
                ->select('u.username, ut.id AS site_id')
                ->join('users u', 'u.id = ut.user_id')
                ->where('ut.slug', $username)->where('u.is_active', 1)
                ->get()->getRowArray();
            if ($row) {
                $user = $this->resolveUser($row['username'], (int) $row['site_id']);
            }
        }
        return $this->renderFor($user, 'subdomain', $pagePath);
    }

    /** Premium custom domain — matched via user_templates.domain. */
    public function domainSite(string $pagePath = '')
    {
        $host = strtolower(preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? ''));
        $db   = \Config\Database::connect();
        $row  = $db->table('user_templates ut')
            ->select('u.username, ut.id AS site_id')
            ->join('users u', 'u.id = ut.user_id')
            ->where('ut.domain', $host)
            ->where('u.is_active', 1)
            ->get()->getRowArray();

        return $this->renderFor($row ? $this->resolveUser($row['username'], (int) $row['site_id']) : null, 'domain', $pagePath);
    }

    // ------------------------------------------------------------ resolve --

    /** Pull the first label off the host when it's under our base domain. */
    private function subdomainLabel(string $host, string $base): string
    {
        $suffix = '.' . $base;
        if (! str_ends_with($host, $suffix)) {
            return '';
        }
        $label = substr($host, 0, -strlen($suffix));
        // Ignore infra/brand subdomains — those map to real routes anyway.
        return preg_match('/^[a-z0-9-]+$/', $label) ? $label : '';
    }

    /** User + published template + add-on flags (ported from legacy index.php). */
    private function resolveUser(string $username, int $siteId = 0): ?array
    {
        if ($username === '' || !preg_match('/^[a-z0-9_.-]+$/', $username)) {
            return null;
        }

        $db  = \Config\Database::connect();
        $q   = $db->table('users u')
            ->select('u.id, u.username, u.first_name, u.last_name, u.hosting_tier,
                      ut.id AS template_id, ut.content, ut.status, ut.domain,
                      ut.plan, ut.opt_ins, ut.chat_settings,
                      t.name AS template_name, t.slug AS template_slug, t.template_type')
            ->join('user_templates ut', 'ut.user_id = u.id', 'left')
            ->join('templates t', 't.id = ut.template_id', 'left')
            ->where('u.username', $username)
            ->where('u.is_active', 1);
        // Multi-site: domain lookup pins the specific row; /username and
        // subdomain paths always resolve the primary (first) site.
        if ($siteId > 0) {
            $q->where('ut.id', $siteId);
        }
        $row = $q->orderBy('ut.id', 'ASC')->get()->getRowArray();

        if (! $row) {
            return null;
        }

        $uid = (int) $row['id'];
        $row['addons'] = $this->activeAddons($db, $uid);

        // Blog + booking also respect the user's dashboard toggles.
        $row['blog_active'] = isset($row['addons']['blog']) && $this->toggledOn($db, 'blog_settings', 'blog_enabled', $uid);
        $row['booking_active'] = isset($row['addons']['admin-booking']) && $this->toggledOn($db, 'booking_settings', 'is_enabled', $uid);
        $row['booking_settings'] = $row['booking_active'] ? $this->bookingSettings($db, $uid) : [];
        // user_templates.plan holds a new-model slug (raw); hosting_tier is
        // legacy and must normalize (its 'pro' means business).
        $p = strtolower((string) ($row['plan'] ?? ''));
        $row['plan'] = in_array($p, ['starter', 'business', 'pro'], true)
            ? $p
            : \App\Services\SiteFeatures::planSlug($row['hosting_tier'] ?? 'starter');

        return $row;
    }

    /** slug => true map of the user's active add-ons. */
    private function activeAddons($db, int $uid): array
    {
        $rows = $db->table('user_addons ua')
            ->select('a.slug')
            ->join('addons a', 'a.id = ua.addon_id')
            ->where('ua.user_id', $uid)
            ->where('ua.status', 'active')
            ->get()->getResultArray();
        return array_fill_keys(array_column($rows, 'slug'), true);
    }

    /** Dashboard kill-switch: defaults ON when no settings row exists. */
    private function toggledOn($db, string $table, string $column, int $uid): bool
    {
        $row = $db->table($table)->select($column)->where('user_id', $uid)->get()->getRowArray();
        return $row === null || (bool) $row[$column];
    }

    /** Booking settings with JSON columns decoded (ported). */
    private function bookingSettings($db, int $uid): array
    {
        $row = $db->table('booking_settings')->where('user_id', $uid)->get()->getRowArray() ?: [];
        foreach (['services_json', 'available_days_json', 'available_hours_json', 'consultation_types_json'] as $col) {
            $row[$col] = json_decode($row[$col] ?? '[]', true) ?: [];
        }
        return $row;
    }

    // ------------------------------------------------------------- render --

    private function renderFor(?array $user, string $addressType = 'path', string $pagePath = '')
    {
        if (! $user) {
            return $this->response->setStatusCode(404)->setBody($this->errorPage());
        }

        if ($user['status'] === 'archived') {
            return $this->response->setBody($this->siteOffline());
        }
        if (! $user['template_id'] || $user['status'] !== 'published') {
            return $this->response->setBody($this->comingSoon());
        }

        // Machine-readable SEO endpoints ride the same host/username
        // resolution as pages — /sitemap.xml + /robots.txt in every mode
        // (path mode: /{username}/sitemap.xml). Engine sites only.
        if ($pagePath === 'sitemap.xml' || $pagePath === 'robots.txt') {
            return $this->serveSeoFile($user, $addressType, $pagePath);
        }

        // New template engine: a manifest exists for this slug.
        $slug = (string) ($user['template_slug'] ?? '');
        if ($slug !== '' && \App\Templates\Manifest::exists($slug)) {
            return $this->renderEngineSite($user, $addressType, $pagePath);
        }

        $content = json_decode($user['content'], true);
        if (! is_array($content)) {
            log_message('error', 'Site render: bad content JSON for user ' . $user['username']);
            return $this->response->setStatusCode(500)->setBody($this->errorPage());
        }

        $slug = $user['template_slug'] ?? 'lawyers';
        $type = $user['template_type'] ?? $content['template_type'] ?? 'landing-page';

        // 'hvac-full'-style slugs share a dir with the suffix stripped.
        $dir = $slug;
        if (! is_dir(self::TEMPLATES_DIR . $dir) && str_ends_with($slug, '-full')) {
            $dir = substr($slug, 0, -5);
        }

        $file = self::TEMPLATES_DIR . "{$dir}/{$type}.php";
        if (! is_file($file)) {
            $file = self::TEMPLATES_DIR . "{$dir}/landing-page.php";
        }
        if (! is_file($file)) {
            $file = self::TEMPLATES_DIR . 'lawyers/landing-page.php';
        }

        // Normalize stored content into the shape template files expect,
        // and strip demo defaults when real content exists — same pipeline
        // as the funnel preview renderer.
        require_once ROOTPATH . 'app/Legacy/sales/assets/php/normalize_content.php';
        $page = normalize_template_content($content);
        if ($content !== []) {
            $page = cleanup_merged_content($page);
        }

        // Variables the legacy template files expect in scope.
        $content          = $page;
        $content['_template_id'] = (int) ($user['template_id'] ?? 0);
        $page['user']     = $user;
        $page['is_prospect'] = false;
        $chatbot_active   = isset($user['addons']['chatbot']);
        $ecommerce_active = isset($user['addons']['ecommerce']);
        $blog_active      = $user['blog_active'] ?? false;
        $booking_active   = $user['booking_active'] ?? false;
        $booking_settings = $user['booking_settings'] ?? [];

        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            log_message('error', 'Site template render failed :: ' . $e->getMessage());
            ob_clean();
            return $this->response->setStatusCode(500)->setBody($this->errorPage());
        }
        $body = ob_get_clean();

        // Mirror visitor form submissions into booking_requests on all
        // published tiers. Never injected into preview/builder renders.
        $body = $this->injectFormCapture($body, (string) ($user['username'] ?? ''));

        // Free/starter tier carries the KF badge; paid plans are white-label.
        if (\App\Services\SiteFeatures::planSlug($user['hosting_tier'] ?? 'free') === 'starter') {
            $body = $this->injectBadge($body);
        }

        // Track the view (activity_log parity with legacy).
        $this->trackView((int) ($user['template_id'] ?? 0));

        return $this->response
            ->setHeader('Cache-Control', 'no-cache, must-revalidate, max-age=0')
            ->setBody($body);
    }

    /**
     * Manifest-driven render: content v2 → TemplateRenderer, plan-gated
     * features via SiteFeatures, manifest-driven page resolution.
     */
    private function renderEngineSite(array $user, string $addressType, string $pagePath)
    {
        $content = json_decode($user['content'] ?? '', true);
        if (! is_array($content)) {
            log_message('error', 'Engine site render: bad content JSON for ' . $user['username']);
            return $this->response->setStatusCode(500)->setBody($this->errorPage());
        }

        try {
            $manifest = \App\Templates\Manifest::load($user['template_slug']);
            // Older paid sites inherited fictional preset values from the
            // draft — subtract anything still identical to the preset so
            // published pages never display another business's data.
            $content = \App\Templates\Schema::stripDemo(
                $content, \App\Templates\Manifest::preset($user['template_slug'])
            );
        } catch (\Throwable $e) {
            log_message('error', 'Engine site render: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setBody($this->errorPage());
        }

        // Dashboard kill-switch still wins over plan features.
        $db = \Config\Database::connect();
        $features = (new \App\Services\SiteFeatures($db))->for(
            $user['plan'] ?? 'starter', $manifest, (array) ($user['opt_ins'] ?? [])
        );
        if ($features['blog'] && ! $this->toggledOn($db, 'blog_settings', 'blog_enabled', (int) $user['id'])) {
            $features['blog'] = false;
        }
        if ($features['booking'] && ! $this->toggledOn($db, 'booking_settings', 'is_enabled', (int) $user['id'])) {
            $features['booking'] = false;
        }

        // Customer's chat config — enabled=false suppresses the widget
        // even when the plan grants the chat feature.
        $chatSettings = json_decode($user['chat_settings'] ?? '[]', true) ?: [];
        if ($features['chat'] && isset($chatSettings['enabled']) && ! $chatSettings['enabled']) {
            $features['chat'] = false;
        }

        // Path-mode sites live under /{username}; other modes are root-relative.
        $base = $addressType === 'path' ? '/' . $user['username'] : '';
        $origin    = $this->requestOrigin();
        $canonical = rtrim($origin . $base, '/') . '/' . ($pagePath !== '' ? $pagePath : '');
        $body = (new \App\Services\TemplateRenderer())->render(
            $user['template_slug'], $content, 'live', $pagePath,
            [
                'base_url' => $base,
                'features' => $features,
                'canonical_url' => $canonical,
                'site_origin'   => $origin . $base,
                'username' => (string) $user['username'],
                'badge'    => ! empty($features['badge']),
                'chat'     => $chatSettings,
                // Real availability/services drive the booking modal.
                'booking'  => $features['booking']
                    ? (new \App\Services\BookingService($db))->settings((int) $user['id'])
                    : [],
            ]
        );

        // Unknown page → real 404 status.
        $status = \App\Templates\Manifest::resolvePage($manifest, $pagePath) === null ? 404 : 200;

        $body = $this->injectFormCapture($body, (string) ($user['username'] ?? ''));
        $this->trackView((int) ($user['template_id'] ?? 0));

        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'no-cache, must-revalidate, max-age=0')
            ->setBody($body);
    }

    /**
     * sitemap.xml / robots.txt for engine-powered published sites.
     * robots.txt in path mode (/user/robots.txt) is technically invisible
     * to crawlers — served anyway since the Sitemap line is correct and
     * cheap; the platform root robots is out of scope here.
     */
    private function serveSeoFile(array $user, string $addressType, string $file)
    {
        $slug = (string) ($user['template_slug'] ?? '');
        if (! \App\Templates\Manifest::exists($slug)) {
            return $this->response->setStatusCode(404)->setBody($this->errorPage());
        }

        $origin = $this->requestOrigin();
        $base   = $addressType === 'path'
            ? $origin . '/' . $user['username']
            : $origin;

        if ($file === 'robots.txt') {
            return $this->response
                ->setContentType('text/plain', 'utf-8')
                ->setBody(\App\Services\SitemapBuilder::robots($base . '/sitemap.xml'));
        }

        $content = json_decode($user['content'] ?? '', true);
        if (! is_array($content)) {
            $content = [];
        }
        $manifest = \App\Templates\Manifest::load($slug);
        $content  = \App\Templates\Schema::stripDemo($content, \App\Templates\Manifest::preset($slug));
        $urls     = \App\Services\SitemapBuilder::urls($manifest, $content, $base);

        return $this->response
            ->setContentType('application/xml', 'utf-8')
            ->setBody(\App\Services\SitemapBuilder::xml($urls));
    }

    /** scheme://host of the current request (no port, https off-loopback). */
    private function requestOrigin(): string
    {
        $host = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
        $https = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
            || ! in_array($host, ['localhost', '127.0.0.1', ''], true);
        return ($https ? 'https' : 'http') . '://' . $host;
    }

    private function injectBadge(string $html): string
    {
        $badge = '<a href="https://kfdigitals.com" target="_blank" rel="noopener" style="position:fixed;bottom:12px;right:12px;z-index:9999;background:rgba(15,23,42,.9);color:#a5b4fc;font:600 12px/1 Inter,system-ui,sans-serif;padding:8px 14px;border-radius:999px;text-decoration:none;border:1px solid rgba(165,180,252,.3);">⚡ Built with KF Digitals</a>';
        return str_ends_with(trim($html), '</html>')
            ? preg_replace('/<\/body>/i', $badge . '</body>', $html, 1)
            : $html . $badge;
    }

    /**
     * Published sites only: attach a submit listener to every <form> that
     * mirrors the submission to /api/submit_booking. Template forms mostly
     * lack name attributes (they show fake-success UX only), so fields are
     * normalized heuristically by name, type, id and placeholder.
     */
    private function injectFormCapture(string $html, string $username): string
    {
        if ($username === '' || stripos($html, '<form') === false) {
            return $html;
        }

        $userJson = json_encode($username);
        $script = <<<HTML
<script>
(function () {
    var USERNAME = {$userJson};
    var ENDPOINT = '/api/submit_booking';

    function key(el) {
        return ((el.name || '') + '|' + (el.id || '') + '|' + (el.placeholder || '') + '|' + (el.type || '')).toLowerCase();
    }

    function mapFields(form) {
        var out = {
            username: USERNAME,
            visitor_name: '', visitor_email: '', visitor_phone: '',
            service_type: '', preferred_date: '', preferred_time: '',
            consultation_type: '', notes: ''
        };
        if (form.hasAttribute('data-bk-form')) return null; // modal posts to /api/booking itself
        var extra = [];
        Array.prototype.forEach.call(form.elements, function (el) {
            if (!el || !el.tagName || el.type === 'submit' || el.type === 'button' || el.type === 'hidden' || el.type === 'password' || el.type === 'file' || el.type === 'checkbox' || el.type === 'radio') return;
            var v = (el.value || '').trim();
            if (!v) return;
            var k = key(el);
            if (/email|e-mail/.test(k)) out.visitor_email = out.visitor_email || v;
            else if (/phone|tel|mobile|cell/.test(k) || el.type === 'tel') out.visitor_phone = out.visitor_phone || v;
            else if (/service|practice|repair|treatment|subject|interested/.test(k) || el.tagName === 'SELECT') out.service_type = out.service_type || v;
            else if (/date|appointment/.test(k) || el.type === 'date') out.preferred_date = out.preferred_date || v;
            else if (/time/.test(k) || el.type === 'time') out.preferred_time = out.preferred_time || v;
            else if (/consult|in.person|virtual|video|type/.test(k)) out.consultation_type = out.consultation_type || v;
            else if (el.tagName === 'TEXTAREA' || /message|note|comment|detail|describe|issue|goal|question|tell/.test(k)) out.notes = out.notes || v;
            else if (/first.?name/.test(k)) out.visitor_name = v + (out.visitor_name ? ' ' + out.visitor_name : '');
            else if (/last.?name/.test(k)) out.visitor_name = (out.visitor_name ? out.visitor_name + ' ' : '') + v;
            else if (/name|full.?name|your.?name/.test(k)) out.visitor_name = out.visitor_name || v;
            else extra.push((el.name || el.id || 'field') + ': ' + v);
        });
        if (extra.length) out.notes = (out.notes ? out.notes + "\\n" : '') + extra.join("\\n");
        if (!out.service_type) out.service_type = 'Contact form';
        return out;
    }

    function attach(form) {
        if (form.__kfBound || form.hasAttribute('data-bk-form')) return; // modal posts to /api/booking
        form.__kfBound = true;
        // Honeypot: invisible to humans, bots fill it and get dropped.
        var hp = document.createElement('input');
        hp.type = 'text'; hp.name = 'kf_hp'; hp.tabIndex = -1; hp.autocomplete = 'off';
        hp.style.cssText = 'position:absolute;left:-9999px;height:0;width:0;opacity:0;';
        form.appendChild(hp);
        form.addEventListener('submit', function () {
            if (hp.value) return; // bot — silently drop
            try {
                var data = mapFields(form);
                if (!data || (!data.visitor_email && !data.visitor_phone)) return; // need a way to reach them
                if (!data.visitor_email) data.visitor_email = 'phone-only@nomail.local';
                var fd = new FormData();
                Object.keys(data).forEach(function (k) { if (data[k]) fd.append(k, data[k]); });
                fetch(ENDPOINT, { method: 'POST', body: fd, keepalive: true }).catch(function () {});
            } catch (e) {}
        }, true); // capture phase — fires before any template preventDefault
    }

    function scan() { document.querySelectorAll('form').forEach(attach); }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scan);
    } else { scan(); }
    // Pick up forms rendered later (modals, JS-injected content).
    new MutationObserver(function (m) {
        m.forEach(function (r) { r.addedNodes.forEach(function (n) {
            if (n && n.nodeType === 1) {
                if (n.tagName === 'FORM') attach(n);
                else if (n.querySelectorAll) n.querySelectorAll('form').forEach(attach);
            }
        }); });
    }).observe(document.documentElement, { childList: true, subtree: true });
})();
</script>
HTML;

        return str_ends_with(trim($html), '</html>')
            ? preg_replace('/<\/body>/i', $script . '</body>', $html, 1)
            : $html . $script;
    }

    private function trackView(int $templateId): void
    {
        try {
            \Config\Database::connect()->table('activity_log')->insert([
                'action'      => 'preview_view',
                'entity_type' => 'user_template',
                'entity_id'   => $templateId,
                'details'     => json_encode(['referrer' => $_SERVER['HTTP_REFERER'] ?? null]),
                'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent'  => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
            ]);
        } catch (\Throwable $e) {
            // Tracking must never break rendering.
        }
    }

    private function siteOffline(): string
    {
        return '<!doctype html><meta charset="utf-8"><title>Site Unavailable | KF Digitals</title>'
            . '<style>body{font-family:Inter,system-ui,sans-serif;background:linear-gradient(135deg,#1a1a2e,#0f3460);min-height:100vh;display:grid;place-items:center;color:#fff;text-align:center}</style>'
            . '<div><div style="font-size:4rem">🔒</div><h1>Site Unavailable</h1><p>This website is currently offline.</p></div>';
    }

    private function comingSoon(): string
    {
        return '<!doctype html><meta charset="utf-8"><title>Coming Soon | KF Digitals</title>'
            . '<style>body{font-family:Inter,system-ui,sans-serif;background:linear-gradient(135deg,#1a1a2e,#0f3460);min-height:100vh;display:grid;place-items:center;color:#fff;text-align:center}</style>'
            . '<div><div style="font-size:4rem">🚀</div><h1>Coming Soon</h1><p>This website is being built with KF Digitals. Check back soon!</p></div>';
    }

    private function errorPage(): string
    {
        $file = FCPATH . 'error/404.html';
        return is_file($file) ? file_get_contents($file) : '<h1>404</h1>';
    }
}
