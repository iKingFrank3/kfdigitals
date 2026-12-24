<?php
/** Mercantile — full website manifest. Home / Shop / Reviews / About /
 *  Contact / Blog. Product grid lives on its own page too. */
return [
    'name'     => 'Mercantile',
    'type'     => 'full',
    'tier'     => 'standard',
    'sections' => [
        'hero'     => ['variant' => 'centered'],
        'shop'     => ['variant' => 'collection'],
        'services' => ['variant' => 'cards'],
        'reviews'  => ['variant' => 'cards'],
        'about'    => ['variant' => 'split'],
        'faq'      => ['variant' => 'list'],
        'cta'      => ['variant' => 'elegant'],
        'contact'  => ['variant' => 'split'],
        'blog'     => ['variant' => 'grid'],
        'seo'      => ['variant' => 'default'],
    ],
    'pages' => [
        ''                    => ['title' => 'Home', 'banner' => false, 'sections' => [
            'hero', 'shop', 'services', 'reviews', 'about', 'cta',
        ]],
        'shop'                => ['title' => 'Shop', 'sections' => ['shop', 'cta']],
        'reviews'             => ['title' => 'Reviews', 'sections' => ['reviews', 'cta']],
        'about'               => ['title' => 'About', 'sections' => ['about', 'faq', 'cta']],
        'contact'             => ['title' => 'Contact', 'sections' => ['contact', 'faq']],
        'blog'                => ['title' => 'Journal', 'sections' => ['blog']],
    ],
    'features' => ['blog' => 'included', 'shop' => 'included'],
];
