<?php
/** Mainstreet — preset content (content v2). Warm neighborhood-business
 *  voice. '_examples' are preview-only and never copied into buyer drafts. */
$u = 'https://images.unsplash.com/';

return [
    'brand' => [
        'name'    => 'Maple & Main Co.',
        'tagline' => 'Your neighborhood crew for projects big and small',
        'palette' => 'signature',
        'phone'   => '(555) 016-3344',
        'email'   => 'hello@mapleandmain.example',
        'city'    => 'Portland, OR',
        'hours'   => 'Tue–Sat 9am–5pm',
    ],
    'hero' => [
        'kicker'       => 'Family-Owned · Since 2011',
        'headline'     => 'Good Work, Done By Neighbors.',
        'subheadline'  => 'From quick fixes to full projects — clear quotes, tidy work, and people you’ll actually recognize next time you call.',
        'image'        => $u . 'photo-1441986300917-64674bd600d8?w=1600&q=80&auto=format&fit=crop',
        'primary_cta'  => ['label' => 'Get a Free Quote', 'url' => '#contact'],
        'secondary_cta'=> ['label' => 'What We Do', 'url' => '#services'],
    ],
    'services' => [
        'heading'    => 'What We Do',
        'subheading' => 'One local crew for the jobs your week doesn\'t have room for.',
        'items' => [
            ['icon' => 'wrench', 'title' => 'Repairs & Fixes', 'text' => 'The loose hinge, the leaky faucet, the thing you\'ve been meaning to get to — done in one visit.'],
            ['icon' => 'home',   'title' => 'Projects & Installs', 'text' => 'Shelving, fixtures, small remodels and upgrades — planned, priced and finished on schedule.'],
            ['icon' => 'leaf',   'title' => 'Yard & Seasonal', 'text' => 'Cleanups, planting and seasonal prep so your place always looks cared for.'],
            ['icon' => 'sparkle','title' => 'Deep Cleaning', 'text' => 'Move-outs, spring resets and regular keeps — thorough, insured, on your schedule.'],
            ['icon' => 'clock',  'title' => 'Recurring Visits', 'text' => 'Weekly or monthly standing appointments. Same faces, same standards, no re-explaining.'],
            ['icon' => 'star',   'title' => 'Odd Jobs', 'text' => 'If it doesn\'t fit a category it still fits us. Ask — we\'ve probably done it.'],
        ],
    ],
    'gallery' => [
        'heading' => 'Recent Work Around the Neighborhood',
        'items' => [
            ['image' => $u . 'photo-1600585154340-be6161a56a0c?w=800&q=80&auto=format&fit=crop', 'alt' => 'Kitchen refresh on Maple St'],
            ['image' => $u . 'photo-1584622650111-993a426fbf0a?w=800&q=80&auto=format&fit=crop', 'alt' => 'Backyard deck, finished oak'],
            ['image' => $u . 'photo-1600210492486-724fe5c67fb0?w=800&q=80&auto=format&fit=crop', 'alt' => 'Reading nook built-ins'],
            ['image' => $u . 'photo-1416879595882-3373a0480b5b?w=800&q=80&auto=format&fit=crop', 'alt' => 'Spring garden reset'],
            ['image' => $u . 'photo-1524758631624-e2822e304c36?w=800&q=80&auto=format&fit=crop', 'alt' => 'Home office makeover'],
            ['image' => $u . 'photo-1567016432779-094069958ea5?w=800&q=80&auto=format&fit=crop', 'alt' => 'Porch & trim repaint'],
        ],
    ],
    'about' => [
        'heading' => 'The Crew Next Door',
        'body'    => "Maple & Main started in 2011 with a toolbox, a hatchback, and a simple rule: show up when we say we will and leave it better than we found it.\n\nFourteen years on we're still the same small crew — and we still drive to jobs in that hatchback's grandson. When you call, you get one of us. When we finish, you'll know who to thank.",
        'image'   => $u . 'photo-1600880292203-757bb62b4baf?w=1200&q=80&auto=format&fit=crop',
    ],
    'cta' => [
        'heading'    => 'Got a List? We Love Lists.',
        'subheading' => 'Send us your to-dos — we\'ll quote the whole thing in one go.',
        'primary_cta'   => ['label' => 'Get a Free Quote', 'url' => '#contact'],
        'secondary_cta' => ['label' => '', 'url' => ''],
    ],
    'contact' => [
        'heading'      => 'Tell Us What You Need',
        'form_heading' => 'Request a free quote',
    ],
    'seo' => [
        'title'       => '',
        'description' => '',
    ],
    '_examples' => [
        'reviews' => [
            ['name' => 'Hannah P.', 'location' => 'Laurelhurst', 'rating' => 5, 'text' => 'They did six small jobs in one visit and left every room cleaner than they found it. My "someday" list is finally empty.'],
            ['name' => 'Dave R.', 'location' => 'Irvington', 'rating' => 5, 'text' => 'Quoted the deck repair, showed up on time, finished a day early and charged exactly the quote. Unheard of.'],
            ['name' => 'The Alvarado Family', 'location' => 'Sellwood', 'rating' => 5, 'text' => 'Same two folks have been coming monthly for two years. They know our house, our dog, and our standards. Worth every penny.'],
        ],
    ],
];
