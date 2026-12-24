<?php

namespace Config;

/**
 * Declares which builder-editable sections each template actually renders.
 * The builder uses this to only show fields the selected template can display,
 * and tests use it to guard against template drift.
 *
 * Keyed "{dir}/{type}" where type is 'full-site' or 'landing-page'.
 *
 * Capabilities:
 *  - kicker        hero.tagline — the small label above the headline
 *  - testimonials  a testimonials/reviews section
 *  - why_choose_us a "why choose us" bullet/stat section
 */
class TemplateCapabilities
{
    /** @var array<string, array{kicker:bool, testimonials:bool, why_choose_us:bool}> */
    private const MAP = [
        'autoshop/full-site'        => ['kicker' => false, 'testimonials' => true,  'why_choose_us' => false],
        'autoshop/landing-page'     => ['kicker' => false, 'testimonials' => false, 'why_choose_us' => false],
        'ecommerce/full-site'       => ['kicker' => false, 'testimonials' => true,  'why_choose_us' => false],
        'ecommerce/landing-page'    => ['kicker' => false, 'testimonials' => false, 'why_choose_us' => false],
        'hairstylist/full-site'     => ['kicker' => true,  'testimonials' => true,  'why_choose_us' => false],
        'hairstylist/landing-page'  => ['kicker' => true,  'testimonials' => true,  'why_choose_us' => false],
        'hvac/full-site'            => ['kicker' => false, 'testimonials' => true,  'why_choose_us' => true],
        'hvac/landing-page'         => ['kicker' => false, 'testimonials' => false, 'why_choose_us' => true],
        'hvac-luxury/full-site'     => ['kicker' => true,  'testimonials' => true,  'why_choose_us' => false],
        'hvac-luxury/landing-page'  => ['kicker' => true,  'testimonials' => true,  'why_choose_us' => false],
        'lawyers/full-site'         => ['kicker' => true,  'testimonials' => true,  'why_choose_us' => false],
        'lawyers/landing-page'      => ['kicker' => true,  'testimonials' => false, 'why_choose_us' => false],
        'lawyers-prestige/full-site'=> ['kicker' => true,  'testimonials' => true,  'why_choose_us' => false],
        'lawyers-prestige/landing-page' => ['kicker' => true, 'testimonials' => false, 'why_choose_us' => false],
        'starter/full-site'         => ['kicker' => true,  'testimonials' => true,  'why_choose_us' => false],
        'starter/landing-page'      => ['kicker' => true,  'testimonials' => false, 'why_choose_us' => false],
    ];

    private const DEFAULTS = ['kicker' => false, 'testimonials' => false, 'why_choose_us' => false];

    /**
     * Capabilities for a template. DB slugs like 'hvac-full' resolve to the
     * shared dir with the suffix stripped — mirrors FunnelController::renderTemplate.
     *
     * @return array{kicker:bool, testimonials:bool, why_choose_us:bool}
     */
    public static function for(string $slug, string $type): array
    {
        $dir = $slug;
        if (str_ends_with($dir, '-full')) {
            $dir = substr($dir, 0, -5);
        }
        return self::MAP["{$dir}/{$type}"] ?? self::DEFAULTS;
    }

    /** Every declared "{dir}/{type}" pair — for tests iterating all templates. */
    public static function all(): array
    {
        return self::MAP;
    }
}
