<?php
/** Counsel — shared theme data (industry, palettes, fonts, style).
 *  Editorial, trustworthy legal line: serif type throughout, navy/ivory/
 *  oxblood palettes, sharp corners. Merged under manifest.php. */
return [
    'industry' => 'legal',
    'fonts'    => [
        'heading' => 'Playfair Display, Georgia, serif',
        'body'    => 'Source Serif 4, Georgia, serif',
        'import'  => 'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Source+Serif+4:ital,wght@0,400;0,600;1,400&display=swap',
    ],
    'style'    => ['nav' => 'solid', 'radius' => '0.125rem', 'tone' => 'editorial'],
    'palettes' => [
        'signature' => [
            'label' => 'Ivory & Navy', 'bg' => '#f7f3ea', 'ink' => '#17233f',
            'primary' => '#17233f', 'on_primary' => '#f7f3ea',
            'accent' => '#7a1f2b', 'surface' => '#efe9db', 'muted' => '#55606f',
        ],
        'chambers' => [
            'label' => 'Chambers', 'bg' => '#101a2e', 'ink' => '#ede6d3',
            'primary' => '#8f3038', 'on_primary' => '#f5eddc',
            'accent' => '#c9a24b', 'surface' => '#1a2540', 'muted' => '#9aa5bd',
        ],
        'porcelain' => [
            'label' => 'Porcelain', 'bg' => '#ffffff', 'ink' => '#1c2a4a',
            'primary' => '#7a1f2b', 'on_primary' => '#ffffff',
            'accent' => '#1c2a4a', 'surface' => '#f4f1ea', 'muted' => '#5c6478',
        ],
    ],
];
