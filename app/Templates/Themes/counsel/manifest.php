<?php
/** Counsel — landing page manifest. Editorial legal line: centered serif
 *  hero, columned practice areas, attorneys, pull-quote reviews, FAQ. */
return [
    'name'     => 'Counsel',
    'type'     => 'landing',
    'tier'     => 'standard',
    'sections' => [
        'hero'     => ['variant' => 'centered'],
        'stats'    => ['variant' => 'minimal'],
        'services' => ['variant' => 'columns'],
        'team'     => ['variant' => 'grid'],
        'reviews'  => ['variant' => 'quote'],
        'about'    => ['variant' => 'split'],
        'faq'      => ['variant' => 'list'],
        'cta'      => ['variant' => 'elegant'],
        'contact'  => ['variant' => 'split'],
        'seo'      => ['variant' => 'default'],
    ],
    'pages' => [
        '' => ['title' => 'Home', 'sections' => [
            'hero', 'stats', 'services', 'team', 'reviews', 'about', 'faq', 'cta', 'contact',
        ]],
    ],
    'features' => ['blog' => 'unavailable', 'shop' => 'unavailable'],
];
