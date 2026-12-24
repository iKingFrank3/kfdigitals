<?php
/**
 * Template Showcase Page
 * Route: /templates/[industry]
 * Shows landing-page / full-site toggle with preview iframes
 * Landing-page: "Make It For Me" chatbot + edit form
 * Full-site: "Request Preview" button → sales funnel
 * Paywall overlay for unpaid prospects on both views
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../assets/php/config.php';

$industry = $_GET['industry'] ?? 'lawyers';
$industry = preg_replace('/[^a-z0-9_-]/', '', $industry);

// Signed-in KF Digitals user: show their data on templates
$kfUsername = isset($_GET['kf_username']) ? preg_replace('/[^a-zA-Z0-9_\-.]/', '', $_GET['kf_username']) : null;
$fromDashboard = !empty($_GET['from_dashboard']);

// Validate that template directory exists
$templateDir = __DIR__ . '/../templates/' . $industry;
if (!is_dir($templateDir)) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

// Check if prospect is logged in
$prospect = $_SESSION['prospect'] ?? null;
$isLoggedIn = !empty($prospect);
$prospectId = $isLoggedIn ? $prospect['id'] : null;

// Industry display names
$industryNames = [
    'lawyers' => 'Legal Services',
    'beauty' => 'Beauty & Wellness',
    'hvac' => 'HVAC & Home Services',
];
$industryName = $industryNames[$industry] ?? ucfirst(str_replace('-', ' ', $industry));

// Industry pricing (landing-page / full-site)
$industryPrices = [
    'lawyers'           => ['landing' => 497, 'full' => 997],
    'hvac'              => ['landing' => 297, 'full' => 697],
    'autoshop'          => ['landing' => 297, 'full' => 697],
    'starter'           => ['landing' => 97,  'full' => 247],
    'ecommerce'         => ['landing' => 397, 'full' => 897],
    'hvac-luxury'       => ['landing' => 397, 'full' => 797],
    'lawyers-prestige'  => ['landing' => 597, 'full' => 1097],
    'hairstylist'       => ['landing' => 247, 'full' => 647],
];
$prices = $industryPrices[$industry] ?? ['landing' => 197, 'full' => 447];

// Check if both template types exist
$hasLandingPage = file_exists($templateDir . '/landing-page.php');
$hasFullSite = file_exists($templateDir . '/full-site.php');

// Get active tab from query param
$activeTab = $_GET['view'] ?? 'landing-page';
if ($activeTab !== 'full-site') $activeTab = 'landing-page';

// Build preview URL suffix for kf_username (signed-in user data on templates)
$kfUserParam = $kfUsername ? '&kf_username=' . urlencode($kfUsername) : '';
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Preview <?= htmlspecialchars($industryName) ?> website templates - Landing page and full website designs by KF Digitals">
    <title><?= htmlspecialchars($industryName) ?> Templates | KF Digitals</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                    colors: {
                        brand: { 50:'#eef2ff',100:'#e0e7ff',200:'#c7d2fe',300:'#a5b4fc',400:'#818cf8',500:'#6366f1',600:'#4f46e5',700:'#4338ca',800:'#3730a3',900:'#312e81' },
                        surface: { 50:'#f8fafc',100:'#f1f5f9',800:'#1e293b',900:'#0f172a',950:'#020617' }
                    }
                }
            }
        }
    </script>
    <style>
        .gradient-hero { background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 40%, #312e81 70%, #4338ca 100%); }
        .gradient-accent { background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 50%, #a78bfa 100%); }
        .gradient-text { background: linear-gradient(135deg, #c7d2fe 0%, #e0e7ff 40%, #fff 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .glass { background: rgba(255,255,255,0.05); backdrop-filter: blur(16px); border: 1px solid rgba(255,255,255,0.1); }
        .glass-light { background: rgba(255,255,255,0.08); backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.12); }
        .grid-bg { background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%236366f1' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
        .tab-active { background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); color: white; }
        .tab-inactive { background: rgba(255,255,255,0.05); color: #9ca3af; }
        .tab-inactive:hover { background: rgba(255,255,255,0.1); color: white; }
        .preview-frame { border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; overflow: hidden; background: #fff; }
        .modal-overlay { position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.7); backdrop-filter: blur(8px); display: none; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
    </style>
</head>
<body class="bg-surface-950 text-white font-sans antialiased">

    <!-- Navigation -->
    <nav class="fixed top-0 left-0 right-0 z-50 bg-surface-900/95 backdrop-blur-xl border-b border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 lg:h-20">
                <a href="https://kfdigitals.com" class="flex items-center gap-2 text-xl font-bold text-white">
                    <div class="w-9 h-9 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-sm"></i></div>
                    <span>KF Digitals</span>
                </a>
                <div class="flex items-center gap-4">
                    <?php if ($fromDashboard): ?>
                    <a href="https://kfdigitals.com/templates-gallery.php" class="text-sm text-brand-400 hover:text-brand-300 transition-colors font-medium"><i class="fas fa-arrow-left mr-1"></i> Back to Gallery</a>
                    <?php else: ?>
                    <a href="https://kfdigitals.com/#templates" class="text-sm text-gray-400 hover:text-white transition-colors"><i class="fas fa-arrow-left mr-1"></i> All Templates</a>
                    <a href="https://kfdigitals.com/#pricing" class="text-sm text-brand-400 hover:text-brand-300 transition-colors font-medium"><i class="fas fa-tag mr-1"></i> Pricing</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="gradient-hero relative pt-28 pb-12 overflow-hidden">
        <div class="absolute inset-0 grid-bg"></div>
        <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase bg-brand-500/20 text-brand-300 mb-4"><?= htmlspecialchars($industryName) ?> Templates</span>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold mb-4">
                <span class="gradient-text">Preview Your Website</span>
            </h1>
            <p class="text-gray-400 text-lg max-w-xl mx-auto">Choose between a landing page or full website. Customize with AI or request a personalized preview.</p>
        </div>
    </section>

    <!-- Template Type Toggle -->
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 -mt-6 relative z-20">
        <div class="flex items-center justify-center gap-2 mb-8">
            <?php if ($hasLandingPage): ?>
            <button id="tab-landing" onclick="switchTab('landing-page')" class="px-6 py-3 rounded-xl font-semibold text-sm transition-all flex items-center gap-2 <?= $activeTab === 'landing-page' ? 'tab-active' : 'tab-inactive' ?>">
                <i class="fas fa-file-alt"></i> Landing Page
                <span class="ml-1 px-2 py-0.5 rounded-full text-xs bg-white/20">$<?= $prices['landing'] ?></span>
            </button>
            <?php endif; ?>
            <?php if ($hasFullSite): ?>
            <button id="tab-fullsite" onclick="switchTab('full-site')" class="px-6 py-3 rounded-xl font-semibold text-sm transition-all flex items-center gap-2 <?= $activeTab === 'full-site' ? 'tab-active' : 'tab-inactive' ?>">
                <i class="fas fa-globe"></i> Full Website
                <span class="ml-1 px-2 py-0.5 rounded-full text-xs bg-white/20">$<?= $prices['full'] ?></span>
            </button>
            <?php endif; ?>
        </div>
    </section>

    <!-- Landing Page Panel -->
    <section id="panel-landing-page" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-16 <?= $activeTab !== 'landing-page' ? 'hidden' : '' ?>">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Preview iframe -->
            <div class="lg:col-span-2">
                <div class="preview-frame" style="height: 600px;">
                    <iframe id="iframe-landing" src="/pages/preview.php?type=landing-page&industry=<?= htmlspecialchars($industry) ?>&iframe=1<?= $prospectId ? '&prospect_id=' . (int)$prospectId : '' ?><?= $kfUserParam ?>" class="w-full h-full border-0" title="Landing Page Preview"></iframe>
                </div>
                <div class="flex items-center justify-between mt-4">
                    <a href="/pages/preview.php?type=landing-page&industry=<?= htmlspecialchars($industry) ?><?= $prospectId ? '&prospect_id=' . (int)$prospectId : '' ?><?= $kfUserParam ?>" target="_blank" class="text-sm text-gray-400 hover:text-white transition-colors">
                        <i class="fas fa-expand mr-1"></i> Open Full Preview
                    </a>
                    <span class="text-xs text-gray-500">Scroll inside preview to explore</span>
                </div>
            </div>

            <!-- Actions Sidebar -->
            <div class="space-y-6">
                <!-- Make It For Me Chatbot -->
                <div class="glass rounded-2xl p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-brand-500/20 flex items-center justify-center">
                            <i class="fas fa-magic text-brand-400"></i>
                        </div>
                        <div>
                            <h3 class="font-bold">Make It For Me</h3>
                            <p class="text-gray-400 text-xs">AI-powered customization</p>
                        </div>
                    </div>
                    <p class="text-gray-400 text-sm mb-4">Describe your business and our AI will customize this template with your content.</p>
                    <button onclick="openMakeItForMe()" class="w-full py-3 rounded-xl gradient-accent text-white font-semibold text-sm hover:opacity-90 transition-opacity flex items-center justify-center gap-2">
                        <i class="fas fa-robot"></i> Start Customizing
                    </button>
                </div>

                <!-- Edit Form -->
                <div class="glass rounded-2xl p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-purple-500/20 flex items-center justify-center">
                            <i class="fas fa-edit text-purple-400"></i>
                        </div>
                        <div>
                            <h3 class="font-bold">Edit Manually</h3>
                            <p class="text-gray-400 text-xs">Fill in your details</p>
                        </div>
                    </div>
                    <p class="text-gray-400 text-sm mb-4">Prefer to fill in your business info manually? Use the edit form.</p>
                    <button onclick="openEditModal()" class="w-full py-3 rounded-xl border border-purple-500/40 text-purple-400 font-semibold text-sm hover:bg-purple-500/10 transition-colors flex items-center justify-center gap-2">
                        <i class="fas fa-pen"></i> Open Edit Form
                    </button>
                </div>

                <!-- Purchase CTA -->
                <div class="glass rounded-2xl p-6 border border-green-500/20">
                    <h3 class="font-bold mb-2">Ready to launch?</h3>
                    <p class="text-gray-400 text-sm mb-4">Purchase this landing page and a hosting plan to go live.</p>
                    <button onclick="openCheckoutModal('landing-page')" class="block w-full text-center py-3 rounded-xl bg-green-500 text-white font-semibold text-sm hover:bg-green-600 transition-colors cursor-pointer">
                        <i class="fas fa-shopping-cart mr-2"></i> Purchase — $<?= $prices['landing'] ?>
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- Full Site Panel -->
    <section id="panel-full-site" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-16 <?= $activeTab !== 'full-site' ? 'hidden' : '' ?>">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Preview iframe -->
            <div class="lg:col-span-2">
                <div class="preview-frame" style="height: 600px;">
                    <iframe id="iframe-fullsite" src="/pages/preview.php?type=full-site&industry=<?= htmlspecialchars($industry) ?>&iframe=1<?= $prospectId ? '&prospect_id=' . (int)$prospectId : '' ?><?= $kfUserParam ?>" class="w-full h-full border-0" title="Full Website Preview"></iframe>
                </div>
                <div class="flex items-center justify-between mt-4">
                    <a href="/pages/preview.php?type=full-site&industry=<?= htmlspecialchars($industry) ?><?= $prospectId ? '&prospect_id=' . (int)$prospectId : '' ?><?= $kfUserParam ?>" target="_blank" class="text-sm text-gray-400 hover:text-white transition-colors">
                        <i class="fas fa-expand mr-1"></i> Open Full Preview
                    </a>
                    <span class="text-xs text-gray-500">Multi-page website with service pages</span>
                </div>
            </div>

            <!-- Actions Sidebar -->
            <div class="space-y-6">
                <!-- Request Preview -->
                <div class="glass rounded-2xl p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-cyan-500/20 flex items-center justify-center">
                            <i class="fas fa-eye text-cyan-400"></i>
                        </div>
                        <div>
                            <h3 class="font-bold">Request Preview</h3>
                            <p class="text-gray-400 text-xs">Get a personalized preview</p>
                        </div>
                    </div>
                    <p class="text-gray-400 text-sm mb-4">Our team will create a custom preview of the full website with your business details.</p>
                    <button onclick="openRequestPreview()" class="w-full py-3 rounded-xl gradient-accent text-white font-semibold text-sm hover:opacity-90 transition-opacity flex items-center justify-center gap-2">
                        <i class="fas fa-paper-plane"></i> Request Preview
                    </button>
                </div>

                <!-- What's Included -->
                <div class="glass rounded-2xl p-6">
                    <h3 class="font-bold mb-3">What's Included</h3>
                    <ul class="space-y-2 text-sm">
                        <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5 text-xs"></i><span class="text-gray-300">Home page with hero section</span></li>
                        <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5 text-xs"></i><span class="text-gray-300">Up to 4 service pages</span></li>
                        <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5 text-xs"></i><span class="text-gray-300">About section with credentials</span></li>
                        <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5 text-xs"></i><span class="text-gray-300">Testimonials & reviews</span></li>
                        <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5 text-xs"></i><span class="text-gray-300">Contact form & map</span></li>
                        <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5 text-xs"></i><span class="text-gray-300">Mobile responsive design</span></li>
                    </ul>
                </div>

                <!-- Purchase CTA -->
                <div class="glass rounded-2xl p-6 border border-green-500/20">
                    <h3 class="font-bold mb-2">Ready to launch?</h3>
                    <p class="text-gray-400 text-sm mb-4">Purchase this full website and a hosting plan to go live.</p>
                    <button onclick="openCheckoutModal('full-site')" class="block w-full text-center py-3 rounded-xl bg-green-500 text-white font-semibold text-sm hover:bg-green-600 transition-colors cursor-pointer">
                        <i class="fas fa-shopping-cart mr-2"></i> Purchase — $<?= $prices['full'] ?>
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- Make It For Me Modal -->
    <div id="mifm-modal" class="modal-overlay">
        <div class="glass rounded-2xl p-8 max-w-lg w-full mx-4 relative" style="max-height: 90vh; overflow-y: auto;">
            <button onclick="closeMifmModal()" class="absolute top-4 right-4 text-gray-400 hover:text-white transition-colors"><i class="fas fa-times text-xl"></i></button>
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 rounded-xl gradient-accent flex items-center justify-center"><i class="fas fa-robot text-xl"></i></div>
                <div>
                    <h2 class="text-xl font-bold">Make It For Me</h2>
                    <p class="text-gray-400 text-sm">Describe your business in a few sentences</p>
                </div>
            </div>
            <div id="mifm-chat" class="space-y-3 mb-4 max-h-[300px] overflow-y-auto p-3 rounded-xl bg-surface-950/50 border border-white/5">
                <div class="flex gap-3">
                    <div class="w-8 h-8 rounded-full bg-brand-500/20 flex items-center justify-center flex-shrink-0"><i class="fas fa-robot text-xs text-brand-400"></i></div>
                    <div class="bg-white/5 rounded-2xl rounded-tl-sm px-4 py-2.5 text-sm text-gray-300">
                        Tell me about your business! Include your business name, services, location, and anything else you'd like on your website.
                    </div>
                </div>
            </div>
            <form id="mifm-form" class="flex gap-2">
                <input type="text" id="mifm-input" class="flex-1 px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 outline-none text-sm" placeholder="e.g. I run Smith & Associates law firm in Miami..." autocomplete="off">
                <button type="submit" class="px-5 py-3 rounded-xl gradient-accent text-white font-semibold hover:opacity-90 transition-opacity"><i class="fas fa-arrow-up"></i></button>
            </form>
        </div>
    </div>

    <!-- Edit Form Modal -->
    <div id="edit-modal" class="modal-overlay">
        <div class="glass rounded-2xl p-8 max-w-lg w-full mx-4 relative" style="max-height: 90vh; overflow-y: auto;">
            <button onclick="closeEditModal()" class="absolute top-4 right-4 text-gray-400 hover:text-white transition-colors"><i class="fas fa-times text-xl"></i></button>
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 rounded-xl bg-purple-500/20 flex items-center justify-center"><i class="fas fa-edit text-xl text-purple-400"></i></div>
                <div>
                    <h2 class="text-xl font-bold">Edit Your Template</h2>
                    <p class="text-gray-400 text-sm">Fill in your business details</p>
                </div>
            </div>
            <form id="edit-form" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Business Name *</label>
                    <input type="text" name="business_name" required class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 outline-none" placeholder="e.g. Smith & Associates">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Tagline</label>
                    <input type="text" name="tagline" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 outline-none" placeholder="e.g. Expert Legal Representation">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Phone</label>
                        <input type="tel" name="phone" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 outline-none" placeholder="(555) 123-4567">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Email</label>
                        <input type="email" name="email" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 outline-none" placeholder="you@firm.com">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Address</label>
                    <input type="text" name="address" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 outline-none" placeholder="123 Main St, Miami, FL">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">About / Bio</label>
                    <textarea name="bio" rows="3" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 outline-none resize-none" placeholder="Tell visitors about your business..."></textarea>
                </div>
                <button type="submit" class="w-full py-3 rounded-xl gradient-accent text-white font-semibold hover:opacity-90 transition-opacity flex items-center justify-center gap-2">
                    <i class="fas fa-save"></i> Apply to Preview
                </button>
                <div id="edit-status" class="hidden text-center text-sm py-2 rounded-lg"></div>
            </form>
        </div>
    </div>

    <!-- Request Preview Modal (Full Site) -->
    <div id="request-modal" class="modal-overlay">
        <div class="glass rounded-2xl p-8 max-w-lg w-full mx-4 relative">
            <button onclick="closeRequestModal()" class="absolute top-4 right-4 text-gray-400 hover:text-white transition-colors"><i class="fas fa-times text-xl"></i></button>
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 rounded-xl bg-cyan-500/20 flex items-center justify-center"><i class="fas fa-eye text-xl text-cyan-400"></i></div>
                <div>
                    <h2 class="text-xl font-bold">Request a Preview</h2>
                    <p class="text-gray-400 text-sm">We'll create a custom full-site preview for you</p>
                </div>
            </div>
            <form id="request-form" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Business Name *</label>
                    <input type="text" name="business_name" required class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 outline-none" placeholder="Your business name">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Email *</label>
                    <input type="email" name="email" required class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 outline-none" placeholder="you@business.com">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Phone</label>
                    <input type="tel" name="phone" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 outline-none" placeholder="(555) 123-4567">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">Tell us about your business</label>
                    <textarea name="message" rows="3" class="w-full px-4 py-3 rounded-xl bg-white/5 border border-white/10 text-white placeholder-gray-500 focus:border-brand-500 outline-none resize-none" placeholder="Services, specialties, anything you'd like highlighted..."></textarea>
                </div>
                <input type="hidden" name="source" value="template_request_preview">
                <input type="hidden" name="template_type" value="full-site">
                <input type="hidden" name="industry" value="<?= htmlspecialchars($industry) ?>">
                <button type="submit" class="w-full py-3 rounded-xl gradient-accent text-white font-semibold hover:opacity-90 transition-opacity flex items-center justify-center gap-2">
                    <i class="fas fa-paper-plane"></i> Request Preview
                </button>
                <div id="request-status" class="hidden text-center text-sm py-2 rounded-lg"></div>
            </form>
        </div>
    </div>


    <script src="/public_html/assets-sales/js/make-it-for-me.js"></script>
    <script>
    (function() {
        'use strict';

        // ==========================================
        // Tab Switching
        // ==========================================
        window.switchTab = function(tab) {
            var panels = ['landing-page', 'full-site'];
            panels.forEach(function(p) {
                var panel = document.getElementById('panel-' + p);
                var tabBtn = document.getElementById('tab-' + (p === 'landing-page' ? 'landing' : 'fullsite'));
                if (p === tab) {
                    if (panel) panel.classList.remove('hidden');
                    if (tabBtn) { tabBtn.classList.remove('tab-inactive'); tabBtn.classList.add('tab-active'); }
                } else {
                    if (panel) panel.classList.add('hidden');
                    if (tabBtn) { tabBtn.classList.remove('tab-active'); tabBtn.classList.add('tab-inactive'); }
                }
            });
            // Update URL without reload
            history.replaceState(null, '', '/templates/<?= htmlspecialchars($industry) ?>?view=' + tab);
        };

        // ==========================================
        // Modals
        // ==========================================
        window.openMakeItForMe = function() { document.getElementById('mifm-modal').classList.add('active'); };
        window.closeMifmModal = function() { document.getElementById('mifm-modal').classList.remove('active'); };
        window.openEditModal = function() { document.getElementById('edit-modal').classList.add('active'); };
        window.closeEditModal = function() { document.getElementById('edit-modal').classList.remove('active'); };
        window.openRequestPreview = function() { document.getElementById('request-modal').classList.add('active'); };
        window.closeRequestModal = function() { document.getElementById('request-modal').classList.remove('active'); };

        // Close modals on backdrop click
        document.querySelectorAll('.modal-overlay').forEach(function(m) {
            m.addEventListener('click', function(e) {
                if (e.target === m) m.classList.remove('active');
            });
        });

        // ==========================================
        // Make It For Me Chat (simplified - sends to preview iframe)
        // ==========================================
        var mifmChat = document.getElementById('mifm-chat');
        var mifmForm = document.getElementById('mifm-form');
        var mifmInput = document.getElementById('mifm-input');

        // Cumulative state: merges all edits from MIFM and Edit Form
        var currentPreviewData = {};

        function addMifmMessage(text, isUser) {
            var div = document.createElement('div');
            div.className = 'flex gap-3' + (isUser ? ' justify-end' : '');
            if (isUser) {
                div.innerHTML = '<div class="bg-brand-500/20 rounded-2xl rounded-tr-sm px-4 py-2.5 text-sm text-white max-w-[85%]">' + escapeHtml(text) + '</div>';
            } else {
                div.innerHTML = '<div class="w-8 h-8 rounded-full bg-brand-500/20 flex items-center justify-center flex-shrink-0"><i class="fas fa-robot text-xs text-brand-400"></i></div><div class="bg-white/5 rounded-2xl rounded-tl-sm px-4 py-2.5 text-sm text-gray-300">' + text + '</div>';
            }
            mifmChat.appendChild(div);
            mifmChat.scrollTop = mifmChat.scrollHeight;
        }

        function escapeHtml(str) {
            var d = document.createElement('div');
            d.textContent = str;
            return d.innerHTML;
        }

        mifmForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var msg = mifmInput.value.trim();
            if (!msg) return;
            mifmInput.value = '';
            addMifmMessage(msg, true);

            // Extract and merge into cumulative state
            var extracted = extractBasicInfo(msg);
            for (var key in extracted) {
                if (extracted[key]) currentPreviewData[key] = extracted[key];
            }

            var foundFields = Object.keys(extracted).filter(function(k) { return !!extracted[k]; });
            var response;
            if (foundFields.length > 0) {
                response = 'Got it! I updated: <strong>' + foundFields.join(', ').replace(/_/g, ' ') + '</strong>. Check the preview! You can keep telling me more details.';
            } else {
                response = 'I couldn\'t extract specific fields from that. Try including your business name, phone, email, tagline, address, or a description of your business.';
            }
            setTimeout(function() {
                addMifmMessage(response, false);
                if (foundFields.length > 0) applyToPreview(currentPreviewData);
            }, 600);
        });

        function extractBasicInfo(text) {
            var data = {};
            // Use IntentEngine from make-it-for-me.js for robust extraction
            if (window.IntentEngine) {
                var extracted = window.IntentEngine.extractAll(text);
                if (extracted.businessName) data.business_name = extracted.businessName;
                if (extracted.phone) data.phone = extracted.phone;
                if (extracted.email) data.email = extracted.email;
                if (extracted.tagline) data.tagline = extracted.tagline;
                if (extracted.address) data.address = extracted.address;
                if (extracted.location) data.address = (extracted.address ? extracted.address + ', ' : '') + extracted.location;
                if (extracted.bio) data.bio = extracted.bio.short || extracted.bio.full || extracted.bio;
            } else {
                // Fallback to basic regex if IntentEngine not loaded (should not happen)
                console.warn('IntentEngine not loaded, using fallback extraction');
                // Keep original patterns as fallback
                var nameMatch = text.match(/(?:change|set|update|make)\s+(?:the\s+)?(?:name|business\s*name)\s+(?:to|=|:)\s+["']?([^"'\n.]+)/i)
                    || text.match(/(?:called|named)\s+["']?([^"',\.\n]+)/i)
                    || text.match(/(?:business|company|shop|store|firm|name)\s+is\s+["']?([^"',\.\n]+)/i)
                    || text.match(/(?:name|call)\s+it\s+["']?([^"',\.\n]+)/i)
                    || text.match(/^([A-Z][a-zA-Z&\s]+?)(?:\s+(?:is|in|at|we|I|our|located))/);
                if (nameMatch) data.business_name = nameMatch[1].trim();
                var emailMatch = text.match(/[\w.-]+@[\w.-]+\.\w+/);
                if (emailMatch) data.email = emailMatch[0];
                var phoneMatch = text.match(/\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/);
                if (phoneMatch) data.phone = phoneMatch[0];
                var taglineMatch = text.match(/(?:change|set|update|make)\s+(?:the\s+)?(?:tagline|slogan|motto)\s+(?:to|=|:)\s+["']?([^"'\n.]+)/i)
                    || text.match(/(?:tagline|slogan|motto)\s+(?:is\s+)?["']?([^"'\n.]+)/i);
                if (taglineMatch) data.tagline = taglineMatch[1].trim();
                var addrMatch = text.match(/(?:located\s+(?:at|in)|address\s+is|based\s+in|at)\s+(.+?)(?:\.|,\s*(?:phone|email|we)|$)/i)
                    || text.match(/(\d+\s+[A-Z][a-zA-Z\s]+(?:St|Ave|Blvd|Rd|Dr|Lane|Ct|Way|Pkwy|Hwy)[.,]?\s*(?:[A-Za-z\s]+,?\s*[A-Z]{2}\s*\d{5})?)/i);
                if (addrMatch) data.address = addrMatch[1].trim().replace(/[,.]$/, '');
                var bioMatch = text.match(/(?:about\s+us|description|bio)\s*[:;]\s*(.+?)(?:\.|$)/i);
                if (!bioMatch && text.length > 80 && !data.business_name) {
                    data.bio = text.trim();
                } else if (bioMatch) {
                    data.bio = bioMatch[1].trim();
                }
            }
            return data;
        }

        function applyToPreview(data) {
            // Build params from cumulative state
            var params = [];
            if (data.business_name) params.push('bname=' + encodeURIComponent(data.business_name));
            if (data.tagline) params.push('tagline=' + encodeURIComponent(data.tagline));
            if (data.phone) params.push('phone=' + encodeURIComponent(data.phone));
            if (data.email) params.push('email=' + encodeURIComponent(data.email));
            if (data.address) params.push('address=' + encodeURIComponent(data.address));
            if (data.bio) params.push('bio=' + encodeURIComponent(data.bio));
            var paramStr = params.length ? '&' + params.join('&') : '';
            // Update landing page iframe
            var iframeLanding = document.getElementById('iframe-landing');
            if (iframeLanding) {
                iframeLanding.src = '/pages/preview.php?type=landing-page&industry=<?= htmlspecialchars($industry) ?>&iframe=1<?= $kfUserParam ?>' + paramStr;
            }
            // Update full site iframe
            var iframeFullsite = document.getElementById('iframe-fullsite');
            if (iframeFullsite) {
                iframeFullsite.src = '/pages/preview.php?type=full-site&industry=<?= htmlspecialchars($industry) ?>&iframe=1<?= $kfUserParam ?>' + paramStr;
            }
        }

        // ==========================================
        // Edit Form Submission
        // ==========================================
        var editForm = document.getElementById('edit-form');
        editForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var formData = new FormData(editForm);
            var data = {};
            formData.forEach(function(v, k) { if (v) data[k] = v; });

            // Sync edit form data into cumulative state
            if (data.business_name) currentPreviewData.business_name = data.business_name;
            if (data.tagline) currentPreviewData.tagline = data.tagline;
            if (data.phone) currentPreviewData.phone = data.phone;
            if (data.email) currentPreviewData.email = data.email;
            if (data.address) currentPreviewData.address = data.address;
            if (data.bio) currentPreviewData.bio = data.bio;

            applyToPreview(currentPreviewData);

            var status = document.getElementById('edit-status');
            status.classList.remove('hidden');
            status.className = 'text-center text-sm py-2 rounded-lg bg-green-500/10 text-green-400';
            status.textContent = 'Applied! Check the preview.';
            closeEditModal();
        });

        // ==========================================
        // Request Preview Form
        // ==========================================
        var requestForm = document.getElementById('request-form');
        requestForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var btn = requestForm.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Sending...';

            var formData = new FormData(requestForm);

            fetch('https://kfdigitals.com/assets/php/contact_submit.php', {
                method: 'POST',
                body: formData
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var status = document.getElementById('request-status');
                status.classList.remove('hidden');
                if (data.success) {
                    status.className = 'text-center text-sm py-2 rounded-lg bg-green-500/10 text-green-400';
                    status.textContent = 'Request sent! We\'ll email you a personalized preview within 24 hours.';
                    requestForm.reset();
                } else {
                    status.className = 'text-center text-sm py-2 rounded-lg bg-red-500/10 text-red-400';
                    status.textContent = data.message || 'Something went wrong. Please try again.';
                }
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Request Preview';
            })
            .catch(function() {
                var status = document.getElementById('request-status');
                status.classList.remove('hidden');
                status.className = 'text-center text-sm py-2 rounded-lg bg-red-500/10 text-red-400';
                status.textContent = 'Network error. Please try again.';
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Request Preview';
            });
        });

    })();
    </script>

    <?php include __DIR__ . '/partials/checkout_modal.php'; ?>
    <?php include __DIR__ . '/partials/checkout_modal_js.php'; ?>
</body>
</html>
