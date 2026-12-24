<?php
/** Lexington — full website manifest. Home / Practice Areas / detail /
 *  Attorneys / Reviews / About / Contact / Journal. */
return [
    'name'     => 'Lexington',
    'type'     => 'full',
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
        'blog'     => ['variant' => 'grid'],
        'seo'      => ['variant' => 'default'],
    ],
    'pages' => [
        ''                    => ['title' => 'Home', 'banner' => false, 'sections' => [
            'hero', 'services', 'stats', 'team', 'reviews', 'about', 'cta',
        ]],
        'services'            => ['title' => 'Practice Areas', 'sections' => ['services', 'cta']],
        'services/{service}'  => ['title' => 'Practice Area', 'nav' => false, 'sections' => [
            ['section' => 'services', 'variant' => 'detail'], 'cta',
        ]],
        'attorneys'           => ['title' => 'Attorneys', 'sections' => ['team', 'stats', 'cta']],
        'reviews'             => ['title' => 'Client Reviews', 'sections' => ['reviews', 'cta']],
        'about'               => ['title' => 'The Firm', 'sections' => ['about', 'stats', 'faq', 'cta']],
        'contact'             => ['title' => 'Contact', 'sections' => ['contact', 'faq']],
        'blog'                => ['title' => 'Journal', 'sections' => ['blog']],
    ],
    'features' => ['blog' => 'included', 'shop' => 'unavailable'],
];
