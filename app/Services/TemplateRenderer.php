<?php

namespace App\Services;

use App\Templates\Manifest;
use App\Templates\Schema;
use App\Templates\Section;

/**
 * THE template render path — used by the gallery frame, the builder
 * preview (full render + in-place swaps), SiteController (live sites)
 * and the dashboard preview. One code path, one schema.
 *
 *   render(slug, content, mode: 'preview'|'live', page, opts)
 *   renderInner(slug, content, page, opts)   → body markup only,
 *        for the builder's postMessage swap.
 *
 * Content rules (plan):
 *   - Presets are copied into drafts at creation, so $content here is
 *     already merged; the renderer only needs preview-only extras.
 *   - Reviews are the exception: with no user items, PREVIEW shows the
 *     manifest's '_examples' labelled "Example"; LIVE renders nothing.
 *   - On live sites a section with no content hides itself.
 */
class TemplateRenderer
{
    private const SECTIONS_DIR = APPPATH . 'Templates/Sections/';

    /**
     * Render a full HTML document.
     *
     * @param string $slug    template slug (Themes/{slug})
     * @param array  $content content v2 (presets already merged)
     * @param string $mode    'preview' | 'live'
     * @param string $page    page slug ('' = home; 'services/{x}' resolved)
     * @param array  $opts    {
     *     page_params: array, base_url: string, plan: string,
     *     features: array|null, username: string, badge: bool,
     *     preview_iframe: bool (adds the postMessage listener)
     * }
     */
    public function render(string $slug, array $content, string $mode = 'preview', string $page = '', array $opts = []): string
    {
        $manifest = Manifest::load($slug);
        $ctx      = $this->context($manifest, $content, $mode, $page, $opts);

        if ($ctx === null) {
            return $this->notFoundDoc($manifest);
        }

        $inner = $this->renderPage($ctx);
        return $this->document($ctx, $inner);
    }

    /** Body-only markup for the builder's in-place preview swap. */
    public function renderInner(string $slug, array $content, string $page = '', array $opts = []): string
    {
        return $this->renderParts($slug, $content, $page, $opts)['main'];
    }

    /**
     * Parts for the builder's in-place swap: the whole chrome, not just
     * <main>, so edits to brand/palette visibly update nav + footer + the
     * body-level --c-* vars. The message listener applies each piece.
     * @return array{main:string,nav:string,footer:string,style:string}
     */
    public function renderParts(string $slug, array $content, string $page = '', array $opts = []): array
    {
        $manifest = Manifest::load($slug);
        $ctx = $this->context($manifest, $content, 'preview', $page, $opts + ['preview_iframe' => true]);
        if ($ctx === null) {
            return [
                'main' => '<div class="t-wrap" style="padding:4rem;text-align:center"><h1>Page not found</h1></div>',
                'nav' => '', 'footer' => '', 'style' => '',
            ];
        }
        return [
            'main'   => $this->renderPage($ctx),
            'nav'    => $this->renderNav($ctx),
            'footer' => $this->renderFooter($ctx),
            'style'  => $this->bodyVars($ctx),
        ];
    }

    // ------------------------------------------------------------ context --

    private function context(array $manifest, array $content, string $mode, string $page, array $opts): ?array
    {
        $resolved = Manifest::resolvePage($manifest, $page);
        if ($resolved === null) {
            return null;
        }
        [$pageSlug, $params] = $resolved;
        $params = array_merge($params, (array) ($opts['page_params'] ?? []));

        $isPreview = $mode === 'preview';
        // demo=true only for the /templates/{slug}/frame showcase — draft
        // previews and the portal editor render the owner's content and
        // get NO example content injected and empty sections hidden.
        $isDemo    = $isPreview && ($opts['demo'] ?? false);
        $content   = $this->withPreviewExtras($manifest, $content, $isDemo);

        $palette = Manifest::palette($manifest, $content['brand']['palette'] ?? null);
        $base    = (string) ($opts['base_url'] ?? '');
        $features = $opts['features'] ?? [
            'blog' => true, 'shop' => true, 'booking' => true, 'chat' => true,
            'lead_alerts' => false, 'reviews_widget' => false,
            'business_email' => false, 'priority_support' => false,
            'lead_inbox' => true, 'badge' => false, 'plan' => 'pro',
        ];

        $previewIframe = (bool) ($opts['preview_iframe'] ?? $isPreview);
        $urlFor = static function (string $slugP) use ($base, $previewIframe): string {
            if ($previewIframe) {
                return '?page=' . rawurlencode($slugP);
            }
            return $base === '' ? '/' . ltrim($slugP, '/') : rtrim($base, '/') . '/' . ltrim($slugP, '/');
        };

        // Section keys per page — used to resolve user-entered CTA URLs:
        // '/{pageSlug}' goes through $urlFor (?page= in preview, rooted
        // live), and '#key' pointing at a section on another page hops to
        // that page + anchor. Same-page anchors and non-manifest URLs pass
        // through untouched.
        $pageSections = [];
        foreach ((array) ($manifest['pages'] ?? []) as $pSlug => $pDef) {
            $keys = [];
            foreach ((array) ($pDef['sections'] ?? []) as $entry) {
                $k = is_array($entry) ? (string) ($entry['section'] ?? '') : (string) $entry;
                if ($k !== '') {
                    $keys[] = $k;
                }
            }
            $pageSections[(string) $pSlug] = $keys;
        }
        Section::setLinkResolver(static function (string $url) use ($urlFor, $pageSections, $pageSlug): string {
            [$path, $frag] = array_pad(explode('#', $url, 2), 2, '');
            $target = trim($path, '/');
            // '/{pageSlug}' (or '/{pageSlug}#anchor') → that page's URL.
            if ($target !== '' && array_key_exists($target, $pageSections) && ! str_contains($target, '{')) {
                return $urlFor($target) . ($frag !== '' ? '#' . $frag : '');
            }
            // '#key' not on this page but declared on another → hop pages.
            if ($path === '' && $frag !== '' && ! in_array($frag, $pageSections[$pageSlug] ?? [], true)) {
                foreach ($pageSections as $pSlug => $keys) {
                    if (in_array($frag, $keys, true)) {
                        return $urlFor($pSlug) . '#' . $frag;
                    }
                }
            }
            return $url;
        });

        // Book-labelled CTAs: modal when booking is on (or preview, which
        // always renders it), #contact fallback when the plan lacks it.
        Section::setBooking(! empty($features['booking']) || $isPreview);

        return [
            'manifest'   => $manifest,
            'c'          => $content,
            'preview'    => $isPreview,
            'demo'       => $isDemo,
            'page'       => $pageSlug,
            'page_def'   => $manifest['pages'][$pageSlug] ?? [],
            'params'     => $params,
            'palette'    => $palette,
            'features'   => $features,
            'url'        => $urlFor,
            'preview_iframe' => $previewIframe,
            'badge'      => (bool) ($opts['badge'] ?? ($features['badge'] ?? false)),
            'noindex'    => (bool) ($opts['noindex'] ?? false),
            // Public URL facts SiteController knows (live only): canonical
            // link + og:url use the first; og:image/json-ld urls need the origin.
            'canonical_url' => (string) ($opts['canonical_url'] ?? ''),
            'site_origin'   => rtrim((string) ($opts['site_origin'] ?? ''), '/'),
            'username'   => (string) ($opts['username'] ?? ''),
            'chat'       => is_array($opts['chat'] ?? null) ? $opts['chat'] : [],
            'booking'    => is_array($opts['booking'] ?? null) ? $opts['booking'] : [],
            // P8.7 static export: emit only portable markup — the backend
            // script tail (chat loader, /api booking fetches) is swapped
            // for a minimal nav-toggle script.
            'static_export' => (bool) ($opts['static_export'] ?? false),
        ];
    }

