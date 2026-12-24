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
            'product_count' => '250+ Items'
        ],
        [
            'title' => 'Home & Garden',
            'description' => 'Everything for your home at amazing prices',
            'icon' => 'fas fa-home',
            'image' => 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?w=800&h=600&fit=crop',
            'product_count' => '180+ Items'
        ],
        [
            'title' => 'Fashion & Apparel',
            'description' => 'Designer brands at clearance prices',
            'icon' => 'fas fa-tshirt',
            'image' => 'https://images.unsplash.com/photo-1445205170230-7a29e67c2ba9?w=800&h=600&fit=crop',
            'product_count' => '320+ Items'
        ],
        [
            'title' => 'Sports & Outdoors',
            'description' => 'Gear up for adventure at discount prices',
            'icon' => 'fas fa-football-ball',
            'image' => 'https://images.unsplash.com/photo-1517649763962-0c623066013b?w=800&h=600&fit=crop',
            'product_count' => '150+ Items'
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
    ]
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
                'image' => $svc['image'] ?? ''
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

$branding = $content['branding'];
$contact = $content['contact'];
$meta = $content['meta'];
$hero = $content['hero'];
$featuredCategories = $content['featured_categories'];
$featuredProducts = $content['featured_products'];
$trustBadges = $content['trust_badges'];
$newsletter = $content['newsletter'];
$testimonials = $content['testimonials'];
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

        /* ── ANNOUNCEMENT BAR ── */
        .ec-announce {
            background: var(--accent); color: #1a1a1a;
            font-size: 0.82rem; font-weight: 700;
            padding: 8px 0; overflow: hidden; white-space: nowrap;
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
            position: sticky; top: 0; z-index: 50;
            transition: box-shadow 0.3s;
        }
        .ec-navbar.scrolled { box-shadow: 0 2px 16px rgba(99,102,241,0.1); }
        /* ── HERO ── */
        .ec-hero {
            min-height: 88vh;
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
            transform: rotate(3deg); transition: transform 0.3s ease;
        }
        .ec-product-card:hover { transform: rotate(0deg) scale(1.02); }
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
        .bento-icon-fallback {
            width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;
            font-size: 4rem; background: linear-gradient(135deg, var(--primary), #818cf8); color: rgba(255,255,255,0.5);
        }

        /* ── FOOTER ── */
        .ec-footer { background: #1a1a2e; color: #e2e8f0; padding: 3.5rem 0 1.5rem; }

        /* ── RESPONSIVE ── */
        @media (max-width: 768px) {
            .ec-hero { flex-direction: column; }
            .ec-hero-left { flex: none; width: 100%; padding-right: 0; text-align: center; }
            .ec-hero-right { display: none; }
            .bento-grid { grid-template-columns: 1fr; grid-template-rows: auto; }
            .bento-item-large { grid-row: span 1; height: 220px; }
            .bento-item { height: 180px; }
        }
    </style>
</head>
<body class="bg-white">

    <!-- Announcement Bar -->
    <div class="ec-announce">
        <span class="ec-announce-inner">
            🔥 New deals added daily! &nbsp;|&nbsp; Free shipping on orders over $50 &nbsp;|&nbsp; 🏷️ Premium liquidation deals &nbsp;|&nbsp; ⚡ New inventory every week &nbsp;|&nbsp;
            🔥 New deals added daily! &nbsp;|&nbsp; Free shipping on orders over $50 &nbsp;|&nbsp; 🏷️ Premium liquidation deals &nbsp;|&nbsp; ⚡ New inventory every week &nbsp;|&nbsp;
        </span>
    </div>

    <!-- Navigation -->
    <nav id="navbar" class="ec-navbar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-4">
                <a href="#" class="flex items-center shrink-0">
                    <img src="<?= $branding['logo'] ?>" alt="<?= htmlspecialchars($branding['business_name']) ?>" class="h-9 w-auto">
                    <div class="ml-3 hidden sm:block">
                        <div class="font-heading font-bold text-gray-900 text-base"><?= htmlspecialchars($branding['business_name']) ?></div>
                    </div>
                </a>
                <div class="hidden md:flex items-center gap-6">
                    <?php if (!empty($featuredCategories)): ?>
                    <a href="#categories" class="text-gray-600 hover:text-primary text-sm font-medium transition-colors">Categories</a>
                    <?php endif; ?>
                    <?php if (!empty($blog_active)): ?>
                    <a href="#blog" class="text-gray-600 hover:text-primary text-sm font-medium transition-colors">Blog</a>
                    <?php endif; ?>
                    <?php if (!empty($ecommerce_active)): ?>
                    <a href="#shop" class="text-gray-600 hover:text-primary text-sm font-medium transition-colors">Shop</a>
                    <?php endif; ?>
                    <?php if (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? '')): ?>
                    <a href="#contact" class="text-gray-600 hover:text-primary text-sm font-medium transition-colors">Contact</a>
                    <?php endif; ?>
                </div>
                <button onclick="toggleMobileMenu()" class="md:hidden p-2 text-gray-600" aria-label="Menu">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
        <div id="mobile-menu" class="hidden md:hidden border-t border-gray-100 bg-white">
            <div class="px-4 py-3 space-y-3">
                <?php if (!empty($featuredCategories)): ?>
                <a href="#categories" class="block text-gray-700 font-medium py-1">Categories</a>
                <?php endif; ?>
                <?php if (!empty($blog_active)): ?>
                <a href="#blog" class="block text-gray-700 font-medium py-1">Blog</a>
                <?php endif; ?>
                <?php if (!empty($ecommerce_active)): ?>
                <a href="#shop" class="block text-gray-700 font-medium py-1">Shop</a>
                <?php endif; ?>
                <?php if (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? '')): ?>
                <a href="#contact" class="block text-gray-700 font-medium py-1">Contact</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero — Split layout with floating product card -->
    <section class="ec-hero" id="home">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
            <div class="flex items-center py-16 md:py-24">
                <div class="ec-hero-left">
                    <div class="flex flex-wrap gap-2 mb-6">
                        <span class="hero-trust-badge"><i class="fas fa-bolt"></i> Daily New Arrivals</span>
                        <span class="hero-trust-badge"><i class="fas fa-tag"></i> Up to 80% Off</span>
                        <span class="hero-trust-badge"><i class="fas fa-shield-alt"></i> Buyer Guarantee</span>
                    </div>
                    <h1 class="font-heading text-4xl md:text-6xl font-black text-white leading-tight mb-6">
                        <?= htmlspecialchars($hero['headline']) ?>
                    </h1>
                    <p class="text-indigo-100 text-lg md:text-xl mb-8 max-w-xl leading-relaxed">
                        <?= htmlspecialchars($hero['subheadline']) ?>
                    </p>
                    <div class="flex flex-wrap gap-4">
                        <a href="#categories" class="btn-ec-primary" style="text-decoration:none;">
                            <i class="fas fa-shopping-bag"></i>
                            <?= htmlspecialchars($hero['cta_text']) ?>
                        </a>
                        <a href="#contact" class="btn-ec-outline" style="text-decoration:none;">
                            <i class="fas fa-envelope"></i> Contact Us
                        </a>
                    </div>
                </div>
                <div class="ec-hero-right">
                    <?php $fp = $featuredProducts[0] ?? ['title'=>'Featured Item','price'=>'$0','original_price'=>'$0','image'=>'','badge'=>'SALE']; ?>
                    <div class="ec-product-card">
                        <span class="ec-starburst">SALE</span>
                        <?php if (!empty($fp['image'])): ?>
                            <img src="<?= $fp['image'] ?>" alt="<?= htmlspecialchars($fp['title']) ?>" class="w-full h-40 object-cover rounded-xl mb-3">
                        <?php else: ?>
                            <div class="w-full h-40 rounded-xl mb-3 flex items-center justify-center" style="background:linear-gradient(135deg,#6366f1,#818cf8)">
                                <i class="fas fa-box-open text-4xl text-white opacity-50"></i>
                            </div>
                        <?php endif; ?>
                        <div class="font-heading font-bold text-gray-900 mb-1 text-sm"><?= htmlspecialchars($fp['title']) ?></div>
                        <div class="flex items-center gap-3 mb-3">
                            <span class="text-2xl font-black" style="color:var(--primary)"><?= htmlspecialchars($fp['price']) ?></span>
                            <?php if (!empty($fp['original_price'])): ?>
                                <span class="text-gray-400 line-through text-sm"><?= htmlspecialchars($fp['original_price']) ?></span>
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

    <!-- Categories — Bento Grid -->
    <?php if (!empty($featuredCategories)): ?>
    <section id="categories" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="inline-block bg-indigo-50 text-primary px-4 py-1 rounded-full text-sm font-semibold mb-3">Shop By Category</span>
                <h2 class="font-heading text-3xl md:text-4xl font-black text-gray-900">Browse All Categories</h2>
            </div>
            <div class="bento-grid">
                <?php foreach (array_slice($featuredCategories, 0, 3) as $i => $cat): ?>
                <div class="bento-item <?= $i === 0 ? 'bento-item-large' : '' ?>">
                    <?php if (!empty($cat['image'])): ?>
                        <img src="<?= $cat['image'] ?>" alt="<?= htmlspecialchars($cat['title']) ?>">
                    <?php else: ?>
                        <div class="bento-icon-fallback"><i class="<?= $cat['icon'] ?>"></i></div>
                    <?php endif; ?>
                    <div class="bento-overlay">
                        <h3 class="font-heading text-xl font-bold text-white"><?= htmlspecialchars($cat['title']) ?></h3>
                        <p class="text-white/80 text-sm"><?= htmlspecialchars($cat['product_count'] ?? '') ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (isset($featuredCategories[3])): ?>
                <div class="bento-item">
                    <?php if (!empty($featuredCategories[3]['image'])): ?>
                        <img src="<?= $featuredCategories[3]['image'] ?>" alt="<?= htmlspecialchars($featuredCategories[3]['title']) ?>">
                    <?php else: ?>
                        <div class="bento-icon-fallback"><i class="<?= $featuredCategories[3]['icon'] ?>"></i></div>
                    <?php endif; ?>
                    <div class="bento-overlay">
                        <h3 class="font-heading text-xl font-bold text-white"><?= htmlspecialchars($featuredCategories[3]['title']) ?></h3>
                        <p class="text-white/80 text-sm"><?= htmlspecialchars($featuredCategories[3]['product_count']) ?></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

