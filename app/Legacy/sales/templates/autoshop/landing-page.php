<?php
require_once __DIR__ . '/../../assets/php/normalize_content.php';

$defaults = [
    'meta' => [
        'title' => 'Elite Auto Shop | Professional Auto Detailing & Customization',
        'description' => 'Premium auto detailing, vinyl wraps, and custom automotive services. Transform your vehicle with our expert team.',
        'keywords' => 'auto detailing, vinyl wraps, car customization, automotive services',
        'canonical' => '',
        'og_image' => ''
    ],
    'branding' => [
        'business_name' => 'Elite Auto Shop',
        'tagline' => 'Where Performance Meets Precision',
        'logo' => 'https://images.unsplash.com/photo-1562569633-622213b9bb42?w=200&h=200&fit=crop',
        'favicon' => 'https://images.unsplash.com/photo-1562569633-622213b9bb42?w=32&h=32&fit=crop',
        'primary_color' => '#dc2626',
        'secondary_color' => '#1f2937',
        'accent_color' => '#fbbf24',
        'font_heading' => 'Oswald',
        'font_body' => 'Barlow'
    ],
    'contact' => [
        'phone' => '(555) 123-4567',
        'email' => 'info@eliteautoshop.com',
        'address_1' => '123 Performance Drive',
        'address_2' => '',
        'city' => 'Metro City',
        'state' => 'ST',
        'zip' => '12345',
        'hours' => 'Mon-Fri: 8am-6pm, Sat: 9am-4pm',
        'social_links' => [
            'facebook' => '#',
            'instagram' => '#',
            'twitter' => '#',
            'youtube' => '#'
        ]
    ],
    'hero' => [
        'headline' => 'Precision Auto Services That Turn Heads',
        'subheadline' => 'Expert detailing, custom wraps, and performance upgrades that make your vehicle stand out from the crowd.',
        'cta_text' => 'Book Your Service',
        'background_image' => 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=1600&h=900&fit=crop',
        'video_background' => ''
    ],
    'stats' => [
        [
            'number' => '500+',
            'label' => 'Vehicles Transformed'
        ],
        [
            'number' => '15+',
            'label' => 'Years Experience'
        ],
        [
            'number' => '98%',
            'label' => 'Customer Satisfaction'
        ],
        [
            'number' => '24hr',
            'label' => 'Quick Turnaround'
        ]
    ],
    'services' => [
        [
            'title' => 'Auto Detailing',
            'description' => 'Complete interior and exterior detailing to restore your vehicle\'s showroom shine.',
            'icon' => 'fas fa-car',
            'features' => 'Paint correction, Ceramic coating, Interior deep clean, Engine bay detailing'
        ],
        [
            'title' => 'Vinyl Wraps',
            'description' => 'Custom vinyl wraps in any color or design to completely transform your vehicle\'s appearance.',
            'icon' => 'fas fa-palette',
            'features' => 'Full vehicle wraps, Partial wraps, Color change wraps, Custom graphics'
        ],
        [
            'title' => 'Starlight Ceilings',
            'description' => 'Fiber optic starlight headliners that create a stunning night sky effect in your vehicle.',
            'icon' => 'fas fa-star',
            'features' => 'Custom patterns, Multiple color options, Remote control, Professional installation'
        ],
        [
            'title' => 'Repair & Maintenance',
            'description' => 'Professional automotive repair and maintenance services to keep your vehicle running perfectly.',
            'icon' => 'fas fa-wrench',
            'features' => 'Diagnostics, Brake service, Oil changes, General repairs'
        ],
        [
            'title' => 'Custom Lighting',
            'description' => 'LED lighting solutions and custom illumination to enhance your vehicle\'s appearance.',
            'icon' => 'fas fa-lightbulb',
            'features' => 'Underbody lighting, Interior LED accents, Headlight upgrades, Custom installations'
        ],
        [
            'title' => 'Paint Protection',
            'description' => 'Paint protection film and ceramic coatings to preserve your vehicle\'s finish.',
            'icon' => 'fas fa-shield-alt',
            'features' => 'Clear bra installation, Ceramic coatings, Paint protection film, Maintenance products'
        ]
    ],
    'gallery' => [
        [
            'image' => 'https://images.unsplash.com/photo-1492144534655-ae79c964c9d7?w=800&h=600&fit=crop',
            'title' => 'Complete Detail Transformation',
            'category' => 'Detailing'
        ],
        [
            'image' => 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?w=800&h=600&fit=crop',
            'title' => 'Custom Vinyl Wrap',
            'category' => 'Wraps'
        ],
        [
            'image' => 'https://images.unsplash.com/photo-1544636331-e26843cd63d8?w=800&h=600&fit=crop',
            'title' => 'Starlight Ceiling Installation',
            'category' => 'Custom'
        ],
        [
            'image' => 'https://images.unsplash.com/photo-1552519507-da3b1423f5d7?w=800&h=600&fit=crop',
            'title' => 'Paint Protection Film',
            'category' => 'Protection'
        ],
        [
            'image' => 'https://images.unsplash.com/photo-1494976388531-d1058494cdd8?w=800&h=600&fit=crop',
            'title' => 'Custom Lighting Setup',
            'category' => 'Lighting'
        ],
        [
            'image' => 'https://images.unsplash.com/photo-1507136566006-cfc505b114fc?w=800&h=600&fit=crop',
            'title' => 'Before & After Detail',
            'category' => 'Detailing'
        ]
    ],
    'about' => [
        'headline' => 'The Art of Automotive Excellence',
        'description' => 'For over 15 years, Elite Auto Shop has been the destination for automotive enthusiasts who demand perfection. Our team of certified technicians combines cutting-edge technology with old-world craftsmanship to deliver results that exceed expectations.',
        'features' => [
            'Certified Technicians',
            'State-of-the-Art Equipment',
            'Premium Products Only',
            'Satisfaction Guaranteed'
        ],
        'image' => 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=600&h=800&fit=crop'
    ],
    'testimonials' => [
        [
            'name' => 'Mike Johnson',
            'location' => 'Metro City',
            'rating' => 5,
            'text' => 'Absolutely incredible work! My car looks better than the day I bought it. The attention to detail is unmatched.',
            'image' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=200&h=200&fit=crop&crop=face'
        ],
        [
            'name' => 'Sarah Williams',
            'location' => 'Metro City',
            'rating' => 5,
            'text' => 'The vinyl wrap they did on my Mustang is flawless. Everyone asks where I got it done. Highly recommend!',
            'image' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=200&h=200&fit=crop&crop=face'
        ],
        [
            'name' => 'Tom Rodriguez',
            'location' => 'Metro City',
            'rating' => 5,
            'text' => 'Professional, reliable, and the results speak for themselves. They transformed my daily driver into a show car.',
            'image' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=200&h=200&fit=crop&crop=face'
        ]
    ]
];