    /**
     * Demo-only content extras: example reviews stand in when the buyer
     * hasn't added any (labelled "Example"), and example posts/products
     * fill blog/shop. Only on the template showcase frame — never on
     * draft previews, portal previews, or live.
     */
    private function withPreviewExtras(array $manifest, array $content, bool $isDemo): array
    {
        if (! $isDemo) {
            return $content;
        }
        if (empty($content['reviews']['items'])) {
            $examples = Manifest::exampleReviews($manifest['slug'] ?? '');
            if ($examples) {
                $content['reviews']['items'] = $examples;
                $content['reviews']['_examples'] = true;
            }
        }
        return $content;
    }

    // ------------------------------------------------------------- render --

    /** Section keys that rendered non-empty on this pass — nav/footer
     *  anchors filter against it so menu links never point at hidden
     *  (empty) sections. Reset every renderPage() call. */
    private array $renderedKeys = [];

    private function renderPage(array $ctx): string
    {
        $html = $this->pageBanner($ctx);
        $this->renderedKeys = [];
        foreach ($this->orderedSections($ctx) as $i => $entry) {
            $key     = is_array($entry) ? ($entry['section'] ?? '') : $entry;
            $variant = is_array($entry) ? ($entry['variant'] ?? null) : null;
            if ($key === '') {
                continue;
            }
            $sectionHtml = $this->renderSection($ctx, $key, $i, $variant);
            if ($sectionHtml !== '') {
                $this->renderedKeys[] = $key;
            }
            $html .= $sectionHtml;
        }
        return $html;
    }

    /**
     * Section entries for the page after customer layout overrides
     * (content['layout']['pages'][page]['order'|'hidden']). Anything that
     * doesn't map 1:1 onto the manifest's declared sections falls back to
     * manifest order — overrides can hide/reorder but never inject.
     */
    private function orderedSections(array $ctx): array
    {
        $entries = $ctx['page_def']['sections'] ?? [];
        $over    = $ctx['c']['layout']['pages'][$ctx['page']] ?? null;
        if (! is_array($over)) {
            return $entries;
        }

        $hidden = $over['hidden'] ?? [];
        if (is_array($hidden) && $hidden !== []) {
            $hiddenMap = array_flip(array_map('strval', $hidden));
            $entries = array_values(array_filter(
                $entries,
                static fn ($e) => ! isset($hiddenMap[is_array($e) ? ($e['section'] ?? '') : $e])
            ));
        }

        $order = $over['order'] ?? [];
        if (is_array($order) && $order !== [] && $entries !== []) {
            $byKey = [];
            foreach ($entries as $e) {
                $k = is_array($e) ? ($e['section'] ?? '') : $e;
                if ($k !== '') {
                    $byKey[$k] = $e;
                }
            }
            $reordered = [];
            foreach ($order as $k) {
                if (isset($byKey[$k])) {
                    $reordered[] = $byKey[$k];
                    unset($byKey[$k]);
                }
            }
            // Anything left over (hidden section or entry not covered by
            // 'order') keeps its relative position at the end.
            $entries = array_merge($reordered, array_values($byKey));
        }
        return $entries;
    }

    /**
     * Automatic title banner on non-home pages (page.banner !== false).
     * The banner owns the page's single H1. Chain: per-page seo h1 override
     * → the service title on detail pages (bare "Service" tells Google
     * nothing) → the manifest page title.
     */
    private function pageBanner(array $ctx): string
    {
        $def = $ctx['page_def'];
        if ($ctx['page'] === '' || ($def['banner'] ?? true) === false) {
            return '';
        }
        $custom = trim((string) ($ctx['c']['seo']['pages'][$ctx['page']]['h1'] ?? ''));
        if ($custom !== '') {
            $title = $custom;
        } elseif (($svc = $this->serviceParam($ctx)) !== null) {
            $title = $svc;
        } else {
            $title = $def['title'] ?? ucfirst($ctx['page']);
        }
        $home  = $ctx['url']('');
        return '<div data-section="banner"><section class="t-banner t-wrap">'
            . '<nav class="t-crumbs"><a href="' . esc($home) . '">Home</a> / ' . esc($title) . '</nav>'
            . '<h1>' . esc($title) . '</h1></section></div>';
    }

    /** Service title resolved from the {service} page param, or null. */
    private function serviceParam(array $ctx): ?string
    {
        $param = (string) ($ctx['params']['service'] ?? '');
        if ($param === '') {
            return null;
        }
        foreach ((array) ($ctx['c']['services']['items'] ?? []) as $it) {
            if (is_array($it) && Section::slugify((string) ($it['title'] ?? '')) === $param) {
                $t = trim((string) ($it['title'] ?? ''));
                return $t !== '' ? $t : null;
            }
        }
        return null;
    }

    /**
     * <title> chain: per-page seo override → site title (home) → service
     * detail "{service} in {city} — {biz}" → home "{service} in {city} —
     * {biz}" when inferable → "{page title} — {biz}". Never keywords,
     * never template fiction.
     */
    private function pageTitle(array $ctx): string
    {
        $c     = $ctx['c'];
        $seo   = (array) ($c['seo'] ?? []);
        $brand = (array) ($c['brand'] ?? []);
        $biz   = trim((string) ($brand['name'] ?? '')) !== '' ? trim((string) $brand['name']) : (string) $ctx['manifest']['name'];
        $page  = $ctx['page'];

        $t = trim((string) ($seo['pages'][$page]['title'] ?? ''));
        if ($t !== '') {
            return $t;
        }
        if ($page === '' && trim((string) ($seo['title'] ?? '')) !== '') {
            return trim((string) $seo['title']);
        }
        $city = trim((string) ($brand['city'] ?? ''));
        if (($svc = $this->serviceParam($ctx)) !== null) {
            return $svc . ($city !== '' ? ' in ' . $city : '') . ' — ' . $biz;
        }
        if ($page === '') {
            $first = trim((string) ($c['services']['items'][0]['title'] ?? ''));
            if ($first !== '' && $city !== '') {
                return "{$first} in {$city} — {$biz}";
            }
            return $biz;
        }
        $pt = trim((string) ($ctx['page_def']['title'] ?? ''));
        return $pt !== '' ? "{$pt} — {$biz}" : $biz;
    }

    /** Meta description chain: per-page → site-wide default → tagline. */
    private function pageDescription(array $ctx): string
    {
        $c   = $ctx['c'];
        $seo = (array) ($c['seo'] ?? []);
        $d = trim((string) ($seo['pages'][$ctx['page']]['description'] ?? ''));
        if ($d !== '') {
            return $d;
        }
        if (trim((string) ($seo['description'] ?? '')) !== '') {
            return trim((string) $seo['description']);
        }
        return trim((string) ($c['brand']['tagline'] ?? ''));
    }

