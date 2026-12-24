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
                'features' => 'Strategic planning, Business analysis, Market research, Performance optimization'
            ],
            [
                'title' => 'Professional Support',
                'description' => 'Comprehensive support services to ensure your business operations run smoothly.',
                'icon' => 'fas fa-headset',
                'features' => 'Customer support, Technical assistance, Process optimization, Staff training'
            ],
            [
                'title' => 'Project Management',
                'description' => 'Expert project management to deliver your projects on time and within budget.',
                'icon' => 'fas fa-tasks',
                'features' => 'Project planning, Resource management, Timeline coordination, Quality assurance'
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
    ]
];

$_use_defaults = !empty($page['_from_db']) ? strip_demo_defaults($defaults) : $defaults;
$content = deep_merge_replace_numeric($_use_defaults, $page ?? []);
$content = cleanup_merged_content($content);

// Use pre-normalized services list from normalize_content.php if available
if (!empty($page['_services_list'] ?? []) && empty($content['services']['items'][0]['title'] ?? '')) {
    $content['services']['items'] = $page['_services_list'];
}

// Normalize service items
if (isset($content['services']['items'])) {
    foreach ($content['services']['items'] as &$service) {
        if (!is_array($service)) continue;
        if (is_string($service['features'] ?? '')) {
            $service['features'] = array_map('trim', explode(',', $service['features']));
        }
    }
    unset($service);
    $content['services']['items'] = array_values(array_filter($content['services']['items'], 'is_array'));
}

// Resolve testimonials via the shared helper — user items first, demo items
// in builder previews, nothing on live renders.
$content['testimonials'] = template_testimonial_items($page, $defaults['testimonials'] ?? []);

