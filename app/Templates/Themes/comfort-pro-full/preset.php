<?php
/** Comfort Pro — full-site preset (content v2). Same copy as the landing
 *  plus the sections the extra pages use (faq, blog heading). */
$landing = require __DIR__ . '/../comfort-pro/preset.php';

$landing['contact']['heading']      = 'Talk to a Real Person';
$landing['contact']['form_heading'] = 'Request service or a free quote';
$landing['faq'] = [
    'heading' => 'Questions? Straight Answers.',
    'items' => [
        ['q' => 'Do you really answer 24/7?', 'a' => 'Yes — a live dispatcher, not a machine. Emergency calls go straight to the on-call tech.'],
        ['q' => 'How much does a service call cost?', 'a' => 'A flat diagnostic fee quoted before we come out, credited toward any repair you approve.'],
        ['q' => 'Which brands do you service?', 'a' => 'All major makes — Carrier, Trane, Lennox, Rheem, Goodman, Daikin and more. Our techs are factory-trained.'],
        ['q' => 'Are your technicians licensed and insured?', 'a' => 'Fully licensed, insured and background-checked. We\'re happy to show credentials on arrival.'],
        ['q' => 'Do you offer financing?', 'a' => 'Yes — flexible monthly payment plans on new system installs, with approved credit.'],
    ],
];
$landing['blog'] = ['heading' => 'Tips From the Truck'];
$landing['_examples']['posts'] = [
    ['title' => 'When Is It Time to Replace Your AC Unit?', 'excerpt' => 'The repair-vs-replace math most companies won\'t show you.', 'featured_image' => 'https://images.unsplash.com/photo-1621905251918-48416bd8575a?w=800&h=400&fit=crop'],
    ['title' => '10 Ways to Lower Your Summer Energy Bills', 'excerpt' => 'Free and cheap wins before you spend a dollar on equipment.', 'featured_image' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=800&h=400&fit=crop'],
    ['title' => 'What That Weird Furnace Noise Actually Means', 'excerpt' => 'Bang, squeal, or rattle — here\'s what each sound is telling you.', 'featured_image' => 'https://images.unsplash.com/photo-1560518883-ce09059eeffa?w=800&h=400&fit=crop'],
];

return $landing;
