<?php
/** Opal — full-site preset. Same copy as the landing plus the sections the
 *  extra pages use (faq, blog heading). */
$landing = require __DIR__ . '/../opal/preset.php';

$landing['contact']['heading']      = 'Book Your Visit';
$landing['contact']['form_heading'] = 'Request an appointment';
$landing['faq'] = [
    'heading' => 'Before You Book',
    'items' => [
        ['q' => 'How far ahead should I book?', 'a' => 'Color and bridal typically 2–3 weeks out; cuts often same-week. The online calendar always shows the next real opening.'],
        ['q' => 'What happens at the consultation?', 'a' => 'Fifteen minutes, free, no commitment — we assess your hair or skin, talk through options, and give you a firm quote.'],
        ['q' => 'Can I request a specific stylist?', 'a' => 'Always — and if you don\'t have one, we\'ll suggest who fits what you\'re after. You can switch anytime, no awkwardness.'],
        ['q' => 'What\'s the cancellation policy?', 'a' => 'Life happens — 24 hours\' notice is all we ask. Later than that, the fee is half the service, waived once.'],
        ['q' => 'Do you take walk-ins?', 'a' => 'When a chair is open, gladly — but with four chairs, appointments are the reliable route.'],
    ],
];
$landing['blog'] = ['heading' => 'The Journal'];
$landing['_examples']['posts'] = [
    ['title' => 'The Honest Guide to Going Blonder', 'excerpt' => 'What your hair history determines — and why we sometimes say "in two visits."', 'featured_image' => 'https://images.unsplash.com/photo-1522337660859-02fbefca4702?w=800&h=400&fit=crop'],
    ['title' => 'Bridal Hair Trials: What to Bring and Expect', 'excerpt' => 'Veil, photos, honest opinions — how to get the most from your trial.', 'featured_image' => 'https://images.unsplash.com/photo-1595476108010-b4d1f102b1b1?w=800&h=400&fit=crop'],
    ['title' => 'Why Your Color Fades (And the Two Fixes)', 'excerpt' => 'Water temperature and the wrong shampoo undo good color faster than sun.', 'featured_image' => 'https://images.unsplash.com/photo-1560066984-138dadb4c035?w=800&h=400&fit=crop'],
];

return $landing;