    /**
     * LocalBusiness JSON-LD from brand facts. Rules: emit only keys with
     * real customer values (never the template's fictional preset — a site
     * with no business name gets no schema at all), hours only when they
     * parse cleanly, geo never invented.
     */
    private function localBusinessSchema(array $ctx): array
    {
        $c     = $ctx['c'];
        $brand = (array) ($c['brand'] ?? []);
        $name  = trim((string) ($brand['name'] ?? ''));
        if ($name === '') {
            return [];
        }

        $out = [
            '@context' => 'https://schema.org',
            '@type'    => (string) ($ctx['manifest']['schema_type'] ?? 'LocalBusiness'),
            'name'     => $name,
        ];

        $origin = (string) ($ctx['site_origin'] ?? '');
        if ($origin !== '') {
            $out['url'] = $origin . '/';
        }
        foreach (['telephone' => 'phone', 'email' => 'email'] as $k => $bk) {
            $v = trim((string) ($brand[$bk] ?? ''));
            if ($v !== '') {
                $out[$k] = $v;
            }
        }

        // PostalAddress — only real parts, only when at least a street or city exists.
        $addr = array_filter([
            'streetAddress'   => trim((string) ($brand['address'] ?? '')),
            'addressLocality' => trim((string) ($brand['city'] ?? '')),
            'addressRegion'   => trim((string) ($brand['region'] ?? '')),
            'postalCode'      => trim((string) ($brand['postal_code'] ?? '')),
        ]);
        if ($addr !== []) {
            $out['address'] = ['@type' => 'PostalAddress'] + $addr;
        }

        // Areas served — comma list from the service-area field.
        $areas = array_values(array_filter(array_map('trim', explode(',', (string) ($brand['service_area'] ?? '')))));
        if ($areas !== []) {
            $out['areaServed'] = count($areas) === 1 ? $areas[0] : $areas;
        }

        // sameAs — social/profile URLs the customer actually gave. The
        // Instagram DM handle becomes a profile URL.
        $sameAs = array_values(array_filter([
            trim((string) ($brand['facebook'] ?? '')),
            trim((string) ($brand['google_profile'] ?? '')),
        ]));
        $ig = trim((string) ($c['contact']['instagram'] ?? ''));
        if ($ig !== '' && preg_match('/^[a-zA-Z0-9._]{1,30}$/', ltrim($ig, '@'))) {
            $sameAs[] = 'https://instagram.com/' . ltrim($ig, '@');
        }
        if ($sameAs !== []) {
            $out['sameAs'] = $sameAs;
        }

        // Images — absolute when we know the origin.
        $absUrl = static function (string $u) use ($origin): string {
            if ($u === '') {
                return '';
            }
            if (preg_match('#^https?://#i', $u)) {
                return $u;
            }
            return $origin !== '' && str_starts_with($u, '/') ? $origin . $u : '';
        };
        $img = $absUrl(trim((string) ($c['seo']['og_image'] ?? '')))
            ?: $absUrl(trim((string) ($c['hero']['image'] ?? '')));
        if ($img !== '') {
            $out['image'] = $img;
        }
        $logo = $absUrl(trim((string) ($brand['logo'] ?? '')));
        if ($logo !== '') {
            $out['logo'] = $logo;
        }

        // Hours — only cleanly-parsed patterns survive; anything else is
        // omitted rather than mangled into wrong structured data.
        $hours = $this->parseHours((string) ($brand['hours'] ?? ''));
        if ($hours !== []) {
            $out['openingHours'] = count($hours) === 1 ? $hours[0] : $hours;
        }

        // Services with prices → makesOffer entries. Numeric extraction is
        // conservative: no digits means no price claim at all.
        $offers = [];
        foreach ((array) ($c['services']['items'] ?? []) as $it) {
            if (! is_array($it)) {
                continue;
            }
            $svcName = trim((string) ($it['title'] ?? ''));
            if ($svcName === '') {
                continue;
            }
            $offer = [
                '@type' => 'Offer',
                'itemOffered' => ['@type' => 'Service', 'name' => $svcName],
            ];
            $priceStr = (string) ($it['price'] ?? '');
            if (preg_match('/(\d+(?:\.\d{1,2})?)/', $priceStr, $m)) {
                $offer['priceSpecification'] = [
                    '@type'         => 'PriceSpecification',
                    'price'         => $m[1],
                    'priceCurrency' => 'USD',
                ];
            }
            $offers[] = $offer;
        }
        if ($offers !== []) {
            $out['makesOffer'] = $offers;
        }

        return $out;
    }

