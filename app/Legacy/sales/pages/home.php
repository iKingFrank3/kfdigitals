<?php
/**
 * KF Digitals Sales Portal - Home Page
 * Login form for prospects + Template showcase for authenticated users
 * Also handles /pages/[username] route for prospect preview pages
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if this is a /pages/[username] route
$prospectUsername = $_GET['prospect_username'] ?? null;
$prospectData = null;

// Check if prospect is logged in
$prospect = $_SESSION['prospect'] ?? null;
$isLoggedIn = !empty($prospect);

require_once __DIR__ . '/../assets/php/config.php';

// If accessing via /pages/[username], load that prospect's data
if ($prospectUsername) {
    $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$connection->connect_error) {
        $connection->set_charset(DB_CHARSET);
        
        // Get prospect data by username
        $stmt = $connection->prepare("
            SELECT l.id, l.username, l.business_name, l.email, l.phone, l.created_at,
                   pp.preview_content, t.name as template_name, t.slug, t.template_type
            FROM leads l
            LEFT JOIN prospects pr ON l.id = pr.leads_id
            LEFT JOIN prospect_previews pp ON pr.id = pp.prospect_id AND pp.is_active = 1
            LEFT JOIN templates t ON pp.template_id = t.id
            WHERE l.username = ?
            LIMIT 1
        ");
        if ($stmt) {
            $stmt->bind_param("s", $prospectUsername);
            $stmt->execute();
            $stmt->store_result();
            $stmt->bind_result($p_id, $p_username, $p_business_name, $p_email, $p_phone, $p_created_at, 
                              $preview_content, $template_name, $template_slug, $template_type);
            if ($stmt->fetch()) {
                $prospectData = [
                    'id' => $p_id,
                    'username' => $p_username,
                    'business_name' => $p_business_name,
                    'email' => $p_email,
                    'phone' => $p_phone,
                    'created_at' => $p_created_at,
                    'preview_content' => $preview_content ? json_decode($preview_content, true) : null,
                    'template_name' => $template_name,
                    'template_slug' => $template_slug,
                    'template_type' => $template_type
                ];
            }
            $stmt->close();
        }
        $connection->close();
    }
}

// If /pages/[username] has a valid preview token but username wasn't found in leads,
// fall back to the users table so the template showcase renders instead of the login form.
if ($prospectUsername && !$prospectData && !$isLoggedIn) {
    $previewAccess = $_SESSION['preview_access'] ?? null;
    if ($previewAccess && $previewAccess['username'] === $prospectUsername && $previewAccess['expires'] > time()) {
        $fallbackConn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if (!$fallbackConn->connect_error) {
            $fallbackConn->set_charset(DB_CHARSET);
            $stmt = $fallbackConn->prepare("SELECT id, username, first_name, last_name FROM users WHERE username = ? AND is_active = 1 LIMIT 1");
            $stmt->bind_param('s', $prospectUsername);
            $stmt->execute();
            $stmt->store_result();
            $stmt->bind_result($u_id, $u_username, $u_first_name, $u_last_name);
            if ($stmt->fetch()) {
                $prospect = [
                    'id'            => null,
                    'leads_id'      => null,
                    'username'      => $u_username,
                    'business_name' => trim($u_first_name . ' ' . $u_last_name) ?: $u_username,
                    'email'         => '',
                    'lead_status'   => 'preview',
                ];
                $isLoggedIn = true;
            }
            $stmt->close();
            $fallbackConn->close();
        }
    }
}

// Get prospect preview data if logged in (and not viewing another prospect's page)
$previewData = null;
if ($isLoggedIn && !$prospectUsername) {
    $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$connection->connect_error) {
        $connection->set_charset(DB_CHARSET);
        
        // Get prospect preview content
        $stmt = $connection->prepare("
            SELECT pp.preview_content, t.name as template_name, t.slug, t.template_type
            FROM prospects pr
            JOIN prospect_previews pp ON pr.id = pp.prospect_id AND pp.is_active = 1
            JOIN templates t ON pp.template_id = t.id
            WHERE pr.id = ?
            ORDER BY pp.created_at DESC
            LIMIT 1
        ");
        if ($stmt) {
            $stmt->bind_param("i", $prospect['id']);
            $stmt->execute();
            $stmt->store_result();
            $stmt->bind_result($preview_content, $template_name, $template_slug, $template_type);
            if ($stmt->fetch()) {
                $previewData = [
                    'content' => json_decode($preview_content, true),
                    'template_name' => $template_name,
                    'slug' => $template_slug,
                    'type' => $template_type
                ];
            }
            $stmt->close();
        }
        $connection->close();
    }
}

$error = $_GET['error'] ?? null;
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="KF Digitals Sales Portal - View and purchase professional website templates">
    <title><?= $prospectData ? htmlspecialchars($prospectData['business_name']) . ' - Preview' : ($isLoggedIn ? 'Template Showcase' : 'Client Portal') ?> | KF Digitals</title>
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
        .glass { background: rgba(255,255,255,0.05); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border: 1px solid rgba(255,255,255,0.1); }
        .glass-light { background: rgba(255,255,255,0.08); backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.12); }
        .card-hover { transition: all 0.3s ease; }
        .card-hover:hover { transform: translateY(-6px); box-shadow: 0 25px 50px -12px rgba(99,102,241,0.25); }
        .grid-bg { background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%236366f1' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
        .animate-float { animation: float 6s ease-in-out infinite; }
        .animate-float-delayed { animation: float 6s ease-in-out 2s infinite; }
        .animate-pulse-slow { animation: pulse 4s ease-in-out infinite; }
        @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-20px)} }
        @keyframes pulse { 0%,100%{opacity:0.4} 50%{opacity:0.8} }
        .fade-up { opacity: 0; transform: translateY(30px); transition: all 0.6s ease; }
        .fade-up.visible { opacity: 1; transform: translateY(0); }
        .modal-overlay { background: rgba(0,0,0,0.7); backdrop-filter: blur(8px); }
    </style>
</head>
<body class="bg-surface-950 text-white font-sans antialiased">

    <!-- Navigation -->
    <nav class="fixed top-0 left-0 right-0 z-50 bg-surface-900/95 backdrop-blur-xl border-b border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 lg:h-20">
                <a href="https://kfdigitals.com" class="flex items-center gap-2 text-xl font-bold text-white">
                    <div class="w-9 h-9 rounded-lg gradient-accent flex items-center justify-center">
                        <i class="fas fa-code text-sm"></i>
                    </div>
                    <span>KF Digitals</span>
                </a>
                <div class="flex items-center gap-4">
                    <?php if ($isLoggedIn): ?>
                        <span class="text-sm text-gray-400">Welcome, <span class="text-brand-400 font-medium"><?= htmlspecialchars($prospect['business_name']) ?></span></span>
                        <a href="/logout" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-white/20 text-gray-300 hover:bg-white/5 transition-colors">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    <?php else: ?>
                        <a href="https://kfdigitals.com" class="text-sm text-gray-400 hover:text-white transition-colors">← Back to Main Site</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

<?php if ($prospectData): ?>
    <!-- PROSPECT PREVIEW SECTION (Viewing /pages/[username]) -->
    <section class="gradient-hero relative min-h-screen flex items-center overflow-hidden pt-20">
        <div class="absolute inset-0 grid-bg"></div>
        <div class="absolute top-20 left-10 w-72 h-72 bg-brand-500/20 rounded-full blur-[100px] animate-pulse-slow"></div>
        <div class="absolute bottom-20 right-10 w-96 h-96 bg-purple-600/15 rounded-full blur-[120px] animate-pulse-slow"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full relative z-10">
            <div class="text-center mb-12">
                <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase bg-brand-500/20 text-brand-300 mb-6">Website Preview</span>
                <h1 class="text-4xl sm:text-5xl font-bold mb-4">
                    <span class="gradient-text"><?= htmlspecialchars($prospectData['business_name']) ?></span>
                </h1>
                <p class="text-lg text-gray-400 max-w-2xl mx-auto">
                    Preview your custom website design below. Choose a template style and purchase to go live!
                </p>
            </div>

            <!-- Preview Options -->
            <div class="grid md:grid-cols-2 gap-8 max-w-4xl mx-auto mb-12">
                <!-- Landing Page Preview -->
                <div class="glass rounded-2xl p-6 card-hover">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-12 h-12 rounded-xl gradient-accent flex items-center justify-center">
                            <i class="fas fa-file-alt text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-lg">Landing Page</h3>
                            <p class="text-sm text-gray-400">Single-page design</p>
                        </div>
                    </div>
                    <div class="aspect-video rounded-xl bg-surface-900 border border-white/10 mb-4 overflow-hidden">
                        <iframe src="/pages/preview.php?type=landing-page&prospect_id=<?= $prospectData['id'] ?>" class="w-full h-full border-0 pointer-events-none" title="Landing Page Preview"></iframe>
                    </div>
                    <a href="/pages/preview.php?type=landing-page&prospect_id=<?= $prospectData['id'] ?>" target="_blank" class="block w-full text-center py-3 rounded-xl gradient-accent text-white font-semibold hover:opacity-90 transition-opacity">
                        <i class="fas fa-eye mr-2"></i>View Full Preview
                    </a>
                </div>

                <!-- Full Site Preview -->
                <div class="glass rounded-2xl p-6 card-hover">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-12 h-12 rounded-xl bg-purple-500/20 flex items-center justify-center">
                            <i class="fas fa-globe text-xl text-purple-400"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-lg">Full Website</h3>
                            <p class="text-sm text-gray-400">Multi-page design</p>
                        </div>
                    </div>
                    <div class="aspect-video rounded-xl bg-surface-900 border border-white/10 mb-4 overflow-hidden">
                        <iframe src="/pages/preview.php?type=full-site&prospect_id=<?= $prospectData['id'] ?>" class="w-full h-full border-0 pointer-events-none" title="Full Site Preview"></iframe>
                    </div>
                    <a href="/pages/preview.php?type=full-site&prospect_id=<?= $prospectData['id'] ?>" target="_blank" class="block w-full text-center py-3 rounded-xl border border-purple-500/40 text-purple-400 font-semibold hover:bg-purple-500/10 transition-colors">
                        <i class="fas fa-eye mr-2"></i>View Full Preview
                    </a>
                </div>
            </div>

            <!-- Login CTA -->
            <div class="text-center">
                <p class="text-gray-400 mb-4">Ready to purchase? Log in to complete your order.</p>
                <a href="/" class="inline-flex items-center gap-2 px-6 py-3 gradient-accent rounded-xl text-white font-semibold hover:opacity-90 transition-opacity">
                    <i class="fas fa-sign-in-alt"></i> Log In to Purchase
                </a>
            </div>
        </div>
    </section>

<?php elseif (!$isLoggedIn): ?>
    <!-- LOGIN SECTION (Not Logged In) -->
    <section class="gradient-hero relative min-h-screen flex items-center overflow-hidden pt-20">
        <!-- Background Elements -->
        <div class="absolute inset-0 grid-bg"></div>
        <div class="absolute top-20 left-10 w-72 h-72 bg-brand-500/20 rounded-full blur-[100px] animate-pulse-slow"></div>
        <div class="absolute bottom-20 right-10 w-96 h-96 bg-purple-600/15 rounded-full blur-[120px] animate-pulse-slow" style="animation-delay:2s"></div>

        <!-- Floating Glass Cards -->
        <div class="hidden lg:block absolute top-32 left-12 glass rounded-xl p-3 animate-float opacity-70 max-w-[220px]">
            <div class="flex items-start gap-2">
                <div class="w-8 h-8 rounded-lg bg-brand-500/20 flex items-center justify-center flex-shrink-0"><i class="fas fa-star text-brand-400 text-sm"></i></div>
                <div><div class="text-xs font-medium leading-relaxed">"The design they created completely transformed our online presence. Highly recommend!"</div></div>
            </div>
        </div>
        <div class="hidden lg:block absolute bottom-24 left-[35%] glass rounded-xl p-3 animate-float-delayed opacity-70 max-w-[220px]">
            <div class="flex items-start gap-2">
                <div class="w-8 h-8 rounded-lg bg-green-500/20 flex items-center justify-center flex-shrink-0"><i class="fas fa-heart text-green-400 text-sm"></i></div>
                <div><div class="text-xs font-medium leading-relaxed">"We absolutely loved the design! Professional, modern, and exactly what we needed."</div></div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
            <div class="grid lg:grid-cols-2 gap-12 items-center">
                <!-- Left: Hero Text -->
                <div class="text-center lg:text-left">
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase bg-brand-500/20 text-brand-300 mb-6">Client Portal</span>
                    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold leading-tight mb-6">
                        <span class="gradient-text">View Your</span><br>
                        <span class="text-white">Website Preview</span>
                    </h1>
                    <p class="text-lg text-gray-400 mb-8 max-w-lg mx-auto lg:mx-0">
                        Access your personalized website preview and choose from our premium template options. Your professional online presence starts here.
                    </p>
                    <div class="flex flex-wrap gap-4 justify-center lg:justify-start">
                        <div class="flex items-center gap-2 text-sm text-gray-400">
                            <i class="fas fa-check-circle text-green-400"></i>
                            <span>Premium Templates</span>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-gray-400">
                            <i class="fas fa-check-circle text-green-400"></i>
                            <span>Instant Preview</span>
                        </div>
                        <div class="flex items-center gap-2 text-sm text-gray-400">
                            <i class="fas fa-check-circle text-green-400"></i>
                            <span>Easy Checkout</span>
                        </div>
                    </div>
                </div>

                <!-- Right: Login Form -->
                <div class="flex justify-center lg:justify-end">
                    <div class="glass rounded-3xl p-8 w-full max-w-md">
                        <div class="text-center mb-8">
                            <div class="w-16 h-16 rounded-2xl gradient-accent flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-lock text-2xl"></i>
                            </div>
                            <h2 class="text-2xl font-bold mb-2">Client Login</h2>
                            <p class="text-gray-400 text-sm">Enter your login details to access your preview</p>
                        </div>

                        <?php if ($error): ?>
                            <div class="bg-red-500/10 border border-red-500/30 rounded-xl p-4 mb-6">
                                <div class="flex items-center gap-3">
                                    <i class="fas fa-exclamation-circle text-red-400"></i>
                                    <p class="text-red-300 text-sm"><?= htmlspecialchars($error) ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form action="/login" method="POST" class="space-y-5">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Username</label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500"><i class="fas fa-user"></i></span>
                                    <input type="text" name="username" required 
                                        class="w-full bg-white/5 border border-white/10 rounded-xl py-3 pl-12 pr-4 text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-colors"
                                        placeholder="Enter your username">
                                </div>
                                <p class="text-xs text-gray-500 mt-1"><i class="fas fa-envelope mr-1"></i>Your username was sent to you via email</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-2">Date Contacted</label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500"><i class="fas fa-calendar"></i></span>
                                    <input type="date" name="contact_date" required 
                                        class="w-full bg-white/5 border border-white/10 rounded-xl py-3 pl-12 pr-4 text-white placeholder-gray-500 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-colors">
                                </div>
                            </div>
                            <button type="submit" class="w-full gradient-accent text-white font-semibold py-3 px-6 rounded-xl hover:opacity-90 transition-opacity flex items-center justify-center gap-2">
                                <span>Access My Preview</span>
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </form>

                        <div class="mt-6 pt-6 border-t border-white/10 text-center">
                            <p class="text-gray-500 text-sm">Don't have an account?</p>
                            <a href="https://kfdigitals.com/#contact" class="text-brand-400 text-sm font-medium hover:text-brand-300 transition-colors">Contact us to get started →</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

<?php else: ?>
    <!-- TEMPLATE SHOWCASE (Logged In) -->
    <main class="pt-24 pb-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Welcome Banner -->
            <div class="glass rounded-2xl p-6 mb-12 fade-up visible">
                <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-xl gradient-accent flex items-center justify-center">
                            <i class="fas fa-user-circle text-2xl"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold">Welcome back, <?= htmlspecialchars($prospect['business_name']) ?>!</h2>
                            <p class="text-gray-400 text-sm">Your custom website preview is ready. Choose a template below to get started.</p>
                        </div>
                    </div>
                    <a href="/logout" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-white/20 text-gray-300 hover:bg-white/5 transition-colors">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <!-- Features Grid -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-12 fade-up visible">
                <div class="glass rounded-xl p-4 text-center">
                    <div class="w-12 h-12 rounded-lg bg-brand-500/20 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-palette text-brand-400"></i>
                    </div>
                    <h4 class="font-semibold text-sm mb-1">Custom Design</h4>
                    <p class="text-gray-500 text-xs">Tailored for your brand</p>
                </div>
                <div class="glass rounded-xl p-4 text-center">
                    <div class="w-12 h-12 rounded-lg bg-green-500/20 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-mobile-alt text-green-400"></i>
                    </div>
                    <h4 class="font-semibold text-sm mb-1">Responsive</h4>
                    <p class="text-gray-500 text-xs">Perfect on all devices</p>
                </div>
                <div class="glass rounded-xl p-4 text-center">
                    <div class="w-12 h-12 rounded-lg bg-purple-500/20 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-rocket text-purple-400"></i>
                    </div>
                    <h4 class="font-semibold text-sm mb-1">Fast Loading</h4>
                    <p class="text-gray-500 text-xs">Optimized performance</p>
                </div>
                <div class="glass rounded-xl p-4 text-center">
                    <div class="w-12 h-12 rounded-lg bg-yellow-500/20 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-shield-alt text-yellow-400"></i>
                    </div>
                    <h4 class="font-semibold text-sm mb-1">Secure</h4>
                    <p class="text-gray-500 text-xs">SSL & best practices</p>
                </div>
            </div>

            <!-- Care Plans Section -->
            <section class="mb-12 fade-up visible">
                <div class="text-center mb-8">
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase bg-green-500/10 text-green-400 mb-4">Care Plans</span>
                    <h2 class="text-2xl sm:text-3xl font-bold mb-2">Website Care Plans</h2>
                    <p class="text-gray-400">Ongoing support & hosting (starts 1 month after purchase)</p>
                </div>
                <div class="grid md:grid-cols-3 gap-6">
                    <!-- Essential -->
                    <div class="glass rounded-2xl p-6 card-hover">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 rounded-lg bg-green-500/20 flex items-center justify-center">
                                <i class="fas fa-circle text-green-400"></i>
                            </div>
                            <div>
                                <h3 class="font-bold">Essential</h3>
                                <span class="text-brand-400 font-bold">$47/mo</span>
                            </div>
                        </div>
                        <ul class="space-y-2 text-sm text-gray-400">
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i> Professional Hosting</li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i> SSL Certificate</li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i> Daily Backups</li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i> Basic Support</li>
                        </ul>
                    </div>
                    <!-- Growth -->
                    <div class="relative rounded-2xl p-6 card-hover gradient-accent shadow-xl shadow-brand-500/20">
                        <div class="absolute -top-3 left-1/2 -translate-x-1/2 px-3 py-1 rounded-full bg-white text-surface-900 text-xs font-bold uppercase">Popular</div>
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 rounded-lg bg-white/20 flex items-center justify-center">
                                <i class="fas fa-robot text-white"></i>
                            </div>
                            <div>
                                <h3 class="font-bold">Growth</h3>
                                <span class="text-white font-bold">$147/mo</span>
                            </div>
                        </div>
                        <ul class="space-y-2 text-sm text-white/80">
                            <li class="flex items-start gap-2"><i class="fas fa-check text-white mt-0.5"></i> Everything in Essential</li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-white mt-0.5"></i> AI Chatbot/Assistant</li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-white mt-0.5"></i> AI Integration on All Pages</li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-white mt-0.5"></i> Priority Support (24hr response)</li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-white mt-0.5"></i> Analytics Dashboard</li>
                        </ul>
                    </div>
                    <!-- Pro -->
                    <div class="glass rounded-2xl p-6 card-hover">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 rounded-lg bg-purple-500/20 flex items-center justify-center">
                                <i class="fas fa-crown text-purple-400"></i>
                            </div>
                            <div>
                                <h3 class="font-bold">Pro</h3>
                                <span class="text-brand-400 font-bold">$297/mo</span>
                            </div>
                        </div>
                        <ul class="space-y-2 text-sm text-gray-400">
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i> Everything in Growth</li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i> Unlimited Template Access</li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i> Change Layout Anytime</li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i> 24/7 Priority Support</li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i> Full Feature Access</li>
                        </ul>
                    </div>
                </div>
            </section>

            <!-- Templates Section -->
            <section class="mb-12 fade-up visible">
                <div class="text-center mb-8">
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase bg-brand-500/10 text-brand-400 mb-4">Templates</span>
                    <h2 class="text-2xl sm:text-3xl font-bold mb-2">Choose Your Template</h2>
                    <p class="text-gray-400">Professional designs tailored for your industry</p>
                </div>
                <div class="grid md:grid-cols-2 gap-8">
                    <!-- Landing Page -->
                    <div class="glass rounded-2xl p-8 card-hover">
                        <div class="text-center mb-6">
                            <div class="w-20 h-20 rounded-2xl gradient-accent flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-file-alt text-3xl"></i>
                            </div>
                            <h3 class="text-2xl font-bold mb-1">Landing Page</h3>
                            <p class="text-gray-400 text-sm mb-3">Professional single-page presence</p>
                            <div class="text-4xl font-black text-brand-400">$297</div>
                        </div>
                        <ul class="space-y-3 mb-6 text-sm">
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i><span class="text-gray-300">Modern single-page design</span></li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i><span class="text-gray-300">Contact form integration</span></li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i><span class="text-gray-300">Mobile responsive</span></li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i><span class="text-gray-300">SEO optimized</span></li>
                        </ul>
                        <div class="flex gap-3">
                            <a href="/pages/preview.php?type=landing-page" target="_blank" class="flex-1 text-center py-3 rounded-xl border border-brand-500/40 text-brand-400 font-semibold hover:bg-brand-500/10 transition-colors">
                                <i class="fas fa-eye mr-2"></i>Preview
                            </a>
                            <button onclick="openTemplateModal('landing-page')" class="flex-1 py-3 rounded-xl gradient-accent text-white font-semibold hover:opacity-90 transition-opacity">
                                <i class="fas fa-rocket mr-2"></i>Get Started
                            </button>
                        </div>
                    </div>
                    <!-- Full Website -->
                    <div class="glass rounded-2xl p-8 card-hover relative">
                        <div class="absolute -top-3 right-6 px-3 py-1 rounded-full bg-green-500 text-white text-xs font-bold uppercase">Most Popular</div>
                        <div class="text-center mb-6">
                            <div class="w-20 h-20 rounded-2xl gradient-accent flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-globe text-3xl"></i>
                            </div>
                            <h3 class="text-2xl font-bold mb-1">Full Website</h3>
                            <p class="text-gray-400 text-sm mb-3">Complete 5-page professional solution</p>
                            <div class="text-4xl font-black text-brand-400">$547</div>
                        </div>
                        <ul class="space-y-3 mb-6 text-sm">
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i><span class="text-gray-300">5-page website (Home + 4 pages)</span></li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i><span class="text-gray-300">Appointment booking system</span></li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i><span class="text-gray-300">Testimonials section</span></li>
                            <li class="flex items-start gap-2"><i class="fas fa-check text-green-400 mt-0.5"></i><span class="text-gray-300">Dynamic content management</span></li>
                        </ul>
                        <div class="flex gap-3">
                            <a href="/pages/preview.php?type=full-site" target="_blank" class="flex-1 text-center py-3 rounded-xl border border-brand-500/40 text-brand-400 font-semibold hover:bg-brand-500/10 transition-colors">
                                <i class="fas fa-eye mr-2"></i>Preview
                            </a>
                            <button onclick="openTemplateModal('full-website')" class="flex-1 py-3 rounded-xl gradient-accent text-white font-semibold hover:opacity-90 transition-opacity">
                                <i class="fas fa-rocket mr-2"></i>Get Started
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- AI Chatbot Add-on -->
            <section class="glass rounded-2xl p-8 text-center fade-up visible" style="background: linear-gradient(135deg, rgba(139,92,246,0.1), rgba(99,102,241,0.1)); border-color: rgba(139,92,246,0.3);">
                <div class="w-16 h-16 rounded-2xl bg-purple-500/20 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-robot text-3xl text-purple-400"></i>
                </div>
                <h3 class="text-2xl font-bold mb-2">AI Chatbot Add-on</h3>
                <p class="text-gray-400 mb-4">Enhance your website with intelligent AI-powered customer engagement</p>
                <div class="text-3xl font-black text-brand-400 mb-4">$67<span class="text-lg font-normal text-gray-400">/month</span></div>
                <div class="flex flex-wrap justify-center gap-4 mb-6 text-sm text-gray-400">
                    <span><i class="fas fa-check text-green-400 mr-1"></i> 24/7 Responses</span>
                    <span><i class="fas fa-check text-green-400 mr-1"></i> Lead Qualification</span>
                    <span><i class="fas fa-check text-green-400 mr-1"></i> Appointment Scheduling</span>
                    <span><i class="fas fa-check text-green-400 mr-1"></i> Custom Training</span>
                </div>
                <p class="text-gray-500 text-sm">Available after your template is live. Contact us to learn more.</p>
            </section>

        </div>
    </main>
<?php endif; ?>

    <!-- Template Selection Modal -->
    <div id="template-modal" class="fixed inset-0 z-50 hidden items-center justify-center modal-overlay">
        <div class="glass rounded-3xl p-8 max-w-lg w-full mx-4 max-h-[90vh] overflow-y-auto relative">
            <button onclick="closeTemplateModal()" class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/10 flex items-center justify-center text-gray-400 hover:text-white hover:bg-white/20 transition-colors">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="text-center mb-6">
                <div class="w-16 h-16 rounded-2xl gradient-accent flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-rocket text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold mb-1">Get Started with <span id="modal-template-name">Template</span></h2>
                <p class="text-gray-400 text-sm">Choose your website care plan</p>
            </div>

            <div class="mb-6">
                <h3 class="text-sm font-semibold text-gray-300 mb-3">Select Your Care Plan</h3>
                <div id="care-plan-options" class="space-y-3"></div>
            </div>

            <div class="glass-light rounded-xl p-4 mb-6">
                <h3 class="text-sm font-semibold mb-3">Pricing Summary</h3>
                <div class="flex justify-between text-sm mb-2">
                    <span class="text-gray-400">Website Template (Today):</span>
                    <span class="font-semibold" id="summary-template-price">$297</span>
                </div>
                <div class="flex justify-between text-sm mb-2">
                    <span class="text-gray-400">Monthly Care Plan:</span>
                    <span class="font-semibold" id="summary-care-price">Select a plan</span>
                </div>
                <div class="border-t border-white/10 my-3"></div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Total Due Today:</span>
                    <span class="text-xl font-bold text-brand-400" id="summary-total">$297</span>
                </div>
                
                <div id="care-plan-disclosure" class="hidden mt-4 p-3 rounded-lg bg-green-500/10 border border-green-500/30">
                    <div class="flex items-center gap-2 mb-1">
                        <i class="fas fa-info-circle text-green-400"></i>
                        <span class="text-sm font-semibold text-green-300">Recurring Subscription</span>
                    </div>
                    <p class="text-xs text-gray-400">Your care plan starts <strong>1 month after purchase</strong>.</p>
                    <p class="text-xs text-gray-400 mt-1">First charge: <span id="subscription-start-date"></span> • Monthly: <span id="monthly-charge"></span></p>
                </div>
            </div>

            <div class="space-y-3">
                <button id="checkout-btn" onclick="proceedToCheckout()" class="w-full py-3 rounded-xl gradient-accent text-white font-semibold hover:opacity-90 transition-opacity flex items-center justify-center gap-2">
                    <i class="fas fa-credit-card"></i> Proceed to Checkout
                </button>
                <button onclick="closeTemplateModal()" class="w-full py-3 rounded-xl border border-white/20 text-gray-300 font-medium hover:bg-white/5 transition-colors">
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="border-t border-white/10 py-8 text-center text-gray-500 text-sm">
        <p>&copy; <?= date('Y') ?> KF Digitals. All rights reserved. | <a href="https://kfdigitals.com" class="text-brand-400 hover:text-brand-300">Visit Main Site</a></p>
    </footer>

    <style>
        .care-plan-option {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .care-plan-option:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(99, 102, 241, 0.5);
        }
        .care-plan-option.selected {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.15), rgba(139, 92, 246, 0.15));
            border-color: #6366f1;
        }
        .care-plan-option-symbol {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
            color: white;
        }
        .care-plan-option-info { flex: 1; }
        .care-plan-option-name { font-weight: 600; margin-bottom: 0.25rem; }
        .care-plan-option-price { color: #818cf8; font-weight: 700; margin-bottom: 0.25rem; }
        .care-plan-option-description { color: #9ca3af; font-size: 0.85rem; }
        #template-modal.active { display: flex; }
        #care-plan-disclosure.show { display: block; }
    </style>

    <script>
        // Template and Care Plan Data
        const templateData = {
            'landing-page': {
                name: 'Landing Page',
                price: 297,
                description: 'Professional single-page presence',
                icon: 'fas fa-file-alt',
                carePlans: ['essential', 'growth', 'pro'],
                recommendedPlans: ['essential', 'growth']
            },
            'full-website': {
                name: 'Full Website',
                price: 547,
                description: 'Complete 5-page professional solution',
                icon: 'fas fa-globe',
                carePlans: ['essential', 'growth', 'pro'],
                recommendedPlans: ['growth', 'pro']
            }
        };

        const carePlanData = {
            essential: {
                name: 'Essential',
                price: 47,
                description: 'Professional hosting & basic support',
                icon: 'fas fa-circle',
                color: 'linear-gradient(135deg, #10B981, #059669)'
            },
            growth: {
                name: 'Growth',
                price: 147,
                description: 'Strategy calls & custom development',
                icon: 'fas fa-star',
                color: 'linear-gradient(135deg, #F59E0B, #D97706)'
            },
            pro: {
                name: 'Pro',
                price: 297,
                description: 'SEO optimization & monthly reports',
                icon: 'fas fa-crown',
                color: 'linear-gradient(135deg, #8B5CF6, #7C3AED)'
            }
        };

        let currentTemplate = null;
        let selectedCarePlan = null;

        function openTemplateModal(templateId) {
            currentTemplate = templateData[templateId];
            currentTemplate.id = templateId;
            selectedCarePlan = null;

            document.getElementById('modal-template-name').textContent = currentTemplate.name;
            document.getElementById('summary-template-price').textContent = '$' + currentTemplate.price;
            document.getElementById('summary-total').textContent = '$' + currentTemplate.price;
            document.getElementById('summary-care-price').textContent = 'Select a plan';
            document.getElementById('care-plan-disclosure').classList.remove('show');

            populateCarePlanOptions();

            document.getElementById('template-modal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeTemplateModal() {
            document.getElementById('template-modal').classList.remove('active');
            document.body.style.overflow = 'auto';
            selectedCarePlan = null;
        }

        function populateCarePlanOptions() {
            const container = document.getElementById('care-plan-options');
            container.innerHTML = '';

            currentTemplate.carePlans.forEach(planId => {
                const plan = carePlanData[planId];
                const isRecommended = currentTemplate.recommendedPlans.includes(planId);
                
                const optionDiv = document.createElement('div');
                optionDiv.className = 'care-plan-option';
                optionDiv.onclick = () => selectCarePlan(planId, optionDiv);
                
                optionDiv.innerHTML = `
                    <div class="care-plan-option-symbol" style="background: ${plan.color};">
                        <i class="${plan.icon}"></i>
                    </div>
                    <div class="care-plan-option-info">
                        <div class="care-plan-option-name">${plan.name} ${isRecommended ? '<span style="color: var(--accent); font-size: 0.8rem;">★ Recommended</span>' : ''}</div>
                        <div class="care-plan-option-price">$${plan.price}/month</div>
                        <div class="care-plan-option-description">${plan.description}</div>
                    </div>
                `;
                
                container.appendChild(optionDiv);
            });
        }

        function selectCarePlan(planId, element) {
            selectedCarePlan = planId;
            const plan = carePlanData[planId];

            document.querySelectorAll('.care-plan-option').forEach(opt => opt.classList.remove('selected'));
            element.classList.add('selected');

            document.getElementById('summary-care-price').textContent = '$' + plan.price + '/month';
            document.getElementById('summary-total').textContent = '$' + currentTemplate.price;

            // Show disclosure
            const disclosure = document.getElementById('care-plan-disclosure');
            disclosure.classList.add('show');
            
            const startDate = new Date();
            startDate.setMonth(startDate.getMonth() + 1);
            document.getElementById('subscription-start-date').textContent = startDate.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
            document.getElementById('monthly-charge').textContent = '$' + plan.price;
        }

        async function proceedToCheckout() {
            if (!selectedCarePlan) {
                alert('Please select a Website Care Plan to continue.');
                return;
            }

            const btn = document.getElementById('checkout-btn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Checkout...';
            btn.disabled = true;

            try {
                const response = await fetch('/api/create_checkout_session.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        template_id: currentTemplate.id,
                        care_plan_id: selectedCarePlan,
                        prospect_id: <?= $isLoggedIn ? $prospect['id'] : 'null' ?>
                    })
                });

                const result = await response.json();

                if (result.success) {
                    window.location.href = result.checkout_url;
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                console.error('Checkout error:', error);
                alert('Connection error. Please try again.');
            } finally {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }

        // Close modal on outside click
        document.getElementById('template-modal').addEventListener('click', function(e) {
            if (e.target === this) closeTemplateModal();
        });
    </script>
</body>
</html>
