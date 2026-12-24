<?php
/** Lumen — full-site preset. Same copy as the landing plus the sections
 *  the extra pages use (faq, blog heading). */
$landing = require __DIR__ . '/../lumen/preset.php';

$landing['contact']['heading']      = 'Book Your Session';
$landing['contact']['form_heading'] = 'Tell us what you need photographed';
$landing['faq'] = [
    'heading' => 'Before You Book',
    'items' => [
        ['q' => 'What should I wear?', 'a' => 'Solid colors and simple layers photograph best. You get a one-page prep guide after booking, and you can bring options — we\'ll pick together.'],
        ['q' => 'I\'m awkward in front of a camera. Help?', 'a' => 'Everyone says that, honestly. We direct every pose and show you frames as we go — most people leave saying it was easier than they feared.'],
        ['q' => 'How fast do I get my photos?', 'a' => 'A preview gallery lands within 48 hours; retouched finals within a week of your picks. Headshot teams get next-day delivery.'],
        ['q' => 'Do you shoot on location?', 'a' => 'Yes — offices, outdoor sessions and your own workspace are all on the table. Locations inside 20 miles are included.'],
        ['q' => 'Can my whole team book at once?', 'a' => 'Yes — we set up a private booking link, run 15-minute rotations at your office, and deliver a matched, consistent set.'],
    ],
];
$landing['blog'] = ['heading' => 'Field Notes'];
$landing['_examples']['posts'] = [
    ['title' => 'What to Wear for Headshots (From Someone Who\'s Seen It All)', 'excerpt' => 'Necklines, fabrics and the one pattern we always ask you to leave at home.', 'featured_image' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=800&h=400&fit=crop'],
    ['title' => 'The Case for Refreshing Your Headshot Every Two Years', 'excerpt' => 'Your photo introduces you before you arrive — here\'s how to tell it\'s gone stale.', 'featured_image' => 'https://images.unsplash.com/photo-1554080353-a576cf803bda?w=800&h=400&fit=crop'],
    ['title' => 'How We Run a 40-Person Office Headshot Day', 'excerpt' => 'Fifteen-minute rotations, a private booking link and one consistent look — the whole playbook.', 'featured_image' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=800&h=400&fit=crop'],
];

return $landing;
