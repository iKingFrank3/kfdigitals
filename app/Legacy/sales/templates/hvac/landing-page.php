<?php
require_once __DIR__ . '/../../assets/php/normalize_content.php';

$defaults = [
    'meta' => [
        'title' => 'Elite HVAC Services | Professional Heating & Cooling Solutions',
        'description' => 'Expert HVAC installation, repair, and maintenance services. Keep your home comfortable year-round with our certified technicians.',
        'keywords' => 'HVAC, heating, cooling, air conditioning, furnace repair, AC installation',
        'canonical' => '',
        'og_image' => ''
    ],
    'branding' => [
        'business_name' => 'Elite HVAC Services',
        'tagline' => 'Your Comfort Is Our Priority',
        'logo' => 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=200&h=200&fit=crop',
        'favicon' => 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=32&h=32&fit=crop',
        'primary_color' => '#1e3a8a',
        'secondary_color' => '#92400e',
        'accent_color' => '#fbbf24',
        'font_heading' => 'Playfair Display',
        'font_body' => 'Inter'
    ],
    'contact' => [
        'phone' => '(555) 987-6543',
        'email' => 'service@elitehvac.com',
        'address_1' => '456 Comfort Lane',
        'address_2' => '',
        'city' => 'Climate City',
        'state' => 'ST',
        'zip' => '54321',
        'hours' => 'Mon-Fri: 7am-7pm, Sat: 8am-5pm, Emergency 24/7',
        'social_links' => [
            'facebook' => '#',
            'instagram' => '#',
            'twitter' => '#',
            'linkedin' => '#'
        ]
    ],
    'hero' => [
        'headline' => 'Expert HVAC Solutions for Year-Round Comfort',
        'subheadline' => 'Professional heating, cooling, and ventilation services from certified technicians you can trust.',
        'cta_text' => 'Schedule Service',
        'background_image' => 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=1600&h=900&fit=crop',
        'video_background' => ''
    ],
    'services' => [
        [
            'title' => 'Air Conditioning',
            'description' => 'Complete AC installation, repair, and maintenance services to keep you cool all summer long.',
            'icon' => 'fas fa-snowflake',
            'features' => 'AC installation, Repair services, Preventive maintenance, Emergency AC repair'
        ],
        [
            'title' => 'Heating Systems',
            'description' => 'Professional furnace and heating system services to ensure your warmth during cold seasons.',
            'icon' => 'fas fa-fire',
            'features' => 'Furnace installation, Heating repair, Boiler service, Heat pump systems'
        ],
        [
            'title' => 'Indoor Air Quality',
            'description' => 'Improve your home\'s air quality with advanced filtration and purification systems.',
            'icon' => 'fas fa-wind',
            'features' => 'Air purifiers, UV sanitizers, Humidity control, Duct cleaning'
        ],
        [
            'title' => 'Preventive Maintenance',
            'description' => 'Regular maintenance plans to keep your HVAC systems running efficiently and reliably.',
            'icon' => 'fas fa-tools',
            'features' => 'Seasonal tune-ups, System inspections, Filter replacement, Efficiency optimization'
        ]
    ],
    'why_choose_us' => [
        'headline' => 'Why Choose Elite HVAC Services?',
        'description' => 'We\'re committed to providing exceptional HVAC services with unmatched professionalism and expertise.',
        'items' => [
            [
                'number' => '24/7',
                'label' => 'Emergency Service',
                'icon' => 'fas fa-clock'
            ],
            [
                'number' => '100%',
                'label' => 'Satisfaction Guaranteed',
                'icon' => 'fas fa-shield-alt'
            ],
            [
                'number' => '15+',
                'label' => 'Years Experience',
                'icon' => 'fas fa-award'
            ],
            [
                'number' => '50+',
                'label' => '5-Star Reviews',
                'icon' => 'fas fa-star'
            ]
        ]
    ],
    'testimonials' => [
        [
            'name' => 'Jennifer Martinez',
            'location' => 'Climate City',
            'rating' => 5,
            'text' => 'Elite HVAC saved us during a heatwave! Their technician arrived quickly and had our AC running in no time. Professional and affordable.',
            'image' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=200&h=200&fit=crop&crop=face'
        ],
        [
            'name' => 'Robert Chen',
            'location' => 'Climate City',
            'rating' => 5,
            'text' => 'Excellent service from start to finish. They installed our new furnace efficiently and explained everything clearly. Highly recommend!',
            'image' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=200&h=200&fit=crop&crop=face'
        ],
        [
            'name' => 'Amanda Thompson',
            'location' => 'Climate City',
            'rating' => 5,
            'text' => 'Their maintenance plan is worth every penny. Our systems run perfectly and our energy bills have decreased. Great company!',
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

// Normalize list fields — editor may save nested {items:[...]} format
foreach (['services', 'testimonials'] as $_field) {
    if (!is_array($content[$_field] ?? null)) {
        $content[$_field] = [];
    }
    if (isset($content[$_field]['items']) && is_array($content[$_field]['items'])) {
        $content[$_field] = $content[$_field]['items'];
    }
    $content[$_field] = array_values(array_filter($content[$_field], 'is_array'));
}

// Use pre-normalized stats list if available (e.g. from lawyers object format)
if (!empty($page['_stats_list'] ?? []) && empty($content['why_choose_us']['items'] ?? [])) {
    $content['why_choose_us']['items'] = $page['_stats_list'];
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
$services = $content['services'];
$whyChooseUs = $content['why_choose_us'];
$testimonials = $content['testimonials'];
$hero = $content['hero'] ?? [];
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
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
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
            --font-heading: '<?= $branding['font_heading'] ?>', serif;
            --font-body: '<?= $branding['font_body'] ?>', sans-serif;
        }
        
        body {
            font-family: var(--font-body);
            background-color: #ffffff;
            color: #374151;
        }
        
        .font-heading {
            font-family: var(--font-heading);
        }
        
        /* Utility helpers */
        .text-primary { color: var(--primary); }
        .bg-primary { background-color: var(--primary); }
        .border-primary { border-color: var(--primary); }
        .text-secondary { color: var(--secondary); }
        .bg-secondary { background-color: var(--secondary); }
        .text-accent { color: var(--accent); }
        .bg-accent { background-color: var(--accent); }
        
        /* === TWO-ROW NAV === */
        .info-bar {
            background: var(--primary);
            color: white;
            font-size: 0.8rem;
            padding: 0.4rem 0;
        }
        .info-bar a { color: white; opacity: 0.9; transition: opacity 0.2s; }
        .info-bar a:hover { opacity: 1; }
        
        .main-nav {
            background: white;
            transition: box-shadow 0.3s ease;
            border-bottom: 1px solid #f3f4f6;
        }
        .main-nav.scrolled {
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }
        
        /* === PILL BUTTONS === */
        .btn-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border-radius: 9999px;
            padding: 0.625rem 1.5rem;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            text-decoration: none;
        }
        .btn-pill-primary {
            background: var(--primary);
            color: white;
        }
        .btn-pill-primary:hover {
            filter: brightness(1.15);
            transform: translateY(-1px);
            box-shadow: 0 8px 24px rgba(30,58,138,0.25);
        }
        .btn-pill-outline {
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        .btn-pill-outline:hover {
            background: var(--primary);
            color: white;
        }
        .btn-pill-white {
            background: white;
            color: var(--primary);
        }
        .btn-pill-white:hover {
            background: #f0f4ff;
        }
        
        /* === PILL INPUTS === */
        .input-pill {
            width: 100%;
            border-radius: 9999px;
            padding: 0.75rem 1.25rem;
            border: 1px solid #d1d5db;
            background: white;
            color: #1f2937;
            font-family: var(--font-body);
            font-size: 0.9rem;
            transition: border-color 0.3s, box-shadow 0.3s;
            outline: none;
        }
        .input-pill:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(30,58,138,0.1);
        }
        textarea.input-pill {
            border-radius: 1rem;
            resize: none;
        }
        select.input-pill {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%236b7280' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
        }
        
        /* === HERO SPLIT === */
        .hero-split {
            background: linear-gradient(135deg, #f0f4ff 0%, #ffffff 60%);
            position: relative;
            overflow: hidden;
        }
        .hero-image-frame {
            position: relative;
        }
        .hero-image-frame::before {
            content: '';
            position: absolute;
            top: -20px;
            right: -20px;
            width: 100%;
            height: 100%;
            border-radius: 1rem;
            background: var(--primary);
            opacity: 0.12;
            z-index: 0;
        }
        .hero-image-frame img {
            position: relative;
            z-index: 1;
            border-radius: 1rem;
        }
        
        /* Trust Chips */
        .trust-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: rgba(30,58,138,0.06);
            border: 1px solid rgba(30,58,138,0.12);
            border-radius: 9999px;
            padding: 0.35rem 0.75rem;
            font-size: 0.78rem;
            color: #374151;
            white-space: nowrap;
        }
        .trust-chip i { color: var(--primary); font-size: 0.7rem; }
        .trust-chip strong { color: var(--primary); }
        
        /* === WAVE DIVIDER === */
        .wave-divider {
            line-height: 0;
            margin: 0;
            overflow: hidden;
        }
        .wave-divider svg {
            display: block;
            width: 100%;
            height: 40px;
        }
        
        /* === SERVICE ROWS === */
        .service-row {
            transition: box-shadow 0.3s, transform 0.3s;
            cursor: default;
            border-left: 4px solid transparent;
        }
        .service-row:hover {
            box-shadow: 0 8px 30px rgba(30,58,138,0.08);
            transform: translateY(-2px);
            border-left-color: var(--primary);
        }
        .service-row-reverse:hover {
            border-left-color: transparent;
            border-right: 4px solid var(--primary);
        }
        
        /* Feature tags */
        .feature-tag {
            display: inline-block;
            background: rgba(30,58,138,0.06);
            color: var(--primary);
            border-radius: 9999px;
            padding: 0.25rem 0.75rem;
            font-size: 0.78rem;
            font-weight: 500;
        }
        
        /* === MAP PLACEHOLDER === */
        .map-placeholder {
            background: #f3f4f6;
            border-radius: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 0.5rem;
            color: #9ca3af;
            min-height: 180px;
        }
        
        /* === FOOTER === */
        .footer-hvac {
            background: var(--primary);
            color: white;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .info-bar .hidden-sm { display: none; }
        }
    </style>
</head>
<body class="bg-white text-gray-700">
    
    <!-- Top Info Bar -->
    <div class="info-bar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between">
            <div class="flex items-center gap-6 text-xs">
                <a href="tel:<?= htmlspecialchars($contact['phone']) ?>" class="flex items-center gap-1.5">
                    <i class="fas fa-phone-alt"></i>
                    <span><?= htmlspecialchars($contact['phone']) ?></span>
                </a>
                <a href="mailto:<?= htmlspecialchars($contact['email']) ?>" class="hidden md:flex items-center gap-1.5">
                    <i class="fas fa-envelope"></i>
                    <span><?= htmlspecialchars($contact['email']) ?></span>
                </a>
            </div>
            <div class="flex items-center gap-1.5 text-xs opacity-90">
                <i class="fas fa-clock"></i>
                <span class="hidden sm:inline"><?= htmlspecialchars($contact['hours']) ?></span>
                <span class="sm:hidden">24/7 Emergency</span>
            </div>
        </div>
    </div>
    
    <!-- Main Navigation -->
    <nav id="navbar" class="main-nav sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Logo -->
                <div class="flex items-center">
                    <img src="<?= $branding['logo'] ?>" alt="<?= $branding['business_name'] ?>" class="h-10 w-auto">
                    <div class="ml-3">
                        <h1 class="font-heading text-lg font-bold text-gray-900"><?= $branding['business_name'] ?></h1>
                    </div>
                </div>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-8">
                    <?php if (!empty($services)): ?>
                    <a href="#services" class="text-gray-600 hover:text-primary transition-colors font-medium text-sm">Services</a>
                    <?php endif; ?>
                    <?php if (!empty($blog_active)): ?>
                    <a href="#blog" class="text-gray-600 hover:text-primary transition-colors font-medium text-sm">Blog</a>
                    <?php endif; ?>
                    <?php if (!empty($ecommerce_active)): ?>
                    <a href="#shop" class="text-gray-600 hover:text-primary transition-colors font-medium text-sm">Shop</a>
                    <?php endif; ?>
                    <a href="#contact" class="text-gray-600 hover:text-primary transition-colors font-medium text-sm">Contact</a>
                </div>
                
                <!-- Mobile Menu Toggle -->
                <button onclick="toggleMobileMenu()" class="md:hidden text-gray-700">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
        
        <!-- Mobile Menu -->
        <div id="mobile-menu" class="md:hidden bg-white border-t border-gray-100 hidden">
            <div class="px-4 py-4 space-y-3">
                <?php if (!empty($services)): ?>
                <a href="#services" class="block text-gray-600 hover:text-primary transition-colors font-medium">Services</a>
                <?php endif; ?>
                <?php if (!empty($blog_active)): ?>
                <a href="#blog" class="block text-gray-600 hover:text-primary transition-colors font-medium">Blog</a>
                <?php endif; ?>
                <?php if (!empty($ecommerce_active)): ?>
                <a href="#shop" class="block text-gray-600 hover:text-primary transition-colors font-medium">Shop</a>
                <?php endif; ?>
                <a href="#contact" class="block text-gray-600 hover:text-primary transition-colors font-medium">Contact</a>
            </div>
        </div>
    </nav>
    
    <!-- Hero Section — Split Layout -->
    <section class="hero-split pt-16 md:pt-24 pb-20 md:pb-28">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div>
                    <h1 class="font-heading text-4xl md:text-5xl lg:text-6xl font-bold text-gray-900 mb-6 leading-tight">
                        <?= htmlspecialchars($hero['headline']) ?>
                    </h1>
                    <p class="text-lg md:text-xl text-gray-600 mb-8 max-w-lg">
                        <?= htmlspecialchars($hero['subheadline']) ?>
                    </p>
                    
                    <!-- Trust Chips -->
                    <div class="flex flex-wrap gap-2 mb-8">
                        <?php foreach ($whyChooseUs['items'] as $item): ?>
                        <span class="trust-chip">
                            <i class="<?= $item['icon'] ?>"></i>
                            <strong><?= htmlspecialchars($item['number']) ?></strong> <?= htmlspecialchars($item['label']) ?>
                        </span>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="#contact" class="btn-pill btn-pill-primary text-lg px-8 py-3">
                            <i class="fas fa-thermometer-half"></i><?= htmlspecialchars($hero['cta_text']) ?>
                        </a>
                        <a href="#services" class="btn-pill btn-pill-outline text-lg px-8 py-3">
                            <i class="fas fa-wrench"></i>Our Services
                        </a>
                    </div>
                </div>
                
                <div class="hero-image-frame hidden lg:block">
                    <img src="<?= $hero['background_image'] ?>" alt="HVAC Service" class="w-full h-96 object-cover shadow-xl">
                </div>
            </div>
        </div>
    </section>
    
    <!-- Wave Divider -->
    <div class="wave-divider">
        <svg viewBox="0 0 1440 60" preserveAspectRatio="none"><path d="M0,30 C360,60 720,0 1440,30 L1440,60 L0,60 Z" fill="#f9fafb"/></svg>
    </div>
    
    <!-- Services Section — Alternating Rows -->
    <?php if (!empty($services)): ?>
    <section id="services" class="py-20 bg-gray-50">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <p class="text-sm uppercase tracking-widest text-primary font-semibold mb-2">What We Offer</p>
                <h2 class="font-heading text-4xl md:text-5xl font-bold text-gray-900">Our Services</h2>
            </div>
            
            <div class="space-y-8">
                <?php foreach ($services as $i => $service): ?>
                <div class="service-row <?= $i % 2 !== 0 ? 'service-row-reverse' : '' ?> p-6 md:p-8 rounded-xl bg-white">
                    <div class="flex flex-col <?= $i % 2 !== 0 ? 'md:flex-row-reverse' : 'md:flex-row' ?> items-center gap-8">
                        <div class="flex-shrink-0 w-20 h-20 rounded-full flex items-center justify-center" style="background:rgba(30,58,138,0.08);">
                            <i class="<?= $service['icon'] ?> text-3xl text-primary"></i>
                        </div>
                        <div class="flex-1 <?= $i % 2 !== 0 ? 'md:text-right' : '' ?>">
                            <h3 class="font-heading text-2xl font-bold text-gray-900 mb-3"><?= htmlspecialchars($service['title']) ?></h3>
                            <p class="text-gray-600 mb-4"><?= htmlspecialchars($service['description']) ?></p>
                            <div class="flex flex-wrap gap-2 <?= $i % 2 !== 0 ? 'md:justify-end' : '' ?>">
                                <?php foreach ($service['features'] as $feature): ?>
                                <span class="feature-tag"><?= htmlspecialchars($feature) ?></span>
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
    
<?php if (!empty($ecommerce_active)): ?>
    <section id="shop" style="scroll-margin-top:64px;"><div id="kf-shop"></div></section>
<?php endif; ?>

<?php if (!empty($blog_active)): ?>
    <!-- Blog Section -->
    <section id="blog" style="scroll-margin-top:64px;">
        <div id="kf-blog"></div>
    </section>
<?php endif; ?>

    <!-- Contact Section — 2-Column Redesign -->
    <section id="contact" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <p class="text-sm uppercase tracking-widest text-primary font-semibold mb-2">Get In Touch</p>
                <h2 class="font-heading text-4xl md:text-5xl font-bold text-gray-900 mb-4">Contact Us</h2>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto">Ready to improve your home comfort? Contact us today!</p>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
                <!-- Form Side — Light Blue Background -->
                <div class="rounded-2xl p-8" style="background:rgba(30,58,138,0.03);">
                    <form id="contact-form" class="space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <input type="text" required placeholder="Full Name" class="input-pill">
                            <input type="tel" required placeholder="Phone Number" class="input-pill">
                        </div>
                        <input type="email" required placeholder="Email Address" class="input-pill">
                        <select required class="input-pill">
                            <option value="">Select a service...</option>
                            <?php foreach ($services as $service): ?>
                            <option value="<?= htmlspecialchars($service['title']) ?>"><?= htmlspecialchars($service['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <textarea rows="4" required placeholder="Tell us about your HVAC needs..." class="input-pill"></textarea>
                        <button type="submit" class="w-full btn-pill btn-pill-primary text-lg justify-center py-3">
                            <i class="fas fa-paper-plane"></i>Send Message
                        </button>
                    </form>
                </div>
                
                <!-- Info Side — Card + Map Placeholder -->
                <div class="space-y-6">
                    <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm">
                        <h3 class="font-heading text-xl font-bold text-gray-900 mb-4">Contact Information</h3>
                        <div class="space-y-4">
                            <div class="flex items-center">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0" style="background:rgba(30,58,138,0.08);">
                                    <i class="fas fa-phone-alt text-primary"></i>
                                </div>
                                <a href="tel:<?= htmlspecialchars($contact['phone']) ?>" class="ml-3 text-gray-700 hover:text-primary font-medium"><?= htmlspecialchars($contact['phone']) ?></a>
                            </div>
                            <div class="flex items-center">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0" style="background:rgba(30,58,138,0.08);">
                                    <i class="fas fa-envelope text-primary"></i>
                                </div>
                                <a href="mailto:<?= htmlspecialchars($contact['email']) ?>" class="ml-3 text-gray-700 hover:text-primary font-medium"><?= htmlspecialchars($contact['email']) ?></a>
                            </div>
                            <div class="flex items-start">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5" style="background:rgba(30,58,138,0.08);">
                                    <i class="fas fa-map-marker-alt text-primary"></i>
                                </div>
                                <div class="ml-3 text-gray-700">
                                    <?= htmlspecialchars($contact['address_1']) ?>
                                    <?php if (!empty($contact['address_2'])): ?><br><?= htmlspecialchars($contact['address_2']) ?><?php endif; ?>
                                    <br><?= htmlspecialchars($contact['city']) ?>, <?= htmlspecialchars($contact['state']) ?> <?= htmlspecialchars($contact['zip']) ?>
                                </div>
                            </div>
                            <div class="flex items-center">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0" style="background:rgba(30,58,138,0.08);">
                                    <i class="fas fa-clock text-primary"></i>
                                </div>
                                <span class="ml-3 text-gray-700"><?= htmlspecialchars($contact['hours']) ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Map Placeholder -->
                    <div class="map-placeholder">
                        <i class="fas fa-map-marked-alt text-3xl"></i>
                        <span class="text-sm">Map location</span>
                    </div>
                    
                    <!-- Emergency Banner -->
                    <div class="rounded-2xl p-6 text-white" style="background:var(--secondary);">
                        <h3 class="font-heading text-xl font-bold mb-2"><i class="fas fa-exclamation-triangle mr-2"></i>Emergency Service</h3>
                        <p class="opacity-90 mb-4 text-sm">HVAC emergencies don't wait for business hours. We're available 24/7 for urgent repairs.</p>
                        <a href="tel:<?= htmlspecialchars($contact['phone']) ?>" class="btn-pill bg-white font-bold text-sm" style="color:var(--secondary);">
                            <i class="fas fa-phone-alt"></i>Emergency Hotline
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Footer — Two-Column Blue -->
    <footer class="footer-hvac py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                <div>
                    <h3 class="font-heading text-2xl font-bold mb-2"><?= htmlspecialchars($branding['business_name']) ?></h3>
                    <p class="text-blue-200"><?= htmlspecialchars($footer['message'] ?? $branding['tagline']) ?></p>
                </div>
                <div class="md:text-right">
                    <div class="flex flex-wrap gap-4 md:justify-end mb-4">
                        <?php if (!empty($services)): ?>
                        <a href="#services" class="text-blue-200 hover:text-white transition-colors text-sm">Services</a>
                        <?php endif; ?>
                        <?php if (!empty($blog_active)): ?>
                        <a href="#blog" class="text-blue-200 hover:text-white transition-colors text-sm">Blog</a>
                        <?php endif; ?>
                        <a href="#contact" class="text-blue-200 hover:text-white transition-colors text-sm">Contact</a>
                    </div>
                    <div class="flex gap-3 md:justify-end">
                        <?php if (!empty($contact['social_links']['facebook'])): ?>
                        <a href="<?= htmlspecialchars($contact['social_links']['facebook']) ?>" class="w-9 h-9 rounded-full flex items-center justify-center bg-white/10 text-white hover:bg-white/20 transition-colors">
                            <i class="fab fa-facebook-f text-sm"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($contact['social_links']['instagram'])): ?>
                        <a href="<?= htmlspecialchars($contact['social_links']['instagram']) ?>" class="w-9 h-9 rounded-full flex items-center justify-center bg-white/10 text-white hover:bg-white/20 transition-colors">
                            <i class="fab fa-instagram text-sm"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($contact['social_links']['twitter'])): ?>
                        <a href="<?= htmlspecialchars($contact['social_links']['twitter']) ?>" class="w-9 h-9 rounded-full flex items-center justify-center bg-white/10 text-white hover:bg-white/20 transition-colors">
                            <i class="fab fa-twitter text-sm"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($contact['social_links']['linkedin'])): ?>
                        <a href="<?= htmlspecialchars($contact['social_links']['linkedin']) ?>" class="w-9 h-9 rounded-full flex items-center justify-center bg-white/10 text-white hover:bg-white/20 transition-colors">
                            <i class="fab fa-linkedin-in text-sm"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="border-t border-blue-800/50 mt-8 pt-8 flex flex-col md:flex-row justify-between items-center">
                <div class="text-blue-200 text-sm mb-4 md:mb-0">
                    &copy; <?= date('Y') ?> <?= htmlspecialchars($branding['business_name'] ?? $meta['business_name'] ?? '') ?>. All rights reserved.
                </div>
                <div class="text-blue-200 text-sm">
                    Created & Hosted by <a href="https://kfdigitals.com/" target="_blank" class="text-white hover:text-blue-100 transition-colors font-semibold">KF Digitals</a>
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
        
        // Navbar Scroll Effect
        window.addEventListener('scroll', () => {
            const nav = document.getElementById('navbar');
            if (window.scrollY > 50) {
                nav.classList.add('scrolled');
            } else {
                nav.classList.remove('scrolled');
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
    <script>window.SHOP_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#1e3a8a') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#fbbf24') ?> };</script>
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
        primary_color: <?= json_encode($branding['primary_color'] ?? '#0D47A1') ?>, 
        accent_color: <?= json_encode($branding['accent_color'] ?? '#FF6B35') ?>,
        mock_posts: <?= json_encode($mockPosts) ?>,
        mock_categories: <?= json_encode($mockCategories) ?>
    };</script>
    <?php else: ?>
    <script>window.BLOG_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#0D47A1') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#FF6B35') ?> };</script>
    <?php endif; ?>
    <script src="/assets-sales/js/template-blog.js"></script>
<?php endif; ?>

</body>
</html>
