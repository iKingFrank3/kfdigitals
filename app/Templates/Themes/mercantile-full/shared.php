<?php
/** Mercantile — shared theme data. Clean modern retail: geometric sans,
 *  crisp white palettes, product-forward. */
return [
    'industry' => 'retail',
    'fonts'    => [
        'heading' => 'Sora, system-ui, sans-serif',
        'body'    => 'Inter, system-ui, sans-serif',
        'import'  => 'https://fonts.googleapis.com/css2?family=Sora:wght@500;600;700&family=Inter:ital,wght@0,400;0,500;0,600;1,400&display=swap',
    ],
    'style'    => ['nav' => 'solid', 'radius' => '0.625rem', 'tone' => 'clean'],
    'palettes' => [
        'signature' => [
            'label' => 'Boutique', 'bg' => '#ffffff', 'ink' => '#18181b',
            'primary' => '#18181b', 'on_primary' => '#ffffff',
            'accent' => '#c2582e', 'surface' => '#f6f4f0', 'muted' => '#606066',
        ],
        'blush' => [
            'label' => 'Blush', 'bg' => '#fdf8f6', 'ink' => '#33272e',
            'primary' => '#9d3a5e', 'on_primary' => '#ffffff',
            'accent' => '#8a6d3b', 'surface' => '#f7ecec', 'muted' => '#6e5f66',
        ],
        'evergreen' => [
            'label' => 'Evergreen', 'bg' => '#10201b', 'ink' => '#f0ede4',
            'primary' => '#c9a24b', 'on_primary' => '#10201b',
            'accent' => '#db8a6b', 'surface' => '#1a2e27', 'muted' => '#93a49b',
        ],
    ],
];
