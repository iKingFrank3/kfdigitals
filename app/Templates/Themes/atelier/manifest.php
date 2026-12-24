<?php
/** Atelier — landing page manifest. Fine-art photography one-pager:
 *  full-bleed centered hero, collections index, masonry portfolio,
 *  pull-quote reviews. Premium tier. */
return [
    'name'     => 'Atelier',
    'type'     => 'landing',
    'tier'     => 'premium',
    'sections' => [
        'hero'     => ['variant' => 'centered'],
        'services' => ['variant' => 'columns'],
        'gallery'  => ['variant' => 'masonry'],
        'reviews'  => ['variant' => 'quote'],
        'about'    => ['variant' => 'split'],
        'cta'      => ['variant' => 'elegant'],
        'contact'  => ['variant' => 'split'],
        'seo'      => ['variant' => 'default'],
    ],
    'pages' => [
        '' => ['title' => 'Home', 'sections' => [
            'hero', 'services', 'gallery', 'reviews', 'about', 'cta', 'contact',
        ]],
    ],
    'features' => ['blog' => 'unavailable', 'shop' => 'unavailable'],
];
