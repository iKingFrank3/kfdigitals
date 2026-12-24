<?php
/**
 * Lawyers Landing Page Template
 * Dynamic template that renders content from database
 */
require_once __DIR__ . '/../../assets/php/normalize_content.php';

// Default values
$defaults = [
    'meta' => [
        'business_name' => 'Legal Excellence Law Firm',
        'page_title' => 'Professional Legal Services'
    ],
    'branding' => [
        'show_logo' => false,
        'logo_url' => '',
        'primary_color' => '#1e3a8a',
        'secondary_color' => '#3730a3',
        'accent_color' => '#b8860b',
        'nav_icon' => 'fas fa-balance-scale'
    ],
    'hero' => [
        'tagline' => '',
        'headline' => 'Expert Legal Representation You Can Trust',
        'subheadline' => 'Delivering exceptional legal services with integrity, expertise, and personalized attention to every client',
        'credentials' => [
            ['icon' => 'fas fa-certificate', 'text' => 'Bar Certified Attorney'],
            ['icon' => 'fas fa-clock', 'text' => '20+ Years Experience'],
            ['icon' => 'fas fa-trophy', 'text' => 'Award-Winning Practice']
        ],
        'cta_primary' => ['text' => 'Send Message', 'link' => '#contact'],
        'cta_secondary' => ['text' => 'Learn More'],
        'email' => 'contact@example.com'
    ],
    'services' => [
        'section_title' => 'Our Legal Services',
        'section_description' => 'Comprehensive legal solutions tailored to meet your specific needs',
        'items' => [
            ['icon' => 'fas fa-gavel', 'title' => 'Criminal Defense', 'description' => 'Aggressive defense representation for criminal charges.', 'features' => ['DUI/DWI Defense', 'Felony & Misdemeanor', 'Appeals Process']],
            ['icon' => 'fas fa-home', 'title' => 'Real Estate Law', 'description' => 'Complete real estate legal services.', 'features' => ['Property Transactions', 'Title Issues', 'Contract Review']],
            ['icon' => 'fas fa-briefcase', 'title' => 'Business Law', 'description' => 'Comprehensive business legal services.', 'features' => ['Business Formation', 'Contract Negotiation', 'Compliance Issues']]
        ]
    ],
    'about' => [
        'name' => 'Attorney John Smith',
        'title' => 'Senior Partner & Lead Attorney',
        'bio' => 'With over 20 years of legal experience, our dedicated attorney brings expertise, integrity, and personalized attention to every client case.',
        'image_url' => 'https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?w=400&h=400&fit=crop',
        'credentials' => [
            ['icon' => 'fas fa-graduation-cap', 'title' => 'Bar Certified Attorney', 'subtitle' => 'Licensed attorney with Juris Doctor degree'],
            ['icon' => 'fas fa-balance-scale', 'title' => 'Client-Focused Representation', 'subtitle' => 'Personalized legal strategy for your case'],
            ['icon' => 'fas fa-trophy', 'title' => 'Proven Track Record', 'subtitle' => 'Successful case outcomes and client satisfaction']
        ],
        'badges' => ['Bar Certified', '20+ Years', 'Award-Winning']
    ],
    'contact' => [
        'heading' => 'Ready to Get Started?',
        'subheading' => 'Contact us today for a free consultation',
        'phone' => '(555) 123-4567',
        'email' => 'contact@example.com',
        'hours' => '',
        'address' => ['line1' => '123 Legal Plaza', 'line2' => 'Downtown, State 12345']
    ]
];

// Merge with provided content
// Use array_replace_recursive as base, then re-apply prospect values
// so that empty strings from prospect data are preserved (not overwritten by defaults)
$_use_defaults = !empty($page['_from_db']) ? strip_demo_defaults($defaults) : $defaults;
$content = deep_merge_replace_numeric($_use_defaults, $page ?? []);
$content = cleanup_merged_content($content);

