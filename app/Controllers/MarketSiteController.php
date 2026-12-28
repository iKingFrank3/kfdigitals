<?php

namespace App\Controllers;

use App\Services\Growth\HostRegistry;
use App\Services\GrowthFlags;
use App\Templates\Manifest;

/**
 * KF-owned market asset hosts — {label}.kfdigitals.com where the label is
 * claimed in host_claims by a market asset.
 *
 * Dispatch contract (Phase 3):
 *   - host_claims is the ONLY authority for what a first label means
 *   - market-asset labels render here; everything else (customer usernames,
 *     unclaimed labels) delegates verbatim to the legacy SiteController
 *     subdomain path — customer sites can never leak through asset logic
 *     and vice versa
 *   - unknown/unclaimed labels therefore 404 exactly as before
 *   - assets render ONLY when status='published' AND the growth.assets
 *     flag is enabled; draft/paused/retired assets serve a truthful
 *     neutral fallback — never stale content, never another tenant
 *   - canonical URLs derive from the registered host label + configured
 *     root domain — never from uncontrolled forwarded headers
 *   - previews are HMAC-signed, always noindex, and render draft content
 *
 * There are NO customer sessions, cookies, booking handlers or legacy
 * user rendering on this path — the asset is not a fake user.
 */
class MarketSiteController extends BaseController
{
    /** Subdomain entry: routes ALL non-reserved subdomain traffic here. */
    public function subdomainDispatch(string $pagePath = '')
    {
        $root  = env('infra.rootDomain') ?: 'kfdigitals.com';
        $label = HostRegistry::labelFromHost((string) ($_SERVER['HTTP_HOST'] ?? ''), $root);

        if ($label !== null) {
            $claim = (new HostRegistry())->resolveWithAsset($label);
            if ($claim && $claim['claim_type'] === 'market_asset' && ! empty($claim['asset'])) {
                return $this->serveAsset($claim['asset'], $label, $pagePath);
            }
        }

        // Not a market-asset host — the legacy customer/username path
        // handles it byte-for-byte as before.
        $legacy = new SiteController();
        $legacy->initController($this->request, $this->response, $this->logger);
        return $legacy->subdomainSite($pagePath);
    }

    // --------------------------------------------------------- rendering --

    private function serveAsset(array $asset, string $label, string $pagePath)
    {
        // Machine endpoints resolve identically regardless of publish state
        // only for published assets — otherwise they must not exist either.
        $live = $this->isPubliclyVisible($asset);

        // Request-time lease resolution (P7): the lease's own term bounds
        // decide — never a cron-maintained flag. An expired/suspended lease
        // simply does not resolve here even if its row was never swept.
        $lease = null;
        if ($live && GrowthFlags::enabled('growth.leasing')) {
            $lease = (new \App\Services\Growth\LeaseService())->currentForAsset((int) $asset['id']);
        }
        $redirectActive = $lease !== null
            && $lease['mode'] === 'redirect'
            && empty($lease['redirect_blocked']);

        if ($pagePath === 'robots.txt') {
            return $this->assetRobots($label, $live && ! $redirectActive);
        }
        if ($pagePath === 'sitemap.xml') {
            return $live && ! $redirectActive
                ? $this->assetSitemap($asset, $label)
                : $this->response->setStatusCode(404)->setBody('Not found');
        }

        // Signed staff preview — noindex always, renders the DRAFT copy.
        if (preg_match('#^_preview/([a-f0-9]{64})$#', $pagePath, $m)) {
            return $this->servePreview($asset, $label, $m[1]);
        }

        if (! $live) {
            return $this->neutralFallback($asset);
        }

        // Verified temporary redirect: ROOT path only (contract: root safe
        // mapping unless deeper mapping is explicitly approved). GET/HEAD
        // only, no query forwarding. All other paths and any unverified/
        // expired redirect fall back to truthful neutral with NO intake.
        if ($lease !== null && $lease['mode'] === 'redirect') {
            if ($redirectActive && $pagePath === '') {
                $target = \App\Services\Growth\LeaseService::redirectTarget($lease);
                if ($target !== null && in_array(strtoupper((string) $this->request->getMethod()), ['GET', 'HEAD'], true)) {
                    $this->trackFunnel($asset, 'visit', '/', 'redirect', (int) $lease['id']);
                    return $this->response
                        ->setStatusCode(302)
                        ->setHeader('Location', $target)
                        ->setHeader('Cache-Control', 'no-cache, must-revalidate, max-age=0')
                        ->setHeader('X-Robots-Tag', 'noindex, nofollow')
                        ->setBody('');
                }
            }
            return $this->neutralFallback($asset);
        }

        $content = json_decode((string) ($asset['neutral_content'] ?? ''), true);
        if (! is_array($content) || $content === []) {
            // A published asset without content is a data bug — fail to the
            // truthful fallback rather than rendering a hollow shell.
            log_message('error', 'Market asset ' . $asset['id'] . ' published with empty content');
            return $this->neutralFallback($asset);
        }

        // First-party funnel: visits are tracked server-side with the
        // serving mode the request actually got — never client pixels.
        $mode = $lease !== null && $lease['mode'] === 'branded' ? 'overlay' : 'neutral';
        $this->trackFunnel($asset, 'visit', '/' . $pagePath, $mode, $lease ? (int) $lease['id'] : null);

        return $this->renderAssetPage($asset, $label, $content, $pagePath, 'live', $lease);
    }

