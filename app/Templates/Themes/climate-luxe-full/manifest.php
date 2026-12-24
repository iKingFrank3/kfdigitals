<?php
/** Climate Luxe — full website manifest. Same page structure as the
 *  standard full site, expressed in the refined variant set. */
return [
    'name'     => 'Climate Luxe',
    'type'     => 'full',
    'tier'     => 'premium',
    'sections' => [
        'hero'     => ['variant' => 'refined'],
        'services' => ['variant' => 'list'],
        'stats'    => ['variant' => 'minimal'],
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
            'hero', 'services', 'stats', 'reviews', 'about', 'cta',
        ]],
        'services'            => ['title' => 'Services', 'sections' => ['services', 'cta']],
        'services/{service}'  => ['title' => 'Service', 'nav' => false, 'sections' => [
            ['section' => 'services', 'variant' => 'detail'], 'cta',
        ]],
        'reviews'             => ['title' => 'Reviews', 'sections' => ['reviews', 'stats', 'cta']],
        'about'               => ['title' => 'About', 'sections' => ['about', 'stats', 'faq', 'cta']],
        'contact'             => ['title' => 'Contact', 'sections' => ['contact', 'faq']],
        'blog'                => ['title' => 'Blog', 'sections' => ['blog']],
    ],
    'features' => ['blog' => 'included', 'shop' => 'unavailable'],
];
