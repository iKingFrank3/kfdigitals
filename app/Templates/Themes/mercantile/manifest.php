<?php
/** Mercantile — landing page manifest. Clean retail page: centered hero,
 *  product grid, perks rows, reviews, elegant CTA. */
return [
    'name'     => 'Mercantile',
    'type'     => 'landing',
    'tier'     => 'standard',
    'sections' => [
        'hero'     => ['variant' => 'centered'],
        'shop'     => ['variant' => 'collection'],
        'services' => ['variant' => 'cards'],
        'reviews'  => ['variant' => 'cards'],
        'about'    => ['variant' => 'split'],
        'cta'      => ['variant' => 'elegant'],
        'contact'  => ['variant' => 'split'],
        'seo'      => ['variant' => 'default'],
    ],
    'pages' => [
        '' => ['title' => 'Home', 'sections' => [
            'hero', 'shop', 'services', 'reviews', 'about', 'cta', 'contact',
        ]],
    ],
    'features' => ['blog' => 'unavailable', 'shop' => 'included'],
];
