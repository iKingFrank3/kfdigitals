<?php
/** Mainstreet — full-site preset. Same copy as the landing plus the
 *  sections the extra pages use (faq, blog heading). */
$landing = require __DIR__ . '/../mainstreet/preset.php';

$landing['contact']['heading']      = 'Let’s Get It Done';
$landing['contact']['form_heading'] = 'Request a free quote';
$landing['faq'] = [
    'heading' => 'Good Questions',
    'items' => [
        ['q' => 'How do quotes work?', 'a' => 'Send us your list — we\'ll ask a few questions, then send one clear price for the whole thing. No hourly guessing.'],
        ['q' => 'Are you insured?', 'a' => 'Fully insured and background-checked. We\'ll happily share our certificate before any work starts.'],
        ['q' => 'Do you bring your own tools and supplies?', 'a' => 'Yes — we arrive with everything needed. If a job needs a part, we\'ll confirm the cost with you first.'],
        ['q' => 'Can I book regular visits?', 'a' => 'That\'s our favorite kind of job. Weekly or monthly standing visits with the same crew members.'],
        ['q' => 'What areas do you cover?', 'a' => 'All of Portland proper and close-in suburbs. Outside that, ask — if we can\'t help, we probably know someone who can.'],
    ],
];
$landing['blog'] = ['heading' => 'Around the Block'];
$landing['_examples']['posts'] = [
    ['title' => 'The 7-Item Spring List That Saves Your Summer', 'excerpt' => 'Small fixes now that prevent big repairs later — with realistic time estimates.', 'featured_image' => 'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&h=400&fit=crop'],
    ['title' => 'How We Quote a Multi-Job Visit', 'excerpt' => 'Bundling your to-dos into one trip saves real money. Here\'s how we price it.', 'featured_image' => 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?w=800&h=400&fit=crop'],
    ['title' => 'What "Insured" Actually Means When You Hire Help', 'excerpt' => 'The difference between bonded, licensed and insured — and what to ask for.', 'featured_image' => 'https://images.unsplash.com/photo-1600880292203-757bb62b4baf?w=800&h=400&fit=crop'],
];

return $landing;