$_use_defaults = !empty($page['_from_db']) ? strip_demo_defaults($defaults) : $defaults;
$content = deep_merge_replace_numeric($_use_defaults, $page ?? []);
$content = cleanup_merged_content($content);

// Use pre-normalized services list from normalize_content.php if available
if (!empty($page['_services_list'] ?? [])) {
    $content['services'] = $page['_services_list'];
}
// Use pre-normalized stats list if available
if (!empty($page['_stats_list'] ?? [])) {
    $content['stats'] = $page['_stats_list'];
}

// Normalize list fields — editor may save nested {items:[...]} format
foreach (['services', 'testimonials', 'stats', 'gallery'] as $_field) {
    if (!is_array($content[$_field] ?? null)) {
        $content[$_field] = [];
    }
    if (isset($content[$_field]['items']) && is_array($content[$_field]['items'])) {
        $content[$_field] = $content[$_field]['items'];
    }
    $content[$_field] = array_values(array_filter($content[$_field], 'is_array'));
}

// Normalize service features
foreach ($content['services'] as &$service) {
    if (is_string($service['features'] ?? '')) {
        $service['features'] = array_map('trim', explode(',', $service['features']));
    }
}
unset($service);

$branding = $content['branding'];
$contact = $content['contact'];
$footer = $content['footer'] ?? [];
$meta = $content['meta'] ?? [];
$branding = $content['branding'] ?? [];
$stats = $content['stats'];
$hero = $content['hero'];
$services = $content['services'];
$gallery = $content['gallery'];
$about = $content['about'];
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
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Barlow:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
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
        
        body {
            font-family: var(--font-body);
            background-color: #0a0a0a;
            color: #e5e5e5;
        }
        
        /* Gold top border accent */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--accent);
            z-index: 9999;
        }
        
        .font-heading {
            font-family: var(--font-heading);
        }
        
        /* Racing stripe decorations */
        .racing-stripe::before,
        .racing-stripe::after {
            content: '';
            position: absolute;
            width: 4px;
            height: 100%;
            background: repeating-linear-gradient(
                0deg,
                var(--primary) 0px,
                var(--primary) 20px,
                transparent 20px,
                transparent 40px
            );
            opacity: 0.15;
        }
        .racing-stripe::before { left: 5%; top: 0; }
        .racing-stripe::after { right: 5%; top: 0; }
        
        /* Nav styles */
        .nav-transparent {
            background: transparent;
            transition: all 0.4s ease;
        }
        .nav-scrolled {
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            background: rgba(10, 10, 10, 0.85);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        
        /* Skewed CTA button */
        .btn-skew {
            transform: skewX(-5deg);
            display: inline-block;
        }
        .btn-skew > span {
            display: inline-block;
            transform: skewX(5deg);
        }
        
        /* Hero styles */
        .hero-section {
            position: relative;
            overflow: hidden;
            min-height: 100vh;
            background: #0a0a0a;
        }
        .hero-diagonal {
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 100%;
            clip-path: polygon(65% 0, 100% 0, 100% 100%, 45% 100%);
            background: url('<?= $hero['background_image'] ?>') center/cover no-repeat;
            opacity: 0.6;
            z-index: 0;
        }
        .hero-overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(90deg, #0a0a0a 0%, #0a0a0a 40%, transparent 70%);
            z-index: 1;
        }
        .hero-content {
            position: relative;
            z-index: 2;
        }
        .hero-glow {
            text-shadow: 0 0 40px rgba(220, 38, 38, 0.3);
        }
        
        /* Stats in hero */
        .stat-divider {
            width: 1px;
            height: 48px;
            background: var(--accent);
            opacity: 0.5;
        }
        
        /* Hexagon icon */
        .hex-icon {
            width: 64px;
            height: 64px;
            clip-path: polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Service cards - staggered */
        .service-card-new {
            background: linear-gradient(135deg, #111 0%, #1a1a1a 100%);
            border-left: 4px solid var(--primary);
            transition: all 0.4s ease;
            position: relative;
        }
        .service-card-new::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 4px;
            background: var(--primary);
            transition: width 0.4s ease;
        }
        .service-card-new:hover {
            transform: translateX(8px);
        }
        .service-card-new:hover::after {
            width: 100%;
        }
        .service-stagger-right {
            margin-left: auto;
        }
        
        /* About overlay */
        .about-bg-section {
            position: relative;
            background-size: cover;
            background-position: center;
        }
        .about-bg-section::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(10, 10, 10, 0.6);
        }
        .about-card {
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
        }
        .gold-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(251, 191, 36, 0.1);
            border: 1px solid rgba(251, 191, 36, 0.3);
            color: var(--accent);
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        /* Contact underline inputs */
        .input-underline {
            background: transparent;
            border: none;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            color: white;
            padding: 0.75rem 0;
            width: 100%;
            outline: none;
            font-family: var(--font-body);
            transition: border-color 0.3s ease;
        }
        .input-underline:focus {
            border-bottom-color: var(--primary);
        }
        .input-underline::placeholder {
            color: rgba(255,255,255,0.4);
        }
        select.input-underline {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='white' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0 center;
        }
        select.input-underline option {
            background: #111;
            color: #e5e5e5;
        }
        textarea.input-underline {
            resize: none;
        }
        
        /* Text primary/accent helpers */
        .text-primary { color: var(--primary); }
        .text-accent { color: var(--accent); }
        .bg-primary { background-color: var(--primary); }
        .border-primary { border-color: var(--primary); }
        
        @media (max-width: 768px) {
            .hero-diagonal {
                clip-path: none;
                opacity: 0.2;
                width: 100%;
            }
            .hero-overlay {
                background: linear-gradient(180deg, rgba(10,10,10,0.8) 0%, rgba(10,10,10,0.95) 100%);
            }
            .service-stagger-right {
                margin-left: 0;
            }
        }
    </style>
</head>
<body class="text-gray-300">
    
    <!-- Navigation -->
    <nav id="navbar" class="fixed top-0 left-0 right-0 z-50 nav-transparent" style="margin-top:2px;">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Logo -->
                <div class="flex items-center">
                    <div>
                        <h1 class="font-heading text-xl font-bold text-white"><?= $branding['business_name'] ?></h1>
                        <p class="text-xs" style="color: var(--accent);"><?= $branding['tagline'] ?></p>
                    </div>
                </div>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-8">
                    <?php if (!empty($services)): ?>
                    <a href="#services" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider">Services</a>
                    <?php endif; ?>
                    <?php if (!empty($about['headline'] ?? '') || !empty($about['description'] ?? '')): ?>
                    <a href="#about" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider">About</a>
                    <?php endif; ?>
                    <?php if (!empty($blog_active)): ?>
                    <a href="#blog" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider">Blog</a>
                    <?php endif; ?>
                    <?php if (!empty($ecommerce_active)): ?>
                    <a href="#shop" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider">Shop</a>
                    <?php endif; ?>
                    <a href="#contact" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider">Contact</a>
                </div>
                
                <!-- Mobile Menu Toggle -->
                <button onclick="toggleMobileMenu()" class="md:hidden text-white">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
        
        <!-- Mobile Menu -->
        <div id="mobile-menu" class="md:hidden hidden" style="background:rgba(10,10,10,0.95);backdrop-filter:blur(12px);">
            <div class="px-4 py-4 space-y-3 border-t border-white/10">
                <?php if (!empty($services)): ?>
                <a href="#services" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider">Services</a>
                <?php endif; ?>
                <?php if (!empty($about['headline'] ?? '') || !empty($about['description'] ?? '')): ?>
                <a href="#about" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider">About</a>
                <?php endif; ?>
                <?php if (!empty($blog_active)): ?>
                <a href="#blog" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider">Blog</a>
                <?php endif; ?>
                <?php if (!empty($ecommerce_active)): ?>
                <a href="#shop" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider">Shop</a>
                <?php endif; ?>
                <a href="#contact" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider">Contact</a>
            </div>
        </div>
    </nav>
    
    <!-- Hero Section — Left-Aligned with Diagonal Image -->
    <section class="hero-section flex items-center pt-16">
        <div class="hero-diagonal"></div>
        <div class="hero-overlay"></div>
        <div class="hero-content w-full">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-24 md:py-0">
                <div class="md:w-3/5">
                    <h1 class="font-heading text-5xl md:text-7xl font-bold text-white mb-6 hero-glow leading-tight">
                        <?= htmlspecialchars($hero['headline']) ?>
                    </h1>
                    <p class="text-xl md:text-2xl text-gray-300 mb-10 max-w-xl">
                        <?= htmlspecialchars($hero['subheadline']) ?>
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4 mb-16">
                        <a href="#contact" class="btn-skew bg-primary hover:bg-red-700 text-white px-8 py-4 font-bold text-lg transition-all text-center" style="box-shadow:0 0 30px rgba(220,38,38,0.4);text-decoration:none;">
                            <span><i class="fas fa-rocket mr-2"></i><?= htmlspecialchars($hero['cta_text']) ?></span>
                        </a>
                        <a href="#services" class="border-2 text-white hover:bg-white/10 px-8 py-4 font-bold text-lg transition-all text-center" style="border-color: var(--accent); color: var(--accent);">
                            <i class="fas fa-wrench mr-2"></i>Our Services
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Services Section — 2-Column Staggered -->
    <?php if (!empty($services)): ?>
    <section id="services" class="py-24 relative racing-stripe" style="background:#0a0a0a;">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center mb-16">
                <p class="text-sm uppercase tracking-widest mb-2" style="color:var(--accent);">What We Do</p>
                <h2 class="font-heading text-4xl md:text-5xl font-bold text-white">Our Services</h2>
            </div>
            
            <div class="space-y-8">
                <?php foreach ($services as $i => $service): ?>
                <div class="service-card-new p-8 <?= $i % 2 !== 0 ? 'service-stagger-right' : '' ?>" style="max-width:85%;">
                    <div class="flex flex-col md:flex-row md:items-start gap-6">
                        <div class="hex-icon flex-shrink-0" style="background:rgba(220,38,38,0.15);">
                            <i class="<?= $service['icon'] ?> text-2xl text-primary"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="font-heading text-2xl font-bold text-white mb-3"><?= htmlspecialchars($service['title']) ?></h3>
                            <p class="text-gray-400 mb-4"><?= htmlspecialchars($service['description']) ?></p>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($service['features'] as $feature): ?>
                                <span class="flex items-center text-sm text-gray-300">
                                    <i class="fas fa-check text-primary mr-2 text-xs"></i>
                                    <?= htmlspecialchars($feature) ?>
                                </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- About Section — Full-Width Background Overlay -->
    <?php if (!empty($about['headline'] ?? '') || !empty($about['description'] ?? '')): ?>
    <section id="about" class="about-bg-section py-24" style="background-image:url('<?= htmlspecialchars($about['image_url'] ?? $about['image'] ?? '') ?>');">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="about-card p-8 md:p-12 max-w-3xl mx-auto">
                <p class="text-sm uppercase tracking-widest mb-3" style="color:var(--accent);">About Us</p>
                <h2 class="font-heading text-4xl md:text-5xl font-bold text-white mb-6"><?= htmlspecialchars($about['headline']) ?></h2>
                <p class="text-lg text-gray-300 mb-8 leading-relaxed"><?= htmlspecialchars($about['description']) ?></p>
                <div class="flex flex-wrap gap-3">
                    <?php foreach ($about['features'] as $feature): ?>
                    <span class="gold-badge">
                        <i class="fas fa-check text-xs"></i>
                        <?= htmlspecialchars($feature) ?>
                    </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
<?php if (!empty($ecommerce_active)): ?>
    <section id="shop" style="scroll-margin-top:64px;"><div id="kf-shop"></div></section>
<?php endif; ?>

<?php if (!empty($blog_active)): ?>
    <!-- Blog Section -->
    <section id="blog" style="scroll-margin-top:64px;">
        <div id="kf-blog"></div>
    </section>
<?php endif; ?>

    <!-- Contact Section — Centered Form with Info Row Above -->
    <section id="contact" class="py-24" style="background:#111;">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <p class="text-sm uppercase tracking-widest mb-2" style="color:var(--accent);">Contact</p>
                <h2 class="font-heading text-4xl md:text-5xl font-bold text-white mb-4">Get In Touch</h2>
            </div>
            
            <!-- Contact Info Row -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-16">
                <div class="text-center">
                    <div class="w-12 h-12 mx-auto mb-3 flex items-center justify-center" style="background:rgba(220,38,38,0.1);">
                        <i class="fas fa-phone-alt text-primary text-lg"></i>
                    </div>
                    <a href="tel:<?= htmlspecialchars($contact['phone']) ?>" class="text-gray-300 hover:text-primary text-sm transition-colors"><?= htmlspecialchars($contact['phone']) ?></a>
                </div>
                <div class="text-center">
                    <div class="w-12 h-12 mx-auto mb-3 flex items-center justify-center" style="background:rgba(220,38,38,0.1);">
                        <i class="fas fa-envelope text-primary text-lg"></i>
                    </div>
                    <a href="mailto:<?= htmlspecialchars($contact['email']) ?>" class="text-gray-300 hover:text-primary text-sm transition-colors break-all"><?= htmlspecialchars($contact['email']) ?></a>
                </div>
                <div class="text-center">
                    <div class="w-12 h-12 mx-auto mb-3 flex items-center justify-center" style="background:rgba(220,38,38,0.1);">
                        <i class="fas fa-map-marker-alt text-primary text-lg"></i>
                    </div>
                    <p class="text-gray-300 text-sm">
                        <?= htmlspecialchars($contact['address_1']) ?><br>
                        <?= htmlspecialchars($contact['city']) ?>, <?= htmlspecialchars($contact['state']) ?> <?= htmlspecialchars($contact['zip']) ?>
                    </p>
                </div>
                <div class="text-center">
                    <div class="w-12 h-12 mx-auto mb-3 flex items-center justify-center" style="background:rgba(220,38,38,0.1);">
                        <i class="fas fa-clock text-primary text-lg"></i>
                    </div>
                    <p class="text-gray-300 text-sm"><?= htmlspecialchars($contact['hours']) ?></p>
                </div>
            </div>
            
            <!-- Centered Contact Form -->
            <div class="max-w-2xl mx-auto">
                <form id="contact-form" class="space-y-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <input type="text" required placeholder="Full Name" class="input-underline">
                        <input type="tel" required placeholder="Phone Number" class="input-underline">
                    </div>
                    <input type="email" required placeholder="Email Address" class="input-underline">
                    <select required class="input-underline">
                        <option value="">Select a service...</option>
                        <?php foreach ($services as $service): ?>
                        <option value="<?= htmlspecialchars($service['title']) ?>"><?= htmlspecialchars($service['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <textarea rows="4" required placeholder="Tell us about your project..." class="input-underline"></textarea>
                    <button type="submit" class="w-full bg-primary hover:bg-red-700 text-white px-6 py-4 font-bold text-lg transition-all">
                        <i class="fas fa-paper-plane mr-2"></i>Send Message
                    </button>
                </form>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="py-12" style="background:#0a0a0a; border-top: 2px solid var(--accent);">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <h3 class="font-heading text-lg font-bold text-white mb-2"><?= htmlspecialchars($branding['business_name']) ?></h3>
                    <p class="text-gray-400"><?= htmlspecialchars($footer['message'] ?? $branding['tagline']) ?></p>
                </div>
                <div>
                    <h4 class="font-heading text-lg font-bold text-white mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <?php if (!empty($services)): ?>
                        <li><a href="#services" class="text-gray-400 hover:text-primary transition-colors">Services</a></li>
                        <?php endif; ?>
                        <?php if (!empty($about['headline'] ?? '') || !empty($about['description'] ?? '')): ?>
                        <li><a href="#about" class="text-gray-400 hover:text-primary transition-colors">About</a></li>
                        <?php endif; ?>
                        <li><a href="#contact" class="text-gray-400 hover:text-primary transition-colors">Contact</a></li>
                        <?php if (!empty($ecommerce_active)): ?>
                        <li><a href="#shop" class="text-gray-400 hover:text-primary transition-colors">Shop</a></li>
                        <?php endif; ?>
                        <?php if (!empty($blog_active)): ?>
                        <li><a href="#blog" class="text-gray-400 hover:text-primary transition-colors">Blog</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div>
                    <h4 class="font-heading text-lg font-bold text-white mb-4">Follow Us</h4>
                    <div class="flex space-x-4 mb-6">
                        <?php if (!empty($contact['social_links']['facebook'])): ?>
                        <a href="<?= htmlspecialchars($contact['social_links']['facebook']) ?>" class="w-10 h-10 border border-white/20 flex items-center justify-center text-gray-400 hover:text-primary hover:border-primary transition-colors">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($contact['social_links']['instagram'])): ?>
                        <a href="<?= htmlspecialchars($contact['social_links']['instagram']) ?>" class="w-10 h-10 border border-white/20 flex items-center justify-center text-gray-400 hover:text-primary hover:border-primary transition-colors">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($contact['social_links']['twitter'])): ?>
                        <a href="<?= htmlspecialchars($contact['social_links']['twitter']) ?>" class="w-10 h-10 border border-white/20 flex items-center justify-center text-gray-400 hover:text-primary hover:border-primary transition-colors">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($contact['social_links']['youtube'])): ?>
                        <a href="<?= htmlspecialchars($contact['social_links']['youtube']) ?>" class="w-10 h-10 border border-white/20 flex items-center justify-center text-gray-400 hover:text-primary hover:border-primary transition-colors">
                            <i class="fab fa-youtube"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                    <p class="text-gray-500 text-sm"><?= htmlspecialchars($contact['hours']) ?></p>
                </div>
            </div>
            
            <div class="border-t border-white/10 mt-8 pt-8 flex flex-col md:flex-row justify-between items-center">
                <div class="text-gray-500 text-sm mb-4 md:mb-0">
                    &copy; <?= date('Y') ?> <?= htmlspecialchars($branding['business_name'] ?? $meta['business_name'] ?? '') ?>. All rights reserved.
                </div>
                <div class="text-gray-500 text-sm">
                    Created & Hosted by <a href="https://kfdigitals.com/" target="_blank" class="text-primary hover:text-red-400 transition-colors font-semibold">KF Digitals</a>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- JavaScript -->
    <script>
        // Mobile Menu
        function toggleMobileMenu() {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        }
        
        // Navbar Scroll Effect — Glassmorphism
        window.addEventListener('scroll', () => {
            const nav = document.getElementById('navbar');
            if (window.scrollY > 50) {
                nav.classList.add('nav-scrolled');
                nav.classList.remove('nav-transparent');
            } else {
                nav.classList.remove('nav-scrolled');
                nav.classList.add('nav-transparent');
            }
        });
        
        // Form Submission
        document.getElementById('contact-form').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = this.querySelector('button[type="submit"]');
            const original = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...';
            
            setTimeout(() => {
                alert('Thank you for your message! We will get back to you soon.');
                this.reset();
                btn.innerHTML = original;
                btn.disabled = false;
            }, 1000);
        });
        
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const href = this.getAttribute('href');
                if (!href || href === '#') return;
                const target = document.querySelector(href);
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    document.getElementById('mobile-menu').classList.add('hidden');
                }
            });
        });
    </script>

<?php if (!empty($chatbot_active)): ?>
    <script>window.SITE_DATA = <?= json_encode($content) ?>;</script>
    <script src="/assets-sales/js/template-chatbot.js"></script>
<?php endif; ?>

<?php if (!empty($ecommerce_active)): ?>
    <script>window.SHOP_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#dc2626') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#fbbf24') ?> };</script>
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
        primary_color: <?= json_encode($branding['primary_color'] ?? '#dc2626') ?>, 
        accent_color: <?= json_encode($branding['accent_color'] ?? '#fbbf24') ?>,
        mock_posts: <?= json_encode($mockPosts) ?>,
        mock_categories: <?= json_encode($mockCategories) ?>
    };</script>
    <?php else: ?>
    <script>window.BLOG_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#dc2626') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#fbbf24') ?> };</script>
    <?php endif; ?>
    <script src="/assets-sales/js/template-blog.js"></script>
<?php endif; ?>

</body>
</html>
