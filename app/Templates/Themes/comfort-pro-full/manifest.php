<?php
/** Comfort Pro — full website manifest. Real multi-page site:
 *  Home / Services / service detail / Reviews / About / Contact / Blog. */
return [
    'name'     => 'Comfort Pro',
    'type'     => 'full',
    'tier'     => 'standard',
    'sections' => [
        'hero'     => ['variant' => 'urgent'],
        'stats'    => ['variant' => 'band'],
        'services' => ['variant' => 'cards'],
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
            'hero', 'stats', 'services', 'reviews', 'about', 'cta',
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
