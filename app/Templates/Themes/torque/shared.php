<?php
/** Torque Auto — shared theme data. Rugged, no-nonsense auto repair:
 *  condensed display type, asphalt/safety-orange palettes. */
return [
    'industry' => 'automotive',
    'fonts'    => [
        'heading' => 'Barlow Condensed, Arial Narrow, sans-serif',
        'body'    => 'Barlow, system-ui, sans-serif',
        'import'  => 'https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Barlow:ital,wght@0,400;0,500;0,600;1,400&display=swap',
    ],
    'style'    => ['nav' => 'solid', 'radius' => '0.375rem', 'tone' => 'rugged'],
    'palettes' => [
        'asphalt' => [
            'label' => 'Asphalt & Orange', 'bg' => '#16181d', 'ink' => '#f2f4f6',
            'primary' => '#f2620f', 'on_primary' => '#161009',
            'accent' => '#ffb020', 'surface' => '#22262e', 'muted' => '#9aa3ad',
        ],
        'daylight' => [
            'label' => 'Daylight', 'bg' => '#fafafa', 'ink' => '#1a1d23',
            'primary' => '#d94f04', 'on_primary' => '#ffffff',
            'accent' => '#0f6fb8', 'surface' => '#eef0f2', 'muted' => '#555e68',
        ],
        'racing' => [
            'label' => 'Racing Red', 'bg' => '#ffffff', 'ink' => '#17191f',
            'primary' => '#c81e1e', 'on_primary' => '#ffffff',
            'accent' => '#1f3a8a', 'surface' => '#f4f4f6', 'muted' => '#5c6470',
        ],
    ],
];
