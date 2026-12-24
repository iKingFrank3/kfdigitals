<?php
/** Lexington — full-site preset. Same copy as the landing plus the
 *  blog heading the Journal page uses. */
$landing = require __DIR__ . '/../lexington/preset.php';

$landing['contact']['heading']      = 'Begin in Confidence';
$landing['contact']['form_heading'] = 'Request a confidential consultation';
$landing['blog'] = ['heading' => 'The Journal'];
$landing['_examples']['posts'] = [
    ['title' => 'When a Handshake Deal Goes to Court', 'excerpt' => 'What "consideration" actually means when the other side\'s memory changes.', 'featured_image' => 'https://images.unsplash.com/photo-1521791055366-0d553872125f?w=800&h=400&fit=crop'],
    ['title' => 'Trusts for Blended Families: The Three Traps', 'excerpt' => 'The drafting errors that surface decades later — and the clauses that prevent them.', 'featured_image' => 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=800&h=400&fit=crop'],
    ['title' => 'Inside a Hostile Acquisition: A Postmortem', 'excerpt' => 'What our client\'s board did right in the first seventy-two hours — and what almost undid it.', 'featured_image' => 'https://images.unsplash.com/photo-1505664194779-8beaceb93744?w=800&h=400&fit=crop'],
];

return $landing;