// Re-apply prospect's array items so empty strings stay empty and
// fewer items don't inherit default extras
if (!empty($page)) {
    // Check both services.items (native format) and _services_list (from normalizer)
    $svcItems = $page['services']['items'] ?? $page['_services_list'] ?? null;
    if (is_array($svcItems) && !empty($svcItems)) {
        $content['services']['items'] = [];
        foreach ($svcItems as $item) {
            // Only add if item has meaningful data (title or description)
            if (!empty($item['title']) || !empty($item['description'])) {
                // If prospect item has no slug, generate from title
                if (empty($item['slug']) && !empty($item['title'])) {
                    $item['slug'] = strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($item['title'])));
                }
                // Ensure required fields exist with sensible defaults
                if (empty($item['icon'])) {
                    $item['icon'] = 'fas fa-cog';
                }
                if (!isset($item['features'])) {
                    $item['features'] = [];
                }
                $content['services']['items'][] = $item;
            }
        }
    }
    // For testimonials: only preserve prospect data if it has actual items with content
    $testItems = $page['testimonials']['items'] ?? $page['_testimonials_with_meta']['items'] ?? null;
    if (is_array($testItems)) {
        // Check if testimonials have actual content (not just empty objects)
        $hasValidTestimonials = false;
        foreach ($testItems as $item) {
            if (is_array($item) && (!empty($item['name']) || !empty($item['text']))) {
                $hasValidTestimonials = true;
                break;
            }
        }
        if ($hasValidTestimonials) {
            $content['testimonials']['items'] = $testItems;
        }
    }
    // Also preserve section_title if provided
    if (isset($page['testimonials']['section_title']) && !empty($page['testimonials']['section_title'])) {
        $content['testimonials']['section_title'] = $page['testimonials']['section_title'];
    }
}

// ── Normalize data shapes (prospect JSON may store arrays as strings) ──

// services.items[*].features — string → array
if (!empty($content['services']['items']) && is_array($content['services']['items'])) {
    foreach ($content['services']['items'] as &$svc) {
        if (isset($svc['features']) && is_string($svc['features'])) {
            $svc['features'] = array_map('trim', explode(',', $svc['features']));
        }
        if (!isset($svc['features']) || !is_array($svc['features'])) {
            $svc['features'] = [];
        }
    }
    unset($svc);
}

// about.badges — string → array
if (isset($content['about']['badges']) && is_string($content['about']['badges'])) {
    $content['about']['badges'] = array_map('trim', explode(',', $content['about']['badges']));
}
if (!isset($content['about']['badges']) || !is_array($content['about']['badges'])) {
    $content['about']['badges'] = [];
}

// about.credentials — ensure array of arrays
if (isset($content['about']['credentials']) && !is_array($content['about']['credentials'])) {
    $content['about']['credentials'] = [];
}
if (!empty($content['about']['credentials'])) {
    $content['about']['credentials'] = array_filter($content['about']['credentials'], function($c) {
        return is_array($c) && (!empty($c['title']) || !empty($c['icon']));
    });
}

// hero.credentials — ensure array of arrays
if (isset($content['hero']['credentials']) && !is_array($content['hero']['credentials'])) {
    $content['hero']['credentials'] = [];
}

// contact.address — ensure array with line1/line2
if (isset($content['contact']['address']) && is_string($content['contact']['address'])) {
    $content['contact']['address'] = ['line1' => $content['contact']['address'], 'line2' => ''];
}
if (!isset($content['contact']['address']) || !is_array($content['contact']['address'])) {
    $content['contact']['address'] = ['line1' => '', 'line2' => ''];
}

