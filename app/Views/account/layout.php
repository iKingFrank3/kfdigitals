<?php
/**
 * Customer portal shell.
 *
 * Vars: $title, $body, $active, $user, $site, $manifest, $features, $liveUrl
 */
$active    = $active ?? '';
$user      = $user ?? [];
$features  = $features ?? [];
$site      = $site ?? null;
$liveUrl   = $liveUrl ?? '';
$firstName = trim((string) ($user['first_name'] ?? ''));
$initial   = strtoupper(mb_substr($firstName !== '' ? $firstName : (string) ($user['username'] ?? 'A'), 0, 1));

$nav = [
    ['key' => 'overview',  'href' => '/account',      'icon' => 'fa-home',           'label' => 'Overview'],
    ['key' => 'site',      'href' => '/account/site', 'icon' => 'fa-paint-brush',    'label' => 'Site Builder'],
    ['key' => 'templates', 'href' => '/account/templates', 'icon' => 'fa-th-large',  'label' => 'Templates'],
    ['key' => 'domains',   'href' => '/account/domains',   'icon' => 'fa-globe',     'label' => 'Domains'],
    ['key' => 'support',   'href' => '/account/support',   'icon' => 'fa-life-ring',   'label' => 'Support'],
];
$toolNav = [];
if ($site) {
    // Pending-booking badge — one COUNT query, only when booking is on.
    $bkPending = 0;
    if (! empty($features['booking']) && ! empty($user['id'])) {
        try {
            $bkPending = (int) \Config\Database::connect()->table('booking_requests')
                ->where('user_id', (int) $user['id'])->where('status', 'pending')
                ->countAllResults();
        } catch (\Throwable) {
        }
    }
    $toolNav[] = ['key' => 'leads',     'href' => '/account/leads',     'icon' => 'fa-inbox',          'label' => 'Leads',     'on' => true];
    $toolNav[] = ['key' => 'bookings',  'href' => '/account/bookings',  'icon' => 'fa-calendar-check', 'label' => 'Bookings',  'on' => !empty($features['booking']), 'badge' => $bkPending];
    $toolNav[] = ['key' => 'blog',      'href' => '/account/blog',      'icon' => 'fa-pen-nib',        'label' => 'Blog',      'on' => !empty($features['blog'])];
    $toolNav[] = ['key' => 'shop',      'href' => '/account/shop',      'icon' => 'fa-store',          'label' => 'Shop',      'on' => !empty($features['shop'])];
    $toolNav[] = ['key' => 'chat',      'href' => '/account/chat',      'icon' => 'fa-comments',       'label' => 'Chat',      'on' => !empty($features['chat'])];
    $toolNav[] = ['key' => 'analytics', 'href' => '/account/analytics', 'icon' => 'fa-chart-line',     'label' => 'Analytics', 'on' => true];
    $toolNav[] = ['key' => 'downloads', 'href' => '/account/downloads', 'icon' => 'fa-file-arrow-down', 'label' => 'Downloads', 'on' => true];
}
// Provider marketplace entry — flag-gated; a plain customer never sees it.
if (\App\Services\GrowthFlags::enabled('growth.providers')) {
    $toolNav[] = ['key' => 'provider', 'href' => '/account/provider', 'icon' => 'fa-truck-fast', 'label' => 'Provider', 'on' => true];
}
$bottomNav = [
    ['key' => 'plan',     'href' => '/account/plan',     'icon' => 'fa-credit-card', 'label' => 'Plan & Billing'],
    ['key' => 'settings', 'href' => '/account/settings', 'icon' => 'fa-cog',         'label' => 'Settings'],
];

