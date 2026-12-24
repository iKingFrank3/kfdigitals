<?php
/** Lumen — preset content (content v2). Portrait & commercial studio
 *  voice: friendly, direct, allergic to stiff poses. '_examples' are
 *  preview-only and never copied into buyer drafts. */
$u = 'https://images.unsplash.com/';

return [
    'brand' => [
        'name'    => 'Lumen Portrait Co.',
        'tagline' => 'Portraits, headshots & brand photography',
        'palette' => 'signature',
        'phone'   => '(555) 233-0190',
        'email'   => 'hello@lumenportrait.example',
        'city'    => 'Minneapolis, MN',
        'hours'   => 'Mon–Fri 9am–6pm · select Saturdays',
    ],
    'hero' => [
        'kicker'       => 'Portraits · Headshots · Brand Sessions',
        'headline'     => 'Look Like Yourself on Your Best Day.',
        'subheadline'  => 'Studio and on-location portraits, headshots and brand photography — fully directed, so you never wonder what to do with your hands.',
        'image'        => $u . 'photo-1554080353-a576cf803bda?w=1400&q=80&auto=format&fit=crop',
        'primary_cta'  => ['label' => 'Book a Session', 'url' => '#contact'],
        'secondary_cta'=> ['label' => 'See Session Types', 'url' => '#services'],
    ],
    'services' => [
        'heading'    => 'Session Types',
        'subheading' => 'Every session includes posing direction, a private proofing gallery and fully retouched finals.',
        'items' => [
            ['icon' => 'star', 'title' => 'Corporate Headshots', 'text' => 'Consistent, on-brand headshots for individuals and whole teams — in our studio or at your office. From $175.'],
            ['icon' => 'heart', 'title' => 'Portrait Sessions', 'text' => 'Family, senior and personal portraits with real direction — no stiff poses, no forced smiles. From $325.'],
            ['icon' => 'sparkle', 'title' => 'Brand Photography', 'text' => 'A half-day shoot that fills your site and socials for a quarter: you, your work, your space. From $1,200.'],
            ['icon' => 'clock', 'title' => 'Mini Sessions', 'text' => 'Twenty minutes, ten edited photos, one flat price. Seasonal dates are announced to the list first. $150.'],
        ],
    ],
    'gallery' => [
        'heading' => 'Recent Sessions',
        'items' => [
            ['image' => $u . 'photo-1544005313-94ddf0286df2?w=800&q=80&auto=format&fit=crop', 'alt' => 'Studio headshot, soft light'],
            ['image' => $u . 'photo-1506794778202-cad84cf45f1d?w=800&q=80&auto=format&fit=crop', 'alt' => 'Environmental portrait'],
            ['image' => $u . 'photo-1529626455594-4ff0802cfb7e?w=800&q=80&auto=format&fit=crop', 'alt' => 'Senior session, downtown'],
            ['image' => $u . 'photo-1517841905240-472988babdf9?w=800&q=80&auto=format&fit=crop', 'alt' => 'Golden-hour family session'],
            ['image' => $u . 'photo-1524504388940-b1c1722653e1?w=800&q=80&auto=format&fit=crop', 'alt' => 'Brand shoot, maker portrait'],
            ['image' => $u . 'photo-1494790108377-be9c29b29330?w=800&q=80&auto=format&fit=crop', 'alt' => 'Founder headshot'],
            ['image' => $u . 'photo-1438761681033-6461ffad8d80?w=800&q=80&auto=format&fit=crop', 'alt' => 'Natural-light portrait'],
            ['image' => $u . 'photo-1500648767791-00dcc994a43e?w=800&q=80&auto=format&fit=crop', 'alt' => 'Actor headshot'],
            ['image' => $u . 'photo-1521119989659-a83eee488004?w=800&q=80&auto=format&fit=crop', 'alt' => 'Dad-and-daughter portrait'],
        ],
    ],
    'stats' => [
        'items' => [
            ['number' => '9 yrs', 'label' => 'In business'],
            ['number' => '1,200+', 'label' => 'Sessions photographed'],
            ['number' => '48 hr', 'label' => 'Preview gallery delivery'],
            ['number' => '5.0', 'label' => 'Average client rating'],
        ],
    ],
    'reviews' => [
        'heading' => 'Client Reviews',
    ],
    'about' => [
        'heading' => 'A Studio Built Around Nervous People',
        'body'    => "Lumen is a two-person portrait studio in the North Loop. Devon shoots, Casey styles and retouches, and between them they've photographed roughly 1,200 humans who all said they were awkward first.\n\nThe studio runs on a simple bet: if you're comfortable, the photos take care of themselves. So there's coffee, a playlist you'll probably like, direction for every pose, and a monitor showing frames as we go. Most sessions end early because we got it.",
        'image'   => $u . 'photo-1516035069371-29a1b244cc32?w=1200&q=80&auto=format&fit=crop',
    ],
    'cta' => [
        'heading'    => 'Ready to Be Seen?',
        'subheading' => 'Sessions book two to three weeks out — claim a date and we\'ll handle everything else.',
        'primary_cta'   => ['label' => 'Book a Session', 'url' => '#contact'],
        'secondary_cta' => ['label' => '', 'url' => ''],
    ],
    'contact' => [
        'heading'      => 'Book Your Session',
        'form_heading' => 'Tell us what you need photographed',
    ],
    'team' => [
        'heading' => 'The Studio',
        'items' => [
            ['name' => 'Devon Reyes', 'role' => 'Lead Photographer', 'image' => $u . 'photo-1472099645785-5658abf4ff4e?w=400&q=80&auto=format&fit=crop'],
            ['name' => 'Casey Lindqvist', 'role' => 'Stylist · Retoucher', 'image' => $u . 'photo-1489424731084-a5d8b219a5bb?w=400&q=80&auto=format&fit=crop'],
        ],
    ],
    'seo' => [
        'title'       => '',
        'description' => '',
    ],
    '_examples' => [
        'reviews' => [
            ['name' => 'Dana K.', 'location' => 'LinkedIn headshot', 'rating' => 5, 'text' => 'In and out in 25 minutes and I actually like my photo — Devon tells you exactly what to do and it works.'],
            ['name' => 'Marcus T.', 'location' => 'Brand shoot', 'rating' => 5, 'text' => 'One afternoon gave us four months of content. The shots of our workshop are better than the site they ended up on.'],
            ['name' => 'The Nguyens', 'location' => 'Family session', 'rating' => 5, 'text' => 'Two kids, one dog, zero meltdowns — and photos where everyone looks like themselves. We booked next year on the spot.'],
        ],
    ],
];
