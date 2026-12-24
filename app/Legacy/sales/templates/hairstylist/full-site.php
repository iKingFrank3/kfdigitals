<?php
/**
 * Hairstylist Full Site Template (5 Pages)
 * Luxury salon template with Blush/Rose & Matte Black aesthetic
 * Dynamic template that renders content from database
 * Pages: Home, + 4 Service Pages
 */
require_once __DIR__ . '/../../assets/php/normalize_content.php';

// Default values
$defaults = [
    'meta' => [
        'business_name' => 'Aria Montrose Salon',
        'page_title' => 'Aria Montrose Salon - Luxury Hair Artistry',
        'description' => 'High-end salon specializing in luxury braiding, color treatments, and bespoke styling for discerning clients who demand excellence in hair artistry.',
        'keywords' => 'luxury hair salon, braiding specialist, color treatments, bridal styling, natural hair care, fashion-forward styling',
        'favicon' => 'favicon.ico'
    ],
    'branding' => [
        'show_logo' => false,
        'logo_url' => '',
        'primary_color' => '#1A1A1A',
        'secondary_color' => '#E8C4C4',
        'accent_color' => '#E8C4C4',
        'nav_icon' => 'fas fa-crown'
    ],
    'hero' => [
        'tagline' => 'LUXURY HAIR ARTISTRY',
        'headline' => 'Where Beauty Meets Artistry',
        'subheadline' => 'Experience the pinnacle of hair styling excellence with our bespoke treatments, luxury braiding, and fashion-forward designs crafted for the sophisticated client.',
        'credentials' => [
            ['icon' => 'fas fa-award', 'text' => 'Master Stylist Certified'],
            ['icon' => 'fas fa-gem', 'text' => 'Editorial Featured Artist'],
            ['icon' => 'fas fa-heart', 'text' => 'Celebrity Stylist Experience']
        ],
        'cta_primary' => ['text' => 'Book Your Consultation', 'link' => '#contact'],
        'cta_secondary' => ['text' => 'Explore Our Services'],
        'email' => 'info@ariamontrose.com'
    ],
    'services' => [
        'section_title' => 'Our Signature Services',
        'section_description' => 'Elevate your beauty experience with our curated selection of luxury hair services designed for the modern, sophisticated client.',
        'items' => [
            [
                'icon' => 'fas fa-crown',
                'title' => 'Luxury Braiding & Styling',
                'slug' => 'luxury-braiding',
                'description' => 'Masterful braiding techniques and intricate styling that transform hair into wearable art, perfect for special occasions and everyday elegance.',
                'features' => ['Custom Braiding Designs', 'Protective Styling', 'Artistic Installations', 'Maintenance Education'],
                'page_content' => [
                    'hero_text' => 'Luxury Braiding & Styling Services',
                    'detail' => 'Our luxury braiding services combine traditional techniques with contemporary artistry to create stunning, protective styles that celebrate your natural beauty while making a bold fashion statement.',
                    'services' => ['Custom Box Braids', 'Cornrow Artistry', 'Protective Styles', 'Bridal Braiding', 'Fashion Forward Designs']
                ]
            ],
            [
                'icon' => 'fas fa-palette',
                'title' => 'Color & Treatments',
                'slug' => 'color-treatments',
                'description' => 'Premium color services using the finest products and techniques to achieve vibrant, healthy, and long-lasting results that complement your unique style.',
                'features' => ['Custom Color Formulation', 'Gloss & Shine Treatments', 'Color Correction', 'Hair Health Analysis'],
                'page_content' => [
                    'hero_text' => 'Professional Color & Treatment Services',
                    'detail' => 'Transform your look with our expert color services, from subtle highlights to bold fashion colors, all while maintaining the health and integrity of your hair.',
                    'services' => ['Custom Color Design', 'Highlights & Lowlights', 'Balayage & Ombré', 'Color Correction', 'Gloss Treatments']
                ]
            ],
            [
                'icon' => 'fas fa-gem',
                'title' => 'Bridal & Special Occasions',
                'slug' => 'bridal-occasions',
                'description' => 'Exquisite styling for your most important moments, creating timeless looks that enhance your natural beauty and complement your vision.',
                'features' => ['Bridal Trial Sessions', 'On-Location Styling', 'Accessory Coordination', 'Touch-Up Services'],
                'page_content' => [
                    'hero_text' => 'Bridal & Special Occasion Styling',
                    'detail' => 'Make your special day unforgettable with our bespoke bridal styling services, designed to create picture-perfect looks that last from ceremony to celebration.',
                    'services' => ['Bridal Hair Design', 'Bridesmaid Styling', 'Mother of Bride/Groom', 'Event Styling', 'On-Location Services']
                ]
            ],
            [
                'icon' => 'fas fa-leaf',
                'title' => 'Natural Hair Care',
                'slug' => 'natural-hair-care',
                'description' => 'Specialized care for natural hair textures, focusing on health, growth, and styling that celebrates and enhances your natural beauty.',
                'features' => ['Natural Texture Analysis', 'Growth Treatments', 'Protective Styling', 'Product Education'],
                'page_content' => [
                    'hero_text' => 'Natural Hair Care & Styling',
                    'detail' => 'Embrace and enhance your natural texture with our specialized care services designed to promote health, growth, and stunning styling options for all natural hair types.',
                    'services' => ['Natural Hair Consultation', 'Deep Conditioning', 'Growth Treatments', 'Natural Styling', 'Product Recommendations']
                ]
            ]
        ]
    ],
    'about' => [
        'name' => 'Aria Montrose',
        'title' => 'Master Stylist & Creative Director',
        'bio' => 'With over 15 years of experience in luxury hair artistry, I founded Aria Montrose Salon to create a sanctuary where beauty, art, and sophistication converge.',
        'bio_full' => 'Aria Montrose is a celebrated master stylist with over 15 years of experience in the luxury beauty industry. After training at the prestigious Vidal Sassoon Academy and advanced studies in Paris, Aria has worked with fashion houses, celebrities, and discerning clients worldwide. Her unique approach combines technical precision with artistic vision, creating styles that are both timeless and fashion-forward. In 2018, she opened Aria Montrose Salon as a boutique destination for clients seeking exceptional hair artistry in an intimate, luxurious setting. Aria is regularly featured in top fashion publications and has styled for New York Fashion Week, Milan Fashion Week, and red carpet events.',
        'image_url' => 'https://images.unsplash.com/photo-1562322140-8baeececf3df?w=800&h=600&fit=crop&crop=face',
        'credentials' => [
            ['icon' => 'fas fa-award', 'title' => 'Vidal Sassoon Certified', 'subtitle' => 'Advanced cutting techniques'],
            ['icon' => 'fas fa-certificate', 'title' => 'Paris Fashion Week Stylist', 'subtitle' => 'International runway experience'],
            ['icon' => 'fas fa-graduation-cap', 'title' => 'Color Master Specialist', 'subtitle' => 'Advanced color formulation']
        ],
        'badges' => ['15+ Years Experience', 'Fashion Week Featured', 'Celebrity Stylist', 'Color Expert']
    ],
    'testimonials' => [
        'section_title' => 'Client Love Stories',
        'items' => [
            ['name' => 'Sophia Rodriguez', 'text' => 'Aria transformed my hair for my wedding day. The attention to detail and artistry was absolutely incredible. I\'ve never felt more beautiful!', 'rating' => 5, 'type' => 'Bridal'],
            ['name' => 'Michelle Chen', 'text' => 'The color treatment I received was phenomenal. Aria really listened to what I wanted and delivered results that exceeded my expectations. My hair has never looked healthier.', 'rating' => 5, 'type' => 'Color'],
            ['name' => 'Tanya Williams', 'text' => 'As someone with natural hair, finding a stylist who truly understands and celebrates my texture has been life-changing. The braiding artistry is simply unmatched.', 'rating' => 5, 'type' => 'Natural Hair']
        ]
    ],
    'stats' => [
        'years_experience' => 15,
        'cases_won' => 1000,
        'success_rate' => 99
    ],
    'contact' => [
        'heading' => 'Begin Your Beauty Journey',
        'subheading' => 'Schedule your personalized consultation and discover the Aria Montrose difference - where luxury hair artistry meets exceptional service.',
        'phone' => '(555) 987-6543',
        'email' => 'info@ariamontrose.com',
        'hours' => 'Tue-Sat: 9AM-7PM, Sun: 10AM-5PM, Mon: Closed',
        'address' => ['line1' => '891 Fashion Avenue', 'line2' => 'Beverly Hills, CA 90210']
    ],
    'footer' => [
        'message' => 'Where beauty meets artistry, and every client leaves feeling transformed, confident, and beautiful.'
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
            $defaultIcons = ['fas fa-crown', 'fas fa-palette', 'fas fa-gem', 'fas fa-leaf'];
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
            $statsItems[] = ['number' => $stats['cases_won'] . '+', 'label' => 'Happy Clients', 'icon' => 'fas fa-heart'];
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
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: <?= htmlspecialchars($branding['primary_color']) ?>;
            --secondary: <?= htmlspecialchars($branding['secondary_color']) ?>;
            --accent: <?= htmlspecialchars($branding['accent_color']) ?>;
            --matte-black: #1A1A1A;
            --blush: #E8C4C4;
            --warm-white: #FDF8F5;
            --soft-gray: #F5F5F5;
            --medium-gray: #666666;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--warm-white);
            color: var(--matte-black);
            line-height: 1.6;
        }
        
        .font-serif { font-family: 'DM Serif Display', serif; }
        
        /* Loading Screen */
        .loading {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: var(--matte-black); display: flex;
            align-items: center; justify-content: center; z-index: 9999;
        }
        .spinner {
            width: 50px; height: 50px;
            border: 3px solid rgba(232, 196, 196, 0.3);
            border-top: 3px solid var(--blush); border-radius: 50%;
            animation: spin 1s linear infinite; margin-bottom: 1rem;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .loading .text-xl { color: var(--blush); font-size: 1.25rem; font-weight: 500; }
        
        /* Navigation */
        .nav-container {
            position: fixed; top: 0; left: 0; right: 0; z-index: 1000;
            background: rgba(26, 26, 26, 0.95); backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        .nav-container.scrolled {
            background: rgba(26, 26, 26, 0.98); backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
        }
        .nav-content {
            max-width: 1400px; margin: 0 auto; padding: 0 2rem;
            height: 80px; display: flex; align-items: center; justify-content: space-between;
        }
        .nav-brand {
            font-family: 'DM Serif Display', serif; font-size: 1.5rem; font-weight: 600;
            color: var(--warm-white); text-decoration: none; letter-spacing: -0.02em;
            display: flex; align-items: center;
        }
        .nav-brand:hover { color: var(--blush); }
        .nav-links { display: flex; align-items: center; gap: 2.5rem; }
        .nav-link {
            font-family: 'Poppins', sans-serif; font-size: 0.875rem; font-weight: 500;
            text-transform: uppercase; letter-spacing: 0.08em; color: var(--warm-white);
            text-decoration: none; transition: color 0.3s ease; cursor: pointer;
        }
        .nav-link:hover { color: var(--blush); }
        .nav-cta {
            background: var(--blush); color: var(--matte-black); padding: 0.75rem 1.5rem;
            font-family: 'Poppins', sans-serif; font-size: 0.875rem; font-weight: 600;
            text-transform: uppercase; letter-spacing: 0.08em; text-decoration: none;
            transition: all 0.3s ease; cursor: pointer; border: none;
        }
        .nav-cta:hover { background: var(--warm-white); transform: translateY(-2px); }
        .mobile-menu-toggle { display: none; background: none; border: none;
            font-size: 1.5rem; color: var(--warm-white); cursor: pointer;
        }
        .mobile-menu {
            display: none; background: rgba(26, 26, 26, 0.98);
            backdrop-filter: blur(10px); border-top: 1px solid rgba(232, 196, 196, 0.2);
            padding: 1rem 2rem;
        }
        .mobile-menu-link {
            display: block; padding: 0.75rem 0; font-family: 'Poppins', sans-serif;
            font-size: 0.875rem; font-weight: 500; text-transform: uppercase;
            letter-spacing: 0.08em; color: var(--warm-white); text-decoration: none;
        }
        .mobile-menu-link:hover { color: var(--blush); }
        
        /* Dropdown Navigation */
        .nav-dropdown { position: relative; }
        .nav-dropdown-menu {
            position: absolute; top: 100%; left: 0; background: rgba(26, 26, 26, 0.98);
            backdrop-filter: blur(10px); border: 1px solid rgba(232, 196, 196, 0.2);
            border-radius: 8px; padding: 1rem 0; min-width: 200px;
            opacity: 0; visibility: hidden; transform: translateY(-10px);
            transition: all 0.3s ease; margin-top: 0.5rem;
        }
        .nav-dropdown.open .nav-dropdown-menu { opacity: 1; visibility: visible; transform: translateY(0); }
        .nav-dropdown-item {
            display: block; padding: 0.75rem 1.5rem; font-family: 'Poppins', sans-serif;
            font-size: 0.875rem; font-weight: 500; color: var(--warm-white);
            text-decoration: none; transition: all 0.3s ease;
        }
        .nav-dropdown-item:hover { background: rgba(232, 196, 196, 0.1); color: var(--blush); }
        
        /* HERO - Soft Glam Editorial */
        .hero {
            min-height: 100vh; position: relative; display: flex;
            align-items: center; justify-content: center;
            background: linear-gradient(135deg, #FDF8F5 0%, #F8E2E2 50%, #E8C4C4 100%);
            margin-top: 80px;
        }
        .hero-container {
            max-width: 1200px; margin: 0 auto; padding: 0 2rem;
            text-align: center;
        }
        .hero-tagline {
            display: inline-block; font-family: 'Poppins', sans-serif;
            font-size: 0.8rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.2em; color: var(--matte-black);
            background: rgba(232, 196, 196, 0.3); padding: 0.4rem 1.5rem;
            border-radius: 20px; margin-bottom: 2rem;
        }
        .hero-headline {
            font-family: 'DM Serif Display', serif; font-size: 4.5rem;
            font-weight: 700; line-height: 1.1; color: var(--matte-black);
            margin-bottom: 1.5rem; letter-spacing: -0.02em;
        }
        .hero-subheadline {
            font-family: 'Poppins', sans-serif; font-size: 1.2rem;
            line-height: 1.7; color: var(--matte-black); opacity: 0.8;
            margin: 0 auto 2.5rem; max-width: 650px;
        }
        .hero-credentials {
            display: flex; flex-wrap: wrap; justify-content: center;
            gap: 1.5rem; margin-bottom: 3rem;
        }
        .hero-credential {
            display: flex; align-items: center; gap: 0.6rem;
            font-family: 'Poppins', sans-serif; font-size: 0.85rem;
            color: var(--matte-black); opacity: 0.7;
            background: rgba(255,255,255,0.6); padding: 0.6rem 1rem;
            border-radius: 20px; border: 1px solid rgba(232,196,196,0.3);
        }
        .hero-credential i { color: var(--blush); font-size: 0.9rem; }
        .hero-cta {
            display: flex; gap: 1.5rem; justify-content: center; flex-wrap: wrap;
        }
        .btn-primary {
            background: var(--blush); color: var(--matte-black);
            padding: 1.1rem 2.5rem; font-family: 'Poppins', sans-serif;
            font-size: 0.875rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.1em; text-decoration: none; border: none;
            cursor: pointer; transition: all 0.3s ease; border-radius: 25px;
        }
        .btn-primary:hover { background: var(--matte-black); color: var(--warm-white); transform: translateY(-3px); }
        .btn-secondary {
            background: transparent; color: var(--matte-black);
            padding: 1.1rem 2.5rem; font-family: 'Poppins', sans-serif;
            font-size: 0.875rem; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.1em; text-decoration: none;
            border: 2px solid var(--blush); cursor: pointer;
            transition: all 0.3s ease; border-radius: 25px;
        }
        .btn-secondary:hover { background: var(--blush); color: var(--matte-black); }
        
        /* SERVICES - Pill-Shaped Cards Grid */
        .services {
            padding: 7rem 0; background: var(--warm-white);
        }
        .services-container {
            max-width: 1400px; margin: 0 auto; padding: 0 2rem;
        }
        .services-header {
            text-align: center; margin-bottom: 4rem;
        }
        .services-title {
            font-family: 'DM Serif Display', serif; font-size: 3rem;
            font-weight: 600; color: var(--matte-black); margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }
        .services-description {
            font-family: 'Poppins', sans-serif; font-size: 1.1rem;
            line-height: 1.7; color: var(--matte-black); opacity: 0.8;
            max-width: 600px; margin: 0 auto;
        }
        .services-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
        }
        .service-card {
            background: var(--warm-white); border-radius: 20px;
            padding: 2rem; border: 2px solid var(--blush);
            text-align: center; transition: all 0.3s ease;
        }
        .service-card:hover {
            transform: translateY(-5px); box-shadow: 0 10px 30px rgba(232,196,196,0.2);
        }
        .service-icon {
            width: 70px; height: 70px; background: var(--blush);
            border-radius: 50%; display: flex; align-items: center;
            justify-content: center; margin: 0 auto 1.5rem;
        }
        .service-icon i {
            font-size: 1.8rem; color: var(--matte-black);
        }
        .service-title {
            font-family: 'DM Serif Display', serif; font-size: 1.5rem;
            font-weight: 600; color: var(--matte-black); margin-bottom: 1rem;
        }
        .service-description {
            font-family: 'Poppins', sans-serif; font-size: 0.95rem;
            line-height: 1.6; color: var(--matte-black); opacity: 0.8;
            margin-bottom: 1.5rem;
        }
        .service-features {
            display: flex; flex-wrap: wrap; gap: 0.5rem;
            justify-content: center;
        }
        .service-feature {
            font-family: 'Poppins', sans-serif; font-size: 0.8rem;
            color: var(--matte-black); background: rgba(232,196,196,0.15);
            padding: 0.3rem 0.8rem; border-radius: 12px;
        }
        
        /* About Section */
        .about {
            padding: 8rem 0;
            background: linear-gradient(135deg, var(--warm-white) 0%, rgba(232, 196, 196, 0.2) 100%);
        }
        
        .about-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6rem;
            align-items: center;
        }
        
        .about-image-container {
            position: relative;
        }
        
        .about-image {
            width: 100%;
            height: 600px;
            object-fit: cover;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(26, 26, 26, 0.1);
        }
        
        .about-content h2 {
            font-family: 'DM Serif Display', serif;
            font-size: 3.5rem;
            font-weight: 600;
            color: var(--matte-black);
            margin-bottom: 2rem;
            letter-spacing: -0.02em;
        }
        
        .about-bio {
            font-family: 'Poppins', sans-serif;
            font-size: 1.125rem;
            line-height: 1.7;
            color: var(--matte-black);
            opacity: 0.8;
            margin-bottom: 2rem;
        }
        
        .about-bio-full {
            display: none;
        }
        
        .about-credentials {
            margin-top: 3rem;
        }
        
        .about-credential {
            display: flex;
            align-items: start;
            margin-bottom: 2rem;
        }
        
        .about-credential-icon {
            width: 50px;
            height: 50px;
            background: rgba(232, 196, 196, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1.5rem;
            flex-shrink: 0;
        }
        
        .about-credential-icon i {
            color: var(--blush);
            font-size: 1.25rem;
        }
        
        .about-credential-content h4 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--matte-black);
            margin-bottom: 0.5rem;
        }
        
        .about-credential-content p {
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            color: var(--matte-black);
            opacity: 0.7;
        }
        
        .about-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 3rem;
        }
        
        .about-badge {
            background: rgba(232, 196, 196, 0.1);
            color: var(--matte-black);
            padding: 0.5rem 1rem;
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            font-weight: 500;
            border-radius: 20px;
            border: 1px solid rgba(232, 196, 196, 0.3);
        }
        
        .bio-toggle {
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--blush);
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1.5rem;
        }
        
        /* Stats Section */
        .stats {
            padding: 4rem 0;
            background: var(--blush);
        }
        
        .stats-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 4rem;
            text-align: center;
        }
        
        .stat-number {
            font-family: 'DM Serif Display', serif;
            font-size: 4rem;
            font-weight: 700;
            color: var(--matte-black);
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }
        
        .stat-label {
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--matte-black);
            opacity: 0.8;
        }
        
        /* Testimonials Section */
        .testimonials {
            padding: 8rem 0;
            background: var(--warm-white);
        }
        
        .testimonials-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .testimonials-header {
            text-align: center;
            margin-bottom: 6rem;
        }
        
        .testimonials-title {
            font-family: 'DM Serif Display', serif;
            font-size: 3.5rem;
            font-weight: 600;
            color: var(--matte-black);
            margin-bottom: 1.5rem;
            letter-spacing: -0.02em;
        }
        
        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 3rem;
        }
        
        .testimonial {
            text-align: center;
            background: var(--warm-white);
            padding: 3rem 2rem;
            border-radius: 12px;
            border: 1px solid rgba(232, 196, 196, 0.3);
            box-shadow: 0 8px 24px rgba(26, 26, 26, 0.05);
        }
        
        .testimonial-quote {
            font-family: 'DM Serif Display', serif;
            font-size: 1.25rem;
            font-style: italic;
            line-height: 1.6;
            color: var(--matte-black);
            margin-bottom: 2rem;
            position: relative;
        }
        
        .testimonial-quote::before {
            content: '"';
            font-family: 'DM Serif Display', serif;
            font-size: 3rem;
            color: var(--blush);
            position: absolute;
            top: -1rem;
            left: -1rem;
            opacity: 0.3;
        }
        
        .testimonial-rating {
            display: flex;
            justify-content: center;
            gap: 0.25rem;
            margin-bottom: 1.5rem;
        }
        
        .testimonial-rating i {
            color: var(--blush);
            font-size: 1rem;
        }
        
        .testimonial-name {
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--matte-black);
            opacity: 0.8;
        }
        
        /* Contact Section */
        .contact {
            padding: 8rem 0;
            background: linear-gradient(135deg, var(--matte-black) 0%, rgba(232, 196, 196, 0.1) 100%);
        }
        
        .contact-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6rem;
            align-items: start;
        }
        
        .contact-info h2 {
            font-family: 'DM Serif Display', serif;
            font-size: 3.5rem;
            font-weight: 600;
            color: var(--warm-white);
            margin-bottom: 1.5rem;
            letter-spacing: -0.02em;
        }
        
        .contact-info p {
            font-family: 'Poppins', sans-serif;
            font-size: 1.25rem;
            line-height: 1.7;
            color: var(--warm-white);
            opacity: 0.9;
            margin-bottom: 3rem;
        }
        
        .contact-details {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }
        
        .contact-detail {
            display: flex;
            align-items: start;
            gap: 1.5rem;
        }
        
        .contact-detail-icon {
            width: 50px;
            height: 50px;
            background: rgba(232, 196, 196, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .contact-detail-icon i {
            color: var(--blush);
            font-size: 1.25rem;
        }
        
        .contact-detail-content h4 {
            font-family: 'Poppins', sans-serif;
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--warm-white);
            margin-bottom: 0.5rem;
        }
        
        .contact-detail-content p {
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            color: var(--warm-white);
            opacity: 0.8;
            margin-bottom: 0;
        }
        
        .contact-detail-content a {
            color: var(--warm-white);
            opacity: 0.8;
            text-decoration: none;
        }
        
        .contact-detail-content a:hover {
            opacity: 1;
            color: var(--blush);
        }
        
        .contact-form {
            background: rgba(253, 248, 245, 0.95);
            padding: 3rem;
            border-radius: 12px;
            border: 1px solid rgba(232, 196, 196, 0.3);
        }
        
        .contact-form h3 {
            font-family: 'DM Serif Display', serif;
            font-size: 2rem;
            font-weight: 600;
            color: var(--matte-black);
            margin-bottom: 2rem;
            letter-spacing: -0.02em;
        }
        
        .form-group {
            margin-bottom: 2rem;
        }
        
        .form-label {
            display: block;
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--matte-black);
            opacity: 0.8;
            margin-bottom: 0.5rem;
        }
        
        .form-input {
            width: 100%;
            padding: 1rem 0;
            background: transparent;
            border: none;
            border-bottom: 1px solid rgba(26, 26, 26, 0.3);
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            color: var(--matte-black);
            outline: none;
            transition: border-color 0.3s ease;
        }
        
        .form-input:focus {
            border-bottom-color: var(--blush);
        }
        
        .form-input::placeholder {
            color: rgba(26, 26, 26, 0.5);
        }
        
        .form-textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .form-submit {
            background: var(--blush);
            color: var(--matte-black);
            padding: 1rem 2rem;
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .form-submit:hover {
            background: var(--warm-white);
            transform: translateY(-2px);
        }
        
        /* Footer */
        .footer {
            background: var(--warm-white);
            padding: 4rem 0 2rem;
            border-top: 1px solid var(--blush);
        }
        
        .footer-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr;
            gap: 3rem;
        }
        
        .footer-brand h3 {
            font-family: 'DM Serif Display', serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--matte-black);
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }
        
        .footer-brand p {
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            line-height: 1.7;
            color: var(--matte-black);
            opacity: 0.7;
        }
        
        .footer-column h4 {
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--matte-black);
            margin-bottom: 1.5rem;
        }
        
        .footer-links {
            list-style: none;
        }
        
        .footer-links li {
            margin-bottom: 0.75rem;
        }
        
        .footer-links a {
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            color: var(--matte-black);
            opacity: 0.7;
            text-decoration: none;
            transition: opacity 0.3s ease;
        }
        
        .footer-links a:hover {
            opacity: 1;
            color: var(--blush);
        }
        
        .footer-bottom {
            grid-column: 1 / -1;
            text-align: center;
            padding-top: 2rem;
            margin-top: 2rem;
            border-top: 1px solid rgba(232, 196, 196, 0.3);
        }
        
        .footer-bottom p {
            font-family: 'Poppins', sans-serif;
            font-size: 0.75rem;
            color: var(--matte-black);
            opacity: 0.5;
        }
        
        .footer-bottom a {
            color: var(--matte-black);
            opacity: 0.5;
            text-decoration: none;
        }
        
        .footer-bottom a:hover {
            opacity: 0.8;
            color: var(--blush);
        }
        
        /* Booking Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(26, 26, 26, 0.9);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal {
            background: var(--warm-white);
            max-width: 800px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            border-radius: 12px;
            position: relative;
        }
        
        .modal-header {
            background: var(--matte-black);
            color: var(--warm-white);
            padding: 2rem;
            border-radius: 12px 12px 0 0;
        }
        
        .modal-header h2 {
            font-family: 'DM Serif Display', serif;
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            letter-spacing: -0.02em;
        }
        
        .modal-header p {
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            opacity: 0.8;
        }
        
        .modal-close {
            position: absolute;
            top: 2rem;
            right: 2rem;
            background: none;
            border: none;
            color: var(--warm-white);
            font-size: 1.5rem;
            cursor: pointer;
            opacity: 0.8;
            transition: opacity 0.3s ease;
        }
        
        .modal-close:hover {
            opacity: 1;
        }
        
        .modal-body {
            padding: 2rem;
        }
        
        .modal-form {
            display: grid;
            gap: 1.5rem;
        }
        
        .modal-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        
        .modal-form-group {
            display: flex;
            flex-direction: column;
        }
        
        .modal-form-label {
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--matte-black);
            margin-bottom: 0.5rem;
        }
        
        .modal-form-input {
            padding: 1rem;
            border: 1px solid rgba(26, 26, 26, 0.2);
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            color: var(--matte-black);
            outline: none;
            transition: border-color 0.3s ease;
        }
        
        .modal-form-input:focus {
            border-color: var(--blush);
        }
        
        .modal-form-select {
            padding: 1rem;
            border: 1px solid rgba(26, 26, 26, 0.2);
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            color: var(--matte-black);
            outline: none;
            cursor: pointer;
        }
        
        .modal-form-textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .modal-form-options {
            display: grid;
            gap: 1rem;
        }
        
        .modal-form-option {
            display: flex;
            align-items: center;
            padding: 1rem;
            border: 1px solid rgba(26, 26, 26, 0.2);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .modal-form-option:hover {
            border-color: var(--blush);
            background: rgba(232, 196, 196, 0.05);
        }
        
        .modal-form-option input {
            margin-right: 1rem;
        }
        
        .modal-form-option-content {
            display: flex;
            flex-direction: column;
        }
        
        .modal-form-option-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            font-weight: 600;
            color: var(--matte-black);
        }
        
        .modal-form-option-subtitle {
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            color: var(--matte-black);
            opacity: 0.7;
        }
        
        .modal-privacy {
            background: rgba(26, 26, 26, 0.05);
            padding: 1.5rem;
            border-radius: 8px;
            margin: 1.5rem 0;
            display: flex;
            align-items: start;
            gap: 1rem;
        }
        
        .modal-privacy i {
            color: var(--matte-black);
            opacity: 0.7;
            margin-top: 0.25rem;
        }
        
        .modal-privacy-content {
            flex: 1;
        }
        
        .modal-privacy-content p {
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            color: var(--matte-black);
            opacity: 0.7;
            line-height: 1.5;
        }
        
        .modal-privacy-content strong {
            font-weight: 600;
        }
        
        .modal-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .modal-submit {
            background: var(--matte-black);
            color: var(--warm-white);
            padding: 1rem 2rem;
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .modal-submit:hover {
            background: var(--blush);
            color: var(--matte-black);
        }
        
        .modal-cancel {
            background: transparent;
            color: var(--matte-black);
            padding: 1rem 2rem;
            font-family: 'Poppins', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            border: 2px solid var(--matte-black);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .modal-cancel:hover {
            background: var(--matte-black);
            color: var(--warm-white);
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .hero-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .hero-image-panel {
                height: 60vh;
            }
            
            .hero-headline {
                font-size: 3rem;
            }
            
            .about-container {
                grid-template-columns: 1fr;
                gap: 3rem;
            }
            
            .contact-container {
                grid-template-columns: 1fr;
                gap: 3rem;
            }
            
            .footer-container {
                grid-template-columns: 1fr 1fr;
            }
            
            .testimonials-grid {
                grid-template-columns: 1fr;
            }
            
            .service-item {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .service-item:nth-child(even) {
                direction: ltr;
            }
        }
        
        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            
            .mobile-menu-toggle {
                display: block;
            }
            
            .mobile-menu {
                display: none;
            }
            
            .mobile-menu.active {
                display: block;
            }
            
            .hero-headline {
                font-size: 2.5rem;
            }
            
            .hero-subheadline {
                font-size: 1.125rem;
            }
            
            .services-title,
            .about-content h2,
            .testimonials-title,
            .contact-info h2 {
                font-size: 2.5rem;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .modal-form-row {
                grid-template-columns: 1fr;
            }
            
            .modal-actions {
                grid-template-columns: 1fr;
            }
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
                <h2><?= htmlspecialchars($booking_settings['form_title'] ?? 'Book Your Consultation') ?></h2>
                <p><?= htmlspecialchars($booking_settings['form_subtitle'] ?? 'Begin your beauty journey with a personalized consultation') ?></p>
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
                                    <option value="6:00 PM">6:00 PM</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-form-group">
                        <label class="modal-form-label">Preferred Consultation Method</label>
                        <div class="modal-form-options">
                            <?php 
                            // Get consultation types from database or use defaults
                            $consultationTypes = $booking_settings['consultation_types_json'] ?? [];
                            if (empty($consultationTypes)) {
                                $consultationTypes = [
                                    ['value' => 'in-person', 'title' => 'In-Salon Consultation', 'subtitle' => 'Visit our luxury salon'],
                                    ['value' => 'video', 'title' => 'Video Call', 'subtitle' => 'Virtual consultation'],
                                    ['value' => 'phone', 'title' => 'Phone Call', 'subtitle' => 'Quick consultation']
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
                        <textarea name="notes" class="modal-form-input modal-form-textarea" placeholder="Tell us about your hair goals and vision..."></textarea>
                    </div>
                    <div class="modal-privacy">
                        <i class="fas fa-shield-alt"></i>
                        <div class="modal-privacy-content">
                            <p><strong>Your Privacy is Protected</strong> - All information shared is confidential and will only be used to provide you with the best beauty services.</p>
                        </div>
                    </div>
                    <div class="modal-actions">
                        <button type="submit" class="modal-submit">
                            <i class="fas fa-calendar-check mr-2"></i>Book Consultation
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
                <div class="nav-brand">
                    <?php if ($branding['show_logo'] && !empty($branding['logo_url'])): ?>
                    <img src="<?= htmlspecialchars($branding['logo_url']) ?>" alt="<?= htmlspecialchars($meta['business_name']) ?>" style="height: 40px;">
                    <?php else: ?>
                    <i class="<?= htmlspecialchars($branding['nav_icon']) ?> mr-2"></i>
                    <?php endif; ?>
                    <?= htmlspecialchars($meta['business_name']) ?>
                </div>
                <div class="nav-links">
                    <a href="#" onclick="showHomePage()" class="nav-link">Home</a>
                    
                    <?php if ($dropdownSection === 'services'): ?>
                    <!-- Services Dropdown (default) -->
                    <div class="nav-dropdown">
                        <a class="nav-link" onclick="toggleNavDropdown(this.closest('.nav-dropdown')); return false;">Services <i class="fas fa-chevron-down" style="font-size: 0.5rem; margin-left: 0.25rem;"></i></a>
                        <div class="nav-dropdown-menu">
                            <?php foreach ($services['items'] as $service): ?>
                            <a href="#" class="nav-dropdown-item" onclick="closeNavDropdowns(); showPageContent('<?= htmlspecialchars($service['slug']) ?>'); return false;"><?= htmlspecialchars($service['title']) ?></a>
                            <?php endforeach; ?>
                            <?php foreach ($customPages as $cp): ?>
                            <?php if (($cp['nav_placement'] ?? 'dropdown') === 'dropdown'): ?>
                            <a href="#" class="nav-dropdown-item" onclick="closeNavDropdowns(); showCustomPage('<?= htmlspecialchars($cp['slug'] ?? '') ?>'); return false;"><?= htmlspecialchars($cp['title']) ?></a>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php if ($aboutConfig['show_on_homepage'] || $aboutConfig['show_as_page']): ?>
                    <a href="#" onclick="<?= $aboutConfig['show_as_page'] ? "showSectionPage('about')" : "showHomePage(); setTimeout(() => document.getElementById('about')?.scrollIntoView({behavior:'smooth'}), 100)" ?>; return false;" class="nav-link">About</a>
                    <?php endif; ?>
                    <?php else: ?>
                    <!-- About Dropdown (user selected) -->
                    <a href="#" onclick="showHomePage(); setTimeout(() => document.getElementById('services')?.scrollIntoView({behavior:'smooth'}), 100); return false;" class="nav-link">Services</a>
                    <?php if ($aboutConfig['show_on_homepage'] || $aboutConfig['show_as_page']): ?>
                    <div class="nav-dropdown">
                        <a class="nav-link" onclick="toggleNavDropdown(this.closest('.nav-dropdown')); return false;">About <i class="fas fa-chevron-down" style="font-size: 0.5rem; margin-left: 0.25rem;"></i></a>
                        <div class="nav-dropdown-menu">
                            <a href="#" class="nav-dropdown-item" onclick="closeNavDropdowns(); <?= $aboutConfig['show_as_page'] ? "showSectionPage('about')" : "showHomePage(); setTimeout(() => document.getElementById('about')?.scrollIntoView({behavior:'smooth'}), 100)" ?>; return false;">Our Story</a>
                            <?php foreach ($customPages as $cp): ?>
                            <?php if (($cp['nav_placement'] ?? 'dropdown') === 'dropdown'): ?>
                            <a href="#" class="nav-dropdown-item" onclick="closeNavDropdowns(); showCustomPage('<?= htmlspecialchars($cp['slug'] ?? '') ?>'); return false;"><?= htmlspecialchars($cp['title']) ?></a>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php if ($testimonialsConfig['show_on_homepage'] || $testimonialsConfig['show_as_page']): ?>
                    <a href="#" onclick="<?= $testimonialsConfig['show_as_page'] ? "showSectionPage('testimonials')" : "showHomePage(); setTimeout(() => document.getElementById('testimonials')?.scrollIntoView({behavior:'smooth'}), 100)" ?>" class="nav-link">Testimonials</a>
                    <?php endif; ?>
                    <?php if ($contactConfig['show_on_homepage'] || $contactConfig['show_as_page']): ?>
                    <a href="#" onclick="<?= $contactConfig['show_as_page'] ? "showSectionPage('contact')" : "showHomePage(); setTimeout(() => document.getElementById('contact')?.scrollIntoView({behavior:'smooth'}), 100)" ?>" class="nav-link">Contact</a>
                    <?php endif; ?>
                    <?php if (!empty($ecommerce_active)): ?>
                    <a href="#" onclick="showShopPage()" class="nav-link">Shop</a>
                    <?php endif; ?>
                    <?php if (!empty($blog_active)): ?>
                    <a href="#" onclick="showBlogPage()" class="nav-link">Blog</a>
                    <?php endif; ?>
                    <button onclick="openBookingModal()" class="nav-cta">Book Now</button>
                </div>
                <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
            <div id="mobile-menu" class="mobile-menu">
                <a href="#" onclick="showHomePage(); toggleMobileMenu()" class="mobile-menu-link">Home</a>
                <div>
                    <a href="#" onclick="showHomePage(); toggleMobileMenu(); setTimeout(() => document.getElementById('services')?.scrollIntoView({behavior:'smooth'}), 100)" class="mobile-menu-link">Services</a>
                    <?php foreach ($services['items'] as $service): ?>
                    <a href="#" onclick="showPageContent('<?= htmlspecialchars($service['slug']) ?>'); toggleMobileMenu()" class="mobile-menu-link" style="padding-left: 2rem; font-size: 0.75rem; opacity: 0.7;"><?= htmlspecialchars($service['title']) ?></a>
                    <?php endforeach; ?>
                </div>
                <?php if ($aboutConfig['show_on_homepage'] || $aboutConfig['show_as_page']): ?>
                <a href="#" onclick="<?= $aboutConfig['show_as_page'] ? "showSectionPage('about'); toggleMobileMenu()" : "showHomePage(); toggleMobileMenu(); setTimeout(() => document.getElementById('about')?.scrollIntoView({behavior:'smooth'}), 100)" ?>" class="mobile-menu-link">About</a>
                <?php endif; ?>
                <?php if ($testimonialsConfig['show_on_homepage'] || $testimonialsConfig['show_as_page']): ?>
                <a href="#" onclick="<?= $testimonialsConfig['show_as_page'] ? "showSectionPage('testimonials'); toggleMobileMenu()" : "showHomePage(); toggleMobileMenu(); setTimeout(() => document.getElementById('testimonials')?.scrollIntoView({behavior:'smooth'}), 100)" ?>" class="mobile-menu-link">Testimonials</a>
                <?php endif; ?>
                <?php if ($contactConfig['show_on_homepage'] || $contactConfig['show_as_page']): ?>
                <a href="#" onclick="<?= $contactConfig['show_as_page'] ? "showSectionPage('contact'); toggleMobileMenu()" : "showHomePage(); toggleMobileMenu(); setTimeout(() => document.getElementById('contact')?.scrollIntoView({behavior:'smooth'}), 100)" ?>" class="mobile-menu-link">Contact</a>
                <?php endif; ?>
                <?php if (!empty($ecommerce_active)): ?>
                <a href="#" onclick="showShopPage(); toggleMobileMenu()" class="mobile-menu-link">Shop</a>
                <?php endif; ?>
                <?php if (!empty($blog_active)): ?>
                <a href="#" onclick="showBlogPage(); toggleMobileMenu()" class="mobile-menu-link">Blog</a>
                <?php endif; ?>
                <button onclick="openBookingModal(); toggleMobileMenu()" class="nav-cta" style="margin-top: 1rem;">Book Now</button>
            </div>
        </nav>

        <!-- Main Home Content -->
        <div id="home-content">
            <!-- Hero Section -->
            <section class="hero">
                <div class="hero-container">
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
                            <a href="<?= htmlspecialchars($hero['cta_primary']['link'] ?? '#contact') ?>" class="btn-primary">
                                <?= htmlspecialchars($hero['cta_primary']['text']) ?>
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($hero['cta_secondary']['text'])): ?>
                            <a href="#services" class="btn-secondary">
                                <?= htmlspecialchars($hero['cta_secondary']['text']) ?>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>

            <?php if (!empty($services['items'])): ?>
            <!-- Services Section -->
            <section id="services" class="services">
                <div class="services-container">
                    <div class="services-header">
                        <h2 class="services-title"><?= htmlspecialchars($services['section_title']) ?></h2>
                        <p class="services-description"><?= htmlspecialchars($services['section_description']) ?></p>
                    </div>
                    <div class="services-grid">
                        <?php foreach ($services['items'] as $index => $service): ?>
                        <div class="service-card" onclick="showPageContent('<?= htmlspecialchars($service['slug']) ?>')">
                            <div class="service-icon">
                                <i class="<?= htmlspecialchars($service['icon']) ?>"></i>
                            </div>
                            <h3 class="service-title"><?= htmlspecialchars($service['title']) ?></h3>
                            <p class="service-description"><?= htmlspecialchars($service['description']) ?></p>
                            <div class="service-features">
                                <?php foreach ($service['features'] as $feature): ?>
                                <span class="service-feature"><?= htmlspecialchars($feature) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <?php if (($aboutConfig['show_on_homepage']) && (!empty($about['bio'] ?? '') || !empty($about['name'] ?? ''))): ?>
            <!-- About Section -->
            <section id="about" class="about">
                <div class="about-container">
                    <div class="about-image-container">
                        <img src="<?= htmlspecialchars($about['image_url'] ?? 'https://images.unsplash.com/photo-1562322140-8baeececf3df?w=800&h=600&fit=crop&crop=face') ?>" alt="<?= htmlspecialchars($about['name'] ?? 'About Us') ?>" class="about-image">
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

            <?php if (!empty($stats)): ?>
            <!-- Stats Section -->
            <section class="stats">
                <div class="stats-container">
                    <?php foreach ($stats as $stat): ?>
                    <div>
                        <div class="stat-number"><?= htmlspecialchars($stat['number']) ?></div>
                        <div class="stat-label"><?= htmlspecialchars($stat['label']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <?php 
            $validTestimonials = array_filter($testimonials['items'] ?? [], function($t) {
                return is_array($t) && !empty($t['name']) && !empty($t['text']);
            });
            if (!empty($validTestimonials) && ($testimonialsConfig['show_on_homepage'])): 
            ?>
            <!-- Testimonials Section -->
            <section id="testimonials" class="testimonials">
                <div class="testimonials-container">
                    <div class="testimonials-header">
                        <h2 class="testimonials-title"><?= htmlspecialchars($testimonials['section_title'] ?? 'Client Love Stories') ?></h2>
                    </div>
                    <div class="testimonials-grid">
                        <?php foreach ($validTestimonials as $testimonial): ?>
                        <div class="testimonial">
                            <div class="testimonial-rating">
                                <?php for ($i = 0; $i < ($testimonial['rating'] ?? 5); $i++): ?>
                                <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <div class="testimonial-quote"><?= htmlspecialchars($testimonial['text']) ?></div>
                            <div class="testimonial-name"><?= htmlspecialchars($testimonial['name']) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <?php if ($contactConfig['show_on_homepage']): ?>
            <!-- Contact Section -->
            <section id="contact" class="contact">
                <div class="contact-container">
                    <div class="contact-info">
                        <h2><?= htmlspecialchars($contact['heading'] ?? 'Contact Us') ?></h2>
                        <p><?= htmlspecialchars($contact['subheading'] ?? '') ?></p>
                        <div class="contact-details">
                            <?php if (!empty($contact['phone'])): ?>
                            <div class="contact-detail">
                                <div class="contact-detail-icon">
                                    <i class="fas fa-phone"></i>
                                </div>
                                <div class="contact-detail-content">
                                    <h4>Phone</h4>
                                    <p><a href="tel:<?= htmlspecialchars($contact['phone']) ?>"><?= htmlspecialchars($contact['phone']) ?></a></p>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($contact['email'])): ?>
                            <div class="contact-detail">
                                <div class="contact-detail-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div class="contact-detail-content">
                                    <h4>Email</h4>
                                    <p><a href="mailto:<?= htmlspecialchars($contact['email']) ?>"><?= htmlspecialchars($contact['email']) ?></a></p>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($contact['address']['line1'])): ?>
                            <div class="contact-detail">
                                <div class="contact-detail-icon">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <div class="contact-detail-content">
                                    <h4>Address</h4>
                                    <p><?= htmlspecialchars($contact['address']['line1']) ?><br><?= htmlspecialchars($contact['address']['line2'] ?? '') ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($contact['hours'])): ?>
                            <div class="contact-detail">
                                <div class="contact-detail-icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div class="contact-detail-content">
                                    <h4>Hours</h4>
                                    <p><?= htmlspecialchars($contact['hours']) ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="contact-form">
                        <h3>Begin Your Beauty Journey</h3>
                        <form id="contact-form" onsubmit="event.preventDefault(); alert('Thank you! We will be in touch soon.');">
                            <div class="form-group">
                                <label class="form-label">Name</label>
                                <input type="text" required class="form-input" placeholder="Your name">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email</label>
                                <input type="email" required class="form-input" placeholder="your@email.com">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Phone</label>
                                <input type="tel" class="form-input" placeholder="Your phone number">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Message</label>
                                <textarea class="form-input form-textarea" placeholder="Tell us about your hair goals..."></textarea>
                            </div>
                            <button type="submit" class="form-submit">
                                <i class="fas fa-paper-plane mr-2"></i>Send Message
                            </button>
                        </form>
                        <div id="success-message" style="display: none; margin-top: 1rem; padding: 1rem; background: rgba(232, 196, 196, 0.1); border-radius: 8px; color: var(--matte-black); font-family: 'Poppins', sans-serif; font-size: 0.875rem;">
                            Thank you! Your message has been sent.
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

        <!-- Footer -->
        <footer class="footer">
            <div class="footer-container">
                <div class="footer-brand">
                    <h3><?= htmlspecialchars($meta['business_name']) ?></h3>
                    <p><?= htmlspecialchars($footer['message'] ?? 'Where beauty meets artistry, and every client leaves feeling transformed, confident, and beautiful.') ?></p>
                </div>
                <div class="footer-column">
                    <h4>Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="#" onclick="showHomePage()">Home</a></li>
                        <li><a href="#" onclick="showHomePage(); setTimeout(() => document.getElementById('about')?.scrollIntoView({behavior:'smooth'}), 100)">About Us</a></li>
                        <li><a href="#" onclick="showHomePage(); setTimeout(() => document.getElementById('testimonials')?.scrollIntoView({behavior:'smooth'}), 100)">Testimonials</a></li>
                        <li><a href="#" onclick="showHomePage(); setTimeout(() => document.getElementById('contact')?.scrollIntoView({behavior:'smooth'}), 100)">Contact</a></li>
                        <?php if (!empty($ecommerce_active)): ?>
                        <li><a href="#" onclick="showShopPage()">Shop</a></li>
                        <?php endif; ?>
                        <?php if (!empty($blog_active)): ?>
                        <li><a href="#" onclick="showBlogPage()">Blog</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="footer-column">
                    <h4>Our Services</h4>
                    <ul class="footer-links">
                        <?php foreach ($services['items'] as $service): ?>
                        <li><a href="#" onclick="showPageContent('<?= htmlspecialchars($service['slug']) ?>')"><?= htmlspecialchars($service['title']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="footer-column">
                    <h4>Contact Us</h4>
                    <ul class="footer-links">
                        <li><a href="tel:<?= htmlspecialchars($contact['phone']) ?>"><?= htmlspecialchars($contact['phone']) ?></a></li>
                        <li><a href="mailto:<?= htmlspecialchars($contact['email']) ?>"><?= htmlspecialchars($contact['email']) ?></a></li>
                        <li><?= htmlspecialchars($contact['address']['line1']) ?><br><?= htmlspecialchars($contact['address']['line2'] ?? '') ?></li>
                    </ul>
                </div>
                <div class="footer-bottom">
                    <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($meta['business_name']) ?>. All rights reserved.</p>
                    <p>Powered by <a href="https://kfdigitals.com">KF Digitals</a></p>
                </div>
            </div>
        </footer>
    </div>

    <script>
        // Service pages data from PHP
        const servicePages = <?= json_encode(array_map(function($s) {
            return [
                'slug' => $s['slug'],
                'title' => $s['title'],
                'icon' => $s['icon'],
                'page_content' => $s['page_content'] ?? []
            ];
        }, $services['items'])) ?>;

        // Section data for standalone pages
        const sectionData = {
            about: <?= json_encode($about) ?>,
            testimonials: <?= json_encode($testimonials) ?>,
            contact: <?= json_encode($contact) ?>
        };
        const pageStructure = {
            about: <?= json_encode($aboutConfig) ?>,
            testimonials: <?= json_encode($testimonialsConfig) ?>,
            contact: <?= json_encode($contactConfig) ?>
        };
        
        // Custom pages data
        const customPages = <?= json_encode(array_values($customPages)) ?>;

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
            if (mobileMenu) {
                mobileMenu.classList.toggle('active');
            }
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
            // Close mobile menu when clicking outside
            if (!e.target.closest('.nav-container') && !e.target.closest('.mobile-menu-toggle')) {
                const mobileMenu = document.getElementById('mobile-menu');
                if (mobileMenu) {
                    mobileMenu.classList.remove('active');
                }
            }
            // Close dropdowns when clicking outside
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
                const paragraphs = (page.content || '').split('\n\n').filter(p => p.trim());
                contentHtml = `<section style="padding: 6rem 0; background: var(--warm-white);">
                    <div style="max-width: 1000px; margin: 0 auto; padding: 0 2rem; display: grid; grid-template-columns: 1fr 1fr; gap: 3rem;">
                        ${paragraphs.map(p => `<div style="font-family: 'Poppins', sans-serif; font-size: 1.125rem; line-height: 1.7; color: var(--matte-black); opacity: 0.8;">${p}</div>`).join('')}
                    </div>
                </section>`;
            } else if (layout === 'text-rows') {
                contentHtml = `<section style="padding: 6rem 0; background: var(--warm-white);">
                    <div style="max-width: 800px; margin: 0 auto; padding: 0 2rem; font-family: 'Poppins', sans-serif; font-size: 1.125rem; line-height: 1.7; color: var(--matte-black); opacity: 0.8;">
                        ${(page.content || '').replace(/\n\n/g, '</p><p style="margin-bottom: 1.5rem;">')}
                    </div>
                </section>`;
            } else if (layout === 'bullet-points') {
                const lines = (page.content || '').split('\n').filter(l => l.trim());
                contentHtml = `<section style="padding: 6rem 0; background: var(--warm-white);">
                    <div style="max-width: 800px; margin: 0 auto; padding: 0 2rem;">
                        <ul style="list-style: none; padding: 0;">
                            ${lines.map(line => `<li style="margin-bottom: 1.5rem; display: flex; align-items: start;"><i class="fas fa-check-circle" style="color: var(--blush); margin-right: 1rem; margin-top: 0.25rem;"></i><span style="font-family: 'Poppins', sans-serif; font-size: 1.125rem; line-height: 1.7; color: var(--matte-black); opacity: 0.8;">${line}</span></li>`).join('')}
                        </ul>
                    </div>
                </section>`;
            } else if (layout === 'text-photo') {
                contentHtml = `<section class="about" style="padding: 6rem 0;">
                    <div class="about-container" style="max-width: 1000px; margin: 0 auto; padding: 0 2rem;">
                        <div class="about-image-container">
                            ${page.image_url ? `<img src="${page.image_url}" alt="${page.title}" class="about-image" style="height: 500px;">` : ''}
                        </div>
                        <div class="about-content">
                            <div style="font-family: 'Poppins', sans-serif; font-size: 1.125rem; line-height: 1.7; color: var(--matte-black); opacity: 0.8;">
                                ${(page.content || '').replace(/\n\n/g, '</p><p style="margin-bottom: 1.5rem;">')}
                            </div>
                        </div>
                    </div>
                </section>`;
            }

            const html = `
                <section class="hero" style="margin-top: 80px; min-height: 60vh; background: linear-gradient(135deg, var(--matte-black) 0%, rgba(232, 196, 196, 0.1) 100%);">
                    <div class="hero-container" style="grid-template-columns: 1fr;">
                        <div class="hero-content" style="text-align: center;">
                            <div class="hero-tagline" style="justify-content: center;">${page.tagline || 'Custom Page'}</div>
                            <h1 class="hero-headline" style="font-size: 3rem;">${page.title}</h1>
                        </div>
                    </div>
                </section>
                ${contentHtml}
                <section class="services" style="background: var(--warm-white);">
                    <div class="services-container">
                        <div style="text-align: center;">
                            <a href="#" onclick="showHomePage()" class="btn-secondary" style="display: inline-flex; align-items: center;">
                                <i class="fas fa-arrow-left mr-2"></i>Back to Home
                            </a>
                        </div>
                    </div>
                </section>`;

            document.getElementById('page-content').innerHTML = html;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function showSectionPage(section) {
            document.getElementById('home-content').style.display = 'none';
            document.getElementById('page-content').style.display = 'block';
            const shopEl3 = document.getElementById('shop-page-content');
            if (shopEl3) shopEl3.style.display = 'none';
            const blogEl3 = document.getElementById('blog-page-content');
            if (blogEl3) blogEl3.style.display = 'none';
            
            let html = '';
            
            if (section === 'about') {
                const a = sectionData.about;
                html = `
                    <section class="hero" style="margin-top: 80px; min-height: 60vh; background: linear-gradient(135deg, var(--matte-black) 0%, rgba(232, 196, 196, 0.1) 100%);">
                        <div class="hero-container" style="grid-template-columns: 1fr;">
                            <div class="hero-content" style="text-align: center;">
                                <div class="hero-tagline" style="justify-content: center;">About</div>
                                <h1 class="hero-headline" style="font-size: 3rem;">About ${a.name || 'Us'}</h1>
                                <p class="hero-subheadline" style="max-width: 600px; margin: 0 auto;">${a.title || ''}</p>
                            </div>
                        </div>
                    </section>
                    <section class="about">
                        <div class="about-container">
                            <div class="about-image-container">
                                <img src="${a.image_url || ''}" alt="${a.name || ''}" class="about-image">
                            </div>
                            <div class="about-content">
                                <h2>Meet ${a.name || 'Our Team'}</h2>
                                <p class="about-bio">${a.bio_full || a.bio || ''}</p>
                                ${a.credentials ? `<div class="about-credentials">${a.credentials.map(c => `
                                    <div class="about-credential">
                                        <div class="about-credential-icon">
                                            <i class="${c.icon}"></i>
                                        </div>
                                        <div class="about-credential-content">
                                            <h4>${c.title}</h4>
                                            <p>${c.subtitle}</p>
                                        </div>
                                    </div>
                                `).join('')}</div>` : ''}
                            </div>
                        </div>
                    </section>`;
            } else if (section === 'testimonials') {
                const t = sectionData.testimonials;
                html = `
                    <section class="hero" style="margin-top: 80px; min-height: 60vh; background: linear-gradient(135deg, var(--matte-black) 0%, rgba(232, 196, 196, 0.1) 100%);">
                        <div class="hero-container" style="grid-template-columns: 1fr;">
                            <div class="hero-content" style="text-align: center;">
                                <div class="hero-tagline" style="justify-content: center;">Testimonials</div>
                                <h1 class="hero-headline" style="font-size: 3rem;">${t.section_title || 'Client Love Stories'}</h1>
                            </div>
                        </div>
                    </section>
                    <section class="testimonials">
                        <div class="testimonials-container">
                            <div class="testimonials-grid">
                                ${(t.items || []).map(item => `
                                    <div class="testimonial">
                                        <div class="testimonial-rating">
                                            ${'<i class="fas fa-star"></i>'.repeat(item.rating || 5)}
                                        </div>
                                        <div class="testimonial-quote">${item.text}</div>
                                        <div class="testimonial-name">${item.name}</div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    </section>`;
            } else if (section === 'contact') {
                const c = sectionData.contact;
                html = `
                    <section class="hero" style="margin-top: 80px; min-height: 60vh; background: linear-gradient(135deg, var(--matte-black) 0%, rgba(232, 196, 196, 0.1) 100%);">
                        <div class="hero-container" style="grid-template-columns: 1fr;">
                            <div class="hero-content" style="text-align: center;">
                                <div class="hero-tagline" style="justify-content: center;">Contact</div>
                                <h1 class="hero-headline" style="font-size: 3rem;">${c.heading || 'Contact Us'}</h1>
                                <p class="hero-subheadline" style="max-width: 600px; margin: 0 auto;">${c.subheading || ''}</p>
                            </div>
                        </div>
                    </section>
                    <section class="contact">
                        <div class="contact-container">
                            <div class="contact-info">
                                <h2>${c.heading || 'Contact Us'}</h2>
                                <p>${c.subheading || ''}</p>
                                <div class="contact-details">
                                    ${c.phone ? `<div class="contact-detail">
                                        <div class="contact-detail-icon">
                                            <i class="fas fa-phone"></i>
                                        </div>
                                        <div class="contact-detail-content">
                                            <h4>Phone</h4>
                                            <p><a href="tel:${c.phone}">${c.phone}</a></p>
                                        </div>
                                    </div>` : ''}
                                    ${c.email ? `<div class="contact-detail">
                                        <div class="contact-detail-icon">
                                            <i class="fas fa-envelope"></i>
                                        </div>
                                        <div class="contact-detail-content">
                                            <h4>Email</h4>
                                            <p><a href="mailto:${c.email}">${c.email}</a></p>
                                        </div>
                                    </div>` : ''}
                                    ${c.address_1 ? `<div class="contact-detail">
                                        <div class="contact-detail-icon">
                                            <i class="fas fa-map-marker-alt"></i>
                                        </div>
                                        <div class="contact-detail-content">
                                            <h4>Address</h4>
                                            <p>${c.address_1}<br>${c.address_2 || ''}</p>
                                        </div>
                                    </div>` : ''}
                                </div>
                            </div>
                            <div class="contact-form">
                                <h3>Begin Your Beauty Journey</h3>
                                <form onsubmit="event.preventDefault(); alert('Thank you! We will be in touch soon.');">
                                    <div class="form-group">
                                        <label class="form-label">Name</label>
                                        <input type="text" required class="form-input" placeholder="Your name">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Email</label>
                                        <input type="email" required class="form-input" placeholder="your@email.com">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Phone</label>
                                        <input type="tel" class="form-input" placeholder="Your phone number">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Message</label>
                                        <textarea class="form-input form-textarea" placeholder="Tell us about your hair goals..."></textarea>
                                    </div>
                                    <button type="submit" class="form-submit">
                                        <i class="fas fa-paper-plane mr-2"></i>Send Message
                                    </button>
                                </form>
                            </div>
                        </div>
                    </section>`;
            }
            
            html += `
                <section class="services" style="background: var(--warm-white);">
                    <div class="services-container">
                        <div style="text-align: center;">
                            <a href="#" onclick="showHomePage()" class="btn-secondary" style="display: inline-flex; align-items: center;">
                                <i class="fas fa-arrow-left mr-2"></i>Back to Home
                            </a>
                        </div>
                    </div>
                </section>`;
            
            document.getElementById('page-content').innerHTML = html;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function showPageContent(pageSlug) {
            document.getElementById('home-content').style.display = 'none';
            document.getElementById('page-content').style.display = 'block';
            const shopEl2 = document.getElementById('shop-page-content');
            if (shopEl2) shopEl2.style.display = 'none';
            const blogEl2 = document.getElementById('blog-page-content');
            if (blogEl2) blogEl2.style.display = 'none';
            
            const service = servicePages.find(s => s.slug === pageSlug);
            if (!service) return showHomePage();
            
            const pageContent = service.page_content || {};
            const pageTitle = service.title;
            const heroText = pageContent.hero_text || pageTitle;
            const detail = pageContent.detail || `Learn more about our ${pageTitle.toLowerCase()} services and how we can help you achieve your beauty goals.`;
            const services = Array.isArray(pageContent.services) ? pageContent.services : (typeof pageContent.services === 'string' && pageContent.services ? pageContent.services.split(',').map(s => s.trim()) : []);

            document.getElementById('page-content').innerHTML = `
                <section class="hero" style="margin-top: 80px; min-height: 60vh; background: linear-gradient(135deg, var(--matte-black) 0%, rgba(232, 196, 196, 0.1) 100%);">
                    <div class="hero-container" style="grid-template-columns: 1fr;">
                        <div class="hero-content" style="text-align: center;">
                            <div class="hero-tagline" style="justify-content: center;">${pageTitle}</div>
                            <h1 class="hero-headline" style="font-size: 3rem;">${pageTitle}</h1>
                            <p class="hero-subheadline" style="max-width: 600px; margin: 0 auto;">${heroText}</p>
                        </div>
                    </div>
                </section>
                <section class="about">
                    <div class="about-container" style="max-width: 800px; text-align: center; grid-template-columns: 1fr; gap: 0;">
                        <div>
                            <h2 class="services-title" style="text-align: center;">Our ${pageTitle} Services</h2>
                            <p class="services-description" style="text-align: center; margin-bottom: 3rem;">${detail}</p>
                            ${services.length > 0 ? `
                            <div class="service-features" style="justify-content: center; max-width: 600px; margin: 0 auto;">
                                ${services.map(s => `
                                    <span class="service-feature" style="margin: 0.5rem;">${s}</span>
                                `).join('')}
                            </div>
                            ` : ''}
                        </div>
                    </div>
                </section>
                <section class="stats">
                    <div class="stats-container" style="grid-template-columns: 1fr; text-align: center;">
                        <div>
                            <div class="stat-number">Book</div>
                            <div class="stat-label">Your Consultation</div>
                        </div>
                    </div>
                </section>
                <section class="contact" style="padding: 4rem 0;">
                    <div class="contact-container" style="max-width: 600px; text-align: center; grid-template-columns: 1fr; gap: 0;">
                        <div>
                            <h2 style="text-align: center;">Ready to Transform Your Look?</h2>
                            <p style="text-align: center; margin-bottom: 2rem;">Contact us today for a consultation about your ${pageTitle.toLowerCase()} needs.</p>
                            <button onclick="openBookingModal()" class="btn-primary" style="margin: 0 auto;">
                                <i class="fas fa-calendar-check mr-2"></i>Book Consultation
                            </button>
                        </div>
                    </div>
                </section>
                <section class="services" style="background: var(--warm-white);">
                    <div class="services-container">
                        <div style="text-align: center;">
                            <a href="#" onclick="showHomePage()" class="btn-secondary" style="display: inline-flex; align-items: center;">
                                <i class="fas fa-arrow-left mr-2"></i>Back to Home
                            </a>
                        </div>
                    </div>
                </section>`;
            
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function openBookingModal() {
            document.getElementById('booking-modal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeBookingModal() {
            document.getElementById('booking-modal').classList.remove('active');
            document.body.style.overflow = 'auto';
            document.getElementById('booking-form').reset();
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('contact-form').addEventListener('submit', function(e) {
                e.preventDefault();
                const btn = this.querySelector('button[type="submit"]');
                const successMsg = document.getElementById('success-message');
                btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...';
                btn.disabled = true;
                setTimeout(() => {
                    successMsg.style.display = 'block';
                    this.reset();
                    setTimeout(() => successMsg.style.display = 'none', 5000);
                    btn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i>Send Message';
                    btn.disabled = false;
                }, 1000);
            });
        });

        function toggleBio() {
            const preview = document.getElementById('bio-preview');
            const full = document.getElementById('bio-full');
            const text = document.getElementById('bio-toggle-text');
            const icon = document.getElementById('bio-toggle-icon');
            
            if (full.classList.contains('about-bio-full')) {
                preview.style.display = 'none';
                full.style.display = 'block';
                full.classList.remove('about-bio-full');
                text.textContent = 'Show Less';
                icon.classList.replace('fa-chevron-down', 'fa-chevron-up');
            } else {
                preview.style.display = 'block';
                full.style.display = 'none';
                full.classList.add('about-bio-full');
                text.textContent = 'Read Full Bio';
                icon.classList.replace('fa-chevron-up', 'fa-chevron-down');
            }
        }
    </script>

<?php if (!empty($chatbot_active)): ?>
    <script>window.SITE_DATA = <?= json_encode($content) ?>;</script>
    <script src="/assets-sales/js/template-chatbot.js"></script>
<?php endif; ?>

<?php if (!empty($ecommerce_active)): ?>
    <script>window.SHOP_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#1A1A1A') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#E8C4C4') ?> };</script>
    <script src="/assets-sales/js/template-shop.js"></script>
<?php endif; ?>

<?php if (!empty($blog_active)): ?>
    <?php
    // For prospect previews, use mock data to avoid potential ID collision with real users
    if (!empty($page['is_prospect'])):
        $mockPosts = [
            [
                'id' => 1,
                'title' => 'The Art of Luxury Braiding',
                'excerpt' => 'Discover the intricate techniques and artistic vision behind our signature braiding services.',
                'content' => 'Luxury braiding is more than just a hairstyle - it\'s wearable art that combines traditional techniques with contemporary fashion.',
                'featured_image' => 'https://images.unsplash.com/photo-1562322140-8baeececf3df?w=800&h=400&fit=crop',
                'category_name' => 'Braiding Artistry',
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 weeks')),
                'published_at' => date('Y-m-d H:i:s', strtotime('-2 weeks'))
            ],
            [
                'id' => 2,
                'title' => 'Color Trends for the Modern Woman',
                'excerpt' => 'Explore the latest color techniques and trends that are defining beauty in the fashion world.',
                'content' => 'From subtle highlights to bold fashion colors, discover the perfect shade to express your unique style.',
                'featured_image' => 'https://images.unsplash.com/photo-1522336572526-e5ca450d26b2?w=800&h=400&fit=crop',
                'category_name' => 'Color & Trends',
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 month')),
                'published_at' => date('Y-m-d H:i:s', strtotime('-1 month'))
            ],
            [
                'id' => 3,
                'title' => 'Bridal Hair: Timeless Elegance',
                'excerpt' => 'Creating picture-perfect bridal looks that enhance your natural beauty and complement your wedding vision.',
                'content' => 'Your wedding day deserves a hairstyle that is both timeless and uniquely you. Let us create the perfect look.',
                'featured_image' => 'https://images.unsplash.com/photo-1546972971-5c09b0c5f1f1?w=800&h=400&fit=crop',
                'category_name' => 'Bridal Beauty',
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 weeks')),
                'published_at' => date('Y-m-d H:i:s', strtotime('-3 weeks'))
            ]
        ];
        $mockCategories = [
            ['name' => 'Braiding Artistry', 'slug' => 'braiding-artistry', 'post_count' => 5],
            ['name' => 'Color & Trends', 'slug' => 'color-trends', 'post_count' => 3],
            ['name' => 'Bridal Beauty', 'slug' => 'bridal-beauty', 'post_count' => 4],
            ['name' => 'Natural Hair Care', 'slug' => 'natural-hair-care', 'post_count' => 2]
        ];
    ?>
    <script>window.BLOG_DATA = { 
        user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, 
        primary_color: <?= json_encode($branding['primary_color'] ?? '#1A1A1A') ?>, 
        accent_color: <?= json_encode($branding['accent_color'] ?? '#E8C4C4') ?>,
        mock_posts: <?= json_encode($mockPosts) ?>,
        mock_categories: <?= json_encode($mockCategories) ?>
    };</script>
    <?php else: ?>
    <script>window.BLOG_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#1A1A1A') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#E8C4C4') ?> };</script>
    <?php endif; ?>
    <script src="/assets-sales/js/template-blog.js"></script>
<?php endif; ?>

<?php if (!empty($booking_active)): ?>
<script>
window.BOOKING_DATA = {
    user_id: <?= json_encode($page['user']['id'] ?? 0) ?>,
    username: <?= json_encode($page['user']['username'] ?? '') ?>,
    settings: <?= json_encode($booking_settings ?? []) ?>,
    primary_color: <?= json_encode($branding['primary_color'] ?? '#1A1A1A') ?>,
    accent_color: <?= json_encode($branding['accent_color'] ?? '#E8C4C4') ?>
};
</script>
<?php endif; ?>

</body>
</html>