// Extract for easier access
$meta = $content['meta'];
$branding = $content['branding'];
$hero = $content['hero'];
$services = $content['services'];
$about = $content['about'];
$contact = $content['contact'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($meta['page_title'] ?? $meta['business_name']) ?></title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: <?= htmlspecialchars($branding['primary_color']) ?>;
            --secondary: <?= htmlspecialchars($branding['secondary_color']) ?>;
            --accent: <?= htmlspecialchars($branding['accent_color'] ?? '#b8860b') ?>;
        }
        .font-serif { font-family: 'Playfair Display', serif; }
        .font-sans { font-family: 'Inter', sans-serif; }
        .btn-primary {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent) 100%);
            transition: all 0.3s ease;
            color: #2d2d2d;
            font-weight: 600;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        .bg-hero {
            background:
                linear-gradient(135deg, <?= htmlspecialchars($branding['primary_color']) ?>d9 0%, <?= htmlspecialchars($branding['secondary_color']) ?>bf 100%),
                url('https://images.unsplash.com/photo-1505664194779-8beaceb93744?w=1600&q=80&auto=format&fit=crop')
                center/cover no-repeat;
            background-attachment: fixed;
        }
        .feature-card {
            transition: all 0.3s ease;
        }
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body class="font-sans">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm fixed w-full top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <?php if ($branding['show_logo'] && !empty($branding['logo_url'])): ?>
                    <img src="<?= htmlspecialchars($branding['logo_url']) ?>" alt="<?= htmlspecialchars($meta['business_name']) ?>" class="h-12 mr-3">
                    <?php endif; ?>
                    <div class="font-serif text-2xl font-bold" style="color: var(--primary);">
                        <?php if (!$branding['show_logo']): ?>
                        <i class="<?= htmlspecialchars($branding['nav_icon']) ?> mr-2"></i>
                        <?php endif; ?>
                        <?= htmlspecialchars($meta['business_name']) ?>
                    </div>
                </div>
                <div class="hidden md:block">
                    <div class="ml-10 flex items-baseline space-x-4">
                        <?php if (!empty($services['items'])): ?>
                        <a href="#services" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">Services</a>
                        <?php endif; ?>
                        <?php if (!empty($about['bio'] ?? '') || !empty($about['name'] ?? '')): ?>
                        <a href="#about" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">About</a>
                        <?php endif; ?>
                        <?php if (!empty($blog_active)): ?>
                        <a href="#blog" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">Blog</a>
                        <?php endif; ?>
                        <?php if (!empty($ecommerce_active)): ?>
                        <a href="#shop" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">Shop</a>
                        <?php endif; ?>
                        <?php if (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? '')): ?>
                        <a href="#contact" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">Contact</a>
                        <?php endif; ?>
                        <a href="tel:<?= htmlspecialchars($contact['phone']) ?>" class="btn-primary text-white px-4 py-2 rounded-md text-sm font-medium inline-flex items-center">
                            <i class="fas fa-phone mr-1"></i> Call Now
                        </a>
                    </div>
                </div>
                <div class="md:hidden">
                    <button type="button" class="text-gray-700" onclick="document.getElementById('mobile-menu').classList.toggle('hidden')">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
        </div>
        <div id="mobile-menu" class="md:hidden hidden bg-white border-t">
            <div class="px-2 pt-2 pb-3 space-y-1">
                <?php if (!empty($services['items'])): ?>
                <a href="#services" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium">Services</a>
                <?php endif; ?>
                <?php if (!empty($about['bio'] ?? '') || !empty($about['name'] ?? '')): ?>
                <a href="#about" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium">About</a>
                <?php endif; ?>
                <?php if (!empty($blog_active)): ?>
                <a href="#blog" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium">Blog</a>
                <?php endif; ?>
                <?php if (!empty($ecommerce_active)): ?>
                <a href="#shop" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium">Shop</a>
                <?php endif; ?>
                <?php if (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? '')): ?>
                <a href="#contact" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium">Contact</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="bg-hero min-h-screen flex items-center justify-center text-white relative pt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="max-w-4xl mx-auto">
                <?php if (!empty($hero['tagline'])): ?>
                <p class="text-lg md:text-xl mb-4 font-light tracking-wider text-yellow-400"><?= htmlspecialchars($hero['tagline']) ?></p>
                <?php endif; ?>
                
                <h1 class="font-serif text-4xl md:text-6xl font-bold mb-6">
                    <?= htmlspecialchars($hero['headline']) ?>
                </h1>
                <p class="text-xl md:text-2xl mb-8 font-light">
                    <?= htmlspecialchars($hero['subheadline']) ?>
                </p>
                
                <?php 
                $validCredentials = array_filter($hero['credentials'] ?? [], function($c) {
                    return is_array($c) && !empty($c['text']);
                });
                if (!empty($validCredentials)): 
                ?>
                <div class="flex flex-wrap justify-center items-center gap-4 mb-8 text-sm md:text-base">
                    <?php foreach ($validCredentials as $cred): ?>
                    <span class="flex items-center bg-white bg-opacity-20 px-4 py-2 rounded-full">
                        <i class="<?= htmlspecialchars($cred['icon'] ?? 'fas fa-check') ?> text-yellow-400 mr-2"></i>
                        <?= htmlspecialchars($cred['text']) ?>
                    </span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="mailto:<?= htmlspecialchars($hero['email']) ?>" class="btn-primary text-white px-8 py-4 rounded-lg text-lg font-semibold inline-flex items-center justify-center">
                        <i class="fas fa-envelope mr-2"></i>
                        <?= htmlspecialchars($hero['cta_primary']['text']) ?>
                    </a>
                    <button onclick="document.getElementById('services').scrollIntoView({behavior: 'smooth'})" class="bg-transparent border-2 border-white text-white px-8 py-4 rounded-lg text-lg font-semibold hover:bg-white hover:text-gray-900 transition-all">
                        <i class="fas fa-arrow-down mr-2"></i>
                        <?= htmlspecialchars($hero['cta_secondary']['text']) ?>
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <?php if (!empty($services['items'])): ?>
    <section id="services" class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="font-serif text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                    <?= htmlspecialchars($services['section_title']) ?>
                </h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    <?= htmlspecialchars($services['section_description']) ?>
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-<?= min(count($services['items']), 4) ?> gap-8 mb-12">
                <?php foreach ($services['items'] as $service): ?>
                <div class="feature-card bg-white p-8 rounded-xl shadow-lg">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mb-6">
                        <i class="<?= htmlspecialchars($service['icon']) ?> text-2xl" style="color: var(--primary);"></i>
                    </div>
                    <h3 class="font-serif text-xl font-bold text-gray-900 mb-4"><?= htmlspecialchars($service['title']) ?></h3>
                    <p class="text-gray-600 mb-4"><?= htmlspecialchars($service['description']) ?></p>
                    <?php if (!empty($service['features'])): ?>
                    <ul class="text-sm text-gray-500 space-y-2">
                        <?php foreach ($service['features'] as $feature): ?>
                        <li><i class="fas fa-check text-green-500 mr-2"></i><?= htmlspecialchars($feature) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- About Section -->
    <?php if (!empty($about['bio'] ?? '') || !empty($about['name'] ?? '')): ?>
    <section id="about" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div>
                    <h2 class="font-serif text-3xl md:text-4xl font-bold text-gray-900 mb-6">
                        Meet <?= htmlspecialchars($about['name']) ?>
                    </h2>
                    <p class="text-lg text-gray-600 mb-6">
                        <?= htmlspecialchars($about['bio']) ?>
                    </p>
                    
                    <div class="space-y-4 mb-8">
                        <?php foreach ($about['credentials'] as $cred): ?>
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mr-4">
                                <i class="<?= htmlspecialchars($cred['icon']) ?>" style="color: var(--primary);"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-900"><?= htmlspecialchars($cred['title']) ?></h4>
                                <p class="text-gray-600"><?= htmlspecialchars($cred['subtitle']) ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="text-center">
                    <div class="relative inline-block">
                        <img src="<?= htmlspecialchars($about['image_url'] ?? $about['image'] ?? '') ?>" 
                             alt="<?= htmlspecialchars($about['name']) ?>" 
                             class="w-80 h-80 rounded-full object-cover shadow-2xl">
                        <div class="absolute -bottom-4 -right-4 text-white p-4 rounded-full" style="background: var(--primary);">
                            <i class="<?= htmlspecialchars($branding['nav_icon']) ?> text-2xl"></i>
                        </div>
                    </div>
                    
                    <div class="mt-6">
                        <h3 class="font-serif text-2xl font-bold text-gray-900"><?= htmlspecialchars($about['name']) ?></h3>
                        <p class="text-lg mb-4" style="color: var(--primary);"><?= htmlspecialchars($about['title']) ?></p>
                        
                        <?php 
                        $validBadges = array_filter($about['badges'] ?? [], function($b) {
                            return !empty($b);
                        });
                        if (!empty($validBadges)): 
                        ?>
                        <div class="flex flex-wrap justify-center gap-2">
                            <?php foreach ($validBadges as $badge): ?>
                            <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm"><?= htmlspecialchars($badge) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

