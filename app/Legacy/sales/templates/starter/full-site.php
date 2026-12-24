<?php
require_once __DIR__ . '/../../assets/php/normalize_content.php';

$defaults = [
    'meta' => [
        'title' => 'Professional Business Services | Quality Solutions for Your Success',
        'description' => 'Expert business services tailored to your needs. Professional, reliable, and affordable solutions to help your business thrive.',
        'keywords' => 'business services, professional services, consulting, solutions',
        'canonical' => '',
        'og_image' => ''
    ],
    'branding' => [
        'business_name' => 'Professional Business Services',
        'tagline' => 'Your Success Is Our Mission',
        'logo' => 'https://images.unsplash.com/photo-1560250097-0b93528c311a?w=200&h=200&fit=crop',
        'favicon' => 'https://images.unsplash.com/photo-1560250097-0b93528c311a?w=32&h=32&fit=crop',
        'primary_color' => '#3b82f6',
        'secondary_color' => '#64748b',
        'accent_color' => '#10b981',
        'font_heading' => 'Inter',
        'font_body' => 'Inter'
    ],
    'contact' => [
        'phone' => '(555) 123-4567',
        'email' => 'info@professionalbusiness.com',
        'address_1' => '123 Business Avenue',
        'address_2' => '',
        'city' => 'Success City',
        'state' => 'ST',
        'zip' => '12345',
        'hours' => 'Mon-Fri: 9am-5pm',
        'social_links' => [
            'facebook' => '#',
            'instagram' => '#',
            'twitter' => '#',
            'linkedin' => '#'
        ]
    ],
    'hero' => [
        'headline' => 'Professional Solutions for Your Business Success',
        'subheadline' => 'Expert services designed to help your business grow and thrive in today\'s competitive market.',
        'cta_text' => 'Get Started',
        'background_image' => 'https://images.unsplash.com/photo-1497366216548-37526070297c?w=1600&h=900&fit=crop',
        'video_background' => ''
    ],
    'services' => [
        'section_title' => 'Services',
        'section_description' => 'We offer a comprehensive range of professional services designed to help your business succeed.',
        'items' => [
            [
                'title' => 'Business Consulting',
                'description' => 'Strategic consulting services to help you make informed decisions and achieve your goals.',
                'icon' => 'fas fa-lightbulb',
                'features' => 'Strategic planning, Business analysis, Market research, Performance optimization',
                'page_content' => [
                    'hero_text' => 'Expert Business Consulting Services',
                    'detail' => 'Our experienced consultants provide strategic guidance to help your business navigate challenges and seize opportunities.',
                    'services' => ['Strategic business planning', 'Market analysis and research', 'Performance optimization', 'Risk assessment', 'Growth strategy development']
                ]
            ],
            [
                'title' => 'Professional Support',
                'description' => 'Comprehensive support services to ensure your business operations run smoothly.',
                'icon' => 'fas fa-headset',
                'features' => 'Customer support, Technical assistance, Process optimization, Staff training',
                'page_content' => [
                    'hero_text' => 'Comprehensive Professional Support',
                    'detail' => 'Our support team ensures your business operations run smoothly with expert assistance and training.',
                    'services' => ['24/7 customer support', 'Technical assistance', 'Process optimization', 'Staff training programs', 'Service level agreements']
                ]
            ],
            [
                'title' => 'Project Management',
                'description' => 'Expert project management to deliver your projects on time and within budget.',
                'icon' => 'fas fa-tasks',
                'features' => 'Project planning, Resource management, Timeline coordination, Quality assurance',
                'page_content' => [
                    'hero_text' => 'Professional Project Management',
                    'detail' => 'Our project management experts ensure your projects are delivered on time, within budget, and to the highest quality standards.',
                    'services' => ['Project planning and execution', 'Resource management', 'Timeline coordination', 'Quality assurance', 'Risk management']
                ]
            ],
            [
                'title' => 'Digital Marketing',
                'description' => 'Data-driven digital marketing strategies to grow your online presence and reach more customers.',
                'icon' => 'fas fa-chart-line',
                'features' => 'SEO optimization, Social media management, Content marketing, Analytics & reporting',
                'page_content' => [
                    'hero_text' => 'Digital Marketing Solutions',
                    'detail' => 'Our digital marketing team creates targeted campaigns that drive traffic, increase engagement, and convert leads into loyal customers.',
                    'services' => ['Search engine optimization (SEO)', 'Social media management', 'Content marketing strategy', 'Pay-per-click advertising', 'Analytics and performance reporting']
                ]
            ]
        ]
    ],
    'about' => [
        'headline' => 'About Our Professional Services',
        'description' => 'We are dedicated to providing exceptional business services that drive results. Our team of experienced professionals brings expertise and innovation to every project.',
        'features' => [
            'Experienced Professionals',
            'Customized Solutions',
            'Proven Track Record',
            'Client-Focused Approach'
        ],
        'image' => 'https://images.unsplash.com/photo-1600880292203-757bb62b4baf?w=800&h=600&fit=crop'
    ],
    'testimonials' => [
        [
            'name' => 'John Smith',
            'location' => 'Success City',
            'rating' => 5,
            'text' => 'Outstanding service! Their team helped us streamline our operations and increase efficiency significantly.',
            'image' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=200&h=200&fit=crop&crop=face'
        ],
        [
            'name' => 'Sarah Johnson',
            'location' => 'Success City',
            'rating' => 5,
            'text' => 'Professional, reliable, and results-oriented. They exceeded our expectations on every level.',
            'image' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=200&h=200&fit=crop&crop=face'
        ],
        [
            'name' => 'Michael Davis',
            'location' => 'Success City',
            'rating' => 5,
            'text' => 'The best business decision we made. Their expertise and guidance have been invaluable to our growth.',
            'image' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=200&h=200&fit=crop&crop=face'
        ]
    ],
    'stats' => [
        [
            'number' => '500+',
            'label' => 'Happy Clients'
        ],
        [
            'number' => '10+',
            'label' => 'Years Experience'
        ],
        [
            'number' => '98%',
            'label' => 'Client Satisfaction'
        ],
        [
            'number' => '24/7',
            'label' => 'Support Available'
        ]
    ],
    'page_structure' => [
        'show_hero' => true,
        'show_services' => true,
        'show_stats' => true,
        'about' => ['show_on_homepage' => true, 'show_as_page' => false],
        'testimonials' => ['show_on_homepage' => true, 'show_as_page' => false],
        'contact' => ['show_on_homepage' => true, 'show_as_page' => false]
    ],
    'navigation' => [
        'show_services' => true,
        'dropdown_section' => 'services'
    ],
    'custom_pages' => []
];