    /** Published + flag on = publicly visible. Everything else falls back. */
    private function isPubliclyVisible(array $asset): bool
    {
        return ($asset['status'] ?? '') === 'published'
            && GrowthFlags::enabled('growth.assets');
    }

    private function renderAssetPage(array $asset, string $label, array $content, string $pagePath, string $mode, ?array $lease = null)
    {
        $slug = $this->templateSlug((int) $asset['template_id']);
        if ($slug === null || ! Manifest::exists($slug)) {
            log_message('error', 'Market asset ' . $asset['id'] . ' template missing engine manifest');
            return $this->response->setStatusCode(500)->setBody($this->errorPage());
        }

        $manifest  = Manifest::load($slug);
        $canonical = $this->canonicalOrigin($label) . '/' . ($pagePath !== '' ? $pagePath : '');

        try {
            $body = (new \App\Services\TemplateRenderer())->render(
                $slug, $content, $mode, $pagePath,
                [
                    'base_url'      => '',
                    'features'      => ['blog' => false, 'shop' => false, 'booking' => false, 'chat' => false, 'badge' => false],
                    'canonical_url' => $canonical,
                    'site_origin'   => $this->canonicalOrigin($label),
                    'username'      => '',
                    'badge'         => false,
                    'chat'          => [],
                    'booking'       => [],
                ]
            );
        } catch (\Throwable $e) {
            log_message('error', 'Market asset render failed: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setBody($this->errorPage());
        }

        // Branded lease overlay (P7): whitelisted provider fields rendered
        // over the neutral template — the overlay is already sanitized at
        // write time; render treats it as text, never markup.
        $overlay = null;
        if ($lease !== null && $lease['mode'] === 'branded' && ! empty($lease['overlay_content'])) {
            $overlay = json_decode((string) $lease['overlay_content'], true) ?: null;
        }
        if ($overlay !== null && preg_match('/<\/body>/i', $body)) {
            $body = preg_replace('/<\/body>/i', $this->brandedBanner($overlay) . '</body>', $body, 1);
        }

        // Consumer intake form — live pages only, never previews, and only
        // when consumer-lead capture is flag-enabled for this deployment.
        // Redirect-mode leases never reach here (handled upstream).
        if ($mode === 'live' && GrowthFlags::enabled('growth.consumer_leads')) {
            $form = $this->intakeForm($asset, $lease);
            if ($form !== '' && preg_match('/<\/body>/i', $body)) {
                $body = preg_replace('/<\/body>/i', $form . '</body>', $body, 1);
            }
        }

        // Truthful operator disclosure — the asset is KF-operated, never a
        // fake local business. Under a branded lease the named provider is
        // disclosed as the service provider, not as the site owner.
        $disclosureText = 'Operated by KF Digitals — a market availability service. Not itself a provider of the services described.';
        if ($overlay !== null && ! empty($overlay['provider_name'])) {
            $disclosureText = 'Operated by KF Digitals under a fixed-term agreement with '
                . htmlspecialchars((string) $overlay['provider_name'], ENT_QUOTES, 'UTF-8')
                . ', the named service provider for this market.';
        }
        $disclosure = '<div style="text-align:center;padding:14px 16px;font:12px/1.4 Inter,system-ui,sans-serif;color:#64748b;border-top:1px solid #e2e8f0;">' . $disclosureText . '</div>';
        $body = str_ends_with(trim($body), '</html>')
            ? preg_replace('/<\/body>/i', $disclosure . '</body>', $body, 1)
            : $body . $disclosure;

        $status = Manifest::resolvePage($manifest, $pagePath) === null ? 404 : 200;

        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'no-cache, must-revalidate, max-age=0')
            ->setBody($body);
    }

