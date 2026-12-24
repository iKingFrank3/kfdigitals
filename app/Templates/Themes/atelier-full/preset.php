<?php
/** Atelier — full-site preset. Same copy as the landing plus the sections
 *  the extra pages use (faq, blog heading). */
$landing = require __DIR__ . '/../atelier/preset.php';

$landing['contact']['heading']      = 'Enquire';
$landing['contact']['form_heading'] = 'Check availability for your date';
$landing['faq'] = [
    'heading' => 'Before You Enquire',
    'items' => [
        ['q' => 'How far ahead should we book?', 'a' => 'Most couples book nine to fourteen months out; elopements often inside three. Prime Saturdays go first — a signed contract and retainer holds your date.'],
        ['q' => 'Do you travel?', 'a' => 'Happily. Travel inside two hours of Hudson is included; beyond that we quote a flat travel fee so there are no surprises on the invoice.'],
        ['q' => 'How many photos do we get, and when?', 'a' => 'A full wedding delivers 600–800 hand-edited images in a private online gallery within six weeks — with a sneak-peek set inside 48 hours.'],
        ['q' => 'What happens if it rains?', 'a' => 'We plan for it together: covered portrait spots, clear umbrellas and a timeline with slack. Some of our favourite frames happened in weather.'],
        ['q' => 'Can we order an album or prints?', 'a' => 'Every collection includes an album credit toward a linen-bound heirloom album, designed with you after gallery delivery. Prints ship from the gallery directly.'],
    ],
];
$landing['blog'] = ['heading' => 'The Journal'];
$landing['_examples']['posts'] = [
    ['title' => 'A Rain Plan That Made the Photos Better', 'excerpt' => 'Why we stopped dreading forecast apps — and what we scout the week before your wedding.', 'featured_image' => 'https://images.unsplash.com/photo-1511285560929-80b456fea0bc?w=800&h=400&fit=crop'],
    ['title' => 'What "Film + Digital" Actually Means for Your Gallery', 'excerpt' => 'About a third of an Atelier gallery is medium-format film. Here is why — and how it changes the pictures.', 'featured_image' => 'https://images.unsplash.com/photo-1452587925148-ce544e77e70d?w=800&h=400&fit=crop'],
    ['title' => 'Choosing a Getting-Ready Room That Photographs Well', 'excerpt' => 'Window light, wall color and one cleared corner — the three things that matter more than the suite.', 'featured_image' => 'https://images.unsplash.com/photo-1520854221256-17451cc331bf?w=800&h=400&fit=crop'],
];

return $landing;