    /**
     * Parse free-text hours into schema.org openingHours specs. Recognizes
     * day ranges ("Mon–Fri 8am–6pm", "Saturday 9:00-14:00") in am/pm or
     * 24h time, multiple rules split by ';' or newlines. Anything
     * unrecognized ("24/7 emergency", prose) yields [] — never guessed.
     *
     * @return string[] e.g. ["Mo-Fr 08:00-18:00"]
     */
    private function parseHours(string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            return [];
        }
        $days = ['mon' => 'Mo', 'tue' => 'Tu', 'wed' => 'We', 'thu' => 'Th', 'fri' => 'Fr', 'sat' => 'Sa', 'sun' => 'Su'];
        $out  = [];
        foreach (preg_split('/[;\n]+/', $text) ?: [] as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            // "Mon–Fri 8am–6pm" or "Mon 9:00-17:00" — day(s) then time range.
            if (! preg_match('/^([a-z]{3})(?:\s*[-–]\s*([a-z]{3}))?\s+(.+?)$/i', $part, $m)) {
                return [];
            }
            $d1 = strtolower(substr($m[1], 0, 3));
            $d2 = isset($m[2]) && $m[2] !== '' ? strtolower(substr($m[2], 0, 3)) : '';
            if (! isset($days[$d1]) || ($d2 !== '' && ! isset($days[$d2]))) {
                return [];
            }
            $timePart = trim($m[3]);
            if (! preg_match('/^(\d{1,2})(?::(\d{2}))?\s*(am|pm)?\s*[-–]\s*(\d{1,2})(?::(\d{2}))?\s*(am|pm)?$/i', $timePart, $tm)) {
                return [];
            }
            $open  = $this->to24((int) $tm[1], (int) ($tm[2] ?? 0), strtolower($tm[3] ?? ''), strtolower($tm[6] ?? ''));
            $close = $this->to24((int) $tm[4], (int) ($tm[5] ?? 0), strtolower($tm[6] ?? ''), '');
            if ($open === null || $close === null) {
                return [];
            }
            $daySpec = $d2 !== '' ? $days[$d1] . '-' . $days[$d2] : $days[$d1];
            $out[] = $daySpec . ' ' . $open . '-' . $close;
        }
        return $out;
    }

    /** 12h/24h → "HH:MM" or null when ambiguous/impossible. */
    private function to24(int $h, int $min, string $meridiem, string $endMeridiem): ?string
    {
        if ($min < 0 || $min > 59 || $h < 0 || $h > 24) {
            return null;
        }
        $mer = $meridiem !== '' ? $meridiem : $endMeridiem;
        if ($mer === 'pm' && $h < 12) {
            $h += 12;
        } elseif ($mer === 'am' && $h === 12) {
            $h = 0;
        } elseif ($mer === '' && $h > 24) {
            return null;
        }
        if ($h > 23) {
            return null;
        }
        return sprintf('%02d:%02d', $h, $min);
    }

    /**
     * Render one section: dispatch on the manifest's variant, skip
     * empty-content sections on live, and tag with data-section for the
     * builder's scroll/highlight + the drift test.
     */
    private function renderSection(array $ctx, string $key, int $i, ?string $variantOverride = null): string
    {
        $secDef  = $ctx['manifest']['sections'][$key] ?? [];
        $variant = $variantOverride ?? ($secDef['variant'] ?? 'default');
        $file    = self::SECTIONS_DIR . "{$key}/{$variant}.php";
        if (! is_file($file)) {
            $file = self::SECTIONS_DIR . "{$key}/default.php";
        }
        if (! is_file($file)) {
            log_message('error', "Template section missing: {$key}/{$variant}");
            return '';
        }

        $data = $ctx['c'][$key] ?? [];
        if (! $ctx['demo'] && ! $this->sectionHasContent($key, $data)) {
            return ''; // real content renders (draft preview + live) hide empties
        }

        $S = $ctx;
        $S['data']  = is_array($data) ? $data : [];
        $S['index'] = $i;

        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            log_message('error', "Section render failed {$key}/{$variant} :: " . $e->getMessage());
            ob_end_clean();
            return '';
        }
        $body = ob_get_clean();
        if (trim($body) === '') {
            return '';
        }
        return '<div data-section="' . esc($key) . '" id="' . esc($key) . '">' . $body . '</div>';
    }

    /** Whether a section has enough content to show on a live site. */
    private function sectionHasContent(string $key, mixed $data): bool
    {
        if (! is_array($data)) {
            return false;
        }
        // Feature sections decide via $S['features'] inside their partials;
        // they always "have content" so the partial can render its gate.
        if (in_array($key, ['blog', 'shop', 'contact', 'seo'], true)) {
            return true;
        }
        if (isset($data['items'])) {
            return is_array($data['items']) && $data['items'] !== [];
        }
        foreach ($data as $v) {
            if (is_string($v) && trim($v) !== '') {
                return true;
            }
            if (is_array($v) && $this->sectionHasContent($key, $v)) {
                return true;
            }
        }
        return false;
    }

    // ------------------------------------------------------------ document --

    private function document(array $ctx, string $pageBody): string
    {
        $m    = $ctx['manifest'];
        $pal  = $ctx['palette'];
        $c    = $ctx['c'];

        $title   = $this->pageTitle($ctx);
        $desc    = $this->pageDescription($ctx);
        $fonts   = $m['fonts'] ?? [];
        $import  = $fonts['import'] ?? '';
        $heading = $fonts['heading'] ?? 'Inter, system-ui, sans-serif';
        $body    = $fonts['body'] ?? 'Inter, system-ui, sans-serif';

        $vars = $this->bodyVars($ctx);

        $nav    = $this->renderNav($ctx);
        $footer = $this->renderFooter($ctx);
        $widgets = $this->renderWidgets($ctx);
        $badge  = $ctx['badge'] ? $this->badgeHtml() : '';
        $siteJs = ! empty($ctx['static_export'])
            ? $this->staticExportScript()
            : $this->siteScript($ctx);
        $listener = $ctx['preview_iframe'] ? $this->previewListener() : '';

        $fontLink = $import !== ''
            ? '<link rel="stylesheet" href="' . esc($import) . '">'
            : '';
 
        $cssVer  = $this->cssVersion();
        $robots  = $ctx['noindex'] ? '<meta name="robots" content="noindex, nofollow">' : '';

        // ---- SEO head: canonical/OG on live only, GSC token whenever the
        // customer supplied one, GA4 live-only so previews never pollute
        // the customer's analytics, JSON-LD from real brand facts. ----
        $live    = ! $ctx['preview'];
        $seo     = (array) ($c['seo'] ?? []);
        $canon   = $live ? trim((string) ($ctx['canonical_url'] ?? '')) : '';
        $origin  = (string) ($ctx['site_origin'] ?? '');
        $headSeo = '';
        if ($canon !== '') {
            $headSeo .= "\n" . '<link rel="canonical" href="' . esc($canon) . '">';
        }
        if ($live && $canon !== '') {
            $ogImage = trim((string) ($seo['og_image'] ?? '')) ?: trim((string) ($c['hero']['image'] ?? ''));
            if ($ogImage !== '' && ! preg_match('#^https?://#i', $ogImage) && $origin !== '' && str_starts_with($ogImage, '/')) {
                $ogImage = $origin . $ogImage;
            }
            $headSeo .= "\n" . '<meta property="og:type" content="website">'
                . "\n" . '<meta property="og:title" content="' . esc($title) . '">'
                . "\n" . '<meta property="og:url" content="' . esc($canon) . '">';
            if ($desc !== '') {
                $headSeo .= "\n" . '<meta property="og:description" content="' . esc($desc) . '">';
            }
            if ($ogImage !== '' && preg_match('#^https?://#i', $ogImage)) {
                $headSeo .= "\n" . '<meta property="og:image" content="' . esc($ogImage) . '">';
                $headSeo .= "\n" . '<meta name="twitter:card" content="summary_large_image">';
            } else {
                $headSeo .= "\n" . '<meta name="twitter:card" content="summary">';
            }
            $headSeo .= "\n" . '<meta name="twitter:title" content="' . esc($title) . '">';
        }
        $gsc = trim((string) ($seo['gsc_verification'] ?? ''));
        if ($gsc !== '') {
            $headSeo .= "\n" . '<meta name="google-site-verification" content="' . esc($gsc) . '">';
        }
        $ga4 = trim((string) ($seo['ga4_id'] ?? ''));
        if ($live && $ga4 !== '') {
            $ga4e = esc($ga4);
            $headSeo .= "\n" . '<script async src="https://www.googletagmanager.com/gtag/js?id=' . $ga4e . '"></script>'
                . "\n" . '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag(\'js\',new Date());gtag(\'config\',\'' . $ga4e . '\');</script>';
        }
        $jsonLd = $this->localBusinessSchema($ctx);
        if ($jsonLd !== []) {
            $headSeo .= "\n" . '<script type="application/ld+json">' . json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$this->e($title)}</title>
{$robots}
<meta name="description" content="{$this->e($desc)}">{$headSeo}
<link rel="stylesheet" href="/assets/templates/site.css?v={$cssVer}">
{$fontLink}
</head>
<body class="t-site" style="{$vars}">
{$nav}
<main id="t-page">
{$pageBody}
</main>
{$footer}
{$widgets}
{$badge}
{$siteJs}
{$listener}
</body>
</html>
HTML;
    }

    // ---------------------------------------------------------------- nav --

    private function renderNav(array $ctx): string
    {
        $pages = Manifest::navPages($ctx['manifest']);
        if ($pages === []) {
            return '';
        }
        $brand = $ctx['c']['brand'] ?? [];
        $name  = $brand['name'] ?? $ctx['manifest']['name'];
        $logo  = $brand['logo'] ?? '';
        $phone = $brand['phone'] ?? '';
        $url   = $ctx['url'];
        $cur   = $ctx['page'];

        $links = '';
        if (count($pages) > 1) {
            foreach ($pages as $p) {
                $href  = $url($p['slug']);
                $on    = $cur === $p['slug'] ? ' t-nav-link--on' : '';
                $links .= '<a class="t-nav-link' . $on . '" href="' . esc($href) . '">' . $this->e($p['title']) . '</a>';
            }
        } else {
            foreach ($this->sectionLinks($ctx) as $key => $label) {
                if ($key === 'cta' && ! empty($ctx['features']['booking'])) {
                    // Booking on: "Book Now" opens the slot-picker modal.
                    $links .= '<a class="t-nav-link" href="#book" data-t-book>' . $this->e($label) . '</a>';
                } else {
                    $links .= '<a class="t-nav-link" href="#' . esc($key) . '">' . $this->e($label) . '</a>';
                }
            }
        }
        $logoHtml = $logo !== ''
            ? '<img class="t-nav-logo" src="' . esc($logo) . '" alt="' . $this->e($name) . '">'
            : '<span class="t-nav-mark">' . $this->e(mb_substr($name, 0, 1)) . '</span>';
        $phoneBtn = $phone !== ''
            ? '<a class="t-btn t-btn--primary t-btn--sm t-nav-cta" href="tel:' . esc(preg_replace('/[^0-9+]/', '', $phone)) . '">' . $this->e($phone) . '</a>'
            : '';

        return <<<HTML
<header class="t-nav">
  <div class="t-wrap t-nav-row">
    <a class="t-nav-brand" href="{$this->e($url(''))}">{$logoHtml}<span class="t-nav-name">{$this->e($name)}</span></a>
    <nav class="t-nav-links" id="tNavLinks">{$links}</nav>
    <div class="t-nav-right">{$phoneBtn}
      <button class="t-nav-burger" data-t="navtoggle" aria-label="Menu" aria-expanded="false"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>
HTML;
    }

    /** Section key => nav label for single-page menus (sectionLinks). */
    public const SECTION_NAV_LABELS = [
        'services' => 'Services', 'gallery' => 'Gallery', 'reviews' => 'Reviews',
        'about' => 'About', 'team' => 'Team', 'features' => 'Features',
        'pricing' => 'Pricing', 'faq' => 'FAQ', 'cta' => 'Book Now',
        'contact' => 'Contact',
    ];

    /** Section keys that never become nav/footer anchors. */
    public const SECTION_NAV_SKIP = ['hero', 'seo', 'banner'];

    /** key => label anchors for a single-page site's own section list.
     *  Keeps nav/footer menus from rendering empty on landing templates. */
    private function sectionLinks(array $ctx): array
    {
        $out = [];
        // Only sections that actually rendered get a menu link — an anchor
        // to a hidden/empty section is a dead click (e.g. empty Gallery).
        $rendered = $this->renderedKeys !== [] ? array_flip($this->renderedKeys) : null;
        foreach (($ctx['manifest']['pages'][$ctx['page']]['sections'] ?? []) as $entry) {
            $key = is_array($entry) ? (string) ($entry['section'] ?? '') : (string) $entry;
            if ($key === '' || in_array($key, self::SECTION_NAV_SKIP, true)) {
                continue;
            }
            if ($rendered !== null && ! isset($rendered[$key])) {
                // 'cta' survives empty: with booking on it's a modal trigger.
                if (! ($key === 'cta' && ! empty($ctx['features']['booking']))) {
                    continue;
                }
            }
            $out[$key] = self::SECTION_NAV_LABELS[$key] ?? ucwords(str_replace(['_', '-'], ' ', $key));
        }
        return $out;
    }

    private function renderFooter(array $ctx): string
    {
        $brand   = $ctx['c']['brand'] ?? [];
        $name    = $brand['name'] ?? $ctx['manifest']['name'];
        $tagline = trim((string) ($brand['tagline'] ?? ''));
        $city    = trim((string) ($brand['city'] ?? ''));
        $bits    = array_filter([
            $brand['phone'] ?? '', $brand['email'] ?? '', $brand['address'] ?? '', $city,
            $brand['hours'] ?? '',
        ]);
        $url  = $ctx['url'];
        $links = '';
        $navPages = Manifest::navPages($ctx['manifest']);
        if (count($navPages) > 1) {
            foreach ($navPages as $p) {
                $links .= '<a href="' . esc($url($p['slug'])) . '">' . $this->e($p['title']) . '</a>';
            }
        } else {
            // One-page site: mirror the nav's section anchors.
            foreach ($this->sectionLinks($ctx) as $key => $label) {
                $links .= '<a href="#' . esc($key) . '">' . $this->e($label) . '</a>';
            }
        }
        $contact  = $bits ? '<p class="t-foot-line">' . $this->e(implode('  ·  ', $bits)) . '</p>' : '';
        $tagHtml  = $tagline !== '' ? '<p class="t-foot-line t-foot-tagline">' . $this->e($tagline) . '</p>' : '';
        return <<<HTML
<footer class="t-foot">
  <div class="t-wrap">
    <div class="t-foot-brand">{$this->e($name)}</div>
    {$tagHtml}
    <div class="t-foot-links">{$links}</div>
    {$contact}
    <p class="t-foot-fine">© {$this->e(date('Y'))} {$this->e(rtrim($name, '.'))}. All rights reserved.</p>
  </div>
</footer>
HTML;
    }

    /** Inline --c-* vars for <body>, shared by document() and the parts swap. */
    private function bodyVars(array $ctx): string
    {
        $pal = $ctx['palette'];
        $m   = $ctx['manifest'];
        $fonts  = $m['fonts'] ?? [];
        $heading = $fonts['heading'] ?? 'ui-sans-serif, system-ui, sans-serif';
        $body    = $fonts['body'] ?? 'ui-sans-serif, system-ui, sans-serif';
        return sprintf(
            '--c-bg:%s;--c-ink:%s;--c-primary:%s;--c-on-primary:%s;--c-accent:%s;--c-surface:%s;--c-muted:%s;--f-heading:%s;--f-body:%s;--t-radius:%s;',
            esc($pal['bg']), esc($pal['ink']), esc($pal['primary']), esc($pal['on_primary']),
            esc($pal['accent']), esc($pal['surface']), esc($pal['muted']),
            esc($heading), esc($body), esc($m['style']['radius'] ?? '0.75rem')
        );
    }

    /** Bust the 7-day asset cache whenever site.css changes on disk. */
    private function cssVersion(): string
    {
        $f = FCPATH . 'assets/templates/site.css';
        return (string) (is_file($f) ? filemtime($f) : time());
    }

    /** Plan-gated widgets: chat bubble, booking modal. */
    private function renderWidgets(array $ctx): string
    {
        $out = '';
        $f = $ctx['features'];
        if (! empty($f['chat'])) {
            $out .= <<<HTML
<button class="t-chat" data-t="chat" aria-label="Chat with us">
  <span class="t-chat-dot"></span> Chat with us
</button>
HTML;
        }

        // Site-wide booking modal — slot picker (service → date → time →
        // details). Live sites render it only when the plan grants the
        // booking feature AND the dashboard toggle is on; previews always
        // render so sales/draft previews can demo the flow (no writes).
        // Lives outside <main> so the builder's postMessage swap can't
        // remove it mid-flow.
        $bookingOn = ! empty($ctx['features']['booking']);
        if (! $bookingOn && ! $ctx['preview']) {
            return $out;
        }
        $out .= $this->bookingModal($ctx);
        return $out;
    }

    /** The slot-picker modal markup. Steps are divs toggled by siteScript. */
    private function bookingModal(array $ctx): string
    {
        $svc = new BookingService();
        // Client-configured services when present (live), else the site's
        // own services.items titles at the default duration.
        $services = $svc->services(0, $ctx['c']);
        if ($services === [] && ! empty($ctx['booking']['services'])) {
            $services = $ctx['booking']['services'];
        }
        if ($services === [] || $ctx['preview']) {
            // Preview/demo always gets a menu to pick from.
            $siteSvcs = $svc->services(0, $ctx['c']);
            if ($siteSvcs !== []) {
                $services = $siteSvcs;
            } elseif ($services === []) {
                $services = [['name' => 'Appointment', 'minutes' => 60]];
            }
        }
        $cfg = [
            'live'     => ! $ctx['preview'],
            'username' => (string) ($ctx['username'] ?? ''),
            'services' => array_values($services),
            'settings' => $ctx['booking'] ?? [],
        ];
        $cfgJson = $this->json($cfg);

        return <<<HTML
<div class="t-modal" data-t-modal="book" hidden>
  <div class="t-modal-card" role="dialog" aria-modal="true" aria-label="Book an appointment">
    <button type="button" class="t-modal-x" data-t-modal-x aria-label="Close">×</button>
    <h2 class="t-modal-h">Book an appointment</h2>
    <div class="t-bk" data-bk>
      <p class="t-bk-err" data-bk-err hidden></p>

      <div class="t-bk-step" data-bk-step="service">
        <p class="t-bk-label">Choose a service</p>
        <div class="t-bk-chips" data-bk-services></div>
      </div>

      <div class="t-bk-step" data-bk-step="when" hidden>
        <div class="t-bk-top"><button type="button" class="t-bk-back" data-bk-back="service">‹ Service</button><span data-bk-summary></span></div>
        <p class="t-bk-label">Pick a date</p>
        <input class="t-input" type="date" data-bk-date>
        <p class="t-bk-label">Available times</p>
        <div class="t-bk-slots" data-bk-slots><span class="t-bk-hint">Choose a date to see times</span></div>
      </div>

      <div class="t-bk-step" data-bk-step="details" hidden>
        <div class="t-bk-top"><button type="button" class="t-bk-back" data-bk-back="when">‹ Time</button><span data-bk-summary></span></div>
        <p class="t-bk-label">Your details</p>
        <form class="t-form" data-bk-form novalidate>
          <input class="t-input" name="name" placeholder="Your name" required autocomplete="name">
          <input class="t-input" type="tel" name="phone" placeholder="Phone" required autocomplete="tel">
          <input class="t-input" type="email" name="email" placeholder="Email (optional)" autocomplete="email">
          <textarea class="t-input" name="notes" rows="2" placeholder="Anything we should know?"></textarea>
          <input type="text" name="kf_hp" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;height:0;width:0;opacity:0;">
          <button class="t-btn t-btn--primary" type="submit" data-bk-submit>Request booking</button>
        </form>
      </div>

      <div class="t-bk-step t-bk-done" data-bk-step="done" hidden>
        <p class="t-bk-check">✓</p>
        <p class="t-bk-label" data-bk-done-msg>Request received!</p>
        <p class="t-bk-sub" data-bk-done-sub>We'll confirm your appointment shortly.</p>
        <button type="button" class="t-btn t-btn--line" data-t-modal-x>Done</button>
      </div>
    </div>
  </div>
</div>
<script>window.KFBooking={$cfgJson};</script>
HTML;
    }

    /**
     * Export-only script (P8.7): mobile nav toggle — everything else in the
     * normal site script depends on KF backend endpoints (/api/booking,
     * chat loader), which a static host cannot serve.
     */
    private function staticExportScript(): string
    {
        return <<<'HTML'
<script>
(function () {
  var b = document.querySelector('[data-t="navtoggle"]');
  if (b) b.onclick = function () {
    var l = document.getElementById('tNavLinks');
    var open = l.classList.toggle('t-nav-open');
    b.setAttribute('aria-expanded', open ? 'true' : 'false');
  };
})();
</script>
HTML;
    }

    /**
     * Site-wide script — ALWAYS emitted (live + preview). Binds the mobile
     * nav toggle, delegated form fake-success (survives postMessage swaps),
     * and the chat pill. Live: lazy-loads the real chatbot JS. Preview: a
     * lightweight demo panel — no network, no analytics noise.
     */
    private function siteScript(array $ctx): string
    {
        $live = ! $ctx['preview'];
        $chatData = 'null';
        if (($live || $ctx['preview']) && ! empty($ctx['features']['chat'])) {
            $cfg   = (array) ($ctx['chat'] ?? []);
            $brand = $ctx['c']['brand'] ?? [];
            $svcs  = array_map(
                static fn ($it) => (string) ($it['title'] ?? ''),
                array_filter((array) ($ctx['c']['services']['items'] ?? []), 'is_array')
            );
            $chatData = json_encode([
                'businessName' => $brand['name'] ?? '',
                'phone'        => $brand['phone'] ?? '',
                'email'        => $brand['email'] ?? '',
                'address'      => trim(($brand['address'] ?? '') . ' ' . ($brand['city'] ?? '')),
                'hours'        => (string) ($cfg['hours'] ?? '') !== '' ? $cfg['hours'] : ($brand['hours'] ?? ''),
                'services'     => array_values(array_filter($svcs)),
                'primaryColor' => $ctx['palette']['primary'] ?? '#1e3a8a',
                'accentColor'  => $ctx['palette']['accent'] ?? '#b8860b',
                'industry'     => $ctx['manifest']['industry'] ?? '',
                // Customer overrides (chat_settings)
                'greeting'     => (string) ($cfg['greeting'] ?? ''),
                'fallback'     => (string) ($cfg['fallback'] ?? ''),
                'qa'           => (array) ($cfg['qa'] ?? []),
            ]);
        }
        return <<<HTML
<script>
window.KFChatbotData = {$chatData};
(function () {
  function bind() {
    var b = document.querySelector('[data-t="navtoggle"]');
    if (b) b.onclick = function () {
      var l = document.getElementById('tNavLinks');
      var open = l.classList.toggle('t-nav-open');
      b.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
  }
  window.kfBindSite = bind;

  // Fake-success for quote/booking forms — delegated so it survives the
  // builder's postMessage innerHTML swap. SiteController's capture script
  // mirrors the submission to the lead inbox on live sites.
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f || !(f.hasAttribute('data-t-quote') || f.hasAttribute('data-t-booking'))) return;
    e.preventDefault();
    var done = f.querySelector('.t-form-done, .t-book-done');
    if (done) done.hidden = false;
    var btn = f.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;
  }, true);

  // ---- chat ------------------------------------------------------------
  var live = {$this->json($live)};
  var chatData = window.KFChatbotData;

  function reply(msg) {
    var m = msg.toLowerCase();
    // Customer Q&A pairs take priority over built-in answers.
    if (chatData && chatData.qa) {
      for (var i = 0; i < chatData.qa.length; i++) {
        var p = chatData.qa[i];
        if (p.q && p.a && m.indexOf(String(p.q).toLowerCase()) !== -1) return p.a;
      }
    }
    if (/hi|hello|hey/.test(m) && chatData && chatData.greeting) return chatData.greeting;
    if (/hour|open|when/.test(m) && chatData && chatData.hours) return 'Our hours: ' + chatData.hours;
    if (/phone|call|number|contact/.test(m) && chatData && chatData.phone) return 'You can reach us at ' + chatData.phone;
    if (/email|mail/.test(m) && chatData && chatData.email) return 'Email us at ' + chatData.email;
    if (/address|location|where/.test(m) && chatData && chatData.address) return 'We\'re located at ' + chatData.address;
    if (/service|help|repair|install/.test(m) && chatData && chatData.services && chatData.services.length) {
      return 'We offer: ' + chatData.services.join(', ');
    }
    if (chatData && chatData.fallback) return chatData.fallback;
    return 'Thanks for reaching out! ' + (chatData && chatData.phone ? 'Call us at ' + chatData.phone + ' or ' : '') + 'leave a message and we\'ll get back to you.';
  }

  var panel = null;
  function demoPanel() {
    if (panel) return panel;
    panel = document.createElement('div');
    panel.className = 't-chat-panel';
    panel.hidden = true;
    panel.innerHTML =
      '<div class="t-chat-head"><span>' + (chatData && chatData.businessName ? chatData.businessName : 'Chat') +
      '</span><button class="t-chat-x" data-chat-x aria-label="Close">×</button></div>' +
      '<div class="t-chat-msgs"></div>' +
      '<div class="t-chat-row"><input class="t-chat-in" placeholder="Type a message…" maxlength="200">' +
      '<button class="t-chat-send">Send</button></div>';
    document.body.appendChild(panel);
    var msgs = panel.querySelector('.t-chat-msgs');
    var add = function (text, me) {
      var d = document.createElement('div');
      d.className = 't-chat-msg' + (me ? ' t-chat-msg--me' : '');
      d.textContent = text; msgs.appendChild(d); msgs.scrollTop = msgs.scrollHeight;
    };
    add('Hi! This is a preview of the chat add-on — on your live site it answers visitors automatically.');
    add('Try asking about hours, services or contact info.', false);
    panel.querySelector('[data-chat-x]').onclick = function () { panel.hidden = true; };
    var input = panel.querySelector('.t-chat-in');
    var send = function () {
      var v = input.value.trim(); if (!v) return;
      add(v, true); input.value = '';
      setTimeout(function () { add(reply(v)); }, 350);
    };
    panel.querySelector('.t-chat-send').onclick = send;
    input.onkeydown = function (e) { if (e.key === 'Enter') send(); };
    return panel;
  }

  // ---- booking modal: slot picker ---------------------------------------
  // Delegated at document level: the builder swaps <main> in place, so
  // handlers bound to individual anchors would die with each render.
  var BK = window.KFBooking || {live:false, username:'', services:[], settings:{}};
  var bkState = { service: null, date: '', time: '' };
  function bookModal() {
    return document.querySelector('[data-t-modal="book"]');
  }
  function bkEl(sel) { var m = bookModal(); return m ? m.querySelector(sel) : null; }
  function bkEls(sel) { var m = bookModal(); return m ? m.querySelectorAll(sel) : []; }
  function bkStep(name) {
    Array.prototype.forEach.call(bkEls('[data-bk-step]'), function (s) {
      s.hidden = s.getAttribute('data-bk-step') !== name;
    });
    var err = bkEl('[data-bk-err]');
    if (err && name !== 'details') err.hidden = true;
  }
  function bkErr(msg) {
    var err = bkEl('[data-bk-err]');
    if (err) { err.textContent = msg || ''; err.hidden = !msg; }
  }
  function bkSummary() {
    var bits = [bkState.service ? bkState.service.name : '', bkState.date,
                bkState.time].filter(Boolean);
    Array.prototype.forEach.call(bkEls('[data-bk-summary]'), function (s) {
      s.textContent = bits.join(' · ');
    });
  }
  function bkServices() {
    var host = bkEl('[data-bk-services]');
    if (!host) return;
    host.innerHTML = '';
    (BK.services.length ? BK.services : [{name:'Appointment', minutes:60}])
      .forEach(function (s) {
        var b = document.createElement('button');
        b.type = 'button'; b.className = 't-bk-chip';
        b.textContent = s.name + (s.minutes ? ' · ' + s.minutes + 'm' : '');
        b.onclick = function () {
          bkState.service = s;
          bkState.date = ''; bkState.time = '';
          var di = bkEl('[data-bk-date]'); if (di) di.value = '';
          var sl = bkEl('[data-bk-slots]');
          if (sl) sl.innerHTML = '<span class="t-bk-hint">Choose a date to see times</span>';
          bkSummary(); bkStep('when');
        };
        host.appendChild(b);
      });
  }
  function bkSlots(list) {
    var host = bkEl('[data-bk-slots]');
    if (!host) return;
    host.innerHTML = '';
    if (!list || !list.length) {
      host.innerHTML = '<span class="t-bk-hint">No open times — try another day</span>';
      return;
    }
    list.forEach(function (t) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 't-bk-slot'; b.textContent = t;
      b.onclick = function () {
        bkState.time = t;
        bkSummary(); bkStep('details');
      };
      host.appendChild(b);
    });
  }
  function bkLoadSlots() {
    var host = bkEl('[data-bk-slots]');
    if (!host || !bkState.date) return;
    host.innerHTML = '<span class="t-bk-hint">Loading…</span>';
    if (!BK.live) {
      // Preview demo: deterministic pseudo-slots — no network, no writes.
      var demo = [], h = 0;
      for (var i = 0; i < bkState.date.length; i++) h = (h * 31 + bkState.date.charCodeAt(i)) >>> 0;
      for (var hh = 9; hh <= 16; hh++) { if (((h >> (hh - 9)) & 1) || (hh + h) % 3) demo.push((hh < 10 ? '0' : '') + hh + ':' + (hh % 2 ? '30' : '00')); }
      setTimeout(function () { bkSlots(demo); }, 250);
      return;
    }
    var q = 'service=' + encodeURIComponent(bkState.service ? bkState.service.name : '')
          + '&date=' + encodeURIComponent(bkState.date);
    if (BK.username) q += '&username=' + encodeURIComponent(BK.username);
    fetch('/api/booking/slots?' + q).then(function (r) { return r.json(); }).then(function (j) {
      bkSlots(j.success ? (j.slots || []) : []);
    }).catch(function () { bkSlots([]); });
  }
  function bkOpen() {
    var m = bookModal();
    if (!m) return;
    bkState.service = null; bkState.date = ''; bkState.time = '';
    bkErr('');
    var done = bkEl('[data-bk-done-msg]');
    if (done) done.textContent = 'Request received!';
    var sub = bkEl('[data-bk-done-sub]');
    if (sub) sub.textContent = live ? 'We\'ll confirm your appointment shortly.' : 'On your live site this books into the client\'s dashboard.';
    bkServices();
    var di = bkEl('[data-bk-date]');
    if (di) {
      var t = new Date(), mm = '' + (t.getMonth() + 1), dd = '' + t.getDate();
      di.min = t.getFullYear() + '-' + (mm.length < 2 ? '0' : '') + mm + '-' + (dd.length < 2 ? '0' : '') + dd;
      di.value = '';
      if (!di.__bkBound) { di.__bkBound = true; di.addEventListener('change', function () {
        bkState.date = di.value; bkState.time = ''; bkSummary(); bkLoadSlots();
      }); }
    }
    bkStep('service');
    m.hidden = false;
    var first = m.querySelector('.t-bk-chip');
    if (first) first.focus();
  }
  document.addEventListener('click', function (e) {
    var t = e.target && e.target.closest ? e.target.closest('[data-t-book]') : null;
    if (t) { e.preventDefault(); bkOpen(); return; }
    var modal = bookModal();
    if (!modal || modal.hidden) return;
    var back = e.target.closest && e.target.closest('[data-bk-back]');
    if (back) { bkStep(back.getAttribute('data-bk-back')); return; }
    // Backdrop click or the × button dismisses.
    if (e.target === modal || (e.target.closest && e.target.closest('[data-t-modal-x]'))) {
      modal.hidden = true;
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var m = bookModal();
    if (m && !m.hidden) m.hidden = true;
  });
  // Details form → real POST (live) or demo done (preview).
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f || !f.hasAttribute('data-bk-form')) return;
    e.preventDefault();
    bkErr('');
    var fd = new FormData(f);
    var name = (fd.get('name') || '').toString().trim();
    var phone = (fd.get('phone') || '').toString().trim();
    if (!name || !phone) { bkErr('Name and phone are required.'); return; }
    var btn = f.querySelector('[data-bk-submit]');
    if (btn) { btn.disabled = true; btn.textContent = 'Sending…'; }
    var finish = function (ok, msg, slotTaken) {
      if (btn) { btn.disabled = false; btn.textContent = 'Request booking'; }
      if (ok) {
        var dm = bkEl('[data-bk-done-msg]');
        if (dm && !live) dm.textContent = 'Preview — nothing was saved';
        bkStep('done');
      } else {
        bkErr(msg || 'Something went wrong — please try again.');
        if (slotTaken) { bkStep('when'); bkLoadSlots(); }
      }
    };
    if (!live) { setTimeout(function () { finish(true); }, 400); return; }
    var data = new FormData();
    data.append('name', name);
    data.append('phone', phone);
    data.append('email', (fd.get('email') || '').toString().trim());
    data.append('notes', (fd.get('notes') || '').toString().trim());
    data.append('service', bkState.service ? bkState.service.name : '');
    data.append('date', bkState.date);
    data.append('time', bkState.time);
    data.append('kf_hp', (fd.get('kf_hp') || '').toString());
    if (BK.username) data.append('username', BK.username);
    fetch('/api/booking', { method: 'POST', body: data })
      .then(function (r) { return r.json().then(function (j) { return { status: r.status, j: j }; }); })
      .then(function (x) { finish(x.j.success, x.j.message, x.status === 409); })
      .catch(function () { finish(false, 'Network error — check your connection and retry.'); });
  });

  document.addEventListener('click', function (e) {
    var b = e.target && e.target.closest ? e.target.closest('[data-t="chat"]') : null;
    if (!b) return;
    if (live && chatData) {
      if (!window.__kfChatLoaded) {
        window.__kfChatLoaded = true;
        var s = document.createElement('script');
        s.src = '/assets/js/template-chatbot.js';
        s.onload = function () {
          b.style.display = 'none';
          var t = document.getElementById('kfc-toggle');
          if (t) t.click();
        };
        document.body.appendChild(s);
      }
      return;
    }
    var p = demoPanel();
    p.hidden = !p.hidden;
  });

  bind();
})();
</script>
HTML;
    }

    private function json(mixed $v): string
    {
        return json_encode($v) ?: 'null';
    }

    private function badgeHtml(): string
    {
        return '<a href="https://kfdigitals.com" target="_blank" rel="noopener" class="t-badge">Built with KF Digitals</a>';
    }

    /**
     * Builder preview bridge: the parent posts {kf:'render',html,section}
     * and the iframe swaps its <main> in place — no reload — then scrolls
     * to / flashes the section being edited.
     */
    private function previewListener(): string
    {
        return <<<'HTML'
<script>
(function () {
  function kfScrollTo(target) {
    if (target === 'top') { window.scrollTo(0, 0); return; }
    var el = target === 'footer'
      ? document.querySelector('.t-foot')
      : document.querySelector('[data-section="' + target + '"]');
    if (el) {
      el.scrollIntoView({block: 'start', behavior: 'instant'});
      el.classList.add('t-flash');
      setTimeout(function () { el.classList.remove('t-flash'); }, 1200);
    }
  }
  window.addEventListener('message', function (e) {
    var d = e.data || {};
    // Explicit navigation from the builder's step changes — the ONLY thing
    // allowed to move the scroll position. Re-renders never scroll.
    if (d.kf === 'scroll' && typeof d.target === 'string') { kfScrollTo(d.target); return; }
    if (d.kf !== 'render' || typeof d.html !== 'string') return;
    var main = document.getElementById('t-page');
    if (!main) return;
    var y = window.scrollY;
    main.innerHTML = d.html;
    // Full-chrome swap: brand/palette edits live in nav, footer and the
    // body --c-* vars — all outside <main> — so each comes back in parts.
    if (typeof d.nav === 'string') {
      var nav = document.querySelector('.t-nav');
      if (nav) nav.outerHTML = d.nav;
      else if (d.nav) main.insertAdjacentHTML('beforebegin', d.nav);
    }
    if (typeof d.footer === 'string') {
      var foot = document.querySelector('.t-foot');
      if (foot) foot.outerHTML = d.footer;
      else if (d.footer) main.insertAdjacentHTML('afterend', d.footer);
    }
    if (typeof d.style === 'string' && d.style) document.body.style.cssText = d.style;
    if (window.kfBindSite) window.kfBindSite();
    window.scrollTo(0, y);
  });
})();
</script>
HTML;
    }

    private function notFoundDoc(array $manifest): string
    {
        return '<!DOCTYPE html><meta charset="utf-8"><title>Page not found</title>'
            . '<link rel="stylesheet" href="/assets/templates/site.css?v=' . $this->cssVersion() . '">'
            . '<body class="t-site"><main class="t-wrap" style="padding:6rem 1.5rem;text-align:center">'
            . '<h1>Page not found</h1><p><a href="/">Back to home</a></p></main></body>';
    }

    private function e(?string $s): string
    {
        return esc((string) $s, 'html');
    }
}