    // ---------------------------------------------------------- preview --

    /**
     * Staff preview: GET /_preview/{hmac}. The token is
     * sha256(assetId + draft-hash + app key) — unguessable, invalidates
     * automatically when the draft changes, and is never indexed.
     */
    private function servePreview(array $asset, string $label, string $token)
    {
        if (! hash_equals(self::previewToken($asset), $token)) {
            return $this->response->setStatusCode(404)->setBody($this->errorPage());
        }
        $draft = json_decode((string) ($asset['neutral_draft'] ?? ''), true);
        if (! is_array($draft)) {
            $draft = [];
        }

        $response = $this->renderAssetPage($asset, $label, $draft, '', 'preview');
        return $response
            ->setHeader('X-Robots-Tag', 'noindex, nofollow')
            ->setHeader('Referrer-Policy', 'no-referrer');
    }

    /** Preview token for the asset's CURRENT draft — staff UI shows it. */
    public static function previewToken(array $asset): string
    {
        $key = env('encryption.key') ?: 'kfd-preview-' . (env('app.baseURL') ?: 'local');
        return hash_hmac('sha256', 'asset-preview:' . (int) $asset['id'] . ':' . (string) $asset['neutral_draft'], $key);
    }

    // -------------------------------------------------------- seo files --

    private function assetRobots(string $label, bool $live)
    {
        if (! $live) {
            // Non-public hosts disallow everything — no pretend sitemap.
            return $this->response
                ->setContentType('text/plain', 'utf-8')
                ->setBody("User-agent: *\nDisallow: /\n");
        }
        return $this->response
            ->setContentType('text/plain', 'utf-8')
            ->setBody(\App\Services\SitemapBuilder::robots($this->canonicalOrigin($label) . '/sitemap.xml'));
    }

    private function assetSitemap(array $asset, string $label)
    {
        $slug = $this->templateSlug((int) $asset['template_id']);
        if ($slug === null || ! Manifest::exists($slug)) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }
        $content  = json_decode((string) ($asset['neutral_content'] ?? ''), true) ?: [];
        $manifest = Manifest::load($slug);
        $urls     = \App\Services\SitemapBuilder::urls($manifest, $content, $this->canonicalOrigin($label));

