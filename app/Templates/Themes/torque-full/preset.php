<?php
/** Torque Auto — full-site preset. Same copy as the landing plus the
 *  sections the extra pages use (faq, blog heading). */
$landing = require __DIR__ . '/../torque/preset.php';

$landing['contact']['heading']      = 'Get a Straight Answer';
$landing['contact']['form_heading'] = 'Request service or a free estimate';
$landing['faq'] = [
    'heading' => 'Straight Answers',
    'items' => [
        ['q' => 'Do I need an appointment?', 'a' => 'Walk-ins are welcome for oil changes and inspections. For repairs, booking ahead gets you a same-day slot most days.'],
        ['q' => 'Will you work on my warranty?', 'a' => 'Yes — factory-scheduled maintenance done to spec keeps your warranty intact, and we stamp the service record.'],
        ['q' => 'How does the 24-month warranty work?', 'a' => 'Every repair is covered 24 months / 24,000 miles, parts and labor, nationwide — in writing on your invoice.'],
        ['q' => 'Do you charge for diagnostics?', 'a' => 'A flat diagnostic fee that\'s credited toward your repair. You approve everything before we start — photos included.'],
        ['q' => 'Do you work on hybrids and EVs?', 'a' => 'We service most hybrid systems and routine EV maintenance. High-voltage battery work gets referred to a certified specialist.'],
    ],
];
$landing['blog'] = ['heading' => 'From the Lift'];
$landing['_examples']['posts'] = [
    ['title' => 'What That Check Engine Light Actually Means', 'excerpt' => 'From gas cap to catalytic converter — how to tell urgent from "book it this week."', 'featured_image' => 'https://images.unsplash.com/photo-1487754180451-c456f719a1fc?w=800&h=400&fit=crop'],
    ['title' => '5 Maintenance Items That Save You Thousands', 'excerpt' => 'The boring services — fluid, filters, timing — that prevent the expensive failures.', 'featured_image' => 'https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?w=800&h=400&fit=crop'],
    ['title' => 'Brake Noise: When to Worry and When to Wait', 'excerpt' => 'Squeak, grind, or clunk — decoding what your brakes are telling you.', 'featured_image' => 'https://images.unsplash.com/photo-1625047509168-a7026f36de04?w=800&h=400&fit=crop'],
];

return $landing;
