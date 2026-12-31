<?php
/** Staff portal layout. Vars: $title, $active, $body, $role, $staff */
$active = $active ?? '';
$isAdmin = ($role ?? 'va') === 'admin';
$can = $can ?? static fn (string $cap): bool => $isAdmin;
$nav = [
    ['dashboard', '/staff',          'fa-gauge-high',   'Dashboard'],
];
// VA daily ops + academy — always visible to staff; the onboarding
// gate (StaffAuth) decides what actually loads.
$training = !empty($_SESSION['va_training']);
if ($training) {
    $nav[] = ['academy', '/staff/academy', 'fa-graduation-cap', 'Academy'];
    $nav[] = ['today',   '/staff/today',   'fa-calendar-day',   'Today'];
    $nav[] = ['scripts', '/staff/scripts', 'fa-message',        'Scripts'];
} else {
    $nav[] = ['today',    '/staff/today',    'fa-calendar-day',   'Today'];
    $nav[] = ['academy',  '/staff/academy',  'fa-graduation-cap', 'Academy'];
    $nav[] = ['scripts',  '/staff/scripts',  'fa-message',        'Scripts'];
    $nav[] = ['scorecard','/staff/scorecard','fa-chart-line',     'Scorecard'];
}
// Cap-gated entries: appear only for staff holding the capability.
// ['_hdr', 'Label'] renders a section header, not a link — keeps the
// flat nav array while grouping by business line.
$sales = [];
if ($can('customers.view')) {
    $sales[] = ['customers', '/staff/customers','fa-users', 'Customers'];
}
$sales[] = ['leads', '/staff/leads', 'fa-user-plus', 'Leads'];
if ($can('inbox.manage')) {
    $sales[] = ['inbox', '/staff/inbox', 'fa-inbox', 'Inbox'];
}
if ($can('funnel.view')) {
    $sales[] = ['funnel', '/staff/funnel', 'fa-filter', 'Funnel'];
}
if ($sales) {
    $nav[] = ['_hdr', 'Sales'];
    $nav   = array_merge($nav, $sales);
}

$growth = [];
if ($can('growth_orders.view')) {
    $growth[] = ['growth-orders',    '/staff/growth/orders',    'fa-receipt',               'Orders'];
    $growth[] = ['growth-leases',    '/staff/growth/leases',    'fa-key',                   'Leases'];
    $growth[] = ['growth-domains',   '/staff/growth/domains',   'fa-earth-americas',        'Domains'];
    $growth[] = ['growth-hosting',   '/staff/growth/hosting',   'fa-server',                'Hosting'];
    $growth[] = ['growth-seo',       '/staff/growth/seo',       'fa-magnifying-glass-chart','SEO'];
    $growth[] = ['growth-exports',   '/staff/growth/exports',   'fa-file-export',           'Exports'];
    $growth[] = ['growth-expansion', '/staff/growth/expansion', 'fa-arrow-trend-up',        'Expansion'];
}
if ($can('markets.view')) {
    $growth[] = ['growth-markets', '/staff/growth/markets', 'fa-magnifying-glass-chart', 'Markets'];
}
if ($can('assets.view')) {
    $growth[] = ['growth-assets', '/staff/growth/assets', 'fa-city', 'Assets'];
}
if ($can('providers.view')) {
    $growth[] = ['growth-providers', '/staff/growth/providers', 'fa-id-card', 'Providers'];
}
if ($can('consumer_leads.view')) {
    $growth[] = ['growth-leads', '/staff/growth/leads', 'fa-address-book', 'Consumer leads'];
    $growth[] = ['growth-demand', '/staff/growth/demand', 'fa-chart-line', 'Demand'];
}
if ($can('workitems.view')) {
    $growth[] = ['growth-work', '/staff/growth/work', 'fa-list-check', 'Work queue'];
}
if ($growth) {
    $nav[] = ['_hdr', 'Growth products'];
    $nav   = array_merge($nav, $growth);
}

