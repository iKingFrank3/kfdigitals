<?php
/** Mercantile — full-site preset. Same copy as the landing plus the
 *  sections the extra pages use (faq, blog heading). */
$landing = require __DIR__ . '/../mercantile/preset.php';

$landing['contact']['heading']      = 'Questions, Orders, Hello';
$landing['contact']['form_heading'] = 'Send us a message';
$landing['faq'] = [
    'heading' => 'Shipping, Returns & Such',
    'items' => [
        ['q' => 'How fast do orders ship?', 'a' => 'In-stock items leave within 2 business days. Asheville-area orders over $50 get free same-day delivery.'],
        ['q' => 'What\'s the return policy?', 'a' => '30 days, no questions — bring it back or mail it. We refund the original payment method as soon as it arrives.'],
        ['q' => 'Do you ship outside the US?', 'a' => 'Not yet — it\'s on the list. Join the mailing list and we\'ll announce it there first.'],
        ['q' => 'Can I pick up my order in-store?', 'a' => 'Always. Choose pickup at checkout and we\'ll have it bagged and ready, usually within the hour.'],
        ['q' => 'Do you gift wrap?', 'a' => 'Free kraft-and-twine wrap on any item, and we\'ll handwrite your note. Just say so in the order comments.'],
    ],
];
$landing['blog'] = ['heading' => 'The Journal'];
$landing['_examples']['posts'] = [
    ['title' => 'Meet the Maker: The Potter on Hilliard Ave', 'excerpt' => 'How our stoneware mugs go from river clay to your morning shelf.', 'featured_image' => 'https://images.unsplash.com/photo-1459908676235-d5f02a50184b?w=800&h=400&fit=crop'],
    ['title' => 'What We Look For When We Buy', 'excerpt' => 'The four questions every product has to answer before it earns shelf space.', 'featured_image' => 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=800&h=400&fit=crop'],
    ['title' => 'Gift Guide: For the Person Who Has Everything', 'excerpt' => 'Twelve things they don\'t have yet — because we checked.', 'featured_image' => 'https://images.unsplash.com/photo-1513201099705-a9746e1e201f?w=800&h=400&fit=crop'],
];

return $landing;
