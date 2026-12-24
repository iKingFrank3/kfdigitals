<?php
/** Comfort Pro — landing page manifest. Single conversion page:
 *  urgent hero → services → proof → about → CTA → contact. */
return [
    'name'     => 'Comfort Pro',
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
