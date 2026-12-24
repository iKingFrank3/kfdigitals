<?php
require_once __DIR__ . '/../../assets/php/normalize_content.php';

$defaults = [
    'meta' => [
        'title' => 'MyEcommerceShop | Premium Deals & Great Savings',
        'description' => 'Discover amazing deals on quality products at MyEcommerceShop. Premium clearance items, trusted brands, and unbeatable prices.',
        'keywords' => 'liquidation, clearance, deals, discount shopping, warehouse sales',
        'canonical' => '',
        'og_image' => ''
    ],
    'branding' => [
        'business_name' => 'MyEcommerceShop',
        'tagline' => 'Premium Deals, Great Savings',
        'logo' => 'https://images.unsplash.com/photo-1605100804763-247f67b3557e?w=200&h=200&fit=crop',
        'favicon' => 'https://images.unsplash.com/photo-1605100804763-247f67b3557e?w=32&h=32&fit=crop',
        'primary_color' => '#6366f1',
        'secondary_color' => '#374151',
        'accent_color' => '#f59e0b',
        'font_heading' => 'Poppins',
        'font_body' => 'Inter'
    ],
    'contact' => [
        'phone' => '(555) 888-9999',
        'email' => 'deals@myecommerceshop.com',
        'address_1' => '789 Clearance Boulevard',
        'address_2' => '',
        'city' => 'Deal City',
        'state' => 'ST',
        'zip' => '98765',
        'hours' => 'Mon-Sat: 9am-8pm, Sun: 10am-6pm',
        'social_links' => [
            'facebook' => '#',
            'instagram' => '#',
            'twitter' => '#',
            'youtube' => '#'
        ]
    ],
    'hero' => [
        'headline' => 'Premium Liquidation Deals You Can\'t Resist',
        'subheadline' => 'Shop quality products from trusted brands at unbeatable prices. New arrivals daily!',
        'cta_text' => 'Shop Now',
        'background_image' => 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1600&h=900&fit=crop',
        'video_background' => ''
    ],
    'featured_categories' => [
        [
            'title' => 'Electronics',
            'description' => 'Latest gadgets and tech at liquidation prices',
            'icon' => 'fas fa-laptop',
            'image' => 'https://images.unsplash.com/photo-1498049860654-af1a5c5668ba?w=800&h=600&fit=crop',
            'product_count' => '250+ Items',
            'page_content' => [
                'hero_text' => 'Electronics Clearance',
                'detail' => 'Discover amazing deals on the latest electronics, from smartphones to smart home devices.',
                'services' => ['Smartphones & Tablets', 'Laptops & Computers', 'Smart Home Devices', 'Audio & Video', 'Gaming Consoles', 'Accessories']
            ]
        ],
        [
            'title' => 'Home & Garden',
            'description' => 'Everything for your home at amazing prices',
            'icon' => 'fas fa-home',
            'image' => 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?w=800&h=600&fit=crop',
            'product_count' => '180+ Items',
            'page_content' => [
                'hero_text' => 'Home & Garden Deals',
                'detail' => 'Transform your living space with our premium home and garden products at clearance prices.',
                'services' => ['Furniture', 'Kitchen & Dining', 'Bedding & Bath', 'Home Decor', 'Garden Tools', 'Storage Solutions']
            ]
        ],
        [
            'title' => 'Fashion & Apparel',
            'description' => 'Designer brands at clearance prices',
            'icon' => 'fas fa-tshirt',
            'image' => 'https://images.unsplash.com/photo-1445205170230-7a29e67c2ba9?w=800&h=600&fit=crop',
            'product_count' => '320+ Items',
            'page_content' => [
                'hero_text' => 'Fashion Clearance',
                'detail' => 'Shop designer fashion and apparel at unbeatable prices. Quality clothing for every style.',
                'services' => ["Men's Clothing", "Women's Clothing", "Kids' Fashion", 'Shoes & Accessories', 'Bags & Wallets', 'Jewelry']
            ]
        ],
        [
            'title' => 'Sports & Outdoors',
            'description' => 'Gear up for adventure at discount prices',
            'icon' => 'fas fa-football-ball',
            'image' => 'https://images.unsplash.com/photo-1517649763962-0c623066013b?w=800&h=600&fit=crop',
            'product_count' => '150+ Items',
            'page_content' => [
                'hero_text' => 'Sports & Outdoors',
                'detail' => 'Get ready for adventure with our premium sports and outdoor equipment at clearance prices.',
                'services' => ['Fitness Equipment', 'Outdoor Gear', 'Team Sports', 'Camping & Hiking', 'Water Sports', 'Cycling']
            ]
        ]
    ],
    'featured_products' => [
        [
            'title' => 'Premium Wireless Headphones',
            'description' => 'High-quality noise-cancelling headphones',
            'price' => '$49.99',
            'original_price' => '$199.99',
            'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&h=600&fit=crop',
            'badge' => '75% OFF',
            'category' => 'Electronics'
        ],
        [
            'title' => 'Smart Home Security Camera',
            'description' => 'HD security camera with night vision',
            'price' => '$29.99',
            'original_price' => '$129.99',
            'image' => 'https://images.unsplash.com/photo-1526170375885-4d8ecf77b99f?w=800&h=600&fit=crop',
            'badge' => '77% OFF',
            'category' => 'Electronics'
        ],
        [
            'title' => 'Designer Handbag Collection',
            'description' => 'Premium leather handbag set',
            'price' => '$89.99',
            'original_price' => '$349.99',
            'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=800&h=600&fit=crop',
            'badge' => '74% OFF',
            'category' => 'Fashion'
        ],
        [
            'title' => 'Professional Kitchen Set',
            'description' => 'Complete stainless steel cookware set',
            'price' => '$39.99',
            'original_price' => '$159.99',
            'image' => 'https://images.unsplash.com/photo-1572635196237-14b3f281503f?w=800&h=600&fit=crop',
            'badge' => '75% OFF',
            'category' => 'Home'
        ]
    ],
    'trust_badges' => [
        [
            'icon' => 'fas fa-shipping-fast',
            'title' => 'Fast Shipping',
            'description' => 'Free shipping on orders over $50'
        ],
        [
            'icon' => 'fas fa-shield-alt',
            'title' => 'Secure Shopping',
            'description' => '100% secure payment processing'
        ],
        [
            'icon' => 'fas fa-undo',
            'title' => 'Easy Returns',
            'description' => '30-day return policy'
        ],
        [
            'icon' => 'fas fa-headset',
            'title' => 'Customer Support',
            'description' => '24/7 customer service'
        ]
    ],
    'newsletter' => [
        'headline' => 'Get Exclusive Deals',
        'description' => 'Subscribe to our newsletter and be the first to know about new arrivals and special promotions.',
        'placeholder' => 'Enter your email address'
    ],
    'testimonials' => [
        [
            'name' => 'Emily Rodriguez',
            'location' => 'Deal City',
            'rating' => 5,
            'text' => 'Amazing deals on quality products! I saved over $500 on my last purchase. Highly recommend MyEcommerceShop!',
            'image' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=200&h=200&fit=crop&crop=face'
        ],
        [
            'name' => 'David Thompson',
            'location' => 'Deal City',
            'rating' => 5,
            'text' => 'Found exactly what I needed at half the price. Fast shipping and excellent customer service.',
            'image' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=200&h=200&fit=crop&crop=face'
        ],
        [
            'name' => 'Lisa Chen',
            'location' => 'Deal City',
            'rating' => 5,
            'text' => 'The quality of products is amazing for the prices. I shop here regularly and always find great deals.',
            'image' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=200&h=200&fit=crop&crop=face'
        ]
    ],
    'page_structure' => [
        'show_hero' => true,
        'show_categories' => true,
        'show_products' => true,
        'show_trust_badges' => true,
        'show_newsletter' => true,
        'testimonials' => ['show_on_homepage' => true, 'show_as_page' => false],
        'contact' => ['show_on_homepage' => true, 'show_as_page' => false]
    ],
    'navigation' => [
        'show_categories' => true,
        'show_products' => true,
        'dropdown_section' => 'categories'
    ],
    'custom_pages' => []
];

$_use_defaults = !empty($page['_from_db']) ? strip_demo_defaults($defaults) : $defaults;
$content = deep_merge_replace_numeric($_use_defaults, $page ?? []);
$content = cleanup_merged_content($content);

// Cross-template: if content has services (from non-ecommerce template), map to featured_categories
if (!empty($page['_services_list'] ?? []) && empty($page['featured_categories'] ?? [])) {
    $mappedCats = [];
    foreach ($page['_services_list'] as $svc) {
        if (!empty($svc['title'])) {
            $mappedCats[] = [
                'title' => $svc['title'],
                'description' => $svc['description'] ?? '',
                'icon' => $svc['icon'] ?? 'fas fa-tag',
                'image' => $svc['image'] ?? '',
                'product_count' => '',
                'page_content' => $svc['page_content'] ?? []
            ];
        }
    }
    if (!empty($mappedCats)) {
        $content['featured_categories'] = $mappedCats;
    }
}

