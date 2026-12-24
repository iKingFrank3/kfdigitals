<?php
/** Opal — preset content (content v2). Soft-luxe salon voice: calm,
 *  flattering, unhurried. '_examples' are preview-only and never copied
 *  into buyer drafts. */
$u = 'https://images.unsplash.com/';

return [
    'brand' => [
        'name'    => 'Opal Beauty Studio',
        'tagline' => 'Where good hair days begin',
        'palette' => 'signature',
        'phone'   => '(555) 017-2211',
        'email'   => 'hello@opalbeauty.example',
        'city'    => 'Charleston, SC',
        'hours'   => 'Tue–Sat 9am–6pm',
    ],
    'hero' => [
        'kicker'       => 'Hair · Skin · Bridal',
        'headline'     => 'Leave Feeling Like Yourself, Only Better.',
        'subheadline'  => 'A quiet studio for color, cuts and skin — where every appointment starts with a real consultation and ends with a plan you can keep.',
        'image'        => $u . 'photo-1560066984-138dadb4c035?w=1400&q=80&auto=format&fit=crop',
        'primary_cta'  => ['label' => 'Book an Appointment', 'url' => '#contact'],
        'secondary_cta'=> ['label' => 'Services & Pricing', 'url' => '#services'],
    ],
    'services' => [
        'heading'    => 'Services & Pricing',
        'subheading' => 'Every service includes a consultation — the price you\'re quoted is the price you pay.',
        'items' => [
            ['title' => 'Signature Cut & Style', 'text' => 'A cut designed around your texture and your mornings — plus a styling lesson so it works every day. From $85.'],
            ['title' => 'Color & Balayage', 'text' => 'Lived-in blondes, rich brunettes and dimensional color with bond protection built in. From $160.'],
            ['title' => 'Texture & Treatments', 'text' => 'Keratin smoothing, deep-conditioning rituals and scalp therapy for hair that behaves. From $95.'],
            ['title' => 'Facials & Skin', 'text' => 'Custom facials, dermaplaning and peels with clean products and real protocols. From $110.'],
            ['title' => 'Bridal & Occasion', 'text' => 'Trials, day-of styling and full-party packages — on-site or in-studio. From $250.'],
        ],
    ],
    'gallery' => [
        'heading' => 'Recent Work',
        'items' => [
            ['image' => $u . 'photo-1522337660859-02fbefca4702?w=800&q=80&auto=format&fit=crop', 'alt' => 'Dimensional blonde balayage'],
            ['image' => $u . 'photo-1562322140-8baeececf3df?w=800&q=80&auto=format&fit=crop', 'alt' => 'Precision bob, natural texture'],
            ['image' => $u . 'photo-1595476108010-b4d1f102b1b1?w=800&q=80&auto=format&fit=crop', 'alt' => 'Bridal updo, soft waves'],
            ['image' => $u . 'photo-1519699047748-de8e457a634e?w=800&q=80&auto=format&fit=crop', 'alt' => 'Copper transformation'],
            ['image' => $u . 'photo-1605497788044-5a32c7078486?w=800&q=80&auto=format&fit=crop', 'alt' => 'Soft glam, evening look'],
            ['image' => $u . 'photo-1580618672591-eb180b1a973f?w=800&q=80&auto=format&fit=crop', 'alt' => 'Studio detail'],
        ],
    ],
    'reviews' => [
        'heading' => 'Client Love',
    ],
    'about' => [
        'heading' => 'A Slower Kind of Salon',
        'body'    => "Opal is a small studio by design — four chairs, five stylists, and time on the books for actual conversation.\n\nWe don't double-book, we don't rush color, and we don't sell you products you don't need. What we do is listen, advise honestly, and send you home knowing exactly how to recreate the look.",
        'image'   => $u . 'photo-1521590832167-7bcbfaa6381f?w=1200&q=80&auto=format&fit=crop',
    ],
    'cta' => [
        'heading'    => 'Your Chair Is Waiting',
        'subheading' => 'New clients get a complimentary 15-minute consultation before any service.',
        'primary_cta'   => ['label' => 'Book an Appointment', 'url' => '#contact'],
        'secondary_cta' => ['label' => '', 'url' => ''],
    ],
    'contact' => [
        'heading'      => 'Book Your Visit',
        'form_heading' => 'Request an appointment',
    ],
    'team' => [
        'heading' => 'Our Stylists',
        'items' => [
            ['name' => 'Simone Delacroix', 'role' => 'Owner · Color Director', 'image' => $u . 'photo-1594744803329-e58b31de8bf5?w=400&q=80&auto=format&fit=crop'],
            ['name' => 'Yuki Tanaka', 'role' => 'Senior Stylist', 'image' => $u . 'photo-1580489944761-15a19d654956?w=400&q=80&auto=format&fit=crop'],
            ['name' => 'Jasmine Okafor', 'role' => 'Esthetician', 'image' => $u . 'photo-1531746020798-e6953c6e8e04?w=400&q=80&auto=format&fit=crop'],
        ],
    ],
    'seo' => [
        'title'       => '',
        'description' => '',
    ],
    '_examples' => [
        'reviews' => [
            ['name' => 'Melanie T.', 'location' => 'Downtown', 'rating' => 5, 'text' => 'Simone talked me out of a bad idea and into the best color I\'ve ever had. That\'s what a professional does.'],
            ['name' => 'Grace H.', 'location' => 'Mount Pleasant', 'rating' => 5, 'text' => 'The consultation alone was worth the visit — they explained what my hair could actually hold before touching it.'],
            ['name' => 'Bride, April wedding', 'location' => 'Charleston', 'rating' => 5, 'text' => 'They did six of us before noon, everyone calm, everyone beautiful. My updo survived dancing, humidity and happy tears.'],
        ],
    ],
];
