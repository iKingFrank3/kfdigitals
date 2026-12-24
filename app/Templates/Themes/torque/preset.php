<?php
/** Torque Auto — preset content (content v2). Straight-talking shop voice:
 *  honest pricing, same-day work, no upsell theater. '_examples' are
 *  preview-only and never copied into buyer drafts. */
$u = 'https://images.unsplash.com/';

return [
    'brand' => [
        'name'    => 'Torque Auto Repair',
        'tagline' => 'Straight answers, fair prices, same-day service',
        'palette' => 'asphalt',
        'phone'   => '(555) 013-8899',
        'email'   => 'service@torqueauto.example',
        'city'    => 'Phoenix Metro',
        'hours'   => 'Mon–Sat 7am–6pm',
    ],
    'hero' => [
        'kicker'       => '🔧 ASE-Certified · Same-Day Most Repairs',
        'headline'     => 'Your Car Fixed Right. Priced Upfront.',
        'subheadline'  => 'Honest diagnostics and repairs you can trust. We text you photos of what we find, quote before we wrench, and warranty every job 24 months.',
        'image'        => $u . 'photo-1487754180451-c456f719a1fc?w=1600&q=80&auto=format&fit=crop',
        'primary_cta'  => ['label' => 'Book Service', 'url' => '#contact'],
        'secondary_cta'=> ['label' => 'Our Services', 'url' => '#services'],
    ],
    'stats' => [
        'items' => [
            ['number' => '18+',  'label' => 'Years in business'],
            ['number' => '4.9★', 'label' => 'Google rating'],
            ['number' => '32k+', 'label' => 'Repairs completed'],
            ['number' => '24mo', 'label' => 'Warranty on every job'],
        ],
    ],
    'services' => [
        'heading'    => 'Every System. One Shop.',
        'subheading' => 'From oil changes to engine rebuilds — domestic, import and hybrid.',
        'items' => [
            ['icon' => 'wrench', 'title' => 'Diagnostics & Repair', 'text' => 'Dealer-level scan tools and master techs who find the real problem the first time.'],
            ['icon' => 'drop',   'title' => 'Oil & Maintenance', 'text' => 'Factory-scheduled service that keeps your warranty intact — usually done while you wait.'],
            ['icon' => 'gear',   'title' => 'Brakes & Suspension', 'text' => 'Pads, rotors, struts and alignments with OEM or better parts and a firm quote first.'],
            ['icon' => 'bolt',   'title' => 'Electrical & Battery', 'text' => 'No-starts, parasitic drains, alternators and battery service — tested, not guessed.'],
            ['icon' => 'snowflake','title' => 'AC & Heating', 'text' => 'Recharge, compressor and climate repairs that survive a Phoenix summer.'],
            ['icon' => 'car',    'title' => 'Tires & Alignment', 'text' => 'Mount, balance and laser alignment — plus honest advice on when you actually need tires.'],
        ],
    ],
    'about' => [
        'heading' => 'The Shop That Sends You Photos',
        'body'    => "Torque started with a frustration every driver knows: dropping off your car and hoping the bill makes sense.\n\nSo we made transparency the product. Every inspection comes with photos and video of what we found. Every quote is approved by you before a bolt turns. And every repair is backed for 24 months or 24,000 miles — in writing.",
        'image'   => $u . 'photo-1486262715619-67b85e0b08d3?w=1200&q=80&auto=format&fit=crop',
    ],
    'cta' => [
        'heading'    => 'Warning Light On? Noise Getting Worse?',
        'subheading' => 'Call or book online — most diagnostics are done same-day.',
        'primary_cta'   => ['label' => 'Book Service', 'url' => '#contact'],
        'secondary_cta' => ['label' => '', 'url' => ''],
    ],
    'contact' => [
        'heading'      => 'Get Your Free Estimate',
        'form_heading' => 'Tell us what your car is doing',
    ],
    'seo' => [
        'title'       => '',
        'description' => '',
    ],
    '_examples' => [
        'reviews' => [
            ['name' => 'Ray M.', 'location' => 'Mesa', 'rating' => 5, 'text' => 'They sent photos of my worn brake pads before touching anything. Quote was exact — no "while we were in there" surprises.'],
            ['name' => 'Keisha B.', 'location' => 'Phoenix', 'rating' => 5, 'text' => 'Dealer quoted $1,400. Torque fixed the actual problem — a $60 sensor — and had me out by lunch.'],
            ['name' => 'Tom & Lisa H.', 'location' => 'Chandler', 'rating' => 5, 'text' => 'Been coming 6 years. They once talked me OUT of a repair my warranty covered elsewhere. That\'s why I keep coming back.'],
        ],
    ],
];
