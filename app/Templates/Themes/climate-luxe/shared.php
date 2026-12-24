<?php
/** Climate Luxe — shared theme data. Premium, dark, refined HVAC line. */
return [
    'industry' => 'hvac',
    'fonts'    => [
        'heading' => 'Marcellus, Georgia, serif',
        'body'    => 'Inter, system-ui, sans-serif',
        'import'  => 'https://fonts.googleapis.com/css2?family=Marcellus&family=Inter:wght@300;400;500;600&display=swap',
    ],
    'style'    => ['nav' => 'transparent', 'radius' => '0.25rem', 'tone' => 'refined'],
    'palettes' => [
        'noir' => [
            'label' => 'Noir & Gold', 'bg' => '#0a0a0a', 'ink' => '#f5f0e8',
            'primary' => '#c9a227', 'on_primary' => '#0a0a0a',
            'accent' => '#d4af37', 'surface' => '#161616', 'muted' => '#a3a3a3',
        ],
        'slate' => [
            'label' => 'Slate & Bronze', 'bg' => '#14181d', 'ink' => '#e8e6e1',
            'primary' => '#b08d57', 'on_primary' => '#10151a',
            'accent' => '#8fa3ad', 'surface' => '#1d232a', 'muted' => '#8a939c',
        ],
        'porcelain' => [
            'label' => 'Porcelain', 'bg' => '#faf8f5', 'ink' => '#1a1a1a',
            'primary' => '#8a6d3b', 'on_primary' => '#ffffff',
            'accent' => '#b08d57', 'surface' => '#f0ece5', 'muted' => '#6b7280',
        ],
    ],
];
