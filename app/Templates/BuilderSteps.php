<?php

namespace App\Templates;

/**
 * Turns a manifest into the guided-builder step list — the same list the
 * /create/{code} view renders and the tests assert on, so the buyer is
 * never asked for a field the template doesn't render.
 *
 * Step kinds:
 *   basics   → brand name/tagline/city
 *   look     → palette picker + logo upload
 *   section  → the fields a manifest section uses (schema-driven inputs)
 *   save     → email gate
 *   launch   → web address + plan picker + done-for-you services + checkout
 *
 * A manifest may declare 'builder' => [ordered step list] to override;
 * otherwise the conventional order below is generated from the sections
 * actually used across all pages.
 */
class BuilderSteps
{
    /** Conventional section → step mapping, in builder order. */
    private const SECTION_ORDER = [
        'hero'     => 'Your hero',
        'services' => 'Your services',
        'shop'     => 'Your products',
        'about'    => 'About you',
        'gallery'  => 'Your work',
        'reviews'  => 'Reviews',
        'team'     => 'Your team',
        'faq'      => 'FAQ',
    ];

    /**
     * @return array<int,array{kind:string,key:string,title:string,
     *   sub:string,fields?:array,target:array}>
     */
    public static function for(array $manifest): array
    {
        $steps = [];
        $top = ['kind' => 'top'];

        // 1. basics — the identity fields every site needs.
        $steps[] = [
            'kind' => 'basics', 'key' => 'basics',
            'title' => "What's your business called?",
            'sub'   => "We'll put it right on your website.",
            'target' => $top,
        ];

        // 2. look — palette + logo.
        $steps[] = [
            'kind' => 'look', 'key' => 'look',
            'title' => 'Pick your look',
            'sub'   => 'Curated colors and your logo. Fonts and layout are part of the design.',
            'target' => $top,
        ];

        // 3+. content sections — in manifest-declared order of appearance.
        $declared = self::sectionOrder($manifest);
        foreach (self::SECTION_ORDER as $section => $title) {
            if (! in_array($section, $declared, true)) {
                continue;
            }
            $fields = self::fieldsFor($manifest, $section);
            if ($fields === []) {
                continue;
            }
            $steps[] = [
                'kind' => 'section', 'key' => $section,
                'title' => $title,
                'sub'   => self::subFor($section),
                'fields' => $fields,
                'target' => [
                    'kind'    => 'section',
                    'section' => $section,
                    'page'    => self::pageFor($manifest, $section),
                ],
            ];
        }

        // Contact details — phone/email/hours land in the footer contact
        // line and the structured business data Google reads. Service area
        // + storefront feed local SEO (areaServed, the map embed).
        $steps[] = [
            'kind' => 'contact', 'key' => 'contact',
            'title' => 'How do customers reach you?',
            'sub'   => 'Contact details and the tagline shown in your footer.',
            'fields' => array_merge(
                Schema::fieldList('brand', ['tagline', 'phone', 'email', 'address', 'hours', 'service_area', 'storefront']),
                Schema::fieldList('contact', ['instagram'])
            ),
            'target' => ['kind' => 'footer'],
        ];

        // SEO — title + description with honest auto-suggest. No rankings
        // talk, no scores: just the two fields Google actually reads.
        $steps[] = [
            'kind' => 'seo', 'key' => 'seo',
            'title' => 'Get found on Google',
            'sub'   => 'The two lines Google shows when someone finds you. We suggest them from what you already told us — edit freely.',
            'target' => $top,
        ];

        // save gate, then launch.
        $steps[] = [
            'kind' => 'save', 'key' => 'save',
            'title' => 'Looking good!',
            'sub'   => "Save your progress — we'll email you a link back to your site-in-progress.",
            'target' => $top,
        ];
        $steps[] = [
            'kind' => 'launch', 'key' => 'launch',
            'title' => 'Launch your site',
            'sub'   => 'Pick a plan, your web address and any done-for-you help.',
            'target' => $top,
        ];

        return $steps;
    }

    /** First page that renders a section (home first — manifest order). */
    private static function pageFor(array $manifest, string $section): string
    {
        foreach (($manifest['pages'] ?? []) as $slug => $page) {
            foreach (($page['sections'] ?? []) as $entry) {
                $key = is_array($entry) ? ($entry['section'] ?? '') : $entry;
                if ($key === $section) {
                    return (string) $slug;
                }
            }
        }
        return '';
    }

    /** Sections the template renders anywhere, in first-use order. */
    public static function sectionOrder(array $manifest): array
    {
        $order = [];
        foreach (($manifest['pages'] ?? []) as $page) {
            foreach (($page['sections'] ?? []) as $entry) {
                $key = is_array($entry) ? ($entry['section'] ?? '') : $entry;
                if ($key !== '' && ! in_array($key, $order, true)) {
                    $order[] = $key;
                }
            }
        }
        return $order;
    }

    /**
     * Union of fields a section uses across all pages (deduped) — a
     * heading declared once is asked once even on multi-page sites.
     */
    public static function fieldsFor(array $manifest, string $section): array
    {
        $used = $manifest['sections'][$section]['fields'] ?? null;
        $caps = VariantCapabilities::for($section, (string) ($manifest['sections'][$section]['variant'] ?? ''));
        if ($used === null && isset($caps['fields'])) {
            $used = $caps['fields'];
        }
        $out  = [];
        foreach (Schema::fields($section) as $name => $def) {
            if ($used !== null && ! in_array($name, $used, true)) {
                continue;
            }
            if (($def['type'] ?? '') === 'items' && isset($caps['item_fields'])) {
                $def['fields'] = array_intersect_key($def['fields'] ?? [], array_flip($caps['item_fields']));
            }
            // Parent defs keep their 'items' type so the view renders the
            // repeater — flattened "*"-indexed sub-paths can't be saved.
            $out[] = ['path' => "{$section}.{$name}", 'def' => $def, 'section' => $section, 'item' => false];
        }
        return $out;
    }

    private static function subFor(string $section): string
    {
        return match ($section) {
            'hero'     => 'The first thing visitors see.',
            'services' => 'Your main services — up to 8.',
            'about'    => 'Tell people why they should choose you.',
            'gallery'  => 'Show off your best work — up to 9 photos.',
            'reviews'  => 'Paste a few customer reviews.',
            'team'     => 'Put faces to the name.',
            'faq'      => 'Answer the questions you hear most.',
            default    => '',
        };
    }
}
