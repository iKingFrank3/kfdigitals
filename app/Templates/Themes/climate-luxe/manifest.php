<?php
/** Climate Luxe — landing page manifest. Editorial split hero,
 *  numbered service rows, pull-quote reviews, elegant CTA. */
return [
    'name'     => 'Climate Luxe',
    'type'     => 'landing',
    'tier'     => 'premium',
    'sections' => [
        'hero'     => ['variant' => 'refined'],
        'services' => ['variant' => 'list'],
        'stats'    => ['variant' => 'minimal'],
        'reviews'  => ['variant' => 'quote'],
        'about'    => ['variant' => 'split'],
        'cta'      => ['variant' => 'elegant'],
        'contact'  => ['variant' => 'split'],
        'seo'      => ['variant' => 'default'],
    ],
    'pages' => [
        '' => ['title' => 'Home', 'sections' => [
            'hero', 'services', 'stats', 'reviews', 'about', 'cta', 'contact',
        ]],
    ],
    'features' => ['blog' => 'unavailable', 'shop' => 'unavailable'],
];