        return $this->response
            ->setContentType('application/xml', 'utf-8')
            ->setBody(\App\Services\SitemapBuilder::xml($urls));
    }

    // --------------------------------------------------------- fallback --

    /**
     * Truthful neutral fallback — used for draft/paused/retired assets and
     * as the lease-expiry safe state. Names no provider, implies nothing,
     * and never renders stale tenant content.
     */
    private function neutralFallback(array $asset)
    {
        $name = htmlspecialchars((string) ($asset['name'] ?? 'This service'), ENT_QUOTES, 'UTF-8');
        $body = '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="robots" content="noindex,nofollow">'
            . '<title>' . $name . ' | KF Digitals</title>'
            . '<style>body{font-family:Inter,system-ui,sans-serif;background:#f8fafc;min-height:100vh;display:grid;place-items:center;color:#0f172a;margin:0}'
            . '.card{max-width:560px;padding:48px 32px;text-align:center;background:#fff;border:1px solid #e2e8f0;border-radius:16px;margin:24px}'
            . 'h1{font-size:1.5rem;margin:0 0 12px}p{color:#475569;line-height:1.6;margin:0 0 8px}.small{font-size:.8rem;color:#94a3b8;margin-top:24px}</style></head>'
            . '<body><div class="card"><h1>' . $name . '</h1>'
            . '<p>This availability page is temporarily offline while we verify local service providers in this area.</p>'
            . '<p>Please check back soon.</p>'
            . '<p class="small">Operated by KF Digitals — a market availability service.</p>'
            . '</div></body></html>';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('X-Robots-Tag', 'noindex, nofollow')
            ->setHeader('Cache-Control', 'no-cache, must-revalidate, max-age=0')
            ->setBody($body);
    }

    // ---------------------------------------------------------- helpers --

    /**
     * Server-rendered consumer intake form (P5). Inline-styled so it is
     * independent of theme CSS. Copy is honest: KF is a referral marketplace,
     * does not perform the service, and promises no availability. The
     * 'website' field is the honeypot — invisible to humans.
     */
    /** Whitelisted branded overlay banner — text only, sanitized upstream. */
    private function brandedBanner(array $overlay): string
    {
        $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        $accent = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($overlay['accent_color'] ?? ''))
            ? (string) $overlay['accent_color'] : '#1e3a8a';
        $html = '<div style="background:' . $accent . ';color:#fff;padding:22px 20px;text-align:center;font-family:Inter,system-ui,sans-serif;">'
            . '<div style="max-width:640px;margin:0 auto;">';
        if (! empty($overlay['provider_name'])) {
            $html .= '<div style="font-size:20px;font-weight:700;">' . $e((string) $overlay['provider_name']) . '</div>';
        }
        if (! empty($overlay['tagline'])) {
            $html .= '<div style="font-size:14px;margin-top:4px;opacity:.92;">' . $e((string) $overlay['tagline']) . '</div>';
        }
        if (! empty($overlay['service_area'])) {
            $html .= '<div style="font-size:12.5px;margin-top:8px;opacity:.85;">Serving ' . $e((string) $overlay['service_area']) . '</div>';
        }
        $bits = [];
        if (! empty($overlay['public_phone'])) {
            $bits[] = $e((string) $overlay['public_phone']);
        }
        if (! empty($overlay['public_email'])) {
            $bits[] = $e((string) $overlay['public_email']);
        }
        if ($bits !== []) {
            $html .= '<div style="font-size:13px;margin-top:8px;">' . implode(' · ', $bits) . '</div>';
        }
        return $html . '</div></div>';
    }

    private function intakeForm(array $asset, ?array $lease = null): string
    {
        $db     = \Config\Database::connect();
        $market = $db->table('markets')->where('id', (int) $asset['market_id'])->get()->getRowArray();
        if (! $market) {
            return '';
        }
        $serviceName = htmlspecialchars((string) ($market['service_name'] ?? 'this service'), ENT_QUOTES, 'UTF-8');
        $serviceKey  = htmlspecialchars((string) ($market['service_key'] ?? ''), ENT_QUOTES, 'UTF-8');
        $cityName    = htmlspecialchars((string) ($market['city'] ?? ''), ENT_QUOTES, 'UTF-8');
        $stateCode   = htmlspecialchars((string) ($market['state_code'] ?? ''), ENT_QUOTES, 'UTF-8');
        $e           = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

        $in  = 'width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px;box-sizing:border-box;';
        $lbl = 'display:block;font-size:13px;font-weight:600;color:#334155;margin:0 0 4px;';

        // Branded lease: consent names the sole named provider — never a
        // generic "matched provider" claim that would misroute the lead.
        $branded = $lease !== null && $lease['mode'] === 'branded';
        $providerName = '';
        if ($branded) {
            $providerName = (string) ($db->table('provider_profiles')
                ->select('business_name')->where('id', (int) $lease['provider_id'])
                ->get()->getRow('business_name') ?? '');
            if ($providerName === '') {
                $providerName = 'the named service provider';
            }
        }
        $intro = $branded
            ? 'This request goes directly to ' . $e($providerName) . ', the named provider for this market, via KF Digitals. '
              . 'KF Digitals does not itself perform this service and cannot guarantee availability.'
            : 'KF Digitals matches your request with a locally available, verified provider. '
              . 'KF Digitals does not itself perform this service and cannot guarantee availability — if no verified provider is available yet, '
              . 'you can choose to join the waitlist and we will only contact you about your request.';
        $consent = $branded
            ? 'I agree to be contacted by ' . $e($providerName) . ' about my request. I understand KF Digitals operates this site under a fixed-term agreement and does not itself perform the service. *'
            : 'I agree to be contacted by a matched service provider about my request. I understand KF Digitals operates a referral marketplace and does not itself perform the service. *';

        return '<section id="ml-intake" style="max-width:640px;margin:32px auto;padding:0 16px;font-family:Inter,system-ui,sans-serif;">'
            . '<div style="background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:28px 24px;box-shadow:0 1px 3px rgba(15,23,42,.06);">'
            . '<h2 style="margin:0 0 6px;font-size:1.25rem;color:#0f172a;">Request ' . $serviceName . '</h2>'
            . '<p style="margin:0 0 18px;font-size:13px;color:#64748b;line-height:1.5;">' . $intro . '</p>'
            . '<form id="mlForm" novalidate>'
            . '<input type="hidden" name="service_key" value="' . $serviceKey . '">'
            . '<input type="hidden" name="landing_path" value="' . $e('/' . ltrim((string) ($_SERVER['REQUEST_URI'] ?? '/'), '/')) . '">'
            // Honeypot — invisible to humans, irresistible to bots.
            . '<div style="position:absolute;left:-9999px;top:-9999px;" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>'
            . '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">'
            . '<div><label style="' . $lbl . '" for="mlCity">City *</label><input style="' . $in . '" id="mlCity" name="city" required maxlength="120" value="' . $cityName . '"></div>'
            . '<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">'
            . '<div><label style="' . $lbl . '" for="mlState">State *</label><input style="' . $in . '" id="mlState" name="state_code" required maxlength="2" value="' . $stateCode . '"></div>'
            . '<div><label style="' . $lbl . '" for="mlZip">ZIP *</label><input style="' . $in . '" id="mlZip" name="postal_code" required maxlength="12" inputmode="numeric"></div>'
            . '</div></div>'
            . '<div style="margin-bottom:12px;"><label style="' . $lbl . '" for="mlUrgency">When do you need this?</label>'
            . '<select style="' . $in . '" id="mlUrgency" name="urgency">'
            . '<option value="asap">As soon as possible</option><option value="week">Within a week</option>'
            . '<option value="month">Within a month</option><option value="flexible" selected>Flexible</option>'
            . '</select></div>'
            . '<div style="margin-bottom:12px;"><label style="' . $lbl . '" for="mlScope">What do you need done? (public summary)</label>'
            . '<input style="' . $in . '" id="mlScope" name="public_scope" maxlength="255" placeholder="e.g. Weekly residential cleaning for a 2,000 sq ft home"></div>'
            . '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">'
            . '<div><label style="' . $lbl . '" for="mlName">Your name *</label><input style="' . $in . '" id="mlName" name="name" required maxlength="190" autocomplete="name"></div>'
            . '<div><label style="' . $lbl . '" for="mlPhone">Phone *</label><input style="' . $in . '" id="mlPhone" name="phone" required maxlength="40" autocomplete="tel" inputmode="tel"></div>'
            . '</div>'
            . '<div style="margin-bottom:12px;"><label style="' . $lbl . '" for="mlEmail">Email *</label><input style="' . $in . '" id="mlEmail" type="email" name="email" required maxlength="190" autocomplete="email"></div>'
            . '<label style="display:flex;gap:8px;align-items:flex-start;font-size:12.5px;color:#475569;line-height:1.5;margin:14px 0;cursor:pointer;">'
            . '<input type="checkbox" name="consent" value="1" required style="margin-top:3px;">'
            . '<span>' . $consent . '</span>'
            . '</label>'
            . '<button type="submit" id="mlSubmit" style="width:100%;background:#2563eb;color:#fff;border:0;border-radius:10px;padding:12px;font-size:15px;font-weight:600;cursor:pointer;">Request a match</button>'
            . '<p id="mlMsg" role="status" style="display:none;margin:12px 0 0;font-size:13px;line-height:1.5;"></p>'
            . '</form></div></section>'
            . '<script>(function(){var f=document.getElementById("mlForm");if(!f)return;'
            . 'f.addEventListener("submit",function(ev){ev.preventDefault();'
            . 'var msg=document.getElementById("mlMsg"),btn=document.getElementById("mlSubmit");'
            . 'btn.disabled=true;btn.textContent="Sending…";'
            . 'fetch("/lead-intake",{method:"POST",body:new FormData(f),headers:{"X-Requested-With":"XMLHttpRequest"}})'
            . '.then(function(r){return r.json().then(function(d){return{ok:r.ok,d:d};});})'
            . '.then(function(x){msg.style.display="block";'
            . 'if(x.d&&x.d.success){msg.style.color="#15803d";msg.textContent=x.d.message+(x.d.waitlist?" You are on the waitlist — we will only contact you about your request.":"");'
            . 'if(x.d.withdraw){msg.innerHTML+=" <a href=\\""+x.d.withdraw+"\\" style=\\"color:#2563eb;font-size:12px;\\">withdraw this request</a>";}'
            . 'f.reset();}else{msg.style.color="#b91c1c";msg.textContent=(x.d&&x.d.message)||"Something went wrong — please try again.";}'
            . 'btn.disabled=false;btn.textContent="Request a match";})'
            . '.catch(function(){msg.style.display="block";msg.style.color="#b91c1c";msg.textContent="Network error — please try again.";btn.disabled=false;btn.textContent="Request a match";});'
            . '});})();</script>';
    }

    /** Canonical origin built from the REGISTERED label + configured root
     *  domain — never from Host/X-Forwarded-* request data. */
    private function canonicalOrigin(string $label): string
    {
        $root = env('infra.rootDomain') ?: 'kfdigitals.com';
        return 'https://' . $label . '.' . $root;
    }

    private function templateSlug(int $templateId): ?string
    {
        static $cache = [];
        if (! array_key_exists($templateId, $cache)) {
            $row = \Config\Database::connect()->table('templates')
                ->select('slug')->where('id', $templateId)->get()->getRowArray();
            $cache[$templateId] = $row['slug'] ?? null;
        }
        return $cache[$templateId];
    }

    private function errorPage(): string
    {
        $file = FCPATH . 'error/404.html';
        return is_file($file) ? file_get_contents($file) : '<h1>404</h1>';
    }

    // ------------------------------------------------- funnel tracking --

    /**
     * Server-side funnel write. Failures are swallowed — analytics must
     * never break a real visitor's page serve.
     */
    private function trackFunnel(array $asset, string $stage, string $pagePath, string $servingMode, ?int $leaseId): void
    {
        if (! GrowthFlags::enabled('growth.cro')) {
            return;
        }
        try {
            $target = \Config\Database::connect()->table('seo_targets')
                ->where('asset_id', (int) $asset['id'])->get()->getRowArray();
            if (! $target) {
                return;
            }
            (new \App\Services\Growth\FunnelService())->track(
                (int) $target['id'],
                $stage,
                $pagePath,
                $servingMode,
                $leaseId,
                \App\Services\Growth\FunnelService::sessionKey(
                    (string) $this->request->getIPAddress(),
                    (string) $this->request->getUserAgent()
                )
            );
        } catch (\Throwable $e) {
            log_message('warning', 'funnel track failed: ' . $e->getMessage());
        }
    }

    /**
     * Client beacon for stages only a browser can observe
     * (cta_interaction, form_start). Whitelisted stages only — lead
     * transitions are authoritative server-side, never client-asserted.
     * Resolves the target from the host, same as any serve.
     */
    public function funnelEvent()
    {
        if (! GrowthFlags::enabled('growth.cro')) {
            return $this->response->setStatusCode(404)->setBody('');
        }
        $root  = env('infra.rootDomain') ?: 'kfdigitals.com';
        $label = HostRegistry::labelFromHost((string) ($_SERVER['HTTP_HOST'] ?? ''), $root);
        $stage = (string) ($this->request->getPost('stage') ?? '');
        $path  = (string) ($this->request->getPost('path') ?? '/');
        if ($label === null || ! in_array($stage, ['cta_interaction', 'form_start'], true)) {
            return $this->response->setStatusCode(204)->setBody('');
        }
        $claim = (new HostRegistry())->resolveWithAsset($label);
        if (! $claim || $claim['claim_type'] !== 'market_asset' || empty($claim['asset'])) {
            return $this->response->setStatusCode(204)->setBody('');
        }
        $asset = $claim['asset'];
        $lease = GrowthFlags::enabled('growth.leasing')
            ? (new \App\Services\Growth\LeaseService())->currentForAsset((int) $asset['id']) : null;
        $mode  = $lease === null ? 'neutral' : ($lease['mode'] === 'redirect' ? 'redirect' : 'overlay');
        $this->trackFunnel($asset, $stage, $path, $mode, $lease ? (int) $lease['id'] : null);
        return $this->response->setStatusCode(204)->setBody('');
    }
}
