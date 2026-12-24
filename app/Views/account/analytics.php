<?php /** /account/analytics. Vars: $series, $totals, $features, $plan */
$t = $totals ?? [];
$max = max(1, max($series ?? [0]));
$upsells = [
    ['key' => 'lead_alerts', 'label' => 'Instant lead alerts', 'desc' => 'Get emailed the moment a form lands — reply while the lead is hot.'],
    ['key' => 'booking',     'label' => 'Online bookings',     'desc' => 'Let visitors pick a slot — requests land in your Bookings inbox.'],
    ['key' => 'chat',        'label' => 'Website chat',        'desc' => 'Answer questions in real time with the built-in chat widget.'],
    ['key' => 'business_email', 'label' => 'Business email',   'desc' => 'Send and receive at your own domain — you@yourbusiness.com. (Coming soon)'],
];
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-6">Analytics</h1>

    <!-- Totals -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
        <div class="glass rounded-2xl p-5"><div class="text-xs text-gray-500 font-semibold uppercase tracking-wider">Leads (30d)</div><div class="text-2xl font-bold mt-1"><?= (int) ($t['leads_30'] ?? 0) ?></div><div class="text-xs text-gray-500 mt-1"><?= (int) ($t['leads'] ?? 0) ?> all-time</div></div>
        <div class="glass rounded-2xl p-5"><div class="text-xs text-gray-500 font-semibold uppercase tracking-wider">Pending</div><div class="text-2xl font-bold mt-1"><?= (int) ($t['pending'] ?? 0) ?></div><div class="text-xs text-gray-500 mt-1">awaiting reply</div></div>
        <div class="glass rounded-2xl p-5"><div class="text-xs text-gray-500 font-semibold uppercase tracking-wider">Blog posts</div><div class="text-2xl font-bold mt-1"><?= (int) ($t['posts'] ?? 0) ?></div><div class="text-xs text-gray-500 mt-1">published</div></div>
        <div class="glass rounded-2xl p-5"><div class="text-xs text-gray-500 font-semibold uppercase tracking-wider">Orders</div><div class="text-2xl font-bold mt-1"><?= (int) ($t['orders'] ?? 0) ?></div><div class="text-xs text-gray-500 mt-1">$<?= number_format((float) ($t['revenue'] ?? 0), 2) ?> revenue</div></div>
    </div>

    <!-- Lead sparkline -->
    <div class="glass rounded-2xl p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-bold">Leads — last 30 days</h2>
            <span class="text-xs text-gray-500">form submissions per day</span>
        </div>
        <div class="flex items-end gap-[3px] h-28">
            <?php foreach (($series ?? []) as $day => $n): ?>
            <div class="flex-1 rounded-t bg-brand-500/60 hover:bg-brand-500 transition-colors" style="height:<?= max(3, (int) round($n / $max * 100)) ?>%" title="<?= esc($day) ?>: <?= (int) $n ?>"></div>
            <?php endforeach; ?>
        </div>
        <div class="flex justify-between text-[10px] text-gray-600 mt-2"><span><?= esc(array_key_first($series ?? ['' => 0])) ?></span><span><?= esc(array_key_last($series ?? ['' => 0])) ?></span></div>
    </div>

    <!-- Usage-based upsells -->
    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Get more from your site</h2>
    <div class="grid sm:grid-cols-2 gap-3">
        <?php foreach ($upsells as $u): $on = !empty($features[$u['key']]); ?>
        <a href="/account/plan" class="glass rounded-xl p-4 flex items-start gap-3 hover:bg-white/[0.07] transition-colors">
            <div class="w-9 h-9 rounded-lg <?= $on ? 'bg-green-500/15 text-green-400' : 'bg-white/5 text-gray-500' ?> flex items-center justify-center shrink-0"><i class="fas <?= $on ? 'fa-check' : 'fa-lock' ?> text-xs"></i></div>
            <div>
                <div class="text-sm font-semibold"><?= esc($u['label']) ?></div>
                <div class="text-xs text-gray-400 mt-0.5 leading-relaxed"><?= $on ? 'Included in your plan.' : esc($u['desc']) ?></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>
