<?php
/** Lumen — shared theme data. Portrait & commercial studio: confident
 *  geometric type, crisp studio palettes with a golden-hour warm option. */
return [
    'industry' => 'photography',
    'fonts'    => [
        'heading' => 'Space Grotesk, system-ui, sans-serif',
        'body'    => 'Inter, system-ui, sans-serif',
        'import'  => 'https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&family=Inter:wght@400;500;600&display=swap',
    ],
    'style'    => ['nav' => 'solid', 'radius' => '0.5rem', 'tone' => 'crisp'],
    'palettes' => [
        'signature' => [
            'label' => 'Studio White', 'bg' => '#fafafa', 'ink' => '#17181c',
            'primary' => '#3b4fd8', 'on_primary' => '#ffffff',
            'accent' => '#b45309', 'surface' => '#f0f0f2', 'muted' => '#565b66',
        ],
        'golden' => [
            'label' => 'Golden Hour', 'bg' => '#fbf5ec', 'ink' => '#2a2118',
            'primary' => '#8c5a1e', 'on_primary' => '#ffffff',
            'accent' => '#a16207', 'surface' => '#f3ead9', 'muted' => '#6d6357',
        ],
        'slate' => [
            'label' => 'Slate Studio', 'bg' => '#1a1d24', 'ink' => '#eef0f5',
            'primary' => '#8fa3f5', 'on_primary' => '#14161c',
            'accent' => '#e0a458', 'surface' => '#23262f', 'muted' => '#9aa0ad',
        ],
    ],
];
