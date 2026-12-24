<?php
/** Mainstreet — full website manifest. Home / Services / detail / Gallery /
 *  Reviews / About / Contact / Blog. */
return [
    'name'     => 'Mainstreet',
    'type'     => 'full',
    'tier'     => 'standard',
    'sections' => [
        'hero'     => ['variant' => 'centered'],
        'services' => ['variant' => 'cards'],
        'gallery'  => ['variant' => 'grid'],
        'reviews'  => ['variant' => 'cards'],
        'about'    => ['variant' => 'split'],
        'faq'      => ['variant' => 'list'],
        'cta'      => ['variant' => 'band'],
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
        'gallery'             => ['title' => 'Our Work', 'sections' => ['gallery', 'cta']],
        'reviews'             => ['title' => 'Reviews', 'sections' => ['reviews', 'cta']],
        'about'               => ['title' => 'About', 'sections' => ['about', 'faq', 'cta']],
        'contact'             => ['title' => 'Contact', 'sections' => ['contact', 'faq']],
        'blog'                => ['title' => 'Blog', 'sections' => ['blog']],
    ],
    'features' => ['blog' => 'included', 'shop' => 'unavailable'],
];
