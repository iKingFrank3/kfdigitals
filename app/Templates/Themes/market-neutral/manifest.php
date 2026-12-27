<?php
/** Market Neutral — KF-operated market asset landing page. Deliberately
 *  generic service-market design: no niche-specific theming, no reviews
 *  section (KF assets never fabricate testimonials), no fake contact
 *  identity. Truthful local service content only. */
return [
    'name'     => 'Market Neutral',
    'type'     => 'landing',
    'tier'     => 'internal',
    'sections' => [
        'hero'     => ['variant' => 'centered'],
        'services' => ['variant' => 'cards'],
        'about'    => ['variant' => 'split'],
        'cta'      => ['variant' => 'band'],
        'contact'  => ['variant' => 'split'],
        'seo'      => ['variant' => 'default'],
    ],
    'pages' => [
        '' => ['title' => 'Home', 'sections' => [
            'hero', 'services', 'about', 'cta', 'contact',
        ]],
    ],
    'features' => ['blog' => 'unavailable', 'shop' => 'unavailable'],
];