// Normalize list fields — editor may save nested {items:[...]} format
foreach (['featured_categories', 'featured_products', 'trust_badges', 'testimonials'] as $_field) {
    if (!is_array($content[$_field] ?? null)) {
        $content[$_field] = [];
    }
    if (isset($content[$_field]['items']) && is_array($content[$_field]['items'])) {
        $content[$_field] = $content[$_field]['items'];
    }
    $content[$_field] = array_values(array_filter($content[$_field], 'is_array'));
}
// Resolve testimonials via the shared helper — user items first, demo items
// in builder previews, nothing on live renders.
$content['testimonials'] = template_testimonial_items($page, $defaults['testimonials'] ?? []);

// Add slugs to categories
foreach ($content['featured_categories'] as &$category) {
    $category['slug'] = strtolower(preg_replace('/[^a-zA-Z0-9]/', '-', $category['title'] ?? ''));
}
unset($category);

$branding = $content['branding'];
$contact = $content['contact'];
$meta = $content['meta'];
$hero = $content['hero'];
$featuredCategories = $content['featured_categories'];
$featuredProducts = $content['featured_products'];
$trustBadges = $content['trust_badges'];
$newsletter = $content['newsletter'];
$testimonials = $content['testimonials'];
$pageStructure = $content['page_structure'];
$navigation = $content['navigation'];
$customPages = $content['custom_pages'];

// Page structure toggles
$testimonialsConfig = $pageStructure['testimonials'] ?? ['show_on_homepage' => true, 'show_as_page' => false];
$contactConfig = $pageStructure['contact'] ?? ['show_on_homepage' => true, 'show_as_page' => false];