$admin = [];
if ($can('reports.view')) {
    $admin[] = ['reports', '/staff/reports', 'fa-chart-column', 'Reports'];
}
if ($isAdmin) {
    $admin[] = ['reports-daily', '/staff/reports/daily', 'fa-clipboard-check', 'Daily reports'];
    $admin[] = ['academy-admin', '/staff/academy/admin', 'fa-user-graduate',   'Academy admin'];
    $admin[] = ['email',  '/staff/email',  'fa-envelope-open-text', 'Email'];
    $admin[] = ['compliance', '/staff/compliance', 'fa-shield-halved', 'Compliance'];
    $admin[] = ['team',   '/staff/team',   'fa-people-group',       'Team'];
    $admin[] = ['health', '/staff/health', 'fa-heart-pulse',        'System health'];
}
if ($admin) {
    $nav[] = ['_hdr', 'Admin'];
    $nav   = array_merge($nav, $admin);
}
$link = function ($n) use ($active) {
    if ($n[0] === '_hdr') {
        return '<div class="px-4 pt-4 pb-1 text-[10px] font-bold uppercase tracking-widest text-gray-600">' . esc($n[1]) . '</div>';
    }
    $on = $active === $n[0];
    $cls = $on ? 'bg-brand-500/15 text-brand-300' : 'text-gray-400 hover:bg-white/5 hover:text-gray-200';
    return '<a href="' . $n[1] . '" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition ' . $cls . '"><i class="fas ' . $n[2] . ' w-4"></i>' . esc($n[3]) . '</a>';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Staff | KF Digitals') ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['Inter','system-ui','sans-serif'] },
            colors: {
                brand: {300:'#a5b4fc',400:'#818cf8',500:'#6366f1',600:'#4f46e5'},
                surface:{800:'#1e293b',900:'#0f172a',950:'#020617'}
            }
        }}};
    </script>
    <style>
        .gradient-accent{background:linear-gradient(135deg,#6366f1 0%,#8b5cf6 50%,#a78bfa 100%)}
        .glass{background:rgba(255,255,255,.05);backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,.1)}
        input:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=hidden]),textarea,select{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:.625rem;padding:.65rem .9rem;color:#fff;width:100%;outline:none;transition:border-color .2s}
        input:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=hidden]):focus,textarea:focus,select:focus{border-color:#6366f1}
        input::placeholder,textarea::placeholder{color:#6b7280}
        select option{background:#0f172a;color:#fff}
        ::-webkit-scrollbar{width:6px;height:6px}
        ::-webkit-scrollbar-thumb{background:#334155;border-radius:3px}
        #toast{position:fixed;bottom:1.5rem;right:1.5rem;z-index:100;display:flex;flex-direction:column;gap:.5rem}
        .toast-msg{padding:.7rem 1.1rem;border-radius:.75rem;font-size:.85rem;font-weight:600;box-shadow:0 8px 30px rgba(0,0,0,.4)}
        .toast-ok{background:#065f46;color:#d1fae5}
        .toast-err{background:#7f1d1d;color:#fecaca}
        table.std{width:100%;font-size:.875rem}
        table.std th{text-align:left;font-size:.7rem;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:.05em;padding:.5rem .75rem;border-bottom:1px solid rgba(255,255,255,.08)}
        table.std td{padding:.6rem .75rem;border-bottom:1px solid rgba(255,255,255,.05);color:#d1d5db}
        table.std tr:hover td{background:rgba(255,255,255,.03)}
        .badge{display:inline-block;padding:.15rem .55rem;border-radius:9999px;font-size:.65rem;font-weight:700}
    </style>
</head>
<body class="bg-surface-950 text-white font-sans antialiased">
<div class="flex h-screen overflow-hidden">
    <aside class="w-60 bg-surface-900 border-r border-white/10 flex flex-col shrink-0">
        <div class="p-5 border-b border-white/10">
            <a href="/staff" class="flex items-center gap-2 font-bold text-lg">
                <span class="w-8 h-8 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-shield-halved text-xs"></i></span>
                KF Staff
            </a>
            <span class="badge mt-2 <?= $isAdmin ? 'bg-brand-500/20 text-brand-300' : 'bg-amber-500/20 text-amber-300' ?>"><?= strtoupper(esc($role ?? 'va')) ?></span>
        </div>
        <nav class="flex-1 py-4 px-3 space-y-1 overflow-y-auto">
            <?php foreach ($nav as $n) echo $link($n); ?>
        </nav>
        <div class="p-4 border-t border-white/10 text-sm">
            <div class="text-gray-400 truncate mb-2"><?= esc(trim(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? '')) ?: $staff['email'] ?? '') ?></div>
            <a href="/logout" class="text-xs text-gray-500 hover:text-gray-300"><i class="fas fa-right-from-bracket mr-1"></i>Sign out</a>
        </div>
    </aside>
    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-14 border-b border-white/10 flex items-center justify-between px-6 shrink-0">
            <div class="font-bold"><?= esc($title ?? 'Staff') ?></div>
            <a href="/" target="_blank" class="text-xs text-gray-500 hover:text-gray-300"><i class="fas fa-arrow-up-right-from-square mr-1"></i>View site</a>
        </header>
        <main class="flex-1 overflow-y-auto">
            <?php if (!empty($_SESSION['va_training'])): ?>
            <div class="bg-amber-500/15 border-b border-amber-500/30 px-6 py-2 text-xs text-amber-200 flex items-center justify-between">
                <span><i class="fas fa-graduation-cap mr-1"></i><b>Training mode</b> — finish the Academy and get admin sign-off to unlock your working tools.</span>
                <a href="/staff/academy" class="font-semibold text-amber-100 hover:underline">Continue training →</a>
            </div>
            <?php endif; ?>
            <?= $body ?? '' ?>
        </main>
    </div>
</div>
<div id="toast"></div>
<script src="/assets/js/staff-tour.js" defer></script>
<script>
window.STAFF = { csrfName: <?= json_encode(csrf_token()) ?>, csrf: <?= json_encode(csrf_hash()) ?> };
window.staffPost = function (path, data) {
    var fd = new FormData();
    fd.append(window.STAFF.csrfName, window.STAFF.csrf);
    // Nested values must be flattened to PHP-style bracket keys —
    // fd.append('answers', {0:'2'}) would stringify to "[object Object]"
    // and silently destroy the payload (quiz scored every answer as 0).
    (function flatten(prefix, val) {
        if (val !== null && typeof val === 'object') {
            Object.keys(val).forEach(function (k) {
                flatten(prefix === '' ? k : prefix + '[' + k + ']', val[k]);
            });
        } else {
            fd.append(prefix, val);
        }
    })('', data || {});
    return fetch('/staff/' + path, { method: 'POST', body: fd }).then(function (r) { return r.json(); });
};
window.staffToast = function (msg, ok) {
    var t = document.createElement('div');
    t.className = 'toast-msg ' + (ok === false ? 'toast-err' : 'toast-ok');
    t.textContent = msg;
    document.getElementById('toast').appendChild(t);
    setTimeout(function () { t.remove(); }, 3500);
};
</script>
</body>
</html>
