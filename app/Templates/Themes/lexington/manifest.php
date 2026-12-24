<?php
/** Lexington — landing page manifest. Prestige legal: split editorial hero,
 *  columned practice areas, partner roster, pull-quote reviews, FAQ. */
return [
    'name'     => 'Lexington',
    'type'     => 'landing',
    'tier'     => 'premium',
    'sections' => [
        'hero'     => ['variant' => 'refined'],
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
            'hero', 'services', 'stats', 'team', 'reviews', 'about', 'faq', 'cta', 'contact',
        ]],
    ],
    'features' => ['blog' => 'unavailable', 'shop' => 'unavailable'],
];
