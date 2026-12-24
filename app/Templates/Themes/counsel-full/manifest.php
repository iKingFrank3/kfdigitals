<?php
/** Counsel — full website manifest. Same editorial sections across real
 *  pages: Home / Practice Areas / detail / Attorneys / Reviews / About /
 *  Contact / Blog. */
return [
    'name'     => 'Counsel',
    'type'     => 'full',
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
        'about'               => ['title' => 'About the Firm', 'sections' => ['about', 'stats', 'faq', 'cta']],
        'contact'             => ['title' => 'Contact', 'sections' => ['contact', 'faq']],
        'blog'                => ['title' => 'From the Firm', 'sections' => ['blog']],
    ],
    'features' => ['blog' => 'included', 'shop' => 'unavailable'],
];
