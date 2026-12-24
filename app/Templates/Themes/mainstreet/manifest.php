<?php
/** Mainstreet — landing page manifest. Friendly local-business page:
 *  centered hero, service cards, photo gallery, reviews, band CTA. */
return [
    'name'     => 'Mainstreet',
    'type'     => 'landing',
    'tier'     => 'standard',
    'sections' => [
        'hero'     => ['variant' => 'centered'],
        'services' => ['variant' => 'cards'],
        'gallery'  => ['variant' => 'grid'],
        'reviews'  => ['variant' => 'cards'],
        'about'    => ['variant' => 'split'],
        'cta'      => ['variant' => 'band'],
        'contact'  => ['variant' => 'split'],
        'seo'      => ['variant' => 'default'],
    ],
    'pages' => [
        '' => ['title' => 'Home', 'sections' => [
            'hero', 'services', 'gallery', 'reviews', 'about', 'cta', 'contact',
        ]],
    ],
    'features' => ['blog' => 'unavailable', 'shop' => 'unavailable'],
];
