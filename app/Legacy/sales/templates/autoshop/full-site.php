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
            'features' => 'Paint correction, Ceramic coating, Interior deep clean, Engine bay detailing',
            'page_content' => [
                'hero_text' => 'Professional Auto Detailing Services',
                'detail' => 'Our comprehensive detailing services restore your vehicle to showroom condition using premium products and techniques.',
                'services' => ['Exterior wash and wax', 'Interior deep cleaning', 'Paint protection application', 'Engine bay cleaning', 'Headlight restoration']
            ]
        ],
        [
            'title' => 'Vinyl Wraps',
            'description' => 'Custom vinyl wraps in any color or design to completely transform your vehicle\'s appearance.',
            'icon' => 'fas fa-palette',
            'features' => 'Full vehicle wraps, Partial wraps, Color change wraps, Custom graphics',
            'page_content' => [
                'hero_text' => 'Custom Vinyl Wrap Solutions',
                'detail' => 'Transform your vehicle with high-quality vinyl wraps that protect your paint while expressing your style.',
                'services' => ['Full vehicle wraps', 'Partial wraps and accents', 'Color change wraps', 'Commercial vehicle wraps', 'Custom graphics and designs']
            ]
        ],
        [
            'title' => 'Starlight Ceilings',
            'description' => 'Fiber optic starlight headliners that create a stunning night sky effect in your vehicle.',
            'icon' => 'fas fa-star',
            'features' => 'Custom patterns, Multiple color options, Remote control, Professional installation',
            'page_content' => [
                'hero_text' => 'Starlight Ceiling Installations',
                'detail' => 'Create a breathtaking atmosphere with custom fiber optic starlight ceilings that bring the night sky into your vehicle.',
                'services' => ['Custom star patterns', 'Multiple color options', 'Remote control operation', 'Professional installation', 'Warranty included']
            ]
        ],
        [
            'title' => 'Repair & Maintenance',
            'description' => 'Professional automotive repair and maintenance services to keep your vehicle running perfectly.',
            'icon' => 'fas fa-wrench',
            'features' => 'Diagnostics, Brake service, Oil changes, General repairs',
            'page_content' => [
                'hero_text' => 'Expert Auto Repair Services',
                'detail' => 'Keep your vehicle running at peak performance with our comprehensive repair and maintenance services.',
                'services' => ['Engine diagnostics', 'Brake service and repair', 'Oil changes and fluid service', 'General automotive repairs', 'Pre-purchase inspections']
            ]
        ],
        [
            'title' => 'Custom Lighting',
            'description' => 'LED lighting solutions and custom illumination to enhance your vehicle\'s appearance.',
            'icon' => 'fas fa-lightbulb',
            'features' => 'Underbody lighting, Interior LED accents, Headlight upgrades, Custom installations',
            'page_content' => [
                'hero_text' => 'Custom Automotive Lighting',
                'detail' => 'Enhance your vehicle\'s appearance and visibility with professional custom lighting installations.',
                'services' => ['LED underbody lighting', 'Interior accent lighting', 'Headlight and taillight upgrades', 'Custom lighting design', 'Professional installation']
            ]
        ],
        [
            'title' => 'Paint Protection',
            'description' => 'Paint protection film and ceramic coatings to preserve your vehicle\'s finish.',
            'icon' => 'fas fa-shield-alt',
            'features' => 'Clear bra installation, Ceramic coatings, Paint protection film, Maintenance products',
            'page_content' => [
                'hero_text' => 'Paint Protection Solutions',
                'detail' => 'Protect your investment with premium paint protection film and ceramic coating solutions.',
                'services' => ['Clear bra installation', 'Ceramic coating application', 'Paint protection film', 'Maintenance products', 'Warranty services']
            ]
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
    ],
    'page_structure' => [
        'show_hero' => true,
        'show_stats' => true,
        'show_services' => true,
        'show_gallery' => true,
        'about' => ['show_on_homepage' => true, 'show_as_page' => false],
        'testimonials' => ['show_on_homepage' => true, 'show_as_page' => false],
        'contact' => ['show_on_homepage' => true, 'show_as_page' => false]
    ],
    'navigation' => [
        'show_services' => true,
        'show_gallery' => true,
        'dropdown_section' => 'services'
    ],
    'custom_pages' => []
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
// Resolve testimonials via the shared helper — user items first, demo items
// in builder previews, nothing on live renders.
$content['testimonials'] = template_testimonial_items($page, $defaults['testimonials'] ?? []);

