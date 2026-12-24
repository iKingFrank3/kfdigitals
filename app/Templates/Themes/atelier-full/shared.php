<?php
/** Atelier — shared theme data. Fine-art photography: editorial serif type,
 *  film-inspired palettes (ivory, darkroom black, highland sage), no
 *  rounding — images sit sharp like prints. */
return [
    'industry' => 'photography',
    'fonts'    => [
        'heading' => 'Fraunces, Georgia, serif',
        'body'    => 'Inter, system-ui, sans-serif',
        'import'  => 'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&family=Inter:wght@400;500;600&display=swap',
    ],
    'style'    => ['nav' => 'solid', 'radius' => '0', 'tone' => 'editorial'],
    'palettes' => [
        'signature' => [
            'label' => 'Silver Halide', 'bg' => '#f4f1ea', 'ink' => '#1d1b16',
            'primary' => '#1d1b16', 'on_primary' => '#f4f1ea',
            'accent' => '#a97e3f', 'surface' => '#e9e4d8', 'muted' => '#6a6455',
        ],
        'darkroom' => [
            'label' => 'Darkroom', 'bg' => '#141316', 'ink' => '#ece8e1',
            'primary' => '#c8a24a', 'on_primary' => '#141316',
            'accent' => '#c8a24a', 'surface' => '#1e1d22', 'muted' => '#9d968b',
        ],
        'highland' => [
            'label' => 'Highland Mist', 'bg' => '#eef0ec', 'ink' => '#22271f',
            'primary' => '#47543f', 'on_primary' => '#ffffff',
            'accent' => '#b08850', 'surface' => '#e2e6dd', 'muted' => '#5f665c',
        ],
    ],
];