$_use_defaults = !empty($page['_from_db']) ? strip_demo_defaults($defaults) : $defaults;
$content = deep_merge_replace_numeric($_use_defaults, $page ?? []);
$content = cleanup_merged_content($content);

// Use pre-normalized services list from normalize_content.php if available
// The normalizer always sets services.items from _services_list
if (!empty($page['_services_list'] ?? []) && empty($content['services']['items'][0]['title'] ?? '')) {
    $content['services']['items'] = $page['_services_list'];
}

// Normalize service features and add slugs
if (isset($content['services']['items'])) {
    foreach ($content['services']['items'] as &$service) {
        if (is_string($service['features'] ?? '')) {
            $service['features'] = array_map('trim', explode(',', $service['features']));
        }
        $service['slug'] = strtolower(preg_replace('/[^a-zA-Z0-9]/', '-', $service['title']));
    }
    unset($service);
}

$branding = $content['branding'];
$contact = $content['contact'];
$meta = $content['meta'];
$hero = $content['hero'];
$services = $content['services'];
$about = $content['about'];
// Resolve testimonials via the shared helper — user items first, demo items
// in builder previews, nothing on live renders.
$testimonials = ['items' => template_testimonial_items($page, $defaults['testimonials'] ?? [])];
$stats = $content['stats'];
$pageStructure = $content['page_structure'];
$navigation = $content['navigation'];
$customPages = $content['custom_pages'];

