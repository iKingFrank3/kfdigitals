<?php
/** Comfort Pro — preset content (content v2). Copied into the draft at
 *  creation so the buyer sees exactly what they'll get. '_examples' are
 *  preview-only and never copied. Stock images are curated placeholders
 *  until the buyer uploads their own. */
$u = 'https://images.unsplash.com/';

return [
    'brand' => [
        'name'    => 'ComfortPro Heating & Air',
        'tagline' => 'Fast, honest HVAC service — day or night',
        'palette' => 'signature',
        'phone'   => '(555) 014-7788',
        'email'   => 'dispatch@comfortpro.example',
        'city'    => 'Dallas–Fort Worth',
        'hours'   => 'Open 24/7 for emergencies',
    ],
    'hero' => [
        'kicker'       => '⚡ 24/7 Emergency Service — We Answer',
        'headline'     => 'Your Comfort Can’t Wait. Neither Do We.',
        'subheadline'  => 'Licensed HVAC technicians on call around the clock. Upfront pricing, same-day service, and a fix done right the first time.',
        'image'        => $u . 'photo-1581094794329-c8112a89af12?w=1600&q=80&auto=format&fit=crop',
        'primary_cta'  => ['label' => 'Get Service Now', 'url' => '#contact'],
        'secondary_cta'=> ['label' => 'See Services', 'url' => '#services'],
    ],
    'stats' => [
        'items' => [
            ['number' => '15+',  'label' => 'Years in business'],
            ['number' => '4.9★', 'label' => 'Average rating'],
            ['number' => '8k+',  'label' => 'Jobs completed'],
            ['number' => '24/7', 'label' => 'Emergency dispatch'],
        ],
    ],
    'services' => [
        'heading'    => 'Every HVAC Problem. One Call.',
        'subheading' => 'Repairs, installs and maintenance for heating and cooling — residential and light commercial.',
        'items' => [
            ['icon' => 'snowflake', 'title' => 'AC Repair & Install', 'text' => 'Fast diagnosis, honest pricing and same-day fixes. New high-efficiency systems installed right.'],
            ['icon' => 'flame',     'title' => 'Heating & Furnaces', 'text' => 'Furnace repair, replacement and seasonal tune-ups to keep your home warm and safe.'],
            ['icon' => 'wind',      'title' => 'Air Quality & Ducts', 'text' => 'Duct cleaning, sealing and filtration upgrades for healthier indoor air.'],
            ['icon' => 'bolt',      'title' => '24/7 Emergency Calls', 'text' => 'Middle-of-the-night breakdown? A live dispatcher sends a tech, not a voicemail.'],
            ['icon' => 'gear',      'title' => 'Maintenance Plans', 'text' => 'Priority scheduling and twice-yearly tune-ups that catch problems before they cost you.'],
            ['icon' => 'shield',    'title' => 'Commercial HVAC', 'text' => 'Rooftop units, zoning and preventive contracts for offices, retail and restaurants.'],
        ],
    ],
    'about' => [
        'heading' => 'The Crew Your Neighbors Call First',
        'body'    => "We started ComfortPro with one rule: treat every home like it's ours.\n\nFifteen years later we're still family-owned, still answering our own phones, and still backing every job with a 100% satisfaction guarantee. Licensed, insured, and background-checked techs — no subcontractors, no surprises.",
        'image'   => $u . 'photo-1621905251189-08b45d6a269e?w=1200&q=80&auto=format&fit=crop',
    ],
    'cta' => [
        'heading'    => 'AC Down? Heater Dead? We’re On It.',
        'subheading' => 'Call now and a real person answers — nights, weekends and holidays included.',
        'primary_cta'   => ['label' => 'Request Service', 'url' => '#contact'],
        'secondary_cta' => ['label' => '', 'url' => ''],
    ],
    'contact' => [
        'heading'      => 'Get Your Free Quote',
        'form_heading' => 'Tell us what’s going on',
    ],
    'seo' => [
        'title'       => '',
        'description' => '',
    ],
    '_examples' => [
        'reviews' => [
            ['name' => 'Marcus T.',  'location' => 'Plano',      'rating' => 5, 'text' => 'AC died at 9pm on the hottest day of the year. Tech was at my door by 10:30 and had it running before midnight. Unreal.'],
            ['name' => 'Denise W.',  'location' => 'Fort Worth', 'rating' => 5, 'text' => 'Quoted me a price, fixed the furnace, charged exactly that. First HVAC company that didn\'t try to upsell me a new system.'],
            ['name' => 'The Johnsons','location' => 'Arlington', 'rating' => 5, 'text' => 'On the maintenance plan for 3 years — they catch small stuff before it becomes expensive. Worth every penny.'],
        ],
    ],
];