// Custom pages (max 5)
$customPages = array_filter($customPages, function($p) { return !empty($p['title']); });
$customPages = array_slice($customPages, 0, 5);
foreach ($customPages as &$cp) {
    if (empty($cp['slug'])) {
        $cp['slug'] = strtolower(preg_replace('/[^a-z0-9]+/', '-', trim($cp['title'])));
        $cp['slug'] = trim($cp['slug'], '-');
    }
}
unset($cp);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($meta['page_title'] ?? $meta['title'] ?? $meta['business_name'] ?? '') ?></title>
    <meta name="description" content="<?= htmlspecialchars($meta['description']) ?>">
    <meta name="keywords" content="<?= htmlspecialchars($meta['keywords']) ?>">
    <?php if (!empty($meta['canonical'])): ?>
    <link rel="canonical" href="<?= htmlspecialchars($meta['canonical']) ?>">
    <?php endif; ?>
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?= htmlspecialchars($meta['page_title'] ?? $meta['title'] ?? $meta['business_name'] ?? '') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($meta['description']) ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="<?= htmlspecialchars($meta['og_image']) ?>">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Custom Styles -->
    <style>
        :root {
            --primary: <?= $branding['primary_color'] ?>;
            --secondary: <?= $branding['secondary_color'] ?>;
            --accent: <?= $branding['accent_color'] ?>;
            --font-heading: '<?= $branding['font_heading'] ?>', sans-serif;
            --font-body: '<?= $branding['font_body'] ?>', sans-serif;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: var(--font-body); background: #fff; color: #374151; margin: 0; }
        .font-heading { font-family: var(--font-heading); }
        .text-primary { color: var(--primary); }
        .bg-primary { background-color: var(--primary); }
        .text-accent { color: var(--accent); }
        .bg-accent { background-color: var(--accent); }

        /* ── LOADING SCREEN ── */
        #loading-screen {
            position: fixed; inset: 0;
            background: #fff;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            z-index: 9999; transition: opacity 0.5s ease;
        }
        .ec-loader-bag {
            font-size: 3.5rem; color: var(--primary);
            animation: ec-bag-bounce 0.9s ease-in-out infinite alternate;
        }
        @keyframes ec-bag-bounce {
            0%  { transform: translateY(0) scale(1);   opacity: 1; }
            100%{ transform: translateY(-18px) scale(1.1); opacity: 0.7; }
        }
        .ec-loader-dots { display: flex; gap: 8px; margin-top: 18px; }
        .ec-loader-dots span {
            width: 8px; height: 8px; border-radius: 50%; background: var(--primary);
            animation: ec-dot-flash 1.2s infinite;
        }
        .ec-loader-dots span:nth-child(2){ animation-delay: 0.2s; }
        .ec-loader-dots span:nth-child(3){ animation-delay: 0.4s; }
        @keyframes ec-dot-flash { 0%,80%,100%{ opacity:0.2 } 40%{ opacity:1 } }

        /* ── ANNOUNCEMENT BAR ── */
        .ec-announce {
            background: var(--accent); color: #1a1a1a;
            font-size: 0.82rem; font-weight: 700;
            padding: 8px 0; overflow: hidden; white-space: nowrap;
            position: fixed; top: 0; left: 0; right: 0; z-index: 40;
        }
        .ec-announce-inner {
            display: inline-block;
            animation: marquee-scroll 22s linear infinite;
            padding-left: 100%;
        }
        @keyframes marquee-scroll { 0%{ transform:translateX(0) } 100%{ transform:translateX(-50%) } }

        /* ── NAVBAR ── */
        .ec-navbar {
            background: #fff; border-bottom: 1px solid #e5e7eb;
            position: fixed; top: 36px; left: 0; right: 0; z-index: 50;
            transition: box-shadow 0.3s;
        }
        .ec-navbar.scrolled { box-shadow: 0 2px 16px rgba(99,102,241,0.1); }
        .ec-search-bar {
            flex: 1; max-width: 320px;
            display: flex; align-items: center;
            background: #f3f4f6; border-radius: 9999px;
            padding: 8px 16px; gap: 8px;
            font-size: 0.85rem; color: #9ca3af;
        }

        /* ── HERO ── */
        .ec-hero {
            min-height: 88vh; padding-top: 104px;
            background: linear-gradient(135deg, var(--primary) 0%, #818cf8 50%, #fff 100%);
            display: flex; align-items: center; overflow: hidden;
        }
        .ec-hero-left { flex: 0 0 52%; padding-right: 2rem; }
        .ec-hero-right {
            flex: 0 0 48%; display: flex; align-items: center;
            justify-content: center; position: relative;
        }
        .ec-product-card {
            background: #fff; border-radius: 20px;
            padding: 1.5rem; width: 280px;
            box-shadow: 0 24px 48px rgba(99,102,241,0.2);
            position: relative; z-index: 2;
            transform: rotate(3deg);
        }
        .ec-product-card:hover { transform: rotate(0deg) scale(1.02); transition: transform 0.3s ease; }
        .ec-starburst {
            position: absolute; top: -16px; right: -16px; z-index: 3;
            width: 64px; height: 64px; background: #ef4444; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 900; font-size: 0.7rem; text-align: center;
            animation: spin-slow 8s linear infinite; line-height: 1.2;
        }
        @keyframes spin-slow { 0%{transform:rotate(0deg)} 100%{transform:rotate(360deg)} }
        .hero-trust-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(255,255,255,0.15); backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 9999px; padding: 6px 14px;
            font-size: 0.78rem; font-weight: 600; color: #fff;
        }
        .btn-ec-primary {
            display: inline-flex; align-items: center; gap: 8px;
            background: #fff; color: var(--primary);
            border-radius: 9999px; padding: 0.9rem 2rem;
            font-weight: 700; font-size: 0.95rem; cursor: pointer;
            transition: all 0.25s; border: none; font-family: var(--font-body);
        }
        .btn-ec-primary:hover { background: #f5f3ff; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(99,102,241,0.3); }
        .btn-ec-outline {
            display: inline-flex; align-items: center; gap: 8px;
            background: transparent; color: #fff;
            border-radius: 9999px; padding: 0.9rem 2rem;
            font-weight: 700; font-size: 0.95rem; cursor: pointer;
            transition: all 0.25s; border: 2px solid rgba(255,255,255,0.7);
            font-family: var(--font-body); text-decoration: none;
        }
        .btn-ec-outline:hover { background: rgba(255,255,255,0.15); }

        /* ── BENTO CATEGORIES ── */
        .bento-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            grid-template-rows: 280px 200px;
            gap: 1rem;
        }
        .bento-item { border-radius: 20px; overflow: hidden; position: relative; cursor: pointer; }
        .bento-item-large { grid-row: span 2; }
        .bento-item img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.4s ease; }
        .bento-item:hover img { transform: scale(1.05); }
        .bento-item:hover { box-shadow: 0 0 0 3px var(--primary); }
        .bento-overlay {
            position: absolute; inset: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.7) 0%, transparent 60%);
            display: flex; flex-direction: column; justify-content: flex-end;
            padding: 1.25rem;
        }
        .bento-icon-fallback { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 4rem; background: linear-gradient(135deg, var(--primary), #818cf8); color: rgba(255,255,255,0.5); }

        /* ── HORIZONTAL SCROLL PRODUCTS ── */
        .product-scroll {
            display: flex; gap: 1.25rem; overflow-x: auto;
            scroll-snap-type: x mandatory; scroll-behavior: smooth;
            padding: 0.5rem 0.25rem 1rem; -webkit-overflow-scrolling: touch;
        }
        .product-scroll::-webkit-scrollbar { height: 4px; }
        .product-scroll::-webkit-scrollbar-track { background: #f3f4f6; border-radius: 9999px; }
        .product-scroll::-webkit-scrollbar-thumb { background: var(--primary); border-radius: 9999px; }
        .product-scroll-item {
            flex: 0 0 240px; scroll-snap-align: start;
            background: #fff; border-radius: 16px;
            border: 1px solid #e5e7eb; overflow: hidden;
            transition: box-shadow 0.2s;
        }
        .product-scroll-item:hover { box-shadow: 0 8px 24px rgba(99,102,241,0.15); }
        .product-scroll-item img { width: 100%; height: 160px; object-fit: cover; }
        .ribbon {
            position: absolute; top: 12px; right: -6px;
            background: #ef4444; color: #fff; font-size: 0.7rem; font-weight: 700;
            padding: 3px 12px 3px 8px;
            clip-path: polygon(0 0,100% 0,100% 100%,0 100%,8% 50%);
        }

        /* ── TRUST BANNER ── */
        .trust-banner { background: #eef2ff; border-top: 2px solid #c7d2fe; border-bottom: 2px solid #c7d2fe; padding: 1.5rem 0; }
        .trust-badge-item { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 0.9rem; color: #374151; }
        .trust-divider { width: 1px; height: 36px; background: #c7d2fe; }

        /* ── NEWSLETTER ── */
        .ec-newsletter { background: linear-gradient(135deg, var(--primary) 0%, #7c3aed 100%); }
        .nl-input-group { display: flex; max-width: 440px; margin: 0 auto; border-radius: 9999px; overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,0.15); }
        .nl-input { flex: 1; border: none; padding: 0.9rem 1.5rem; font-family: var(--font-body); font-size: 0.95rem; outline: none; color: #111; }
        .nl-btn { background: var(--accent); color: #111; font-weight: 700; padding: 0.9rem 1.5rem; border: none; cursor: pointer; font-family: var(--font-body); font-size: 0.9rem; }

        /* ── TESTIMONIALS ── */
        .t-card-ec { background: #fff; border-radius: 16px; padding: 1.75rem; border: 1px solid #e5e7eb; box-shadow: 0 2px 12px rgba(99,102,241,0.06); }
        .t-verified { display: inline-flex; align-items: center; gap: 5px; background: #dcfce7; color: #166534; border-radius: 9999px; padding: 2px 10px; font-size: 0.73rem; font-weight: 600; }

        /* ── CATEGORY SUB-PAGE ── */
        .cat-page-hero {
            min-height: 320px; padding-top: 104px;
            background: linear-gradient(135deg, var(--primary), #818cf8);
            display: flex; align-items: center;
        }
        .cat-feature-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
        }
        .cat-feature-item {
            background: #f8f8ff; border: 1px solid #e0e7ff;
            border-radius: 12px; padding: 1.25rem;
            display: flex; align-items: center; gap: 12px;
            transition: box-shadow 0.2s;
        }
        .cat-feature-item:hover{ box-shadow: 0 4px 12px rgba(99,102,241,0.12); }

        /* ── FOOTER ── */
        .ec-footer { background: #1a1a2e; color: #e2e8f0; padding: 3.5rem 0 1.5rem; }

        /* ── RESPONSIVE ── */
        @media (max-width: 768px) {
            .ec-hero { flex-direction: column; padding-top: 110px; }
            .ec-hero-left { flex: none; width: 100%; padding-right: 0; text-align: center; }
            .ec-hero-right { display: none; }
            .bento-grid { grid-template-columns: 1fr; grid-template-rows: auto; }
            .bento-item-large { grid-row: span 1; height: 220px; }
            .bento-item-small { height: 160px; }
        }
        /* Category Dropdown */
        .svc-dropdown{position:relative;}
        .svc-dropdown-toggle{cursor:pointer;}
        .svc-dropdown-menu{display:none;position:absolute;top:100%;left:50%;transform:translateX(-50%);min-width:220px;padding-top:.75rem;padding-left:0;padding-right:0;padding-bottom:.5rem;background:#fff;border-radius:0 0 10px 10px;box-shadow:0 8px 30px rgba(0,0,0,0.12);border:1px solid #e5e7eb;border-top:none;z-index:100;max-height:70vh;overflow-y:auto;}
        .svc-dropdown-menu::before{content:'';position:absolute;top:0;left:50%;transform:translateX(-50%);border-left:6px solid transparent;border-right:6px solid transparent;border-bottom:6px solid #fff;}
        .svc-dropdown:hover .svc-dropdown-menu{display:block;}
        .svc-dropdown-menu a{display:flex;align-items:center;gap:.6rem;padding:.55rem 1.25rem;font-size:.82rem;color:#4b5563;font-weight:500;transition:all .15s;cursor:pointer;white-space:nowrap;}
        .svc-dropdown-menu a:hover{color:var(--primary);background:#f5f3ff;}
        .svc-dropdown-menu a i{color:var(--primary);font-size:.7rem;width:16px;text-align:center;}
    </style>
</head>
<body class="bg-white">

    <!-- Loading Screen -->
    <div class="loading-screen">
        <div class="spinner"></div>
        <p class="text-xl">Loading...</p>
    </div>

    <!-- Booking Modal -->
    <div id="booking-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4" style="z-index:9999;">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full overflow-y-auto" style="max-height:90vh;">
            <div class="text-white p-6 rounded-t-lg" style="background: var(--primary);">

                <div class="flex justify-between items-center">
                    <div>
                        <h2 class="font-serif text-2xl font-bold"><?= htmlspecialchars($booking_settings['form_title'] ?? 'Schedule Consultation') ?></h2>
                        <p class="text-white/70 mt-1"><?= htmlspecialchars($booking_settings['form_subtitle'] ?? 'Book your product consultation') ?></p>
                    </div>
                    <button onclick="closeBookingModal()" class="text-white hover:text-gray-200 transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <form id="booking-form" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">First Name <span class="text-red-500">*</span></label>
                            <input type="text" name="firstName" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Last Name <span class="text-red-500">*</span></label>
                            <input type="text" name="lastName" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email <span class="text-red-500">*</span></label>
                            <input type="email" name="email" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Phone <span class="text-red-500">*</span></label>
                            <input type="tel" name="phone" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Service Type <span class="text-red-500">*</span></label>
                        <select name="service_type" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                            <option value="">Select a service</option>
                            <?php if (!empty($booking_settings['services_json'])): ?>
                                <?php foreach ($booking_settings['services_json'] as $service): ?>
                                <option value="<?= htmlspecialchars($service) ?>"><?= htmlspecialchars($service) ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="Product Consultation">Product Consultation</option>
                                <option value="Order Support">Order Support</option>
                                <option value="Returns">Returns</option>
                                <option value="General Inquiry">General Inquiry</option>
                            <?php endif; ?>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Preferred Date <span class="text-red-500">*</span></label>
                            <input type="date" name="preferred_date" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Preferred Time <span class="text-red-500">*</span></label>
                            <select name="preferred_time" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                <option value="">Select time</option>
                                <?php if (!empty($booking_settings['available_hours_json'])): ?>
                                    <?php foreach ($booking_settings['available_hours_json'] as $hour): ?>
                                    <option value="<?= htmlspecialchars($hour) ?>"><?= htmlspecialchars($hour) ?></option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="9:00 AM">9:00 AM</option>
                                    <option value="10:00 AM">10:00 AM</option>
                                    <option value="11:00 AM">11:00 AM</option>
                                    <option value="12:00 PM">12:00 PM</option>
                                    <option value="1:00 PM">1:00 PM</option>
                                    <option value="2:00 PM">2:00 PM</option>
                                    <option value="3:00 PM">3:00 PM</option>
                                    <option value="4:00 PM">4:00 PM</option>
                                    <option value="5:00 PM">5:00 PM</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-3">Preferred Contact Method</label>
                        <div class="space-y-3">
                            <label class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                                <input type="radio" name="consultationType" value="video" class="mr-3">
                                <div><div class="font-medium">Video Call</div><div class="text-sm text-gray-600">Online consultation</div></div>
                            </label>
                            <label class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                                <input type="radio" name="consultationType" value="phone" class="mr-3">
                                <div><div class="font-medium">Phone Call</div><div class="text-sm text-gray-600">We'll call you</div></div>
                            </label>
                        </div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-shield-alt text-green-600 mt-1 mr-3"></i>
                            <div class="text-sm text-gray-700">
                                <p class="font-medium mb-1">Your Information is Secure</p>
                                <p>All information shared is confidential and will only be used to schedule your consultation.</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-4 pt-4">
                        <button type="submit" class="flex-1 text-white px-6 py-3 rounded-lg font-semibold transition-colors" style="background: var(--primary);">
                            <i class="fas fa-calendar-check mr-2"></i>Schedule Consultation
                        </button>
                        <button type="button" onclick="closeBookingModal()" class="flex-1 bg-gray-300 text-gray-700 px-6 py-3 rounded-lg font-semibold hover:bg-gray-400 transition-colors">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Announcement Bar -->
    <div class="ec-announce">
        <span class="ec-announce-inner">
            🔥 New deals added daily! &nbsp;|&nbsp; Free shipping on qualifying orders &nbsp;|&nbsp; 🏷️ Up to 80% off retail prices &nbsp;|&nbsp; ⚡ New inventory every week &nbsp;|&nbsp; 🔥 New deals added daily! &nbsp;|&nbsp; Free shipping on qualifying orders &nbsp;|&nbsp; 🏷️ Up to 80% off retail prices &nbsp;|&nbsp; ⚡ New inventory every week &nbsp;|&nbsp;
        </span>
    </div>

    <!-- Navigation -->
    <nav id="navbar" class="ec-navbar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-4">
                <a href="#" onclick="showHomePage(); return false;" class="flex items-center shrink-0">
                    <img src="<?= $branding['logo'] ?>" alt="<?= $branding['business_name'] ?>" class="h-9 w-auto">
                    <div class="ml-3 hidden sm:block">
                        <div class="font-heading font-bold text-gray-900 text-base"><?= $branding['business_name'] ?></div>
                    </div>
                </a>
                <div class="ec-search-bar hidden md:flex">
                    <i class="fas fa-search text-gray-400 text-sm"></i>
                    <span>Search deals, brands, categories…</span>
                </div>
                <div class="hidden md:flex items-center gap-6">
                    <?php if ($navigation['show_categories']): ?>
                    <div class="svc-dropdown">
                        <a onclick="showHomePage(); setTimeout(()=>document.getElementById('categories')?.scrollIntoView({behavior:'smooth'}),50)" class="svc-dropdown-toggle text-gray-600 hover:text-primary text-sm font-medium transition-colors cursor-pointer">Categories <i class="fas fa-chevron-down" style="font-size:.55rem;margin-left:.15rem;"></i></a>
                        <div class="svc-dropdown-menu">
                            <?php foreach ($featuredCategories as $cat): ?>
                            <a onclick="showPageContent('<?= htmlspecialchars($cat['slug'] ?? '') ?>')"><i class="<?= htmlspecialchars($cat['icon'] ?? 'fas fa-tag') ?>"></i><?= htmlspecialchars($cat['title'] ?? $cat['name'] ?? '') ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($navigation['show_products'])): ?>
                    <a onclick="showHomePage(); setTimeout(()=>document.getElementById('products')?.scrollIntoView({behavior:'smooth'}),50)" class="text-gray-600 hover:text-primary text-sm font-medium transition-colors cursor-pointer">Deals</a>
                    <?php endif; ?>
                    <?php if ($testimonialsConfig['show_as_page'] ?? false): ?>
                    <a onclick="showSectionPage('testimonials')" class="text-gray-600 hover:text-primary text-sm font-medium transition-colors cursor-pointer">Reviews</a>
                    <?php elseif ($testimonialsConfig['show_on_homepage'] ?? true): ?>
                    <a onclick="showHomePage(); setTimeout(()=>document.getElementById('testimonials')?.scrollIntoView({behavior:'smooth'}),50)" class="text-gray-600 hover:text-primary text-sm font-medium transition-colors cursor-pointer">Reviews</a>
                    <?php endif; ?>
                    <?php if ($contactConfig['show_as_page'] ?? false): ?>
                    <a onclick="showSectionPage('contact')" class="text-gray-600 hover:text-primary text-sm font-medium transition-colors cursor-pointer">Contact</a>
                    <?php elseif ($contactConfig['show_on_homepage'] ?? true): ?>
                    <a onclick="showHomePage(); setTimeout(()=>document.getElementById('contact')?.scrollIntoView({behavior:'smooth'}),50)" class="text-gray-600 hover:text-primary text-sm font-medium transition-colors cursor-pointer">Contact</a>
                    <?php endif; ?>
                    <?php if (!empty($blog_active)): ?>
                    <a onclick="showHomePage(); setTimeout(()=>document.getElementById('blog')?.scrollIntoView({behavior:'smooth'}),50)" class="text-gray-600 hover:text-primary text-sm font-medium transition-colors cursor-pointer">Blog</a>
                    <?php endif; ?>
                    <?php if (!empty($ecommerce_active)): ?>
                    <a onclick="showShopPage()" class="text-gray-600 hover:text-primary text-sm font-medium transition-colors cursor-pointer">Shop</a>
                    <?php endif; ?>
                    <?php foreach ($customPages as $cp): ?>
                    <a onclick="showPageContent('<?= htmlspecialchars($cp['slug'] ?? '') ?>')" class="text-gray-600 hover:text-primary text-sm font-medium transition-colors cursor-pointer"><?= htmlspecialchars($cp['title'] ?? '') ?></a>
                    <?php endforeach; ?>
                    <button class="relative p-2 text-gray-600 hover:text-primary transition-colors" aria-label="Cart">
                        <i class="fas fa-shopping-bag text-xl"></i>
                        <span class="absolute -top-1 -right-1 w-5 h-5 bg-accent text-white text-xs rounded-full flex items-center justify-center leading-none font-bold">0</span>
                    </button>
                    <button onclick="openBookingModal()" class="px-4 py-2 bg-primary text-white text-sm font-medium rounded-lg hover:bg-primary/90 transition-colors">
                        <i class="fas fa-calendar-check mr-2"></i>Book Consultation
                    </button>
                </div>
                <button onclick="toggleMobileMenu()" class="md:hidden p-2 text-gray-600" aria-label="Menu">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
        <div id="mobile-menu" class="hidden md:hidden border-t border-gray-100 bg-white">
            <div class="px-4 py-3 space-y-3">
                <?php if (!empty($navigation['show_categories'])): ?>
                <a onclick="showHomePage();setTimeout(()=>document.getElementById('categories')?.scrollIntoView({behavior:'smooth'}),50);toggleMobileMenu()" class="block text-gray-700 font-medium py-1 cursor-pointer">Categories</a>
                <?php foreach ($featuredCategories as $cat): ?>
                <a onclick="showPageContent('<?= htmlspecialchars($cat['slug'] ?? '') ?>');toggleMobileMenu()" class="block text-gray-400 text-sm py-1 cursor-pointer" style="padding-left:1rem;">— <?= htmlspecialchars($cat['title'] ?? $cat['name'] ?? '') ?></a>
                <?php endforeach; ?>
                <?php endif; ?>
                <?php if (!empty($navigation['show_products'])): ?>
                <a onclick="showHomePage();setTimeout(()=>document.getElementById('products')?.scrollIntoView({behavior:'smooth'}),50);toggleMobileMenu()" class="block text-gray-700 font-medium py-1 cursor-pointer">Deals</a>
                <?php endif; ?>
                <?php if ($testimonialsConfig['show_as_page'] ?? false): ?>
                <a onclick="showSectionPage('testimonials');toggleMobileMenu()" class="block text-gray-700 font-medium py-1 cursor-pointer">Reviews</a>
                <?php elseif ($testimonialsConfig['show_on_homepage'] ?? true): ?>
                <a onclick="showHomePage();setTimeout(()=>document.getElementById('testimonials')?.scrollIntoView({behavior:'smooth'}),50);toggleMobileMenu()" class="block text-gray-700 font-medium py-1 cursor-pointer">Reviews</a>
                <?php endif; ?>
                <?php if ($contactConfig['show_as_page'] ?? false): ?>
                <a onclick="showSectionPage('contact');toggleMobileMenu()" class="block text-gray-700 font-medium py-1 cursor-pointer">Contact</a>
                <?php elseif ($contactConfig['show_on_homepage'] ?? true): ?>
                <a onclick="showHomePage();setTimeout(()=>document.getElementById('contact')?.scrollIntoView({behavior:'smooth'}),50);toggleMobileMenu()" class="block text-gray-700 font-medium py-1 cursor-pointer">Contact</a>
                <?php endif; ?>
                <?php if (!empty($blog_active)): ?>
                <a onclick="showHomePage();setTimeout(()=>document.getElementById('blog')?.scrollIntoView({behavior:'smooth'}),50);toggleMobileMenu()" class="block text-gray-700 font-medium py-1 cursor-pointer">Blog</a>
                <?php endif; ?>
                <?php if (!empty($ecommerce_active)): ?>
                <a onclick="showShopPage();toggleMobileMenu()" class="block text-gray-700 font-medium py-1 cursor-pointer">Shop</a>
                <?php endif; ?>
                <?php foreach ($customPages as $cp): ?>
                <a onclick="showPageContent('<?= htmlspecialchars($cp['slug'] ?? '') ?>');toggleMobileMenu()" class="block text-gray-700 font-medium py-1 cursor-pointer"><?= htmlspecialchars($cp['title'] ?? '') ?></a>
                <?php endforeach; ?>
                <button onclick="openBookingModal();toggleMobileMenu()" class="w-full px-4 py-2 bg-primary text-white text-sm font-medium rounded-lg hover:bg-primary/90 transition-colors">
                    <i class="fas fa-calendar-check mr-2"></i>Book Consultation
                </button>
            </div>
        </div>
    </nav>

    <!-- HOME CONTENT -->
    <div id="home-content">

        <?php if ($pageStructure['show_hero']): ?>
        <!-- HERO -->
        <section class="ec-hero" id="home">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
                <div class="flex items-center py-16 md:py-24">
                    <div class="ec-hero-left">
                        <div class="flex flex-wrap gap-2 mb-6">
                            <span class="hero-trust-badge"><i class="fas fa-bolt"></i> Daily New Arrivals</span>
                            <span class="hero-trust-badge"><i class="fas fa-tag"></i> Up to 80% Off</span>
                            <span class="hero-trust-badge"><i class="fas fa-shield-alt"></i> Buyer Guarantee</span>
                        </div>
                        <h1 class="font-heading text-4xl md:text-6xl font-black text-white leading-tight mb-6"><?= $hero['headline'] ?></h1>
                        <p class="text-indigo-100 text-lg md:text-xl mb-8 max-w-xl leading-relaxed"><?= $hero['subheadline'] ?></p>
                        <div class="flex flex-wrap gap-4">
                            <button class="btn-ec-primary" onclick="document.getElementById('products').scrollIntoView({behavior:'smooth'})">
                                <i class="fas fa-shopping-bag"></i>
                                <?= $hero['cta_text'] ?? 'Browse All Deals' ?>
                            </button>
                            <a href="#categories" onclick="document.getElementById('categories').scrollIntoView({behavior:'smooth'}); return false;" class="btn-ec-outline">
                                <i class="fas fa-th-large"></i> View Categories
                            </a>
                        </div>
                    </div>
                    <div class="ec-hero-right">
                        <?php $fp = $featuredProducts[0] ?? ['title'=>'Featured Item','price'=>'$0','original_price'=>'$0','image'=>'','badge'=>'SALE']; ?>
                        <div class="ec-product-card">
                            <span class="ec-starburst">SALE</span>
                            <?php if (!empty($fp['image'])): ?>
                                <img src="<?= $fp['image'] ?>" alt="<?= $fp['title'] ?>" class="w-full h-40 object-cover rounded-xl mb-3">
                            <?php else: ?>
                                <div class="w-full h-40 rounded-xl mb-3 flex items-center justify-center" style="background:linear-gradient(135deg,#6366f1,#818cf8)">
                                    <i class="fas fa-box-open text-4xl text-white opacity-50"></i>
                                </div>
                            <?php endif; ?>
                            <div class="font-heading font-bold text-gray-900 mb-1 text-sm"><?= $fp['title'] ?></div>
                            <div class="flex items-center gap-3 mb-3">
                                <span class="text-2xl font-black text-primary"><?= $fp['price'] ?></span>
                                <?php if (!empty($fp['original_price'])): ?>
                                    <span class="text-gray-400 line-through text-sm"><?= $fp['original_price'] ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="w-full py-2 rounded-xl text-center text-sm font-bold text-white" style="background:var(--primary);">
                                <i class="fas fa-cart-plus mr-1"></i> Add to Cart
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($pageStructure['show_categories'] && !empty($featuredCategories)): ?>
        <section id="categories" class="py-20 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-12">
                    <span class="inline-block bg-indigo-50 text-primary px-4 py-1 rounded-full text-sm font-semibold mb-3">Shop By Category</span>
                    <h2 class="font-heading text-3xl md:text-4xl font-black text-gray-900">Browse All Categories</h2>
                </div>
                <div class="bento-grid">
                    <?php foreach (array_slice($featuredCategories, 0, 3) as $i => $cat): ?>
                    <div class="bento-item <?= $i === 0 ? 'bento-item-large' : 'bento-item-small' ?>" onclick="showPageContent('<?= $cat['slug'] ?>')">
                        <?php if (!empty($cat['image'])): ?>
                            <img src="<?= $cat['image'] ?>" alt="<?= $cat['title'] ?>">
                        <?php else: ?>
                            <div class="bento-icon-fallback <?= $i !== 0 ? 'text-2xl' : '' ?>">
                                <i class="<?= $cat['icon'] ?? 'fas fa-tag' ?>"></i>
                            </div>
                        <?php endif; ?>
                        <div class="bento-overlay">
                            <div class="text-white font-heading font-black text-lg md:text-xl"><?= $cat['title'] ?></div>
                            <?php if (!empty($cat['product_count'])): ?>
                                <div class="text-indigo-200 text-sm"><?= $cat['product_count'] ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if (count($featuredCategories) > 3): ?>
                <div class="flex flex-wrap gap-4 justify-center mt-8">
                    <?php foreach (array_slice($featuredCategories, 3) as $cat): ?>
                    <button onclick="showPageContent('<?= $cat['slug'] ?>')" class="flex items-center gap-2 px-6 py-3 rounded-full border-2 border-primary text-primary font-semibold hover:bg-primary hover:text-white transition-all">
                        <i class="<?= $cat['icon'] ?? 'fas fa-tag' ?> text-sm"></i> <?= $cat['title'] ?>
                    </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($pageStructure['show_products'] && !empty($featuredProducts)): ?>
        <section id="products" class="py-20 bg-gray-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between mb-10">
                    <div>
                        <span class="inline-block bg-amber-50 text-amber-700 px-4 py-1 rounded-full text-sm font-semibold mb-3">Hot Deals</span>
                        <h2 class="font-heading text-3xl md:text-4xl font-black text-gray-900">Featured Deals</h2>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="scrollProducts(-1)" class="w-10 h-10 rounded-full bg-white border border-gray-200 shadow-sm flex items-center justify-center hover:bg-primary hover:text-white hover:border-primary transition-all" aria-label="Scroll left">
                            <i class="fas fa-chevron-left text-sm"></i>
                        </button>
                        <button onclick="scrollProducts(1)" class="w-10 h-10 rounded-full bg-white border border-gray-200 shadow-sm flex items-center justify-center hover:bg-primary hover:text-white hover:border-primary transition-all" aria-label="Scroll right">
                            <i class="fas fa-chevron-right text-sm"></i>
                        </button>
                    </div>
                </div>
                <div>
                    <div class="product-scroll" id="productScroll">
                        <?php foreach ($featuredProducts as $product): ?>
                        <div class="product-scroll-item">
                            <div class="relative">
                                <?php if (!empty($product['image'])): ?>
                                    <img src="<?= $product['image'] ?>" alt="<?= $product['title'] ?>">
                                <?php else: ?>
                                    <div class="w-full h-40 flex items-center justify-center" style="background:linear-gradient(135deg,#6366f1,#818cf8);">
                                        <i class="fas fa-box text-3xl text-white opacity-50"></i>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($product['badge'])): ?>
                                    <span class="ribbon"><?= $product['badge'] ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="p-4">
                                <div class="font-semibold text-gray-900 text-sm mb-1" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?= $product['title'] ?></div>
                                <?php if (!empty($product['category'])): ?>
                                    <div class="text-xs text-gray-400 mb-2"><?= $product['category'] ?></div>
                                <?php endif; ?>
                                <div class="flex items-center justify-between mt-2">
                                    <div>
                                        <span class="font-black text-primary text-lg"><?= $product['price'] ?></span>
                                        <?php if (!empty($product['original_price'])): ?>
                                            <span class="text-gray-400 line-through text-xs ml-1"><?= $product['original_price'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <button class="w-8 h-8 rounded-full flex items-center justify-center text-white text-sm" style="background:var(--primary);" aria-label="Add to cart">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($pageStructure['show_trust_badges'] && !empty($trustBadges)): ?>
        <div class="trust-banner">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-center justify-center gap-6 md:gap-0">
                    <?php foreach ($trustBadges as $i => $badge): ?>
                    <?php if ($i > 0): ?><div class="trust-divider hidden md:block mx-6"></div><?php endif; ?>
                    <div class="trust-badge-item">
                        <i class="<?= $badge['icon'] ?? 'fas fa-check-circle' ?> text-2xl text-primary"></i>
                        <div>
                            <div class="font-bold text-gray-900 text-sm"><?= $badge['title'] ?></div>
                            <?php if (!empty($badge['description'])): ?>
                                <div class="text-gray-500 text-xs"><?= $badge['description'] ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($pageStructure['show_newsletter']): ?>
        <!-- NEWSLETTER -->
        <section class="ec-newsletter py-16" id="newsletter">
            <div class="max-w-2xl mx-auto px-4 text-center">
                <span class="inline-block bg-white bg-opacity-15 text-white border border-white border-opacity-30 px-4 py-1 rounded-full text-sm font-semibold mb-4">Stay In The Loop</span>
                <h2 class="font-heading text-3xl md:text-4xl font-black text-white mb-3"><?= $newsletter['headline'] ?? 'Get Exclusive Deals First' ?></h2>
                <p class="text-indigo-100 mb-8 text-lg"><?= $newsletter['description'] ?? 'Join thousands of savvy shoppers.' ?></p>
                <div class="nl-input-group">
                    <input type="email" class="nl-input" id="nlEmail" placeholder="<?= $newsletter['placeholder'] ?? 'Enter your email address' ?>" autocomplete="email">
                    <button class="nl-btn" onclick="subscribeNewsletter()">
                        <i class="fas fa-paper-plane mr-2"></i>Subscribe
                    </button>
                </div>
                <p class="text-indigo-200 text-xs mt-4">No spam, ever. Unsubscribe with one click.</p>
            </div>
        </section>
        <?php endif; ?>

        <?php if (($testimonialsConfig['show_on_homepage'] ?? true) && !empty($testimonials)): ?>
        <section id="testimonials" class="py-20 bg-white">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-12">
                    <span class="inline-block bg-amber-50 text-amber-700 px-4 py-1 rounded-full text-sm font-semibold mb-3">Happy Customers</span>
                    <h2 class="font-heading text-3xl md:text-4xl font-black text-gray-900">What Shoppers Say</h2>
                </div>
                <div class="grid md:grid-cols-2 gap-8">
                    <?php foreach ($testimonials as $i => $t): ?>
                    <div class="t-card-ec <?= ($i % 2 === 1) ? 'md:mt-10' : '' ?>">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex gap-1">
                                <?php for ($s = 0; $s < ($t['rating'] ?? 5); $s++): ?>
                                    <i class="fas fa-star text-amber-400 text-sm"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="t-verified"><i class="fas fa-check-circle mr-1"></i>Verified Purchase</span>
                        </div>
                        <p class="text-gray-600 mb-5 leading-relaxed italic">"<?= $t['text'] ?? '' ?>"</p>
                        <div class="flex items-center gap-3">
                            <?php if (!empty($t['image'])): ?>
                                <img src="<?= $t['image'] ?>" alt="<?= $t['name'] ?>" class="w-10 h-10 rounded-full object-cover">
                            <?php else: ?>
                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-bold text-sm" style="background:var(--primary);">
                                    <?= strtoupper(substr($t['name'] ?? 'C', 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <div class="font-bold text-gray-900 text-sm"><?= $t['name'] ?></div>
                                <?php if (!empty($t['location'])): ?>
                                    <div class="text-gray-400 text-xs"><?= $t['location'] ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

<?php if (!empty($blog_active)): ?>
        <!-- Blog Section -->
        <section id="blog" style="scroll-margin-top:64px;">
            <div id="kf-blog"></div>
        </section>
<?php endif; ?>

        <?php if (($contactConfig['show_on_homepage'] ?? true) && (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? ''))): ?>
        <section id="contact" class="py-20 bg-gray-50">
            <div class="max-w-3xl mx-auto px-4 text-center">
                <span class="inline-block bg-indigo-50 text-primary px-4 py-1 rounded-full text-sm font-semibold mb-4">Get In Touch</span>
                <h2 class="font-heading text-3xl md:text-4xl font-black text-gray-900 mb-3">We're Here to Help</h2>
                <p class="text-gray-500 mb-10 text-lg">Questions about an order? Our team responds within 24 hours.</p>
                <div class="flex flex-wrap justify-center gap-10 mb-10">
                    <?php if (!empty($contact['phone'])): ?>
                    <div class="trust-badge-item">
                        <div class="w-12 h-12 rounded-full flex items-center justify-center text-white shrink-0" style="background:var(--primary);">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div>
                            <div class="text-xs text-gray-400 font-medium uppercase tracking-wide">Call Us</div>
                            <div class="font-bold text-gray-900"><?= $contact['phone'] ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($contact['email'])): ?>
                    <div class="trust-badge-item">
                        <div class="w-12 h-12 rounded-full flex items-center justify-center text-white shrink-0" style="background:var(--primary);">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <div class="text-xs text-gray-400 font-medium uppercase tracking-wide">Email Us</div>
                            <div class="font-bold text-gray-900"><?= $contact['email'] ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($contact['address_1'])): ?>
                    <div class="trust-badge-item">
                        <div class="w-12 h-12 rounded-full flex items-center justify-center text-white shrink-0" style="background:var(--primary);">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <div class="text-xs text-gray-400 font-medium uppercase tracking-wide">Visit Us</div>
                            <div class="font-bold text-gray-900"><?= $contact['address_1'] ?><?= !empty($contact['city']) ? ', '.$contact['city'] : '' ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <a href="mailto:<?= $contact['email'] ?? '' ?>" class="inline-flex items-center gap-2 px-8 py-3 rounded-full text-white font-bold transition-all hover:opacity-90 hover:shadow-lg" style="background:var(--primary);">
                    <i class="fas fa-envelope"></i> Send Us a Message
                </a>
            </div>
        </section>
        <?php endif; ?>

        <!-- Custom Pages (rendered as home sections if any) -->
        <?php foreach ($customPages as $cp): ?>
        <?php if (!empty($cp['show_in_home'])): ?>
        <section class="py-16 bg-white">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <h2 class="font-heading text-3xl font-black text-gray-900 mb-4"><?= $cp['title'] ?></h2>
                <div class="text-gray-600 leading-relaxed"><?= $cp['content'] ?? '' ?></div>
            </div>
        </section>
        <?php endif; ?>
        <?php endforeach; ?>

        <!-- FOOTER -->
        <footer class="ec-footer">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid md:grid-cols-4 gap-10 pb-10 border-b border-gray-700">
                    <div>
                        <img src="<?= $branding['logo'] ?>" alt="<?= $branding['business_name'] ?>" class="h-10 w-auto mb-4 brightness-0 invert">
                        <p class="text-gray-400 text-sm leading-relaxed mb-4"><?= $branding['tagline'] ?? '' ?></p>
                        <div class="flex gap-3">
                            <?php foreach (($contact['social_links'] ?? []) as $platform => $url): ?>
                                <?php if (!empty($url)): ?>
                                <a href="<?= $url ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-full flex items-center justify-center bg-gray-700 hover:bg-primary transition-colors text-gray-300 hover:text-white">
                                    <i class="fab fa-<?= $platform ?> text-sm"></i>
                                </a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div>
                        <h4 class="font-heading font-bold text-white mb-4">Quick Links</h4>
                        <ul class="space-y-2 text-gray-400 text-sm">
                            <li><a onclick="showHomePage()" class="hover:text-white transition-colors cursor-pointer">Home</a></li>
                            <?php if (!empty($navigation['show_categories'])): ?>
                            <li><a onclick="showHomePage();setTimeout(()=>document.getElementById('categories')?.scrollIntoView({behavior:'smooth'}),50)" class="hover:text-white transition-colors cursor-pointer">Categories</a></li>
                            <?php endif; ?>
                            <?php if (!empty($navigation['show_products'])): ?>
                            <li><a onclick="showHomePage();setTimeout(()=>document.getElementById('products')?.scrollIntoView({behavior:'smooth'}),50)" class="hover:text-white transition-colors cursor-pointer">Featured Deals</a></li>
                            <?php endif; ?>
                            <li><a onclick="<?= ($testimonialsConfig['show_as_page'] ?? false) ? "showSectionPage('testimonials')" : "showHomePage();setTimeout(()=>document.getElementById('testimonials')?.scrollIntoView({behavior:'smooth'}),50)" ?>" class="hover:text-white transition-colors cursor-pointer">Reviews</a></li>
                            <li><a onclick="<?= ($contactConfig['show_as_page'] ?? false) ? "showSectionPage('contact')" : "showHomePage();setTimeout(()=>document.getElementById('contact')?.scrollIntoView({behavior:'smooth'}),50)" ?>" class="hover:text-white transition-colors cursor-pointer">Contact</a></li>
                            <?php if (!empty($blog_active)): ?>
                            <li><a onclick="showBlogPage()" class="hover:text-white transition-colors cursor-pointer">Blog</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-heading font-bold text-white mb-4">Categories</h4>
                        <ul class="space-y-2 text-gray-400 text-sm">
                            <?php foreach (array_slice($featuredCategories, 0, 5) as $cat): ?>
                            <li><a onclick="showPageContent('<?= htmlspecialchars($cat['slug']) ?>')" class="hover:text-white transition-colors cursor-pointer"><?= htmlspecialchars($cat['title']) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-heading font-bold text-white mb-4">Stay Updated</h4>
                        <p class="text-gray-400 text-sm mb-4">Get the latest deals delivered to your inbox.</p>
                        <div class="flex rounded-xl overflow-hidden">
                            <input type="email" placeholder="Your email" class="flex-1 bg-gray-700 text-white px-4 py-2 text-sm border-none outline-none placeholder-gray-500" autocomplete="email">
                            <button class="px-4 py-2 text-sm font-bold text-white" style="background:var(--primary);">Go</button>
                        </div>
                        <?php if (!empty($contact['phone'])): ?>
                        <div class="mt-4 flex items-center gap-2 text-gray-400 text-sm">
                            <i class="fas fa-phone text-primary"></i> <?= $contact['phone'] ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="pt-6 flex flex-col md:flex-row justify-between items-center gap-3 text-gray-500 text-sm">
                    <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($branding['business_name'] ?? $meta['business_name'] ?? '') ?>. All rights reserved.</p>
                    <div class="flex gap-4">
                        <a href="#" class="hover:text-white transition-colors">Privacy Policy</a>
                        <a href="#" class="hover:text-white transition-colors">Terms of Service</a>
                        <a href="#" class="hover:text-white transition-colors">Returns Policy</a>
                    </div>
                </div>
            </div>
        </footer>

    </div><!-- end #home-content -->

<?php if (!empty($ecommerce_active)): ?>
    <div id="shop-page-content" style="display:none;padding:6rem 2.5rem;background:#fff;"><div id="kf-shop"></div></div>
<?php endif; ?>

    <!-- PAGE CONTENT (SPA sub-pages) -->
    <div id="page-content" style="display:none; padding-top:100px; min-height:100vh;">
    </div>

    <script>
        const categoryPages = <?= json_encode($featuredCategories) ?>;
        const customPageData = <?= json_encode($customPages) ?>;

        var sectionPagesData = {
            testimonials: <?= json_encode(['items'=>$testimonials??[],'heading'=>'Customer Reviews']) ?>,
            contact: <?= json_encode(['heading'=>'Contact Us','phone'=>$contact['phone']??'','email'=>$contact['email']??'','address_1'=>$contact['address_1']??'','city'=>$contact['city']??'','state'=>$contact['state']??'','zip'=>$contact['zip']??'','hours'=>$contact['hours']??'']) ?>
        };

        // Loading screen
        window.addEventListener('load', function() {
            const ls = document.getElementById('loading-screen');
            if (ls) { ls.style.opacity = '0'; setTimeout(() => ls.style.display = 'none', 500); }
        });

        // Navbar scroll
        window.addEventListener('scroll', function() {
            const nav = document.getElementById('navbar');
            if (nav) {
                if (window.scrollY > 20) nav.classList.add('scrolled');
                else nav.classList.remove('scrolled');
            }
        });

        // Mobile menu
        function toggleMobileMenu() {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        }

        // Booking modal
        function openBookingModal() {
            document.getElementById('booking-modal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeBookingModal() {
            document.getElementById('booking-modal').classList.add('hidden');
            document.body.style.overflow = '';
            var f = document.getElementById('booking-form');
            if (f) f.reset();
        }

        // Blog lives inline on the homepage — restore home view and scroll to it
        function showBlogPage() {
            showHomePage();
            setTimeout(function() {
                var el = document.getElementById('blog');
                if (el) el.scrollIntoView({ behavior: 'smooth' });
            }, 50);
        }

        // Product scroll
        function scrollProducts(dir) {
            const el = document.getElementById('productScroll');
            if (el) el.scrollBy({ left: dir * 280, behavior: 'smooth' });
        }

        // Newsletter
        function subscribeNewsletter() {
            const email = document.getElementById('nlEmail').value.trim();
            if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                alert('Please enter a valid email address.');
                return;
            }
            alert('Thank you for subscribing! Watch your inbox for exclusive deals.');
            document.getElementById('nlEmail').value = '';
        }

        // SPA: Show home
        function showHomePage() {
            document.getElementById('home-content').style.display = '';
            document.getElementById('page-content').style.display = 'none';
<?php if (!empty($ecommerce_active)): ?>
            document.getElementById('shop-page-content').style.display = 'none';
<?php endif; ?>
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // SPA: Show category/custom page
        function showPageContent(pageSlug) {
            const homeDiv = document.getElementById('home-content');
            const pageDiv = document.getElementById('page-content');
            document.getElementById('mobile-menu').classList.add('hidden');

            // Check custom pages first
            const customP = customPageData.find(p => p.slug === pageSlug);
            if (customP) {
                homeDiv.style.display = 'none';
                pageDiv.style.display = '';
                pageDiv.innerHTML = `
                    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                        <button onclick="showHomePage()" class="inline-flex items-center gap-2 text-primary font-semibold mb-8 hover:underline">
                            <i class="fas fa-arrow-left"></i> Back to Home
                        </button>
                        <h1 class="font-heading text-3xl md:text-5xl font-black text-gray-900 mb-6">${customP.title}</h1>
                        <div class="text-gray-600 leading-relaxed text-lg">${customP.content || ''}</div>
                    </div>`;
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            // Category page
            const cat = categoryPages.find(c => c.slug === pageSlug);
            if (!cat) return;
            const pc = cat.page_content || {};
            const services = Array.isArray(pc.services) ? pc.services : (typeof pc.services === 'string' && pc.services ? pc.services.split(',').map(s => s.trim()) : []);

            homeDiv.style.display = 'none';
            pageDiv.style.display = '';

            pageDiv.innerHTML = `
                <div class="cat-page-hero">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 w-full">
                        <button onclick="showHomePage()" class="inline-flex items-center gap-2 text-indigo-200 hover:text-white mb-6 font-semibold transition-colors">
                            <i class="fas fa-arrow-left"></i> Back to All Deals
                        </button>
                        <div class="flex flex-col md:flex-row items-center gap-8">
                            <div class="flex-1">
                                <span class="inline-block bg-white bg-opacity-20 text-white px-4 py-1 rounded-full text-sm font-semibold mb-4">${cat.product_count || ''}</span>
                                <h1 class="font-heading text-4xl md:text-6xl font-black text-white leading-tight mb-4">${pc.hero_text || cat.title}</h1>
                                <p class="text-indigo-100 text-lg md:text-xl leading-relaxed max-w-xl">${pc.detail || cat.description || ''}</p>
                            </div>
                            <div class="shrink-0">
                                <div class="w-24 h-24 rounded-full flex items-center justify-center text-white text-5xl" style="background:rgba(255,255,255,0.1);backdrop-filter:blur(8px);">
                                    <i class="${cat.icon || 'fas fa-tag'}"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
                    ${services.length ? `
                    <h2 class="font-heading text-2xl md:text-3xl font-black text-gray-900 mb-8">What's Available</h2>
                    <div class="cat-feature-grid mb-14">
                        ${services.map(s => `
                        <div class="cat-feature-item">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center text-white shrink-0" style="background:var(--primary);">
                                <i class="fas fa-check text-sm"></i>
                            </div>
                            <span class="font-semibold text-gray-800 text-sm">${s}</span>
                        </div>`).join('')}
                    </div>` : ''}
                    <div class="text-center py-12 bg-gray-50 rounded-2xl border border-gray-200">
                        <div class="w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl text-white" style="background:var(--primary);">
                            <i class="${cat.icon || 'fas fa-box-open'}"></i>
                        </div>
                        <h3 class="font-heading text-2xl font-black text-gray-900 mb-2">${cat.title} Inventory</h3>
                        <p class="text-gray-500 mb-6">Browse our current ${cat.title.toLowerCase()} deals. New items added regularly!</p>
                        <div class="flex flex-wrap justify-center gap-3">
                            <button onclick="showHomePage(); setTimeout(()=>document.getElementById('products')?.scrollIntoView({behavior:'smooth'}),300);" class="inline-flex items-center gap-2 px-6 py-3 rounded-full text-white font-bold hover:opacity-90 transition-all" style="background:var(--primary);">
                                <i class="fas fa-shopping-bag"></i> Browse All Deals
                            </button>
                            <button onclick="showHomePage()" class="inline-flex items-center gap-2 px-6 py-3 rounded-full font-semibold text-primary border-2 border-primary hover:bg-primary hover:text-white transition-all">
                                <i class="fas fa-home"></i> Back to Home
                            </button>
                        </div>
                    </div>
                </div>`;

            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Show section page (testimonials/contact) — Indigo gradient theme
        function showSectionPage(section) {
            var data = sectionPagesData[section];
            if (!data) return;
            document.getElementById('home-content').style.display = 'none';
            var el = document.getElementById('page-content');
            el.style.display = '';
<?php if (!empty($ecommerce_active)): ?>
            document.getElementById('shop-page-content').style.display = 'none';
<?php endif; ?>
            var html = '<div>' +
                '<div class="cat-page-hero" style="padding-top:40px;">' +
                '<div style="max-width:1200px;margin:0 auto;padding:3rem 2rem;">' +
                '<button onclick="showHomePage()" style="display:inline-flex;align-items:center;gap:.5rem;font-size:.85rem;font-weight:600;color:rgba(255,255,255,0.8);background:rgba(255,255,255,0.15);border:none;border-radius:999px;padding:.4rem 1.2rem;cursor:pointer;margin-bottom:1.5rem;backdrop-filter:blur(4px);"><i class="fas fa-arrow-left"></i> Back to Home</button>';
            if (section === 'testimonials') {
                html += '<h1 style="font-family:var(--font-heading);font-size:2.75rem;font-weight:900;color:#fff;">Customer Reviews</h1>' +
                    '</div></div>' +
                    '<div style="max-width:1200px;margin:0 auto;padding:3rem 2rem;">' +
                    '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:1.5rem;">' +
                    (data.items||[]).map(function(t){ return '<div style="background:#fff;border-radius:1rem;padding:2rem;box-shadow:0 2px 8px rgba(0,0,0,0.06);border:1px solid #f3f4f6;">' +
                        '<div style="display:flex;gap:.2rem;margin-bottom:.75rem;">' + Array(t.rating||5).fill('<i class="fas fa-star" style="color:var(--accent);font-size:.8rem;"></i>').join('') + '</div>' +
                        '<p style="font-size:.95rem;font-style:italic;color:#4b5563;line-height:1.7;margin-bottom:1rem;">&ldquo;' + (t.text||t.quote||'') + '&rdquo;</p>' +
                        '<div style="font-size:.85rem;font-weight:700;color:#111827;">' + (t.name||'') + '</div>' +
                        (t.location ? '<div style="font-size:.75rem;color:#9ca3af;">' + t.location + '</div>' : '') +
                        '</div>'; }).join('') +
                    '</div></div>';
            } else if (section === 'contact') {
                html += '<h1 style="font-family:var(--font-heading);font-size:2.75rem;font-weight:900;color:#fff;">' + (data.heading||'Contact Us') + '</h1>' +
                    '</div></div>' +
                    '<div style="max-width:600px;margin:0 auto;padding:3rem 2rem;text-align:center;">' +
                    (data.phone ? '<p style="font-size:1.75rem;font-weight:800;color:var(--primary);margin-bottom:.5rem;"><a href="tel:' + data.phone + '" style="color:inherit;text-decoration:none;">' + data.phone + '</a></p>' : '') +
                    (data.email ? '<p style="color:#6b7280;font-size:.9rem;margin-bottom:.5rem;"><a href="mailto:' + data.email + '" style="color:inherit;">' + data.email + '</a></p>' : '') +
                    (data.address_1 ? '<p style="color:#9ca3af;font-size:.85rem;margin-bottom:.5rem;">' + data.address_1 + (data.city ? ', ' + data.city : '') + (data.state ? ', ' + data.state : '') + (data.zip ? ' ' + data.zip : '') + '</p>' : '') +
                    (data.hours ? '<p style="color:#9ca3af;font-size:.85rem;margin-bottom:2rem;">' + data.hours + '</p>' : '') +
                    '<a href="mailto:' + (data.email||'') + '" class="inline-flex items-center gap-2 px-6 py-3 rounded-full text-white font-bold" style="background:var(--primary);"><i class="fas fa-envelope"></i> Send Message</a>' +
                    '</div>';
            }
            html += '</div>';
            el.innerHTML = html;
            window.scrollTo({top:0, behavior:'smooth'});
        }

        // Show shop page
        function showShopPage() {
<?php if (!empty($ecommerce_active)): ?>
            document.getElementById('home-content').style.display = 'none';
            document.getElementById('page-content').style.display = 'none';
            document.getElementById('shop-page-content').style.display = 'block';
            window.scrollTo({top:0});
<?php endif; ?>
        }

        // Smooth scroll on home page
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                if (this.getAttribute('onclick')) return;
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
    </script>

<?php if (!empty($chatbot_active)): ?>
    <script>window.SITE_DATA = <?= json_encode($content) ?>;</script>
    <script src="/assets-sales/js/template-chatbot.js"></script>
<?php endif; ?>

<?php if (!empty($ecommerce_active)): ?>
    <script>window.SHOP_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#6366f1') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#f59e0b') ?> };</script>
    <script src="/assets-sales/js/template-shop.js"></script>
<?php endif; ?>

<?php if (!empty($blog_active)): ?>
    <?php
    // For prospect previews, use mock data to avoid potential ID collision with real users
    if (!empty($page['is_prospect'])):
        $mockPosts = [
            [
                'id' => 1,
                'title' => 'Recent Changes in Corporate Law',
                'excerpt' => 'Understanding the latest regulatory updates affecting corporate structures and compliance requirements.',
                'content' => 'Recent regulatory changes have significant implications for corporate structures. This article explores the key updates and their impact on business operations.',
                'featured_image' => 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?w=800&h=400&fit=crop',
                'category_name' => 'Corporate Law',
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 weeks')),
                'published_at' => date('Y-m-d H:i:s', strtotime('-2 weeks'))
            ],
            [
                'id' => 2,
                'title' => 'Estate Planning for High-Net-Worth Individuals',
                'excerpt' => 'Strategic approaches to wealth preservation and legacy planning for distinguished families.',
                'content' => 'Effective estate planning requires sophisticated strategies tailored to high-net-worth individuals. Learn about trust structures and wealth preservation techniques.',
                'featured_image' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=800&h=400&fit=crop',
                'category_name' => 'Estate Planning',
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 month')),
                'published_at' => date('Y-m-d H:i:s', strtotime('-1 month'))
            ],
            [
                'id' => 3,
                'title' => 'Navigating Complex Real Estate Transactions',
                'excerpt' => 'Key considerations for luxury property acquisitions and commercial real estate deals.',
                'content' => 'Luxury real estate transactions present unique challenges and opportunities. This guide covers essential considerations for high-value property deals.',
                'featured_image' => 'https://images.unsplash.com/photo-1560518883-ce09059eeffa?w=800&h=400&fit=crop',
                'category_name' => 'Real Estate Law',
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 weeks')),
                'published_at' => date('Y-m-d H:i:s', strtotime('-3 weeks'))
            ]
        ];
        $mockCategories = [
            ['name' => 'Corporate Law', 'slug' => 'corporate-law', 'post_count' => 5],
            ['name' => 'Real Estate Law', 'slug' => 'real-estate', 'post_count' => 3],
            ['name' => 'Estate Planning', 'slug' => 'estate-planning', 'post_count' => 4],
            ['name' => 'Family Law', 'slug' => 'family-law', 'post_count' => 2]
        ];
    ?>
    <script>window.BLOG_DATA = { 
        user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, 
        primary_color: <?= json_encode($branding['primary_color'] ?? '#059669') ?>, 
        accent_color: <?= json_encode($branding['accent_color'] ?? '#F59E0B') ?>,
        mock_posts: <?= json_encode($mockPosts) ?>,
        mock_categories: <?= json_encode($mockCategories) ?>
    };</script>
    <?php else: ?>
    <script>window.BLOG_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#059669') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#F59E0B') ?> };</script>
    <?php endif; ?>
    <script src="/assets-sales/js/template-blog.js"></script>
<?php endif; ?>

<?php if (!empty($booking_active)): ?>
<script>
window.BOOKING_DATA = {
    user_id: <?= json_encode($page['user']['id'] ?? 0) ?>,
    username: <?= json_encode($page['user']['username'] ?? '') ?>,
    settings: <?= json_encode($booking_settings ?? []) ?>,
    primary_color: <?= json_encode($branding['primary_color'] ?? '#059669') ?>,
    accent_color: <?= json_encode($branding['accent_color'] ?? '#F59E0B') ?>
};
</script>
<?php endif; ?>

</body>
</html>
