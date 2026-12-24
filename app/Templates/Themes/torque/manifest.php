<?php
/** Torque Auto — landing page manifest. Urgent hero, stat band, icon
 *  service cards, starred reviews, band CTA — same bones as Comfort Pro,
 *  different skin. */
return [
    'name'     => 'Torque Auto',
    'type'     => 'landing',
    'tier'     => 'standard',
    'sections' => [
        'hero'     => ['variant' => 'urgent'],
        'stats'    => ['variant' => 'band'],
        'services' => ['variant' => 'cards'],
        'reviews'  => ['variant' => 'cards'],
        'about'    => ['variant' => 'split'],
        'cta'      => ['variant' => 'band'],
        'contact'  => ['variant' => 'split'],
        'seo'      => ['variant' => 'default'],
    ],
    'pages' => [
        '' => ['title' => 'Home', 'sections' => [
            'hero', 'stats', 'services', 'reviews', 'about', 'cta', 'contact',
        ]],
    ],
    'features' => ['blog' => 'unavailable', 'shop' => 'unavailable'],
];
