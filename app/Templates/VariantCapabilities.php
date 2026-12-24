<?php

namespace App\Templates;

/**
 * Field usage per section variant — the builder only asks for what a
 * variant actually renders (e.g. services/list shows title + text rows,
 * so it never asks for icons).
 *
 * Map entries: "section.variant" => [
 *   'fields'      => [top-level schema field names the variant reads]
 *   'item_fields' => [sub-field names the variant reads inside items]
 * ]
 *
 * Anything unlisted asks for every schema field — the safe default for
 * new variants until they are audited.
 */
class VariantCapabilities
{
    private const MAP = [
        // services/list renders numbered title + text rows (+ price) — no icon.
        'services.list'   => ['item_fields' => ['title', 'text', 'price']],
        // services/detail renders item rows only — no heading/subheading.
        'services.detail' => ['fields' => ['items']],
        // services/columns renders title + text practice areas (+ price) — no icon.
        'services.columns' => ['item_fields' => ['title', 'text', 'price']],
        // gallery/masonry renders image + alt pairs (same as grid; declared
        // so future field additions don't silently leak into the builder).
        'gallery.masonry' => ['item_fields' => ['image', 'alt']],
        // shop variants render heading + owner inventory (title/price/image).
        'shop.grid'       => ['item_fields' => ['title', 'price', 'image']],
        'shop.collection' => ['item_fields' => ['title', 'price', 'image']],
        // contact/split renders heading, form heading + the IG DM button.
        'contact.split'   => ['fields' => ['heading', 'form_heading', 'instagram']],
    ];

    /**
     * Usage declaration for a variant, or null when unmapped (= ask all).
     */
    public static function for(string $section, string $variant): ?array
    {
        return self::MAP["{$section}.{$variant}"] ?? null;
    }
}
