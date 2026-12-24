<?php
/** Climate Luxe — full-site preset. Extends the landing copy with the
 *  sections the extra pages use (faq, blog heading). */
$landing = require __DIR__ . '/../climate-luxe/preset.php';

$landing['contact']['heading']      = 'Your Concierge Awaits';
$landing['contact']['form_heading'] = 'Request a private consultation';
$landing['faq'] = [
    'heading' => 'Everything, Considered',
    'items' => [
        ['q' => 'What makes Climate Luxe different?', 'a' => 'One dedicated specialist per home, master-level technicians, and a standard of finish most companies don\'t attempt.'],
        ['q' => 'Do you work with architects and designers?', 'a' => 'Frequently — we coordinate directly with your design team so systems integrate invisibly into the build.'],
        ['q' => 'What does concierge maintenance include?', 'a' => 'Scheduled seasonal service, filter and parts replacement, priority 24/7 response, and an annual system health report.'],
        ['q' => 'How do consultations work?', 'a' => 'A specialist visits your home, assesses your comfort goals, and presents a tailored plan — no obligation, no pressure.'],
    ],
];
$landing['blog'] = ['heading' => 'The Journal'];
$landing['_examples']['posts'] = [
    ['title' => 'Designing HVAC Around Architecture, Not Against It', 'excerpt' => 'How invisible systems are planned from the blueprint up.', 'featured_image' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=800&h=400&fit=crop'],
    ['title' => 'The Science of Silent Cooling', 'excerpt' => 'What separates a whisper from a hum — and why it matters.', 'featured_image' => 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?w=800&h=400&fit=crop'],
    ['title' => 'Indoor Air as a Luxury Amenity', 'excerpt' => 'Filtration, humidity and the invisible layer of a fine home.', 'featured_image' => 'https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?w=800&h=400&fit=crop'],
];

return $landing;
