<?php
/**
 * Lawyers Prestige Landing Page Template
 * Luxury template with Cream & Navy aesthetic
 * Dynamic template that renders content from database
 */
require_once __DIR__ . '/../../assets/php/normalize_content.php';

// Default values
$defaults = [
    'meta' => [
        'business_name' => 'Prestige Legal Associates',
        'page_title' => 'Elite Legal Services | Prestige Legal Associates'
    ],
    'branding' => [
        'show_logo' => false,
        'logo_url' => '',
        'primary_color' => '#0D1B3E',
        'secondary_color' => '#1A2F5A',
        'accent_color' => '#C9A07A',
        'nav_icon' => 'fas fa-balance-scale'
    ],
    'hero' => [
        'tagline' => 'Excellence in Legal Advocacy',
        'headline' => 'Distinguished Legal Representation for Discerning Clients',
        'subheadline' => 'With decades of elite practice, we deliver sophisticated legal strategies tailored to the most complex matters.',
        'credentials' => [
            ['icon' => 'fas fa-certificate', 'text' => 'Bar Certified Attorney'],
            ['icon' => 'fas fa-clock', 'text' => '25+ Years Experience'],
            ['icon' => 'fas fa-trophy', 'text' => 'Peer Recognized Excellence']
        ],
        'cta_primary' => ['text' => 'Schedule Consultation', 'link' => '#contact'],
        'cta_secondary' => ['text' => 'Learn More'],
        'email' => 'contact@prestigelegal.com'
    ],
    'services' => [
        'section_title' => 'Our Practice Areas',
        'section_description' => 'Sophisticated legal solutions across multiple disciplines, delivered with unwavering commitment to excellence.',
        'items' => [
            [
                'icon' => 'fas fa-gavel', 
                'title' => 'Corporate Law', 
                'description' => 'Strategic counsel for complex corporate transactions and governance matters.', 
                'features' => ['Mergers & Acquisitions', 'Corporate Governance', 'Securities Regulation', 'Private Equity']
            ],
            [
                'icon' => 'fas fa-home', 
                'title' => 'Real Estate Law', 
                'description' => 'Premier legal services for luxury real estate transactions and development projects.', 
                'features' => ['High-Value Transactions', 'Development Projects', 'Property Litigation', 'Zoning & Land Use']
            ],
            [
                'icon' => 'fas fa-briefcase', 
                'title' => 'Estate Planning', 
                'description' => 'Comprehensive wealth preservation and legacy planning for distinguished families.', 
                'features' => ['Trust & Estate Planning', 'Wealth Preservation', 'Family Office Services', 'Philanthropic Planning']
            ],
            [
                'icon' => 'fas fa-users', 
                'title' => 'Family Law', 
                'description' => 'Discreet and sophisticated representation in complex family law matters.', 
                'features' => ['High-Asset Divorce', 'Prenuptial Agreements', 'Child Custody', 'Spousal Support']
            ]
        ]
    ],
    'about' => [
        'name' => 'Alexander Harrington',
        'title' => 'Founding Partner & Managing Attorney',
        'bio' => 'With over 25 years of distinguished practice, Mr. Harrington represents high-net-worth individuals and corporations in complex legal matters, combining sophisticated legal strategy with unwavering client advocacy.',
        'image_url' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=600&h=800&fit=crop',
        'credentials' => [
            ['icon' => 'fas fa-graduation-cap', 'title' => 'Juris Doctor, Magna Cum Laude', 'subtitle' => 'Top-tier law school graduate'],
            ['icon' => 'fas fa-balance-scale', 'title' => 'Bar Certified', 'subtitle' => 'Multiple state bar admissions'],
            ['icon' => 'fas fa-trophy', 'title' => 'Peer Recognition', 'subtitle' => 'Consistently rated by peers for excellence']
        ],
        'badges' => ['Bar Certified', '25+ Years', 'Peer Recognized']
    ],
    'contact' => [
        'heading' => 'Schedule a Confidential Consultation',
        'subheading' => 'Experience the distinction of premier legal representation',
        'phone' => '(212) 555-0123',
        'email' => 'contact@prestigelegal.com',
        'hours' => 'Monday-Friday: 9:00 AM - 6:00 PM',
        'address' => ['line1' => '887 Fifth Avenue', 'line2' => 'Manhattan, New York 10065']
    ],
    'footer' => [
        'message' => 'Distinguished legal counsel for discerning clients who demand excellence.'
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
                if (is_string($item['features'])) {
                    $item['features'] = array_values(array_filter(array_map('trim', explode(',', $item['features']))));
                } elseif (!is_array($item['features'])) {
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
$footer = $content['footer'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($meta['page_title'] ?? $meta['business_name']) ?></title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garant:wght@300;400;500;600;700&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: <?= htmlspecialchars($branding['primary_color']) ?>;
            --secondary: <?= htmlspecialchars($branding['secondary_color']) ?>;
            --accent: <?= htmlspecialchars($branding['accent_color']) ?>;
            --cream: #FAF7F2;
            --gold: #C9A07A;
            --navy: #0D1B3E;
            --light-navy: #1A2F5A;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Jost', sans-serif;
            background-color: var(--cream);
            color: var(--navy);
            line-height: 1.6;
        }
        
        .font-serif {
            font-family: 'Cormorant Garant', serif;
        }
        
        /* Navigation */
        .nav-container {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: transparent;
            backdrop-filter: blur(0px);
            transition: all 0.3s ease;
        }
        
        .nav-container.scrolled {
            background: rgba(250, 247, 242, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(13, 27, 62, 0.1);
        }
        
        .nav-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .nav-brand {
            font-family: 'Cormorant Garant', serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--navy);
            text-decoration: none;
            letter-spacing: -0.02em;
        }
        
        .nav-links {
            display: flex;
            align-items: center;
            gap: 2.5rem;
        }
        
        .nav-link {
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--navy);
            text-decoration: none;
            transition: color 0.3s ease;
            cursor: pointer;
        }
        
        .nav-link:hover {
            color: var(--gold);
        }
        
        .nav-cta {
            border: 2px solid var(--navy);
            padding: 0.75rem 1.5rem;
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--navy);
            text-decoration: none;
            transition: all 0.3s ease;
            cursor: pointer;
            background: transparent;
        }
        
        .nav-cta:hover {
            background: var(--navy);
            color: var(--cream);
        }
        
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--navy);
            cursor: pointer;
        }
        
        .mobile-menu {
            display: none;
            background: rgba(250, 247, 242, 0.98);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(13, 27, 62, 0.1);
            padding: 1rem 2rem;
        }
        
        .mobile-menu-link {
            display: block;
            padding: 0.75rem 0;
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--navy);
            text-decoration: none;
        }
        
        /* Hero Section */
        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            margin-top: 80px;
        }
        
        .hero-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
        }
        
        .hero-image-panel {
            position: relative;
            height: 100vh;
            background: var(--navy);
            overflow: hidden;
        }
        
        .hero-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.8;
        }
        
        .hero-content {
            padding: 4rem 0;
        }
        
        .hero-tagline {
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.15em;
            color: var(--gold);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }
        
        .hero-tagline::before {
            content: '';
            width: 60px;
            height: 1px;
            background: var(--gold);
            margin-right: 1.5rem;
        }
        
        .hero-headline {
            font-family: 'Cormorant Garant', serif;
            font-size: 3.5rem;
            font-weight: 700;
            line-height: 1.1;
            color: var(--navy);
            margin-bottom: 2rem;
            letter-spacing: -0.02em;
        }
        
        .hero-subheadline {
            font-family: 'Jost', sans-serif;
            font-size: 1.125rem;
            line-height: 1.7;
            color: var(--navy);
            opacity: 0.8;
            margin-bottom: 3rem;
            max-width: 500px;
        }
        
        .hero-credentials {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        
        .hero-credential {
            display: flex;
            align-items: center;
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            color: var(--navy);
            opacity: 0.7;
        }
        
        .hero-credential i {
            color: var(--gold);
            margin-right: 0.75rem;
        }
        
        .hero-cta {
            display: flex;
            gap: 1.5rem;
            flex-wrap: wrap;
        }
        
        .btn-primary {
            background: var(--navy);
            color: var(--cream);
            padding: 1rem 2rem;
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: var(--light-navy);
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: transparent;
            color: var(--navy);
            padding: 1rem 2rem;
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            text-decoration: none;
            border: 2px solid var(--navy);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-secondary:hover {
            background: var(--navy);
            color: var(--cream);
        }
        
        /* Services Section */
        .services {
            padding: 8rem 0;
            background: var(--cream);
        }
        
        .services-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .services-header {
            text-align: center;
            margin-bottom: 6rem;
        }
        
        .services-title {
            font-family: 'Cormorant Garant', serif;
            font-size: 3rem;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 1.5rem;
            letter-spacing: -0.02em;
        }
        
        .services-description {
            font-family: 'Jost', sans-serif;
            font-size: 1.125rem;
            line-height: 1.7;
            color: var(--navy);
            opacity: 0.8;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .services-list {
            display: grid;
            gap: 4rem;
        }
        
        .service-item {
            display: grid;
            grid-template-columns: 100px 1fr;
            gap: 3rem;
            align-items: start;
            padding: 3rem 0;
            border-bottom: 1px solid rgba(13, 27, 62, 0.1);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .service-item:hover {
            transform: translateX(20px);
        }
        
        .service-number {
            font-family: 'Cormorant Garant', serif;
            font-size: 4rem;
            font-weight: 700;
            color: var(--gold);
            line-height: 1;
            letter-spacing: -0.02em;
        }
        
        .service-content h3 {
            font-family: 'Cormorant Garant', serif;
            font-size: 2rem;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }
        
        .service-content p {
            font-family: 'Jost', sans-serif;
            font-size: 1rem;
            line-height: 1.7;
            color: var(--navy);
            opacity: 0.8;
            margin-bottom: 1.5rem;
        }
        
        .service-features {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .service-feature {
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            color: var(--navy);
            opacity: 0.6;
        }
        
        .service-feature::before {
            content: '•';
            color: var(--gold);
            margin-right: 0.5rem;
        }
        
        /* About Section */
        .about {
            padding: 8rem 0;
            background: var(--cream);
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
            border: 4px solid var(--gold);
            box-shadow: 0 20px 40px rgba(13, 27, 62, 0.2);
        }
        
        .about-content h2 {
            font-family: 'Cormorant Garant', serif;
            font-size: 3rem;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 2rem;
            letter-spacing: -0.02em;
        }
        
        .about-bio {
            font-family: 'Jost', sans-serif;
            font-size: 1.125rem;
            line-height: 1.7;
            color: var(--navy);
            opacity: 0.8;
            margin-bottom: 2rem;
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
            background: rgba(201, 160, 122, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1.5rem;
            flex-shrink: 0;
        }
        
        .about-credential-icon i {
            color: var(--gold);
            font-size: 1.25rem;
        }
        
        .about-credential-content h4 {
            font-family: 'Jost', sans-serif;
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 0.5rem;
        }
        
        .about-credential-content p {
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            color: var(--navy);
            opacity: 0.7;
        }
        
        .about-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 3rem;
        }
        
        .about-badge {
            background: rgba(13, 27, 62, 0.05);
            color: var(--navy);
            padding: 0.5rem 1rem;
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 500;
            border-radius: 20px;
            border: 1px solid rgba(13, 27, 62, 0.1);
        }
        
        /* Contact Section */
        .contact {
            padding: 8rem 0;
            background: var(--navy);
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
            font-family: 'Cormorant Garant', serif;
            font-size: 3rem;
            font-weight: 600;
            color: var(--cream);
            margin-bottom: 1.5rem;
            letter-spacing: -0.02em;
        }
        
        .contact-info p {
            font-family: 'Jost', sans-serif;
            font-size: 1.125rem;
            line-height: 1.7;
            color: var(--cream);
            opacity: 0.8;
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
            background: rgba(201, 160, 122, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .contact-detail-icon i {
            color: var(--gold);
            font-size: 1.25rem;
        }
        
        .contact-detail-content h4 {
            font-family: 'Jost', sans-serif;
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--cream);
            margin-bottom: 0.5rem;
        }
        
        .contact-detail-content p {
            font-family: 'Jost', sans-serif;
            font-size: 1rem;
            color: var(--cream);
            opacity: 0.8;
        }
        
        .contact-detail-content a {
            color: var(--cream);
            opacity: 0.8;
            text-decoration: none;
        }
        
        .contact-detail-content a:hover {
            opacity: 1;
        }
        
        .contact-form {
            background: rgba(250, 247, 242, 0.05);
            padding: 3rem;
            border-radius: 10px;
        }
        
        .contact-form h3 {
            font-family: 'Cormorant Garant', serif;
            font-size: 2rem;
            font-weight: 600;
            color: var(--cream);
            margin-bottom: 2rem;
            letter-spacing: -0.02em;
        }
        
        .form-group {
            margin-bottom: 2rem;
        }
        
        .form-label {
            display: block;
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--cream);
            opacity: 0.8;
            margin-bottom: 0.5rem;
        }
        
        .form-input {
            width: 100%;
            padding: 1rem 0;
            background: transparent;
            border: none;
            border-bottom: 1px solid rgba(250, 247, 242, 0.3);
            font-family: 'Jost', sans-serif;
            font-size: 1rem;
            color: var(--cream);
            outline: none;
            transition: border-color 0.3s ease;
        }
        
        .form-input:focus {
            border-bottom-color: var(--gold);
        }
        
        .form-input::placeholder {
            color: rgba(250, 247, 242, 0.5);
        }
        
        .form-textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .form-submit {
            background: var(--gold);
            color: var(--navy);
            padding: 1rem 2rem;
            font-family: 'Jost', sans-serif;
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
            background: rgba(201, 160, 122, 0.8);
        }
        
        /* Footer */
        .footer {
            background: var(--cream);
            padding: 4rem 0 2rem;
            border-top: 1px solid var(--gold);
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
            font-family: 'Cormorant Garant', serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }
        
        .footer-brand p {
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            line-height: 1.7;
            color: var(--navy);
            opacity: 0.7;
        }
        
        .footer-column h4 {
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--navy);
            margin-bottom: 1.5rem;
        }
        
        .footer-links {
            list-style: none;
        }
        
        .footer-links li {
            margin-bottom: 0.75rem;
        }
        
        .footer-links a {
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            color: var(--navy);
            opacity: 0.7;
            text-decoration: none;
            transition: opacity 0.3s ease;
        }
        
        .footer-links a:hover {
            opacity: 1;
        }
        
        .footer-bottom {
            grid-column: 1 / -1;
            text-align: center;
            padding-top: 2rem;
            margin-top: 2rem;
            border-top: 1px solid rgba(13, 27, 62, 0.1);
        }
        
        .footer-bottom p {
            font-family: 'Jost', sans-serif;
            font-size: 0.75rem;
            color: var(--navy);
            opacity: 0.5;
        }
        
        .footer-bottom a {
            color: var(--navy);
            opacity: 0.5;
            text-decoration: none;
        }
        
        .footer-bottom a:hover {
            opacity: 0.8;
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
                font-size: 2.5rem;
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
                font-size: 2rem;
            }
            
            .hero-subheadline {
                font-size: 1rem;
            }
            
            .services-title,
            .about-content h2,
            .contact-info h2 {
                font-size: 2rem;
            }
            
            .service-item {
                grid-template-columns: 60px 1fr;
                gap: 1.5rem;
            }
            
            .service-number {
                font-size: 2.5rem;
            }
        }
    </style>
</head>
<body>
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
                <?php if (!empty($services['items'])): ?>
                <a href="#services" class="nav-link">Services</a>
                <?php endif; ?>
                <?php if (!empty($about['bio'] ?? '') || !empty($about['name'] ?? '')): ?>
                <a href="#about" class="nav-link">About</a>
                <?php endif; ?>
                <?php if (!empty($blog_active)): ?>
                <a href="#blog" class="nav-link">Blog</a>
                <?php endif; ?>
                <?php if (!empty($ecommerce_active)): ?>
                <a href="#shop" class="nav-link">Shop</a>
                <?php endif; ?>
                <?php if (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? '')): ?>
                <a href="#contact" class="nav-link">Contact</a>
                <?php endif; ?>
                <a href="tel:<?= htmlspecialchars($contact['phone']) ?>" class="nav-cta">Call Now</a>
            </div>
            <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        <div id="mobile-menu" class="mobile-menu">
            <?php if (!empty($services['items'])): ?>
            <a href="#services" onclick="toggleMobileMenu()" class="mobile-menu-link">Services</a>
            <?php endif; ?>
            <?php if (!empty($about['bio'] ?? '') || !empty($about['name'] ?? '')): ?>
            <a href="#about" onclick="toggleMobileMenu()" class="mobile-menu-link">About</a>
            <?php endif; ?>
            <?php if (!empty($blog_active)): ?>
            <a href="#blog" onclick="toggleMobileMenu()" class="mobile-menu-link">Blog</a>
            <?php endif; ?>
            <?php if (!empty($ecommerce_active)): ?>
            <a href="#shop" onclick="toggleMobileMenu()" class="mobile-menu-link">Shop</a>
            <?php endif; ?>
            <?php if (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? '')): ?>
            <a href="#contact" onclick="toggleMobileMenu()" class="mobile-menu-link">Contact</a>
            <?php endif; ?>
            <a href="tel:<?= htmlspecialchars($contact['phone']) ?>" onclick="toggleMobileMenu()" class="nav-cta" style="margin-top: 1rem;">Call Now</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-container">
            <div class="hero-image-panel">
                <img src="https://images.unsplash.com/photo-1589391886645-d51941baf7fb?w=800&h=1200&fit=crop" alt="Legal Excellence" class="hero-image">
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
                        <i class="<?= htmlspecialchars($cred['icon'] ?? 'fas fa-check') ?>"></i>
                        <?= htmlspecialchars($cred['text']) ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <div class="hero-cta">
                    <a href="mailto:<?= htmlspecialchars($hero['email']) ?>" class="btn-primary">
                        <i class="fas fa-envelope mr-2"></i><?= htmlspecialchars($hero['cta_primary']['text']) ?>
                    </a>
                    <a href="#services" class="btn-secondary">
                        <?= htmlspecialchars($hero['cta_secondary']['text']) ?>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <?php if (!empty($services['items'])): ?>
    <section id="services" class="services">
        <div class="services-container">
            <div class="services-header">
                <h2 class="services-title"><?= htmlspecialchars($services['section_title']) ?></h2>
                <p class="services-description"><?= htmlspecialchars($services['section_description']) ?></p>
            </div>
            
            <div class="services-list">
                <?php foreach ($services['items'] as $index => $service): ?>
                <div class="service-item">
                    <div class="service-number"><?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?></div>
                    <div class="service-content">
                        <h3><?= htmlspecialchars($service['title']) ?></h3>
                        <p><?= htmlspecialchars($service['description']) ?></p>
                        <?php if (!empty($service['features'])): ?>
                        <div class="service-features">
                            <?php foreach ($service['features'] as $feature): ?>
                            <span class="service-feature"><?= htmlspecialchars($feature) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- About Section -->
    <?php if (!empty($about['bio'] ?? '') || !empty($about['name'] ?? '')): ?>
    <section id="about" class="about">
        <div class="about-container">
            <div class="about-image-container">
                <img src="<?= htmlspecialchars($about['image_url'] ?? $about['image'] ?? '') ?>" alt="<?= htmlspecialchars($about['name']) ?>" class="about-image">
            </div>
            <div class="about-content">
                <h2>Meet <?= htmlspecialchars($about['name']) ?></h2>
                <p class="about-bio"><?= htmlspecialchars($about['bio']) ?></p>
                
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
                
                <?php 
                $validBadges = array_filter($about['badges'] ?? [], function($b) {
                    return !empty($b);
                });
                if (!empty($validBadges)): 
                ?>
                <div class="about-badges">
                    <?php foreach ($validBadges as $badge): ?>
                    <span class="about-badge"><?= htmlspecialchars($badge) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

<?php if (!empty($blog_active)): ?>
    <!-- Blog Section -->
    <section id="blog" class="services" style="scroll-margin-top: 80px;">
        <div class="services-container">
            <div id="kf-blog"></div>
        </div>
    </section>
<?php endif; ?>

<?php if (!empty($ecommerce_active)): ?>
    <!-- Shop Section -->
    <section id="shop" class="services" style="scroll-margin-top: 80px;">
        <div class="services-container">
            <div id="kf-shop"></div>
        </div>
    </section>
<?php endif; ?>

    <!-- Contact Section -->
    <?php if (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? '')): ?>
    <section id="contact" class="contact">
        <div class="contact-container">
            <div class="contact-info">
                <h2><?= htmlspecialchars($contact['heading']) ?></h2>
                <p><?= htmlspecialchars($contact['subheading']) ?></p>
                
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
                            <p><?= htmlspecialchars($contact['address']['line1']) ?><br><?= htmlspecialchars($contact['address']['line2']) ?></p>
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
                <h3>Get In Touch</h3>
                <form id="contact-form">
                    <div class="form-group">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" required class="form-input" placeholder="Your name">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" required class="form-input" placeholder="your@email.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="tel" name="phone" class="form-input" placeholder="Your phone number">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Message</label>
                        <textarea name="message" class="form-input form-textarea" placeholder="How can we help you?"></textarea>
                    </div>
                    <button type="submit" class="form-submit">
                        <i class="fas fa-paper-plane mr-2"></i>Send Message
                    </button>
                </form>
                <div id="success-message" style="display: none; margin-top: 1rem; padding: 1rem; background: rgba(201, 160, 122, 0.1); border-radius: 5px; color: var(--cream); font-family: 'Jost', sans-serif; font-size: 0.875rem;">
                    Thank you! Your message has been sent.
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-brand">
                <h3><?= htmlspecialchars($meta['business_name']) ?></h3>
                <p><?= htmlspecialchars($footer['message'] ?? 'Distinguished legal counsel for discerning clients who demand excellence.') ?></p>
            </div>
            <div class="footer-column">
                <h4>Quick Links</h4>
                <ul class="footer-links">
                    <?php if (!empty($services['items'])): ?>
                    <li><a href="#services">Services</a></li>
                    <?php endif; ?>
                    <?php if (!empty($about['bio'] ?? '') || !empty($about['name'] ?? '')): ?>
                    <li><a href="#about">About Us</a></li>
                    <?php endif; ?>
                    <?php if (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? '')): ?>
                    <li><a href="#contact">Contact</a></li>
                    <?php endif; ?>
                    <?php if (!empty($ecommerce_active)): ?>
                    <li><a href="#shop">Shop</a></li>
                    <?php endif; ?>
                    <?php if (!empty($blog_active)): ?>
                    <li><a href="#blog">Blog</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Our Services</h4>
                <ul class="footer-links">
                    <?php foreach ($services['items'] as $service): ?>
                    <li><a href="#services"><?= htmlspecialchars($service['title']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Contact Us</h4>
                <ul class="footer-links">
                    <li><a href="tel:<?= htmlspecialchars($contact['phone']) ?>"><?= htmlspecialchars($contact['phone']) ?></a></li>
                    <li><a href="mailto:<?= htmlspecialchars($contact['email']) ?>"><?= htmlspecialchars($contact['email']) ?></a></li>
                    <li><?= htmlspecialchars($contact['address']['line1']) ?><br><?= htmlspecialchars($contact['address']['line2']) ?></li>
                </ul>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($meta['business_name']) ?>. All rights reserved.</p>
                <p>Powered by <a href="https://kfdigitals.com">KF Digitals</a></p>
            </div>
        </div>
    </footer>

    <script>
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

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // Contact form submission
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

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.nav-container') && !e.target.closest('.mobile-menu-toggle')) {
                const mobileMenu = document.getElementById('mobile-menu');
                if (mobileMenu) {
                    mobileMenu.classList.remove('active');
                }
            }
        });
    </script>

<?php if (!empty($chatbot_active)): ?>
    <script>window.SITE_DATA = <?= json_encode($content) ?>;</script>
    <script src="/assets-sales/js/template-chatbot.js"></script>
<?php endif; ?>

<?php if (!empty($ecommerce_active)): ?>
    <script>window.SHOP_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#0D1B3E') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#C9A07A') ?> };</script>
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
        primary_color: <?= json_encode($branding['primary_color'] ?? '#0D1B3E') ?>, 
        accent_color: <?= json_encode($branding['accent_color'] ?? '#C9A07A') ?>,
        mock_posts: <?= json_encode($mockPosts) ?>,
        mock_categories: <?= json_encode($mockCategories) ?>
    };</script>
    <?php else: ?>
    <script>window.BLOG_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#0D1B3E') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#C9A07A') ?> };</script>
    <?php endif; ?>
    <script src="/assets-sales/js/template-blog.js"></script>
<?php endif; ?>

</body>
</html>
