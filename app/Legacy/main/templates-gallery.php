<?php
/**
 * KF Digitals 2.0 – Template Gallery
 * Login-protected. Shows all available templates grouped by industry.
 * Pro plan users can switch templates; others see an upgrade prompt.
 *
 * Phase 5 per the User Dashboard Enhancements Plan.
 */

require_once __DIR__ . '/assets/php/config.php';
require_once __DIR__ . '/assets/php/auth.php';

init_session();
require_auth('user');

$user       = get_logged_in_user();
$connection = get_db_connection();

// Get user's current template (to highlight active)
$stmt = $connection->prepare("SELECT template_id FROM user_templates WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$utRow = stmt_fetch_assoc($stmt);
$stmt->close();
$currentTemplateId = $utRow['template_id'] ?? null;

// Get user's subscription plan slug
$stmt = $connection->prepare("SELECT pp.slug FROM user_subscriptions us JOIN pricing_plans pp ON us.plan_id = pp.id WHERE us.user_id = ? AND us.status = 'active' LIMIT 1");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$subRow = stmt_fetch_assoc($stmt);
$stmt->close();
$planSlug = $subRow['slug'] ?? 'free';
$isPro    = ($planSlug === 'pro');

// Get all active templates grouped by industry
$result = $connection->query("
    SELECT t.id, t.name, t.slug, t.template_type, t.thumbnail_url, t.description,
           i.name AS industry_name, i.slug AS industry_slug
    FROM templates t
    JOIN industries i ON t.industry_id = i.id
    WHERE t.is_active = 1
    ORDER BY i.sort_order ASC, t.sort_order ASC
");
$rawTemplates = [];
while ($row = $result->fetch_assoc()) {
    $rawTemplates[] = $row;
}

// Get user's current industry (from their user_template via template join)
$stmt = $connection->prepare("SELECT i.slug FROM user_templates ut JOIN templates t ON ut.template_id = t.id JOIN industries i ON t.industry_id = i.id WHERE ut.user_id = ? LIMIT 1");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$userIndustryRow = stmt_fetch_assoc($stmt);
$stmt->close();
$userIndustry = $userIndustryRow['slug'] ?? '';

close_db_connection($connection);

// Group templates by industry
$byIndustry = [];
$industries = [];
foreach ($rawTemplates as $tpl) {
    $slug = $tpl['industry_slug'];
    if (!isset($byIndustry[$slug])) {
        $byIndustry[$slug] = [];
        $industries[$slug] = $tpl['industry_name'];
    }
    $byIndustry[$slug][] = $tpl;
}

$csrf = generate_csrf_token();

function th(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Template Gallery | KF Digitals</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter','system-ui','sans-serif'] },
                    colors: {
                        brand: {50:'#eef2ff',100:'#e0e7ff',400:'#818cf8',500:'#6366f1',600:'#4f46e5',700:'#4338ca'},
                        surface: {800:'#1e293b',900:'#0f172a',950:'#020617'}
                    }
                }
            }
        }
    </script>
    <style>
        .gradient-accent { background: linear-gradient(135deg,#6366f1,#8b5cf6); }
        ::-webkit-scrollbar { width:6px; }
        ::-webkit-scrollbar-thumb { background:#334155; border-radius:3px; }
    </style>
</head>
<body class="bg-surface-950 text-white font-sans antialiased min-h-screen">

    <!-- Header -->
    <header class="h-16 bg-surface-900/80 backdrop-blur-xl border-b border-white/5 flex items-center justify-between px-6 sticky top-0 z-30">
        <div class="flex items-center gap-3">
            <a href="/account" class="text-gray-400 hover:text-white transition-colors mr-2"><i class="fas fa-arrow-left"></i></a>
            <div class="w-8 h-8 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-th-large text-xs"></i></div>
            <span class="text-lg font-bold">Template Gallery</span>
        </div>
        <a href="/account" class="text-sm text-gray-400 hover:text-white transition-colors hidden sm:flex items-center gap-1">
            <i class="fas fa-home"></i> Dashboard
        </a>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8">

        <!-- Info banner -->
        <div class="rounded-2xl bg-surface-900 border border-white/5 p-5 mb-8 flex flex-col sm:flex-row items-start sm:items-center gap-4">
            <div class="flex-1">
                <h1 class="text-xl font-bold mb-1">Browse Templates</h1>
                <p class="text-sm text-gray-400">
                    Preview any template below.
                    <?php if ($isPro): ?>
                        As a <span class="text-brand-400 font-semibold">Pro</span> member you can switch templates anytime.
                    <?php else: ?>
                        Upgrade to <span class="text-brand-400 font-semibold">Pro</span> to switch templates.
                    <?php endif; ?>
                </p>
            </div>
            <?php if (!$isPro): ?>
            <button onclick="openUpgradePrompt()" class="gradient-accent px-5 py-2.5 rounded-xl text-sm font-bold whitespace-nowrap hover:opacity-90 transition-opacity">
                <i class="fas fa-rocket mr-1"></i> Upgrade to Pro
            </button>
            <?php endif; ?>
        </div>

        <!-- Industry filter tabs -->
        <?php if (count($industries) > 1): ?>
        <div class="flex flex-wrap gap-2 mb-6" id="industry-tabs">
            <button onclick="filterByIndustry('all')" data-industry="all"
                class="industry-tab px-4 py-2 rounded-xl text-sm font-medium transition-colors bg-brand-500 text-white">
                All Industries
            </button>
            <?php foreach ($industries as $slug => $name): ?>
            <button onclick="filterByIndustry('<?= th($slug) ?>')" data-industry="<?= th($slug) ?>"
                class="industry-tab px-4 py-2 rounded-xl text-sm font-medium transition-colors bg-white/5 text-gray-400 hover:bg-white/10 hover:text-white <?= $slug === $userIndustry ? 'ring-2 ring-brand-500/40' : '' ?>">
                <?= th($name) ?>
            </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Template grid -->
        <div id="template-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($rawTemplates as $tpl): ?>
            <?php
                $isCurrent = ($tpl['id'] == $currentTemplateId);
                $previewUrl = "https://sales.kfdigitals.com/templates/{$tpl['industry_slug']}?kf_username=" . urlencode($user['username']) . "&from_dashboard=1";
            ?>
            <div class="template-card rounded-2xl border <?= $isCurrent ? 'border-brand-500' : 'border-white/5' ?> overflow-hidden bg-surface-900 flex flex-col"
                 data-industry="<?= th($tpl['industry_slug']) ?>">

                <!-- Thumbnail -->
                <div class="h-44 bg-gradient-to-br from-brand-500/20 to-purple-500/20 relative overflow-hidden">
                    <?php if (!empty($tpl['thumbnail_url'])): ?>
                    <img src="<?= th($tpl['thumbnail_url']) ?>" alt="<?= th($tpl['name']) ?>"
                         class="w-full h-full object-cover" loading="lazy">
                    <?php else: ?>
                    <div class="absolute inset-0 flex items-center justify-center">
                        <i class="fas fa-palette text-4xl text-brand-400/40"></i>
                    </div>
                    <?php endif; ?>
                    <?php if ($isCurrent): ?>
                    <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-xs font-bold bg-brand-500 text-white">
                        <i class="fas fa-check mr-1"></i>Current
                    </span>
                    <?php endif; ?>
                    <span class="absolute top-2 right-2 px-2 py-0.5 rounded-full text-xs font-medium bg-black/50 text-white capitalize">
                        <?= th(str_replace('-', ' ', $tpl['template_type'] ?? '')) ?>
                    </span>
                </div>

                <!-- Info -->
                <div class="p-4 flex flex-col flex-1">
                    <div class="font-bold text-sm mb-0.5"><?= th($tpl['name']) ?></div>
                    <div class="text-xs text-gray-400 mb-3"><?= th($industries[$tpl['industry_slug']] ?? $tpl['industry_slug']) ?></div>
                    <?php if (!empty($tpl['description'])): ?>
                    <p class="text-xs text-gray-500 mb-3 flex-1"><?= th($tpl['description']) ?></p>
                    <?php else: ?>
                    <div class="flex-1"></div>
                    <?php endif; ?>
                    <div class="flex gap-2 mt-2">
                        <a href="<?= th($previewUrl) ?>" target="_blank" rel="noopener noreferrer"
                           class="flex-1 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-center text-xs font-semibold transition-colors">
                            <i class="fas fa-eye mr-1"></i>Preview
                        </a>
                        <?php if ($isCurrent): ?>
                        <span class="flex-1 py-2 rounded-xl text-center text-xs font-semibold text-green-400 bg-green-500/10">
                            <i class="fas fa-check-circle mr-1"></i>Active
                        </span>
                        <?php elseif ($isPro): ?>
                        <button onclick="switchTemplate(<?= (int)$tpl['id'] ?>, '<?= th($tpl['name']) ?>')"
                            class="flex-1 py-2 rounded-xl gradient-accent text-xs font-semibold hover:opacity-90 transition-opacity">
                            <i class="fas fa-exchange-alt mr-1"></i>Switch
                        </button>
                        <?php else: ?>
                        <button onclick="openUpgradePrompt()"
                            class="flex-1 py-2 rounded-xl bg-brand-500/10 text-brand-400 text-xs font-semibold hover:bg-brand-500/20 transition-colors">
                            <i class="fas fa-lock mr-1"></i>Pro Only
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($rawTemplates)): ?>
        <div class="text-center py-20 text-gray-500">
            <i class="fas fa-palette text-5xl mb-4 opacity-40"></i>
            <p class="text-lg font-medium">No templates available yet.</p>
            <p class="text-sm mt-1">Check back soon or contact support.</p>
        </div>
        <?php endif; ?>

    </main>

    <!-- Upgrade modal -->
    <div id="upgrade-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/70" onclick="document.getElementById('upgrade-modal').classList.add('hidden')"></div>
        <div class="relative z-10 bg-surface-900 rounded-2xl border border-white/10 shadow-2xl p-6 max-w-sm w-full text-center">
            <div class="w-14 h-14 rounded-2xl gradient-accent flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-rocket text-white text-xl"></i>
            </div>
            <h3 class="text-lg font-bold mb-2">Upgrade to Pro</h3>
            <p class="text-sm text-gray-400 mb-6">Unlock unlimited template switching and more with the Pro plan at $297/month.</p>
            <div class="flex gap-3">
                <button onclick="document.getElementById('upgrade-modal').classList.add('hidden')"
                    class="flex-1 py-2.5 rounded-xl bg-white/5 text-sm font-semibold hover:bg-white/10 transition-colors">
                    Maybe Later
                </button>
                <button onclick="startProCheckout()"
                    class="flex-1 py-2.5 rounded-xl gradient-accent text-sm font-bold hover:opacity-90 transition-opacity">
                    Upgrade Now
                </button>
            </div>
        </div>
    </div>

    <!-- Switch confirmation modal -->
    <div id="switch-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/70" onclick="document.getElementById('switch-modal').classList.add('hidden')"></div>
        <div class="relative z-10 bg-surface-900 rounded-2xl border border-white/10 shadow-2xl p-6 max-w-sm w-full text-center">
            <i class="fas fa-exchange-alt text-2xl text-brand-400 mb-3 block"></i>
            <h3 class="text-lg font-bold mb-2">Switch Template?</h3>
            <p class="text-sm text-gray-400 mb-1">You're about to switch to <strong id="switch-tpl-name" class="text-white"></strong>.</p>
            <p class="text-xs text-amber-300 mb-6"><i class="fas fa-exclamation-triangle mr-1"></i>Your current content will be preserved. You can always switch back.</p>
            <div class="flex gap-3">
                <button onclick="document.getElementById('switch-modal').classList.add('hidden')"
                    class="flex-1 py-2.5 rounded-xl bg-white/5 text-sm font-semibold hover:bg-white/10 transition-colors">
                    Cancel
                </button>
                <button id="confirm-switch-btn" onclick="confirmSwitch()"
                    class="flex-1 py-2.5 rounded-xl gradient-accent text-sm font-bold hover:opacity-90 transition-opacity">
                    Switch Now
                </button>
            </div>
        </div>
    </div>

    <script>
        const CSRF = <?= json_encode($csrf) ?>;
        let pendingSwitchId = null;

        // ── Industry filter ────────────────────────────────────────────────
        function filterByIndustry(slug) {
            document.querySelectorAll('.template-card').forEach(card => {
                card.style.display = (slug === 'all' || card.dataset.industry === slug) ? '' : 'none';
            });
            document.querySelectorAll('.industry-tab').forEach(btn => {
                const active = btn.dataset.industry === slug;
                btn.className = btn.className
                    .replace(/bg-brand-500 text-white|bg-white\/5 text-gray-400/g, '')
                    .trim();
                btn.classList.add(active ? 'bg-brand-500' : 'bg-white/5');
                btn.classList.add(active ? 'text-white' : 'text-gray-400');
            });
        }

        // ── Upgrade prompt ─────────────────────────────────────────────────
        function openUpgradePrompt() {
            document.getElementById('upgrade-modal').classList.remove('hidden');
        }

        async function startProCheckout() {
            document.getElementById('upgrade-modal').classList.add('hidden');
            const fd = new FormData();
            fd.append('csrf_token', CSRF);
            fd.append('action', 'create_subscription_checkout');
            fd.append('plan_slug', 'pro');
            const r = await fetch('/assets/php/stripe_checkout.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            }).then(res => res.json()).catch(() => ({ success: false }));
            if (r.success && r.url) { window.location.href = r.url; }
            else alert(r.message || 'Could not start checkout. Please try again.');
        }

        // ── Template switch ────────────────────────────────────────────────
        function switchTemplate(templateId, templateName) {
            pendingSwitchId = templateId;
            document.getElementById('switch-tpl-name').textContent = templateName;
            document.getElementById('switch-modal').classList.remove('hidden');
        }

        async function confirmSwitch() {
            if (!pendingSwitchId) return;
            const btn = document.getElementById('confirm-switch-btn');
            btn.disabled = true;
            btn.textContent = 'Switching...';
            const fd = new FormData();
            fd.append('csrf_token', CSRF);
            fd.append('template_id', pendingSwitchId);
            const r = await fetch('/assets/php/router.php?action=select_template', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            }).then(res => res.json()).catch(() => ({ success: false }));
            document.getElementById('switch-modal').classList.add('hidden');
            if (r.success) {
                window.location.href = '/account#template';
            } else {
                btn.disabled = false;
                btn.textContent = 'Switch Now';
                alert(r.message || 'Could not switch template.');
            }
        }
    </script>
</body>
</html>
