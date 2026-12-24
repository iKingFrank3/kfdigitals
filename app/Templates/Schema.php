<?php

namespace App\Templates;

/**
 * Canonical content v2 schema — the single contract every part of the
 * system agrees on: manifests declare which sections/fields they render,
 * the builder asks for exactly those fields, the renderer reads only these
 * keys, and SiteController never sees anything outside this shape.
 *
 * Content layout (JSON on site_drafts.content / user_templates.content):
 *
 *   brand    { name, tagline, logo, palette, phone, email,
 *              address, city, hours }
 *   hero     { kicker, headline, subheadline, image,
 *              primary_cta{label,url}, secondary_cta{label,url} }
 *   services { heading, subheading, items[] { title, text, icon } }
 *   about    { heading, body, image }
 *   reviews  { heading, items[] { name, location, text, rating } }
 *   stats    { items[] { number, label } }
 *   faq      { heading, items[] { q, a } }
 *   gallery  { heading, items[] { image, alt } }
 *   team     { heading, items[] { name, role, image } }
 *   cta      { heading, subheading, primary_cta{label,url},
 *              secondary_cta{label,url} }
 *   contact  { heading, form_heading }
 *   blog     { heading }
 *   shop     { heading }
 *   seo      { title, description, og_image, gsc_verification, ga4_id,
 *              pages { pageSlug: { title, description, h1 } } }
 *
 * NAP truth lives in brand.* — name/address/phone/hours render identically
 * in the contact section, footer and LocalBusiness schema. Never copy them
 * into other sections.
 *
 * Every field carries: type, label, help (builder hint) and max length.
 * Field types: text | textarea | url | email | tel | image | palette |
 *              link (object{label,url}) | items (repeater w/ sub-fields) |
 *              hidden (schema value never asked in the builder).
 */
