<?php
/** Climate Luxe — preset content (content v2). Premium tone: quiet
 *  confidence, craftsmanship, concierge service. */
$u = 'https://images.unsplash.com/';

return [
    'brand' => [
        'name'    => 'Climate Luxe',
        'tagline' => 'Climate control, elevated',
        'palette' => 'noir',
        'phone'   => '(555) 019-2400',
        'email'   => 'concierge@climateluxe.example',
        'city'    => 'Scottsdale & Paradise Valley',
        'hours'   => 'By appointment · 24/7 concierge line',
    ],
    'hero' => [
        'kicker'       => 'Premium Climate Care',
        'headline'     => 'Comfort, Quietly Perfected.',
        'subheadline'  => 'Discreet, meticulous heating and cooling for homes that expect more. White-glove service, master technicians, systems engineered to disappear.',
        'image'        => $u . 'photo-1600585154340-be6161a56a0c?w=1400&q=80&auto=format&fit=crop',
        'primary_cta'  => ['label' => 'Request a Consultation', 'url' => '#contact'],
        'secondary_cta'=> ['label' => 'Our Services', 'url' => '#services'],
    ],
    'stats' => [
        'items' => [
            ['number' => '20',   'label' => 'Years of mastery'],
            ['number' => '98%',  'label' => 'Clients who return'],
            ['number' => '1',    'label' => 'Dedicated concierge'],
        ],
    ],
    'services' => [
        'heading'    => 'The Craft of Climate',
        'subheading' => 'Every system we touch is designed, installed and maintained to a standard — not a price point.',
        'items' => [
            ['icon' => 'snowflake', 'title' => 'Bespoke Cooling Systems', 'text' => 'Whisper-quiet, high-efficiency cooling designed around your home\'s architecture.'],
            ['icon' => 'flame',     'title' => 'Radiant & Forced-Air Heating', 'text' => 'Invisible warmth — zoned, silent, and tuned to perfection.'],
            ['icon' => 'leaf',      'title' => 'Purified Indoor Air', 'text' => 'Hospital-grade filtration and humidity control for air you can feel.'],
            ['icon' => 'gear',      'title' => 'Concierge Maintenance', 'text' => 'Scheduled care on your calendar. We handle everything — you notice nothing.'],
        ],
    ],
    'about' => [
        'heading' => 'An Obsession With the Details',
        'body'    => "Climate Luxe was founded on a simple frustration: great homes were being serviced like average ones.\n\nToday our master technicians serve the region's finest residences — arriving on time, protecting every surface, and leaving behind only perfect air. No queues. No callbacks. No compromises.",
        'image'   => $u . 'photo-1600607687939-ce8a6c25118c?w=1200&q=80&auto=format&fit=crop',
    ],
    'cta' => [
        'heading'    => 'Experience Effortless Comfort',
        'subheading' => 'One consultation. A dedicated specialist. A system designed around your life.',
        'primary_cta'   => ['label' => 'Book a Consultation', 'url' => '#contact'],
        'secondary_cta' => ['label' => '', 'url' => ''],
    ],
    'contact' => [
        'heading'      => 'Begin the Conversation',
        'form_heading' => 'Request a private consultation',
    ],
    'seo' => [
        'title'       => '',
        'description' => '',
    ],
    '_examples' => [
        'reviews' => [
            ['name' => 'Eleanor V.', 'location' => 'Paradise Valley', 'rating' => 5, 'text' => 'They treat our home like a gallery. Shoe covers, drop cloths, total silence — and the new system is invisible.'],
            ['name' => 'James & Priya R.', 'location' => 'Scottsdale', 'rating' => 5, 'text' => 'Our concierge tech knows the house better than we do. Two years in and we\'ve never once had to think about the AC.'],
            ['name' => 'The Whitfield Estate', 'location' => 'Carefree', 'rating' => 5, 'text' => 'Retrofit a 12,000 sq ft estate without a single visible vent or a single day of disruption. Extraordinary work.'],
        ],
    ],
];