// Page structure toggles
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
    <meta name="description" content="<?= htmlspecialchars($meta['description'] ?? '') ?>">
    <?php if (!empty($meta['canonical'])): ?><link rel="canonical" href="<?= htmlspecialchars($meta['canonical']) ?>"><?php endif; ?>
    <meta property="og:title" content="<?= htmlspecialchars($meta['page_title'] ?? $meta['title'] ?? $meta['business_name'] ?? '') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($meta['description'] ?? '') ?>">
    <meta property="og:type" content="website">
    <?php if (!empty($meta['og_image'])): ?><meta property="og:image" content="<?= htmlspecialchars($meta['og_image']) ?>"><?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{
            --primary:<?= htmlspecialchars($branding['primary_color'] ?? '#2563eb') ?>;
            --secondary:<?= htmlspecialchars($branding['secondary_color'] ?? '#1e40af') ?>;
            --accent:<?= htmlspecialchars($branding['accent_color'] ?? '#10b981') ?>;
        }
        *{box-sizing:border-box;}
        body{font-family:'Inter',sans-serif;background:#fff;color:#111827;margin:0;}
        /* Loading — thin progress bar */
        #smp-loader{position:fixed;top:0;left:0;right:0;height:2px;background:#e5e7eb;z-index:9999;transition:opacity .4s;}
        #smp-loader.hidden{opacity:0;pointer-events:none;}
        .smp-progress{height:100%;background:var(--primary);width:0;animation:smp-load .6s ease-out forwards;}
        @keyframes smp-load{0%{width:0}100%{width:100%}}
        /* Nav — 48px, text-only CTA */
        .smp-nav{position:fixed;top:0;left:0;right:0;z-index:100;background:#fff;transition:border-bottom .3s;}
        .smp-nav.scrolled{border-bottom:1px solid #e5e7eb;}
        .smp-nav-inner{max-width:1100px;margin:0 auto;padding:0 2rem;height:48px;display:flex;align-items:center;justify-content:space-between;}
        .smp-logo{font-size:1rem;font-weight:700;color:#111827;text-decoration:none;letter-spacing:-.01em;cursor:pointer;}
        .smp-links{display:flex;align-items:center;gap:2rem;}
        .smp-links a{font-size:.85rem;font-weight:500;color:#6b7280;text-decoration:none;cursor:pointer;}
        .smp-links a:hover{text-decoration:underline;text-underline-offset:3px;}
        .smp-cta{font-size:.85rem;font-weight:600;color:#111827;text-decoration:none;background:none;border:none;cursor:pointer;font-family:'Inter',sans-serif;}
        .smp-cta:hover{text-decoration:underline;text-underline-offset:3px;}
        .smp-mob-btn{display:none;background:none;border:none;cursor:pointer;padding:.25rem;}
        .smp-mob-menu{display:none;background:#fff;border-top:1px solid #f3f4f6;padding:.75rem 2rem 1rem;}
        .smp-mob-menu a,.smp-mob-menu button{display:block;padding:.5rem 0;font-size:.9rem;color:#374151;text-decoration:none;background:none;border:none;cursor:pointer;text-align:left;width:100%;font-family:'Inter',sans-serif;}
        /* Common */
        .smp-section-inner{max-width:1100px;margin:0 auto;}
        .smp-section-title{font-size:1.75rem;font-weight:700;color:#111827;letter-spacing:-.02em;margin-bottom:.5rem;}
        .smp-section-sub{font-size:.95rem;color:#6b7280;max-width:480px;line-height:1.6;}
        .smp-section-header{margin-bottom:3rem;}
        /* Hero — ultra minimal, 640px centered */
        .smp-hero{padding-top:48px;min-height:80vh;display:flex;align-items:center;background:#fff;}
        .smp-hero-inner{max-width:640px;margin:0 auto;padding:8rem 2rem;text-align:center;}
        .smp-hero-label{display:inline-block;font-size:.75rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--primary);margin-bottom:1.25rem;}
        .smp-hero h1{font-size:3.25rem;font-weight:700;line-height:1.1;letter-spacing:-.03em;color:#111827;margin:0 auto 1.25rem;}
        .smp-hero p{font-size:1.125rem;line-height:1.7;color:#6b7280;max-width:560px;margin:0 auto 2.5rem;}
        .smp-hero-cta{font-size:.95rem;font-weight:600;color:#111827;text-decoration:underline;text-underline-offset:4px;cursor:pointer;background:none;border:none;font-family:'Inter',sans-serif;}
        .smp-hero-cta:hover{color:var(--primary);}
        /* Services — grid with borders, no hover, no arrows */
        .smp-services{padding:5rem 2rem;border-top:1px solid #f3f4f6;}
        .smp-grid-3{display:grid;grid-template-columns:repeat(3,1fr);}
        .smp-svc-item{padding:2rem 1.75rem;border-top:1px solid #e5e7eb;border-right:1px solid #e5e7eb;cursor:pointer;}
        .smp-svc-item:nth-child(3n){border-right:none;}
        .smp-svc-icon{font-size:1.25rem;color:var(--primary);margin-bottom:.75rem;}
        .smp-svc-title{font-size:1rem;font-weight:600;color:#111827;margin-bottom:.4rem;}
        .smp-svc-desc{font-size:.85rem;line-height:1.65;color:#6b7280;}
        /* About — single column, small inline image */
        .smp-about{padding:5rem 2rem;background:#f9fafb;border-top:1px solid #f3f4f6;}
        .smp-about-inner{max-width:640px;}
        .smp-about-header{display:flex;align-items:center;gap:1rem;margin-bottom:1.25rem;}
        .smp-about-img{width:80px;height:80px;object-fit:cover;border:1px solid #e5e7eb;flex-shrink:0;}
        .smp-about-name{font-size:1.5rem;font-weight:700;color:#111827;letter-spacing:-.02em;}
        .smp-about-role{font-size:.875rem;font-weight:500;color:var(--primary);}
        .smp-about-bio{font-size:.9rem;line-height:1.8;color:#4b5563;}
        /* Testimonials — quote + name only */
        .smp-testi{padding:5rem 2rem;border-top:1px solid #f3f4f6;}
        .smp-testi-list{list-style:none;padding:0;margin:0;}
        .smp-testi-item{padding:2rem 0;border-bottom:1px solid #f3f4f6;}
        .smp-testi-item:last-child{border-bottom:none;}
        .smp-testi-q{font-size:1rem;line-height:1.7;color:#374151;margin-bottom:.75rem;font-style:italic;}
        .smp-testi-name{font-size:.8rem;font-weight:600;color:#111827;}
        /* Contact — bottom-border inputs, text submit */
        .smp-contact{padding:5rem 2rem;background:#f9fafb;border-top:1px solid #f3f4f6;}
        .smp-contact-grid{display:grid;grid-template-columns:1fr 1fr;gap:4rem;align-items:start;}
        .smp-info-item{display:flex;align-items:flex-start;gap:.75rem;margin-bottom:.85rem;}
        .smp-info-icon{color:var(--primary);font-size:.85rem;margin-top:.15rem;flex-shrink:0;width:16px;}
        .smp-info-text{font-size:.875rem;color:#374151;}
        label{display:block;font-size:.75rem;font-weight:600;letter-spacing:.05em;text-transform:uppercase;color:#6b7280;margin-bottom:.35rem;}
        .smp-input{width:100%;padding:.65rem 0;border:none;border-bottom:1px solid #e5e7eb;font-size:.9rem;color:#111827;font-family:'Inter',sans-serif;background:transparent;outline:none;transition:border-color .15s;}
        .smp-input:focus{border-bottom-color:var(--primary);}
        select.smp-input{padding:.65rem 0;-webkit-appearance:none;appearance:none;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%236b7280' viewBox='0 0 16 16'%3E%3Cpath d='M1.5 5.5l6.5 6.5 6.5-6.5'/%3E%3C/svg%3E") no-repeat right 0 center/12px;}
        .smp-form-row{margin-bottom:1rem;}
        .smp-form-half{display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;}
        textarea.smp-input{resize:vertical;min-height:100px;}
        .smp-submit{background:none;border:none;font-size:.9rem;font-weight:600;color:#111827;text-decoration:underline;text-underline-offset:3px;cursor:pointer;padding:.7rem 0;font-family:'Inter',sans-serif;width:100%;text-align:left;}
        .smp-submit:hover{color:var(--primary);}
        /* Footer */
        .smp-footer{padding:1.25rem 2rem;border-top:1px solid #e5e7eb;background:#fff;}
        .smp-footer-inner{max-width:1100px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;}
        .smp-footer-copy{font-size:.78rem;color:#9ca3af;}
        .smp-footer-link{font-size:.78rem;color:#9ca3af;text-decoration:none;}
        .smp-footer-link:hover{color:#374151;}
        /* Booking Modal — sharp corners, thin border */
        .smp-modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:200;align-items:center;justify-content:center;}
        .smp-modal-overlay.open{display:flex;}
        .smp-modal{background:#fff;padding:2rem;width:100%;max-width:480px;max-height:90vh;overflow-y:auto;position:relative;border:1px solid #e5e7eb;}
        .smp-modal-title{font-size:1.1rem;font-weight:700;color:#111827;margin-bottom:1.5rem;}
        .smp-modal-close{position:absolute;top:1rem;right:1rem;background:none;border:none;font-size:1.25rem;color:#9ca3af;cursor:pointer;}
        .smp-modal-close:hover{color:#374151;}
        /* Sub-page content */
        #smp-page-content{display:none;}
        @media(max-width:900px){
            .smp-hero h1{font-size:2.25rem;}
            .smp-grid-3{grid-template-columns:1fr 1fr;}
            .smp-svc-item:nth-child(3n){border-right:1px solid #e5e7eb;}
            .smp-svc-item:nth-child(2n){border-right:none;}
            .smp-contact-grid{grid-template-columns:1fr;gap:2rem;}
        }
        @media(max-width:640px){
            .smp-hero h1{font-size:1.85rem;}
            .smp-hero-inner{padding:5rem 2rem;}
            .smp-links{display:none;}
            .smp-mob-btn{display:flex;align-items:center;}
            .smp-mob-menu{display:block;}
            .smp-mob-menu.hidden{display:none;}
            .smp-grid-3{grid-template-columns:1fr;}
            .smp-svc-item{border-right:none;}
            .smp-form-half{grid-template-columns:1fr;}
        }
        /* Service Dropdown */
        .smp-svc-dropdown{position:relative;display:inline-block;}
        .smp-svc-dropdown>a{cursor:pointer;}
        .smp-svc-dd-menu{display:none;position:absolute;top:100%;left:0;min-width:200px;padding-top:.5rem;padding-left:0;padding-right:0;padding-bottom:.4rem;background:#fff;border:1px solid #e5e7eb;border-top:none;z-index:100;max-height:70vh;overflow-y:auto;}
        .smp-svc-dropdown:hover .smp-svc-dd-menu{display:block;}
        .smp-svc-dd-menu a{display:block;padding:.45rem 1rem;font-size:.8rem;color:#6b7280;transition:color .15s;cursor:pointer;white-space:nowrap;text-decoration:none;}
        .smp-svc-dd-menu a:hover{color:#111827;text-decoration:underline;}
    </style>
</head>
<body>

    <!-- Loading — thin progress bar at top -->
    <div id="smp-loader"><div class="smp-progress"></div></div>

    <!-- Nav -->
    <nav class="smp-nav" id="smp-nav">
        <div class="smp-nav-inner">
            <a class="smp-logo" onclick="showSmpHome()">
                <?= htmlspecialchars($branding['business_name'] ?? $meta['business_name'] ?? $meta['title'] ?? '') ?>
            </a>
            <div class="smp-links">
                <?php if (!empty($navigation['show_services'])): ?>
                <div class="smp-svc-dropdown">
                    <a onclick="showSmpHome();scrollToSection('smp-services')">Services <i class="fas fa-chevron-down" style="font-size:.5rem;margin-left:.1rem;"></i></a>
                    <div class="smp-svc-dd-menu">
                        <?php foreach ($services['items'] as $svc): ?>
                        <a onclick="showSmpPage('<?= htmlspecialchars($svc['slug'] ?? '') ?>')"><?= htmlspecialchars($svc['title'] ?? '') ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php if ($aboutConfig['show_as_page'] ?? false): ?>
                <a onclick="showSmpSection('about')">About</a>
                <?php elseif ($aboutConfig['show_on_homepage'] ?? true): ?>
                <a onclick="showSmpHome();scrollToSection('smp-about')">About</a>
                <?php endif; ?>
                <?php if ($testimonialsConfig['show_as_page'] ?? false): ?>
                <a onclick="showSmpSection('testimonials')">Reviews</a>
                <?php elseif ($testimonialsConfig['show_on_homepage'] ?? true): ?>
                <a onclick="showSmpHome();scrollToSection('smp-testi')">Reviews</a>
                <?php endif; ?>
                <?php if (!empty($blog_active)): ?><a onclick="showSmpHome();scrollToSection('smp-blog')">Blog</a><?php endif; ?>
                <?php if (!empty($ecommerce_active)): ?><a onclick="showSmpShop()">Shop</a><?php endif; ?>
                <?php foreach ($customPages as $cp): ?><a onclick="showSmpCustom('<?= htmlspecialchars($cp['slug'] ?? '') ?>')"><?= htmlspecialchars($cp['title'] ?? '') ?></a><?php endforeach; ?>
                <?php if ($contactConfig['show_as_page'] ?? false): ?>
                <a onclick="showSmpSection('contact')">Contact</a>
                <?php elseif ($contactConfig['show_on_homepage'] ?? true): ?>
                <a onclick="showSmpHome();scrollToSection('smp-contact')">Contact</a>
                <?php endif; ?>
                <button class="smp-cta" onclick="openSmpModal('')">Book a Call →</button>
            </div>
            <button class="smp-mob-btn" onclick="document.getElementById('smp-mob').classList.toggle('hidden')" aria-label="Menu">
                <i class="fas fa-bars" style="font-size:1.1rem;color:#111827;"></i>
            </button>
        </div>
        <div id="smp-mob" class="smp-mob-menu hidden">
            <?php if (!empty($navigation['show_services'])): ?><a onclick="showSmpHome();scrollToSection('smp-services');closeMob()">Services</a>
            <?php foreach ($services['items'] as $svc): ?><a onclick="showSmpPage('<?= htmlspecialchars($svc['slug'] ?? '') ?>');closeMob()" style="padding-left:1rem;font-size:.78rem;color:#9ca3af;">— <?= htmlspecialchars($svc['title'] ?? '') ?></a><?php endforeach; ?>
            <?php endif; ?>
            <?php if ($aboutConfig['show_as_page'] ?? false): ?>
            <a onclick="showSmpSection('about');closeMob()">About</a>
            <?php elseif ($aboutConfig['show_on_homepage'] ?? true): ?>
            <a onclick="showSmpHome();scrollToSection('smp-about');closeMob()">About</a>
            <?php endif; ?>
            <?php if ($testimonialsConfig['show_as_page'] ?? false): ?>
            <a onclick="showSmpSection('testimonials');closeMob()">Reviews</a>
            <?php elseif ($testimonialsConfig['show_on_homepage'] ?? true): ?>
            <a onclick="showSmpHome();scrollToSection('smp-testi');closeMob()">Reviews</a>
            <?php endif; ?>
            <?php if (!empty($blog_active)): ?><a onclick="showSmpHome();scrollToSection('smp-blog');closeMob()">Blog</a><?php endif; ?>
            <?php if (!empty($ecommerce_active)): ?><a onclick="showSmpShop();closeMob()">Shop</a><?php endif; ?>
            <?php foreach ($customPages as $cp): ?><a onclick="showSmpCustom('<?= htmlspecialchars($cp['slug'] ?? '') ?>');closeMob()"><?= htmlspecialchars($cp['title'] ?? '') ?></a><?php endforeach; ?>
            <?php if ($contactConfig['show_as_page'] ?? false): ?>
            <a onclick="showSmpSection('contact');closeMob()">Contact</a>
            <?php elseif ($contactConfig['show_on_homepage'] ?? true): ?>
            <a onclick="showSmpHome();scrollToSection('smp-contact');closeMob()">Contact</a>
            <?php endif; ?>
            <button class="smp-cta" onclick="openSmpModal('');closeMob()" style="margin-top:.5rem;">Book a Call →</button>
        </div>
    </nav>

    <!-- Home content -->
    <div id="smp-home-content">

        <!-- Hero -->
        <section class="smp-hero">
            <div class="smp-hero-inner">
                <?php if (!empty($hero['tagline'])): ?>
                <span class="smp-hero-label"><?= htmlspecialchars($hero['tagline']) ?></span>
                <?php endif; ?>
                <h1><?= htmlspecialchars($hero['headline'] ?? '') ?></h1>
                <p><?= htmlspecialchars($hero['subheadline'] ?? '') ?></p>
                <button class="smp-hero-cta" onclick="openSmpModal('')"><?= htmlspecialchars($hero['cta_primary']['text'] ?? $hero['cta_text'] ?? 'Get Started') ?> →</button>
            </div>
        </section>

        <!-- Services -->
        <?php if (!empty($pageStructure['show_services']) && !empty($services['items'])): ?>
        <section id="smp-services" class="smp-services">
            <div class="smp-section-inner">
                <div class="smp-section-header">
                    <h2 class="smp-section-title"><?= htmlspecialchars($services['section_title'] ?? 'Services') ?></h2>
                    <p class="smp-section-sub"><?= htmlspecialchars($services['section_description'] ?? '') ?></p>
                </div>
                <div class="smp-grid-3">
                    <?php foreach ($services['items'] as $svc): ?>
                    <div class="smp-svc-item" onclick="showSmpPage('<?= htmlspecialchars($svc['slug'] ?? '') ?>')">
                        <div class="smp-svc-icon"><i class="<?= htmlspecialchars($svc['icon'] ?? 'fas fa-circle') ?>"></i></div>
                        <h3 class="smp-svc-title"><?= htmlspecialchars($svc['title']) ?></h3>
                        <p class="smp-svc-desc"><?= htmlspecialchars($svc['description']) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- About -->
        <?php if (($aboutConfig['show_on_homepage'] ?? true) && (!empty($about['bio'] ?? '') || !empty($about['description'] ?? '') || !empty($about['name'] ?? ''))): ?>
        <section id="smp-about" class="smp-about">
            <div class="smp-section-inner">
                <div class="smp-about-inner">
                    <div class="smp-about-header">
                        <?php if (!empty($about['image'] ?? $about['image_url'] ?? '')): ?>
                        <img class="smp-about-img" src="<?= htmlspecialchars($about['image'] ?? $about['image_url'] ?? '') ?>" alt="<?= htmlspecialchars($about['name'] ?? '') ?>">
                        <?php endif; ?>
                        <div>
                            <div class="smp-about-name"><?= htmlspecialchars($about['name'] ?? '') ?></div>
                            <div class="smp-about-role"><?= htmlspecialchars($about['title'] ?? $about['role'] ?? '') ?></div>
                        </div>
                    </div>
                    <p class="smp-about-bio"><?= htmlspecialchars($about['bio'] ?? $about['description'] ?? '') ?></p>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Testimonials -->
        <?php if (($testimonialsConfig['show_on_homepage'] ?? true) && !empty($testimonials['items'])): ?>
        <section id="smp-testi" class="smp-testi">
            <div class="smp-section-inner">
                <div class="smp-section-header">
                    <h2 class="smp-section-title">What Clients Say</h2>
                </div>
                <ul class="smp-testi-list">
                    <?php foreach ($testimonials['items'] as $t): ?>
                    <li class="smp-testi-item">
                        <p class="smp-testi-q">&ldquo;<?= htmlspecialchars($t['text'] ?? $t['quote'] ?? '') ?>&rdquo;</p>
                        <span class="smp-testi-name"><?= htmlspecialchars($t['name'] ?? '') ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
        <?php endif; ?>

<?php if (!empty($blog_active)): ?>
        <!-- Blog Section -->
        <section id="smp-blog" style="scroll-margin-top:48px;">
            <div id="kf-blog"></div>
        </section>
<?php endif; ?>

        <!-- Contact -->
        <?php if ($contactConfig['show_on_homepage'] ?? true): ?>
        <section id="smp-contact" class="smp-contact">
            <div class="smp-section-inner">
                <div class="smp-section-header">
                    <h2 class="smp-section-title"><?= htmlspecialchars($contact['heading'] ?? 'Get In Touch') ?></h2>
                </div>
                <div class="smp-contact-grid">
                    <div>
                        <p style="font-size:.875rem;color:#6b7280;margin-bottom:1.5rem;"><?= htmlspecialchars($contact['subheading'] ?? '') ?></p>
                        <?php if (!empty($contact['phone'])): ?><div class="smp-info-item"><i class="fas fa-phone smp-info-icon"></i><span class="smp-info-text"><a href="tel:<?= htmlspecialchars($contact['phone']) ?>" style="color:inherit;text-decoration:none;"><?= htmlspecialchars($contact['phone']) ?></a></span></div><?php endif; ?>
                        <?php if (!empty($contact['email'])): ?><div class="smp-info-item"><i class="fas fa-envelope smp-info-icon"></i><span class="smp-info-text"><a href="mailto:<?= htmlspecialchars($contact['email']) ?>" style="color:inherit;text-decoration:none;"><?= htmlspecialchars($contact['email']) ?></a></span></div><?php endif; ?>
                        <?php if (!empty($contact['address_1'])): ?><div class="smp-info-item"><i class="fas fa-map-marker-alt smp-info-icon"></i><span class="smp-info-text"><?= htmlspecialchars($contact['address_1']) ?><?php if (!empty($contact['address_2'])): ?>, <?= htmlspecialchars($contact['address_2']) ?><?php endif; ?><br><?= htmlspecialchars($contact['city'] ?? '') ?><?php if (!empty($contact['state'])): ?>, <?= htmlspecialchars($contact['state']) ?><?php endif; ?> <?= htmlspecialchars($contact['zip'] ?? '') ?></span></div><?php endif; ?>
                        <?php if (!empty($contact['hours'])): ?><div class="smp-info-item"><i class="fas fa-clock smp-info-icon"></i><span class="smp-info-text"><?= htmlspecialchars($contact['hours']) ?></span></div><?php endif; ?>
                    </div>
                    <div>
                        <form id="smp-contact-form" onsubmit="handleSmpContact(event)">
                            <div class="smp-form-half">
                                <div><label for="sc-name">Name</label><input class="smp-input" id="sc-name" type="text" name="name" placeholder="Your name" required></div>
                                <div><label for="sc-email">Email</label><input class="smp-input" id="sc-email" type="email" name="email" placeholder="your@email.com" required></div>
                            </div>
                            <div class="smp-form-row"><label for="sc-subj">Subject</label><input class="smp-input" id="sc-subj" type="text" name="subject" placeholder="How can we help?"></div>
                            <div class="smp-form-row"><label for="sc-msg">Message</label><textarea class="smp-input" id="sc-msg" name="message" placeholder="Tell us more..." required></textarea></div>
                            <button type="submit" class="smp-submit" id="sc-submit">Send Message →</button>
                            <p id="sc-ok" style="display:none;margin-top:.75rem;font-size:.85rem;color:#059669;">Message sent! We'll be in touch soon.</p>
                        </form>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

    </div><!-- /smp-home-content -->

<?php if (!empty($ecommerce_active)): ?>
        <div id="smp-shop-content" style="display:none;"><div id="kf-shop"></div></div>
<?php endif; ?>

    <!-- Sub-page content (SPA) -->
    <div id="smp-page-content" style="padding-top:48px;"></div>

    <!-- Footer -->
    <footer class="smp-footer">
        <div class="smp-footer-inner">
            <span class="smp-footer-copy">&copy; <?= date('Y') ?> <?= htmlspecialchars($branding['business_name'] ?? $meta['business_name'] ?? $meta['title'] ?? '') ?>. All rights reserved.</span>
            <a class="smp-footer-link" href="https://kfdigitals.com">Powered by KF Digitals</a>
        </div>
    </footer>

    <!-- Booking Modal -->
    <div class="smp-modal-overlay" id="smp-booking-modal" onclick="if(event.target===this)closeSmpModal()">
        <div class="smp-modal">
            <button class="smp-modal-close" onclick="closeSmpModal()" aria-label="Close">&times;</button>
            <h2 class="smp-modal-title">Schedule a Consultation</h2>
            <form id="smp-booking-form" onsubmit="handleSmpBooking(event)">
                <div class="smp-form-half">
                    <div><label for="bk-name">Name</label><input class="smp-input" id="bk-name" type="text" name="name" placeholder="Your name" required></div>
                    <div><label for="bk-email">Email</label><input class="smp-input" id="bk-email" type="email" name="email" placeholder="your@email.com" required></div>
                </div>
                <div class="smp-form-row"><label for="bk-phone">Phone</label><input class="smp-input" id="bk-phone" type="tel" name="phone" placeholder="Your phone"></div>
                <div class="smp-form-row">
                    <label for="bk-svc">Service</label>
                    <select class="smp-input" id="bk-svc" name="service">
                        <option value="">-- Select a service --</option>
                        <?php foreach ($services['items'] as $svc): ?>
                        <option value="<?= htmlspecialchars($svc['title']) ?>"><?= htmlspecialchars($svc['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="smp-form-row"><label for="bk-msg">Message</label><textarea class="smp-input" id="bk-msg" name="message" placeholder="Tell us about your needs..." style="min-height:80px;"></textarea></div>
                <button type="submit" class="smp-submit" id="bk-submit">Schedule Consultation →</button>
                <p id="bk-ok" style="display:none;margin-top:.75rem;font-size:.85rem;color:#059669;">Request received! We'll be in touch within 24 hours.</p>
            </form>
        </div>
    </div>

    <script>
        // Service pages data
        var smpServicePages = <?= json_encode(array_map(function($s) {
            return [
                'slug'         => $s['slug'] ?? '',
                'title'        => $s['title'] ?? '',
                'icon'         => $s['icon'] ?? '',
                'description'  => $s['description'] ?? '',
                'features'     => $s['features'] ?? [],
                'page_content' => $s['page_content'] ?? []
            ];
        }, $services['items'])) ?>;

        // Custom pages data
        var smpCustomPages = <?= json_encode(array_values($customPages)) ?>;

        // Section pages data
        var smpSectionData = {
            about: <?= json_encode(['headline'=>$about['headline']??(!empty($about['name'])?'About '.$about['name']:'About Us'),'description'=>$about['bio']??$about['description']??'','features'=>$about['features']??[],'image'=>$about['image_url']??$about['image']??'','name'=>$about['name']??'','title'=>$about['title']??'']) ?>,
            testimonials: <?= json_encode(['items'=>$testimonials['items'] ?? []]) ?>,
            contact: <?= json_encode(['phone'=>$contact['phone']??'','email'=>$contact['email']??'','address_1'=>$contact['address_1']??'','city'=>$contact['city']??'','state'=>$contact['state']??'','zip'=>$contact['zip']??'','hours'=>$contact['hours']??'']) ?>
        };

        // Loading — progress bar
        window.addEventListener('load', function() {
            setTimeout(function() { document.getElementById('smp-loader').classList.add('hidden'); }, 700);
        });

        // Nav scroll
        window.addEventListener('scroll', function() {
            document.getElementById('smp-nav').classList.toggle('scrolled', window.scrollY > 10);
        });

        function scrollToSection(id) {
            var el = document.getElementById(id);
            if (el) setTimeout(function(){ el.scrollIntoView({behavior:'smooth'}); }, 50);
        }

        function closeMob() {
            document.getElementById('smp-mob').classList.add('hidden');
        }

        function showSmpHome() {
            document.getElementById('smp-home-content').style.display = 'block';
            document.getElementById('smp-page-content').style.display = 'none';
<?php if (!empty($ecommerce_active)): ?>
            document.getElementById('smp-shop-content').style.display = 'none';
<?php endif; ?>
            window.scrollTo({top:0, behavior:'smooth'});
        }

        // Service sub-pages — plain text, back link, bullet points
        function showSmpPage(slug) {
            document.getElementById('smp-home-content').style.display = 'none';
            var pageEl = document.getElementById('smp-page-content');
            pageEl.style.display = 'block';

            var svc = smpServicePages.find(function(s){ return s.slug === slug; });
            if (!svc) { showSmpHome(); return; }

            var pc = svc.page_content || {};
            var heroText = pc.hero_text || svc.title;
            var detail = pc.detail || ('Learn more about our ' + svc.title.toLowerCase() + ' services.');
            var feats = Array.isArray(pc.services) ? pc.services : (typeof pc.services === 'string' && pc.services ? pc.services.split(',').map(function(s){ return s.trim(); }) : (Array.isArray(svc.features) ? svc.features : (typeof svc.features === 'string' && svc.features ? svc.features.split(',').map(function(s){ return s.trim(); }) : [])));

            pageEl.innerHTML = '<div style="max-width:640px;margin:0 auto;padding:4rem 2rem;">' +
                '<a onclick="showSmpHome()" style="font-size:.85rem;font-weight:600;color:var(--primary);cursor:pointer;text-decoration:underline;text-underline-offset:3px;">← Back</a>' +
                '<h1 style="font-size:2rem;font-weight:700;color:#111827;letter-spacing:-.02em;margin:1.5rem 0 1rem;">' + svc.title + '</h1>' +
                '<p style="font-size:.95rem;color:#6b7280;line-height:1.7;margin-bottom:1.5rem;">' + heroText + '</p>' +
                '<p style="font-size:.9rem;color:#374151;line-height:1.8;margin-bottom:2rem;">' + detail + '</p>' +
                (feats.length ? '<ul style="list-style:disc;padding-left:1.25rem;margin-bottom:2rem;">' + feats.map(function(f){ return '<li style="font-size:.875rem;color:#374151;padding:.25rem 0;">' + f + '</li>'; }).join('') + '</ul>' : '') +
                '<a onclick="openSmpModal(\'' + svc.title + '\')" style="font-size:.9rem;font-weight:600;color:#111827;text-decoration:underline;text-underline-offset:3px;cursor:pointer;">Schedule a Consultation →</a>' +
                '</div>';

            window.scrollTo({top:0, behavior:'smooth'});
        }

        function showSmpCustom(slug) {
            var cp = smpCustomPages.find(function(p){ return p.slug === slug; });
            if (!cp) return;
            document.getElementById('smp-home-content').style.display = 'none';
            var pageEl = document.getElementById('smp-page-content');
            pageEl.style.display = 'block';
            pageEl.innerHTML = '<div style="max-width:640px;margin:0 auto;padding:4rem 2rem;">' +
                '<a onclick="showSmpHome()" style="font-size:.85rem;font-weight:600;color:var(--primary);cursor:pointer;text-decoration:underline;text-underline-offset:3px;">← Back</a>' +
                '<h1 style="font-size:2rem;font-weight:700;color:#111827;letter-spacing:-.02em;margin:1.5rem 0 1rem;">' + (cp.title || '') + '</h1>' +
                '<p style="font-size:.95rem;color:#6b7280;line-height:1.7;">' + (cp.content || '') + '</p>' +
                '</div>';
            window.scrollTo({top:0, behavior:'smooth'});
        }

        // Section sub-pages (about/testimonials/contact) — ultra-minimal
        function showSmpSection(section) {
            var data = smpSectionData[section];
            if (!data) return;
            document.getElementById('smp-home-content').style.display = 'none';
            var pageEl = document.getElementById('smp-page-content');
            pageEl.style.display = 'block';
            var html = '<div style="max-width:640px;margin:0 auto;padding:4rem 2rem;">' +
                '<a onclick="showSmpHome()" style="font-size:.85rem;font-weight:600;color:var(--primary);cursor:pointer;text-decoration:underline;text-underline-offset:3px;">← Back</a>';
            if (section === 'about') {
                html += '<h1 style="font-size:2rem;font-weight:700;color:#111827;letter-spacing:-.02em;margin:1.5rem 0 1rem;">' + (data.headline||'About') + '</h1>' +
                    (data.name ? '<p style="font-size:.85rem;font-weight:600;color:var(--primary);margin-bottom:1rem;">' + data.name + (data.title ? ' — ' + data.title : '') + '</p>' : '') +
                    '<p style="font-size:.95rem;color:#6b7280;line-height:1.7;margin-bottom:1.5rem;">' + (data.description||'') + '</p>' +
                    (data.features && data.features.length ? '<ul style="list-style:disc;padding-left:1.25rem;">' + data.features.map(function(f){ return '<li style="font-size:.875rem;color:#374151;padding:.25rem 0;">' + f + '</li>'; }).join('') + '</ul>' : '');
            } else if (section === 'testimonials') {
                html += '<h1 style="font-size:2rem;font-weight:700;color:#111827;letter-spacing:-.02em;margin:1.5rem 0 1.5rem;">What Clients Say</h1>' +
                    (data.items||[]).map(function(t){ return '<div style="border-bottom:1px solid #e5e7eb;padding:1.5rem 0;">' +
                        '<p style="font-size:.95rem;font-style:italic;color:#4b5563;line-height:1.7;margin-bottom:.5rem;">&ldquo;' + (t.text||t.quote||'') + '&rdquo;</p>' +
                        '<div style="font-size:.8rem;font-weight:600;color:#111827;">' + (t.name||'') + '</div>' +
                        (t.location ? '<div style="font-size:.75rem;color:#9ca3af;">' + t.location + '</div>' : '') +
                        '</div>'; }).join('');
            } else if (section === 'contact') {
                html += '<h1 style="font-size:2rem;font-weight:700;color:#111827;letter-spacing:-.02em;margin:1.5rem 0 1rem;">Contact</h1>' +
                    (data.phone ? '<p style="font-size:1.25rem;font-weight:600;color:var(--primary);margin-bottom:.25rem;"><a href="tel:' + data.phone + '" style="color:inherit;text-decoration:none;">' + data.phone + '</a></p>' : '') +
                    (data.email ? '<p style="font-size:.9rem;color:#6b7280;margin-bottom:.25rem;"><a href="mailto:' + data.email + '" style="color:inherit;">' + data.email + '</a></p>' : '') +
                    (data.address_1 ? '<p style="font-size:.85rem;color:#9ca3af;margin-bottom:.25rem;">' + data.address_1 + (data.city ? ', ' + data.city : '') + (data.state ? ', ' + data.state : '') + (data.zip ? ' ' + data.zip : '') + '</p>' : '') +
                    (data.hours ? '<p style="font-size:.85rem;color:#9ca3af;margin-bottom:1.5rem;">' + data.hours + '</p>' : '') +
                    '<a onclick="openSmpModal(\'\')" style="font-size:.9rem;font-weight:600;color:#111827;text-decoration:underline;text-underline-offset:3px;cursor:pointer;">Schedule a Consultation →</a>';
            }
            html += '</div>';
            pageEl.innerHTML = html;
            window.scrollTo({top:0, behavior:'smooth'});
        }

        function showSmpShop() {
<?php if (!empty($ecommerce_active)): ?>
            document.getElementById('smp-home-content').style.display = 'none';
            document.getElementById('smp-page-content').style.display = 'none';
            document.getElementById('smp-shop-content').style.display = 'block';
            window.scrollTo({top:0});
<?php endif; ?>
        }

        function openSmpModal(service) {
            document.getElementById('smp-booking-modal').classList.add('open');
            document.body.style.overflow = 'hidden';
            if (service) {
                var sel = document.getElementById('bk-svc');
                if (sel) sel.value = service;
            }
        }

        function closeSmpModal() {
            document.getElementById('smp-booking-modal').classList.remove('open');
            document.body.style.overflow = '';
            document.getElementById('smp-booking-form').reset();
            document.getElementById('bk-ok').style.display = 'none';
        }

        function handleSmpContact(e) {
            e.preventDefault();
            var btn = document.getElementById('sc-submit');
            btn.disabled = true; btn.textContent = 'Sending...';
            setTimeout(function() {
                document.getElementById('sc-ok').style.display = 'block';
                e.target.reset(); btn.disabled = false; btn.textContent = 'Send Message \u2192';
            }, 900);
        }

        function handleSmpBooking(e) {
            e.preventDefault();
            var btn = document.getElementById('bk-submit');
            btn.disabled = true; btn.textContent = 'Scheduling...';
            setTimeout(function() {
                document.getElementById('bk-ok').style.display = 'block';
                e.target.reset(); btn.disabled = false; btn.textContent = 'Schedule Consultation \u2192';
            }, 900);
        }
    </script>

<?php if (!empty($chatbot_active)): ?>
    <script>window.SITE_DATA = <?= json_encode($content) ?>;</script>
    <script src="/assets-sales/js/template-chatbot.js"></script>
<?php endif; ?>

<?php if (!empty($ecommerce_active)): ?>
    <script>window.SHOP_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#3b82f6') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#10b981') ?> };</script>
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
        primary_color: <?= json_encode($branding['primary_color'] ?? '#1e293b') ?>, 
        accent_color: <?= json_encode($branding['accent_color'] ?? '#3b82f6') ?>,
        mock_posts: <?= json_encode($mockPosts) ?>,
        mock_categories: <?= json_encode($mockCategories) ?>
    };</script>
    <?php else: ?>
    <script>window.BLOG_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#1e293b') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#3b82f6') ?> };</script>
    <?php endif; ?>
    <script src="/assets-sales/js/template-blog.js"></script>
<?php endif; ?>

<?php if (!empty($booking_active)): ?>
<script>
window.BOOKING_DATA = {
    user_id: <?= json_encode($page['user']['id'] ?? 0) ?>,
    username: <?= json_encode($page['user']['username'] ?? '') ?>,
    settings: <?= json_encode($booking_settings ?? []) ?>,
    primary_color: <?= json_encode($branding['primary_color'] ?? '#3b82f6') ?>,
    accent_color: <?= json_encode($branding['accent_color'] ?? '#10b981') ?>
};
</script>
<?php endif; ?>

</body>
</html>