// Normalize service features and add slugs
foreach ($content['services'] as &$service) {
    if (is_string($service['features'] ?? '')) {
        $service['features'] = array_map('trim', explode(',', $service['features']));
    }
    $service['slug'] = strtolower(preg_replace('/[^a-zA-Z0-9]/', '-', $service['title'] ?? ''));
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
$pageStructure = $content['page_structure'];
$navigation = $content['navigation'];
$customPages = $content['custom_pages'];

// Page structure toggles — controls which sections appear on homepage vs as separate pages
$aboutConfig = $pageStructure['about'] ?? ['show_on_homepage' => true, 'show_as_page' => false];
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
        .racing-stripe { position: relative; }
        .racing-stripe::before,
        .racing-stripe::after {
            content: '';
            position: absolute;
            width: 4px;
            height: 100%;
            background: repeating-linear-gradient(0deg, var(--primary) 0px, var(--primary) 20px, transparent 20px, transparent 40px);
            opacity: 0.15;
        }
        .racing-stripe::before { left: 5%; top: 0; }
        .racing-stripe::after { right: 5%; top: 0; }
        
        /* Nav styles */
        .nav-transparent { background: transparent; transition: all 0.4s ease; }
        .nav-scrolled {
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            background: rgba(10, 10, 10, 0.85);
            border-bottom: 1px solid rgba(255,255,255,0.05);
            overflow: visible;
        }
        
        /* Skewed CTA button */
        .btn-skew { transform: skewX(-5deg); display: inline-block; }
        .btn-skew > span { display: inline-block; transform: skewX(5deg); }
        
        /* Hero styles */
        .hero-section { position: relative; overflow: hidden; min-height: 100vh; background: #0a0a0a; }
        .hero-diagonal {
            position: absolute; top: 0; right: 0; width: 100%; height: 100%;
            clip-path: polygon(65% 0, 100% 0, 100% 100%, 45% 100%);
            background: url('<?= $hero['background_image'] ?>') center/cover no-repeat;
            opacity: 0.6; z-index: 0;
        }
        .hero-overlay {
            position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(90deg, #0a0a0a 0%, #0a0a0a 40%, transparent 70%);
            z-index: 1;
        }
        .hero-content { position: relative; z-index: 2; }
        .hero-glow { text-shadow: 0 0 40px rgba(220, 38, 38, 0.3); }
        
        /* Stats in hero */
        .stat-divider { width: 1px; height: 48px; background: var(--accent); opacity: 0.5; }
        
        /* Hexagon icon */
        .hex-icon {
            width: 64px; height: 64px;
            clip-path: polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%);
            display: flex; align-items: center; justify-content: center;
        }
        
        /* Service cards - staggered */
        .service-card-new {
            background: linear-gradient(135deg, #111 0%, #1a1a1a 100%);
            border-left: 4px solid var(--primary);
            transition: all 0.4s ease;
            position: relative;
            cursor: pointer;
        }
        .service-card-new::after {
            content: ''; position: absolute; bottom: 0; left: 0;
            width: 0; height: 4px; background: var(--primary);
            transition: width 0.4s ease;
        }
        .service-card-new:hover { transform: translateX(8px); }
        .service-card-new:hover::after { width: 100%; }
        .service-stagger-right { margin-left: auto; }
        
        /* Masonry gallery */
        .masonry-grid { column-count: 3; column-gap: 1rem; }
        .masonry-item { break-inside: avoid; margin-bottom: 1rem; position: relative; overflow: hidden; cursor: pointer; }
        .masonry-item img { width: 100%; display: block; transition: transform 0.5s ease; }
        .masonry-item:hover img { transform: scale(1.08); }
        .masonry-overlay {
            position: absolute; bottom: 0; left: 0; right: 0; height: 100%;
            background: linear-gradient(to top, rgba(220,38,38,0.7) 0%, transparent 50%);
            opacity: 0; transition: opacity 0.4s ease;
            display: flex; align-items: flex-end; padding: 1.5rem;
        }
        .masonry-item:hover .masonry-overlay { opacity: 1; }
        
        /* About overlay */
        .about-bg-section { position: relative; background-size: cover; background-position: center; }
        .about-bg-section::before { content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(10, 10, 10, 0.6); }
        .about-card { background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); }
        .gold-badge {
            display: inline-flex; align-items: center; gap: 0.5rem;
            background: rgba(251, 191, 36, 0.1); border: 1px solid rgba(251, 191, 36, 0.3);
            color: var(--accent); padding: 0.375rem 0.75rem; font-size: 0.875rem; font-weight: 500;
        }
        
        /* Testimonial carousel */
        .testimonial-carousel { position: relative; overflow: hidden; }
        .testimonial-track { display: flex; transition: transform 0.5s ease; }
        .testimonial-slide { min-width: 100%; padding: 0 1rem; }
        .testimonial-card-new {
            background: linear-gradient(135deg, #111 0%, #1a1a1a 100%);
            border: 1px solid rgba(255,255,255,0.05);
            position: relative; max-width: 700px; margin: 0 auto;
        }
        .quote-deco {
            font-size: 6rem; line-height: 1; color: var(--primary); opacity: 0.2;
            font-family: Georgia, serif; position: absolute; top: -10px; left: 20px;
        }
        .carousel-arrow {
            position: absolute; top: 50%; transform: translateY(-50%);
            width: 48px; height: 48px; border: 1px solid rgba(255,255,255,0.2);
            background: rgba(10,10,10,0.8); color: white;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: all 0.3s ease; z-index: 5;
        }
        .carousel-arrow:hover { border-color: var(--primary); color: var(--primary); }
        .carousel-arrow-left { left: 0; }
        .carousel-arrow-right { right: 0; }
        
        /* Contact underline inputs */
        .input-underline {
            background: transparent; border: none;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            color: white; padding: 0.75rem 0; width: 100%;
            outline: none; font-family: var(--font-body);
            transition: border-color 0.3s ease;
        }
        .input-underline:focus { border-bottom-color: var(--primary); }
        .input-underline::placeholder { color: rgba(255,255,255,0.4); }
        select.input-underline {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='white' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 0 center;
        }
        select.input-underline option { background: #111; color: #e5e5e5; }
        textarea.input-underline { resize: none; }
        
        /* Utility helpers */
        .text-primary { color: var(--primary); }
        .text-accent { color: var(--accent); }
        .bg-primary { background-color: var(--primary); }
        .border-primary { border-color: var(--primary); }
        
        /* Loading screen */
        #loading-screen {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: #0a0a0a; display: flex; align-items: center; justify-content: center;
            z-index: 9999; transition: opacity 0.5s ease;
        }
        .loader {
            font-size: 60px; color: var(--primary);
            animation: spin 2s linear infinite;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        
        @media (max-width: 768px) {
            .hero-diagonal { clip-path: none; opacity: 0.2; width: 100%; }
            .hero-overlay { background: linear-gradient(180deg, rgba(10,10,10,0.8) 0%, rgba(10,10,10,0.95) 100%); }
            .masonry-grid { column-count: 2; }
            .service-stagger-right { margin-left: 0; }
        }
        @media (max-width: 480px) {
            .masonry-grid { column-count: 1; }
        }
        /* Service Dropdown */
        .svc-dropdown{position:relative;}
        .svc-dropdown-toggle{cursor:pointer;}
        .svc-dropdown-menu{display:none;position:absolute;top:100%;left:50%;transform:translateX(-50%);min-width:240px;padding-top:.75rem;padding-left:0;padding-right:0;padding-bottom:.5rem;background:rgba(10,10,10,0.95);backdrop-filter:blur(12px);border:1px solid rgba(255,255,255,0.08);border-top:none;z-index:100;max-height:70vh;overflow-y:auto;}
        .svc-dropdown-menu::before{content:'';position:absolute;top:0;left:50%;transform:translateX(-50%);border-left:6px solid transparent;border-right:6px solid transparent;border-bottom:6px solid rgba(10,10,10,0.95);}
        .svc-dropdown:hover .svc-dropdown-menu{display:block;}
        .svc-dropdown-menu a{display:flex;align-items:center;gap:.6rem;padding:.55rem 1.25rem;font-size:.78rem;color:rgba(255,255,255,0.6);text-transform:uppercase;letter-spacing:.06em;transition:all .15s;cursor:pointer;white-space:nowrap;}
        .svc-dropdown-menu a:hover{color:#fff;background:rgba(255,255,255,0.05);}
        .svc-dropdown-menu a i{color:var(--accent);font-size:.7rem;width:16px;text-align:center;}
    </style>
</head>
<body class="text-gray-300">
    
    <!-- Loading Screen -->
    <div id="loading-screen">
        <i class="fas fa-cog loader"></i>
    </div>
    
    <!-- Booking Modal -->
    <div id="booking-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4" style="z-index:9999;">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full overflow-y-auto" style="max-height:90vh;">
            <div class="bg-red-600 text-white p-6 rounded-t-lg">
                <div class="flex justify-between items-center">
                    <div>
                        <h2 class="font-serif text-2xl font-bold"><?= htmlspecialchars($booking_settings['form_title'] ?? 'Schedule Your Service') ?></h2>
                        <p class="text-white/70 mt-1"><?= htmlspecialchars($booking_settings['form_subtitle'] ?? 'Book your appointment with our expert technicians') ?></p>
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
                            <input type="text" name="firstName" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Last Name <span class="text-red-500">*</span></label>
                            <input type="text" name="lastName" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email <span class="text-red-500">*</span></label>
                            <input type="email" name="email" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Phone <span class="text-red-500">*</span></label>
                            <input type="tel" name="phone" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Service Type <span class="text-red-500">*</span></label>
                        <select name="service_type" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                            <option value="">Select a service</option>
                            <?php if (!empty($booking_settings['services_json'])): ?>
                                <?php foreach ($booking_settings['services_json'] as $service): ?>
                                <option value="<?= htmlspecialchars($service) ?>"><?= htmlspecialchars($service) ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="Auto Detailing">Auto Detailing</option>
                                <option value="Vinyl Wrap">Vinyl Wrap</option>
                                <option value="Customization">Customization</option>
                                <option value="Maintenance">Maintenance</option>
                            <?php endif; ?>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Preferred Date <span class="text-red-500">*</span></label>
                            <input type="date" name="preferred_date" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Preferred Time <span class="text-red-500">*</span></label>
                            <select name="preferred_time" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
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
                                <input type="radio" name="consultationType" value="in-person" class="mr-3">
                                <div><div class="font-medium">In-Person</div><div class="text-sm text-gray-600">Visit our shop</div></div>
                            </label>
                            <label class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                                <input type="radio" name="consultationType" value="phone" class="mr-3">
                                <div><div class="font-medium">Phone Call</div><div class="text-sm text-gray-600">We'll call you</div></div>
                            </label>
                        </div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-shield-alt text-red-600 mt-1 mr-3"></i>
                            <div class="text-sm text-gray-700">
                                <p class="font-medium mb-1">Your Information is Secure</p>
                                <p>All information shared is confidential and will only be used to schedule your service.</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-4 pt-4">
                        <button type="submit" class="flex-1 text-white px-6 py-3 rounded-lg font-semibold transition-colors" style="background: var(--primary);">
                            <i class="fas fa-calendar-check mr-2"></i>Book Your Service
                        </button>
                        <button type="button" onclick="closeBookingModal()" class="flex-1 bg-gray-300 text-gray-700 px-6 py-3 rounded-lg font-semibold hover:bg-gray-400 transition-colors">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Navigation -->
    <nav id="navbar" class="fixed top-0 left-0 right-0 z-50 nav-transparent" style="margin-top:2px;overflow:visible;">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Logo -->
                <div class="flex items-center cursor-pointer" onclick="showHomePage()">
                    <div>
                        <h1 class="font-heading text-xl font-bold text-white"><?= $branding['business_name'] ?></h1>
                        <p class="text-xs" style="color: var(--accent);"><?= $branding['tagline'] ?></p>
                    </div>
                </div>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-8">
                    <?php if (!empty($navigation['show_services'])): ?>
                    <div class="svc-dropdown">
                        <a onclick="showHomePage();setTimeout(function(){document.getElementById('services').scrollIntoView({behavior:'smooth'})},50)" class="svc-dropdown-toggle text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider cursor-pointer">Services <i class="fas fa-chevron-down" style="font-size:.6rem;margin-left:.2rem;"></i></a>
                        <div class="svc-dropdown-menu">
                            <?php foreach ($services as $svc): ?>
                            <a onclick="showPageContent('<?= htmlspecialchars($svc['slug'] ?? '') ?>')"><i class="<?= htmlspecialchars($svc['icon'] ?? 'fas fa-wrench') ?>"></i><?= htmlspecialchars($svc['title'] ?? '') ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($navigation['show_gallery'])): ?>
                    <a onclick="showHomePage();setTimeout(function(){document.getElementById('gallery').scrollIntoView({behavior:'smooth'})},50)" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider cursor-pointer">Gallery</a>
                    <?php endif; ?>
                    <?php if ($aboutConfig['show_as_page'] ?? false): ?>
                    <a onclick="showSectionPage('about')" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider cursor-pointer">About</a>
                    <?php elseif ($aboutConfig['show_on_homepage'] ?? true): ?>
                    <a onclick="showHomePage();setTimeout(function(){document.getElementById('about').scrollIntoView({behavior:'smooth'})},50)" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider cursor-pointer">About</a>
                    <?php endif; ?>
                    <?php if ($testimonialsConfig['show_as_page'] ?? false): ?>
                    <a onclick="showSectionPage('testimonials')" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider cursor-pointer">Reviews</a>
                    <?php elseif ($testimonialsConfig['show_on_homepage'] ?? true): ?>
                    <a onclick="showHomePage();setTimeout(function(){document.getElementById('testimonials').scrollIntoView({behavior:'smooth'})},50)" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider cursor-pointer">Reviews</a>
                    <?php endif; ?>
                    <?php if (!empty($blog_active)): ?>
                    <a onclick="showHomePage();setTimeout(function(){document.getElementById('blog').scrollIntoView({behavior:'smooth'})},50)" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider cursor-pointer">Blog</a>
                    <?php endif; ?>
                    <?php if ($contactConfig['show_as_page'] ?? false): ?>
                    <a onclick="showSectionPage('contact')" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider cursor-pointer">Contact</a>
                    <?php elseif ($contactConfig['show_on_homepage'] ?? true): ?>
                    <a onclick="showHomePage();setTimeout(function(){document.getElementById('contact').scrollIntoView({behavior:'smooth'})},50)" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider cursor-pointer">Contact</a>
                    <?php endif; ?>
                    <?php if (!empty($ecommerce_active)): ?>
                    <a onclick="showShopPage()" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider cursor-pointer">Shop</a>
                    <?php endif; ?>
                    <?php foreach ($customPages as $cp): ?>
                    <a onclick="showCustomPage('<?= htmlspecialchars($cp['slug'] ?? '') ?>')" class="text-gray-300 hover:text-white transition-colors text-sm uppercase tracking-wider cursor-pointer"><?= htmlspecialchars($cp['title'] ?? '') ?></a>
                    <?php endforeach; ?>
                    <button onclick="openBookingModal()" class="btn-skew bg-primary hover:bg-red-700 text-white px-6 py-2 font-semibold transition-colors">
                        <span><i class="fas fa-calendar-check mr-2"></i>Book Now</span>
                    </button>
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
                <?php if (!empty($navigation['show_services'])): ?>
                <a onclick="showHomePage();setTimeout(function(){document.getElementById('services').scrollIntoView({behavior:'smooth'})},50);toggleMobileMenu()" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider cursor-pointer">Services</a>
                <?php foreach ($services as $svc): ?>
                <a onclick="showPageContent('<?= htmlspecialchars($svc['slug'] ?? '') ?>');toggleMobileMenu()" class="block text-gray-400 hover:text-white transition-colors text-xs tracking-wider cursor-pointer" style="padding-left:1rem;">— <?= htmlspecialchars($svc['title'] ?? '') ?></a>
                <?php endforeach; ?>
                <?php endif; ?>
                <?php if (!empty($navigation['show_gallery'])): ?>
                <a onclick="showHomePage();setTimeout(function(){document.getElementById('gallery').scrollIntoView({behavior:'smooth'})},50);toggleMobileMenu()" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider cursor-pointer">Gallery</a>
                <?php endif; ?>
                <?php if ($aboutConfig['show_as_page'] ?? false): ?>
                <a onclick="showSectionPage('about');toggleMobileMenu()" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider cursor-pointer">About</a>
                <?php elseif ($aboutConfig['show_on_homepage'] ?? true): ?>
                <a onclick="showHomePage();setTimeout(function(){document.getElementById('about').scrollIntoView({behavior:'smooth'})},50);toggleMobileMenu()" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider cursor-pointer">About</a>
                <?php endif; ?>
                <?php if ($testimonialsConfig['show_as_page'] ?? false): ?>
                <a onclick="showSectionPage('testimonials');toggleMobileMenu()" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider cursor-pointer">Reviews</a>
                <?php elseif ($testimonialsConfig['show_on_homepage'] ?? true): ?>
                <a onclick="showHomePage();setTimeout(function(){document.getElementById('testimonials').scrollIntoView({behavior:'smooth'})},50);toggleMobileMenu()" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider cursor-pointer">Reviews</a>
                <?php endif; ?>
                <?php if (!empty($blog_active)): ?>
                <a onclick="showHomePage();setTimeout(function(){document.getElementById('blog').scrollIntoView({behavior:'smooth'})},50);toggleMobileMenu()" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider cursor-pointer">Blog</a>
                <?php endif; ?>
                <?php if ($contactConfig['show_as_page'] ?? false): ?>
                <a onclick="showSectionPage('contact');toggleMobileMenu()" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider cursor-pointer">Contact</a>
                <?php elseif ($contactConfig['show_on_homepage'] ?? true): ?>
                <a onclick="showHomePage();setTimeout(function(){document.getElementById('contact').scrollIntoView({behavior:'smooth'})},50);toggleMobileMenu()" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider cursor-pointer">Contact</a>
                <?php endif; ?>
                <?php if (!empty($ecommerce_active)): ?>
                <a onclick="showShopPage();toggleMobileMenu()" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider cursor-pointer">Shop</a>
                <?php endif; ?>
                <?php foreach ($customPages as $cp): ?>
                <a onclick="showCustomPage('<?= htmlspecialchars($cp['slug'] ?? '') ?>');toggleMobileMenu()" class="block text-gray-300 hover:text-white transition-colors uppercase text-sm tracking-wider cursor-pointer"><?= htmlspecialchars($cp['title'] ?? '') ?></a>
                <?php endforeach; ?>
                <button onclick="openBookingModal()" class="w-full bg-primary hover:bg-red-700 text-white px-6 py-2 font-semibold transition-colors">
                    <i class="fas fa-calendar-check mr-2"></i>Book Now
                </button>
            </div>
        </div>
    </nav>
    
    <!-- Main Content Container -->
    <div id="home-content">
        <?php if ($pageStructure['show_hero']): ?>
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
                            <button onclick="openBookingModal()" class="btn-skew bg-primary hover:bg-red-700 text-white px-8 py-4 font-bold text-lg transition-all" style="box-shadow:0 0 30px rgba(220,38,38,0.4);">
                                <span><i class="fas fa-rocket mr-2"></i><?= htmlspecialchars($hero['cta_text']) ?></span>
                            </button>
                            <?php if ($pageStructure['show_gallery']): ?>
                            <a href="#gallery" class="border-2 text-white hover:bg-white/10 px-8 py-4 font-bold text-lg transition-all text-center" style="border-color: var(--accent); color: var(--accent);">
                                <i class="fas fa-images mr-2"></i>View Our Work
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if ($pageStructure['show_stats']): ?>
                    <!-- Stats Bar inside Hero -->
                    <div class="flex flex-wrap items-center gap-4 md:gap-0 pb-12">
                        <?php foreach ($stats as $i => $stat): ?>
                        <?php if ($i > 0): ?>
                        <div class="stat-divider hidden md:block mx-8"></div>
                        <?php endif; ?>
                        <div class="text-center md:text-left">
                            <div class="font-heading text-3xl md:text-4xl font-bold" style="color: var(--accent);"><?= htmlspecialchars($stat['number']) ?></div>
                            <div class="text-gray-400 text-sm uppercase tracking-wider"><?= htmlspecialchars($stat['label']) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>
        
        <?php if ($pageStructure['show_services'] && !empty($services)): ?>
        <!-- Services Section — 2-Column Staggered -->
        <section id="services" class="py-24 relative racing-stripe" style="background:#0a0a0a;">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="text-center mb-16">
                    <p class="text-sm uppercase tracking-widest mb-2" style="color:var(--accent);">What We Do</p>
                    <h2 class="font-heading text-4xl md:text-5xl font-bold text-white">Our Services</h2>
                </div>
                
                <div class="space-y-8">
                    <?php foreach ($services as $i => $service): ?>
                    <div class="service-card-new p-8 <?= $i % 2 !== 0 ? 'service-stagger-right' : '' ?>" style="max-width:85%;" onclick="showPageContent('<?= $service['slug'] ?>')">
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
        
        <?php if ($pageStructure['show_gallery']): ?>
        <!-- Gallery Section — Masonry -->
        <section id="gallery" class="py-24" style="background:#111;">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16">
                    <p class="text-sm uppercase tracking-widest mb-2" style="color:var(--accent);">Portfolio</p>
                    <h2 class="font-heading text-4xl md:text-5xl font-bold text-white">Our Work</h2>
                </div>
                
                <div class="masonry-grid">
                    <?php foreach ($gallery as $i => $item): 
                        $heights = ['h-48', 'h-64', 'h-56', 'h-72', 'h-52', 'h-60'];
                        $h = $heights[$i % count($heights)];
                    ?>
                    <div class="masonry-item">
                        <img src="<?= $item['image'] ?>" alt="<?= htmlspecialchars($item['title']) ?>" class="w-full <?= $h ?> object-cover">
                        <div class="masonry-overlay">
                            <div>
                                <h3 class="font-heading text-lg font-bold text-white mb-1"><?= htmlspecialchars($item['title']) ?></h3>
                                <p class="text-sm" style="color:var(--accent);"><?= htmlspecialchars($item['category']) ?></p>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>
        
        <?php if (($aboutConfig['show_on_homepage'] ?? true) && (!empty($about['headline'] ?? '') || !empty($about['description'] ?? ''))): ?>
        <!-- About Section — Full-Width Background Overlay -->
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
        
        <?php if (($testimonialsConfig['show_on_homepage'] ?? true) && !empty($testimonials)): ?>
        <!-- Testimonials Section — Horizontal Carousel -->
        <section id="testimonials" class="py-24" style="background:#0a0a0a;">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16">
                    <p class="text-sm uppercase tracking-widest mb-2" style="color:var(--accent);">Testimonials</p>
                    <h2 class="font-heading text-4xl md:text-5xl font-bold text-white">Customer Reviews</h2>
                </div>
                
                <div class="testimonial-carousel">
                    <div class="testimonial-track" id="testimonial-track">
                        <?php foreach ($testimonials as $testimonial): ?>
                        <div class="testimonial-slide">
                            <div class="testimonial-card-new p-8 md:p-12">
                                <div class="quote-deco">&ldquo;</div>
                                <div class="relative z-10">
                                    <div class="flex mb-4 pt-8">
                                        <?php for ($i = 0; $i < $testimonial['rating']; $i++): ?>
                                        <i class="fas fa-star text-primary mr-1"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <p class="text-xl text-gray-200 mb-8 leading-relaxed italic">"<?= htmlspecialchars($testimonial['text']) ?>"</p>
                                    <div class="flex items-center">
                                        <img src="<?= $testimonial['image'] ?>" alt="<?= htmlspecialchars($testimonial['name']) ?>" class="w-14 h-14 rounded-full mr-4 border-2" style="border-color:var(--primary);">
                                        <div>
                                            <h4 class="font-heading text-lg font-bold text-white"><?= htmlspecialchars($testimonial['name']) ?></h4>
                                            <p class="text-gray-500 text-sm"><?= htmlspecialchars($testimonial['location']) ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <button class="carousel-arrow carousel-arrow-left" onclick="moveTestimonial(-1)">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="carousel-arrow carousel-arrow-right" onclick="moveTestimonial(1)">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                    
                    <div class="flex justify-center gap-2 mt-8" id="carousel-dots">
                        <?php foreach ($testimonials as $i => $t): ?>
                        <button onclick="goToTestimonial(<?= $i ?>)" class="w-3 h-3 rounded-full transition-all <?= $i === 0 ? 'bg-primary' : 'bg-gray-600' ?>" data-dot="<?= $i ?>"></button>
                        <?php endforeach; ?>
                    </div>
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

        <?php if ($contactConfig['show_on_homepage'] ?? true): ?>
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
        <?php endif; ?>
        
        <!-- Custom Pages -->
    </div>

<?php if (!empty($ecommerce_active)): ?>
        <div id="shop-page-content" style="display:none;padding:6rem 2.5rem;background:#0a0a0a;"><div id="kf-shop"></div></div>
<?php endif; ?>

    <!-- Page Content Container (for service/custom/section pages) -->
    <div id="page-content" style="display: none;"></div>
    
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
                        <?php if (!empty($navigation['show_services'])): ?>
                        <li><a onclick="showHomePage();setTimeout(function(){document.getElementById('services').scrollIntoView({behavior:'smooth'})},50)" class="text-gray-400 hover:text-primary transition-colors cursor-pointer">Services</a></li>
                        <?php endif; ?>
                        <?php if (!empty($navigation['show_gallery'])): ?>
                        <li><a onclick="showHomePage();setTimeout(function(){document.getElementById('gallery').scrollIntoView({behavior:'smooth'})},50)" class="text-gray-400 hover:text-primary transition-colors cursor-pointer">Gallery</a></li>
                        <?php endif; ?>
                        <li><a onclick="<?= ($aboutConfig['show_as_page'] ?? false) ? "showSectionPage('about')" : "showHomePage();setTimeout(function(){document.getElementById('about').scrollIntoView({behavior:'smooth'})},50)" ?>" class="text-gray-400 hover:text-primary transition-colors cursor-pointer">About</a></li>
                        <li><a onclick="<?= ($contactConfig['show_as_page'] ?? false) ? "showSectionPage('contact')" : "showHomePage();setTimeout(function(){document.getElementById('contact').scrollIntoView({behavior:'smooth'})},50)" ?>" class="text-gray-400 hover:text-primary transition-colors cursor-pointer">Contact</a></li>
                        <?php if (!empty($ecommerce_active)): ?>
                        <li><a onclick="showShopPage()" class="text-gray-400 hover:text-primary transition-colors cursor-pointer">Shop</a></li>
                        <?php endif; ?>
                        <?php if (!empty($blog_active)): ?>
                        <li><a onclick="showBlogPage()" class="text-gray-400 hover:text-primary transition-colors cursor-pointer">Blog</a></li>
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
    
    <!-- Booking Modal -->
    <div id="booking-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 hidden">
        <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto border border-white/10" style="background:#111;">
            <div class="flex items-center justify-between p-6 border-b border-white/10">
                <h3 class="font-heading text-xl font-bold text-white">Book Your Service</h3>
                <button onclick="closeBookingModal()" class="text-gray-400 hover:text-white">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            
            <form id="booking-form" class="p-6 space-y-6">
                <div class="grid grid-cols-2 gap-6">
                    <input type="text" required placeholder="Full Name" class="input-underline">
                    <input type="tel" required placeholder="Phone" class="input-underline">
                </div>
                <input type="email" placeholder="Email" class="input-underline">
                <select required class="input-underline">
                    <option value="">Select a service...</option>
                    <?php foreach ($services as $service): ?>
                    <option value="<?= htmlspecialchars($service['title']) ?>"><?= htmlspecialchars($service['title']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="grid grid-cols-2 gap-6">
                    <input type="text" required placeholder="Vehicle Make/Model" class="input-underline">
                    <input type="number" placeholder="Year" class="input-underline">
                </div>
                <div class="grid grid-cols-2 gap-6">
                    <input type="date" required class="input-underline">
                    <select class="input-underline">
                        <option value="">Any time</option>
                        <option value="09:00">9:00 AM</option>
                        <option value="10:00">10:00 AM</option>
                        <option value="11:00">11:00 AM</option>
                        <option value="12:00">12:00 PM</option>
                        <option value="13:00">1:00 PM</option>
                        <option value="14:00">2:00 PM</option>
                        <option value="15:00">3:00 PM</option>
                        <option value="16:00">4:00 PM</option>
                        <option value="17:00">5:00 PM</option>
                    </select>
                </div>
                <textarea rows="3" placeholder="Additional details..." class="input-underline"></textarea>
                <button type="submit" class="w-full bg-primary hover:bg-red-700 text-white py-4 font-bold text-lg transition-all">
                    <i class="fas fa-calendar-check mr-2"></i>Book Appointment
                </button>
            </form>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script>
        // Structured service data for SPA pages
        var servicePagesData = <?= json_encode(array_values(array_map(function($s) {
            return [
                'slug'         => $s['slug'] ?? '',
                'title'        => $s['title'] ?? '',
                'icon'         => $s['icon'] ?? '',
                'description'  => $s['description'] ?? '',
                'features'     => is_string($s['features'] ?? '') ? explode(', ', $s['features']) : ($s['features'] ?? []),
                'page_content' => $s['page_content'] ?? []
            ];
        }, $services))) ?>;

        var customPagesData = <?= json_encode(array_values($customPages)) ?>;

        var sectionPagesData = {
            about: <?= json_encode(['name'=>$about['owner_name']??$about['name']??'','title'=>$about['title']??'','bio'=>$about['bio']??$about['description']??'','image'=>$about['image_url']??$about['image']??'','highlights'=>$about['highlights']??[]]) ?>,
            testimonials: <?= json_encode(['items'=>$testimonials??[],'heading'=>'Customer Reviews']) ?>,
            contact: <?= json_encode(['heading'=>'Contact Us','phone'=>$contact['phone']??'','email'=>$contact['email']??'','address_1'=>$contact['address_1']??'','city'=>$contact['city']??'','state'=>$contact['state']??'','zip'=>$contact['zip']??'','hours'=>$contact['hours']??'']) ?>
        };
        
        // Loading screen
        window.addEventListener('load', function() {
            setTimeout(() => {
                const loadingScreen = document.getElementById('loading-screen');
                loadingScreen.style.opacity = '0';
                setTimeout(() => {
                    loadingScreen.style.display = 'none';
                }, 500);
            }, 1000);
        });
        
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
        
        // Testimonial Carousel
        let currentSlide = 0;
        const track = document.getElementById('testimonial-track');
        const totalSlides = <?= count($testimonials) ?>;
        
        function moveTestimonial(dir) {
            currentSlide = (currentSlide + dir + totalSlides) % totalSlides;
            updateCarousel();
        }
        
        function goToTestimonial(index) {
            currentSlide = index;
            updateCarousel();
        }
        
        function updateCarousel() {
            if (track) {
                track.style.transform = `translateX(-${currentSlide * 100}%)`;
                document.querySelectorAll('#carousel-dots button').forEach((dot, i) => {
                    dot.classList.toggle('bg-primary', i === currentSlide);
                    dot.classList.toggle('bg-gray-600', i !== currentSlide);
                });
            }
        }
        
        // Auto-advance carousel every 6s
        setInterval(() => moveTestimonial(1), 6000);
        
        // Show home page
        function showHomePage() {
            document.getElementById('home-content').style.display = 'block';
            document.getElementById('page-content').style.display = 'none';
<?php if (!empty($ecommerce_active)): ?>
            document.getElementById('shop-page-content').style.display = 'none';
<?php endif; ?>
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Blog lives inline on the homepage — restore home view and scroll to it
        function showBlogPage() {
            showHomePage();
            setTimeout(function() {
                var el = document.getElementById('blog');
                if (el) el.scrollIntoView({ behavior: 'smooth' });
            }, 50);
        }

        // Show service page content — Industrial theme
        function showPageContent(pageSlug) {
            document.getElementById('home-content').style.display = 'none';
            document.getElementById('page-content').style.display = 'block';
<?php if (!empty($ecommerce_active)): ?>
            document.getElementById('shop-page-content').style.display = 'none';
<?php endif; ?>
            
            const service = servicePagesData.find(s => s.slug === pageSlug);
            if (!service) return showHomePage();
            
            const pageContent = service.page_content || {};
            const pageTitle = service.title;
            const heroText = pageContent.hero_text || pageTitle;
            const detail = pageContent.detail || `Learn more about our ${pageTitle.toLowerCase()} services and how we can help you.`;
            const services = Array.isArray(pageContent.services) ? pageContent.services : (typeof pageContent.services === 'string' && pageContent.services ? pageContent.services.split(',').map(s => s.trim()) : []);
            
            document.getElementById('page-content').innerHTML = `
                <section class="relative py-24 pt-32" style="background:#0a0a0a;">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <button onclick="showHomePage()" class="text-gray-400 hover:text-white transition-colors mb-8 inline-flex items-center text-sm uppercase tracking-wider">
                            <i class="fas fa-arrow-left mr-2"></i>Back to Home
                        </button>
                        <div class="flex items-start gap-6">
                            <div class="hex-icon flex-shrink-0" style="background:rgba(220,38,38,0.15);width:80px;height:80px;">
                                <i class="${service.icon} text-3xl text-primary"></i>
                            </div>
                            <div>
                                <p class="text-sm uppercase tracking-widest mb-2" style="color:var(--accent);">Service</p>
                                <h1 class="font-heading text-4xl md:text-5xl font-bold text-white hero-glow">${pageTitle}</h1>
                            </div>
                        </div>
                    </div>
                </section>
                <section class="py-16" style="background:#111;">
                    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                        <p class="text-lg text-gray-300 mb-10 leading-relaxed max-w-3xl">${detail}</p>
                        ${services.length > 0 ? `
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            ${services.map(s => `
                                <div class="flex items-start p-4" style="border-left:3px solid var(--primary);background:rgba(220,38,38,0.05);">
                                    <i class="fas fa-check text-primary mt-1 mr-3 text-sm"></i>
                                    <span class="text-gray-300">${s}</span>
                                </div>
                            `).join('')}
                        </div>
                        ` : ''}
                    </div>
                </section>
                <section class="py-16" style="background:var(--primary);">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-white">
                        <h2 class="font-heading text-3xl font-bold mb-6">Ready to Get Started?</h2>
                        <p class="text-xl mb-8 opacity-90">Contact us today for a consultation about your ${pageTitle.toLowerCase()} needs.</p>
                        <button onclick="openBookingModal('${pageTitle}')" class="bg-white text-primary px-8 py-4 text-lg font-bold hover:bg-gray-100 transition-colors">
                            <i class="fas fa-calendar-check mr-2"></i>Schedule Consultation
                        </button>
                    </div>
                </section>
            `;
            
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        // Show section page (about/testimonials/contact) — Dark industrial theme
        function showSectionPage(section) {
            var data = sectionPagesData[section];
            if (!data) return;
            document.getElementById('home-content').style.display = 'none';
            var el = document.getElementById('page-content');
            el.style.display = 'block';
<?php if (!empty($ecommerce_active)): ?>
            document.getElementById('shop-page-content').style.display = 'none';
<?php endif; ?>
            var html = '<div style="padding-top:68px;">' +
                '<section style="background:#0a0a0a;padding:5rem 2.5rem 4rem;border-bottom:2px solid rgba(220,38,38,0.3);">' +
                '<div style="max-width:1200px;margin:0 auto;">' +
                '<button onclick="showHomePage()" style="font-size:.75rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--primary);background:none;border:none;cursor:pointer;margin-bottom:2rem;display:flex;align-items:center;gap:.5rem;font-family:Oswald,sans-serif;"><i class="fas fa-arrow-left"></i> Back</button>';
            if (section === 'about') {
                html += '<div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.75rem;">' +
                    '<div style="width:40px;height:40px;background:rgba(220,38,38,0.15);clip-path:polygon(50% 0%,100% 25%,100% 75%,50% 100%,0% 75%,0% 25%);display:flex;align-items:center;justify-content:center;"><i class="fas fa-user" style="color:var(--primary);font-size:.8rem;"></i></div>' +
                    '<p style="font-size:.7rem;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:var(--accent);">About</p></div>' +
                    '<h1 style="font-family:Oswald,sans-serif;font-size:3rem;font-weight:700;color:#fff;text-transform:uppercase;letter-spacing:.02em;">' + (data.name||'About Us') + '</h1>' +
                    (data.title ? '<p style="font-size:.8rem;letter-spacing:.15em;text-transform:uppercase;color:var(--primary);margin-top:.5rem;">' + data.title + '</p>' : '') +
                    '</div></section>' +
                    '<section style="padding:5rem 2.5rem;background:#111;">' +
                    '<div style="max-width:1200px;margin:0 auto;display:grid;grid-template-columns:' + (data.image ? '350px 1fr' : '1fr') + ';gap:4rem;align-items:start;">' +
                    (data.image ? '<div style="position:relative;"><div style="position:absolute;top:-8px;left:-8px;right:8px;bottom:8px;border:2px solid var(--primary);clip-path:polygon(0 0,calc(100% - 20px) 0,100% 20px,100% 100%,20px 100%,0 calc(100% - 20px));z-index:0;"></div><img src="' + data.image + '" alt="" style="width:100%;aspect-ratio:3/4;object-fit:cover;position:relative;z-index:1;clip-path:polygon(0 0,calc(100% - 20px) 0,100% 20px,100% 100%,20px 100%,0 calc(100% - 20px));"></div>' : '') +
                    '<div><p style="font-size:.95rem;color:rgba(255,255,255,0.6);line-height:1.85;">' + (data.bio||'') + '</p>' +
                    (data.highlights && data.highlights.length ? '<div style="margin-top:2rem;display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">' + data.highlights.map(function(h){ return '<div style="display:flex;align-items:center;gap:.5rem;padding:.6rem;border-left:3px solid var(--primary);background:rgba(220,38,38,0.05);"><i class="fas fa-check" style="color:var(--primary);font-size:.7rem;"></i><span style="font-size:.8rem;color:rgba(255,255,255,0.7);">' + h + '</span></div>'; }).join('') + '</div>' : '') +
                    '</div></div></section>';
            } else if (section === 'testimonials') {
                html += '<div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.75rem;">' +
                    '<div style="width:40px;height:40px;background:rgba(220,38,38,0.15);clip-path:polygon(50% 0%,100% 25%,100% 75%,50% 100%,0% 75%,0% 25%);display:flex;align-items:center;justify-content:center;"><i class="fas fa-star" style="color:var(--primary);font-size:.8rem;"></i></div>' +
                    '<p style="font-size:.7rem;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:var(--accent);">Reviews</p></div>' +
                    '<h1 style="font-family:Oswald,sans-serif;font-size:3rem;font-weight:700;color:#fff;text-transform:uppercase;">Customer Reviews</h1>' +
                    '</div></section>' +
                    '<section style="padding:5rem 2.5rem;background:#111;">' +
                    '<div style="max-width:1200px;margin:0 auto;">' +
                    (data.items||[]).map(function(t){ return '<div style="padding:2rem 0;border-bottom:1px solid rgba(255,255,255,0.08);"><div style="display:flex;gap:.25rem;margin-bottom:.75rem;">' + Array(t.rating||5).fill('<i class="fas fa-star" style="color:var(--accent);font-size:.75rem;"></i>').join('') + '</div><p style="font-size:1rem;font-style:italic;color:rgba(255,255,255,0.7);line-height:1.7;margin-bottom:.75rem;">&ldquo;' + (t.text||t.quote||'') + '&rdquo;</p><div style="font-family:Oswald,sans-serif;font-size:.85rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#fff;">' + (t.name||'') + '</div>' + (t.location ? '<div style="font-size:.75rem;color:rgba(255,255,255,0.4);margin-top:.15rem;">' + t.location + '</div>' : '') + '</div>'; }).join('') +
                    '</div></section>';
            } else if (section === 'contact') {
                html += '<div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.75rem;">' +
                    '<div style="width:40px;height:40px;background:rgba(220,38,38,0.15);clip-path:polygon(50% 0%,100% 25%,100% 75%,50% 100%,0% 75%,0% 25%);display:flex;align-items:center;justify-content:center;"><i class="fas fa-envelope" style="color:var(--primary);font-size:.8rem;"></i></div>' +
                    '<p style="font-size:.7rem;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:var(--accent);">Contact</p></div>' +
                    '<h1 style="font-family:Oswald,sans-serif;font-size:3rem;font-weight:700;color:#fff;text-transform:uppercase;">' + (data.heading||'Contact Us') + '</h1>' +
                    '</div></section>' +
                    '<section style="padding:5rem 2.5rem;background:#111;">' +
                    '<div style="max-width:700px;margin:0 auto;text-align:center;">' +
                    (data.phone ? '<p style="font-family:Oswald,sans-serif;font-size:2rem;color:var(--primary);margin-bottom:.5rem;"><a href="tel:' + data.phone + '" style="color:inherit;text-decoration:none;">' + data.phone + '</a></p>' : '') +
                    (data.email ? '<p style="color:rgba(255,255,255,0.5);font-size:.9rem;margin-bottom:.5rem;"><a href="mailto:' + data.email + '" style="color:inherit;text-decoration:none;">' + data.email + '</a></p>' : '') +
                    (data.address_1 ? '<p style="color:rgba(255,255,255,0.4);font-size:.85rem;margin-bottom:.5rem;">' + data.address_1 + (data.city ? ', ' + data.city : '') + (data.state ? ', ' + data.state : '') + (data.zip ? ' ' + data.zip : '') + '</p>' : '') +
                    (data.hours ? '<p style="color:rgba(255,255,255,0.4);font-size:.85rem;margin-bottom:2rem;">' + data.hours + '</p>' : '') +
                    '<button onclick="openBookingModal()" style="font-family:Oswald,sans-serif;font-size:.9rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;padding:.75rem 2rem;background:var(--primary);color:#fff;border:none;cursor:pointer;clip-path:polygon(8px 0,100% 0,calc(100% - 8px) 100%,0 100%);">Book a Service</button>' +
                    '</div></section>';
            }
            html += '</div>';
            el.innerHTML = html;
            window.scrollTo({top:0, behavior:'smooth'});
        }

        // Show custom page — Dark industrial theme
        function showCustomPage(slug) {
            var cp = customPagesData.find(function(p){ return p.slug === slug; });
            if (!cp) return;
            document.getElementById('home-content').style.display = 'none';
            var el = document.getElementById('page-content');
            el.style.display = 'block';
<?php if (!empty($ecommerce_active)): ?>
            document.getElementById('shop-page-content').style.display = 'none';
<?php endif; ?>
            el.innerHTML = '<div style="padding-top:68px;"><section style="background:#0a0a0a;padding:5rem 2.5rem 4rem;border-bottom:2px solid rgba(220,38,38,0.3);">' +
                '<div style="max-width:1200px;margin:0 auto;">' +
                '<button onclick="showHomePage()" style="font-size:.75rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--primary);background:none;border:none;cursor:pointer;margin-bottom:2rem;display:flex;align-items:center;gap:.5rem;font-family:Oswald,sans-serif;"><i class="fas fa-arrow-left"></i> Back</button>' +
                '<h1 style="font-family:Oswald,sans-serif;font-size:3rem;font-weight:700;color:#fff;text-transform:uppercase;letter-spacing:.02em;">' + (cp.title||'') + '</h1>' +
                '</div></section>' +
                '<section style="padding:5rem 2.5rem;background:#111;">' +
                '<div style="max-width:1200px;margin:0 auto;"><div style="font-size:.95rem;color:rgba(255,255,255,0.6);line-height:1.85;" class="prose prose-invert">' + (cp.content||'') + '</div></div>' +
                '</section></div>';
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

        // Booking Modal
        function openBookingModal(service = '') {
            document.getElementById('booking-modal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            if (service) {
                document.querySelector('#booking-form select').value = service;
            }
            document.querySelector('#booking-form input[type="date"]').min = new Date().toISOString().split('T')[0];
        }
        
        function closeBookingModal() {
            document.getElementById('booking-modal').classList.add('hidden');
            document.body.style.overflow = 'auto';
            document.getElementById('booking-form').reset();
        }
        
        // Form Submissions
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
        
        // Close modal on backdrop click
        document.getElementById('booking-modal').addEventListener('click', function(e) {
            if (e.target === this) closeBookingModal();
        });
        
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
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
        primary_color: <?= json_encode($branding['primary_color'] ?? '#DC2626') ?>, 
        accent_color: <?= json_encode($branding['accent_color'] ?? '#FBBF24') ?>,
        mock_posts: <?= json_encode($mockPosts) ?>,
        mock_categories: <?= json_encode($mockCategories) ?>
    };</script>
    <?php else: ?>
    <script>window.BLOG_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#DC2626') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#FBBF24') ?> };</script>
    <?php endif; ?>
    <script src="/assets-sales/js/template-blog.js"></script>
<?php endif; ?>

<?php if (!empty($booking_active)): ?>
<script>
window.BOOKING_DATA = {
    user_id: <?= json_encode($page['user']['id'] ?? 0) ?>,
    username: <?= json_encode($page['user']['username'] ?? '') ?>,
    settings: <?= json_encode($booking_settings ?? []) ?>,
    primary_color: <?= json_encode($branding['primary_color'] ?? '#DC2626') ?>,
    accent_color: <?= json_encode($branding['accent_color'] ?? '#FBBF24') ?>
};
</script>
<?php endif; ?>

</body>
</html>
