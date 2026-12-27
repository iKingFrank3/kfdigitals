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

        if ($pagePath === 'robots.txt') {
            return $this->assetRobots($label, $live);
        }
        if ($pagePath === 'sitemap.xml') {
            return $live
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

        $content = json_decode((string) ($asset['neutral_content'] ?? ''), true);
        if (! is_array($content) || $content === []) {
            // A published asset without content is a data bug — fail to the
            // truthful fallback rather than rendering a hollow shell.
            log_message('error', 'Market asset ' . $asset['id'] . ' published with empty content');
            return $this->neutralFallback($asset);
        }

        return $this->renderAssetPage($asset, $label, $content, $pagePath, 'live');
    }

    /** Published + flag on = publicly visible. Everything else falls back. */
    private function isPubliclyVisible(array $asset): bool
    {
        return ($asset['status'] ?? '') === 'published'
            && GrowthFlags::enabled('growth.assets');
    }

    private function renderAssetPage(array $asset, string $label, array $content, string $pagePath, string $mode)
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

        // Truthful operator disclosure — the asset is KF-operated, never a
        // fake local business. Small footer line, no fake badges.
        $disclosure = '<div style="text-align:center;padding:14px 16px;font:12px/1.4 Inter,system-ui,sans-serif;color:#64748b;border-top:1px solid #e2e8f0;">Operated by KF Digitals — a market availability service. Not itself a provider of the services described.</div>';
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
}
