<?php
/**
 * HVAC Luxury Full Site Template (5 Pages)
 * Premium home comfort template with Charcoal & Gold aesthetic
 * Dynamic template that renders content from database
 * Pages: Home, + 4 Service Pages
 */
require_once __DIR__ . '/../../assets/php/normalize_content.php';

// Default values
$defaults = [
    'meta' => [
        'business_name' => 'Sterling Climate Systems',
        'page_title' => 'Sterling Climate Systems - Premium HVAC Solutions',
        'description' => 'Luxury climate control solutions for discerning homeowners who demand excellence in comfort and air quality.',
        'keywords' => 'premium HVAC, luxury climate control, high-end heating cooling, air purification, smart home comfort',
        'favicon' => 'favicon.ico'
    ],
    'branding' => [
        'show_logo' => false,
        'logo_url' => '',
        'primary_color' => '#1C1C1E',
        'secondary_color' => '#D4A853',
        'accent_color' => '#D4A853',
        'nav_icon' => 'fas fa-snowflake'
    ],
    'hero' => [
        'tagline' => 'PREMIUM CLIMATE CONTROL',
        'headline' => 'Elevate Your Home Comfort to Luxury Standards',
        'subheadline' => 'Precision-engineered HVAC solutions that deliver perfect air quality and comfort for the most discerning homeowners.',
        'credentials' => [
            ['icon' => 'fas fa-award', 'text' => 'Master Certified Technicians'],
            ['icon' => 'fas fa-shield-alt', 'text' => '10-Year Warranty Protection'],
            ['icon' => 'fas fa-clock', 'text' => '24/7 Emergency Service']
        ],
        'cta_primary' => ['text' => 'Schedule Consultation', 'link' => '#contact'],
        'cta_secondary' => ['text' => 'View Our Services'],
        'email' => 'info@sterlingclimate.com'
    ],
    'services' => [
        'section_title' => 'Our Premium Services',
        'section_description' => 'Comprehensive climate control solutions designed for luxury homes and discerning clients.',
        'items' => [
            [
                'icon' => 'fas fa-thermometer-half',
                'title' => 'Precision Climate Control',
                'slug' => 'precision-climate-control',
                'description' => 'Advanced zoning systems and smart thermostats that deliver precise temperature control to every room.',
                'features' => ['Smart Zoning Technology', 'Precision Temperature Control', 'Energy Optimization', 'Remote Monitoring'],
                'page_content' => [
                    'hero_text' => 'Precision Climate Control Systems',
                    'detail' => 'Our precision climate control systems utilize cutting-edge smart zoning technology and AI-powered thermostats to deliver perfect comfort to every room of your luxury home.',
                    'services' => ['Smart Zoning Installation', 'AI Thermostat Integration', 'Room-by-Room Optimization', 'Energy Efficiency Analysis']
                ]
            ],
            [
                'icon' => 'fas fa-fire',
                'title' => 'Luxury Heating Systems',
                'slug' => 'luxury-heating',
                'description' => 'High-efficiency furnaces and boilers that provide consistent warmth while maintaining elegant silence.',
                'features' => ['Ultra-Quiet Operation', 'High-Efficiency Performance', 'Smart Heat Distribution', 'Seamless Integration'],
                'page_content' => [
                    'hero_text' => 'Luxury Heating Solutions',
                    'detail' => 'Experience unparalleled warmth with our ultra-quiet, high-efficiency heating systems designed specifically for luxury residences.',
                    'services' => ['Premium Furnace Installation', 'Boiler System Upgrades', 'Radiant Heating Solutions', 'Smart Heat Control']
                ]
            ],
            [
                'icon' => 'fas fa-wind',
                'title' => 'Air Purification & Quality',
                'slug' => 'air-purification',
                'description' => 'Medical-grade air purification systems that remove 99.97% of airborne particles for pristine indoor air quality.',
                'features' => ['HEPA Filtration', 'UV-C Sanitization', 'Humidity Control', 'Allergen Elimination'],
                'page_content' => [
                    'hero_text' => 'Advanced Air Purification',
                    'detail' => 'Breathe easier with our medical-grade air purification systems that deliver hospital-quality air throughout your home.',
                    'services' => ['HEPA System Installation', 'UV-C Sanitization', 'Humidity Control Systems', 'Air Quality Monitoring']
                ]
            ],
            [
                'icon' => 'fas fa-shield-alt',
                'title' => 'Preventive Maintenance Plans',
                'slug' => 'maintenance-plans',
                'description' => 'Comprehensive maintenance programs that keep your system running at peak efficiency year-round.',
                'features' => ['Quarterly Inspections', 'Priority Emergency Service', 'System Performance Reports', 'Extended Warranty Coverage'],
                'page_content' => [
                    'hero_text' => 'Preventive Maintenance Programs',
                    'detail' => 'Protect your investment with our comprehensive maintenance plans designed for luxury home HVAC systems.',
                    'services' => ['Quarterly System Inspections', 'Priority Emergency Response', 'Performance Optimization', 'Extended Warranty Protection']
                ]
            ]
        ]
    ],
    'about' => [
        'name' => 'Marcus Sterling',
        'title' => 'Master HVAC Technician & Founder',
        'bio' => 'With over 20 years of experience in luxury home climate systems, I founded Sterling Climate Systems to bring five-star comfort solutions to discerning homeowners.',
        'bio_full' => 'Marcus Sterling brings over two decades of specialized experience in luxury residential HVAC systems. After completing his Master Technician certification in 2003, he worked with some of the most prestigious home builders and interior designers in the country, developing expertise in integrating climate control seamlessly into high-end architectural designs. In 2015, he founded Sterling Climate Systems with a singular mission: to deliver HVAC solutions that match the sophistication and performance expectations of luxury homeowners. Marcus holds multiple certifications including NATE Master Technician, EPA Universal, and specialized training in smart home integration.',
        'image_url' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=800&h=600&fit=crop&crop=face',
        'credentials' => [
            ['icon' => 'fas fa-award', 'title' => 'NATE Master Technician', 'subtitle' => 'Highest industry certification'],
            ['icon' => 'fas fa-certificate', 'title' => 'EPA Universal Certified', 'subtitle' => 'Environmental compliance expert'],
            ['icon' => 'fas fa-graduation-cap', 'title' => 'Smart Home Integration Specialist', 'subtitle' => 'Advanced automation systems']
        ],
        'badges' => ['20+ Years Experience', 'Master Certified', 'Luxury Home Specialist', 'Smart Home Expert']
    ],
    'testimonials' => [
        'section_title' => 'Client Experiences',
        'items' => [
            ['name' => 'Robert Chen', 'text' => 'Sterling Climate Systems transformed our home comfort. The precision zoning system is incredible - every room is exactly the temperature we want, and the system is virtually silent.', 'rating' => 5, 'type' => 'Residential'],
            ['name' => 'Jennifer Williams', 'text' => 'The air purification system made a huge difference for my family\'s allergies. Marcus and his team were professional, punctual, and the quality of work exceeded our expectations.', 'rating' => 5, 'type' => 'Air Quality'],
            ['name' => 'Michael Thompson', 'text' => 'From consultation to installation, the entire process was seamless. They treated our home with respect and delivered a system that matches the luxury standard of our residence.', 'rating' => 5, 'type' => 'Installation']
        ]
    ],
    'stats' => [
        'years_experience' => 20,
        'cases_won' => 500,
        'success_rate' => 98
    ],
    'contact' => [
        'heading' => 'Schedule Your Premium Consultation',
        'subheading' => 'Experience the Sterling difference - where luxury meets precision in climate control.',
        'phone' => '(555) 123-4567',
        'email' => 'info@sterlingclimate.com',
        'hours' => 'Mon-Fri: 8AM-6PM, Sat: 9AM-4PM, Emergency: 24/7',
        'address' => ['line1' => '1234 Luxury Lane', 'line2' => 'Beverly Hills, CA 90210']
    ],
    'footer' => [
        'message' => 'Elevating home comfort to luxury standards through precision engineering and exceptional service.'
    ]
];

// Merge with provided content
// so that empty strings from prospect data are preserved (not overwritten by defaults)
$_use_defaults = !empty($page['_from_db']) ? strip_demo_defaults($defaults) : $defaults;
$content = deep_merge_replace_numeric($_use_defaults, $page ?? []);
$content = cleanup_merged_content($content);

// Extract content for easier use
$meta = $content['meta'];
$branding = $content['branding'];
$hero = $content['hero'];
$services = $content['services'];
$about = $content['about'];
$testimonials = $content['testimonials'];
$stats = $content['stats'];
$contact = $content['contact'];
$footer = $content['footer'];

// Normalize services items to ensure consistent structure
if (!empty($services['items'])) {
    $services['items'] = array_map(function($service, $index) {
        // Ensure slug exists
        if (empty($service['slug'])) {
            $service['slug'] = !empty($service['title']) ? sanitize_title($service['title']) : 'service-' . ($index + 1);
        }
        
        // Ensure icon exists
        if (empty($service['icon'])) {
            $defaultIcons = ['fas fa-snowflake', 'fas fa-thermometer-half', 'fas fa-wind', 'fas fa-fire'];
            $service['icon'] = $defaultIcons[$index % count($defaultIcons)];
        }
        
        // Ensure features is an array
        if (!empty($service['features'])) {
            if (is_string($service['features'])) {
                $service['features'] = array_map('trim', explode(',', $service['features']));
            }
        } else {
            $service['features'] = [];
        }
        
        // Ensure page_content exists
        if (empty($service['page_content'])) {
            $service['page_content'] = [
                'hero_text' => $service['title'] ?? 'Service',
                'detail' => $service['description'] ?? '',
                'services' => []
            ];
        }
        
        return $service;
    }, $services['items'], array_keys($services['items']));
}

// Resolve testimonials via the shared helper — user items first, demo items
// in builder previews, nothing on live renders.
$testimonials['items'] = template_testimonial_items($page, $defaults['testimonials']['items'] ?? []);
if (!empty($testimonials['items'])) {
    $testimonials['items'] = array_map(function($testimonial) {
        if (empty($testimonial['rating'])) {
            $testimonial['rating'] = 5;
        }
        if (empty($testimonial['type'])) {
            $testimonial['type'] = 'Client';
        }
        return $testimonial;
    }, $testimonials['items']);
}

// Normalize stats to work with both formats
if (!empty($stats) && is_array($stats)) {
    if (!isset($stats[0])) {
        // Old format: convert to new format
        $statsItems = [];
        if (!empty($stats['years_experience'])) {
            $statsItems[] = ['number' => $stats['years_experience'] . '+', 'label' => 'Years Experience', 'icon' => 'fas fa-award'];
        }
        if (!empty($stats['cases_won'])) {
            $statsItems[] = ['number' => $stats['cases_won'] . '+', 'label' => 'Systems Installed', 'icon' => 'fas fa-home'];
        }
        if (!empty($stats['success_rate'])) {
            $statsItems[] = ['number' => $stats['success_rate'] . '%', 'label' => 'Client Satisfaction', 'icon' => 'fas fa-smile'];
        }
        $stats = $statsItems;
    }
} else {
    $stats = [];
}