$link = static function (array $n) use ($active): string {
    $on   = $n['key'] === $active;
    $lock = array_key_exists('on', $n) && ! $n['on'];
    $cls  = 'flex items-center gap-3 px-5 py-2.5 text-sm font-medium transition-colors border-l-2 '
          . ($on ? 'border-brand-500 bg-white/10 text-white' : 'border-transparent text-gray-400 hover:text-white hover:bg-white/5');
    $badge = ! empty($n['badge'])
        ? '<span class="px-1.5 py-0.5 rounded-full bg-brand-500 text-[10px] font-bold text-white">' . (int) $n['badge'] . '</span>'
        : '';
    return '<a href="' . esc($n['href']) . '" class="' . $cls . '">'
        . '<i class="fas ' . esc($n['icon']) . ' w-5 text-center text-xs"></i>'
        . '<span class="flex-1">' . esc($n['label']) . '</span>'
        . $badge
        . ($lock ? '<i class="fas fa-lock text-[10px] text-gray-600"></i>' : '')
        . '</a>';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf_token" content="<?= csrf_hash() ?>">
    <meta name="csrf_name" content="<?= csrf_token() ?>">
    <title><?= esc($title ?? 'My Account | KF Digitals') ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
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
        .gradient-text{background:linear-gradient(135deg,#c7d2fe 0%,#e0e7ff 40%,#fff 100%);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
        .glass{background:rgba(255,255,255,.05);backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,.1)}
        .glass-light{background:rgba(255,255,255,.08);backdrop-filter:blur(12px);border:1px solid rgba(255,255,255,.12)}
        input:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=hidden]),textarea,select{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:.625rem;padding:.65rem .9rem;color:#fff;width:100%;outline:none;transition:border-color .2s}
        input:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=hidden]):focus,textarea:focus,select:focus{border-color:#6366f1}
        input[type=checkbox],input[type=radio]{width:1rem;height:1rem;accent-color:#6366f1;cursor:pointer;flex-shrink:0}
        input::placeholder,textarea::placeholder{color:#6b7280}
        select option{background:#0f172a;color:#fff}
        .field-label{display:block;font-size:.8rem;font-weight:600;color:#9ca3af;margin-bottom:.35rem}
        ::-webkit-scrollbar{width:6px;height:6px}
        ::-webkit-scrollbar-track{background:transparent}
        ::-webkit-scrollbar-thumb{background:#334155;border-radius:3px}
        #toast{position:fixed;bottom:1.5rem;right:1.5rem;z-index:100;display:flex;flex-direction:column;gap:.5rem}
        .toast-msg{padding:.7rem 1.1rem;border-radius:.75rem;font-size:.85rem;font-weight:600;box-shadow:0 8px 30px rgba(0,0,0,.4)}
        .toast-ok{background:#065f46;color:#d1fae5}
        .toast-err{background:#7f1d1d;color:#fecaca}
    </style>
</head>
<body class="bg-surface-950 text-white font-sans antialiased">
<?php if (!empty($_SESSION['impersonator_id'])): ?>
<div class="bg-amber-500/90 text-surface-950 text-center text-xs font-bold py-1.5 flex items-center justify-center gap-3">
    <span><i class="fas fa-user-secret mr-1"></i>Impersonating <?= esc($user['email'] ?? 'customer') ?></span>
    <form method="post" action="/account/stop-impersonating" class="inline">
        <input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
        <button class="underline hover:no-underline">Return to staff portal →</button>
    </form>
</div>
<?php endif; ?>
<div class="flex h-screen overflow-hidden">
    <!-- Sidebar -->
    <aside id="sideNav" class="w-60 bg-surface-900 border-r border-white/10 flex flex-col shrink-0 fixed lg:relative z-40 h-full transition-transform -translate-x-full lg:translate-x-0">
        <div class="p-5 border-b border-white/10">
            <a href="/account" class="flex items-center gap-2 font-bold text-lg">
                <span class="w-8 h-8 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-xs"></i></span>
                KF Digitals
            </a>
        </div>
        <?php if (!empty($sites) && count($sites) > 1): ?>
        <div class="px-4 pt-4">
            <div class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Your sites</div>
            <select id="siteSwitch" class="w-full !py-2 text-sm">
                <?php foreach ($sites as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === (int) ($site['id'] ?? 0) ? 'selected' : '' ?>><?= esc($s['template_name'] . ' (' . $s['slug'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <nav class="flex-1 py-4 overflow-y-auto">
            <?php foreach ($nav as $n) echo $link($n); ?>
            <?php if ($toolNav): ?>
            <div class="mt-3 mb-1 px-5 text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Your site</div>
            <?php foreach ($toolNav as $n) echo $link($n); ?>
            <?php endif; ?>
            <div class="mt-3 mb-1 px-5 text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Account</div>
            <?php foreach ($bottomNav as $n) echo $link($n); ?>
        </nav>
        <div class="p-4 border-t border-white/10">
            <div class="flex items-center gap-3 p-3 rounded-xl bg-white/5 mb-2">
                <div class="w-9 h-9 rounded-full gradient-accent flex items-center justify-center text-sm font-bold shrink-0"><?= esc($initial) ?></div>
                <div class="min-w-0">
                    <div class="text-sm font-semibold truncate"><?= esc($firstName !== '' ? $firstName : ($user['username'] ?? '')) ?></div>
                    <div class="text-xs text-gray-400 truncate"><?= esc($user['email'] ?? '') ?></div>
                </div>
            </div>
            <div class="px-1 pb-2 flex flex-wrap gap-x-3 gap-y-1 text-[11px] leading-4">
                <a href="/terms" target="_blank" class="text-gray-500 hover:text-gray-300">Terms</a>
                <a href="/privacy" target="_blank" class="text-gray-500 hover:text-gray-300">Privacy</a>
                <a href="/subscription-terms" target="_blank" class="text-gray-500 hover:text-gray-300">Subscriptions</a>
                <a href="/refund-policy" target="_blank" class="text-gray-500 hover:text-gray-300">Refunds</a>
                <a href="/privacy/preferences" class="text-gray-500 hover:text-gray-300">Privacy preferences</a>
                <a href="/report" class="text-gray-500 hover:text-gray-300">Report</a>
            </div>
            <a href="/logout" class="flex items-center gap-2 w-full px-3 py-2 text-sm text-gray-400 hover:text-red-400 rounded-lg hover:bg-white/5 transition-colors">
                <i class="fas fa-sign-out-alt w-5 text-center"></i> Log out
            </a>
        </div>
    </aside>
    <div id="sideScrim" class="fixed inset-0 bg-black/60 z-30 hidden lg:hidden"></div>

    <!-- Main -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-14 bg-surface-900/90 backdrop-blur border-b border-white/10 flex items-center justify-between px-4 sm:px-6 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button id="sideToggle" class="lg:hidden text-gray-400 hover:text-white"><i class="fas fa-bars text-lg"></i></button>
                <span class="text-sm text-gray-400 truncate">
                    <?php if ($site): ?>
                        <?= esc($site['template_name'] ?? 'Website') ?>
                        <span class="text-gray-600">·</span>
                        <span class="<?= ($site['status'] ?? '') === 'published' ? 'text-green-400' : 'text-amber-400' ?>">
                            <?= ($site['status'] ?? '') === 'published' ? 'Published' : 'Draft' ?>
                        </span>
                    <?php else: ?>
                        My Account
                    <?php endif; ?>
                </span>
            </div>
            <div class="flex items-center gap-2">
                <?php if ($liveUrl !== ''): ?>
                <a href="<?= esc($liveUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-3.5 py-2 gradient-accent rounded-lg text-xs font-semibold hover:opacity-90 transition-opacity">
                    <i class="fas fa-external-link-alt"></i><span class="hidden sm:inline">View live site</span>
                </a>
                <?php endif; ?>
            </div>
        </header>
        <main id="pageBody" class="flex-1 overflow-y-auto">
            <?= $body ?? '' ?>
        </main>
    </div>
</div>

<div id="toast"></div>
<script src="/assets/js/embedded-checkout.js"></script>
<script>
(function () {
    var nav = document.getElementById('sideNav'), scrim = document.getElementById('sideScrim');
    document.getElementById('sideToggle').onclick = function () { nav.classList.remove('-translate-x-full'); scrim.classList.remove('hidden'); };
    scrim.onclick = function () { nav.classList.add('-translate-x-full'); scrim.classList.add('hidden'); };
})();
window.ACCOUNT = { csrfName: <?= json_encode(csrf_token()) ?>, csrf: <?= json_encode(csrf_hash()) ?> };
window.acctPost = function (path, data) {
    var fd = new FormData();
    fd.append(window.ACCOUNT.csrfName, window.ACCOUNT.csrf);
    Object.keys(data || {}).forEach(function (k) {
        var v = data[k];
        if (Array.isArray(v)) v.forEach(function (x) { fd.append(k, x); });
        else if (v !== null && typeof v === 'object') fd.append(k, JSON.stringify(v));
        else fd.append(k, v);
    });
    return fetch('/account/' + path, { method: 'POST', body: fd }).then(function (r) { return r.json(); });
};
var sw = document.getElementById('siteSwitch');
if (sw) sw.onchange = function () {
    acctPost('sites/switch', { site_id: sw.value }).then(function () { location.href = '/account'; });
};
window.acctToast = function (msg, ok) {
    var t = document.createElement('div');
    t.className = 'toast-msg ' + (ok === false ? 'toast-err' : 'toast-ok');
    t.textContent = msg;
    document.getElementById('toast').appendChild(t);
    setTimeout(function () { t.remove(); }, 3500);
};
</script>
</body>
</html>
