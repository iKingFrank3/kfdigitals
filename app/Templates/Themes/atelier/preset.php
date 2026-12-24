<?php
/** Atelier — preset content (content v2). Fine-art wedding & editorial
 *  studio voice: unhurried, precise, a little romantic. '_examples' are
 *  preview-only and never copied into buyer drafts. */
$u = 'https://images.unsplash.com/';

return [
    'brand' => [
        'name'    => 'Atelier Marlowe',
        'tagline' => 'Fine-art wedding & editorial photography',
        'palette' => 'signature',
        'phone'   => '(555) 014-8890',
        'email'   => 'studio@ateliermarlowe.example',
        'city'    => 'Hudson Valley, NY',
        'hours'   => 'By appointment',
    ],
    'hero' => [
        'kicker'       => 'Weddings · Elopements · Editorials',
        'headline'     => 'Photographs That Outlive the Day.',
        'subheadline'  => 'A small atelier for people who care more about how it felt than how it was scheduled — shot on digital and medium-format film, finished by hand.',
        'image'        => $u . 'photo-1519741497674-611481863552?w=1600&q=80&auto=format&fit=crop',
        'primary_cta'  => ['label' => 'Check Your Date', 'url' => '#contact'],
        'secondary_cta'=> ['label' => 'View the Work', 'url' => '#gallery'],
    ],
    'services' => [
        'heading'    => 'Collections',
        'subheading' => 'Four ways to work together — every collection includes a private online gallery and hand-finished retouching.',
        'items' => [
            ['title' => 'Weddings', 'text' => 'Full-day coverage on digital and medium-format film with a second photographer, plus credit toward a linen-bound album. From $6,800.'],
            ['title' => 'Elopements', 'text' => 'Intentional coverage for ceremonies with fewer than twenty guests — city hall to cliff edge, planned around the light. From $2,400.'],
            ['title' => 'Editorial & Portraiture', 'text' => 'Commissioned portraits, brand editorials and sittings in the studio or on location, styled with our art director. From $850.'],
            ['title' => 'Engagement Sessions', 'text' => 'A slow afternoon session that doubles as a rehearsal for the wedding day — included with most wedding collections. From $550.'],
        ],
    ],
    'gallery' => [
        'heading' => 'Selected Work',
        'items' => [
            ['image' => $u . 'photo-1469334031218-e382a71b716b?w=800&q=80&auto=format&fit=crop', 'alt' => 'Editorial — silk and shadow'],
            ['image' => $u . 'photo-1511285560929-80b456fea0bc?w=800&q=80&auto=format&fit=crop', 'alt' => 'Sparkler send-off'],
            ['image' => $u . 'photo-1495385794356-15371f348c31?w=800&q=80&auto=format&fit=crop', 'alt' => 'Studio editorial, spring'],
            ['image' => $u . 'photo-1520854221256-17451cc331bf?w=800&q=80&auto=format&fit=crop', 'alt' => 'Bridal portrait, window light'],
            ['image' => $u . 'photo-1483985988355-763728e1935b?w=800&q=80&auto=format&fit=crop', 'alt' => 'Campaign editorial'],
            ['image' => $u . 'photo-1606800052052-a08af7148866?w=800&q=80&auto=format&fit=crop', 'alt' => 'First look, orchard row'],
            ['image' => $u . 'photo-1465495976277-4387d4b0b4c6?w=800&q=80&auto=format&fit=crop', 'alt' => 'Tablescape at dusk'],
            ['image' => $u . 'photo-1517841905240-472988babdf9?w=800&q=80&auto=format&fit=crop', 'alt' => 'Golden-hour portrait'],
            ['image' => $u . 'photo-1508214751196-bcfd4ca60f91?w=800&q=80&auto=format&fit=crop', 'alt' => 'Sitting for a painter'],
        ],
    ],
    'reviews' => [
        'heading' => 'Kind Words',
    ],
    'about' => [
        'heading' => 'An Atelier, Not a Studio',
        'body'    => "Atelier Marlowe is three people and a shelf of film cameras. We take eighteen weddings a year — never more — because each one gets a week of editing, a printed proof box and an album designed by hand.\n\nWe shoot digital for the moments and medium-format film for the ones you'll frame. If you want a photographer who directs every second, we are happily the wrong fit. If you want to forget we're there and still get the picture — that's the whole job.",
        'image'   => $u . 'photo-1452587925148-ce544e77e70d?w=1200&q=80&auto=format&fit=crop',
    ],
    'cta' => [
        'heading'    => 'Tell Us About the Day',
        'subheading' => 'We answer every enquiry personally within two business days — date, venue, and what matters to you.',
        'primary_cta'   => ['label' => 'Check Your Date', 'url' => '#contact'],
        'secondary_cta' => ['label' => '', 'url' => ''],
    ],
    'contact' => [
        'heading'      => 'Enquire',
        'form_heading' => 'Check availability for your date',
    ],
    'team' => [
        'heading' => 'The Atelier',
        'items' => [
            ['name' => 'Mara Ellison', 'role' => 'Principal Photographer', 'image' => $u . 'photo-1534528741775-53994a69daeb?w=400&q=80&auto=format&fit=crop'],
            ['name' => 'Jonas Pike', 'role' => 'Second Photographer · Film Lead', 'image' => $u . 'photo-1507003211169-0a1dd7228f2d?w=400&q=80&auto=format&fit=crop'],
            ['name' => 'Ines Duarte', 'role' => 'Studio Manager · Album Design', 'image' => $u . 'photo-1573496359142-b8d87734a5a2?w=400&q=80&auto=format&fit=crop'],
        ],
    ],
    'seo' => [
        'title'       => '',
        'description' => '',
    ],
    '_examples' => [
        'reviews' => [
            ['name' => 'Claire & Ben R.', 'location' => 'Hudson, NY', 'rating' => 5, 'text' => 'We forgot the cameras existed — then the gallery arrived and we cried at our kitchen table. The film frames look like paintings.'],
            ['name' => 'Priya S.', 'location' => 'Manhattan elopement', 'rating' => 5, 'text' => 'City hall, two witnesses, ninety minutes — and somehow the photos feel like a whole novel. Worth every cent.'],
            ['name' => 'The Okafors', 'location' => 'Rhinebeck, NY', 'rating' => 5, 'text' => 'Mara noticed my grandmother crying before anyone else did and caught it. That picture is the one everyone asks about.'],
        ],
    ],
];