<?php if (!empty($ecommerce_active)): ?>
    <!-- Shop Section -->
    <section id="shop" style="scroll-margin-top:64px;">
        <div id="kf-shop"></div>
    </section>
<?php endif; ?>

<?php if (!empty($blog_active)): ?>
    <!-- Blog Section -->
    <section id="blog" style="scroll-margin-top:64px;">
        <div id="kf-blog"></div>
    </section>
<?php endif; ?>

    <!-- Contact — Simplified -->
    <?php if (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? '')): ?>
    <section id="contact" class="py-20 bg-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="font-heading text-3xl md:text-4xl font-black text-gray-900 mb-4">Get In Touch</h2>
            <p class="text-gray-600 text-lg mb-10">Have questions? We're here to help!</p>
            <div class="flex flex-wrap items-center justify-center gap-8 mb-10">
                <div class="flex items-center gap-3">
                    <i class="fas fa-phone-alt text-primary text-xl"></i>
                    <a href="tel:<?= htmlspecialchars($contact['phone']) ?>" class="text-gray-700 hover:text-primary font-medium"><?= htmlspecialchars($contact['phone']) ?></a>
                </div>
                <div class="flex items-center gap-3">
                    <i class="fas fa-envelope text-primary text-xl"></i>
                    <a href="mailto:<?= htmlspecialchars($contact['email']) ?>" class="text-gray-700 hover:text-primary font-medium"><?= htmlspecialchars($contact['email']) ?></a>
                </div>
                <div class="flex items-center gap-3">
                    <i class="fas fa-map-marker-alt text-primary text-xl"></i>
                    <span class="text-gray-700"><?= htmlspecialchars($contact['address_1']) ?>, <?= htmlspecialchars($contact['city']) ?>, <?= htmlspecialchars($contact['state']) ?> <?= htmlspecialchars($contact['zip']) ?></span>
                </div>
            </div>
            <a href="mailto:<?= htmlspecialchars($contact['email']) ?>" class="btn-ec-primary" style="background:var(--primary);color:#fff;">
                <i class="fas fa-paper-plane"></i> Contact Us
            </a>
        </div>
    </section>
    <?php endif; ?>

    <!-- Footer — 2-column Dark -->
    <footer class="ec-footer">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div>
                    <img src="<?= $branding['logo'] ?>" alt="<?= htmlspecialchars($branding['business_name']) ?>" class="h-8 w-auto mb-4">
                    <p class="text-gray-400 text-sm"><?= htmlspecialchars($branding['tagline']) ?></p>
                    <div class="flex gap-3 mt-4">
                        <?php if (!empty($contact['social_links']['facebook'])): ?>
                        <a href="<?= htmlspecialchars($contact['social_links']['facebook']) ?>" class="text-gray-400 hover:text-white transition-colors"><i class="fab fa-facebook-f"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($contact['social_links']['instagram'])): ?>
                        <a href="<?= htmlspecialchars($contact['social_links']['instagram']) ?>" class="text-gray-400 hover:text-white transition-colors"><i class="fab fa-instagram"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($contact['social_links']['twitter'])): ?>
                        <a href="<?= htmlspecialchars($contact['social_links']['twitter']) ?>" class="text-gray-400 hover:text-white transition-colors"><i class="fab fa-twitter"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($contact['social_links']['youtube'])): ?>
                        <a href="<?= htmlspecialchars($contact['social_links']['youtube']) ?>" class="text-gray-400 hover:text-white transition-colors"><i class="fab fa-youtube"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
                <div>
                    <h4 class="font-heading font-bold text-white mb-4">Quick Links</h4>
                    <ul class="space-y-2 text-sm">
                        <?php if (!empty($featuredCategories)): ?>
                        <li><a href="#categories" class="text-gray-400 hover:text-white transition-colors">Categories</a></li>
                        <?php endif; ?>
                        <?php if (!empty($blog_active)): ?>
                        <li><a href="#blog" class="text-gray-400 hover:text-white transition-colors">Blog</a></li>
                        <?php endif; ?>
                        <?php if (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? '')): ?>
                        <li><a href="#contact" class="text-gray-400 hover:text-white transition-colors">Contact</a></li>
                        <?php endif; ?>
                            <?php if (!empty($ecommerce_active)): ?>
                            <li><a href="#shop" class="text-gray-400 hover:text-white transition-colors">Shop</a></li>
                            <?php endif; ?>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-700 mt-8 pt-6 flex flex-col md:flex-row justify-between items-center text-sm">
                <span class="text-gray-500">&copy; <?= date('Y') ?> <?= htmlspecialchars($branding['business_name'] ?? $meta['business_name'] ?? '') ?>. All rights reserved.</span>
                <span class="text-gray-500 mt-2 md:mt-0">Created &amp; Hosted by <a href="https://kfdigitals.com/" target="_blank" class="text-primary hover:text-indigo-400 font-semibold">KF Digitals</a></span>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script>
        function toggleMobileMenu() {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        }
        window.addEventListener('scroll', function() {
            document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 50);
        });
        document.querySelectorAll('a[href^="#"]').forEach(function(a) {
            a.addEventListener('click', function(e) {
                var h = this.getAttribute('href');
                if (!h || h === '#') return;
                var t = document.querySelector(h);
                if (t) { e.preventDefault(); t.scrollIntoView({behavior:'smooth',block:'start'}); document.getElementById('mobile-menu').classList.add('hidden'); }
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
        primary_color: <?= json_encode($branding['primary_color'] ?? '#6366f1') ?>, 
        accent_color: <?= json_encode($branding['accent_color'] ?? '#f59e0b') ?>,
        mock_posts: <?= json_encode($mockPosts) ?>,
        mock_categories: <?= json_encode($mockCategories) ?>
    };</script>
    <?php else: ?>
    <script>window.BLOG_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#6366f1') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#f59e0b') ?> };</script>
    <?php endif; ?>
    <script src="/assets-sales/js/template-blog.js"></script>
<?php endif; ?>

</body>
</html>
