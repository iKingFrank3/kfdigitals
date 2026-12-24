<?php
/** Opal — full website manifest. Home / Services / detail / Stylists /
 *  Portfolio / Reviews / About / Contact / Blog. */
return [
    'name'     => 'Opal',
    'type'     => 'full',
    'tier'     => 'standard',
    'sections' => [
        'hero'     => ['variant' => 'refined'],
        'services' => ['variant' => 'list'],
        'gallery'  => ['variant' => 'grid'],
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
            'hero', 'services', 'gallery', 'reviews', 'about', 'cta',
        ]],
        'services'            => ['title' => 'Services', 'sections' => ['services', 'cta']],
        'services/{service}'  => ['title' => 'Service', 'nav' => false, 'sections' => [
            ['section' => 'services', 'variant' => 'detail'], 'cta',
        ]],
        'stylists'            => ['title' => 'Our Stylists', 'sections' => ['team', 'cta']],
        'gallery'             => ['title' => 'Portfolio', 'sections' => ['gallery', 'cta']],
        'reviews'             => ['title' => 'Client Love', 'sections' => ['reviews', 'cta']],
        'about'               => ['title' => 'About', 'sections' => ['about', 'faq', 'cta']],
        'contact'             => ['title' => 'Contact', 'sections' => ['contact', 'faq']],
        'blog'                => ['title' => 'Journal', 'sections' => ['blog']],
    ],
    'features' => ['blog' => 'included', 'shop' => 'unavailable'],
];
