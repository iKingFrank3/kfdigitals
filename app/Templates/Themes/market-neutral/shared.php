<?php
/** Market Neutral — shared theme data. Deliberately generic: clean
 *  sans-serif, neutral slate palette, no niche-specific styling. KF-operated
 *  market assets must look like what they are — factual availability pages,
 *  not fake local businesses with a fabricated visual identity. */
return [
    'industry' => 'general',
    'fonts'    => [
        'heading' => 'Inter, system-ui, sans-serif',
        'body'    => 'Inter, system-ui, sans-serif',
        'import'  => 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap',
    ],
    'style'    => ['nav' => 'solid', 'radius' => '0.75rem', 'tone' => 'neutral'],
    'palettes' => [
        'signature' => [
            'label' => 'Neutral Slate', 'bg' => '#f8fafc', 'ink' => '#0f172a',
            'primary' => '#334155', 'on_primary' => '#ffffff',
            'accent' => '#0284c7', 'surface' => '#f1f5f9', 'muted' => '#64748b',
        ],
    ],
];
