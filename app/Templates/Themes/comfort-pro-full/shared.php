<?php
/** Comfort Pro — shared theme data (industry, palettes, fonts, style).
 *  Bold, urgent, 24/7-energy HVAC line. Merged under manifest.php. */
return [
    'industry' => 'hvac',
    'fonts'    => [
        'heading' => 'Archivo, Arial, sans-serif',
        'body'    => 'Inter, system-ui, sans-serif',
        'import'  => 'https://fonts.googleapis.com/css2?family=Archivo:wght@600;700;800;900&family=Inter:wght@400;500;600;700&display=swap',
    ],
    'style'    => ['nav' => 'solid', 'radius' => '0.75rem', 'tone' => 'bold'],
    'palettes' => [
        'signature' => [
            'label' => 'Signature Navy', 'bg' => '#0b1526', 'ink' => '#f8fafc',
            'primary' => '#f97316', 'on_primary' => '#17110a',
            'accent' => '#fbbf24', 'surface' => '#16213a', 'muted' => '#94a3b8',
        ],
        'daylight' => [
            'label' => 'Daylight', 'bg' => '#ffffff', 'ink' => '#0f172a',
            'primary' => '#ea580c', 'on_primary' => '#ffffff',
            'accent' => '#0ea5e9', 'surface' => '#f1f5f9', 'muted' => '#475569',
        ],
        'midnight' => [
            'label' => 'Emergency Red', 'bg' => '#111827', 'ink' => '#f9fafb',
            'primary' => '#ef4444', 'on_primary' => '#ffffff',
            'accent' => '#f59e0b', 'surface' => '#1f2937', 'muted' => '#9ca3af',
        ],
        'ice' => [
            'label' => 'Ice Blue', 'bg' => '#f0f9ff', 'ink' => '#0c4a6e',
            'primary' => '#0284c7', 'on_primary' => '#ffffff',
            'accent' => '#f97316', 'surface' => '#e0f2fe', 'muted' => '#0369a1',
        ],
    ],
];
