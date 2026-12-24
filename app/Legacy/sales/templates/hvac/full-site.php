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
            'features' => 'AC installation, Repair services, Preventive maintenance, Emergency AC repair',
            'page_content' => [
                'hero_text' => 'Professional Air Conditioning Services',
                'detail' => 'Keep your home cool and comfortable with our comprehensive AC services, from installation to emergency repairs.',
                'services' => ['Central AC installation', 'Ductless mini-split systems', 'AC repair and troubleshooting', 'Preventive maintenance', 'Emergency AC service']
            ]
        ],
        [
            'title' => 'Heating Systems',
            'description' => 'Professional furnace and heating system services to ensure your warmth during cold seasons.',
            'icon' => 'fas fa-fire',
            'features' => 'Furnace installation, Heating repair, Boiler service, Heat pump systems',
            'page_content' => [
                'hero_text' => 'Expert Heating System Services',
                'detail' => 'Stay warm all winter with our professional heating services, including installation, repair, and maintenance.',
                'services' => ['Furnace installation and replacement', 'Heat pump systems', 'Boiler repair and service', 'Thermostat installation', 'Heating system maintenance']
            ]
        ],
        [
            'title' => 'Indoor Air Quality',
            'description' => 'Improve your home\'s air quality with advanced filtration and purification systems.',
            'icon' => 'fas fa-wind',
            'features' => 'Air purifiers, UV sanitizers, Humidity control, Duct cleaning',
            'page_content' => [
                'hero_text' => 'Indoor Air Quality Solutions',
                'detail' => 'Breathe easier with our advanced indoor air quality solutions that remove pollutants and improve your home\'s environment.',
                'services' => ['Air purifier installation', 'UV light sanitization', 'Humidity control systems', 'Duct cleaning and sealing', 'Air quality testing']
            ]
        ],
        [
            'title' => 'Preventive Maintenance',
            'description' => 'Regular maintenance plans to keep your HVAC systems running efficiently and reliably.',
            'icon' => 'fas fa-tools',
            'features' => 'Seasonal tune-ups, System inspections, Filter replacement, Efficiency optimization',
            'page_content' => [
                'hero_text' => 'Preventive Maintenance Plans',
                'detail' => 'Protect your investment and ensure optimal performance with our comprehensive maintenance plans.',
                'services' => ['Seasonal system tune-ups', 'Filter replacement programs', 'Efficiency optimization', 'Priority service scheduling', 'Extended warranty options']
            ]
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
    ],
    'page_structure' => [
        'show_hero' => true,
        'show_services' => true,
        'show_why_choose_us' => true,
        'testimonials' => ['show_on_homepage' => true, 'show_as_page' => false],
        'contact' => ['show_on_homepage' => true, 'show_as_page' => false]
    ],
    'navigation' => [
        'show_services' => true,
        'show_why_choose_us' => true,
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
// Resolve testimonials via the shared helper — user items first, demo items
// in builder previews, nothing on live renders.
$content['testimonials'] = template_testimonial_items($page, $defaults['testimonials'] ?? []);

// Use pre-normalized stats list if available (e.g. from lawyers object format)
if (!empty($page['_stats_list'] ?? []) && empty($content['why_choose_us']['items'] ?? [])) {
    $content['why_choose_us']['items'] = $page['_stats_list'];
}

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
$services = $content['services'];
$whyChooseUs = $content['why_choose_us'];
$testimonials = $content['testimonials'];
$hero = $content['hero'] ?? [];
$about = $content['about'] ?? ['headline' => '', 'description' => '', 'features' => [], 'image' => ''];
$pageStructure = $content['page_structure'];
$navigation = $content['navigation'];
$customPages = $content['custom_pages'];

// Page structure toggles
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
        
        .font-heading { font-family: var(--font-heading); }
        
        /* Utility color helpers */
        .text-primary { color: var(--primary); }
        .bg-primary { background-color: var(--primary); }
        .border-primary { border-color: var(--primary); }
        .text-secondary { color: var(--secondary); }
        .bg-secondary { background-color: var(--secondary); }
        .text-accent { color: var(--accent); }
        .bg-accent { background-color: var(--accent); }
        
        /* Loading screen */
        #loading-screen {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: #ffffff;
            display: flex; align-items: center; justify-content: center;
            z-index: 9999; transition: opacity 0.5s ease;
        }
        .loader {
            font-size: 60px; color: var(--primary);
            animation: pulse 1.5s ease-in-out infinite;
        }
        @keyframes pulse { 0%,100%{transform:scale(1);opacity:1} 50%{transform:scale(1.15);opacity:0.7} }
        @keyframes spin { 0%{transform:rotate(0deg)} 100%{transform:rotate(360deg)} }
        
        /* Two-row nav */
        .nav-info-bar {
            background: var(--primary); color: white;
            font-size: 0.8rem; padding: 0.35rem 0;
        }
        .nav-main {
            background: white; transition: all 0.3s ease;
        }
        .nav-main.scrolled {
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
        }
        
        /* Pill buttons */
        .btn-pill {
            border-radius: 9999px; padding: 0.625rem 1.75rem;
            font-weight: 600; transition: all 0.3s ease;
            display: inline-flex; align-items: center; gap: 0.5rem;
        }
        .btn-pill-primary { background: var(--primary); color: white; }
        .btn-pill-primary:hover {
            background: #1e40af; transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(30,58,138,0.3);
        }
        .btn-pill-outline {
            border: 2px solid var(--primary); color: var(--primary); background: transparent;
        }
        .btn-pill-outline:hover { background: var(--primary); color: white; }
        
        /* Split hero */
        .hero-split {
            position: relative; overflow: hidden;
            background: linear-gradient(135deg, #f0f5ff 0%, #e8eeff 50%, #dbeafe 100%);
        }
        .hero-image-frame { position: relative; }
        .hero-image-frame::before {
            content: ''; position: absolute; top: -20px; right: -20px;
            width: 100%; height: 100%; border-radius: 1rem;
            background: var(--primary); opacity: 0.1; z-index: 0;
        }
        .hero-image-frame img { position: relative; z-index: 1; border-radius: 1rem; }
        
        /* Trust chip */
        .trust-chip {
            display: inline-flex; align-items: center; gap: 0.5rem;
            background: white; border: 1px solid #e5e7eb; border-radius: 9999px;
            padding: 0.375rem 0.875rem; font-size: 0.8rem; font-weight: 600;
            color: #374151; box-shadow: 0 1px 3px rgba(0,0,0,0.06);
        }
        .trust-chip i { color: var(--primary); }
        
        /* Wave divider */
        .wave-divider { width: 100%; line-height: 0; overflow: hidden; }
        .wave-divider svg { display: block; width: 100%; height: 60px; }
        
        /* Service rows */
        .service-row {
            border-left: 4px solid transparent; transition: border-color 0.3s ease; cursor: pointer;
        }
        .service-row:hover { border-left-color: var(--primary); }
        .service-row-reverse { border-left: none; border-right: 4px solid transparent; }
        .service-row-reverse:hover { border-right-color: var(--primary); }
        .feature-tag {
            display: inline-block; background: rgba(30,58,138,0.06);
            color: var(--primary); font-size: 0.8rem; font-weight: 500;
            padding: 0.25rem 0.75rem; border-radius: 9999px;
        }
        
        /* Why us cards */
        .why-card {
            background: white; border-radius: 1rem; padding: 2rem; text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border-top: 4px solid var(--primary); transition: transform 0.3s ease;
        }
        .why-card:nth-child(even) { border-top-color: var(--secondary); }
        .why-card:hover { transform: translateY(-4px); }
        .why-number {
            font-family: var(--font-heading); font-size: 2.5rem; font-weight: 700; color: var(--primary);
        }
        .why-card:nth-child(even) .why-number { color: var(--secondary); }
        
        /* Testimonial display */
        .testimonial-display { position: relative; min-height: 280px; }
        .testimonial-item {
            position: absolute; top: 0; left: 0; right: 0;
            opacity: 0; transition: opacity 0.5s ease; pointer-events: none;
        }
        .testimonial-item.active { opacity: 1; position: relative; pointer-events: auto; }
        .testimonial-quote {
            font-family: var(--font-heading); font-size: 1.35rem;
            line-height: 1.8; color: #1f2937; font-style: italic;
        }
        
        /* Pill inputs */
        .input-pill {
            width: 100%; background: white; border: 1px solid #d1d5db;
            border-radius: 9999px; padding: 0.75rem 1.25rem;
            font-family: var(--font-body); color: #1f2937; outline: none;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .input-pill:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(30,58,138,0.1); }
        textarea.input-pill { border-radius: 1rem; resize: none; }
        select.input-pill {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%23374151' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 1rem center;
        }
        
        /* Footer */
        .footer-hvac { background: var(--primary); color: white; }
        
        @media (max-width: 768px) {
            .why-number { font-size: 2rem; }
            .hero-image-frame::before { display: none; }
        }
        /* Service Dropdown */
        .svc-dropdown{position:relative;}
        .svc-dropdown-toggle{cursor:pointer;}
        .svc-dropdown-menu{display:none;position:absolute;top:100%;left:50%;transform:translateX(-50%);min-width:240px;padding-top:.75rem;padding-left:0;padding-right:0;padding-bottom:.5rem;background:#fff;border-radius:0 0 8px 8px;box-shadow:0 8px 30px rgba(0,0,0,0.12);border:1px solid #e5e7eb;border-top:none;z-index:100;max-height:70vh;overflow-y:auto;}
        .svc-dropdown-menu::before{content:'';position:absolute;top:0;left:50%;transform:translateX(-50%);border-left:6px solid transparent;border-right:6px solid transparent;border-bottom:6px solid #fff;}
        .svc-dropdown:hover .svc-dropdown-menu{display:block;}
        .svc-dropdown-menu a{display:flex;align-items:center;gap:.6rem;padding:.55rem 1.25rem;font-size:.82rem;color:#4b5563;font-weight:500;transition:all .15s;cursor:pointer;white-space:nowrap;}
        .svc-dropdown-menu a:hover{color:var(--primary);background:#f3f4f6;}
        .svc-dropdown-menu a i{color:var(--primary);font-size:.7rem;width:16px;text-align:center;}
    </style>
</head>
<body class="bg-white text-gray-700">
    
    <!-- Loading Screen -->
    <div id="loading-screen">
        <div class="spinner"></div>
        <p class="text-xl">Loading...</p>
    </div>
    
    <!-- Booking Modal -->
    <div id="booking-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4" style="z-index:9999;">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full overflow-y-auto" style="max-height:90vh;">
            <div class="text-white p-6 rounded-t-lg" style="background: var(--primary);">
                <div class="flex justify-between items-center">
                    <div>
                        <h2 class="font-serif text-2xl font-bold"><?= htmlspecialchars($booking_settings['form_title'] ?? 'Schedule Service') ?></h2>
                        <p class="text-white/70 mt-1"><?= htmlspecialchars($booking_settings['form_subtitle'] ?? 'Book your HVAC service appointment') ?></p>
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
                            <input type="text" name="firstName" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Last Name <span class="text-red-500">*</span></label>
                            <input type="text" name="lastName" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email <span class="text-red-500">*</span></label>
                            <input type="email" name="email" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Phone <span class="text-red-500">*</span></label>
                            <input type="tel" name="phone" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Service Type <span class="text-red-500">*</span></label>
                        <select name="service_type" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Select a service</option>
                            <?php if (!empty($booking_settings['services_json'])): ?>
                                <?php foreach ($booking_settings['services_json'] as $service): ?>
                                <option value="<?= htmlspecialchars($service) ?>"><?= htmlspecialchars($service) ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="AC Repair">AC Repair</option>
                                <option value="Heating Repair">Heating Repair</option>
                                <option value="Maintenance">Maintenance</option>
                                <option value="Installation">Installation</option>
                            <?php endif; ?>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Preferred Date <span class="text-red-500">*</span></label>
                            <input type="date" name="preferred_date" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Preferred Time <span class="text-red-500">*</span></label>
                            <select name="preferred_time" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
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
                                <div><div class="font-medium">In-Person Service</div><div class="text-sm text-gray-600">Visit your location</div></div>
                            </label>
                            <label class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                                <input type="radio" name="consultationType" value="phone" class="mr-3">
                                <div><div class="font-medium">Phone Call</div><div class="text-sm text-gray-600">We'll call you</div></div>
                            </label>
                        </div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-shield-alt text-blue-600 mt-1 mr-3"></i>
                            <div class="text-sm text-gray-700">
                                <p class="font-medium mb-1">Your Information is Secure</p>
                                <p>All information shared is confidential and will only be used to schedule your service.</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-4 pt-4">
                        <button type="submit" class="flex-1 text-white px-6 py-3 rounded-lg font-semibold transition-colors" style="background: var(--primary);">
                            <i class="fas fa-calendar-check mr-2"></i>Schedule Service
                        </button>
                        <button type="button" onclick="closeBookingModal()" class="flex-1 bg-gray-300 text-gray-700 px-6 py-3 rounded-lg font-semibold hover:bg-gray-400 transition-colors">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Two-Row Navigation -->
    <div class="fixed top-0 left-0 right-0 z-50">
        <!-- Info Bar -->
        <div class="nav-info-bar hidden md:block">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center">
                <div class="flex items-center gap-6">
                    <span><i class="fas fa-phone-alt mr-1"></i> <?= htmlspecialchars($contact['phone']) ?></span>
                    <span><i class="fas fa-envelope mr-1"></i> <?= htmlspecialchars($contact['email']) ?></span>
                </div>
                <span><i class="fas fa-clock mr-1"></i> <?= htmlspecialchars($contact['hours']) ?></span>
            </div>
        </div>
        <!-- Main Nav -->
        <nav id="navbar" class="nav-main border-b border-gray-100">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <div class="flex items-center cursor-pointer" onclick="showHomePage()">
                        <img src="<?= $branding['logo'] ?>" alt="<?= $branding['business_name'] ?>" class="h-10 w-auto">
                        <div class="ml-3">
                            <h1 class="font-heading text-xl font-bold text-gray-900"><?= $branding['business_name'] ?></h1>
                        </div>
                    </div>
                    
                    <div class="hidden md:flex items-center space-x-8">
                        <?php if (!empty($navigation['show_services'])): ?>
                        <div class="svc-dropdown">
                            <a onclick="showHomePage();setTimeout(function(){document.getElementById('services').scrollIntoView({behavior:'smooth'})},50)" class="svc-dropdown-toggle text-gray-600 hover:text-primary transition-colors font-medium text-sm cursor-pointer">Services <i class="fas fa-chevron-down" style="font-size:.55rem;margin-left:.15rem;"></i></a>
                            <div class="svc-dropdown-menu">
                                <?php foreach ($services as $svc): ?>
                                <a onclick="showPageContent('<?= htmlspecialchars($svc['slug'] ?? '') ?>')"><i class="<?= htmlspecialchars($svc['icon'] ?? 'fas fa-tools') ?>"></i><?= htmlspecialchars($svc['title'] ?? '') ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($navigation['show_why_choose_us'])): ?>
                        <a onclick="showHomePage();setTimeout(function(){document.getElementById('why-us').scrollIntoView({behavior:'smooth'})},50)" class="text-gray-600 hover:text-primary transition-colors font-medium text-sm cursor-pointer">Why Us</a>
                        <?php endif; ?>
                        <?php if ($testimonialsConfig['show_as_page'] ?? false): ?>
                        <a onclick="showSectionPage('testimonials')" class="text-gray-600 hover:text-primary transition-colors font-medium text-sm cursor-pointer">Reviews</a>
                        <?php elseif ($testimonialsConfig['show_on_homepage'] ?? true): ?>
                        <a onclick="showHomePage();setTimeout(function(){document.getElementById('testimonials').scrollIntoView({behavior:'smooth'})},50)" class="text-gray-600 hover:text-primary transition-colors font-medium text-sm cursor-pointer">Reviews</a>
                        <?php endif; ?>
                        <?php if (!empty($blog_active)): ?>
                        <a onclick="showHomePage();setTimeout(function(){document.getElementById('blog').scrollIntoView({behavior:'smooth'})},50)" class="text-gray-600 hover:text-primary transition-colors font-medium text-sm cursor-pointer">Blog</a>
                        <?php endif; ?>
                        <?php if ($contactConfig['show_as_page'] ?? false): ?>
                        <a onclick="showSectionPage('contact')" class="text-gray-600 hover:text-primary transition-colors font-medium text-sm cursor-pointer">Contact</a>
                        <?php elseif ($contactConfig['show_on_homepage'] ?? true): ?>
                        <a onclick="showHomePage();setTimeout(function(){document.getElementById('contact').scrollIntoView({behavior:'smooth'})},50)" class="text-gray-600 hover:text-primary transition-colors font-medium text-sm cursor-pointer">Contact</a>
                        <?php endif; ?>
                        <?php if (!empty($ecommerce_active)): ?>
                        <a onclick="showShopPage()" class="text-gray-600 hover:text-primary transition-colors font-medium text-sm cursor-pointer">Shop</a>
                        <?php endif; ?>
                        <?php foreach ($customPages as $cp): ?>
                        <a onclick="showCustomPage('<?= htmlspecialchars($cp['slug'] ?? '') ?>')" class="text-gray-600 hover:text-primary transition-colors font-medium text-sm cursor-pointer"><?= htmlspecialchars($cp['title'] ?? '') ?></a>
                        <?php endforeach; ?>
                        <button onclick="openBookingModal()" class="btn-pill btn-pill-primary text-sm">
                            <i class="fas fa-calendar-check"></i>Schedule Service
                        </button>
                    </div>
                    
                    <button onclick="toggleMobileMenu()" class="md:hidden text-gray-700">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
            
            <div id="mobile-menu" class="md:hidden bg-white border-t border-gray-100 hidden">
                <div class="px-4 py-4 space-y-3">
                    <?php if (!empty($navigation['show_services'])): ?>
                    <a onclick="showHomePage();setTimeout(function(){document.getElementById('services').scrollIntoView({behavior:'smooth'})},50);toggleMobileMenu()" class="block text-gray-600 hover:text-primary transition-colors font-medium cursor-pointer">Services</a>
                    <?php foreach ($services as $svc): ?>
                    <a onclick="showPageContent('<?= htmlspecialchars($svc['slug'] ?? '') ?>');toggleMobileMenu()" class="block text-gray-400 hover:text-primary transition-colors text-sm cursor-pointer" style="padding-left:1rem;">— <?= htmlspecialchars($svc['title'] ?? '') ?></a>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    <?php if (!empty($navigation['show_why_choose_us'])): ?>
                    <a onclick="showHomePage();setTimeout(function(){document.getElementById('why-us').scrollIntoView({behavior:'smooth'})},50);toggleMobileMenu()" class="block text-gray-600 hover:text-primary transition-colors font-medium cursor-pointer">Why Us</a>
                    <?php endif; ?>
                    <?php if ($testimonialsConfig['show_as_page'] ?? false): ?>
                    <a onclick="showSectionPage('testimonials');toggleMobileMenu()" class="block text-gray-600 hover:text-primary transition-colors font-medium cursor-pointer">Reviews</a>
                    <?php elseif ($testimonialsConfig['show_on_homepage'] ?? true): ?>
                    <a onclick="showHomePage();setTimeout(function(){document.getElementById('testimonials').scrollIntoView({behavior:'smooth'})},50);toggleMobileMenu()" class="block text-gray-600 hover:text-primary transition-colors font-medium cursor-pointer">Reviews</a>
                    <?php endif; ?>
                    <?php if (!empty($blog_active)): ?>
                    <a onclick="showHomePage();setTimeout(function(){document.getElementById('blog').scrollIntoView({behavior:'smooth'})},50);toggleMobileMenu()" class="block text-gray-600 hover:text-primary transition-colors font-medium cursor-pointer">Blog</a>
                    <?php endif; ?>
                    <?php if ($contactConfig['show_as_page'] ?? false): ?>
                    <a onclick="showSectionPage('contact');toggleMobileMenu()" class="block text-gray-600 hover:text-primary transition-colors font-medium cursor-pointer">Contact</a>
                    <?php elseif ($contactConfig['show_on_homepage'] ?? true): ?>
                    <a onclick="showHomePage();setTimeout(function(){document.getElementById('contact').scrollIntoView({behavior:'smooth'})},50);toggleMobileMenu()" class="block text-gray-600 hover:text-primary transition-colors font-medium cursor-pointer">Contact</a>
                    <?php endif; ?>
                    <?php if (!empty($ecommerce_active)): ?>
                    <a onclick="showShopPage();toggleMobileMenu()" class="block text-gray-600 hover:text-primary transition-colors font-medium cursor-pointer">Shop</a>
                    <?php endif; ?>
                    <?php foreach ($customPages as $cp): ?>
                    <a onclick="showCustomPage('<?= htmlspecialchars($cp['slug'] ?? '') ?>');toggleMobileMenu()" class="block text-gray-600 hover:text-primary transition-colors font-medium cursor-pointer"><?= htmlspecialchars($cp['title'] ?? '') ?></a>
                    <?php endforeach; ?>
                    <button onclick="openBookingModal()" class="w-full btn-pill btn-pill-primary text-sm justify-center">
                        <i class="fas fa-calendar-check"></i>Schedule Service
                    </button>
                </div>
            </div>
        </nav>
    </div>
    
    <!-- Main Content Container -->
    <div id="home-content">
        <?php if ($pageStructure['show_hero']): ?>
        <!-- Hero Section — Split Layout -->
        <section class="hero-split pt-32 md:pt-40 pb-20 md:pb-28">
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
                            <button onclick="openBookingModal()" class="btn-pill btn-pill-primary text-lg px-8 py-3">
                                <i class="fas fa-thermometer-half"></i><?= htmlspecialchars($hero['cta_text']) ?>
                            </button>
                            <?php if ($pageStructure['show_services']): ?>
                            <a href="#services" class="btn-pill btn-pill-outline text-lg px-8 py-3">
                                <i class="fas fa-wrench"></i>Our Services
                            </a>
                            <?php endif; ?>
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
        <?php endif; ?>
        
        <?php if ($pageStructure['show_services'] && !empty($services)): ?>
        <!-- Services Section — Alternating Rows -->
        <section id="services" class="py-20 bg-gray-50">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16">
                    <p class="text-sm uppercase tracking-widest text-primary font-semibold mb-2">What We Offer</p>
                    <h2 class="font-heading text-4xl md:text-5xl font-bold text-gray-900">Our Services</h2>
                </div>
                
                <div class="space-y-12">
                    <?php foreach ($services as $i => $service): ?>
                    <div class="service-row <?= $i % 2 !== 0 ? 'service-row-reverse' : '' ?> p-6 md:p-8 rounded-xl bg-white" onclick="showPageContent('<?= $service['slug'] ?>')">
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
        
        <!-- Wave Divider -->
        <div class="wave-divider" style="transform:rotate(180deg);">
            <svg viewBox="0 0 1440 60" preserveAspectRatio="none"><path d="M0,30 C360,60 720,0 1440,30 L1440,60 L0,60 Z" fill="#f9fafb"/></svg>
        </div>
        <?php endif; ?>
        
        <?php if ($pageStructure['show_why_choose_us']): ?>
        <!-- Why Choose Us Section — Card Strip -->
        <section id="why-us" class="py-20 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16">
                    <p class="text-sm uppercase tracking-widest text-primary font-semibold mb-2">Our Promise</p>
                    <h2 class="font-heading text-4xl md:text-5xl font-bold text-gray-900 mb-4"><?= htmlspecialchars($whyChooseUs['headline']) ?></h2>
                    <p class="text-lg text-gray-600 max-w-2xl mx-auto"><?= htmlspecialchars($whyChooseUs['description']) ?></p>
                </div>
                
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                    <?php foreach ($whyChooseUs['items'] as $item): ?>
                    <div class="why-card">
                        <i class="<?= $item['icon'] ?> text-2xl text-primary mb-4 block"></i>
                        <div class="why-number mb-1"><?= htmlspecialchars($item['number']) ?></div>
                        <div class="text-gray-600 font-medium text-sm"><?= htmlspecialchars($item['label']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        
        <!-- Wave Divider -->
        <div class="wave-divider">
            <svg viewBox="0 0 1440 60" preserveAspectRatio="none"><path d="M0,30 C360,60 720,0 1440,30 L1440,60 L0,60 Z" fill="#f9fafb"/></svg>
        </div>
        <?php endif; ?>
        
        <?php if (($testimonialsConfig['show_on_homepage'] ?? true) && !empty($testimonials)): ?>
        <!-- Testimonials Section — Centered Single Display -->
        <section id="testimonials" class="py-20 bg-gray-50">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16">
                    <p class="text-sm uppercase tracking-widest text-primary font-semibold mb-2">Testimonials</p>
                    <h2 class="font-heading text-4xl md:text-5xl font-bold text-gray-900">Customer Reviews</h2>
                </div>
                
                <div class="testimonial-display text-center">
                    <?php foreach ($testimonials as $ti => $testimonial): ?>
                    <div class="testimonial-item <?= $ti === 0 ? 'active' : '' ?>" data-index="<?= $ti ?>">
                        <div class="mb-6">
                            <img src="<?= $testimonial['image'] ?>" alt="<?= htmlspecialchars($testimonial['name']) ?>" class="w-20 h-20 rounded-full mx-auto mb-4 border-4 border-white shadow-lg">
                            <div class="flex justify-center mb-4">
                                <?php for ($i = 0; $i < $testimonial['rating']; $i++): ?>
                                <i class="fas fa-star text-accent text-lg mx-0.5"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <p class="testimonial-quote mb-6">&ldquo;<?= htmlspecialchars($testimonial['text']) ?>&rdquo;</p>
                        <h4 class="font-heading text-lg font-bold text-gray-900"><?= htmlspecialchars($testimonial['name']) ?></h4>
                        <p class="text-gray-500 text-sm"><?= htmlspecialchars($testimonial['location']) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Dots -->
                <div class="flex justify-center gap-3 mt-8" id="testimonial-dots">
                    <?php foreach ($testimonials as $ti => $t): ?>
                    <button onclick="goToTestimonial(<?= $ti ?>)" class="w-3 h-3 rounded-full transition-all <?= $ti === 0 ? 'bg-primary' : 'bg-gray-300' ?>" data-dot="<?= $ti ?>"></button>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        
        <!-- Wave Divider -->
        <div class="wave-divider" style="transform:rotate(180deg);">
            <svg viewBox="0 0 1440 60" preserveAspectRatio="none"><path d="M0,30 C360,60 720,0 1440,30 L1440,60 L0,60 Z" fill="#f9fafb"/></svg>
        </div>
        <?php endif; ?>
        
<?php if (!empty($blog_active)): ?>
        <!-- Blog Section -->
        <section id="blog" style="scroll-margin-top:64px;">
            <div id="kf-blog"></div>
        </section>
<?php endif; ?>

        <?php if ($contactConfig['show_on_homepage'] ?? true): ?>
        <!-- Contact Section -->
        <section id="contact" class="py-20 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16">
                    <p class="text-sm uppercase tracking-widest text-primary font-semibold mb-2">Get In Touch</p>
                    <h2 class="font-heading text-4xl md:text-5xl font-bold text-gray-900 mb-4">Contact Us</h2>
                    <p class="text-lg text-gray-600 max-w-2xl mx-auto">Ready to improve your home comfort? Contact us today!</p>
                </div>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
                    <!-- Form Side -->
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
                    
                    <!-- Info Side -->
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
                            </div>
                        </div>
                        
                        <!-- Emergency Banner -->
                        <div class="rounded-2xl p-6 text-white" style="background:var(--secondary);">
                            <h3 class="font-heading text-xl font-bold mb-2"><i class="fas fa-exclamation-triangle mr-2"></i>Emergency Service</h3>
                            <p class="opacity-90 mb-4 text-sm">HVAC emergencies don't wait for business hours. We're available 24/7 for urgent repairs.</p>
                            <a href="tel:<?= htmlspecialchars($contact['phone']) ?>" class="btn-pill bg-white font-bold text-sm" style="color:var(--secondary);">
                                <i class="fas fa-phone-alt"></i>Emergency Hotline
                            </a>
                        </div>
                        
                        <!-- Social -->
                        <div class="flex items-center gap-3">
                            <?php if (!empty($contact['social_links']['facebook'])): ?>
                            <a href="<?= htmlspecialchars($contact['social_links']['facebook']) ?>" class="w-10 h-10 rounded-full flex items-center justify-center text-primary border border-gray-200 hover:bg-primary hover:text-white hover:border-primary transition-colors">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($contact['social_links']['instagram'])): ?>
                            <a href="<?= htmlspecialchars($contact['social_links']['instagram']) ?>" class="w-10 h-10 rounded-full flex items-center justify-center text-primary border border-gray-200 hover:bg-primary hover:text-white hover:border-primary transition-colors">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($contact['social_links']['twitter'])): ?>
                            <a href="<?= htmlspecialchars($contact['social_links']['twitter']) ?>" class="w-10 h-10 rounded-full flex items-center justify-center text-primary border border-gray-200 hover:bg-primary hover:text-white hover:border-primary transition-colors">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($contact['social_links']['linkedin'])): ?>
                            <a href="<?= htmlspecialchars($contact['social_links']['linkedin']) ?>" class="w-10 h-10 rounded-full flex items-center justify-center text-primary border border-gray-200 hover:bg-primary hover:text-white hover:border-primary transition-colors">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>
        
        <!-- Custom Pages -->
    </div>

<?php if (!empty($ecommerce_active)): ?>
        <div id="shop-page-content" style="display:none;padding:6rem 2.5rem;background:#f9fafb;"><div id="kf-shop"></div></div>
<?php endif; ?>

    <!-- Page Content Container (for service/custom/section pages) -->
    <div id="page-content" style="display: none;"></div>
    
    <!-- Footer -->
    <footer class="footer-hvac py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                <div>
                    <h3 class="font-heading text-2xl font-bold mb-2"><?= htmlspecialchars($branding['business_name']) ?></h3>
                    <p class="text-blue-200"><?= htmlspecialchars($footer['message'] ?? $branding['tagline']) ?></p>
                </div>
                <div class="md:text-right">
                    <div class="flex flex-wrap gap-4 md:justify-end mb-4">
                        <?php if (!empty($navigation['show_services'])): ?>
                        <a onclick="showHomePage();setTimeout(function(){document.getElementById('services').scrollIntoView({behavior:'smooth'})},50)" class="text-blue-200 hover:text-white transition-colors text-sm cursor-pointer">Services</a>
                        <?php endif; ?>
                        <?php if (!empty($navigation['show_why_choose_us'])): ?>
                        <a onclick="showHomePage();setTimeout(function(){document.getElementById('why-us').scrollIntoView({behavior:'smooth'})},50)" class="text-blue-200 hover:text-white transition-colors text-sm cursor-pointer">Why Us</a>
                        <?php endif; ?>
                        <a onclick="<?= ($testimonialsConfig['show_as_page'] ?? false) ? "showSectionPage('testimonials')" : "showHomePage();setTimeout(function(){document.getElementById('testimonials').scrollIntoView({behavior:'smooth'})},50)" ?>" class="text-blue-200 hover:text-white transition-colors text-sm cursor-pointer">Reviews</a>
                        <?php if (!empty($blog_active)): ?>
                        <a onclick="showHomePage();setTimeout(function(){document.getElementById('blog').scrollIntoView({behavior:'smooth'})},50)" class="text-blue-200 hover:text-white transition-colors text-sm cursor-pointer">Blog</a>
                        <?php endif; ?>
                        <a onclick="<?= ($contactConfig['show_as_page'] ?? false) ? "showSectionPage('contact')" : "showHomePage();setTimeout(function(){document.getElementById('contact').scrollIntoView({behavior:'smooth'})},50)" ?>" class="text-blue-200 hover:text-white transition-colors text-sm cursor-pointer">Contact</a>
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
    
    <!-- Booking Modal -->
    <div id="booking-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 hidden">
        <div class="bg-white rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl">
            <div class="flex items-center justify-between p-6 border-b border-gray-100">
                <h3 class="font-heading text-xl font-bold text-gray-900">Schedule Service</h3>
                <button onclick="closeBookingModal()" class="text-gray-400 hover:text-gray-900">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            
            <form id="booking-form" class="p-6 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <input type="text" required placeholder="Full Name" class="input-pill">
                    <input type="tel" required placeholder="Phone" class="input-pill">
                </div>
                <input type="email" placeholder="Email" class="input-pill">
                <select required class="input-pill">
                    <option value="">Select a service...</option>
                    <?php foreach ($services as $service): ?>
                    <option value="<?= htmlspecialchars($service['title']) ?>"><?= htmlspecialchars($service['title']) ?></option>
                    <?php endforeach; ?>
                </select>
                <textarea rows="3" placeholder="Describe your issue or needs..." class="input-pill"></textarea>
                <div class="grid grid-cols-2 gap-4">
                    <input type="date" required class="input-pill">
                    <select class="input-pill">
                        <option value="">Any time</option>
                        <option value="08:00">8:00 AM</option>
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
                <button type="submit" class="w-full btn-pill btn-pill-primary text-lg justify-center py-3">
                    <i class="fas fa-calendar-check"></i>Schedule Service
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
            about: <?= json_encode(['headline'=>$about['headline']??(!empty($about['name'])?'About '.$about['name']:'About Us'),'description'=>$about['bio']??$about['description']??'','features'=>$about['features']??[],'image'=>$about['image_url']??$about['image']??'']) ?>,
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
        
        // Navbar Scroll Effect
        window.addEventListener('scroll', () => {
            const nav = document.getElementById('navbar');
            if (window.scrollY > 50) {
                nav.classList.add('scrolled');
            } else {
                nav.classList.remove('scrolled');
            }
        });
        
        // Testimonial Rotation
        let currentTestimonial = 0;
        const totalTestimonials = <?= count($testimonials) ?>;
        
        function goToTestimonial(index) {
            currentTestimonial = index;
            updateTestimonial();
        }
        
        function updateTestimonial() {
            document.querySelectorAll('.testimonial-item').forEach((item, i) => {
                item.classList.toggle('active', i === currentTestimonial);
            });
            document.querySelectorAll('#testimonial-dots button').forEach((dot, i) => {
                dot.classList.toggle('bg-primary', i === currentTestimonial);
                dot.classList.toggle('bg-gray-300', i !== currentTestimonial);
            });
        }
        
        setInterval(() => {
            currentTestimonial = (currentTestimonial + 1) % totalTestimonials;
            updateTestimonial();
        }, 5000);
        
        // Show home page
        function showHomePage() {
            document.getElementById('home-content').style.display = 'block';
            document.getElementById('page-content').style.display = 'none';
<?php if (!empty($ecommerce_active)): ?>
            document.getElementById('shop-page-content').style.display = 'none';
<?php endif; ?>
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        // Show service page content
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
                <section class="bg-hero text-white py-20 pt-32">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                        <div class="w-20 h-20 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="${service.icon} text-3xl"></i>
                        </div>
                        <h1 class="font-heading text-4xl md:text-5xl font-bold mb-6">${pageTitle}</h1>
                        <p class="text-xl md:text-2xl font-light max-w-3xl mx-auto">${heroText}</p>
                    </div>
                </section>
                <section class="bg-gray-50 py-16">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="max-w-4xl mx-auto text-center">
                            <h2 class="font-heading text-3xl font-bold text-gray-900 mb-6">Our ${pageTitle} Services</h2>
                            <p class="text-lg text-gray-600 mb-8">${detail}</p>
                            ${services.length > 0 ? `
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-8">
                                ${services.map(s => `
                                    <div class="flex items-start text-left bg-white rounded-lg p-4 shadow-sm">
                                        <i class="fas fa-check-circle text-primary mt-1 mr-3"></i>
                                        <span class="text-gray-700">${s}</span>
                                    </div>
                                `).join('')}
                            </div>
                            ` : ''}
                        </div>
                    </div>
                </section>
                <section class="text-white py-16" style="background: var(--primary);">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                        <h2 class="font-heading text-3xl font-bold mb-6">Ready to Get Started?</h2>
                        <p class="text-xl mb-8">Contact us today for a consultation about your ${pageTitle.toLowerCase()} needs.</p>
                        <button onclick="openBookingModal('${pageTitle}')" class="bg-white text-primary px-8 py-4 rounded-lg text-lg font-semibold hover:bg-blue-50 transition-colors">
                            <i class="fas fa-calendar-check mr-2"></i>Schedule Consultation
                        </button>
                    </div>
                </section>
                <section class="bg-gray-50 py-8">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                        <button onclick="showHomePage()" class="font-medium hover:text-primary transition-colors">
                            <i class="fas fa-arrow-left mr-2"></i>Back to Home
                        </button>
                    </div>
                </section>
            `;
            
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        // Show section page (about/testimonials/contact) — Light warm professional theme
        function showSectionPage(section) {
            var data = sectionPagesData[section];
            if (!data) return;
            document.getElementById('home-content').style.display = 'none';
            var el = document.getElementById('page-content');
            el.style.display = 'block';
<?php if (!empty($ecommerce_active)): ?>
            document.getElementById('shop-page-content').style.display = 'none';
<?php endif; ?>
            var html = '<div style="padding-top:100px;">' +
                '<section style="background:linear-gradient(135deg,var(--primary),#2563eb);padding:4rem 2.5rem 3rem;position:relative;overflow:hidden;">' +
                '<svg style="position:absolute;bottom:0;left:0;width:100%;" viewBox="0 0 1440 60" preserveAspectRatio="none"><path d="M0,30 C360,60 720,0 1440,30 L1440,60 L0,60 Z" fill="#f9fafb"/></svg>' +
                '<div style="max-width:1200px;margin:0 auto;position:relative;z-index:1;">' +
                '<button onclick="showHomePage()" style="display:inline-flex;align-items:center;gap:.4rem;font-size:.8rem;font-weight:600;color:rgba(255,255,255,0.8);background:rgba(255,255,255,0.15);border:none;border-radius:999px;padding:.4rem 1rem;cursor:pointer;margin-bottom:1.5rem;backdrop-filter:blur(4px);"><i class="fas fa-arrow-left"></i> Back to Home</button>';
            if (section === 'about') {
                html += '<h1 style="font-family:Playfair Display,serif;font-size:2.75rem;font-weight:700;color:#fff;margin-bottom:.5rem;">' + (data.headline||'About Us') + '</h1>' +
                    '</div></section>' +
                    '<section style="padding:4rem 2.5rem;background:#f9fafb;">' +
                    '<div style="max-width:1200px;margin:0 auto;display:grid;grid-template-columns:' + (data.image ? '1fr 1fr' : '1fr') + ';gap:3rem;align-items:start;">' +
                    (data.image ? '<div style="border-radius:1rem;overflow:hidden;box-shadow:0 10px 40px rgba(0,0,0,0.1);"><img src="' + data.image + '" alt="" style="width:100%;aspect-ratio:4/3;object-fit:cover;"></div>' : '') +
                    '<div><p style="font-size:1rem;color:#4b5563;line-height:1.85;margin-bottom:2rem;">' + (data.description||'') + '</p>' +
                    (data.features && data.features.length ? '<div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">' + data.features.map(function(f){ return '<div style="display:flex;align-items:center;gap:.65rem;padding:.75rem 1rem;background:#fff;border-radius:.75rem;box-shadow:0 1px 3px rgba(0,0,0,0.06);"><div style="width:28px;height:28px;border-radius:50%;background:rgba(30,58,138,0.1);display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fas fa-check" style="color:var(--primary);font-size:.65rem;"></i></div><span style="font-size:.85rem;font-weight:500;color:#374151;">' + f + '</span></div>'; }).join('') + '</div>' : '') +
                    '</div></div></section>';
            } else if (section === 'testimonials') {
                html += '<h1 style="font-family:Playfair Display,serif;font-size:2.75rem;font-weight:700;color:#fff;">Customer Reviews</h1>' +
                    '</div></section>' +
                    '<section style="padding:4rem 2.5rem;background:#f9fafb;">' +
                    '<div style="max-width:1200px;margin:0 auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:1.5rem;">' +
                    (data.items||[]).map(function(t){ return '<div style="background:#fff;border-radius:1rem;padding:2rem;box-shadow:0 1px 3px rgba(0,0,0,0.06);">' +
                        '<div style="display:flex;gap:.2rem;margin-bottom:1rem;">' + Array(t.rating||5).fill('<i class="fas fa-star" style="color:var(--accent);font-size:.75rem;"></i>').join('') + '</div>' +
                        '<p style="font-size:.95rem;font-style:italic;color:#4b5563;line-height:1.7;margin-bottom:1rem;">&ldquo;' + (t.text||t.quote||'') + '&rdquo;</p>' +
                        '<div style="font-size:.85rem;font-weight:600;color:#111827;">' + (t.name||'') + '</div>' +
                        (t.location ? '<div style="font-size:.75rem;color:#9ca3af;">' + t.location + '</div>' : '') +
                        '</div>'; }).join('') +
                    '</div></section>';
            } else if (section === 'contact') {
                html += '<h1 style="font-family:Playfair Display,serif;font-size:2.75rem;font-weight:700;color:#fff;">' + (data.heading||'Contact Us') + '</h1>' +
                    '</div></section>' +
                    '<section style="padding:4rem 2.5rem;background:#f9fafb;">' +
                    '<div style="max-width:600px;margin:0 auto;text-align:center;">' +
                    (data.phone ? '<p style="font-family:Playfair Display,serif;font-size:1.75rem;color:var(--primary);margin-bottom:.5rem;"><a href="tel:' + data.phone + '" style="color:inherit;text-decoration:none;">' + data.phone + '</a></p>' : '') +
                    (data.email ? '<p style="color:#6b7280;font-size:.9rem;margin-bottom:.5rem;"><a href="mailto:' + data.email + '" style="color:inherit;text-decoration:none;">' + data.email + '</a></p>' : '') +
                    (data.address_1 ? '<p style="color:#9ca3af;font-size:.85rem;margin-bottom:.5rem;">' + data.address_1 + (data.city ? ', ' + data.city : '') + (data.state ? ', ' + data.state : '') + (data.zip ? ' ' + data.zip : '') + '</p>' : '') +
                    (data.hours ? '<p style="color:#9ca3af;font-size:.85rem;margin-bottom:2rem;">' + data.hours + '</p>' : '') +
                    '<button onclick="openBookingModal()" class="btn-pill btn-pill-primary">Schedule Service</button>' +
                    '</div></section>';
            }
            html += '</div>';
            el.innerHTML = html;
            window.scrollTo({top:0, behavior:'smooth'});
        }

        // Show custom page — Light professional theme
        function showCustomPage(slug) {
            var cp = customPagesData.find(function(p){ return p.slug === slug; });
            if (!cp) return;
            document.getElementById('home-content').style.display = 'none';
            var el = document.getElementById('page-content');
            el.style.display = 'block';
<?php if (!empty($ecommerce_active)): ?>
            document.getElementById('shop-page-content').style.display = 'none';
<?php endif; ?>
            el.innerHTML = '<div style="padding-top:100px;">' +
                '<section style="background:linear-gradient(135deg,var(--primary),#2563eb);padding:4rem 2.5rem 3rem;position:relative;overflow:hidden;">' +
                '<svg style="position:absolute;bottom:0;left:0;width:100%;" viewBox="0 0 1440 60" preserveAspectRatio="none"><path d="M0,30 C360,60 720,0 1440,30 L1440,60 L0,60 Z" fill="#f9fafb"/></svg>' +
                '<div style="max-width:1200px;margin:0 auto;position:relative;z-index:1;">' +
                '<button onclick="showHomePage()" style="display:inline-flex;align-items:center;gap:.4rem;font-size:.8rem;font-weight:600;color:rgba(255,255,255,0.8);background:rgba(255,255,255,0.15);border:none;border-radius:999px;padding:.4rem 1rem;cursor:pointer;margin-bottom:1.5rem;backdrop-filter:blur(4px);"><i class="fas fa-arrow-left"></i> Back to Home</button>' +
                '<h1 style="font-family:Playfair Display,serif;font-size:2.75rem;font-weight:700;color:#fff;">' + (cp.title||'') + '</h1>' +
                '</div></section>' +
                '<section style="padding:4rem 2.5rem;background:#f9fafb;">' +
                '<div style="max-width:900px;margin:0 auto;"><div style="background:#fff;border-radius:1rem;padding:2.5rem;box-shadow:0 1px 3px rgba(0,0,0,0.06);"><div style="font-size:.95rem;color:#4b5563;line-height:1.85;" class="prose prose-lg">' + (cp.content||'') + '</div></div></div>' +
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
            // Set min date to today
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
                    // Close mobile menu if open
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

<?php if (!empty($booking_active)): ?>
<script>
window.BOOKING_DATA = {
    user_id: <?= json_encode($page['user']['id'] ?? 0) ?>,
    username: <?= json_encode($page['user']['username'] ?? '') ?>,
    settings: <?= json_encode($booking_settings ?? []) ?>,
    primary_color: <?= json_encode($branding['primary_color'] ?? '#0D47A1') ?>,
    accent_color: <?= json_encode($branding['accent_color'] ?? '#FF6B35') ?>
};
</script>
<?php endif; ?>

</body>
</html>