$branding = $content['branding'];
$contact = $content['contact'];
$meta = $content['meta'];
$hero = $content['hero'];
$services = $content['services'];
$about = $content['about'];
$testimonials = $content['testimonials'];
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
        /* Nav — 48px, no styled CTA */
        .cln-nav{position:fixed;top:0;left:0;right:0;z-index:100;background:#fff;transition:border-bottom .3s;}
        .cln-nav.scrolled{border-bottom:1px solid #e5e7eb;}
        .cln-nav-inner{max-width:1100px;margin:0 auto;padding:0 2rem;height:48px;display:flex;align-items:center;justify-content:space-between;}
        .cln-logo{font-size:1rem;font-weight:700;color:#111827;text-decoration:none;letter-spacing:-.01em;}
        .cln-links{display:flex;align-items:center;gap:2rem;}
        .cln-links a{font-size:.85rem;font-weight:500;color:#6b7280;text-decoration:none;transition:none;}
        .cln-links a:hover{text-decoration:underline;text-underline-offset:3px;}
        .cln-cta{font-size:.85rem;font-weight:600;color:#111827;text-decoration:none;}
        .cln-cta:hover{text-decoration:underline;text-underline-offset:3px;}
        .cln-mob-btn{display:none;background:none;border:none;cursor:pointer;padding:.25rem;}
        .cln-mob-menu{display:none;background:#fff;border-top:1px solid #f3f4f6;padding:.75rem 2rem 1rem;}
        .cln-mob-menu a{display:block;padding:.5rem 0;font-size:.9rem;color:#374151;text-decoration:none;}
        /* Hero — ultra minimal, 640px centered, lots of whitespace */
        .cln-hero{padding-top:48px;min-height:80vh;display:flex;align-items:center;background:#fff;}
        .cln-hero-inner{max-width:640px;margin:0 auto;padding:8rem 2rem;text-align:center;}
        .cln-hero-label{display:inline-block;font-size:.75rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--primary);margin-bottom:1.25rem;}
        .cln-hero h1{font-size:3.25rem;font-weight:700;line-height:1.1;letter-spacing:-.03em;color:#111827;margin:0 auto 1.25rem;}
        .cln-hero p{font-size:1.125rem;line-height:1.7;color:#6b7280;max-width:560px;margin:0 auto 2.5rem;}
        .cln-hero-cta{font-size:.95rem;font-weight:600;color:#111827;text-decoration:underline;text-underline-offset:4px;cursor:pointer;}
        .cln-hero-cta:hover{color:var(--primary);}
        /* Services — grid with borders, no tags, no hover */
        .cln-services{padding:5rem 2rem;border-top:1px solid #f3f4f6;}
        .cln-section-inner{max-width:1100px;margin:0 auto;}
        .cln-section-header{margin-bottom:3rem;}
        .cln-section-title{font-size:1.75rem;font-weight:700;color:#111827;letter-spacing:-.02em;margin-bottom:.5rem;}
        .cln-section-sub{font-size:.95rem;color:#6b7280;max-width:480px;line-height:1.6;}
        .cln-grid-3{display:grid;grid-template-columns:repeat(3,1fr);}
        .cln-service-item{padding:2rem 1.75rem;border-top:1px solid #e5e7eb;border-right:1px solid #e5e7eb;}
        .cln-service-item:nth-child(3n){border-right:none;}
        .cln-service-icon{font-size:1.25rem;color:var(--primary);margin-bottom:.75rem;}
        .cln-service-title{font-size:1rem;font-weight:600;color:#111827;margin-bottom:.4rem;}
        .cln-service-desc{font-size:.85rem;line-height:1.65;color:#6b7280;}
        /* About — single column, small inline image */
        .cln-about{padding:5rem 2rem;background:#f9fafb;border-top:1px solid #f3f4f6;}
        .cln-about-inner{max-width:640px;}
        .cln-about-header{display:flex;align-items:center;gap:1rem;margin-bottom:1.25rem;}
        .cln-about-img{width:80px;height:80px;object-fit:cover;border:1px solid #e5e7eb;flex-shrink:0;}
        .cln-about-name{font-size:1.5rem;font-weight:700;color:#111827;letter-spacing:-.02em;}
        .cln-about-role{font-size:.875rem;font-weight:500;color:var(--primary);}
        .cln-about-bio{font-size:.9rem;line-height:1.8;color:#4b5563;}
        /* Contact — bottom-border inputs, text submit */
        .cln-contact{padding:5rem 2rem;background:#f9fafb;border-top:1px solid #f3f4f6;}
        .cln-contact-grid{display:grid;grid-template-columns:1fr 1fr;gap:4rem;align-items:start;}
        .cln-contact-info p{font-size:.875rem;line-height:1.7;color:#6b7280;margin-bottom:1.5rem;}
        .cln-info-item{display:flex;align-items:flex-start;gap:.75rem;margin-bottom:.85rem;}
        .cln-info-icon{color:var(--primary);font-size:.85rem;margin-top:.15rem;flex-shrink:0;width:16px;}
        .cln-info-text{font-size:.875rem;color:#374151;}
        label{display:block;font-size:.75rem;font-weight:600;letter-spacing:.05em;text-transform:uppercase;color:#6b7280;margin-bottom:.35rem;}
        .cln-input{width:100%;padding:.65rem 0;border:none;border-bottom:1px solid #e5e7eb;font-size:.9rem;color:#111827;font-family:'Inter',sans-serif;background:transparent;outline:none;transition:border-color .15s;}
        .cln-input:focus{border-bottom-color:var(--primary);}
        .cln-form-row{margin-bottom:1rem;}
        .cln-form-half{display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;}
        textarea.cln-input{resize:vertical;min-height:100px;}
        .cln-submit{background:none;border:none;font-size:.9rem;font-weight:600;color:#111827;text-decoration:underline;text-underline-offset:3px;cursor:pointer;padding:.7rem 0;font-family:'Inter',sans-serif;width:100%;text-align:left;}
        .cln-submit:hover{color:var(--primary);}
        /* Footer — single line */
        .cln-footer{padding:1.25rem 2rem;border-top:1px solid #e5e7eb;background:#fff;}
        .cln-footer-inner{max-width:1100px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;}
        .cln-footer-copy{font-size:.78rem;color:#9ca3af;}
        .cln-footer-link{font-size:.78rem;color:#9ca3af;text-decoration:none;}
        .cln-footer-link:hover{color:#374151;}
        @media(max-width:900px){
            .cln-hero h1{font-size:2.25rem;}
            .cln-grid-3{grid-template-columns:1fr 1fr;}
            .cln-service-item:nth-child(3n){border-right:1px solid #e5e7eb;}
            .cln-service-item:nth-child(2n){border-right:none;}
            .cln-contact-grid{grid-template-columns:1fr;gap:2rem;}
        }
        @media(max-width:640px){
            .cln-hero h1{font-size:1.85rem;}
            .cln-hero-inner{padding:5rem 2rem;}
            .cln-links{display:none;}
            .cln-mob-btn{display:flex;align-items:center;}
            .cln-mob-menu{display:block;}
            .cln-mob-menu.hidden{display:none;}
            .cln-grid-3{grid-template-columns:1fr;}
            .cln-service-item{border-right:none;}
            .cln-form-half{grid-template-columns:1fr;}
        }
    </style>
</head>
<body>
    <nav class="cln-nav" id="cln-nav">
        <div class="cln-nav-inner">
            <a class="cln-logo" href="#">
                <?= htmlspecialchars($branding['business_name'] ?? $meta['business_name'] ?? $meta['title'] ?? '') ?>
            </a>
            <div class="cln-links">
                <?php if (!empty($services['items'])): ?><a href="#services">Services</a><?php endif; ?>
                <?php if (!empty($about['bio'] ?? $about['description'] ?? '') || !empty($about['name'] ?? '')): ?><a href="#about">About</a><?php endif; ?>
                <?php if (!empty($blog_active)): ?><a href="#blog">Blog</a><?php endif; ?>
                <?php if (!empty($ecommerce_active)): ?><a href="#shop">Shop</a><?php endif; ?>
                <a href="#contact">Contact</a>
                <a class="cln-cta" href="#contact">Get Started →</a>
            </div>
            <button class="cln-mob-btn" onclick="document.getElementById('cln-mob').classList.toggle('hidden')" aria-label="Menu">
                <i class="fas fa-bars" style="font-size:1.1rem;color:#111827;"></i>
            </button>
        </div>
        <div id="cln-mob" class="cln-mob-menu hidden">
            <?php if (!empty($services['items'])): ?><a href="#services">Services</a><?php endif; ?>
            <?php if (!empty($about['bio'] ?? $about['description'] ?? '') || !empty($about['name'] ?? '')): ?><a href="#about">About</a><?php endif; ?>
            <?php if (!empty($blog_active)): ?><a href="#blog">Blog</a><?php endif; ?>
            <?php if (!empty($ecommerce_active)): ?><a href="#shop">Shop</a><?php endif; ?>
            <a href="#contact">Contact</a>
        </div>
    </nav>
    <section class="cln-hero">
        <div class="cln-hero-inner">
            <?php if (!empty($hero['tagline'])): ?>
            <span class="cln-hero-label"><?= htmlspecialchars($hero['tagline']) ?></span>
            <?php endif; ?>
            <h1><?= htmlspecialchars($hero['headline'] ?? '') ?></h1>
            <p><?= htmlspecialchars($hero['subheadline'] ?? '') ?></p>
            <a class="cln-hero-cta" href="#contact"><?= htmlspecialchars($hero['cta_primary']['text'] ?? $hero['cta_text'] ?? 'Get Started') ?> →</a>
        </div>
    </section>
    <?php if (!empty($services['items'])): ?>
    <section id="services" class="cln-services">
        <div class="cln-section-inner">
            <div class="cln-section-header">
                <h2 class="cln-section-title"><?= htmlspecialchars($services['section_title'] ?? 'Services') ?></h2>
                <p class="cln-section-sub"><?= htmlspecialchars($services['section_description'] ?? '') ?></p>
            </div>
            <div class="cln-grid-3">
                <?php foreach ($services['items'] as $service): ?>
                <div class="cln-service-item">
                    <div class="cln-service-icon"><i class="<?= htmlspecialchars($service['icon'] ?? 'fas fa-circle') ?>"></i></div>
                    <h3 class="cln-service-title"><?= htmlspecialchars($service['title']) ?></h3>
                    <p class="cln-service-desc"><?= htmlspecialchars($service['description']) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
    <?php if (!empty($about['bio'] ?? $about['description'] ?? '') || !empty($about['name'] ?? '')): ?>
    <section id="about" class="cln-about">
        <div class="cln-section-inner">
            <div class="cln-about-inner">
                <div class="cln-about-header">
                    <?php if (!empty($about['image'] ?? $about['image_url'] ?? '')): ?>
                    <img class="cln-about-img" src="<?= htmlspecialchars($about['image'] ?? $about['image_url'] ?? '') ?>" alt="<?= htmlspecialchars($about['name'] ?? '') ?>">
                    <?php endif; ?>
                    <div>
                        <div class="cln-about-name"><?= htmlspecialchars($about['name'] ?? '') ?></div>
                        <div class="cln-about-role"><?= htmlspecialchars($about['title'] ?? $about['role'] ?? '') ?></div>
                    </div>
                </div>
                <p class="cln-about-bio"><?= htmlspecialchars($about['bio'] ?? $about['description'] ?? '') ?></p>
            </div>
        </div>
    </section>
    <?php endif; ?>
<?php if (!empty($ecommerce_active)): ?>
    <section id="shop" style="scroll-margin-top:48px;"><div id="kf-shop"></div></section>
<?php endif; ?>
<?php if (!empty($blog_active)): ?>
    <section id="blog" style="scroll-margin-top:48px;"><div id="kf-blog"></div></section>
<?php endif; ?>
    <section id="contact" class="cln-contact">
        <div class="cln-section-inner">
            <div class="cln-section-header">
                <h2 class="cln-section-title"><?= htmlspecialchars($contact['heading'] ?? 'Get In Touch') ?></h2>
            </div>
            <div class="cln-contact-grid">
                <div class="cln-contact-info">
                    <p><?= htmlspecialchars($contact['subheading'] ?? '') ?></p>
                    <?php if (!empty($contact['phone'])): ?>
                    <div class="cln-info-item"><i class="fas fa-phone cln-info-icon"></i><span class="cln-info-text"><a href="tel:<?= htmlspecialchars($contact['phone']) ?>" style="color:inherit;text-decoration:none;"><?= htmlspecialchars($contact['phone']) ?></a></span></div>
                    <?php endif; ?>
                    <?php if (!empty($contact['email'])): ?>
                    <div class="cln-info-item"><i class="fas fa-envelope cln-info-icon"></i><span class="cln-info-text"><a href="mailto:<?= htmlspecialchars($contact['email']) ?>" style="color:inherit;text-decoration:none;"><?= htmlspecialchars($contact['email']) ?></a></span></div>
                    <?php endif; ?>
                    <?php if (!empty($contact['address_1'])): ?>
                    <div class="cln-info-item"><i class="fas fa-map-marker-alt cln-info-icon"></i><span class="cln-info-text"><?= htmlspecialchars($contact['address_1']) ?><?php if (!empty($contact['address_2'])): ?>, <?= htmlspecialchars($contact['address_2']) ?><?php endif; ?><br><?= htmlspecialchars($contact['city'] ?? '') ?><?php if (!empty($contact['state'])): ?>, <?= htmlspecialchars($contact['state']) ?><?php endif; ?> <?= htmlspecialchars($contact['zip'] ?? '') ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($contact['hours'])): ?>
                    <div class="cln-info-item"><i class="fas fa-clock cln-info-icon"></i><span class="cln-info-text"><?= htmlspecialchars($contact['hours']) ?></span></div>
                    <?php endif; ?>
                </div>
                <div>
                    <form id="contact-form" onsubmit="handleContactSubmit(event)">
                        <div class="cln-form-half">
                            <div><label for="cf-name">Name</label><input class="cln-input" id="cf-name" type="text" name="name" placeholder="Your name" required></div>
                            <div><label for="cf-email">Email</label><input class="cln-input" id="cf-email" type="email" name="email" placeholder="your@email.com" required></div>
                        </div>
                        <div class="cln-form-row"><label for="cf-subject">Subject</label><input class="cln-input" id="cf-subject" type="text" name="subject" placeholder="How can we help?"></div>
                        <div class="cln-form-row"><label for="cf-msg">Message</label><textarea class="cln-input" id="cf-msg" name="message" placeholder="Tell us more..." required></textarea></div>
                        <button type="submit" class="cln-submit" id="cf-submit">Send Message →</button>
                        <p id="cf-ok" style="display:none;margin-top:.75rem;font-size:.85rem;color:#059669;">Message sent! We'll be in touch soon.</p>
                    </form>
                </div>
            </div>
        </div>
    </section>
    <footer class="cln-footer">
        <div class="cln-footer-inner">
            <span class="cln-footer-copy">&copy; <?= date('Y') ?> <?= htmlspecialchars($branding['business_name'] ?? $meta['business_name'] ?? $meta['title'] ?? '') ?>. All rights reserved.</span>
            <a class="cln-footer-link" href="https://kfdigitals.com">Powered by KF Digitals</a>
        </div>
    </footer>
    <script>
        window.addEventListener('scroll',function(){document.getElementById('cln-nav').classList.toggle('scrolled',window.scrollY>10);});
        document.querySelectorAll('a[href^="#"]').forEach(a=>{a.addEventListener('click',function(e){var h=this.getAttribute('href');if(!h||h==='#')return;var t=document.querySelector(h);if(t){e.preventDefault();t.scrollIntoView({behavior:'smooth'});document.getElementById('cln-mob').classList.add('hidden');}});});
        function handleContactSubmit(e){e.preventDefault();var btn=document.getElementById('cf-submit');btn.disabled=true;btn.textContent='Sending...';setTimeout(function(){document.getElementById('cf-ok').style.display='block';e.target.reset();btn.disabled=false;btn.textContent='Send Message \u2192';},900);}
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
        primary_color: <?= json_encode($branding['primary_color'] ?? '#3b82f6') ?>, 
        accent_color: <?= json_encode($branding['accent_color'] ?? '#10b981') ?>,
        mock_posts: <?= json_encode($mockPosts) ?>,
        mock_categories: <?= json_encode($mockCategories) ?>
    };</script>
    <?php else: ?>
    <script>window.BLOG_DATA = { user_id: <?= json_encode($page['user']['id'] ?? 0) ?>, primary_color: <?= json_encode($branding['primary_color'] ?? '#3b82f6') ?>, accent_color: <?= json_encode($branding['accent_color'] ?? '#10b981') ?> };</script>
    <?php endif; ?>
    <script src="/assets-sales/js/template-blog.js"></script>
<?php endif; ?>
</body>
</html>
