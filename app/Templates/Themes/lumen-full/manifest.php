<?php
/** Lumen — full website manifest. Home / Sessions + detail / Portfolio /
 *  About / Field Notes / Contact. */
return [
    'name'     => 'Lumen',
    'type'     => 'full',
    'tier'     => 'standard',
    'sections' => [
        'hero'     => ['variant' => 'refined'],
        'services' => ['variant' => 'cards'],
        'gallery'  => ['variant' => 'grid'],
        'stats'    => ['variant' => 'minimal'],
        'reviews'  => ['variant' => 'cards'],
        'about'    => ['variant' => 'split'],
        'team'     => ['variant' => 'grid'],
        'faq'      => ['variant' => 'list'],
        'cta'      => ['variant' => 'band'],
        'contact'  => ['variant' => 'split'],
        'blog'     => ['variant' => 'grid'],
        'seo'      => ['variant' => 'default'],
    ],
    'pages' => [
        ''                    => ['title' => 'Home', 'banner' => false, 'sections' => [
            'hero', 'services', 'gallery', 'stats', 'reviews', 'cta',
        ]],
        'services'            => ['title' => 'Sessions', 'sections' => ['services', 'stats', 'cta']],
        'services/{service}'  => ['title' => 'Session', 'nav' => false, 'sections' => [
            ['section' => 'services', 'variant' => 'detail'], 'cta',
        ]],
        'portfolio'           => ['title' => 'Portfolio', 'sections' => ['gallery', 'cta']],
        'about'               => ['title' => 'The Studio', 'sections' => ['about', 'team', 'faq', 'cta']],
        'reviews'             => ['title' => 'Reviews', 'sections' => ['reviews', 'cta']],
        'blog'                => ['title' => 'Field Notes', 'sections' => ['blog']],
        'contact'             => ['title' => 'Book a Session', 'sections' => ['contact', 'faq']],
    ],
    'features' => ['blog' => 'included', 'shop' => 'unavailable'],
];
