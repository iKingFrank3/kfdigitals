<?php
/** Lumen — landing page manifest. Portrait & commercial studio one-pager:
 *  refined split hero, session cards, photo grid, stats, starred reviews. */
return [
    'name'     => 'Lumen',
    'type'     => 'landing',
    'tier'     => 'standard',
    'sections' => [
        'hero'     => ['variant' => 'refined'],
        'services' => ['variant' => 'cards'],
        'gallery'  => ['variant' => 'grid'],
        'stats'    => ['variant' => 'minimal'],
        'reviews'  => ['variant' => 'cards'],
        'about'    => ['variant' => 'split'],
        'cta'      => ['variant' => 'band'],
        'contact'  => ['variant' => 'split'],
        'seo'      => ['variant' => 'default'],
    ],
    'pages' => [
        '' => ['title' => 'Home', 'sections' => [
            'hero', 'services', 'gallery', 'stats', 'reviews', 'about', 'cta', 'contact',
        ]],
    ],
    'features' => ['blog' => 'unavailable', 'shop' => 'unavailable'],
];
