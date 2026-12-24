<?php
/** Mercantile — preset content (content v2). Curated-shop voice: fewer,
 *  better things. '_examples' are preview-only and never copied into
 *  buyer drafts. */
$u = 'https://images.unsplash.com/';

return [
    'brand' => [
        'name'    => 'Juniper & Pine Mercantile',
        'tagline' => 'Everyday goods, chosen well',
        'palette' => 'signature',
        'phone'   => '(555) 018-7766',
        'email'   => 'hello@juniperandpine.example',
        'city'    => 'Asheville, NC',
        'hours'   => 'Tue–Sun 10am–6pm',
    ],
    'hero' => [
        'kicker'       => 'New Fall Arrivals',
        'headline'     => 'Fewer Things. Better Things.',
        'subheadline'  => 'A small shop of home goods and gifts, chosen for how they\'re made and how long they last. In-store and shipped anywhere.',
        'image'        => $u . 'photo-1441984904996-e0b6ba687e04?w=1600&q=80&auto=format&fit=crop',
        'primary_cta'  => ['label' => 'Shop the Collection', 'url' => '#shop'],
        'secondary_cta'=> ['label' => 'Our Story', 'url' => '#about'],
    ],
    'shop' => [
        'heading' => 'The Collection',
    ],
    'services' => [
        'heading'    => 'Why Shop Small',
        'subheading' => 'What you get from a shop that picks everything by hand.',
        'items' => [
            ['icon' => 'star',   'title' => 'Curated, Not Stocked', 'text' => 'Every item is chosen for quality and story — no filler, no drop-ship catalogs.'],
            ['icon' => 'cart',   'title' => 'Free Local Delivery', 'text' => 'Same-day delivery across Asheville on orders over $50, carefully packed.'],
            ['icon' => 'tag',    'title' => 'Fair Prices, Honest Markups', 'text' => 'We work directly with makers, so prices stay reasonable and makers get paid.'],
            ['icon' => 'heart',  'title' => 'Easy Returns', 'text' => '30 days, no questions, in-store or by mail. If it isn\'t right, we\'ll make it right.'],
        ],
    ],
    'about' => [
        'heading' => 'A Shop With a Point of View',
        'body'    => "Juniper & Pine opened in 2016 with fifty products and a belief: people don't need more stuff, they need better stuff.\n\nWe still work with many of the same makers we found that first year — potters, weavers, candlemakers, a woodshop two valleys over. Come browse in person; the coffee's always on.",
        'image'   => $u . 'photo-1472851294608-062f824d29cc?w=1200&q=80&auto=format&fit=crop',
    ],
    'cta' => [
        'heading'    => 'Visit the Shop or Browse Online',
        'subheading' => 'New arrivals land every Thursday — the good ones never last the weekend.',
        'primary_cta'   => ['label' => 'Shop the Collection', 'url' => '#shop'],
        'secondary_cta' => ['label' => '', 'url' => ''],
    ],
    'contact' => [
        'heading'      => 'Say Hello',
        'form_heading' => 'Questions about an item or an order?',
    ],
    'seo' => [
        'title'       => '',
        'description' => '',
    ],
    '_examples' => [
        'products' => [
            ['name' => 'Hand-Thrown Stoneware Mug', 'description' => 'Made by a potter in the River Arts District. Holds 12 oz of your mornings.', 'price' => 38, 'image' => $u . 'photo-1514228742587-6b1558fcca3d?w=800&q=80&auto=format&fit=crop'],
            ['name' => 'Pine & Cedar Candle', 'description' => 'Soy wax, wood wick, 60-hour burn. Smells like the trail behind the shop.', 'price' => 26, 'image' => $u . 'photo-1603006905003-be475563bc59?w=800&q=80&auto=format&fit=crop'],
            ['name' => 'Woven Cotton Throw', 'description' => 'Loom-woven in natural dyes. Gets softer every wash.', 'price' => 84, 'image' => $u . 'photo-1600166898405-da9535204843?w=800&q=80&auto=format&fit=crop'],
        ],
        'reviews' => [
            ['name' => 'Claire M.', 'location' => 'Asheville', 'rating' => 5, 'text' => 'My go-to for gifts — everything feels considered. The owner wrapped my order and wrote the card by hand.'],
            ['name' => 'Jordan K.', 'location' => 'Online order', 'rating' => 5, 'text' => 'Ordered a mug set sight-unseen and it arrived packed like heirloom china. Better in person than in photos.'],
            ['name' => 'The Nguyens', 'location' => 'Weaverville', 'rating' => 5, 'text' => 'We furnish slowly and deliberately. Half our house is from this shop and none of it has ever broken or bored us.'],
        ],
    ],
];
