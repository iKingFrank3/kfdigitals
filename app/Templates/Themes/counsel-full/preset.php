<?php
/** Counsel — full-site preset (content v2). Same copy as the landing plus
 *  the blog heading the extra page uses. */
$landing = require __DIR__ . '/../counsel/preset.php';

$landing['contact']['heading']      = 'Speak With an Attorney';
$landing['contact']['form_heading'] = 'Request a free 30-minute consultation';
$landing['blog'] = ['heading' => 'Notes From the Firm'];
$landing['_examples']['posts'] = [
    ['title' => 'What Actually Happens in a Massachusetts Divorce', 'excerpt' => 'The timeline, the paperwork, and the decisions that matter most — explained plainly.', 'featured_image' => 'https://images.unsplash.com/photo-1450101499163-c8848c66ca85?w=800&h=400&fit=crop'],
    ['title' => 'Five Estate Planning Mistakes That Cost Families Dearly', 'excerpt' => 'The avoidable errors we see most often — and the two meetings that prevent them.', 'featured_image' => 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=800&h=400&fit=crop'],
    ['title' => 'Before You Sign That Severance Agreement', 'excerpt' => 'What the release really means, what you can negotiate, and when to push back.', 'featured_image' => 'https://images.unsplash.com/photo-1521791055366-0d553872125f?w=800&h=400&fit=crop'],
];

return $landing;
