<?php
/** Atelier — full website manifest. Home / Portfolio / Collections +
 *  detail / About / Reviews / Journal / Contact. Premium tier. */
return [
    'name'     => 'Atelier',
    'type'     => 'full',
    'tier'     => 'premium',
    'sections' => [
        'hero'     => ['variant' => 'centered'],
        'services' => ['variant' => 'columns'],
        'gallery'  => ['variant' => 'masonry'],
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
            'hero', 'gallery', 'services', 'reviews', 'about', 'cta',
        ]],
        'portfolio'           => ['title' => 'Portfolio', 'sections' => ['gallery', 'cta']],
        'services'            => ['title' => 'Collections', 'sections' => ['services', 'cta']],
        'services/{service}'  => ['title' => 'Collection', 'nav' => false, 'sections' => [
            ['section' => 'services', 'variant' => 'detail'], 'cta',
        ]],
        'about'               => ['title' => 'The Atelier', 'sections' => ['about', 'team', 'faq', 'cta']],
        'reviews'             => ['title' => 'Kind Words', 'sections' => ['reviews', 'cta']],
        'blog'                => ['title' => 'The Journal', 'sections' => ['blog']],
        'contact'             => ['title' => 'Enquire', 'sections' => ['contact', 'faq']],
    ],
    'features' => ['blog' => 'included', 'shop' => 'unavailable'],
];