class Schema
{
    /** section key => section definition */
    public const SECTIONS = [
        'brand' => [
            'label' => 'Business',
            'fields' => [
                'name'    => ['type' => 'text',  'label' => 'Business name', 'max' => 60,  'help' => 'Shown in the header, footer and browser tab.'],
                'tagline' => ['type' => 'text',  'label' => 'Tagline', 'max' => 80,  'help' => 'A short line under your name — what you do, for whom.'],
                'logo'    => ['type' => 'image', 'label' => 'Logo', 'max' => 500, 'help' => 'PNG, JPG or WebP up to 5 MB. Square works best.'],
                'palette' => ['type' => 'palette', 'label' => 'Color palette', 'max' => 40],
                'phone'   => ['type' => 'tel',   'label' => 'Phone number', 'max' => 25,  'help' => 'Tappable call button on mobile.'],
                'email'   => ['type' => 'email', 'label' => 'Public email', 'max' => 120],
                'address' => ['type' => 'text',  'label' => 'Street address', 'max' => 120],
                'city'    => ['type' => 'text',  'label' => 'City & service area', 'max' => 80, 'help' => 'e.g. "Austin, TX" or "Metro Atlanta".'],
                'hours'   => ['type' => 'text',  'label' => 'Hours', 'max' => 100, 'help' => 'e.g. "Mon–Fri 8am–6pm · 24/7 emergency".'],
                'region'  => ['type' => 'text',  'label' => 'State / region', 'max' => 40, 'help' => 'e.g. "MO" — part of your address in Google\'s business data.'],
                'postal_code' => ['type' => 'text', 'label' => 'ZIP / postal code', 'max' => 15],
                'service_area' => ['type' => 'text', 'label' => 'Areas you serve', 'max' => 120, 'help' => 'e.g. "St. Louis, St. Charles, Florissant" — the places you travel to customers.'],
                'storefront' => ['type' => 'select', 'label' => 'Do customers visit your location?', 'options' => ['' => 'Not sure / no', 'yes' => 'Yes — customers come to me', 'no' => 'No — I go to them'], 'help' => 'A storefront gets a Google Map in your contact section.'],
                'facebook' => ['type' => 'url',   'label' => 'Facebook page URL', 'max' => 300],
                'google_profile' => ['type' => 'url', 'label' => 'Google Business Profile URL', 'max' => 300, 'help' => 'The link to your Google Business Profile, if you have one.'],
                'review_link' => ['type' => 'url', 'label' => 'Google review link', 'max' => 300, 'help' => 'The direct "leave a review" link — customers open it in one tap.'],
            ],
        ],
        'hero' => [
            'label' => 'Hero',
            'fields' => [
                'kicker'         => ['type' => 'text',  'label' => 'Kicker', 'max' => 60, 'help' => 'Small line above the headline, e.g. "24/7 Emergency Service".'],
                'headline'       => ['type' => 'text',  'label' => 'Headline', 'max' => 90, 'help' => 'The big promise at the top of the page.'],
                'subheadline'    => ['type' => 'textarea', 'label' => 'Subheadline', 'max' => 220, 'help' => 'One or two sentences backing up the headline.'],
                'image'          => ['type' => 'image', 'label' => 'Hero image', 'max' => 500],
                'image_alt'      => ['type' => 'text',  'label' => 'Hero image alt text', 'max' => 125, 'help' => 'What the photo shows, e.g. "Technician repairing a furnace in St. Louis" — for screen readers and Google.'],
                'primary_cta'    => ['type' => 'link',  'label' => 'Primary button', 'fields' => [
                    'label' => ['type' => 'text', 'label' => 'Button label', 'max' => 30],
                    'url'   => ['type' => 'url',  'label' => 'Button link', 'max' => 300],
                ]],
                'secondary_cta'  => ['type' => 'link',  'label' => 'Secondary button', 'fields' => [
                    'label' => ['type' => 'text', 'label' => 'Button label', 'max' => 30],
                    'url'   => ['type' => 'url',  'label' => 'Button link', 'max' => 300],
                ]],
            ],
        ],
        'services' => [
            'label' => 'Services',
            'fields' => [
                'heading'    => ['type' => 'text', 'label' => 'Section heading', 'max' => 80],
                'subheading' => ['type' => 'text', 'label' => 'Section subheading', 'max' => 160],
                'items'      => ['type' => 'items', 'label' => 'Services', 'max' => 8, 'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Service name', 'max' => 60],
                    'text'  => ['type' => 'textarea', 'label' => 'Description', 'max' => 400],
                    'price' => ['type' => 'text', 'label' => 'Price', 'max' => 30, 'help' => 'e.g. "$89" or "from $120" — shown as typed. Customers choose businesses that show real prices.'],
                    'icon'  => ['type' => 'select', 'label' => 'Icon', 'options' => self::ICONS, 'help' => 'Pick from the built-in icon set.'],
                ]],
            ],
        ],
        'about' => [
            'label' => 'About',
            'fields' => [
                'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 80],
                'body'    => ['type' => 'textarea', 'label' => 'About text', 'max' => 1200, 'help' => 'Your story — experience, credentials, why people choose you.'],
                'image'   => ['type' => 'image', 'label' => 'Photo', 'max' => 500],
                'image_alt' => ['type' => 'text', 'label' => 'Photo alt text', 'max' => 125, 'help' => 'What the photo shows — for screen readers and Google.'],
            ],
        ],
        'reviews' => [
            'label' => 'Reviews',
            'fields' => [
                'heading' => ['type' => 'text', 'label' => 'Section heading', 'max' => 80],
                'items'   => ['type' => 'items', 'label' => 'Reviews', 'max' => 6, 'fields' => [
                    'name'     => ['type' => 'text', 'label' => 'Customer name', 'max' => 60],
                    'location' => ['type' => 'text', 'label' => 'Location', 'max' => 60],
                    'text'     => ['type' => 'textarea', 'label' => 'Review', 'max' => 400],
                    'rating'   => ['type' => 'text', 'label' => 'Rating (1–5)', 'max' => 2],
                ]],
            ],
        ],
        'stats' => [
            'label' => 'Stats',
            'fields' => [
                'items' => ['type' => 'items', 'label' => 'Stats', 'max' => 4, 'fields' => [
                    'number' => ['type' => 'text', 'label' => 'Number', 'max' => 12, 'help' => 'e.g. "15+" or "2,400"'],
                    'label'  => ['type' => 'text', 'label' => 'Label', 'max' => 40, 'help' => 'e.g. "Years in business"'],
                ]],
            ],
        ],
        'faq' => [
            'label' => 'FAQ',
            'fields' => [
                'heading' => ['type' => 'text', 'label' => 'Section heading', 'max' => 80],
                'items'   => ['type' => 'items', 'label' => 'Questions', 'max' => 8, 'fields' => [
                    'q' => ['type' => 'text', 'label' => 'Question', 'max' => 140],
                    'a' => ['type' => 'textarea', 'label' => 'Answer', 'max' => 500],
                ]],
            ],
        ],
        'gallery' => [
            'label' => 'Gallery',
            'fields' => [
                'heading' => ['type' => 'text', 'label' => 'Section heading', 'max' => 80],
                'items'   => ['type' => 'items', 'label' => 'Photos', 'max' => 9, 'fields' => [
                    'image' => ['type' => 'image', 'label' => 'Photo', 'max' => 500],
                    'alt'   => ['type' => 'text', 'label' => 'Caption / alt text', 'max' => 100],
                ]],
            ],
        ],
        'team' => [
            'label' => 'Team',
            'fields' => [
                'heading' => ['type' => 'text', 'label' => 'Section heading', 'max' => 80],
                'items'   => ['type' => 'items', 'label' => 'Team members', 'max' => 8, 'fields' => [
                    'name'  => ['type' => 'text', 'label' => 'Name', 'max' => 60],
                    'role'  => ['type' => 'text', 'label' => 'Role', 'max' => 60],
                    'image' => ['type' => 'image', 'label' => 'Photo', 'max' => 500],
                ]],
            ],
        ],
        'cta' => [
            'label' => 'Call to action',
            'fields' => [
                'heading'       => ['type' => 'text', 'label' => 'Heading', 'max' => 90],
                'subheading'    => ['type' => 'textarea', 'label' => 'Subheading', 'max' => 220],
                'primary_cta'   => ['type' => 'link', 'label' => 'Primary button', 'fields' => [
                    'label' => ['type' => 'text', 'label' => 'Button label', 'max' => 30],
                    'url'   => ['type' => 'url', 'label' => 'Button link', 'max' => 300],
                ]],
                'secondary_cta' => ['type' => 'link', 'label' => 'Secondary button', 'fields' => [
                    'label' => ['type' => 'text', 'label' => 'Button label', 'max' => 30],
                    'url'   => ['type' => 'url', 'label' => 'Button link', 'max' => 300],
                ]],
            ],
        ],
        'contact' => [
            'label' => 'Contact',
            'fields' => [
                'heading'      => ['type' => 'text', 'label' => 'Section heading', 'max' => 80],
                'form_heading' => ['type' => 'text', 'label' => 'Form heading', 'max' => 80, 'help' => 'e.g. "Request a free quote".'],
                'instagram'    => ['type' => 'text', 'label' => 'Instagram DM handle', 'max' => 60, 'help' => 'Your @handle (no @ needed) — renders a "DM on Instagram" button.'],
            ],
        ],
        'blog' => [
            'label' => 'Blog',
            'fields' => [
                'heading' => ['type' => 'text', 'label' => 'Section heading', 'max' => 80],
            ],
        ],
        'shop' => [
            'label' => 'Shop',
            'fields' => [
                'heading' => ['type' => 'text', 'label' => 'Section heading', 'max' => 80],
                'items'   => ['type' => 'items', 'label' => 'Products', 'max' => 12, 'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Product name', 'max' => 80],
                    'price' => ['type' => 'text', 'label' => 'Price', 'max' => 20, 'help' => 'e.g. "24.99" or "$45" — shown as typed.'],
                    'image' => ['type' => 'image', 'label' => 'Photo', 'max' => 500],
                ]],
            ],
        ],
        'seo' => [
            'label' => 'SEO',
            'fields' => [
                'title'       => ['type' => 'text', 'label' => 'Page title', 'max' => 70, 'ideal' => [50, 60], 'help' => 'Service + city + business name, about 50–60 characters.'],
                'description' => ['type' => 'textarea', 'label' => 'Meta description', 'max' => 160, 'ideal' => [120, 160], 'help' => 'One sentence: what you do, where, and what to do next.'],
                'og_image'    => ['type' => 'image', 'label' => 'Social share image', 'max' => 500, 'help' => 'The photo shown when your site is shared in a text or on Facebook.'],
                'gsc_verification' => ['type' => 'text', 'label' => 'Search Console verification code', 'max' => 200, 'kind' => 'gsc', 'help' => 'Paste the code or the whole meta tag from Google Search Console.'],
                'ga4_id'      => ['type' => 'text', 'label' => 'Google Analytics 4 ID', 'max' => 20, 'pattern' => '/^G-[A-Z0-9]{4,15}$/i', 'kind' => 'ga4', 'help' => 'Starts with "G-", e.g. G-ABC123XY — from your Google Analytics property.'],
                'pages'       => ['type' => 'pagemap', 'label' => 'Per-page SEO', 'fields' => [
                    'title'       => ['type' => 'text', 'max' => 70],
                    'description' => ['type' => 'textarea', 'max' => 160],
                    'h1'          => ['type' => 'text', 'max' => 90],
                ]],
            ],
        ],
    ];

    /** Built-in icon choices rendered by sections (key → emoji glyph). */
    public const ICONS = [
        'wrench' => '🔧', 'bolt' => '⚡', 'snowflake' => '❄️', 'flame' => '🔥',
        'wind' => '💨', 'shield' => '🛡️', 'clock' => '🕐', 'check' => '✅',
        'star' => '⭐', 'home' => '🏠', 'gear' => '⚙️', 'phone' => '📞',
        'leaf' => '🌿', 'drop' => '💧', 'car' => '🚗', 'scale' => '⚖️',
        'heart' => '❤️', 'sparkle' => '✨', 'cart' => '🛒', 'tag' => '🏷️',
    ];

    // ------------------------------------------------------------ reads --

    /** Fields declared for a section key ([] for unknown sections). */
    public static function fields(string $section): array
    {
        return self::SECTIONS[$section]['fields'] ?? [];
    }

    /** True when $section is a known schema section. */
    public static function has(string $section): bool
    {
        return isset(self::SECTIONS[$section]);
    }

    /**
     * Flatten the fields a manifest section uses into a list of
     * ['path' => 'services.items.title', 'def' => field-def] for the
     * builder and the drift-guard test.
     *
     * @param string $section schema section key
     * @param array|null $used restrict to these field names (null = all)
     * @return array<int,array{path:string,def:array,section:string,item:bool}>
     */
    public static function fieldList(string $section, ?array $used = null): array
    {
        $out = [];
        foreach (self::fields($section) as $name => $def) {
            if ($used !== null && ! in_array($name, $used, true)) {
                continue;
            }
            $path = "{$section}.{$name}";
            if (($def['type'] ?? '') === 'items') {
                foreach ($def['fields'] ?? [] as $sub => $subDef) {
                    $out[] = ['path' => "{$path}.*.{$sub}", 'def' => $subDef, 'section' => $section, 'item' => true, 'group' => $path];
                }
            } else {
                $out[] = ['path' => $path, 'def' => $def, 'section' => $section, 'item' => false];
            }
        }
        return $out;
    }

    /**
     * Dot-path lookup on content: 'services.items' walks nested arrays;
     * '*' wildcards map over lists.
     */
    public static function get(array $content, string $path, mixed $default = null): mixed
    {
        $cur = $content;
        foreach (explode('.', $path) as $seg) {
            if (! is_array($cur) || ! array_key_exists($seg, $cur)) {
                return $default;
            }
            $cur = $cur[$seg];
        }
        return $cur;
    }

    // ---------------------------------------------------- sanitization --

    /**
     * Whitelist + coerce a content patch against the schema. Anything not
     * in the schema is dropped; strings are trimmed, length-capped and
     * URL fields restricted to http(s)/tel/mailto/# anchors.
     * Returns [sanitizedContent, errors[]].
     */
    public static function sanitize(array $patch): array
    {
        $errors = [];
        $out = [];
        foreach (self::SECTIONS as $section => $def) {
            if (! array_key_exists($section, $patch) || ! is_array($patch[$section])) {
                continue;
            }
            $clean = self::sanitizeFields(self::fields($section), $patch[$section], $section, $errors);
            if ($clean !== []) {
                $out[$section] = $clean;
            }
        }
        return [$out, $errors];
    }

    private static function sanitizeFields(array $fields, array $values, string $prefix, array &$errors): array
    {
        $out = [];
        foreach ($fields as $name => $def) {
            if (! array_key_exists($name, $values)) {
                continue;
            }
            $path = "{$prefix}.{$name}";
            $v = $values[$name];
            switch ($def['type'] ?? 'text') {
                case 'items':
                    if (! is_array($v)) {
                        $errors[] = "{$path} must be a list";
                        break;
                    }
                    $items = [];
                    foreach (array_slice(array_values($v), 0, (int) ($def['max'] ?? 8)) as $item) {
                        if (! is_array($item)) {
                            continue;
                        }
                        $items[] = self::sanitizeFields($def['fields'] ?? [], $item, "{$path}[]", $errors);
                    }
                    $out[$name] = $items;
                    break;
                case 'link':
                    if (! is_array($v)) {
                        break;
                    }
                    $out[$name] = self::sanitizeFields($def['fields'] ?? [], $v, $path, $errors);
                    break;
                case 'pagemap':
                    // page-slug-keyed map of per-page meta: keys must look
                    // like manifest slugs ('' is home), values whitelisted
                    // to the declared sub-fields. Unknown keys/fields drop.
                    if (! is_array($v)) {
                        break;
                    }
                    $pages = [];
                    foreach ($v as $pageSlug => $vals) {
                        if (count($pages) >= 20) {
                            break;
                        }
                        $pageSlug = (string) $pageSlug;
                        if (! preg_match('/^[a-z0-9\/_-]*(\{[a-z]+\})?[a-z0-9\/_-]*$/', $pageSlug) || strlen($pageSlug) > 60) {
                            continue;
                        }
                        if (! is_array($vals)) {
                            continue;
                        }
                        $clean = self::sanitizeFields($def['fields'] ?? [], $vals, "{$path}.{$pageSlug}", $errors);
                        if ($clean !== []) {
                            $pages[$pageSlug] = $clean;
                        }
                    }
                    $out[$name] = $pages;
                    break;
                case 'image':
                case 'url':
                    $v = self::str($v, $def['max'] ?? 500);
                    $out[$name] = self::safeUrl($v);
                    break;
                case 'palette':
                    $out[$name] = preg_replace('/[^a-z0-9-]/', '', strtolower(self::str($v, $def['max'] ?? 40)));
                    break;
                default:
                    $s = self::str($v, $def['max'] ?? 200);
                    // kind=gsc accepts the whole pasted meta tag and keeps
                    // just the verification token.
                    if (($def['kind'] ?? '') === 'gsc') {
                        $s = self::extractGscToken($s);
                    }
                    if (($def['kind'] ?? '') === 'ga4') {
                        $s = strtoupper($s);
                    }
                    // pattern-validated fields (e.g. GA4 ID) fail loudly —
                    // the bad value is dropped so it never renders.
                    if ($s !== '' && isset($def['pattern']) && ! preg_match($def['pattern'], $s)) {
                        $errors[] = "{$path} has an invalid format";
                        break;
                    }
                    $out[$name] = $s;
            }
        }
        return $out;
    }

    /** Pull the token out of a pasted GSC meta tag (or keep a bare token). */
    private static function extractGscToken(string $s): string
    {
        if ($s === '') {
            return '';
        }
        if (preg_match('/content=["\']([^"\']+)["\']/', $s, $m)) {
            $s = $m[1];
        }
        // Verification tokens are url-safe base64-ish; strip anything else.
        return preg_match('/^[A-Za-z0-9_\-]{10,128}$/', $s) ? $s : '';
    }

    /**
     * Whitelist layout overrides against a manifest.
     *
     * Input shape:  ['pages' => [pageSlug => ['order' => [sectionKey…],
     *                                        'hidden' => [sectionKey…]]]]
     * Page slugs and section keys must exist in the manifest; 'seo' can
     * never be reordered/hidden. Unknown pages, unknown sections and
     * non-permutation 'order' values are dropped entirely (never
     * partially trusted). Returns a clean doc, [] = no overrides.
     */
    public static function sanitizeLayout(array $layout, array $manifest): array
    {
        $pages   = $manifest['pages'] ?? [];
        $out     = ['pages' => []];
        $inPages = $layout['pages'] ?? [];
        if (! is_array($inPages)) {
            return [];
        }
        foreach ($inPages as $pageSlug => $o) {
            if (! isset($pages[$pageSlug]) || ! is_array($o)) {
                continue;
            }
            // Sections declared on this page (entries may carry variants).
            $keys = [];
            foreach (($pages[$pageSlug]['sections'] ?? []) as $entry) {
                $k = is_array($entry) ? ($entry['section'] ?? '') : $entry;
                if ($k !== '') {
                    $keys[] = $k;
                }
            }
            $clean = [];

            if (isset($o['hidden']) && is_array($o['hidden'])) {
                $hidden = array_values(array_intersect(array_unique(array_map('strval', $o['hidden'])), $keys));
                // Hiding every section would blank the page — refuse.
                if ($hidden !== [] && count($hidden) < count($keys)) {
                    $clean['hidden'] = $hidden;
                }
            }
            if (isset($o['order']) && is_array($o['order'])) {
                $order = array_values(array_unique(array_map('strval', $o['order'])));
                // Only a full permutation of the page's sections is a valid
                // order — partial lists can't describe where leftovers go.
                if (count($order) === count($keys) && count(array_diff($keys, $order)) === 0) {
                    $clean['order'] = $order;
                }
            }
            if ($clean !== []) {
                $out['pages'][$pageSlug] = $clean;
            }
        }
        return $out['pages'] === [] ? [] : $out;
    }

    /**
     * Remove demo-sourced values from a content doc for non-demo renders.
     *
     * New drafts no longer seed the preset into `content`, but drafts
     * created before that change carry preset fiction merged with real
     * user input. For those legacy docs we can only approximate origin:
     * any value identical to the theme's preset counts as demo data and
     * is dropped. User values that differ from the preset always survive;
     * the edge case (a user verbatim-copying a demo string) is documented
     * in the rollout decision log.
     *
     * '_' prefixed keys (_examples/_demo/_preview/…) are internal render
     * markers and never customer content, so they are dropped too. Keys
     * that do not exist in the preset (anything the user could only have
     * typed, e.g. 'layout' overrides) are always kept.
     */
    public static function stripDemo(array $content, array $preset): array
    {
        $out = [];
        foreach ($content as $key => $v) {
            if (str_starts_with((string) $key, '_')) {
                continue;
            }
            if (! array_key_exists($key, $preset)) {
                $out[$key] = $v;
                continue;
            }
            $r = self::subtractPreset($v, $preset[$key]);
            if ($r !== [] && $r !== null) {
                $out[$key] = $r;
            }
        }
        return $out;
    }

    /**
     * Ghost defaults for the builder preview: start from the preset so the
     * template looks complete, then overlay the customer's real content.
     * Empty scalars fall back to the preset (field untouched); populated
     * lists replace preset lists wholesale (the user manages their own
     * services/reviews/etc., never merges index-by-index with fiction).
     * Builder preview only — never persisted, never on live/share renders.
     */
    public static function ghostMerge(array $preset, array $user): array
    {
        $out = $preset;
        foreach ($user as $k => $v) {
            if (is_string($k) && str_starts_with($k, '_')) {
                continue;
            }
            if (is_array($v) && isset($out[$k]) && is_array($out[$k])) {
                $isList = array_values($v) === $v && $v !== [];
                $out[$k] = $isList ? $v : self::ghostMerge($out[$k], $v);
                continue;
            }
            if ($v === '' || $v === null) {
                continue; // untouched field → keep the preset's value
            }
            $out[$k] = $v;
        }
        return $out;
    }

    /** Recursive preset subtraction — equal values become null. */
    private static function subtractPreset(mixed $v, mixed $p): mixed
    {
        if (is_array($v) && is_array($p)) {
            $out = [];
            foreach ($v as $k => $vv) {
                $r = array_key_exists($k, $p) ? self::subtractPreset($vv, $p[$k]) : $vv;
                if ($r !== [] && $r !== null) {
                    $out[$k] = $r;
                }
            }
            return $out;
        }
        return $v === $p ? null : $v;
    }

    private static function str(mixed $v, int $max): string
    {
        if (! is_scalar($v)) {
            return '';
        }
        $v = trim((string) $v);
        return mb_strlen($v) > $max ? mb_substr($v, 0, $max) : $v;
    }

    /** Only http(s), tel:, mailto: and in-page anchors make it through. */
    public static function safeUrl(string $url): string
    {
        if ($url === '') {
            return '';
        }
        if (str_starts_with($url, '#') || str_starts_with($url, '/')) {
            return $url;
        }
        if (preg_match('#^(https?://|tel:|mailto:)#i', $url)) {
            return $url;
        }
        return '';
    }

    // ------------------------------------------------------- validation --

    /**
     * Validate a manifest structure. Returns a list of problems ([] = OK).
     * Used by the manifest test to keep every theme honest.
     */
    public static function validateManifest(array $m, string $slug): array
    {
        $problems = [];
        foreach (['name', 'industry', 'type', 'palettes', 'fonts', 'pages'] as $key) {
            if (empty($m[$key])) {
                $problems[] = "{$slug}: missing '{$key}'";
            }
        }
        if (! in_array($m['type'] ?? '', ['landing', 'full'], true)) {
            $problems[] = "{$slug}: type must be landing|full";
        }
        foreach (($m['palettes'] ?? []) as $pName => $pal) {
            foreach (['bg', 'ink', 'primary', 'on_primary', 'accent', 'surface', 'muted'] as $c) {
                if (empty($pal[$c]) || ! preg_match('/^#[0-9a-fA-F]{6}$/', (string) $pal[$c])) {
                    $problems[] = "{$slug}: palette '{$pName}' needs hex '{$c}'";
                }
            }
        }
        foreach (($m['fonts'] ?? []) as $fKey => $fVal) {
            if (! in_array($fKey, ['heading', 'body', 'import'], true)) {
                $problems[] = "{$slug}: unknown font key '{$fKey}'";
            }
        }
        $sections = $m['sections'] ?? [];
        foreach ($sections as $key => $sec) {
            if (! self::has($key)) {
                $problems[] = "{$slug}: unknown section '{$key}'";
                continue;
            }
            $variant = $sec['variant'] ?? 'default';
            $file = APPPATH . "Templates/Sections/{$key}/{$variant}.php";
            if (! is_file($file)) {
                $problems[] = "{$slug}: {$key}/{$variant}.php not found";
            }
            foreach (($sec['fields'] ?? []) as $f) {
                if (! isset(self::fields($key)[$f])) {
                    $problems[] = "{$slug}: {$key}.{$f} is not in the schema";
                }
            }
        }
        $pages = $m['pages'] ?? [];
        if ($pages === []) {
            $problems[] = "{$slug}: no pages";
        }
        $seen = [];
        foreach ($pages as $slugPage => $page) {
            if (! preg_match('/^[a-z0-9\/_-]*(\{[a-z]+\})?[a-z0-9\/_-]*$/', $slugPage)) {
                $problems[] = "{$slug}: bad page slug '{$slugPage}'";
            }
            if (isset($seen[$slugPage])) {
                $problems[] = "{$slug}: duplicate page '{$slugPage}'";
            }
            $seen[$slugPage] = true;
            foreach (($page['sections'] ?? []) as $i => $entry) {
                // Entries may be a section key or ['section'=>k,'variant'=>v]
                // for a per-page variant override (e.g. services detail).
                $sKey = is_array($entry) ? ($entry['section'] ?? '') : $entry;
                if (! isset($sections[$sKey])) {
                    $problems[] = "{$slug}: page '{$slugPage}' section #{$i} '{$sKey}' not declared";
                    continue;
                }
                if (is_array($entry) && ! empty($entry['variant'])) {
                    $vFile = APPPATH . "Templates/Sections/{$sKey}/{$entry['variant']}.php";
                    if (! is_file($vFile)) {
                        $problems[] = "{$slug}: {$sKey}/{$entry['variant']}.php not found";
                    }
                }
            }
        }
        return $problems;
    }
}
