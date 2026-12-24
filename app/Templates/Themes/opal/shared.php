<?php
/** Opal — shared theme data. Soft-luxe salon & beauty: thin editorial
 *  display type, blush/cream/noir-glam palettes, generous rounding. */
return [
    'industry' => 'beauty',
    'fonts'    => [
        'heading' => 'Italiana, Georgia, serif',
        'body'    => 'Manrope, system-ui, sans-serif',
        'import'  => 'https://fonts.googleapis.com/css2?family=Italiana&family=Manrope:wght@400;500;600;700&display=swap',
    ],
    'style'    => ['nav' => 'solid', 'radius' => '1.25rem', 'tone' => 'soft-luxe'],
    'palettes' => [
        'signature' => [
            'label' => 'Blush Silk', 'bg' => '#faf6f2', 'ink' => '#2e2a2b',
            'primary' => '#9d5c66', 'on_primary' => '#ffffff',
            'accent' => '#8a5a44', 'surface' => '#f2e9e4', 'muted' => '#6f6566',
        ],
        'noir' => [
            'label' => 'Noir Glam', 'bg' => '#191517', 'ink' => '#f0e9e6',
            'primary' => '#c99a8f', 'on_primary' => '#191517',
            'accent' => '#d4b08c', 'surface' => '#241f22', 'muted' => '#a79a96',
        ],
        'porcelain' => [
            'label' => 'Porcelain', 'bg' => '#ffffff', 'ink' => '#26222c',
            'primary' => '#5b4a6e', 'on_primary' => '#ffffff',
            'accent' => '#b76e79', 'surface' => '#f5f2f4', 'muted' => '#675f6d',
        ],
    ],
];