// Page structure configuration - extract from content if available
$aboutConfig = $content['page_structure']['about'] ?? ['show_on_homepage' => true, 'show_as_page' => false];
$testimonialsConfig = $content['page_structure']['testimonials'] ?? ['show_on_homepage' => true, 'show_as_page' => false];
$contactConfig = $content['page_structure']['contact'] ?? ['show_on_homepage' => true, 'show_as_page' => false];

$pageStructure = [
    'about' => $aboutConfig,
    'testimonials' => $testimonialsConfig,
    'contact' => $contactConfig
];

// Navigation settings
$navigation = $navigation ?? [];
$dropdownSection = $dropdownSection ?? 'services'; // 'services' or 'about'

// Custom pages
$customPages = $customPages ?? [];
// Filter to only valid custom pages with titles
$customPages = array_filter($customPages, function($p) {
    return !empty($p['title']);
});
// Limit to 5
$customPages = array_slice($customPages, 0, 5);
foreach ($customPages as &$cp) {
    if (empty($cp['slug'])) {
        $cp['slug'] = strtolower(preg_replace('/[^a-z0-9]+/', '-', trim($cp['title'])));
        $cp['slug'] = trim($cp['slug'], '-');
    }
}
unset($cp);

// Current page for navigation highlighting
$currentPage = $_GET['page'] ?? 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($meta['page_title'] ?? $meta['business_name']) ?></title>
    <meta name="description" content="<?= htmlspecialchars($meta['description'] ?? '') ?>">
    <meta name="keywords" content="<?= htmlspecialchars($meta['keywords'] ?? '') ?>">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Raleway:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: <?= htmlspecialchars($branding['primary_color']) ?>;
            --secondary: <?= htmlspecialchars($branding['secondary_color']) ?>;
            --accent: <?= htmlspecialchars($branding['accent_color']) ?>;
            --charcoal: #1C1C1E;
            --gold: #D4A853;
            --offwhite: #F5F1EB;
            --light-gray: #E8E8E8;
            --medium-gray: #666666;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Raleway', sans-serif;
            background-color: var(--charcoal);
            color: var(--offwhite);
            line-height: 1.6;
        }
        
        .font-serif { font-family: 'Playfair Display', serif; }
        
        /* Loading Screen */
        .loading {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: var(--charcoal); display: flex;
            align-items: center; justify-content: center; z-index: 9999;
        }
        .spinner {
            width: 50px; height: 50px;
            border: 3px solid rgba(212, 168, 83, 0.3);
            border-top: 3px solid var(--gold); border-radius: 50%;
            animation: spin 1s linear infinite; margin-bottom: 1rem;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .loading .text-xl { color: var(--gold); font-size: 1.25rem; font-weight: 500; }
        
        /* Navigation */
        .nav-container {
            position: fixed; top: 0; left: 0; right: 0; z-index: 1000;
            background: transparent; backdrop-filter: blur(0px);
            transition: all 0.3s ease;
        }
        .nav-container.scrolled {
            background: rgba(28, 28, 30, 0.95); backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
        }
        .nav-content {
            max-width: 1400px; margin: 0 auto; padding: 0 2rem;
            height: 80px; display: flex; align-items: center; justify-content: space-between;
        }
        .nav-brand {
            font-family: 'Playfair Display', serif; font-size: 1.5rem; font-weight: 600;
            color: var(--offwhite); text-decoration: none; letter-spacing: -0.02em;
            display: flex; align-items: center;
        }
        .nav-brand:hover { color: var(--gold); }
        .nav-links { display: flex; align-items: center; gap: 2.5rem; }
        .nav-link {
            font-family: 'Raleway', sans-serif; font-size: 0.875rem; font-weight: 500;
            text-transform: uppercase; letter-spacing: 0.08em; color: var(--offwhite);
            text-decoration: none; transition: color 0.3s ease; cursor: pointer;
        }
        .nav-link:hover { color: var(--gold); }
        .nav-cta {
            background: var(--gold); color: var(--charcoal); padding: 0.75rem 1.5rem;
            font-family: 'Raleway', sans-serif; font-size: 0.875rem; font-weight: 600;
            text-transform: uppercase; letter-spacing: 0.08em; text-decoration: none;
            transition: all 0.3s ease; cursor: pointer; border: none;
        }
        .nav-cta:hover { background: var(--offwhite); transform: translateY(-2px); }
        .mobile-menu-toggle { display: none; background: none; border: none;
            font-size: 1.5rem; color: var(--offwhite); cursor: pointer;
        }
        .mobile-menu {
            display: none; background: rgba(28, 28, 30, 0.98);
            backdrop-filter: blur(10px); border-top: 1px solid rgba(212, 168, 83, 0.2);
            padding: 1rem 2rem;
        }
        .mobile-menu.active { display: block; }
        .mobile-menu-link {
            display: block; padding: 0.75rem 0; font-family: 'Raleway', sans-serif;
            font-size: 0.875rem; font-weight: 500; text-transform: uppercase;
            letter-spacing: 0.08em; color: var(--offwhite); text-decoration: none;
        }
        .mobile-menu-link:hover { color: var(--gold); }
        
        /* Dropdown Navigation */
        .nav-dropdown { position: relative; }
        .nav-dropdown-menu {
            position: absolute; top: 100%; left: 0; background: rgba(28, 28, 30, 0.98);
            backdrop-filter: blur(10px); border: 1px solid rgba(212, 168, 83, 0.2);
            border-radius: 8px; padding: 1rem 0; min-width: 200px;
            opacity: 0; visibility: hidden; transform: translateY(-10px);
            transition: all 0.3s ease; margin-top: 0.5rem;
        }
        .nav-dropdown.open .nav-dropdown-menu { opacity: 1; visibility: visible; transform: translateY(0); }
        .nav-dropdown-item {
            display: block; padding: 0.75rem 1.5rem; font-family: 'Raleway', sans-serif;
            font-size: 0.875rem; font-weight: 500; color: var(--offwhite);
            text-decoration: none; transition: all 0.3s ease;
        }
        .nav-dropdown-item:hover { background: rgba(212, 168, 83, 0.1); color: var(--gold); }
        
        /* HERO — Full-Width Cinematic Banner */
        .hero {
            min-height: 100vh; position: relative; display: flex;
            align-items: center; justify-content: center; overflow: hidden;
        }
        .hero-bg {
            position: absolute; inset: 0; z-index: 0;
        }
        .hero-bg img {
            width: 100%; height: 100%; object-fit: cover;
        }
        .hero-bg::after {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(180deg, rgba(28,28,30,0.7) 0%, rgba(28,28,30,0.85) 60%, var(--charcoal) 100%);
        }
        .hero-content {
            position: relative; z-index: 2; text-align: center;
            max-width: 900px; padding: 2rem;
        }
        .hero-tagline {
            display: inline-block; font-family: 'Raleway', sans-serif;
            font-size: 0.8rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.2em; color: var(--gold);
            background: rgba(212, 168, 83, 0.1); border: 1px solid rgba(212, 168, 83, 0.3);
            padding: 0.5rem 1.5rem; border-radius: 30px; margin-bottom: 2rem;
        }
        .hero-headline {
            font-family: 'Playfair Display', serif; font-size: 4.5rem;
            font-weight: 700; line-height: 1.08; color: var(--offwhite);
            margin-bottom: 1.5rem; letter-spacing: -0.02em;
        }
        .hero-subheadline {
            font-family: 'Raleway', sans-serif; font-size: 1.2rem;
            line-height: 1.8; color: var(--offwhite); opacity: 0.85;
            margin: 0 auto 2.5rem; max-width: 650px;
        }
        .hero-credentials {
            display: flex; flex-wrap: wrap; justify-content: center;
            gap: 1rem; margin-bottom: 3rem;
        }
        .hero-credential {
            display: flex; align-items: center; gap: 0.6rem;
            font-family: 'Raleway', sans-serif; font-size: 0.85rem;
            color: var(--offwhite); opacity: 0.8;
            background: rgba(255,255,255,0.06); border: 1px solid rgba(212,168,83,0.25);
            padding: 0.6rem 1.2rem; border-radius: 6px;
        }
        .hero-credential i { color: var(--gold); font-size: 0.9rem; }
        .hero-cta { display: flex; gap: 1.5rem; justify-content: center; flex-wrap: wrap; }
        .btn-primary {
            background: var(--gold); color: var(--charcoal);
            padding: 1.1rem 2.5rem; font-family: 'Raleway', sans-serif;
            font-size: 0.875rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.1em; text-decoration: none; border: none;
            cursor: pointer; transition: all 0.3s ease;
        }
        .btn-primary:hover { background: var(--offwhite); transform: translateY(-3px); box-shadow: 0 8px 25px rgba(212,168,83,0.3); }
        .btn-secondary {
            background: transparent; color: var(--offwhite);
            padding: 1.1rem 2.5rem; font-family: 'Raleway', sans-serif;
            font-size: 0.875rem; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.1em; text-decoration: none;
            border: 2px solid rgba(212,168,83,0.5); cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-secondary:hover { background: var(--gold); color: var(--charcoal); border-color: var(--gold); }
        .hero-scroll {
            position: absolute; bottom: 2rem; left: 50%; transform: translateX(-50%);
            z-index: 3; color: var(--gold); font-size: 1.5rem;
            animation: scrollBounce 2s ease-in-out infinite; cursor: pointer;
        }
        @keyframes scrollBounce {
            0%, 100% { transform: translateX(-50%) translateY(0); }
            50% { transform: translateX(-50%) translateY(10px); }
        }
        
        /* SERVICES — Tabbed Panel */
        .services {
            padding: 7rem 0; background: var(--offwhite); color: var(--charcoal);
        }
        .services-container {
            max-width: 1400px; margin: 0 auto; padding: 0 2rem;
        }
        .services-header {
            text-align: center; margin-bottom: 4rem;
        }
        .services-title {
            font-family: 'Playfair Display', serif; font-size: 3rem; font-weight: 600;
            color: var(--charcoal); margin-bottom: 1rem; letter-spacing: -0.02em;
        }
        .services-description {
            font-family: 'Raleway', sans-serif; font-size: 1.125rem; line-height: 1.7;
            color: var(--charcoal); opacity: 0.8; max-width: 600px; margin: 0 auto;
        }
        
        /* Tabbed Services Layout */
        .services-tabs {
            display: grid; grid-template-columns: 300px 1fr; gap: 0; min-height: 420px;
            border: 1px solid var(--light-gray); border-radius: 12px; overflow: hidden;
            box-shadow: 0 8px 40px rgba(28,28,30,0.08);
        }
        .services-tab-list {
            background: var(--charcoal); padding: 0; list-style: none;
            display: flex; flex-direction: column;
        }
        .services-tab-btn {
            display: flex; align-items: center; gap: 1rem;
            padding: 1.5rem 2rem; background: transparent; border: none;
            font-family: 'Raleway', sans-serif; font-size: 0.95rem; font-weight: 500;
            color: rgba(245,241,235,0.6); cursor: pointer;
            transition: all 0.3s ease; text-align: left;
            border-left: 4px solid transparent; width: 100%;
        }
        .services-tab-btn:hover { color: var(--offwhite); background: rgba(212,168,83,0.08); }
        .services-tab-btn.active {
            color: var(--gold); border-left-color: var(--gold);
            background: rgba(212,168,83,0.1); font-weight: 700;
        }
        .services-tab-btn i { font-size: 1.2rem; width: 24px; text-align: center; }
        .services-tab-panels { background: var(--offwhite); position: relative; }
        .services-tab-panel {
            display: none; padding: 3rem;
            animation: fadePanel 0.4s ease;
        }
        .services-tab-panel.active { display: block; }
        @keyframes fadePanel { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .svc-panel-icon {
            width: 70px; height: 70px; background: rgba(212,168,83,0.1);
            border-radius: 12px; display: flex; align-items: center; justify-content: center;
            margin-bottom: 1.5rem;
        }
        .svc-panel-icon i { font-size: 1.8rem; color: var(--gold); }
        .svc-panel-title {
            font-family: 'Playfair Display', serif; font-size: 2rem;
            font-weight: 600; color: var(--charcoal); margin-bottom: 1rem;
        }
        .svc-panel-desc {
            font-family: 'Raleway', sans-serif; font-size: 1.05rem;
            line-height: 1.7; color: var(--charcoal); opacity: 0.75; margin-bottom: 2rem;
        }
        .svc-panel-features {
            display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;
        }
        .svc-panel-feature {
            display: flex; align-items: center; gap: 0.6rem;
            font-family: 'Raleway', sans-serif; font-size: 0.9rem;
            color: var(--charcoal); padding: 0.6rem 1rem;
            background: rgba(212,168,83,0.06); border-radius: 8px;
        }
        .svc-panel-feature::before {
            content: '✓'; color: var(--gold); font-weight: 700; font-size: 0.85rem;
        }
        
        /* ABOUT — Overlapping Editorial Layout */
        .about { padding: 7rem 0; background: var(--charcoal); position: relative; overflow: visible; }
        .about-container {
            max-width: 1400px; margin: 0 auto; padding: 0 2rem;
            display: grid; grid-template-columns: 1fr 1.2fr; gap: 5rem; align-items: start;
        }
        .about-image-container { position: relative; }
        .about-image-container::before {
            content: ''; position: absolute; top: 20px; left: 20px;
            width: 100%; height: 100%; border: 2px solid var(--gold); z-index: 0;
        }
        .about-image {
            position: relative; z-index: 1; width: 100%; height: 550px;
            object-fit: cover; display: block;
        }
        .about-content h2 {
            font-family: 'Playfair Display', serif; font-size: 2.8rem;
            font-weight: 600; color: var(--offwhite); margin-bottom: 1.5rem;
        }
        .about-bio {
            font-family: 'Raleway', sans-serif; font-size: 1.1rem;
            line-height: 1.8; color: var(--offwhite); opacity: 0.8; margin-bottom: 1.5rem;
        }
        .about-bio-full { display: none; }
        .about-credentials { margin-top: 2rem; }
        .about-credential {
            display: flex; align-items: center; gap: 1.5rem;
            padding: 1.2rem 0; border-bottom: 1px solid rgba(212,168,83,0.15);
        }
        .about-credential:last-child { border-bottom: none; }
        .about-credential-icon {
            width: 48px; height: 48px; background: rgba(212,168,83,0.1);
            border-radius: 10px; display: flex; align-items: center;
            justify-content: center; flex-shrink: 0;
        }
        .about-credential-icon i { color: var(--gold); font-size: 1.1rem; }
        .about-credential-content h4 {
            font-family: 'Raleway', sans-serif; font-size: 1rem;
            font-weight: 600; color: var(--offwhite); margin-bottom: 0.2rem;
        }
        .about-credential-content p {
            font-family: 'Raleway', sans-serif; font-size: 0.85rem;
            color: var(--offwhite); opacity: 0.6;
        }
        .about-badges { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 2rem; }
        .about-badge {
            background: rgba(212,168,83,0.08); color: var(--gold);
            padding: 0.4rem 1rem; font-family: 'Raleway', sans-serif;
            font-size: 0.8rem; font-weight: 600; border-radius: 4px;
            border: 1px solid rgba(212,168,83,0.2); text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .bio-toggle {
            font-family: 'Raleway', sans-serif; font-size: 0.85rem; font-weight: 600;
            text-transform: uppercase; letter-spacing: 0.08em;
            color: var(--gold); cursor: pointer; text-decoration: none;
            display: inline-flex; align-items: center; gap: 0.5rem; margin-top: 1rem;
        }
        
        /* STATS — Photo-Backed Parallax Section */
        .stats {
            padding: 5rem 0; position: relative; overflow: hidden;
        }
        .stats-bg {
            position: absolute; inset: 0; z-index: 0;
        }
        .stats-bg img { width: 100%; height: 100%; object-fit: cover; }
        .stats-bg::after {
            content: ''; position: absolute; inset: 0;
            background: rgba(28,28,30,0.88);
        }
        .stats-container {
            max-width: 1200px; margin: 0 auto; padding: 0 2rem;
            display: grid; grid-template-columns: repeat(3, 1fr);
            gap: 3rem; text-align: center; position: relative; z-index: 1;
        }
        .stat-item { padding: 1rem 0; border-top: 3px solid var(--gold); }
        .stat-number {
            font-family: 'Playfair Display', serif; font-size: 4rem;
            font-weight: 700; color: var(--gold); margin-bottom: 0.5rem;
        }
        .stat-label {
            font-family: 'Raleway', sans-serif; font-size: 0.85rem;
            font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em;
            color: var(--offwhite); opacity: 0.7;
        }
        
        /* TESTIMONIALS — Single Rotating Spotlight */
        .testimonials { padding: 7rem 0; background: var(--offwhite); color: var(--charcoal); }
        .testimonials-container { max-width: 900px; margin: 0 auto; padding: 0 2rem; text-align: center; }
        .testimonials-header { margin-bottom: 3rem; }
        .testimonials-title {
            font-family: 'Playfair Display', serif; font-size: 3rem;
            font-weight: 600; color: var(--charcoal); margin-bottom: 1rem;
        }
        .testimonial-carousel { position: relative; min-height: 280px; }
        .testimonial-slide {
            display: none; animation: fadeSlide 0.5s ease;
        }
        .testimonial-slide.active { display: block; }
        @keyframes fadeSlide { from { opacity: 0; } to { opacity: 1; } }
        .testimonial-quote-mark {
            font-family: 'Playfair Display', serif; font-size: 6rem;
            color: var(--gold); opacity: 0.25; line-height: 1; margin-bottom: -1.5rem;
        }
        .testimonial-text {
            font-family: 'Playfair Display', serif; font-size: 1.5rem;
            font-style: italic; line-height: 1.6; color: var(--charcoal);
            margin-bottom: 2rem; max-width: 700px; margin-left: auto; margin-right: auto;
        }
        .testimonial-rating {
            display: flex; justify-content: center; gap: 0.3rem; margin-bottom: 1rem;
        }
        .testimonial-rating i { color: var(--gold); font-size: 1rem; }
        .testimonial-author {
            font-family: 'Raleway', sans-serif; font-size: 0.9rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.1em; color: var(--charcoal);
        }
        .testimonial-type {
            font-family: 'Raleway', sans-serif; font-size: 0.8rem; font-weight: 500;
            color: var(--medium-gray); margin-top: 0.25rem;
        }
        .testimonial-nav {
            display: flex; justify-content: center; align-items: center;
            gap: 2rem; margin-top: 2.5rem;
        }
        .testimonial-nav-btn {
            width: 48px; height: 48px; border-radius: 50%;
            background: var(--charcoal); border: none; color: var(--offwhite);
            font-size: 1rem; cursor: pointer; transition: all 0.3s ease;
            display: flex; align-items: center; justify-content: center;
        }
        .testimonial-nav-btn:hover { background: var(--gold); color: var(--charcoal); }
        .testimonial-dots { display: flex; gap: 0.5rem; }
        .testimonial-dot {
            width: 10px; height: 10px; border-radius: 50%;
            background: var(--light-gray); border: none; cursor: pointer;
            transition: all 0.3s ease;
        }
        .testimonial-dot.active { background: var(--gold); transform: scale(1.3); }
        
        /* CONTACT — Centered Card on Dark Background */
        .contact { padding: 7rem 0; background: var(--charcoal); }
        .contact-card {
            max-width: 950px; margin: 0 auto; background: var(--offwhite);
            border-radius: 12px; overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            border-top: 4px solid var(--gold);
        }
        .contact-card-header { padding: 3rem 3rem 0; text-align: center; }
        .contact-card-header h2 {
            font-family: 'Playfair Display', serif; font-size: 2.5rem;
            font-weight: 600; color: var(--charcoal); margin-bottom: 0.75rem;
        }
        .contact-card-header p {
            font-family: 'Raleway', sans-serif; font-size: 1.05rem;
            line-height: 1.6; color: var(--charcoal); opacity: 0.7; max-width: 600px;
            margin: 0 auto;
        }
        .contact-card-body {
            display: grid; grid-template-columns: 1fr 1.3fr;
            gap: 3rem; padding: 3rem;
        }
        .contact-details { display: flex; flex-direction: column; gap: 1.5rem; }
        .contact-detail { display: flex; align-items: start; gap: 1rem; }
        .contact-detail-icon {
            width: 44px; height: 44px; background: rgba(212,168,83,0.1);
            border-radius: 10px; display: flex; align-items: center;
            justify-content: center; flex-shrink: 0;
        }
        .contact-detail-icon i { color: var(--gold); font-size: 1.1rem; }
        .contact-detail-content h4 {
            font-family: 'Raleway', sans-serif; font-size: 0.95rem;
            font-weight: 700; color: var(--charcoal); margin-bottom: 0.2rem;
        }
        .contact-detail-content p {
            font-family: 'Raleway', sans-serif; font-size: 0.9rem;
            color: var(--charcoal); opacity: 0.7; margin-bottom: 0;
        }
        .contact-detail-content a {
            color: var(--charcoal); opacity: 0.7; text-decoration: none;
        }
        .contact-detail-content a:hover { opacity: 1; color: var(--gold); }
        .contact-form { }
        .contact-form h3 {
            font-family: 'Playfair Display', serif; font-size: 1.5rem;
            font-weight: 600; color: var(--charcoal); margin-bottom: 1.5rem;
        }
        .form-row {
            display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;
        }
        .form-group { margin-bottom: 1.5rem; text-align: left; }
        .form-group.full { grid-column: 1 / -1; }
        .form-label {
            display: block; font-family: 'Raleway', sans-serif;
            font-size: 0.8rem; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.08em; color: var(--charcoal); opacity: 0.6;
            margin-bottom: 0.4rem;
        }
        .form-input {
            width: 100%; padding: 0.9rem 0; background: transparent;
            border: none; border-bottom: 1px solid rgba(28,28,30,0.2);
            font-family: 'Raleway', sans-serif; font-size: 1rem;
            color: var(--charcoal); outline: none; transition: border-color 0.3s ease;
        }
        .form-input:focus { border-bottom-color: var(--gold); }
        .form-input::placeholder { color: rgba(28,28,30,0.35); }
        textarea.form-input { min-height: 100px; resize: vertical; }
        .form-submit {
            background: var(--charcoal); color: var(--offwhite);
            padding: 1rem 2rem; font-family: 'Raleway', sans-serif;
            font-size: 0.875rem; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.08em; border: none; cursor: pointer;
            transition: all 0.3s ease; width: 100%;
        }
        .form-submit:hover { background: var(--gold); color: var(--charcoal); transform: translateY(-2px); }
        
        /* FOOTER — Minimal 2-Row Strip */
        .footer { background: var(--charcoal); border-top: 1px solid rgba(212,168,83,0.15); padding: 3rem 0 2rem; }
        .footer-inner {
            max-width: 1400px; margin: 0 auto; padding: 0 2rem; text-align: center;
        }
        .footer-brand-name {
            font-family: 'Playfair Display', serif; font-size: 1.5rem;
            font-weight: 600; color: var(--offwhite); margin-bottom: 0.5rem;
        }
        .footer-message {
            font-family: 'Raleway', sans-serif; font-size: 0.9rem;
            color: var(--offwhite); opacity: 0.5; max-width: 500px;
            margin: 0 auto 1.5rem; line-height: 1.6;
        }
        .footer-divider { width: 60px; height: 1px; background: var(--gold); margin: 0 auto 1.5rem; }
        .footer-bottom-text {
            font-family: 'Raleway', sans-serif; font-size: 0.75rem;
            color: var(--offwhite); opacity: 0.35;
        }
        .footer-bottom-text a { color: var(--offwhite); opacity: 0.5; text-decoration: none; }
        .footer-bottom-text a:hover { opacity: 0.8; color: var(--gold); }
        
        /* Modal */
        .modal-overlay {
            display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(28, 28, 30, 0.95); z-index: 2000;
            align-items: center; justify-content: center; padding: 2rem;
        }
        .modal-overlay.active { display: flex; }
        .modal {
            background: var(--offwhite); max-width: 700px; width: 100%;
            max-height: 90vh; overflow-y: auto; border-radius: 16px; position: relative;
        }
        .modal-header {
            background: var(--charcoal); color: var(--offwhite); padding: 2rem;
            border-radius: 16px 16px 0 0; position: relative;
        }
        .modal-header h2 {
            font-family: 'Playfair Display', serif; font-size: 1.75rem; font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .modal-header p {
            font-family: 'Raleway', sans-serif; font-size: 0.9rem; opacity: 0.8;
        }
        .modal-close {
            position: absolute; top: 1.5rem; right: 1.5rem; background: none;
            border: none; color: var(--offwhite); font-size: 1.5rem;
            cursor: pointer; opacity: 0.8; transition: opacity 0.3s ease;
        }
        .modal-close:hover { opacity: 1; }
        .modal-body { padding: 2rem; }
        .modal-form { display: grid; gap: 1.5rem; }
        .modal-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .modal-form-group { display: flex; flex-direction: column; }
        .modal-form-label {
            font-family: 'Raleway', sans-serif; font-size: 0.75rem; font-weight: 600;
            text-transform: uppercase; letter-spacing: 0.08em; color: var(--charcoal);
            margin-bottom: 0.5rem;
        }
        .modal-form-input {
            padding: 0.875rem; border: 1px solid rgba(28, 28, 30, 0.2);
            font-family: 'Raleway', sans-serif; font-size: 1rem; color: var(--charcoal);
            outline: none; transition: border-color 0.3s ease; border-radius: 6px;
        }
        .modal-form-input:focus { border-color: var(--gold); }
        .modal-form-select {
            padding: 0.875rem; border: 1px solid rgba(28, 28, 30, 0.2);
            font-family: 'Raleway', sans-serif; font-size: 1rem; color: var(--charcoal);
            outline: none; cursor: pointer; border-radius: 6px; background: white;
        }
        .modal-submit {
            background: var(--charcoal); color: var(--offwhite); padding: 1rem 2rem;
            font-family: 'Raleway', sans-serif; font-size: 0.875rem; font-weight: 600;
            text-transform: uppercase; letter-spacing: 0.08em; border: none;
            cursor: pointer; transition: all 0.3s ease; border-radius: 6px;
        }
        .modal-submit:hover { background: var(--gold); color: var(--charcoal); }
        .modal-cancel {
            background: transparent; color: var(--charcoal); padding: 1rem 2rem;
            font-family: 'Raleway', sans-serif; font-size: 0.875rem; font-weight: 600;
            text-transform: uppercase; letter-spacing: 0.08em;
            border: 2px solid var(--charcoal); cursor: pointer;
            transition: all 0.3s ease; border-radius: 6px;
        }
        .modal-cancel:hover { background: var(--charcoal); color: var(--offwhite); }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .hero-headline { font-size: 3rem; }
            .services-tabs { grid-template-columns: 1fr; }
            .services-tab-list { flex-direction: row; overflow-x: auto; }
            .services-tab-btn { border-left: none; border-bottom: 3px solid transparent; white-space: nowrap; padding: 1rem 1.5rem; }
            .services-tab-btn.active { border-left: none; border-bottom-color: var(--gold); }
            .about-container { grid-template-columns: 1fr; gap: 3rem; }
            .contact-card-body { grid-template-columns: 1fr; }
            .stats-container { grid-template-columns: repeat(3, 1fr); gap: 2rem; }
        }
        
        @media (max-width: 768px) {
            .nav-links { display: none; }
            .mobile-menu-toggle { display: block; }
            .hero-headline { font-size: 2.2rem; }
            .hero-subheadline { font-size: 1rem; }
            .hero-credential { font-size: 0.75rem; padding: 0.5rem 0.8rem; }
            .services-title, .about-content h2, .testimonials-title,
            .contact-card-header h2 { font-size: 2rem; }
            .svc-panel-features { grid-template-columns: 1fr; }
            .stats-container { grid-template-columns: 1fr; gap: 1.5rem; }
            .testimonial-text { font-size: 1.15rem; }
            .form-row { grid-template-columns: 1fr; }
            .modal-form-row { grid-template-columns: 1fr; }
            .modal-actions { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <!-- Loading Screen -->
    <div id="loading-screen" class="loading">
        <div class="text-center">
            <div class="spinner"></div>
            <p class="text-xl">Loading...</p>
        </div>
    </div>

    <!-- Booking Modal -->
    <div id="booking-modal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h2><?= htmlspecialchars($booking_settings['form_title'] ?? 'Schedule Your Consultation') ?></h2>
                <p><?= htmlspecialchars($booking_settings['form_subtitle'] ?? 'Get expert climate control solutions tailored to your home') ?></p>
                <button class="modal-close" onclick="closeBookingModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="booking-form" class="modal-form">
                    <div class="modal-form-row">
                        <div class="modal-form-group">
                            <label class="modal-form-label">First Name *</label>
                            <input type="text" name="firstName" required class="modal-form-input" placeholder="Your first name">
                        </div>
                        <div class="modal-form-group">
                            <label class="modal-form-label">Last Name *</label>
                            <input type="text" name="lastName" required class="modal-form-input" placeholder="Your last name">
                        </div>
                    </div>
                    <div class="modal-form-row">
                        <div class="modal-form-group">
                            <label class="modal-form-label">Email *</label>
                            <input type="email" name="email" required class="modal-form-input" placeholder="your@email.com">
                        </div>
                        <div class="modal-form-group">
                            <label class="modal-form-label">Phone *</label>
                            <input type="tel" name="phone" required class="modal-form-input" placeholder="Your phone number">
                        </div>
                    </div>
                    <div class="modal-form-group">
                        <label class="modal-form-label">Service Type *</label>
                        <select name="service_type" required class="modal-form-select">
                            <option value="">Select a service</option>
                            <?php if (!empty($booking_settings['services_json'])): ?>
                                <?php foreach ($booking_settings['services_json'] as $service): ?>
                                <option value="<?= htmlspecialchars($service) ?>"><?= htmlspecialchars($service) ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <?php foreach ($services['items'] as $service): ?>
                                <option value="<?= htmlspecialchars($service['title']) ?>"><?= htmlspecialchars($service['title']) ?></option>
                                <?php endforeach; ?>
                                <option value="Consultation">Consultation</option>
                            <?php endif; ?>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="modal-form-row">
                        <div class="modal-form-group">
                            <label class="modal-form-label">Preferred Date *</label>
                            <input type="date" name="preferred_date" required class="modal-form-input">
                        </div>
                        <div class="modal-form-group">
                            <label class="modal-form-label">Preferred Time *</label>
                            <select name="preferred_time" required class="modal-form-select">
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
                    <div class="modal-form-group">
                        <label class="modal-form-label">Preferred Consultation Method</label>
                        <div class="modal-form-options">
                            <?php 
                            $consultationTypes = $booking_settings['consultation_types_json'] ?? [];
                            if (empty($consultationTypes)) {
                                $consultationTypes = [
                                    ['value' => 'in-person', 'title' => 'In-Home Assessment', 'subtitle' => 'We visit your property'],
                                    ['value' => 'video', 'title' => 'Video Call', 'subtitle' => 'Zoom or similar platform'],
                                    ['value' => 'phone', 'title' => 'Phone Call', 'subtitle' => 'Traditional consultation']
                                ];
                            }
                            foreach ($consultationTypes as $type): 
                            ?>
                            <label class="modal-form-option">
                                <input type="radio" name="consultationType" value="<?= htmlspecialchars($type['value']) ?>">
                                <div class="modal-form-option-content">
                                    <span class="modal-form-option-title"><?= htmlspecialchars($type['title']) ?></span>
                                    <span class="modal-form-option-subtitle"><?= htmlspecialchars($type['subtitle']) ?></span>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="modal-form-group">
                        <label class="modal-form-label">Message</label>
                        <textarea name="notes" class="modal-form-input modal-form-textarea" placeholder="Tell us about your climate control needs..."></textarea>
                    </div>
                    <div class="modal-privacy">
                        <i class="fas fa-shield-alt"></i>
                        <div class="modal-privacy-content">
                            <p><strong>Your Privacy is Protected</strong> - All information shared is confidential and will only be used to provide you with the best climate control solutions.</p>
                        </div>
                    </div>
                    <div class="modal-actions">
                        <button type="submit" class="modal-submit">
                            <i class="fas fa-calendar-check mr-2"></i>Schedule Consultation
                        </button>
                        <button type="button" onclick="closeBookingModal()" class="modal-cancel">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div id="main-content" style="display: none;">
        <!-- Navigation -->
        <nav class="nav-container" id="navigation">
            <div class="nav-content">
                <div class="nav-brand" onclick="showHomePage()">
                    <?php if ($branding['show_logo'] && !empty($branding['logo_url'])): ?>
                    <img src="<?= htmlspecialchars($branding['logo_url']) ?>" alt="<?= htmlspecialchars($meta['business_name']) ?>" style="height: 40px;">
                    <?php else: ?>
                    <i class="<?= htmlspecialchars($branding['nav_icon']) ?> mr-2"></i>
                    <?php endif; ?>
                    <?= htmlspecialchars($meta['business_name']) ?>
                </div>
                <div class="nav-links">
                    <a onclick="showHomePage()" class="nav-link">Home</a>
                    
                    <?php if ($dropdownSection === 'services'): ?>
                    <div class="nav-dropdown">
                        <a class="nav-link" onclick="toggleNavDropdown(this.closest('.nav-dropdown')); return false;">Services <i class="fas fa-chevron-down" style="font-size: 0.5rem; margin-left: 0.25rem;"></i></a>
                        <div class="nav-dropdown-menu">
                            <?php foreach ($services['items'] as $service): ?>
                            <a class="nav-dropdown-item" onclick="closeNavDropdowns(); showPageContent('<?= htmlspecialchars($service['slug']) ?>'); return false;"><?= htmlspecialchars($service['title']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php if ($aboutConfig['show_on_homepage'] || $aboutConfig['show_as_page']): ?>
                    <a onclick="<?= $aboutConfig['show_as_page'] ? "showSectionPage('about')" : "showHomePage(); setTimeout(() => document.getElementById('about')?.scrollIntoView({behavior:'smooth'}), 100)" ?>; return false;" class="nav-link">About</a>
                    <?php endif; ?>
                    <?php else: ?>
                    <a onclick="showHomePage(); setTimeout(() => document.getElementById('services')?.scrollIntoView({behavior:'smooth'}), 100); return false;" class="nav-link">Services</a>
                    <?php if ($aboutConfig['show_on_homepage'] || $aboutConfig['show_as_page']): ?>
                    <div class="nav-dropdown">
                        <a class="nav-link" onclick="toggleNavDropdown(this.closest('.nav-dropdown')); return false;">About <i class="fas fa-chevron-down" style="font-size: 0.5rem; margin-left: 0.25rem;"></i></a>
                        <div class="nav-dropdown-menu">
                            <a class="nav-dropdown-item" onclick="closeNavDropdowns(); <?= $aboutConfig['show_as_page'] ? "showSectionPage('about')" : "showHomePage(); setTimeout(() => document.getElementById('about')?.scrollIntoView({behavior:'smooth'}), 100)" ?>; return false;">Our Story</a>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php if ($testimonialsConfig['show_on_homepage'] || $testimonialsConfig['show_as_page']): ?>
                    <a onclick="<?= $testimonialsConfig['show_as_page'] ? "showSectionPage('testimonials')" : "showHomePage(); setTimeout(() => document.getElementById('testimonials')?.scrollIntoView({behavior:'smooth'}), 100)" ?>; return false;" class="nav-link">Testimonials</a>
                    <?php endif; ?>
                    <?php if ($contactConfig['show_on_homepage'] || $contactConfig['show_as_page']): ?>
                    <a onclick="<?= $contactConfig['show_as_page'] ? "showSectionPage('contact')" : "showHomePage(); setTimeout(() => document.getElementById('contact')?.scrollIntoView({behavior:'smooth'}), 100)" ?>; return false;" class="nav-link">Contact</a>
                    <?php endif; ?>
                    <?php if (!empty($ecommerce_active)): ?>
                    <a onclick="showShopPage(); return false;" class="nav-link">Shop</a>
                    <?php endif; ?>
                    <?php if (!empty($blog_active)): ?>
                    <a onclick="showBlogPage(); return false;" class="nav-link">Blog</a>
                    <?php endif; ?>
                    <button onclick="openBookingModal()" class="nav-cta">Consultation</button>
                </div>
                <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
            <div id="mobile-menu" class="mobile-menu">
                <a onclick="showHomePage(); toggleMobileMenu(); return false;" class="mobile-menu-link">Home</a>
                <a onclick="showHomePage(); toggleMobileMenu(); setTimeout(() => document.getElementById('services')?.scrollIntoView({behavior:'smooth'}), 100); return false;" class="mobile-menu-link">Services</a>
                <?php foreach ($services['items'] as $service): ?>
                <a onclick="showPageContent('<?= htmlspecialchars($service['slug']) ?>'); toggleMobileMenu(); return false;" class="mobile-menu-link" style="padding-left: 2rem; font-size: 0.75rem; opacity: 0.7;"><?= htmlspecialchars($service['title']) ?></a>
                <?php endforeach; ?>
                <?php if ($aboutConfig['show_on_homepage'] || $aboutConfig['show_as_page']): ?>
                <a onclick="<?= $aboutConfig['show_as_page'] ? "showSectionPage('about'); toggleMobileMenu()" : "showHomePage(); toggleMobileMenu(); setTimeout(() => document.getElementById('about')?.scrollIntoView({behavior:'smooth'}), 100)" ?>; return false;" class="mobile-menu-link">About</a>
                <?php endif; ?>
                <?php if ($testimonialsConfig['show_on_homepage'] || $testimonialsConfig['show_as_page']): ?>
                <a onclick="<?= $testimonialsConfig['show_as_page'] ? "showSectionPage('testimonials'); toggleMobileMenu()" : "showHomePage(); toggleMobileMenu(); setTimeout(() => document.getElementById('testimonials')?.scrollIntoView({behavior:'smooth'}), 100)" ?>; return false;" class="mobile-menu-link">Testimonials</a>
                <?php endif; ?>
                <?php if ($contactConfig['show_on_homepage'] || $contactConfig['show_as_page']): ?>
                <a onclick="<?= $contactConfig['show_as_page'] ? "showSectionPage('contact'); toggleMobileMenu()" : "showHomePage(); toggleMobileMenu(); setTimeout(() => document.getElementById('contact')?.scrollIntoView({behavior:'smooth'}), 100)" ?>; return false;" class="mobile-menu-link">Contact</a>
                <?php endif; ?>
                <?php if (!empty($ecommerce_active)): ?>
                <a onclick="showShopPage(); toggleMobileMenu(); return false;" class="mobile-menu-link">Shop</a>
                <?php endif; ?>
                <?php if (!empty($blog_active)): ?>
                <a onclick="showBlogPage(); toggleMobileMenu(); return false;" class="mobile-menu-link">Blog</a>
                <?php endif; ?>
                <button onclick="openBookingModal(); toggleMobileMenu()" class="nav-cta" style="margin-top: 1rem;">Consultation</button>
            </div>
        </nav>

        <!-- Main Home Content -->
        <div id="home-content">
            <!-- HERO — Full-Width Cinematic Banner -->
            <section class="hero" id="hero">
                <div class="hero-bg">
                    <img src="https://images.unsplash.com/photo-1631545806609-05fba8da4cdf?w=1600&h=1000&fit=crop" alt="Luxury Home Interior">
                </div>
                <div class="hero-content">
                    <?php if (!empty($hero['tagline'])): ?>
                    <div class="hero-tagline"><?= htmlspecialchars($hero['tagline']) ?></div>
                    <?php endif; ?>
                    <h1 class="hero-headline"><?= htmlspecialchars($hero['headline']) ?></h1>
                    <p class="hero-subheadline"><?= htmlspecialchars($hero['subheadline']) ?></p>
                    
                    <?php 
                    $validCredentials = array_filter($hero['credentials'] ?? [], function($c) {
                        return is_array($c) && !empty($c['text']);
                    });
                    if (!empty($validCredentials)): 
                    ?>
                    <div class="hero-credentials">
                        <?php foreach ($validCredentials as $cred): ?>
                        <div class="hero-credential">
                            <i class="<?= htmlspecialchars($cred['icon']) ?>"></i>
                            <span><?= htmlspecialchars($cred['text']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="hero-cta">
                        <?php if (!empty($hero['cta_primary']['text'])): ?>
                        <button onclick="openBookingModal()" class="btn-primary">
                            <?= htmlspecialchars($hero['cta_primary']['text']) ?>
                        </button>
                        <?php endif; ?>
                        <?php if (!empty($hero['cta_secondary']['text'])): ?>
                        <a href="#services" onclick="event.preventDefault(); document.getElementById('services')?.scrollIntoView({behavior:'smooth'});" class="btn-secondary">
                            <?= htmlspecialchars($hero['cta_secondary']['text']) ?>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="hero-scroll" onclick="document.getElementById('services')?.scrollIntoView({behavior:'smooth'})">
                    <i class="fas fa-chevron-down"></i>
                </div>
            </section>

            <!-- SERVICES — Tabbed Panel -->
            <?php if (!empty($services['items'])): ?>
            <section id="services" class="services">
                <div class="services-container">
                    <div class="services-header">
                        <h2 class="services-title"><?= htmlspecialchars($services['section_title'] ?? 'Our Premium Services') ?></h2>
                        <p class="services-description"><?= htmlspecialchars($services['section_description'] ?? 'Comprehensive climate control solutions designed for luxury homes.') ?></p>
                    </div>
                    <div class="services-tabs">
                        <div class="services-tab-list">
                            <?php foreach ($services['items'] as $idx => $service): ?>
                            <button class="services-tab-btn<?= $idx === 0 ? ' active' : '' ?>" onclick="switchServiceTab(<?= $idx ?>)">
                                <i class="<?= htmlspecialchars($service['icon']) ?>"></i>
                                <span><?= htmlspecialchars($service['title']) ?></span>
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <div class="services-tab-panels">
                            <?php foreach ($services['items'] as $idx => $service): ?>
                            <div class="services-tab-panel<?= $idx === 0 ? ' active' : '' ?>" data-panel="<?= $idx ?>">
                                <div class="svc-panel-icon">
                                    <i class="<?= htmlspecialchars($service['icon']) ?>"></i>
                                </div>
                                <h3 class="svc-panel-title"><?= htmlspecialchars($service['title']) ?></h3>
                                <p class="svc-panel-desc"><?= htmlspecialchars($service['description']) ?></p>
                                <?php if (!empty($service['features'])): ?>
                                <div class="svc-panel-features">
                                    <?php foreach ($service['features'] as $feature): ?>
                                    <span class="svc-panel-feature"><?= htmlspecialchars($feature) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <!-- ABOUT — Overlapping Editorial Layout -->
            <?php if (($aboutConfig['show_on_homepage'] ?? true) && (!empty($about['bio'] ?? '') || !empty($about['name'] ?? ''))): ?>
            <section id="about" class="about">
                <div class="about-container">
                    <div class="about-image-container">
                        <img src="<?= htmlspecialchars($about['image_url'] ?? 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=800&h=600&fit=crop') ?>" alt="<?= htmlspecialchars($about['name'] ?? 'About') ?>" class="about-image">
                    </div>
                    <div class="about-content">
                        <h2>About <?= htmlspecialchars($about['name'] ?? 'Us') ?></h2>
                        <p class="about-bio" id="bio-preview"><?= htmlspecialchars($about['bio'] ?? '') ?></p>
                        <?php if (!empty($about['bio_full'])): ?>
                        <p class="about-bio-full" id="bio-full"><?= htmlspecialchars($about['bio_full']) ?></p>
                        <a href="#" onclick="toggleBio(); return false;" class="bio-toggle">
                            <span id="bio-toggle-text">Read Full Bio</span>
                            <i id="bio-toggle-icon" class="fas fa-chevron-down"></i>
                        </a>
                        <?php endif; ?>
                        
                        <?php if (!empty($about['credentials'])): ?>
                        <div class="about-credentials">
                            <?php foreach ($about['credentials'] as $cred): ?>
                            <div class="about-credential">
                                <div class="about-credential-icon">
                                    <i class="<?= htmlspecialchars($cred['icon']) ?>"></i>
                                </div>
                                <div class="about-credential-content">
                                    <h4><?= htmlspecialchars($cred['title']) ?></h4>
                                    <p><?= htmlspecialchars($cred['subtitle']) ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($about['badges'])): ?>
                        <div class="about-badges">
                            <?php foreach ($about['badges'] as $badge): ?>
                            <span class="about-badge"><?= htmlspecialchars($badge) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <!-- STATS — Photo-Backed Parallax -->
            <?php if (!empty($stats)): ?>
            <section class="stats">
                <div class="stats-bg">
                    <img src="https://images.unsplash.com/photo-1631679706909-1844bbd07221?w=1600&h=600&fit=crop" alt="" loading="lazy">
                </div>
                <div class="stats-container">
                    <?php foreach ($stats as $stat): ?>
                    <div class="stat-item">
                        <div class="stat-number"><?= htmlspecialchars($stat['number']) ?></div>
                        <div class="stat-label"><?= htmlspecialchars($stat['label']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- TESTIMONIALS — Single Rotating Spotlight -->
            <?php 
            $validTestimonials = array_values(array_filter($testimonials['items'] ?? [], function($t) {
                return is_array($t) && !empty($t['name']) && !empty($t['text']);
            }));
            if (!empty($validTestimonials) && ($testimonialsConfig['show_on_homepage'] ?? true)): 
            ?>
            <section id="testimonials" class="testimonials">
                <div class="testimonials-container">
                    <div class="testimonials-header">
                        <h2 class="testimonials-title"><?= htmlspecialchars($testimonials['section_title'] ?? 'Client Experiences') ?></h2>
                    </div>
                    <div class="testimonial-carousel" id="testimonial-carousel">
                        <?php foreach ($validTestimonials as $tIdx => $testimonial): ?>
                        <div class="testimonial-slide<?= $tIdx === 0 ? ' active' : '' ?>" data-slide="<?= $tIdx ?>">
                            <div class="testimonial-quote-mark">&ldquo;</div>
                            <div class="testimonial-text"><?= htmlspecialchars($testimonial['text']) ?></div>
                            <div class="testimonial-rating">
                                <?php for ($i = 0; $i < ($testimonial['rating'] ?? 5); $i++): ?>
                                <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <div class="testimonial-author"><?= htmlspecialchars($testimonial['name']) ?></div>
                            <?php if (!empty($testimonial['type'])): ?>
                            <div class="testimonial-type"><?= htmlspecialchars($testimonial['type']) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($validTestimonials) > 1): ?>
                    <div class="testimonial-nav">
                        <button class="testimonial-nav-btn" onclick="changeTestimonial(-1)"><i class="fas fa-arrow-left"></i></button>
                        <div class="testimonial-dots">
                            <?php foreach ($validTestimonials as $tIdx => $t): ?>
                            <button class="testimonial-dot<?= $tIdx === 0 ? ' active' : '' ?>" onclick="goToTestimonial(<?= $tIdx ?>)"></button>
                            <?php endforeach; ?>
                        </div>
                        <button class="testimonial-nav-btn" onclick="changeTestimonial(1)"><i class="fas fa-arrow-right"></i></button>
                    </div>
                    <?php endif; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- CONTACT — Centered Card on Dark Background -->
            <?php if ($contactConfig['show_on_homepage'] ?? true): ?>
            <section id="contact" class="contact">
                <div class="contact-card">
                    <div class="contact-card-header">
                        <h2><?= htmlspecialchars($contact['heading'] ?? 'Schedule Your Consultation') ?></h2>
                        <p><?= htmlspecialchars($contact['subheading'] ?? 'Experience the Sterling difference') ?></p>
                    </div>
                    <div class="contact-card-body">
                        <div class="contact-details">
                            <?php if (!empty($contact['phone'])): ?>
                            <div class="contact-detail">
                                <div class="contact-detail-icon"><i class="fas fa-phone"></i></div>
                                <div class="contact-detail-content">
                                    <h4>Phone</h4>
                                    <p><a href="tel:<?= htmlspecialchars($contact['phone']) ?>"><?= htmlspecialchars($contact['phone']) ?></a></p>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($contact['email'])): ?>
                            <div class="contact-detail">
                                <div class="contact-detail-icon"><i class="fas fa-envelope"></i></div>
                                <div class="contact-detail-content">
                                    <h4>Email</h4>
                                    <p><a href="mailto:<?= htmlspecialchars($contact['email']) ?>"><?= htmlspecialchars($contact['email']) ?></a></p>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($contact['address']['line1'])): ?>
                            <div class="contact-detail">
                                <div class="contact-detail-icon"><i class="fas fa-map-marker-alt"></i></div>
                                <div class="contact-detail-content">
                                    <h4>Address</h4>
                                    <p><?= htmlspecialchars($contact['address']['line1']) ?><br><?= htmlspecialchars($contact['address']['line2'] ?? '') ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($contact['hours'])): ?>
                            <div class="contact-detail">
                                <div class="contact-detail-icon"><i class="fas fa-clock"></i></div>
                                <div class="contact-detail-content">
                                    <h4>Hours</h4>
                                    <p><?= htmlspecialchars($contact['hours']) ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="contact-form">
                            <h3>Get In Touch</h3>
                            <form onsubmit="event.preventDefault(); alert('Thank you! We will contact you soon.');">
                                <div class="form-group">
                                    <label class="form-label">Name</label>
                                    <input type="text" class="form-input" placeholder="Your name" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-input" placeholder="your@email.com" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" class="form-input" placeholder="Your phone number">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Message</label>
                                    <textarea class="form-input" rows="4" placeholder="Tell us about your climate control needs..."></textarea>
                                </div>
                                <button type="submit" class="form-submit">
                                    <i class="fas fa-paper-plane mr-2"></i>Send Message
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
            <?php endif; ?>
        </div>

        <!-- Service Pages Container -->
        <div id="page-content" style="display: none;"></div>

        <?php if (!empty($ecommerce_active)): ?>
        <!-- Shop Page Container -->
        <div id="shop-page-content" style="display: none;">
            <div style="padding-top: 80px;">
                <div id="kf-shop"></div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($blog_active)): ?>
        <!-- Blog Page Container -->
        <div id="blog-page-content" style="display: none;">
            <div style="padding-top: 80px;">
                <div id="kf-blog"></div>
            </div>
        </div>
        <?php endif; ?>

        <!-- FOOTER — Minimal 2-Row Strip -->
        <footer class="footer">
            <div class="footer-inner">
                <div class="footer-brand-name"><?= htmlspecialchars($meta['business_name']) ?></div>
                <p class="footer-message"><?= htmlspecialchars($footer['message'] ?? 'Elevating home comfort to luxury standards through precision engineering and exceptional service.') ?></p>
                <div class="footer-divider"></div>
                <p class="footer-bottom-text">&copy; <?= date('Y') ?> <?= htmlspecialchars($meta['business_name']) ?>. All rights reserved. &nbsp;|&nbsp; Powered by <a href="https://kfdigitals.com" target="_blank">KF Digitals</a></p>
            </div>
        </footer>
    </div>

    <!-- JavaScript -->
    <script>
        // Service pages data
        const servicePages = <?= json_encode(array_map(function($s) {
            return [
                'slug' => $s['slug'],
                'title' => $s['title'],
                'icon' => $s['icon'],
                'page_content' => $s['page_content'] ?? []
            ];
        }, $services['items'] ?? [])) ?>;

        // Section data
        const sectionData = {
            about: <?= json_encode($about) ?>,
            testimonials: <?= json_encode($testimonials) ?>,
            contact: <?= json_encode($contact) ?>
        };

        // Custom pages data
        const customPages = <?= json_encode(array_values($customPages)) ?>;

        const pageStructure = {
            about: <?= json_encode($aboutConfig ?? ['show_on_homepage' => true, 'show_as_page' => false]) ?>,
            testimonials: <?= json_encode($testimonialsConfig ?? ['show_on_homepage' => true, 'show_as_page' => false]) ?>,
            contact: <?= json_encode($contactConfig ?? ['show_on_homepage' => true, 'show_as_page' => false]) ?>
        };
        
        // Loading screen
        let hasShownMainContent = false;
        function revealMainContent() {
            if (hasShownMainContent) return;
            const loadingScreen = document.getElementById('loading-screen');
            const mainContent = document.getElementById('main-content');
            if (!loadingScreen || !mainContent) return;
            loadingScreen.style.display = 'none';
            mainContent.style.display = 'block';
            hasShownMainContent = true;
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(revealMainContent, 500);
        });
        
        if (document.readyState !== 'loading') {
            setTimeout(revealMainContent, 500);
        }
        setTimeout(revealMainContent, 5000);
        
        // Navigation scroll effect
        window.addEventListener('scroll', function() {
            const nav = document.getElementById('navigation');
            if (nav) {
                nav.classList.toggle('scrolled', window.scrollY > 50);
            }
        });
        
        function toggleMobileMenu() {
            const mobileMenu = document.getElementById('mobile-menu');
            if (mobileMenu) mobileMenu.classList.toggle('active');
        }
        
        function toggleNavDropdown(el) {
            const isOpen = el.classList.contains('open');
            closeNavDropdowns();
            if (!isOpen) el.classList.add('open');
        }
        
        function closeNavDropdowns() {
            document.querySelectorAll('.nav-dropdown.open').forEach(dd => dd.classList.remove('open'));
        }
        
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.nav-container') && !e.target.closest('.mobile-menu-toggle')) {
                const mobileMenu = document.getElementById('mobile-menu');
                if (mobileMenu) mobileMenu.classList.remove('active');
            }
            if (!e.target.closest('.nav-dropdown')) {
                closeNavDropdowns();
            }
        });
        
        function showHomePage() {
            document.getElementById('home-content').style.display = 'block';
            document.getElementById('page-content').style.display = 'none';
            const shopEl = document.getElementById('shop-page-content');
            if (shopEl) shopEl.style.display = 'none';
            const blogEl = document.getElementById('blog-page-content');
            if (blogEl) blogEl.style.display = 'none';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        function showShopPage() {
            document.getElementById('home-content').style.display = 'none';
            document.getElementById('page-content').style.display = 'none';
            const shopEl = document.getElementById('shop-page-content');
            if (shopEl) shopEl.style.display = 'block';
            const blogEl = document.getElementById('blog-page-content');
            if (blogEl) blogEl.style.display = 'none';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        function showBlogPage() {
            document.getElementById('home-content').style.display = 'none';
            document.getElementById('page-content').style.display = 'none';
            const shopEl = document.getElementById('shop-page-content');
            if (shopEl) shopEl.style.display = 'none';
            const blogEl = document.getElementById('blog-page-content');
            if (blogEl) blogEl.style.display = 'block';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        // Service Tab Switching
        function switchServiceTab(index) {
            document.querySelectorAll('.services-tab-btn').forEach((btn, i) => {
                btn.classList.toggle('active', i === index);
            });
            document.querySelectorAll('.services-tab-panel').forEach((panel, i) => {
                panel.classList.toggle('active', i === index);
            });
        }
        
        // Testimonial Carousel
        let currentTestimonial = 0;
        let testimonialTimer = null;
        const totalTestimonials = document.querySelectorAll('.testimonial-slide').length;

        function goToTestimonial(index) {
            currentTestimonial = index;
            document.querySelectorAll('.testimonial-slide').forEach((s, i) => s.classList.toggle('active', i === index));
            document.querySelectorAll('.testimonial-dot').forEach((d, i) => d.classList.toggle('active', i === index));
            resetTestimonialTimer();
        }

        function changeTestimonial(dir) {
            let next = (currentTestimonial + dir + totalTestimonials) % totalTestimonials;
            goToTestimonial(next);
        }

        function resetTestimonialTimer() {
            if (testimonialTimer) clearInterval(testimonialTimer);
            if (totalTestimonials > 1) {
                testimonialTimer = setInterval(() => changeTestimonial(1), 6000);
            }
        }
        resetTestimonialTimer();
        
        // Modal functions
        function openBookingModal() {
            document.getElementById('booking-modal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeBookingModal() {
            document.getElementById('booking-modal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        // Bio toggle
        function toggleBio() {
            const preview = document.getElementById('bio-preview');
            const full = document.getElementById('bio-full');
            const text = document.getElementById('bio-toggle-text');
            const icon = document.getElementById('bio-toggle-icon');
            
            if (full.style.display === 'none' || !full.style.display) {
                preview.style.display = 'none';
                full.style.display = 'block';
                text.textContent = 'Show Less';
                icon.classList.replace('fa-chevron-down', 'fa-chevron-up');
            } else {
                preview.style.display = 'block';
                full.style.display = 'none';
                text.textContent = 'Read Full Bio';
                icon.classList.replace('fa-chevron-up', 'fa-chevron-down');
            }
        }
        
        // Show service page
        function showPageContent(pageSlug) {
            document.getElementById('home-content').style.display = 'none';
            document.getElementById('page-content').style.display = 'block';
            const shopEl = document.getElementById('shop-page-content');
            if (shopEl) shopEl.style.display = 'none';
            const blogEl = document.getElementById('blog-page-content');
            if (blogEl) blogEl.style.display = 'none';
            
            const service = servicePages.find(s => s.slug === pageSlug);
            if (!service) return showHomePage();
            
            const pageContent = service.page_content || {};
            const pageTitle = service.title;
            const heroText = pageContent.hero_text || pageTitle;
            const detail = pageContent.detail || `Learn more about our ${pageTitle.toLowerCase()} services.`;
            const services = Array.isArray(pageContent.services) ? pageContent.services : [];
            
            document.getElementById('page-content').innerHTML = `
                <section style="padding-top: 100px; min-height: 60vh; background: linear-gradient(135deg, var(--charcoal) 0%, #2a2a2c 100%); display: flex; align-items: center; justify-content: center; text-align: center;">
                    <div style="max-width: 800px; padding: 4rem 2rem;">
                        <div style="width: 80px; height: 80px; background: rgba(212, 168, 83, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 2rem;">
                            <i class="${service.icon}" style="font-size: 2rem; color: var(--gold);"></i>
                        </div>
                        <h1 style="font-family: 'Playfair Display', serif; font-size: 3rem; color: var(--offwhite); margin-bottom: 1rem;">${pageTitle}</h1>
                        <p style="font-family: 'Raleway', sans-serif; font-size: 1.25rem; color: var(--offwhite); opacity: 0.8;">${heroText}</p>
                    </div>
                </section>
                <section style="padding: 4rem 2rem; background: var(--offwhite);">
                    <div style="max-width: 800px; margin: 0 auto; text-align: center;">
                        <h2 style="font-family: 'Playfair Display', serif; font-size: 2rem; color: var(--charcoal); margin-bottom: 1.5rem;">Our ${pageTitle} Services</h2>
                        <p style="font-family: 'Raleway', sans-serif; font-size: 1.1rem; color: var(--charcoal); opacity: 0.8; margin-bottom: 2rem;">${detail}</p>
                        ${services.length > 0 ? `
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; text-align: left;">
                            ${services.map(s => `
                                <div style="display: flex; align-items: center; gap: 0.75rem; padding: 1rem; background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                                    <i class="fas fa-check" style="color: var(--gold);"></i>
                                    <span style="font-family: 'Raleway', sans-serif; color: var(--charcoal);">${s}</span>
                                </div>
                            `).join('')}
                        </div>
                        ` : ''}
                    </div>
                </section>
                <section style="padding: 4rem 2rem; background: var(--charcoal); text-align: center;">
                    <h2 style="font-family: 'Playfair Display', serif; font-size: 2rem; color: var(--offwhite); margin-bottom: 1.5rem;">Ready to Get Started?</h2>
                    <button onclick="openBookingModal()" class="btn-primary">Schedule Consultation</button>
                </section>
                <section style="padding: 2rem; background: var(--offwhite); text-align: center;">
                    <a onclick="showHomePage()" style="color: var(--charcoal); text-decoration: none; cursor: pointer; font-family: 'Raleway', sans-serif;">
                        <i class="fas fa-arrow-left" style="margin-right: 0.5rem;"></i>Back to Home
                    </a>
                </section>
            `;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        // Show section page
        function showSectionPage(section) {
            document.getElementById('home-content').style.display = 'none';
            document.getElementById('page-content').style.display = 'block';
            const shopEl = document.getElementById('shop-page-content');
            if (shopEl) shopEl.style.display = 'none';
            const blogEl = document.getElementById('blog-page-content');
            if (blogEl) blogEl.style.display = 'none';

            let html = '';

            if (section === 'about') {
                const a = sectionData.about;
                html = `
                    <section style="padding-top: 100px; min-height: 60vh; background: linear-gradient(135deg, var(--charcoal) 0%, #2a2a2c 100%); display: flex; align-items: center; justify-content: center; text-align: center;">
                        <div style="max-width: 800px; padding: 4rem 2rem;">
                            <div style="width: 80px; height: 80px; background: rgba(212, 168, 83, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 2rem;">
                                <i class="fas fa-user" style="font-size: 2rem; color: var(--gold);"></i>
                            </div>
                            <h1 style="font-family: 'Playfair Display', serif; font-size: 3rem; color: var(--offwhite); margin-bottom: 1rem;">About ${a.name || 'Us'}</h1>
                            <p style="font-family: 'Raleway', sans-serif; font-size: 1.25rem; color: var(--offwhite); opacity: 0.8;">${a.title || ''}</p>
                        </div>
                    </section>
                    <section style="padding: 4rem 2rem; background: var(--offwhite);">
                        <div style="max-width: 1000px; margin: 0 auto;">
                            <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 4rem; align-items: start;">
                                <div>
                                    <img src="${a.image_url || ''}" alt="${a.name || ''}" style="width: 100%; height: 400px; object-fit: cover; border-radius: 8px;">
                                </div>
                                <div>
                                    <h2 style="font-family: 'Playfair Display', serif; font-size: 2rem; color: var(--charcoal); margin-bottom: 1.5rem;">Meet ${a.name || 'Our Team'}</h2>
                                    <p style="font-family: 'Raleway', sans-serif; font-size: 1.1rem; line-height: 1.7; color: var(--charcoal); opacity: 0.8;">${a.bio_full || a.bio || ''}</p>
                                    ${a.credentials ? `<div style="margin-top: 2rem;">${a.credentials.map(c => `
                                        <div style="display: flex; align-items: center; gap: 1rem; padding: 1rem 0; border-bottom: 1px solid rgba(212,168,83,0.15);">
                                            <div style="width: 48px; height: 48px; background: rgba(212,168,83,0.1); border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                                <i class="${c.icon}" style="color: var(--gold); font-size: 1.1rem;"></i>
                                            </div>
                                            <div>
                                                <h4 style="font-family: 'Raleway', sans-serif; font-size: 1rem; font-weight: 600; color: var(--charcoal); margin-bottom: 0.2rem;">${c.title}</h4>
                                                <p style="font-family: 'Raleway', sans-serif; font-size: 0.85rem; color: var(--charcoal); opacity: 0.6;">${c.subtitle}</p>
                                            </div>
                                        </div>
                                    `).join('')}</div>` : ''}
                                </div>
                            </div>
                        </div>
                    </section>`;
            } else if (section === 'testimonials') {
                const t = sectionData.testimonials;
                html = `
                    <section style="padding-top: 100px; min-height: 60vh; background: linear-gradient(135deg, var(--charcoal) 0%, #2a2a2c 100%); display: flex; align-items: center; justify-content: center; text-align: center;">
                        <div style="max-width: 800px; padding: 4rem 2rem;">
                            <h1 style="font-family: 'Playfair Display', serif; font-size: 3rem; color: var(--offwhite); margin-bottom: 1rem;">${t.section_title || 'Client Experiences'}</h1>
                        </div>
                    </section>
                    <section style="padding: 4rem 2rem; background: var(--offwhite);">
                        <div style="max-width: 900px; margin: 0 auto; text-align: center;">
                            ${(t.items || []).map(item => `
                                <div style="margin-bottom: 3rem; padding: 2rem; background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                                    <div style="font-family: 'Playfair Display', serif; font-size: 1.5rem; font-style: italic; color: var(--charcoal); margin-bottom: 1rem;">${item.text}</div>
                                    <div style="color: var(--gold); margin-bottom: 0.5rem;">${'<i class="fas fa-star"></i>'.repeat(item.rating || 5)}</div>
                                    <div style="font-family: 'Raleway', sans-serif; font-size: 0.9rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--charcoal);">${item.name}</div>
                                    ${item.type ? `<div style="font-family: 'Raleway', sans-serif; font-size: 0.8rem; color: var(--medium-gray); margin-top: 0.25rem;">${item.type}</div>` : ''}
                                </div>
                            `).join('')}
                        </div>
                    </section>`;
            } else if (section === 'contact') {
                const c = sectionData.contact;
                html = `
                    <section style="padding-top: 100px; min-height: 60vh; background: linear-gradient(135deg, var(--charcoal) 0%, #2a2a2c 100%); display: flex; align-items: center; justify-content: center; text-align: center;">
                        <div style="max-width: 800px; padding: 4rem 2rem;">
                            <h1 style="font-family: 'Playfair Display', serif; font-size: 3rem; color: var(--offwhite); margin-bottom: 1rem;">${c.heading || 'Contact Us'}</h1>
                            <p style="font-family: 'Raleway', sans-serif; font-size: 1.25rem; color: var(--offwhite); opacity: 0.8;">${c.subheading || ''}</p>
                        </div>
                    </section>
                    <section style="padding: 4rem 2rem; background: var(--offwhite);">
                        <div style="max-width: 950px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.1); border-top: 4px solid var(--gold);">
                            <div style="padding: 3rem; display: grid; grid-template-columns: 1fr 1.3fr; gap: 3rem;">
                                <div>
                                    <h2 style="font-family: 'Playfair Display', serif; font-size: 2rem; color: var(--charcoal); margin-bottom: 1.5rem;">${c.heading || 'Contact Us'}</h2>
                                    <p style="font-family: 'Raleway', sans-serif; font-size: 1.05rem; color: var(--charcoal); opacity: 0.7; margin-bottom: 2rem;">${c.subheading || ''}</p>
                                    ${c.phone ? `<div style="display: flex; align-items: start; gap: 1rem; margin-bottom: 1.5rem;"><div style="width: 44px; height: 44px; background: rgba(212,168,83,0.1); border-radius: 10px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-phone" style="color: var(--gold);"></i></div><div><h4 style="font-family: 'Raleway', sans-serif; font-size: 0.95rem; color: var(--charcoal);">Phone</h4><p><a href="tel:${c.phone}" style="color: var(--charcoal); text-decoration: none;">${c.phone}</a></p></div></div>` : ''}
                                    ${c.email ? `<div style="display: flex; align-items: start; gap: 1rem; margin-bottom: 1.5rem;"><div style="width: 44px; height: 44px; background: rgba(212,168,83,0.1); border-radius: 10px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-envelope" style="color: var(--gold);"></i></div><div><h4 style="font-family: 'Raleway', sans-serif; font-size: 0.95rem; color: var(--charcoal);">Email</h4><p><a href="mailto:${c.email}" style="color: var(--charcoal); text-decoration: none;">${c.email}</a></p></div></div>` : ''}
                                    ${c.address ? `<div style="display: flex; align-items: start; gap: 1rem; margin-bottom: 1.5rem;"><div style="width: 44px; height: 44px; background: rgba(212,168,83,0.1); border-radius: 10px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-map-marker-alt" style="color: var(--gold);"></i></div><div><h4 style="font-family: 'Raleway', sans-serif; font-size: 0.95rem; color: var(--charcoal);">Address</h4><p style="font-family: 'Raleway', sans-serif; color: var(--charcoal);">${c.address.line1}<br>${c.address.line2 || ''}</p></div></div>` : ''}
                                    ${c.hours ? `<div style="display: flex; align-items: start; gap: 1rem; margin-bottom: 1.5rem;"><div style="width: 44px; height: 44px; background: rgba(212,168,83,0.1); border-radius: 10px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-clock" style="color: var(--gold);"></i></div><div><h4 style="font-family: 'Raleway', sans-serif; font-size: 0.95rem; color: var(--charcoal);">Hours</h4><p style="font-family: 'Raleway', sans-serif; color: var(--charcoal);">${c.hours}</p></div></div>` : ''}
                                </div>
                                <div>
                                    <h3 style="font-family: 'Playfair Display', serif; font-size: 1.5rem; color: var(--charcoal); margin-bottom: 1.5rem;">Get In Touch</h3>
                                    <form onsubmit="event.preventDefault(); alert('Thank you! We will contact you soon.');">
                                        <div style="margin-bottom: 1rem;"><label style="font-family: 'Raleway', sans-serif; font-size: 0.875rem; font-weight: 600; color: var(--charcoal); display: block; margin-bottom: 0.5rem;">Name</label><input type="text" style="width: 100%; padding: 0.75rem; border: 1px solid var(--light-gray); border-radius: 6px; font-family: 'Raleway', sans-serif;" placeholder="Your name" required></div>
                                        <div style="margin-bottom: 1rem;"><label style="font-family: 'Raleway', sans-serif; font-size: 0.875rem; font-weight: 600; color: var(--charcoal); display: block; margin-bottom: 0.5rem;">Email</label><input type="email" style="width: 100%; padding: 0.75rem; border: 1px solid var(--light-gray); border-radius: 6px; font-family: 'Raleway', sans-serif;" placeholder="your@email.com" required></div>
                                        <div style="margin-bottom: 1rem;"><label style="font-family: 'Raleway', sans-serif; font-size: 0.875rem; font-weight: 600; color: var(--charcoal); display: block; margin-bottom: 0.5rem;">Phone</label><input type="tel" style="width: 100%; padding: 0.75rem; border: 1px solid var(--light-gray); border-radius: 6px; font-family: 'Raleway', sans-serif;" placeholder="Your phone number"></div>
                                        <div style="margin-bottom: 1.5rem;"><label style="font-family: 'Raleway', sans-serif; font-size: 0.875rem; font-weight: 600; color: var(--charcoal); display: block; margin-bottom: 0.5rem;">Message</label><textarea style="width: 100%; padding: 0.75rem; border: 1px solid var(--light-gray); border-radius: 6px; font-family: 'Raleway', sans-serif;" rows="4" placeholder="Tell us about your climate control needs..."></textarea></div>
                                        <button type="submit" style="background: var(--gold); color: var(--charcoal); padding: 1rem 2rem; font-family: 'Raleway', sans-serif; font-size: 0.875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; border: none; border-radius: 6px; cursor: pointer;"><i class="fas fa-paper-plane" style="margin-right: 0.5rem;"></i>Send Message</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </section>`;
            }

            html += `
                <section style="padding: 2rem; background: var(--offwhite); text-align: center;">
                    <a onclick="showHomePage()" style="color: var(--charcoal); text-decoration: none; cursor: pointer; font-family: 'Raleway', sans-serif;">
                        <i class="fas fa-arrow-left" style="margin-right: 0.5rem;"></i>Back to Home
                    </a>
                </section>`;

            document.getElementById('page-content').innerHTML = html;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Show custom page
        function showCustomPage(slug) {
            const page = customPages.find(p => p.slug === slug);
            if (!page) return;

            document.getElementById('home-content').style.display = 'none';
            document.getElementById('page-content').style.display = 'block';
            const shopEl = document.getElementById('shop-page-content');
            if (shopEl) shopEl.style.display = 'none';
            const blogEl = document.getElementById('blog-page-content');
            if (blogEl) blogEl.style.display = 'none';

            const layout = page.layout || 'text-columns';
            let contentHtml = '';

            // Render content based on layout
            if (layout === 'text-columns') {
                contentHtml = `<div style="padding: 4rem 2rem; background: var(--offwhite);"><div style="max-width: 1000px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 3rem;"><div style="font-family: 'Raleway', sans-serif; font-size: 1.125rem; line-height: 1.7; color: var(--charcoal); opacity: 0.8;">${page.content || ''}</div></div></div>`;
            } else if (layout === 'text-rows') {
                contentHtml = `<div style="padding: 4rem 2rem; background: var(--offwhite);"><div style="max-width: 800px; margin: 0 auto; font-family: 'Raleway', sans-serif; font-size: 1.125rem; line-height: 1.7; color: var(--charcoal); opacity: 0.8;">${page.content || ''}</div></div>`;
            } else if (layout === 'bullet-points') {
                const lines = (page.content || '').split('\n').filter(l => l.trim());
                contentHtml = `<div style="padding: 4rem 2rem; background: var(--offwhite);"><div style="max-width: 800px; margin: 0 auto;"><ul style="list-style: none; padding: 0;">${lines.map(line => `<li style="margin-bottom: 1.5rem; display: flex; align-items: start;"><i class="fas fa-check" style="color: var(--gold); margin-right: 1rem; margin-top: 0.25rem;"></i><span style="font-family: 'Raleway', sans-serif; font-size: 1.125rem; line-height: 1.7; color: var(--charcoal); opacity: 0.8;">${line}</span></li>`).join('')}</ul></div></div>`;
            } else if (layout === 'text-photo') {
                contentHtml = `<div style="padding: 4rem 2rem; background: var(--offwhite);"><div style="max-width: 1000px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 3rem; align-items: start;"><div style="font-family: 'Raleway', sans-serif; font-size: 1.125rem; line-height: 1.7; color: var(--charcoal); opacity: 0.8;">${page.content || ''}</div>${page.image_url ? `<div><img src="${page.image_url}" alt="${page.title}" style="width: 100%; height: 400px; object-fit: cover; border-radius: 8px;"></div>` : ''}</div></div>`;
            }

            const html = `
                <section style="margin-top: 80px; min-height: 60vh; background: linear-gradient(135deg, var(--charcoal) 0%, #2a2a2c 100%); display: flex; align-items: center; justify-content: center;">
                    <div style="text-align: center; max-width: 800px; padding: 4rem 2rem;">
                        <div style="font-family: 'Raleway', sans-serif; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.2em; color: var(--gold); background: rgba(212, 168, 83, 0.1); border: 1px solid rgba(212, 168, 83, 0.3); padding: 0.5rem 1.5rem; border-radius: 30px; margin-bottom: 2rem; display: inline-block;">${page.tagline || 'Custom Page'}</div>
                        <h1 style="font-family: 'Playfair Display', serif; font-size: 3rem; color: var(--offwhite); margin-bottom: 1.5rem;">${page.title}</h1>
                    </div>
                </section>
                ${contentHtml}
                <section style="padding: 4rem 2rem; background: var(--offwhite); text-align: center;">
                    <div style="max-width: 1400px; margin: 0 auto;">
                        <a onclick="showHomePage()" style="display: inline-flex; align-items: center; background: transparent; color: var(--charcoal); padding: 1.1rem 2.5rem; font-family: 'Raleway', sans-serif; font-size: 0.875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; text-decoration: none; border: 2px solid rgba(212,168,83,0.5); border-radius: 6px; cursor: pointer;">
                            <i class="fas fa-arrow-left" style="margin-right: 0.5rem;"></i>Back to Home
                        </a>
                    </div>
                </section>`;

            document.getElementById('page-content').innerHTML = html;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    </script>

<?php if (!empty($chatbot_active)): ?>
    <script>window.SITE_DATA = <?= json_encode($content) ?>;</script>
    <script src="/assets-sales/js/template-chatbot.js"></script>
<?php endif; ?>

<?php if (!empty($ecommerce_active)): ?>
    <script>window.SHOP_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#1C1C1E') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#D4A853') ?> };</script>
    <script src="/assets-sales/js/template-shop.js"></script>
<?php endif; ?>

<?php if (!empty($blog_active)): ?>
    <script>window.BLOG_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#1C1C1E') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#D4A853') ?> };</script>
    <script src="/assets-sales/js/template-blog.js"></script>
<?php endif; ?>

<?php if (!empty($booking_active)): ?>
<script>
window.BOOKING_DATA = {
    user_id: <?= json_encode($page['user']['id'] ?? 0) ?>,
    username: <?= json_encode($page['user']['username'] ?? '') ?>,
    settings: <?= json_encode($booking_settings ?? []) ?>,
    primary_color: <?= json_encode($branding['primary_color'] ?? '#1C1C1E') ?>,
    accent_color: <?= json_encode($branding['accent_color'] ?? '#D4A853') ?>
};
</script>
<?php endif; ?>

</body>
</html>
