<?php
/** Lexington — shared theme data. Prestige legal line: high-contrast
 *  didone display type over garamond body, midnight/gold/ivory palettes. */
return [
    'industry' => 'legal',
    'fonts'    => [
        'heading' => 'Cormorant Garamond, Georgia, serif',
        'body'    => 'EB Garamond, Georgia, serif',
        'import'  => 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=EB+Garamond:ital,wght@0,400;0,500;1,400&display=swap',
    ],
    'style'    => ['nav' => 'solid', 'radius' => '0.125rem', 'tone' => 'prestige'],
    'palettes' => [
        'signature' => [
            'label' => 'Midnight Brief', 'bg' => '#0d1420', 'ink' => '#ece4d0',
            'primary' => '#c9a24b', 'on_primary' => '#0d1420',
            'accent' => '#b08d57', 'surface' => '#16202f', 'muted' => '#97a0ae',
        ],
        'heritage' => [
            'label' => 'Heritage Ivory', 'bg' => '#f5f0e4', 'ink' => '#1e2430',
            'primary' => '#1e2430', 'on_primary' => '#f5f0e4',
            'accent' => '#8a5a2b', 'surface' => '#eae2d1', 'muted' => '#5e6673',
        ],
        'harvard' => [
            'label' => 'Harvard Crimson', 'bg' => '#fbf8f3', 'ink' => '#231c20',
            'primary' => '#6e1423', 'on_primary' => '#fbf8f3',
            'accent' => '#1f2d4a', 'surface' => '#f1eae0', 'muted' => '#625863',
        ],
    ],
];
