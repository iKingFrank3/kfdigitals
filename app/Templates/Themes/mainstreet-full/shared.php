<?php
/** Mainstreet — shared theme data. Warm, friendly main-street local business:
 *  soft serif headings, rounded corners, cream/teal/coral palettes. */
return [
    'industry' => 'general',
    'fonts'    => [
        'heading' => 'DM Serif Display, Georgia, serif',
        'body'    => 'DM Sans, system-ui, sans-serif',
        'import'  => 'https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:ital,wght@0,400;0,500;0,700;1,400&display=swap',
    ],
    'style'    => ['nav' => 'solid', 'radius' => '1rem', 'tone' => 'warm'],
    'palettes' => [
        'signature' => [
            'label' => 'Corner Cream', 'bg' => '#fbf7f0', 'ink' => '#2b2f36',
            'primary' => '#0f766e', 'on_primary' => '#ffffff',
            'accent' => '#e2724f', 'surface' => '#f3ece1', 'muted' => '#5f6670',
        ],
        'market' => [
            'label' => 'Market Day', 'bg' => '#ffffff', 'ink' => '#23282e',
            'primary' => '#b45309', 'on_primary' => '#ffffff',
            'accent' => '#0f766e', 'surface' => '#f8f1e7', 'muted' => '#5a6270',
        ],
        'sage' => [
            'label' => 'Sage', 'bg' => '#f4f6f1', 'ink' => '#26301f',
            'primary' => '#4d7c0f', 'on_primary' => '#ffffff',
            'accent' => '#b45309', 'surface' => '#e8ede2', 'muted' => '#5c6653',
        ],
    ],
];
