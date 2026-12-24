<?php
/**
 * Lawyers Prestige Full Site Template (5 Pages)
 * Luxury template with Cream & Navy aesthetic
 * Dynamic template that renders content from database
 * Pages: Home, + 4 Service Pages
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
                'slug' => 'corporate-law',
                'description' => 'Strategic counsel for complex corporate transactions and governance matters.', 
                'features' => ['Mergers & Acquisitions', 'Corporate Governance', 'Securities Regulation', 'Private Equity'],
                'page_content' => [
                    'hero_text' => 'Elite Corporate Legal Services',
                    'detail' => 'Our corporate practice provides sophisticated counsel for high-stakes transactions, governance matters, and regulatory compliance.',
                    'services' => ['Mergers & Acquisitions Advisory', 'Corporate Governance', 'Securities Regulation', 'Private Equity & Venture Capital', 'Corporate Restructuring']
                ]
            ],
            [
                'icon' => 'fas fa-home', 
                'title' => 'Real Estate Law', 
                'slug' => 'real-estate',
                'description' => 'Premier legal services for luxury real estate transactions and development projects.', 
                'features' => ['High-Value Transactions', 'Development Projects', 'Property Litigation', 'Zoning & Land Use'],
                'page_content' => [
                    'hero_text' => 'Luxury Real Estate Legal Expertise',
                    'detail' => 'Specialized representation for premium real estate transactions, development projects, and complex property matters.',
                    'services' => ['Luxury Property Transactions', 'Commercial Development', 'Zoning & Land Use', 'Property Litigation', 'Real Estate Investment']
                ]
            ],
            [
                'icon' => 'fas fa-briefcase', 
                'title' => 'Estate Planning', 
                'slug' => 'estate-planning',
                'description' => 'Comprehensive wealth preservation and legacy planning for distinguished families.', 
                'features' => ['Trust & Estate Planning', 'Wealth Preservation', 'Family Office Services', 'Philanthropic Planning'],
                'page_content' => [
                    'hero_text' => 'Sophisticated Estate Planning',
                    'detail' => 'Tailored strategies for wealth preservation, legacy planning, and family office services for high-net-worth individuals.',
                    'services' => ['Complex Trust Structures', 'Family Office Services', 'Wealth Preservation', 'Philanthropic Planning', 'Succession Planning']
                ]
            ],
            [
                'icon' => 'fas fa-users', 
                'title' => 'Family Law', 
                'slug' => 'family-law',
                'description' => 'Discreet and sophisticated representation in complex family law matters.', 
                'features' => ['High-Asset Divorce', 'Prenuptial Agreements', 'Child Custody', 'Spousal Support'],
                'page_content' => [
                    'hero_text' => 'Distinguished Family Law Advocacy',
                    'detail' => 'Confidential and strategic representation for complex family law matters with sensitivity and discretion.',
                    'services' => ['High-Asset Divorce', 'Prenuptial & Postnuptial Agreements', 'Child Custody & Support', 'Spousal Support', 'Domestic Relations']
                ]
            ]
        ]
    ],
    'about' => [
        'name' => 'Alexander Harrington',
        'title' => 'Founding Partner & Managing Attorney',
        'bio' => 'With over 25 years of distinguished practice, Mr. Harrington represents high-net-worth individuals and corporations in complex legal matters, combining sophisticated legal strategy with unwavering client advocacy.',
        'bio_full' => 'Alexander Harrington brings a quarter-century of elite legal experience to every client matter. After graduating with honors from a top-tier law school, he began his career at a prestigious international firm before establishing Prestige Legal Associates. His practice focuses on complex corporate transactions, high-stakes litigation, and sophisticated estate planning for distinguished clients. Mr. Harrington is frequently sought after for his strategic counsel and has been recognized by peers for his exceptional legal acumen and client service.',
        'image_url' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=600&h=800&fit=crop',
        'credentials' => [
            ['icon' => 'fas fa-graduation-cap', 'title' => 'Juris Doctor, Magna Cum Laude', 'subtitle' => 'Top-tier law school graduate'],
            ['icon' => 'fas fa-balance-scale', 'title' => 'Bar Certified', 'subtitle' => 'Multiple state bar admissions'],
            ['icon' => 'fas fa-trophy', 'title' => 'Peer Recognition', 'subtitle' => 'Consistently rated by peers for excellence']
        ],
        'badges' => ['Bar Certified', '25+ Years', 'Peer Recognized']
    ],
    'testimonials' => [
        'section_title' => 'Client Perspectives',
        'items' => [
            ['name' => 'Jonathan Sterling', 'text' => 'Mr. Harrington\'s strategic counsel was invaluable during our complex acquisition. His attention to detail and sophisticated approach exceeded all expectations.', 'rating' => 5, 'type' => 'Corporate Client'],
            ['name' => 'Victoria Kensington', 'text' => 'The discretion and expertise demonstrated in our family matter was exceptional. The outcome was precisely what we had hoped for.', 'rating' => 5, 'type' => 'Family Law Client'],
            ['name' => 'Marcus Wellington', 'text' => 'Outstanding guidance on our estate planning needs. The comprehensive approach provided peace of mind for our family\'s future.', 'rating' => 5, 'type' => 'Estate Planning Client']
        ]
    ],
    'stats' => [
        'years_experience' => 25,
        'cases_won' => 750,
        'success_rate' => 99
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

// Re-apply prospect's top-level section values so empty strings stay empty
// (array_replace_recursive already does this for scalars, but we need to
//  handle the case where prospect has fewer array items than defaults)
if (!empty($page)) {
    // For services items: use only prospect's actual data, no position-based defaults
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
                } elseif (strpos($item['icon'], ' ') === false) {
                    // Bare icon name like 'home' → 'fas fa-home'
                    $item['icon'] = 'fas fa-' . $item['icon'];
                }
                if (!isset($item['features'])) {
                    $item['features'] = [];
                } elseif (is_string($item['features'])) {
                    $item['features'] = array_values(array_filter(array_map('trim', explode(',', $item['features']))));
                } elseif (!is_array($item['features'])) {
                    $item['features'] = [];
                }
                // Auto-generate page_content for full-site service detail pages
                if (!isset($item['page_content']) || empty($item['page_content'])) {
                    $svcTitle = $item['title'] ?? 'Our Service';
                    $svcDesc = $item['description'] ?? '';
                    $item['page_content'] = [
                        'hero_text' => $svcTitle,
                        'detail' => !empty($svcDesc) ? $svcDesc : 'Professional ' . $svcTitle . ' services tailored to your needs.',
                        'services' => $item['features']
                    ];
                } else {
                    // Normalize page_content.services from comma string to array
                    if (isset($item['page_content']['services']) && is_string($item['page_content']['services'])) {
                        $item['page_content']['services'] = array_values(array_filter(array_map('trim', explode(',', $item['page_content']['services']))));
                    }
                }
                $content['services']['items'][] = $item;
            }
        }
    }
    // For testimonials: only preserve prospect data if it has actual items with content
    // Check both testimonials.items (native format) and _testimonials_with_meta (from normalizer)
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
    // For stats: use prospect's stats structure as-is
    if (isset($page['stats'])) {
        $content['stats'] = array_replace_recursive($defaults['stats'], $page['stats']);
    }
}

// Extract for easier access
$footer = $content['footer'] ?? [];
$meta = $content['meta'] ?? [];
$branding = $content['branding'] ?? [];
$hero = $content['hero'];
$services = $content['services'];
$about = $content['about'];
$testimonials = $content['testimonials'];
$stats = $content['stats'];
$contact = $content['contact'];

if (!isset($hero['credentials']) || !is_array($hero['credentials'])) {
    $hero['credentials'] = [];
}

if (!isset($services['items']) || !is_array($services['items'])) {
    $services['items'] = [];
}

foreach ($services['items'] as &$serviceItem) {
    if (!isset($serviceItem['features'])) {
        $serviceItem['features'] = [];
    } elseif (is_string($serviceItem['features'])) {
        $serviceItem['features'] = array_values(array_filter(array_map('trim', explode(',', $serviceItem['features']))));
    } elseif (!is_array($serviceItem['features'])) {
        $serviceItem['features'] = [];
    }
}
unset($serviceItem);

if (!isset($about['credentials']) || !is_array($about['credentials'])) {
    $about['credentials'] = [];
}

if (!isset($about['badges'])) {
    $about['badges'] = [];
} elseif (is_string($about['badges'])) {
    $about['badges'] = array_values(array_filter(array_map('trim', explode(',', $about['badges']))));
} elseif (!is_array($about['badges'])) {
    $about['badges'] = [];
}

// Ensure testimonials items is always an array
// Check if it's not set, not an array, or is an empty array
// Resolve testimonials via the shared helper — user items first, demo items
// in builder previews, nothing on live renders.
$testimonials['items'] = template_testimonial_items($page, $defaults['testimonials']['items'] ?? []);

// Page structure toggles - controls which sections appear on homepage vs as separate pages
$pageStructure = $content['page_structure'] ?? [];
$aboutConfig = $pageStructure['about'] ?? ['show_on_homepage' => true, 'show_as_page' => false];
$testimonialsConfig = $pageStructure['testimonials'] ?? ['show_on_homepage' => true, 'show_as_page' => false];
$contactConfig = $pageStructure['contact'] ?? ['show_on_homepage' => true, 'show_as_page' => false];

// Navigation settings - which nav item gets the dropdown
$navigation = $content['navigation'] ?? [];
$dropdownSection = $navigation['dropdown_section'] ?? 'services';

// Custom pages (max 5)
$customPages = $content['custom_pages'] ?? [];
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

// Get current page from URL parameter
$currentPage = $_GET['page'] ?? 'home';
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
        
        /* Loading Screen */
        .loading {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: var(--navy);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 10000;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 3px solid rgba(201, 160, 122, 0.3);
            border-top: 3px solid var(--gold);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 2rem;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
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
        
        .nav-dropdown {
            position: relative;
            padding-bottom: 0.5rem;
        }
        
        .nav-dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            min-width: 220px;
            background: rgba(250, 247, 242, 0.98);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(13, 27, 62, 0.1);
            box-shadow: 0 10px 30px rgba(13, 27, 62, 0.15);
            padding: 1rem 0;
            margin-top: 0.5rem;
        }
        
        .nav-dropdown.open .nav-dropdown-menu {
            display: block;
        }
        
        .nav-dropdown-item {
            display: block;
            padding: 0.75rem 1.5rem;
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            color: var(--navy);
            text-decoration: none;
            transition: background-color 0.3s ease;
        }
        
        .nav-dropdown-item:hover {
            background: rgba(13, 27, 62, 0.05);
            color: var(--gold);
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
        
        .bio-toggle {
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--gold);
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
            background: var(--gold);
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
            font-family: 'Cormorant Garant', serif;
            font-size: 4rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }
        
        .stat-label {
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--navy);
            opacity: 0.8;
        }
        
        /* Testimonials Section */
        .testimonials {
            padding: 8rem 0;
            background: var(--navy);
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
            font-family: 'Cormorant Garant', serif;
            font-size: 3rem;
            font-weight: 600;
            color: var(--cream);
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
        }
        
        .testimonial-quote {
            font-family: 'Cormorant Garant', serif;
            font-size: 1.5rem;
            font-style: italic;
            line-height: 1.5;
            color: var(--cream);
            margin-bottom: 2rem;
            position: relative;
        }
        
        .testimonial-quote::before {
            content: '"';
            font-family: 'Cormorant Garant', serif;
            font-size: 4rem;
            color: var(--gold);
            position: absolute;
            top: -1rem;
            left: -2rem;
            opacity: 0.3;
        }
        
        .testimonial-rating {
            display: flex;
            justify-content: center;
            gap: 0.25rem;
            margin-bottom: 1.5rem;
        }
        
        .testimonial-rating i {
            color: var(--gold);
            font-size: 1rem;
        }
        
        .testimonial-name {
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--cream);
            opacity: 0.8;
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
        
        /* Booking Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(13, 27, 62, 0.9);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal {
            background: var(--cream);
            max-width: 800px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            border-radius: 10px;
            position: relative;
        }
        
        .modal-header {
            background: var(--navy);
            color: var(--cream);
            padding: 2rem;
            border-radius: 10px 10px 0 0;
        }
        
        .modal-header h2 {
            font-family: 'Cormorant Garant', serif;
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            letter-spacing: -0.02em;
        }
        
        .modal-header p {
            font-family: 'Jost', sans-serif;
            font-size: 1rem;
            opacity: 0.8;
        }
        
        .modal-close {
            position: absolute;
            top: 2rem;
            right: 2rem;
            background: none;
            border: none;
            color: var(--cream);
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
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--navy);
            margin-bottom: 0.5rem;
        }
        
        .modal-form-input {
            padding: 1rem;
            border: 1px solid rgba(13, 27, 62, 0.2);
            font-family: 'Jost', sans-serif;
            font-size: 1rem;
            color: var(--navy);
            outline: none;
            transition: border-color 0.3s ease;
        }
        
        .modal-form-input:focus {
            border-color: var(--gold);
        }
        
        .modal-form-select {
            padding: 1rem;
            border: 1px solid rgba(13, 27, 62, 0.2);
            font-family: 'Jost', sans-serif;
            font-size: 1rem;
            color: var(--navy);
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
            border: 1px solid rgba(13, 27, 62, 0.2);
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .modal-form-option:hover {
            border-color: var(--gold);
            background: rgba(201, 160, 122, 0.05);
        }
        
        .modal-form-option input {
            margin-right: 1rem;
        }
        
        .modal-form-option-content {
            display: flex;
            flex-direction: column;
        }
        
        .modal-form-option-title {
            font-family: 'Jost', sans-serif;
            font-size: 1rem;
            font-weight: 600;
            color: var(--navy);
        }
        
        .modal-form-option-subtitle {
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            color: var(--navy);
            opacity: 0.7;
        }
        
        .modal-privacy {
            background: rgba(13, 27, 62, 0.05);
            padding: 1.5rem;
            border-radius: 5px;
            margin: 1.5rem 0;
            display: flex;
            align-items: start;
            gap: 1rem;
        }
        
        .modal-privacy i {
            color: var(--navy);
            opacity: 0.7;
            margin-top: 0.25rem;
        }
        
        .modal-privacy-content {
            flex: 1;
        }
        
        .modal-privacy-content p {
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            color: var(--navy);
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
            background: var(--navy);
            color: var(--cream);
            padding: 1rem 2rem;
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .modal-submit:hover {
            background: var(--light-navy);
        }
        
        .modal-cancel {
            background: transparent;
            color: var(--navy);
            padding: 1rem 2rem;
            font-family: 'Jost', sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            border: 2px solid var(--navy);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .modal-cancel:hover {
            background: var(--navy);
            color: var(--cream);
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
            
            .testimonials-grid {
                grid-template-columns: 1fr;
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
            .testimonials-title,
            .contact-info h2 {
                font-size: 2rem;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .service-item {
                grid-template-columns: 60px 1fr;
                gap: 1.5rem;
            }
            
            .service-number {
                font-size: 2.5rem;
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
                <h2><?= htmlspecialchars($booking_settings['form_title'] ?? 'Schedule Your Consultation') ?></h2>
                <p><?= htmlspecialchars($booking_settings['form_subtitle'] ?? 'Get expert legal advice tailored to your needs') ?></p>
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
                                    ['value' => 'in-person', 'title' => 'In-Person Meeting', 'subtitle' => 'Meet at our office'],
                                    ['value' => 'video', 'title' => 'Video Call', 'subtitle' => 'Zoom or similar platform'],
                                    ['value' => 'phone', 'title' => 'Phone Call', 'subtitle' => 'Traditional call']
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
                        <textarea name="notes" class="modal-form-input modal-form-textarea" placeholder="Tell us about your legal needs..."></textarea>
                    </div>
                    <div class="modal-privacy">
                        <i class="fas fa-shield-alt"></i>
                        <div class="modal-privacy-content">
                            <p><strong>Your Privacy is Protected</strong> — All information shared is confidential and protected by attorney-client privilege.</p>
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
                    <button onclick="openBookingModal()" class="nav-cta">Consultation</button>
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
                <button onclick="openBookingModal(); toggleMobileMenu()" class="nav-cta" style="margin-top: 1rem;">Consultation</button>
            </div>
        </nav>

        <!-- Main Home Content -->
        <div id="home-content">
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
                            <button onclick="openBookingModal()" class="btn-primary">
                                <i class="fas fa-calendar-check mr-2"></i><?= htmlspecialchars($hero['cta_primary']['text']) ?>
                            </button>
                            <button onclick="document.getElementById('services').scrollIntoView({behavior: 'smooth'})" class="btn-secondary">
                                <?= htmlspecialchars($hero['cta_secondary']['text']) ?>
                            </button>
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
                        <div class="service-item" onclick="showPageContent('<?= htmlspecialchars($service['slug']) ?>')">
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
            <?php if (($aboutConfig['show_on_homepage']) && (!empty($about['bio'] ?? '') || !empty($about['name'] ?? ''))): ?>
            <section id="about" class="about">
                <div class="about-container">
                    <div class="about-image-container">
                        <img src="<?= htmlspecialchars($about['image_url'] ?? $about['image'] ?? '') ?>" alt="<?= htmlspecialchars($about['name']) ?>" class="about-image">
                    </div>
                    <div class="about-content">
                        <h2>Meet <?= htmlspecialchars($about['name']) ?></h2>
                        <div id="bio-preview">
                            <p class="about-bio"><?= htmlspecialchars($about['bio']) ?></p>
                        </div>
                        <div id="bio-full" class="about-bio-full">
                            <p class="about-bio"><?= htmlspecialchars($about['bio_full'] ?? $about['bio']) ?></p>
                        </div>
                        <a href="#" onclick="toggleBio(); return false;" class="bio-toggle">
                            <span id="bio-toggle-text">Read Full Bio</span>
                            <i id="bio-toggle-icon" class="fas fa-chevron-down"></i>
                        </a>
                        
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

            <!-- Stats Section -->
            <?php
            // Support both old format (years_experience/cases_won/success_rate) and new items format
            $statsItems = [];
            if (isset($stats['items']) && is_array($stats['items'])) {
                // New items format - filter out empty items
                $statsItems = array_filter($stats['items'], function($item) {
                    return !empty($item['number']) || !empty($item['label']);
                });
            } else {
                // Old format - build items from individual keys
                if (!empty($stats['years_experience'])) $statsItems[] = ['number' => $stats['years_experience'] . '+', 'label' => 'Years in Practice'];
                if (!empty($stats['cases_won'])) $statsItems[] = ['number' => $stats['cases_won'] . '+', 'label' => 'Cases Won'];
                if (!empty($stats['success_rate'])) $statsItems[] = ['number' => $stats['success_rate'] . '%', 'label' => 'Success Rate'];
            }
            ?>
            <?php if (!empty($statsItems)): ?>
            <section class="stats">
                <div class="stats-container">
                    <?php foreach ($statsItems as $statItem): ?>
                    <div>
                        <div class="stat-number"><?= htmlspecialchars($statItem['number']) ?></div>
                        <div class="stat-label"><?= htmlspecialchars($statItem['label']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- Testimonials Section -->
            <?php
            // Compute valid testimonials before the guard
            $testimonialItems = $testimonials['items'] ?? [];
            if (!is_array($testimonialItems)) {
                $testimonialItems = [];
            }
            $validTestimonials = array_filter($testimonialItems, function($t) {
                return is_array($t) && (!empty($t['name']) || !empty($t['text']));
            });
            ?>
            <?php if (($testimonialsConfig['show_on_homepage']) && !empty($validTestimonials)): ?>
            <section id="testimonials" class="testimonials">
                <div class="testimonials-container">
                    <div class="testimonials-header">
                        <h2 class="testimonials-title"><?= htmlspecialchars($testimonials['section_title'] ?? 'Client Perspectives') ?></h2>
                    </div>
                    <div class="testimonials-grid">
                        <?php foreach ($validTestimonials as $testimonial): ?>
                        <div class="testimonial">
                            <?php if (!empty($testimonial['rating'])): ?>
                            <div class="testimonial-rating">
                                <?php for ($i = 0; $i < (int)$testimonial['rating']; $i++): ?>
                                <i class="fas fa-star"></i>
                                <?php endfor; ?>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($testimonial['text'])): ?>
                            <div class="testimonial-quote"><?= htmlspecialchars($testimonial['text']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($testimonial['name'])): ?>
                            <div class="testimonial-name"><?= htmlspecialchars($testimonial['name']) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <!-- Contact Section -->
            <?php if (($contactConfig['show_on_homepage']) && (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? ''))): ?>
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
                        <div id="success-message" style="display: none; margin-top: 1rem; padding: 1rem; background: rgba(201, 160, 122, 0.1); border-radius: 5px; color: var(--navy); font-family: 'Jost', sans-serif; font-size: 0.875rem;">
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
                    <p><?= htmlspecialchars($footer['message'] ?? 'Distinguished legal counsel for discerning clients who demand excellence.') ?></p>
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
                        <li><?= htmlspecialchars($contact['address']['line1']) ?><br><?= htmlspecialchars($contact['address']['line2']) ?></li>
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
                contentHtml = `<div class="services-container" style="padding: 4rem 0;"><div class="services-container" style="max-width: 1000px; margin: 0 auto; padding: 0 2rem; display: grid; grid-template-columns: 1fr 1fr; gap: 3rem;"><div style="font-family: 'Jost', sans-serif; font-size: 1.125rem; line-height: 1.7; color: var(--navy); opacity: 0.8;">${page.content || ''}</div></div></div>`;
            } else if (layout === 'text-rows') {
                contentHtml = `<div class="services-container" style="padding: 4rem 0;"><div class="services-container" style="max-width: 800px; margin: 0 auto; padding: 0 2rem; font-family: 'Jost', sans-serif; font-size: 1.125rem; line-height: 1.7; color: var(--navy); opacity: 0.8;">${page.content || ''}</div></div>`;
            } else if (layout === 'bullet-points') {
                const lines = (page.content || '').split('\n').filter(l => l.trim());
                contentHtml = `<div class="services-container" style="padding: 4rem 0;"><div class="services-container" style="max-width: 800px; margin: 0 auto; padding: 0 2rem;"><ul style="list-style: none; padding: 0;">${lines.map(line => `<li style="margin-bottom: 1.5rem; display: flex; align-items: start;"><i class="fas fa-check-circle" style="color: var(--gold); margin-right: 1rem; margin-top: 0.25rem;"></i><span style="font-family: 'Jost', sans-serif; font-size: 1.125rem; line-height: 1.7; color: var(--navy); opacity: 0.8;">${line}</span></li>`).join('')}</ul></div></div>`;
            } else if (layout === 'text-photo') {
                contentHtml = `<div class="services-container" style="padding: 4rem 0;"><div class="about-container" style="max-width: 1000px; margin: 0 auto; padding: 0 2rem;"><div style="font-family: 'Jost', sans-serif; font-size: 1.125rem; line-height: 1.7; color: var(--navy); opacity: 0.8;">${page.content || ''}</div>${page.image_url ? `<div><img src="${page.image_url}" alt="${page.title}" style="width: 100%; height: 400px; object-fit: cover; border: 4px solid var(--gold);"></div>` : ''}</div></div>`;
            }
            
            const html = `
                <section class="hero" style="margin-top: 80px; min-height: 60vh;">
                    <div class="hero-container" style="grid-template-columns: 1fr;">
                        <div class="hero-content" style="text-align: center;">
                            <div class="hero-tagline" style="justify-content: center;">${page.tagline || 'Custom Page'}</div>
                            <h1 class="hero-headline" style="font-size: 3rem;">${page.title}</h1>
                        </div>
                    </div>
                </section>
                ${contentHtml}
                <section class="services" style="background: var(--cream);">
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
                    <section class="hero" style="margin-top: 80px; min-height: 60vh;">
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
                    <section class="hero" style="margin-top: 80px; min-height: 60vh;">
                        <div class="hero-container" style="grid-template-columns: 1fr;">
                            <div class="hero-content" style="text-align: center;">
                                <div class="hero-tagline" style="justify-content: center;">Testimonials</div>
                                <h1 class="hero-headline" style="font-size: 3rem;">${t.section_title || 'Client Perspectives'}</h1>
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
                    <section class="hero" style="margin-top: 80px; min-height: 60vh;">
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
                                <h3>Get In Touch</h3>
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
                                        <textarea class="form-input form-textarea" placeholder="How can we help you?"></textarea>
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
                <section class="services" style="background: var(--cream);">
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
            const detail = pageContent.detail || `Learn more about our ${pageTitle.toLowerCase()} services and how we can help you.`;
            const services = Array.isArray(pageContent.services) ? pageContent.services : (typeof pageContent.services === 'string' && pageContent.services ? pageContent.services.split(',').map(s => s.trim()) : []);

            document.getElementById('page-content').innerHTML = `
                <section class="hero" style="margin-top: 80px; min-height: 60vh;">
                    <div class="hero-container" style="grid-template-columns: 1fr;">
                        <div class="hero-content" style="text-align: center;">
                            <div class="hero-tagline" style="justify-content: center;">${pageTitle}</div>
                            <h1 class="hero-headline" style="font-size: 3rem;">${pageTitle}</h1>
                            <p class="hero-subheadline" style="max-width: 600px; margin: 0 auto;">${heroText}</p>
                        </div>
                    </div>
                </section>
                <section class="about">
                    <div class="about-container" style="max-width: 800px; text-align: center;">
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
                            <div class="stat-number">Schedule</div>
                            <div class="stat-label">Your Consultation</div>
                        </div>
                    </div>
                </section>
                <section class="contact" style="padding: 4rem 0;">
                    <div class="contact-container" style="max-width: 600px; text-align: center;">
                        <div>
                            <h2 style="text-align: center;">Ready to Get Started?</h2>
                            <p style="text-align: center; margin-bottom: 2rem;">Contact us today for a consultation about your ${pageTitle.toLowerCase()} needs.</p>
                            <button onclick="openBookingModal()" class="btn-primary" style="margin: 0 auto;">
                                <i class="fas fa-calendar-check mr-2"></i>Schedule Consultation
                            </button>
                        </div>
                    </div>
                </section>
                <section class="services" style="background: var(--cream);">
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
            const contactForm = document.getElementById('contact-form');
            if (contactForm) {
                contactForm.addEventListener('submit', function(e) {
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
            }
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

<?php if (!empty($booking_active)): ?>
<script>
window.BOOKING_DATA = {
    user_id: <?= json_encode($page['user']['id'] ?? 0) ?>,
    username: <?= json_encode($page['user']['username'] ?? '') ?>,
    settings: <?= json_encode($booking_settings ?? []) ?>,
    primary_color: <?= json_encode($branding['primary_color'] ?? '#0D1B3E') ?>,
    accent_color: <?= json_encode($branding['accent_color'] ?? '#C9A07A') ?>
};
</script>
<?php endif; ?>

</body>
</html>