<?php if (!empty($blog_active)): ?>
    <!-- Blog Section -->
    <section id="blog" class="scroll-mt-16">
        <div id="kf-blog"></div>
    </section>
<?php endif; ?>

<?php if (!empty($ecommerce_active)): ?>
    <!-- Shop Section -->
    <section id="shop" class="scroll-mt-16">
        <div id="kf-shop"></div>
    </section>
<?php endif; ?>

    <!-- Contact Section -->
    <?php if (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? '')): ?>
    <section id="contact" class="py-20 bg-gray-900 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="font-serif text-3xl md:text-4xl font-bold mb-6">
                <?= htmlspecialchars($contact['heading']) ?>
            </h2>
            <p class="text-xl text-gray-300 mb-8 max-w-3xl mx-auto">
                <?= htmlspecialchars($contact['subheading']) ?>
            </p>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
                <div>
                    <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: var(--primary);">
                        <i class="fas fa-phone text-2xl"></i>
                    </div>
                    <h3 class="font-semibold text-lg mb-2">Call Us</h3>
                    <p class="text-gray-300"><?= htmlspecialchars($contact['phone']) ?></p>
                </div>
                
                <div>
                    <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: var(--secondary);">
                        <i class="fas fa-envelope text-2xl"></i>
                    </div>
                    <h3 class="font-semibold text-lg mb-2">Email Us</h3>
                    <p class="text-gray-300"><?= htmlspecialchars($contact['email']) ?></p>
                </div>
                
                <div>
                    <div class="w-16 h-16 bg-purple-600 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-map-marker-alt text-2xl"></i>
                    </div>
                    <h3 class="font-semibold text-lg mb-2">Visit Us</h3>
                    <p class="text-gray-300"><?= htmlspecialchars($contact['address']['line1']) ?><br><?= htmlspecialchars($contact['address']['line2']) ?></p>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Footer -->

    <footer style="background-color:#030712" class="text-gray-400 py-8">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($meta['business_name']) ?>. All rights reserved.</p>
            <p class="mt-2 text-sm">Powered by <a href="https://kfdigitals.com" class="text-white hover:underline">KF Digitals</a></p>
        </div>
    </footer>

    <script>
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
    </script>

<?php if (!empty($chatbot_active)): ?>
    <script>window.SITE_DATA = <?= json_encode($content) ?>;</script>
    <script src="/assets-sales/js/template-chatbot.js"></script>
<?php endif; ?>

<?php if (!empty($ecommerce_active)): ?>
    <script>window.SHOP_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#1e3a8a') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#b8860b') ?> };</script>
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
        primary_color: <?= json_encode($branding['primary_color'] ?? '#1e3a8a') ?>, 
        accent_color: <?= json_encode($branding['accent_color'] ?? '#b8860b') ?>,
        mock_posts: <?= json_encode($mockPosts) ?>,
        mock_categories: <?= json_encode($mockCategories) ?>
    };</script>
    <?php else: ?>
    <script>window.BLOG_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#1e3a8a') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#b8860b') ?> };</script>
    <?php endif; ?>
    <script src="/assets-sales/js/template-blog.js"></script>
<?php endif; ?>

</body>
</html>
