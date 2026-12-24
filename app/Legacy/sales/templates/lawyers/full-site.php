<?php
/**
 * Lawyers Full Site Template (5 Pages)
 * Dynamic template that renders content from database
 * Pages: Home, + 4 Service Pages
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
        'cta_primary' => ['text' => 'Schedule Consultation', 'link' => '#contact'],
        'cta_secondary' => ['text' => 'Learn More'],
        'email' => 'contact@example.com'
    ],
    'services' => [
        'section_title' => 'Our Legal Services',
        'section_description' => 'Comprehensive legal solutions tailored to meet your specific needs',
        'items' => [
            [
                'icon' => 'fas fa-gavel', 
                'title' => 'Criminal Defense', 
                'slug' => 'criminal-defense',
                'description' => 'Aggressive defense representation for criminal charges.', 
                'features' => ['DUI/DWI Defense', 'Felony & Misdemeanor', 'Appeals Process'],
                'page_content' => [
                    'hero_text' => 'Experienced Criminal Defense',
                    'detail' => 'We provide aggressive representation for all criminal matters, protecting your rights and fighting for the best possible outcome.',
                    'services' => ['DUI/DWI Defense', 'Drug Crime Defense', 'Assault & Battery', 'Theft & Property Crimes', 'White Collar Crimes', 'Federal Criminal Defense']
                ]
            ],
            [
                'icon' => 'fas fa-home', 
                'title' => 'Real Estate Law', 
                'slug' => 'real-estate',
                'description' => 'Complete real estate legal services.', 
                'features' => ['Property Transactions', 'Title Issues', 'Contract Review'],
                'page_content' => [
                    'hero_text' => 'Real Estate Legal Experts',
                    'detail' => 'Navigate complex real estate transactions with confidence through our expert legal guidance.',
                    'services' => ['Residential Purchases', 'Commercial Transactions', 'Property Disputes', 'Title Issues', 'Landlord-Tenant Law', 'Real Estate Litigation']
                ]
            ],
            [
                'icon' => 'fas fa-briefcase', 
                'title' => 'Business Law', 
                'slug' => 'business-law',
                'description' => 'Comprehensive business legal services.', 
                'features' => ['Business Formation', 'Contract Negotiation', 'Compliance Issues'],
                'page_content' => [
                    'hero_text' => 'Business Law Solutions',
                    'detail' => 'Helping businesses navigate legal complexities with strategic counsel and practical solutions.',
                    'services' => ['Business Formation', 'Contract Drafting', 'Mergers & Acquisitions', 'Employment Law', 'Intellectual Property', 'Business Litigation']
                ]
            ],
            [
                'icon' => 'fas fa-users', 
                'title' => 'Family Law', 
                'slug' => 'family-law',
                'description' => 'Compassionate family legal services.', 
                'features' => ['Divorce', 'Child Custody', 'Adoption'],
                'page_content' => [
                    'hero_text' => 'Family Law Advocacy',
                    'detail' => 'Compassionate representation for family matters, protecting your interests and your loved ones.',
                    'services' => ['Divorce & Separation', 'Child Custody', 'Child Support', 'Adoption', 'Prenuptial Agreements', 'Domestic Violence']
                ]
            ]
        ]
    ],
    'about' => [
        'name' => 'Attorney John Smith',
        'title' => 'Senior Partner & Lead Attorney',
        'bio' => 'With over 20 years of legal experience, our dedicated attorney brings expertise, integrity, and personalized attention to every client case.',
        'bio_full' => 'Attorney John Smith has been practicing law for over two decades, earning a reputation for excellence and client-focused representation. He graduated from a top law school and has successfully handled thousands of cases across multiple practice areas.',
        'image_url' => 'https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?w=400&h=400&fit=crop',
        'credentials' => [
            ['icon' => 'fas fa-graduation-cap', 'title' => 'Bar Certified Attorney', 'subtitle' => 'Licensed attorney with Juris Doctor degree'],
            ['icon' => 'fas fa-balance-scale', 'title' => 'Client-Focused Representation', 'subtitle' => 'Personalized legal strategy for your case'],
            ['icon' => 'fas fa-trophy', 'title' => 'Proven Track Record', 'subtitle' => 'Successful case outcomes and client satisfaction']
        ],
        'badges' => ['Bar Certified', '20+ Years', 'Award-Winning']
    ],
    'testimonials' => [
        'section_title' => 'What Our Clients Say',
        'items' => [
            ['name' => 'Michael Johnson', 'text' => 'Attorney Smith provided exceptional representation during my criminal case. His expertise and dedication resulted in the best possible outcome.', 'rating' => 5, 'type' => 'Criminal Defense Client'],
            ['name' => 'Sarah Davis', 'text' => 'The real estate transaction was complex, but John guided us through every step with professionalism and clear communication.', 'rating' => 5, 'type' => 'Real Estate Client'],
            ['name' => 'Robert Chen', 'text' => 'Outstanding business law expertise. John helped us navigate complex corporate matters with ease.', 'rating' => 5, 'type' => 'Business Law Client']
        ]
    ],
    'stats' => [
        'years_experience' => 20,
        'cases_won' => 500,
        'success_rate' => 98
    ],
    'contact' => [
        'heading' => 'Contact Us',
        'subheading' => 'Get in touch for a free consultation',
        'phone' => '(555) 123-4567',
        'email' => 'contact@example.com',
        'hours' => 'Mon-Fri: 9AM-6PM',
        'address' => ['line1' => '123 Legal Plaza', 'line2' => 'Downtown, State 12345']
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
        
        .loading {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #0a0a0a 0%, #111827 100%);
            color: white;
        }
        
        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid rgba(255,255,255,0.3);
            border-top: 4px solid var(--accent);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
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
    <!-- Loading Screen -->
    <div id="loading-screen" class="loading">
        <div class="text-center">
            <div class="spinner mx-auto mb-4"></div>
            <p class="text-xl">Loading...</p>
        </div>
    </div>

    <!-- Booking Modal -->
    <div id="booking-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4" style="z-index:9999;">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full overflow-y-auto" style="max-height:90vh;">
            <div class="bg-hero text-white p-6 rounded-t-lg">
                <div class="flex justify-between items-center">
                    <div>
                        <h2 class="font-serif text-2xl font-bold"><?= htmlspecialchars($booking_settings['form_title'] ?? 'Schedule Your Consultation') ?></h2>
                        <p class="text-white/70 mt-1"><?= htmlspecialchars($booking_settings['form_subtitle'] ?? 'Get expert legal advice tailored to your needs') ?></p>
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
                                <?php foreach ($services['items'] as $service): ?>
                                <option value="<?= htmlspecialchars($service['title']) ?>"><?= htmlspecialchars($service['title']) ?></option>
                                <?php endforeach; ?>
                                <option value="Consultation">Consultation</option>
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
                        <label class="block text-sm font-medium text-gray-700 mb-3">Preferred Consultation Method</label>
                        <div class="space-y-3">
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
                            <label class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                                <input type="radio" name="consultationType" value="<?= htmlspecialchars($type['value']) ?>" class="mr-3">
                                <div><div class="font-medium"><?= htmlspecialchars($type['title']) ?></div><div class="text-sm text-gray-600"><?= htmlspecialchars($type['subtitle']) ?></div></div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-shield-alt text-blue-700 mt-1 mr-3"></i>
                            <div class="text-sm text-gray-700">
                                <p class="font-medium mb-1">Your Privacy is Protected</p>
                                <p>All information shared is confidential and protected by attorney-client privilege.</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-4 pt-4">
                        <button type="submit" class="flex-1 text-white px-6 py-3 rounded-lg font-semibold transition-colors" style="background: var(--primary);">
                            <i class="fas fa-calendar-check mr-2"></i>Schedule Consultation
                        </button>
                        <button type="button" onclick="closeBookingModal()" class="flex-1 bg-gray-300 text-gray-700 px-6 py-3 rounded-lg font-semibold hover:bg-gray-400 transition-colors">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div id="main-content" style="display: none;">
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
                            <a href="#" onclick="showHomePage()" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">Home</a>
                            
                            <?php if ($dropdownSection === 'services'): ?>
                            <!-- Services Dropdown (default) -->
                            <div class="relative" id="services-dd-wrap">
                                <button type="button" onclick="toggleNavDropdown('services-dd')" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium flex items-center">
                                    Services <i class="fas fa-chevron-down ml-1 text-xs"></i>
                                </button>
                                <div id="services-dd" class="hidden absolute left-0 top-full w-56 bg-white rounded-md shadow-lg z-50">
                                    <div class="py-1">
                                        <?php foreach ($services['items'] as $service): ?>
                                        <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600" onclick="closeNavDropdowns(); showPageContent('<?= htmlspecialchars($service['slug']) ?>'); return false;"><?= htmlspecialchars($service['title']) ?></a>
                                        <?php endforeach; ?>
                                        <?php foreach ($customPages as $cp): ?>
                                        <?php if (($cp['nav_placement'] ?? 'dropdown') === 'dropdown'): ?>
                                        <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600" onclick="closeNavDropdowns(); showCustomPage('<?= htmlspecialchars($cp['slug'] ?? '') ?>'); return false;"><?= htmlspecialchars($cp['title']) ?></a>
                                        <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php if ($aboutConfig['show_on_homepage'] || $aboutConfig['show_as_page']): ?>
                            <a href="#" onclick="<?= $aboutConfig['show_as_page'] ? "showSectionPage('about')" : "showHomePage(); setTimeout(() => document.getElementById('about')?.scrollIntoView({behavior:'smooth'}), 100)" ?>; return false;" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">About</a>
                            <?php endif; ?>
                            <?php else: ?>
                            <!-- About Dropdown (user selected) -->
                            <a href="#" onclick="showHomePage(); setTimeout(() => document.getElementById('services')?.scrollIntoView({behavior:'smooth'}), 100); return false;" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">Services</a>
                            <?php if ($aboutConfig['show_on_homepage'] || $aboutConfig['show_as_page']): ?>
                            <div class="relative" id="about-dd-wrap">
                                <button type="button" onclick="toggleNavDropdown('about-dd')" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium flex items-center">
                                    About <i class="fas fa-chevron-down ml-1 text-xs"></i>
                                </button>
                                <div id="about-dd" class="hidden absolute left-0 top-full w-56 bg-white rounded-md shadow-lg z-50">
                                    <div class="py-1">
                                        <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600" onclick="closeNavDropdowns(); <?= $aboutConfig['show_as_page'] ? "showSectionPage('about')" : "showHomePage(); setTimeout(() => document.getElementById('about')?.scrollIntoView({behavior:'smooth'}), 100)" ?>; return false;">Our Story</a>
                                        <?php foreach ($customPages as $cp): ?>
                                        <?php if (($cp['nav_placement'] ?? 'dropdown') === 'dropdown'): ?>
                                        <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600" onclick="closeNavDropdowns(); showCustomPage('<?= htmlspecialchars($cp['slug'] ?? '') ?>'); return false;"><?= htmlspecialchars($cp['title']) ?></a>
                                        <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php if ($testimonialsConfig['show_on_homepage'] || $testimonialsConfig['show_as_page']): ?>
                            <a href="#" onclick="<?= $testimonialsConfig['show_as_page'] ? "showSectionPage('testimonials')" : "showHomePage(); setTimeout(() => document.getElementById('testimonials')?.scrollIntoView({behavior:'smooth'}), 100)" ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">Testimonials</a>
                            <?php endif; ?>
                            <?php if ($contactConfig['show_on_homepage'] || $contactConfig['show_as_page']): ?>
                            <a href="#" onclick="<?= $contactConfig['show_as_page'] ? "showSectionPage('contact')" : "showHomePage(); setTimeout(() => document.getElementById('contact')?.scrollIntoView({behavior:'smooth'}), 100)" ?>" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">Contact</a>
                            <?php endif; ?>
                            <?php if (!empty($ecommerce_active)): ?>
                            <a href="#" onclick="showShopPage()" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">Shop</a>
                            <?php endif; ?>
                            <?php if (!empty($blog_active)): ?>
                            <a href="#" onclick="showBlogPage()" class="text-gray-700 hover:text-blue-600 px-3 py-2 rounded-md text-sm font-medium">Blog</a>
                            <?php endif; ?>
                            <button onclick="openBookingModal()" class="btn-primary text-white px-4 py-2 rounded-md text-sm font-medium">
                                <i class="fas fa-calendar-check mr-1"></i>Free Consultation
                            </button>
                        </div>
                    </div>
                    <div class="md:hidden">
                        <button type="button" class="text-gray-700" onclick="toggleMobileMenu()">
                            <i class="fas fa-bars text-xl"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div id="mobile-menu" class="md:hidden hidden bg-white border-t">
                <div class="px-2 pt-2 pb-3 space-y-1">
                    <a href="#" onclick="showHomePage()" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium">Home</a>
                    <div class="space-y-1">
                        <div class="text-gray-500 px-3 py-1 text-sm font-medium">Services</div>
                        <?php foreach ($services['items'] as $service): ?>
                        <a href="#" class="text-gray-600 block px-6 py-2 rounded-md text-base font-medium" onclick="showPageContent('<?= htmlspecialchars($service['slug']) ?>')"><?= htmlspecialchars($service['title']) ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($aboutConfig['show_on_homepage'] || $aboutConfig['show_as_page']): ?>
                    <a href="#" onclick="<?= $aboutConfig['show_as_page'] ? "showSectionPage('about')" : "showHomePage(); setTimeout(() => document.getElementById('about')?.scrollIntoView({behavior:'smooth'}), 100)" ?>" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium">About</a>
                    <?php endif; ?>
                    <?php if ($testimonialsConfig['show_on_homepage'] || $testimonialsConfig['show_as_page']): ?>
                    <a href="#" onclick="<?= $testimonialsConfig['show_as_page'] ? "showSectionPage('testimonials')" : "showHomePage(); setTimeout(() => document.getElementById('testimonials')?.scrollIntoView({behavior:'smooth'}), 100)" ?>" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium">Testimonials</a>
                    <?php endif; ?>
                    <?php if ($contactConfig['show_on_homepage'] || $contactConfig['show_as_page']): ?>
                    <a href="#" onclick="<?= $contactConfig['show_as_page'] ? "showSectionPage('contact')" : "showHomePage(); setTimeout(() => document.getElementById('contact')?.scrollIntoView({behavior:'smooth'}), 100)" ?>" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium">Contact</a>
                    <?php endif; ?>
                    <?php if (!empty($ecommerce_active)): ?>
                    <a href="#" onclick="showShopPage()" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium">Shop</a>
                    <?php endif; ?>
                    <?php if (!empty($blog_active)): ?>
                    <a href="#" onclick="showBlogPage()" class="text-gray-700 block px-3 py-2 rounded-md text-base font-medium">Blog</a>
                    <?php endif; ?>
                    <button onclick="openBookingModal()" class="btn-primary text-white block w-full text-left px-3 py-2 rounded-md text-base font-medium mt-2">Book Consultation</button>
                </div>
            </div>
        </nav>

        <!-- Main Home Content -->
        <div id="home-content">
            <!-- Hero Section -->
            <section class="bg-hero min-h-screen flex items-center justify-center text-white relative pt-16">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                    <div class="max-w-4xl mx-auto">
                        <?php if (!empty($hero['tagline'])): ?>
                        <p class="text-lg md:text-xl mb-4 font-light tracking-wider text-yellow-400"><?= htmlspecialchars($hero['tagline']) ?></p>
                        <?php endif; ?>
                        
                        <h1 class="font-serif text-4xl md:text-6xl font-bold mb-6"><?= htmlspecialchars($hero['headline']) ?></h1>
                        <p class="text-xl md:text-2xl mb-8 font-light"><?= htmlspecialchars($hero['subheadline']) ?></p>
                        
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
                            <button onclick="openBookingModal()" class="btn-primary text-white px-8 py-4 rounded-lg text-lg font-semibold">
                                <i class="fas fa-calendar-check mr-2"></i><?= htmlspecialchars($hero['cta_primary']['text']) ?>
                            </button>
                            <button onclick="document.getElementById('services').scrollIntoView({behavior: 'smooth'})" class="bg-transparent border-2 border-white text-white px-8 py-4 rounded-lg text-lg font-semibold hover:bg-white hover:text-gray-900 transition-all">
                                <i class="fas fa-arrow-down mr-2"></i><?= htmlspecialchars($hero['cta_secondary']['text']) ?>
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
                        <h2 class="font-serif text-3xl md:text-4xl font-bold text-gray-900 mb-4"><?= htmlspecialchars($services['section_title']) ?></h2>
                        <p class="text-xl text-gray-600 max-w-3xl mx-auto"><?= htmlspecialchars($services['section_description']) ?></p>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-<?= min(count($services['items']), 4) ?> gap-8 mb-12">
                        <?php foreach ($services['items'] as $service): ?>
                        <div class="feature-card bg-white p-8 rounded-xl shadow-lg cursor-pointer" onclick="showPageContent('<?= htmlspecialchars($service['slug']) ?>')">
                            <div class="w-16 h-16 rounded-full flex items-center justify-center mb-6" style="background: color-mix(in srgb, var(--primary) 15%, white);">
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
                            <div class="mt-4 font-medium" style="color: var(--primary);">
                                Learn More <i class="fas fa-arrow-right ml-1"></i>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <!-- About Section -->
            <?php if (($aboutConfig['show_on_homepage']) && (!empty($about['bio'] ?? '') || !empty($about['name'] ?? ''))): ?>
            <section id="about" class="py-20 bg-white">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                        <div>
                            <h2 class="font-serif text-3xl md:text-4xl font-bold text-gray-900 mb-6">Meet <?= htmlspecialchars($about['name']) ?></h2>
                            <div id="bio-preview">
                                <p class="text-lg text-gray-600 mb-6"><?= htmlspecialchars($about['bio']) ?></p>
                            </div>
                            <div id="bio-full" class="hidden">
                                <p class="text-lg text-gray-600 mb-6"><?= htmlspecialchars($about['bio_full'] ?? $about['bio']) ?></p>
                            </div>
                            <button onclick="toggleBio()" class="font-medium transition-colors mb-6" style="color: var(--primary);">
                                <span id="bio-toggle-text">Read Full Bio</span> <i id="bio-toggle-icon" class="fas fa-chevron-down ml-1"></i>
                            </button>
                            
                            <div class="space-y-4 mb-8">
                                <?php foreach ($about['credentials'] as $cred): ?>
                                <div class="flex items-center">
                                    <div class="w-12 h-12 rounded-full flex items-center justify-center mr-4" style="background: color-mix(in srgb, var(--primary) 15%, white);">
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
                                <img src="<?= htmlspecialchars($about['image_url'] ?? $about['image'] ?? '') ?>" alt="<?= htmlspecialchars($about['name']) ?>" class="w-80 h-80 rounded-full object-cover shadow-2xl">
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
                                    <span class="px-3 py-1 rounded-full text-sm" style="background: color-mix(in srgb, var(--primary) 15%, white); color: var(--primary);"><?= htmlspecialchars($badge) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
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
            <section class="py-16 bg-gray-50">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="bg-white rounded-2xl shadow-xl p-8 md:p-12">
                        <div class="grid grid-cols-1 md:grid-cols-<?= min(count($statsItems), 4) ?> gap-8 text-center">
                            <?php foreach ($statsItems as $statItem): ?>
                            <div>
                                <div class="text-4xl md:text-5xl font-bold mb-2" style="color: var(--primary);">
                                    <?= htmlspecialchars($statItem['number']) ?>
                                </div>
                                <p class="text-lg font-semibold text-gray-900 mb-2"><?= htmlspecialchars($statItem['label']) ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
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
            <section id="testimonials" class="py-20 bg-white">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="text-center mb-16">
                        <h2 class="font-serif text-3xl md:text-4xl font-bold text-gray-900 mb-4"><?= htmlspecialchars($testimonials['section_title'] ?? 'What Our Clients Say') ?></h2>
                    </div>
                    <?php if (!empty($validTestimonials)): ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-<?= min(count($validTestimonials), 3) ?> gap-8">
                        <?php foreach ($validTestimonials as $testimonial): ?>
                        <div class="bg-gray-50 p-6 rounded-xl">
                            <?php if (!empty($testimonial['rating'])): ?>
                            <div class="flex items-center mb-4">
                                <div class="flex text-yellow-400">
                                    <?php for ($i = 0; $i < (int)$testimonial['rating']; $i++): ?>
                                    <i class="fas fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($testimonial['text'])): ?>
                            <p class="text-gray-600 mb-4">"<?= htmlspecialchars($testimonial['text']) ?>"</p>
                            <?php endif; ?>
                            <?php if (!empty($testimonial['name'])): ?>
                            <div class="flex items-center">
                                <div class="w-12 h-12 rounded-full flex items-center justify-center mr-4" style="background: color-mix(in srgb, var(--primary) 15%, white);">
                                    <i class="fas fa-user" style="color: var(--primary);"></i>
                                </div>
                                <div>
                                    <h4 class="font-semibold text-gray-900"><?= htmlspecialchars($testimonial['name']) ?></h4>
                                    <p class="text-sm text-gray-500"><?= htmlspecialchars($testimonial['type'] ?? 'Client') ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <p class="text-center text-gray-400 py-8">Testimonials coming soon.</p>
                    <?php endif; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- Contact Section -->
            <?php if (($contactConfig['show_on_homepage']) && (!empty($contact['phone'] ?? '') || !empty($contact['email'] ?? ''))): ?>
            <section id="contact" class="py-20 bg-white">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="text-center mb-16">
                        <h2 class="font-serif text-3xl md:text-4xl font-bold text-gray-900 mb-4"><?= htmlspecialchars($contact['heading']) ?></h2>
                    </div>
                    
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
                        <div class="bg-gray-50 rounded-2xl p-8">
                            <h3 class="font-serif text-2xl font-semibold text-gray-900 mb-6">Get In Touch</h3>
                            <form id="contact-form" class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <input type="text" name="firstName" required placeholder="First Name" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <input type="text" name="lastName" required placeholder="Last Name" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <input type="email" name="email" required placeholder="Email" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <input type="tel" name="phone" required placeholder="Phone" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                </div>
                                <textarea name="message" rows="4" placeholder="Your message..." class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                                <button type="submit" class="w-full btn-primary text-white py-4 rounded-lg text-lg font-semibold">
                                    <i class="fas fa-paper-plane mr-2"></i>Send Message
                                </button>
                            </form>
                            <div class="mt-6 p-4 bg-green-50 border border-green-200 rounded-lg hidden" id="success-message">
                                <div class="flex items-center">
                                    <i class="fas fa-check-circle text-green-600 mr-3"></i>
                                    <p class="text-green-800 font-medium">Thank you! Your message has been sent.</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="space-y-8">
                            <div>
                                <h3 class="font-serif text-2xl font-semibold text-gray-900 mb-6">Contact Information</h3>
                                <div class="space-y-6">
                                    <div class="flex items-start">
                                        <div class="w-12 h-12 rounded-lg flex items-center justify-center mr-4" style="background: color-mix(in srgb, var(--primary) 15%, white);">
                                            <i class="fas fa-map-marker-alt" style="color: var(--primary);"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-semibold text-gray-900 mb-1">Address</h4>
                                            <div class="text-gray-600"><?= htmlspecialchars($contact['address']['line1']) ?><br><?= htmlspecialchars($contact['address']['line2']) ?></div>
                                        </div>
                                    </div>
                                    <div class="flex items-start">
                                        <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                                            <i class="fas fa-phone text-green-600"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-semibold text-gray-900 mb-1">Phone</h4>
                                            <a href="tel:<?= htmlspecialchars($contact['phone']) ?>" class="text-gray-600 hover:opacity-80"><?= htmlspecialchars($contact['phone']) ?></a>
                                        </div>
                                    </div>
                                    <div class="flex items-start">
                                        <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mr-4">
                                            <i class="fas fa-envelope text-purple-600"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-semibold text-gray-900 mb-1">Email</h4>
                                            <a href="mailto:<?= htmlspecialchars($contact['email']) ?>" class="text-gray-600 hover:text-blue-600"><?= htmlspecialchars($contact['email']) ?></a>
                                        </div>
                                    </div>
                                    <?php if (!empty($contact['hours'])): ?>
                                    <div class="flex items-start">
                                        <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center mr-4">
                                            <i class="fas fa-clock text-yellow-600"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-semibold text-gray-900 mb-1">Hours</h4>
                                            <div class="text-gray-600"><?= htmlspecialchars($contact['hours']) ?></div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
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
            <div class="pt-16">
                <div id="kf-shop"></div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($blog_active)): ?>
        <!-- Blog Page Container -->
        <div id="blog-page-content" style="display: none;">
            <div class="pt-16">
                <div id="kf-blog"></div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Footer -->
        <footer class="bg-gray-900 text-white py-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                    <div>
                        <div class="font-serif text-2xl font-bold mb-4"><?= htmlspecialchars($meta['business_name']) ?></div>
                        <p class="text-gray-300 mb-6"><?= htmlspecialchars($footer['message'] ?? 'Providing exceptional legal services with compassion, expertise, and personalized attention.') ?></p>
                    </div>
                    <div>
                        <h3 class="font-serif text-xl font-semibold mb-4">Quick Links</h3>
                        <ul class="space-y-2">
                            <li><a href="#" class="text-gray-400 hover:text-white" onclick="showHomePage()">Home</a></li>
                            <li><a href="#about" class="text-gray-400 hover:text-white" onclick="showHomePage()">About Us</a></li>
                            <li><a href="#testimonials" class="text-gray-400 hover:text-white" onclick="showHomePage()">Testimonials</a></li>
                            <li><a href="#contact" class="text-gray-400 hover:text-white" onclick="showHomePage()">Contact</a></li>
                            <?php if (!empty($ecommerce_active)): ?>
                            <li><a href="#" class="text-gray-400 hover:text-white" onclick="showShopPage()">Shop</a></li>
                            <?php endif; ?>
                            <?php if (!empty($blog_active)): ?>
                            <li><a href="#" class="text-gray-400 hover:text-white" onclick="showBlogPage()">Blog</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <div>
                        <h3 class="font-serif text-xl font-semibold mb-4">Our Services</h3>
                        <ul class="space-y-2">
                            <?php foreach ($services['items'] as $service): ?>
                            <li><a href="#" class="text-gray-400 hover:text-white" onclick="showPageContent('<?= htmlspecialchars($service['slug']) ?>')"><?= htmlspecialchars($service['title']) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div>
                        <h3 class="font-serif text-xl font-semibold mb-4">Contact Us</h3>
                        <ul class="space-y-4">
                            <li class="flex items-start">
                                <i class="fas fa-map-marker-alt mt-1 mr-3 text-gray-400"></i>
                                <div class="text-gray-400"><?= htmlspecialchars($contact['address']['line1']) ?><br><?= htmlspecialchars($contact['address']['line2']) ?></div>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-phone mt-1 mr-3 text-gray-400"></i>
                                <a href="tel:<?= htmlspecialchars($contact['phone']) ?>" class="text-gray-400 hover:text-white"><?= htmlspecialchars($contact['phone']) ?></a>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-envelope mt-1 mr-3 text-gray-400"></i>
                                <a href="mailto:<?= htmlspecialchars($contact['email']) ?>" class="text-gray-400 hover:text-white"><?= htmlspecialchars($contact['email']) ?></a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="border-t border-gray-800 mt-12 pt-8 text-center text-gray-400 text-sm">
                    <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($meta['business_name']) ?>. All rights reserved.</p>
                    <p class="mt-2">Powered by <a href="https://kfdigitals.com" class="text-white hover:underline">KF Digitals</a></p>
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

        function toggleMobileMenu() {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        }

        function toggleNavDropdown(id) {
            const dd = document.getElementById(id);
            if (!dd) return;
            const isHidden = dd.classList.contains('hidden');
            closeNavDropdowns();
            if (isHidden) dd.classList.remove('hidden');
        }

        function closeNavDropdowns() {
            ['services-dd', 'about-dd'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.classList.add('hidden');
            });
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('#services-dd-wrap') && !e.target.closest('#about-dd-wrap')) {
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
                contentHtml = `<div class="grid grid-cols-1 md:grid-cols-2 gap-8"><div class="prose prose-lg max-w-none">${page.content || ''}</div></div>`;
            } else if (layout === 'text-rows') {
                contentHtml = `<div class="prose prose-lg max-w-none">${page.content || ''}</div>`;
            } else if (layout === 'bullet-points') {
                const lines = (page.content || '').split('\n').filter(l => l.trim());
                contentHtml = `<ul class="space-y-4">${lines.map(line => `<li class="flex items-start"><i class="fas fa-check-circle text-green-500 mt-1 mr-3"></i><span>${line}</span></li>`).join('')}</ul>`;
            } else if (layout === 'text-photo') {
                contentHtml = `
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                        <div class="prose prose-lg max-w-none">${page.content || ''}</div>
                        ${page.image_url ? `<div><img src="${page.image_url}" alt="${page.title}" class="w-full rounded-xl shadow-lg"></div>` : ''}
                    </div>`;
            }
            
            const html = `
                <section class="bg-hero text-white py-20 pt-32">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                        <div class="w-20 h-20 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="fas fa-file-alt text-3xl"></i>
                        </div>
                        <h1 class="font-serif text-4xl md:text-5xl font-bold mb-6">${page.title}</h1>
                    </div>
                </section>
                <section class="bg-white py-16">
                    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                        ${contentHtml}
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
            const layout = sectionData[section]?.layout || 'centered';
            
            if (section === 'about') {
                const a = sectionData.about;
                html = `
                    <section class="bg-hero text-white py-20 pt-32">
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                            <div class="w-20 h-20 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-6">
                                <i class="fas fa-user text-3xl"></i>
                            </div>
                            <h1 class="font-serif text-4xl md:text-5xl font-bold mb-6">About ${a.name || 'Us'}</h1>
                            <p class="text-xl md:text-2xl font-light max-w-3xl mx-auto">${a.title || ''}</p>
                        </div>
                    </section>
                    <section class="bg-white py-16">
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                            <div class="${layout === 'two-column' ? 'grid grid-cols-1 lg:grid-cols-2 gap-12 items-center' : layout === 'sidebar' ? 'flex gap-8' : 'max-w-4xl mx-auto'}">
                                ${layout === 'sidebar' ? '<div class="w-64 shrink-0"><img src="' + (a.image_url || '') + '" class="w-full rounded-xl shadow-lg" alt=""></div><div class="flex-1">' : ''}
                                ${layout === 'two-column' ? '<div class="text-center lg:text-left"><img src="' + (a.image_url || '') + '" class="w-64 h-64 rounded-full object-cover mx-auto lg:mx-0 shadow-xl" alt=""></div><div>' : ''}
                                <div class="${layout === 'centered' ? 'text-center' : ''}">
                                    <p class="text-lg text-gray-600 mb-6">${a.bio_full || a.bio || ''}</p>
                                    ${a.credentials ? `<div class="space-y-4 mt-8">${a.credentials.map(c => `
                                        <div class="flex items-center ${layout === 'centered' ? 'justify-center' : ''}">
                                            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mr-4">
                                                <i class="${c.icon}" style="color: var(--primary);"></i>
                                            </div>
                                            <div class="text-left">
                                                <h4 class="font-semibold text-gray-900">${c.title}</h4>
                                                <p class="text-gray-600">${c.subtitle}</p>
                                            </div>
                                        </div>
                                    `).join('')}</div>` : ''}
                                </div>
                                ${layout === 'two-column' || layout === 'sidebar' ? '</div>' : ''}
                            </div>
                        </div>
                    </section>`;
            } else if (section === 'testimonials') {
                const t = sectionData.testimonials;
                html = `
                    <section class="bg-hero text-white py-20 pt-32">
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                            <div class="w-20 h-20 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-6">
                                <i class="fas fa-quote-right text-3xl"></i>
                            </div>
                            <h1 class="font-serif text-4xl md:text-5xl font-bold mb-6">${t.section_title || 'Testimonials'}</h1>
                        </div>
                    </section>
                    <section class="bg-white py-16">
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                                ${(t.items || []).map(item => `
                                    <div class="bg-gray-50 p-6 rounded-xl">
                                        <div class="flex text-yellow-400 mb-4">
                                            ${'<i class="fas fa-star"></i>'.repeat(item.rating || 5)}
                                        </div>
                                        <p class="text-gray-600 mb-4">"${item.text}"</p>
                                        <div class="flex items-center">
                                            <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mr-4">
                                                <i class="fas fa-user text-blue-600"></i>
                                            </div>
                                            <div>
                                                <h4 class="font-semibold text-gray-900">${item.name}</h4>
                                                <p class="text-sm text-gray-500">${item.type || 'Client'}</p>
                                            </div>
                                        </div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    </section>`;
            } else if (section === 'contact') {
                const c = sectionData.contact;
                html = `
                    <section class="bg-hero text-white py-20 pt-32">
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                            <div class="w-20 h-20 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-6">
                                <i class="fas fa-phone-alt text-3xl"></i>
                            </div>
                            <h1 class="font-serif text-4xl md:text-5xl font-bold mb-6">${c.heading || 'Contact Us'}</h1>
                            <p class="text-xl md:text-2xl font-light max-w-3xl mx-auto">${c.subheading || ''}</p>
                        </div>
                    </section>
                    <section class="bg-white py-16">
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
                                <div class="bg-gray-50 rounded-2xl p-8">
                                    <h3 class="font-serif text-2xl font-semibold text-gray-900 mb-6">Get In Touch</h3>
                                    <form class="space-y-6" onsubmit="event.preventDefault(); alert('Thank you! We will be in touch soon.');">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <input type="text" required placeholder="First Name" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                            <input type="text" required placeholder="Last Name" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                        </div>
                                        <input type="email" required placeholder="Email" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                        <input type="tel" placeholder="Phone" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                        <textarea rows="4" placeholder="How can we help?" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                                        <button type="submit" class="w-full text-white px-6 py-3 rounded-lg font-semibold transition-colors" style="background: var(--primary);">
                                            <i class="fas fa-paper-plane mr-2"></i>Send Message
                                        </button>
                                    </form>
                                </div>
                                <div>
                                    <div class="text-white rounded-2xl p-8 mb-6" style="background: var(--primary);">
                                        <h3 class="font-serif text-2xl font-semibold mb-6">Contact Information</h3>
                                        <div class="space-y-4">
                                            ${c.phone ? `<div class="flex items-center"><i class="fas fa-phone-alt mr-4"></i><a href="tel:${c.phone}" class="hover:underline">${c.phone}</a></div>` : ''}
                                            ${c.email ? `<div class="flex items-center"><i class="fas fa-envelope mr-4"></i><a href="mailto:${c.email}" class="hover:underline">${c.email}</a></div>` : ''}
                                            ${c.address_1 ? `<div class="flex items-start"><i class="fas fa-map-marker-alt mr-4 mt-1"></i><div>${c.address_1}${c.address_2 ? '<br>' + c.address_2 : ''}</div></div>` : ''}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>`;
            }
            
            html += `
                <section class="bg-gray-50 py-8">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                        <button onclick="showHomePage()" class="font-medium hover:opacity-80" style="color: var(--primary);">
                            <i class="fas fa-arrow-left mr-2"></i>Back to Home
                        </button>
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
                <section class="bg-hero text-white py-20 pt-32">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                        <div class="w-20 h-20 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="${service.icon} text-3xl"></i>
                        </div>
                        <h1 class="font-serif text-4xl md:text-5xl font-bold mb-6">${pageTitle}</h1>
                        <p class="text-xl md:text-2xl font-light max-w-3xl mx-auto">${heroText}</p>
                    </div>
                </section>
                <section class="bg-white py-16">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div class="max-w-4xl mx-auto text-center">
                            <h2 class="font-serif text-3xl font-bold text-gray-900 mb-6">Our ${pageTitle} Services</h2>
                            <p class="text-lg text-gray-600 mb-8">${detail}</p>
                            ${services.length > 0 ? `
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-8">
                                ${services.map(s => `
                                    <div class="flex items-start text-left">
                                        <i class="fas fa-check-circle mt-1 mr-3" style="color: var(--primary);"></i>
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
                        <h2 class="font-serif text-3xl font-bold mb-6">Ready to Get Started?</h2>
                        <p class="text-xl mb-8">Contact us today for a consultation about your ${pageTitle.toLowerCase()} needs.</p>
                        <button onclick="openBookingModal()" class="btn-primary text-white px-8 py-4 rounded-lg text-lg font-semibold">
                            <i class="fas fa-calendar-check mr-2"></i>Schedule Consultation
                        </button>
                    </div>
                </section>
                <section class="bg-gray-50 py-8">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                        <button onclick="showHomePage()" class="font-medium hover:opacity-80" style="color: var(--primary);">
                            <i class="fas fa-arrow-left mr-2"></i>Back to Home
                        </button>
                    </div>
                </section>
            `;
            
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function openBookingModal() {
            document.getElementById('booking-modal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeBookingModal() {
            document.getElementById('booking-modal').classList.add('hidden');
            document.body.style.overflow = 'auto';
            document.getElementById('booking-form').reset();
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('booking-modal').addEventListener('click', function(e) {
                if (e.target === this) closeBookingModal();
            });

            document.getElementById('contact-form').addEventListener('submit', function(e) {
                e.preventDefault();
                const btn = this.querySelector('button[type="submit"]');
                const successMsg = document.getElementById('success-message');
                btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...';
                btn.disabled = true;
                setTimeout(() => {
                    successMsg.classList.remove('hidden');
                    this.reset();
                    setTimeout(() => successMsg.classList.add('hidden'), 5000);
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
            
            if (full.classList.contains('hidden')) {
                preview.classList.add('hidden');
                full.classList.remove('hidden');
                text.textContent = 'Show Less';
                icon.classList.replace('fa-chevron-down', 'fa-chevron-up');
            } else {
                preview.classList.remove('hidden');
                full.classList.add('hidden');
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
    primary_color: <?= json_encode($branding['primary_color'] ?? '#1e3a8a') ?>,
    accent_color: <?= json_encode($branding['accent_color'] ?? '#b8860b') ?>
};
</script>
<?php endif; ?>

</body>
</html>