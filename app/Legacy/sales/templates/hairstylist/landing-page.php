<?php
/**
 * Hairstylist Landing Page Template
 * Luxury salon template with Blush/Rose & Matte Black aesthetic
 * Dynamic template that renders content from database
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
        'cta_primary' => ['text' => 'Call Now', 'link' => 'tel:(555) 987-6543'],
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
                'features' => ['Custom Braiding Designs', 'Protective Styling', 'Artistic Installations', 'Maintenance Education']
            ],
            [
                'icon' => 'fas fa-palette',
                'title' => 'Color & Treatments',
                'slug' => 'color-treatments',
                'description' => 'Premium color services using the finest products and techniques to achieve vibrant, healthy, and long-lasting results that complement your unique style.',
                'features' => ['Custom Color Formulation', 'Gloss & Shine Treatments', 'Color Correction', 'Hair Health Analysis']
            ],
            [
                'icon' => 'fas fa-gem',
                'title' => 'Bridal & Special Occasions',
                'slug' => 'bridal-occasions',
                'description' => 'Exquisite styling for your most important moments, creating timeless looks that enhance your natural beauty and complement your vision.',
                'features' => ['Bridal Trial Sessions', 'On-Location Styling', 'Accessory Coordination', 'Touch-Up Services']
            ],
            [
                'icon' => 'fas fa-leaf',
                'title' => 'Natural Hair Care',
                'slug' => 'natural-hair-care',
                'description' => 'Specialized care for natural hair textures, focusing on health, growth, and styling that celebrates and enhances your natural beauty.',
                'features' => ['Natural Texture Analysis', 'Growth Treatments', 'Protective Styling', 'Product Education']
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

// Page structure configuration
$aboutConfig        = $content['page_structure']['about']        ?? ['show_on_homepage' => true, 'show_as_page' => false];
$testimonialsConfig = $content['page_structure']['testimonials'] ?? ['show_on_homepage' => true, 'show_as_page' => false];
$contactConfig      = $content['page_structure']['contact']      ?? ['show_on_homepage' => true, 'show_as_page' => false];
$pageStructure = [
    'about'        => $aboutConfig,
    'testimonials' => $testimonialsConfig,
    'contact'      => $contactConfig
];

// Navigation settings
$navigation = $navigation ?? [];
$dropdownSection = $dropdownSection ?? 'services'; // 'services' or 'about'

// Custom pages
$customPages = $customPages ?? [];

// Testimonials filtered once — drives both nav link and section visibility
$validTestimonials = array_filter($testimonials['items'] ?? [], function($t) {
    return is_array($t) && !empty($t['name']) && !empty($t['text']);
});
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
        html { scroll-behavior: smooth; }
        section[id], #home { scroll-margin-top: 88px; }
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
        
        /* ABOUT - Soft Editorial Layout */
        .about {
            padding: 7rem 0; background: linear-gradient(135deg, #FDF8F5 0%, #F8E2E2 100%);
        }
        .about-container {
            max-width: 1400px; margin: 0 auto; padding: 0 2rem;
            display: grid; grid-template-columns: 1fr 1fr;
            gap: 5rem; align-items: center;
        }
        .about-image-container { position: relative; }
        .about-image {
            width: 100%; height: 550px; object-fit: cover;
            border-radius: 20px; box-shadow: 0 15px 35px rgba(232,196,196,0.2);
        }
        .about-content h2 {
            font-family: 'DM Serif Display', serif; font-size: 2.8rem;
            font-weight: 600; color: var(--matte-black); margin-bottom: 1.5rem;
        }
        .about-bio {
            font-family: 'Poppins', sans-serif; font-size: 1.05rem;
            line-height: 1.7; color: var(--matte-black); opacity: 0.8;
            margin-bottom: 1.5rem;
        }
        .about-bio-full { display: none; }
        .about-credentials { margin-top: 2rem; }
        .about-credential {
            display: flex; align-items: center; gap: 1rem;
            padding: 1rem 0; border-bottom: 1px solid rgba(232,196,196,0.2);
        }
        .about-credential:last-child { border-bottom: none; }
        .about-credential-icon {
            width: 45px; height: 45px; background: var(--blush);
            border-radius: 50%; display: flex; align-items: center;
            justify-content: center; flex-shrink: 0;
        }
        .about-credential-icon i { color: var(--matte-black); font-size: 1rem; }
        .about-credential-content h4 {
            font-family: 'Poppins', sans-serif; font-size: 0.95rem;
            font-weight: 600; color: var(--matte-black); margin-bottom: 0.2rem;
        }
        .about-credential-content p {
            font-family: 'Poppins', sans-serif; font-size: 0.85rem;
            color: var(--matte-black); opacity: 0.6;
        }
        .about-badges {
            display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 2rem;
        }
        .about-badge {
            background: rgba(232,196,196,0.15); color: var(--matte-black);
            padding: 0.4rem 1rem; font-family: 'Poppins', sans-serif;
            font-size: 0.8rem; font-weight: 600; border-radius: 15px;
            border: 1px solid rgba(232,196,196,0.3);
        }
        .bio-toggle {
            font-family: 'Poppins', sans-serif; font-size: 0.85rem;
            font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.08em; color: var(--blush);
            cursor: pointer; text-decoration: none;
            display: inline-flex; align-items: center; gap: 0.5rem;
            margin-top: 1rem;
        }
        
        /* STATS - Soft Rose Bar */
        .stats {
            padding: 4rem 0; background: var(--blush);
        }
        .stats-container {
            max-width: 1200px; margin: 0 auto; padding: 0 2rem;
            display: grid; grid-template-columns: repeat(3, 1fr);
            gap: 3rem; text-align: center;
        }
        .stat-number {
            font-family: 'DM Serif Display', serif; font-size: 3.5rem;
            font-weight: 700; color: var(--matte-black); margin-bottom: 0.5rem;
            letter-spacing: -0.02em;
        }
        .stat-label {
            font-family: 'Poppins', sans-serif; font-size: 0.85rem;
            font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.08em; color: var(--matte-black); opacity: 0.8;
        }
        
        /* TESTIMONIALS - Floating Bubbles */
        .testimonials {
            padding: 7rem 0; background: var(--warm-white);
        }
        .testimonials-container {
            max-width: 1200px; margin: 0 auto; padding: 0 2rem;
        }
        .testimonials-header {
            text-align: center; margin-bottom: 4rem;
        }
        .testimonials-title {
            font-family: 'DM Serif Display', serif; font-size: 3rem;
            font-weight: 600; color: var(--matte-black); margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }
        .testimonials-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }
        .testimonial {
            background: var(--warm-white); padding: 2rem;
            border-radius: 20px; border: 2px solid var(--blush);
            text-align: center; position: relative; transition: all 0.3s ease;
        }
        .testimonial:hover {
            transform: translateY(-8px); box-shadow: 0 15px 35px rgba(232,196,196,0.25);
        }
        .testimonial-quote {
            font-family: 'DM Serif Display', serif; font-size: 1.1rem;
            font-style: italic; line-height: 1.6; color: var(--matte-black);
            margin-bottom: 1.5rem; position: relative;
        }
        .testimonial-quote::before {
            content: '“'; font-family: 'DM Serif Display', serif;
            font-size: 2.5rem; color: var(--blush); position: absolute;
            top: -0.8rem; left: -0.5rem; opacity: 0.3;
        }
        .testimonial-rating {
            display: flex; justify-content: center; gap: 0.2rem;
            margin-bottom: 1rem;
        }
        .testimonial-rating i { color: var(--blush); font-size: 0.9rem; }
        .testimonial-name {
            font-family: 'Poppins', sans-serif; font-size: 0.85rem;
            font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.08em; color: var(--matte-black); opacity: 0.8;
        }
        
        /* CONTACT - Blush Form */
        .contact {
            padding: 7rem 0; background: linear-gradient(135deg, #F8E2E2 0%, #FDF8F5 100%);
        }
        .contact-container {
            max-width: 900px; margin: 0 auto; padding: 0 2rem;
            text-align: center;
        }
        .contact-header {
            margin-bottom: 3rem;
        }
        .contact-header h2 {
            font-family: 'DM Serif Display', serif; font-size: 2.5rem;
            font-weight: 600; color: var(--matte-black); margin-bottom: 1rem;
        }
        .contact-header p {
            font-family: 'Poppins', sans-serif; font-size: 1.05rem;
            line-height: 1.6; color: var(--matte-black); opacity: 0.8;
            max-width: 600px; margin: 0 auto;
        }
        .contact-form {
            background: var(--warm-white); padding: 3rem;
            border-radius: 20px; border: 2px solid var(--blush);
            box-shadow: 0 10px 30px rgba(232,196,196,0.2);
        }
        .form-row {
            display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .form-group { margin-bottom: 1.5rem; text-align: left; }
        .form-group.full { grid-column: 1 / -1; }
        .form-label {
            display: block; font-family: 'Poppins', sans-serif;
            font-size: 0.8rem; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.08em; color: var(--matte-black); opacity: 0.7;
            margin-bottom: 0.5rem;
        }
        .form-input {
            width: 100%; padding: 1rem; background: rgba(232,196,196,0.1);
            border: 1px solid rgba(232,196,196,0.3); border-radius: 10px;
            font-family: 'Poppins', sans-serif; font-size: 1rem;
            color: var(--matte-black); outline: none; transition: all 0.3s ease;
        }
        .form-input:focus { border-color: var(--blush); background: rgba(232,196,196,0.15); }
        .form-input::placeholder { color: rgba(26,26,26,0.4); }
        textarea.form-input { min-height: 120px; resize: vertical; }
        .form-submit {
            background: var(--blush); color: var(--matte-black);
            padding: 1rem 2rem; font-family: 'Poppins', sans-serif;
            font-size: 0.875rem; font-weight: 600; text-transform: uppercase;
            letter-spacing: 0.08em; border: none; cursor: pointer;
            transition: all 0.3s ease; width: 100%; border-radius: 25px;
        }
        .form-submit:hover { background: var(--matte-black); color: var(--warm-white); transform: translateY(-2px); }
        
        /* FOOTER - Minimal Strip */
        .footer {
            background: var(--warm-white); border-top: 1px solid var(--blush);
            padding: 3rem 0 2rem;
        }
        .footer-inner {
            max-width: 1400px; margin: 0 auto; padding: 0 2rem;
            text-align: center;
        }
        .footer-brand-name {
            font-family: 'DM Serif Display', serif; font-size: 1.5rem;
            font-weight: 600; color: var(--matte-black); margin-bottom: 0.5rem;
        }
        .footer-message {
            font-family: 'Poppins', sans-serif; font-size: 0.9rem;
            color: var(--matte-black); opacity: 0.6; max-width: 500px;
            margin: 0 auto 1.5rem; line-height: 1.6;
        }
        .footer-divider {
            width: 60px; height: 1px; background: var(--blush);
            margin: 0 auto 1.5rem;
        }
        .footer-bottom-text {
            font-family: 'Poppins', sans-serif; font-size: 0.75rem;
            color: var(--matte-black); opacity: 0.4;
        }
        .footer-bottom-text a { color: var(--matte-black); opacity: 0.5; text-decoration: none; }
        .footer-bottom-text a:hover { opacity: 0.8; color: var(--blush); }
        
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
        
        /* Responsive */
        @media (max-width: 1024px) {
            .hero-headline { font-size: 3.5rem; }
            .services-grid { grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
            .about-container { grid-template-columns: 1fr; gap: 3rem; }
            .stats-container { grid-template-columns: repeat(3, 1fr); gap: 2rem; }
            .testimonials-grid { grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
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
                    <a href="#home" class="nav-link">Home</a>
                    <a href="#services" class="nav-link">Services</a>
                    <?php if ($aboutConfig['show_on_homepage'] && (!empty($about['bio'] ?? '') || !empty($about['name'] ?? ''))): ?>
                    <a href="#about" class="nav-link">About</a>
                    <?php endif; ?>
                    <?php if (!empty($validTestimonials) && $testimonialsConfig['show_on_homepage']): ?>
                    <a href="#testimonials" class="nav-link">Testimonials</a>
                    <?php endif; ?>
                    <?php if ($contactConfig['show_on_homepage']): ?>
                    <a href="#contact" class="nav-link">Contact</a>
                    <?php endif; ?>
                    <?php if (!empty($ecommerce_active)): ?>
                    <a href="#shop" class="nav-link">Shop</a>
                    <?php endif; ?>
                    <?php if (!empty($blog_active)): ?>
                    <a href="#blog" class="nav-link">Blog</a>
                    <?php endif; ?>
                    <a href="tel:(555) 987-6543" class="nav-cta">Call Now</a>
                </div>
                <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
            <div id="mobile-menu" class="mobile-menu">
                <a href="#home" onclick="toggleMobileMenu()" class="mobile-menu-link">Home</a>
                <a href="#services" onclick="toggleMobileMenu()" class="mobile-menu-link">Services</a>
                <?php if ($aboutConfig['show_on_homepage'] && (!empty($about['bio'] ?? '') || !empty($about['name'] ?? ''))): ?>
                <a href="#about" onclick="toggleMobileMenu()" class="mobile-menu-link">About</a>
                <?php endif; ?>
                <?php if (!empty($validTestimonials) && $testimonialsConfig['show_on_homepage']): ?>
                <a href="#testimonials" onclick="toggleMobileMenu()" class="mobile-menu-link">Testimonials</a>
                <?php endif; ?>
                <?php if ($contactConfig['show_on_homepage']): ?>
                <a href="#contact" onclick="toggleMobileMenu()" class="mobile-menu-link">Contact</a>
                <?php endif; ?>
                <?php if (!empty($ecommerce_active)): ?>
                <a href="#shop" onclick="toggleMobileMenu()" class="mobile-menu-link">Shop</a>
                <?php endif; ?>
                <?php if (!empty($blog_active)): ?>
                <a href="#blog" onclick="toggleMobileMenu()" class="mobile-menu-link">Blog</a>
                <?php endif; ?>
                <a href="tel:(555) 987-6543" onclick="toggleMobileMenu()" class="nav-cta" style="margin-top: 1rem;">Call Now</a>
            </div>
        </nav>

        <!-- Main Home Content -->
        <div id="home">
            <!-- HERO - Soft Glam Editorial -->
            <section class="hero">
                <div class="hero-container">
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
            </section>

            <?php if (!empty($services['items'])): ?>
            <!-- SERVICES - Pill-Shaped Cards Grid -->
            <section id="services" class="services">
                <div class="services-container">
                    <div class="services-header">
                        <h2 class="services-title"><?= htmlspecialchars($services['section_title']) ?></h2>
                        <p class="services-description"><?= htmlspecialchars($services['section_description']) ?></p>
                    </div>
                    <div class="services-grid">
                        <?php foreach ($services['items'] as $service): ?>
                        <div class="service-card">
                            <div class="service-icon">
                                <i class="<?= htmlspecialchars($service['icon']) ?>"></i>
                            </div>
                            <h3 class="service-title"><?= htmlspecialchars($service['title']) ?></h3>
                            <p class="service-description"><?= htmlspecialchars($service['description']) ?></p>
                            <?php if (!empty($service['features'])): ?>
                            <div class="service-features">
                                <?php foreach ($service['features'] as $feature): ?>
                                <span class="service-feature"><?= htmlspecialchars($feature) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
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

            <?php if (!empty($validTestimonials) && ($testimonialsConfig['show_on_homepage'])): ?>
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
            <!-- CONTACT - Blush Form -->
            <section id="contact" class="contact">
                <div class="contact-container">
                    <div class="contact-header">
                        <h2><?= htmlspecialchars($contact['heading'] ?? 'Begin Your Beauty Journey') ?></h2>
                        <p><?= htmlspecialchars($contact['subheading'] ?? 'Schedule your personalized consultation and discover the Aria Montrose difference.') ?></p>
                    </div>
                    <div class="contact-form">
                        <form onsubmit="event.preventDefault(); alert('Thank you! We will be in touch soon.');">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Name</label>
                                    <input type="text" class="form-input" placeholder="Your name" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-input" placeholder="your@email.com" required>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" class="form-input" placeholder="Your phone number">
                                </div>
                                <div class="form-group full">
                                    <label class="form-label">Message</label>
                                    <textarea class="form-input" rows="4" placeholder="Tell us about your hair goals..."></textarea>
                                </div>
                            </div>
                            <button type="submit" class="form-submit">
                                <i class="fas fa-paper-plane mr-2"></i>Send Message
                            </button>
                        </form>
                    </div>
                </div>
            </section>
            <?php endif; ?>
        </div>

        <?php if (!empty($ecommerce_active)): ?>
        <!-- Shop Section -->
        <section id="shop">
            <div id="kf-shop"></div>
        </section>
        <?php endif; ?>

        <?php if (!empty($blog_active)): ?>
        <!-- Blog Section -->
        <section id="blog">
            <div id="kf-blog"></div>
        </section>
        <?php endif; ?>

        <!-- FOOTER - Minimal Strip -->
        <footer class="footer">
            <div class="footer-inner">
                <div class="footer-brand-name"><?= htmlspecialchars($meta['business_name']) ?></div>
                <p class="footer-message"><?= htmlspecialchars($footer['message'] ?? 'Where beauty meets artistry, and every client leaves feeling transformed, confident, and beautiful.') ?></p>
                <div class="footer-divider"></div>
                <p class="footer-bottom-text">&copy; <?= date('Y') ?> <?= htmlspecialchars($meta['business_name']) ?>. All rights reserved. &nbsp;|&nbsp; Powered by <a href="https://kfdigitals.com" target="_blank">KF Digitals</a></p>
            </div>
        </footer>

    </div>

    <script>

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

        document.addEventListener('click', function(e) {
            // Close mobile menu when clicking outside
            if (!e.target.closest('.nav-container') && !e.target.closest('.mobile-menu-toggle')) {
                const mobileMenu = document.getElementById('mobile-menu');
                if (mobileMenu) {
                    mobileMenu.classList.remove('active');
                }
            }
        });

        function openBookingModal() {
            document.getElementById('booking-modal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeBookingModal() {
            document.getElementById('booking-modal').classList.remove('active');
            document.body.style.overflow = 'auto';
            document.getElementById('booking-form').reset();
        }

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
