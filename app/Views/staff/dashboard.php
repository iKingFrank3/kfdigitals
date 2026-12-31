<?php /** /staff — growth-platform dashboard. Vars: $counts, $pipeline, $mrr_mtd, $rev_all, $recent */
$card = function ($label, $val, $icon, $accent = 'text-brand-300', $sub = '') {
    return '<div class="glass rounded-2xl p-5">'
        . '<div class="flex items-center justify-between mb-2"><span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">' . esc($label) . '</span><i class="fas ' . $icon . ' ' . $accent . ' text-sm"></i></div>'
        . '<div class="text-2xl font-extrabold">' . esc((string) $val) . '</div>'
        . ($sub !== '' ? '<div class="text-xs text-gray-500 mt-1">' . esc($sub) . '</div>' : '')
        . '</div>';
};
$qcard = function ($label, $val, $href, $icon, bool $hot = false) {
    return '<a href="' . $href . '" class="glass rounded-2xl p-5 hover:bg-white/5 transition block">'
        . '<div class="flex items-center justify-between mb-2"><span class="text-xs font-semibold text-gray-500 uppercase">' . esc($label) . '</span><i class="fas ' . $icon . ' text-brand-300"></i></div>'
        . '<div class="text-2xl font-extrabold ' . ($hot ? 'text-amber-400' : '') . '">' . esc((string) $val) . '</div></a>';
};
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-6">Dashboard</h1>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-3" data-tour="dash-stats">
        <?= $card('Revenue MTD', '$' . number_format(($mrr_mtd ?? 0) / 100, 0), 'fa-dollar-sign', 'text-green-400', ($counts['orders_mtd'] ?? 0) . ' orders this month') ?>
        <?= $card('Revenue all-time', '$' . number_format(($rev_all ?? 0) / 100, 0), 'fa-sack-dollar', 'text-green-400') ?>
        <?= $card('Customers', $counts['customers'] ?? 0, 'fa-users') ?>
        <?= $card('New leads', $counts['new_leads'] ?? 0, 'fa-user-plus') ?>
    </div>

    <h2 class="text-xs font-bold uppercase tracking-widest text-gray-600 mt-6 mb-3">Live products</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-3">
        <?= $card('SEO subscriptions', $counts['seo_subs'] ?? 0, 'fa-magnifying-glass-chart', 'text-brand-300', 'managed SEO, active') ?>
        <?= $card('Active leases', ($counts['leases'] ?? 0), 'fa-key', 'text-brand-300', ($counts['leases_expiring'] ?? 0) . ' expiring ≤30d') ?>
        <?= $card('Hosting entitlements', $counts['hosting'] ?? 0, 'fa-server', 'text-brand-300', ($counts['comp_expiring'] ?? 0) . ' comp expiring ≤30d') ?>
        <?= $card('Customer domains', $counts['domains_active'] ?? 0, 'fa-earth-americas', 'text-brand-300', 'active in registry') ?>
    </div>

    <h2 class="text-xs font-bold uppercase tracking-widest text-gray-600 mt-6 mb-3">Fulfillment pipeline</h2>
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-8" data-tour="dash-queues">
        <?= $qcard('Domain tasks', ($pipeline['domain_tasks'] ?? 0) . ' open', '/staff/growth/domains', 'fa-earth-americas', ($pipeline['domain_tasks'] ?? 0) > 0) ?>
        <?= $qcard('Export builds', ($pipeline['exports_open'] ?? 0) . ' open · ' . ($pipeline['exports_failed'] ?? 0) . ' failed', '/staff/growth/exports', 'fa-file-export', ($pipeline['exports_failed'] ?? 0) > 0) ?>
        <?= $qcard('Hosting', ($counts['hosting'] ?? 0) . ' active · ' . ($counts['comp_expiring'] ?? 0) . ' expiring', '/staff/growth/hosting', 'fa-server', ($counts['comp_expiring'] ?? 0) > 0) ?>
        <?= $qcard('Orders in review', $pipeline['orders_review'] ?? 0, '/staff/growth/orders', 'fa-receipt', ($pipeline['orders_review'] ?? 0) > 0) ?>
        <?= $qcard('DNS ops pending', $pipeline['dns_pending'] ?? 0, '/staff/growth/domains', 'fa-globe', ($pipeline['dns_pending'] ?? 0) > 0) ?>
        <?= $card('Open DFY briefs', $pipeline['open_briefs'] ?? 0, 'fa-briefcase', 'text-brand-300', 'service_purchases — see customer detail') ?>
        <?php if (isset($pipeline['work_items'])): ?>
        <?= $qcard('Work queue', $pipeline['work_items'], '/staff/growth/work', 'fa-list-check', ($pipeline['work_items'] ?? 0) > 0) ?>
        <?php endif; ?>
        <?php if (isset($counts['awaiting_signoff']) || isset($counts['reports_missing'])): ?>
        <?= $qcard('Awaiting sign-off', $counts['awaiting_signoff'] ?? 0, '/staff/academy/admin', 'fa-user-graduate', ($counts['awaiting_signoff'] ?? 0) > 0) ?>
        <?= $qcard('Reports missing today', $counts['reports_missing'] ?? 0, '/staff/reports/daily', 'fa-clipboard-check', ($counts['reports_missing'] ?? 0) > 0) ?>
        <?php endif; ?>
    </div>

    <div class="glass rounded-2xl p-5" data-tour="dash-recent">
        <h2 class="font-bold mb-3">Recent orders</h2>
        <?php if (empty($recent)): ?>
            <p class="text-sm text-gray-500">No orders yet.</p>
        <?php else: ?>
        <table class="std">
            <thead><tr><th>Order</th><th>Purpose</th><th>Customer</th><th>Status</th><th>Amount</th><th>Paid</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $r): ?>
            <tr>
                <td><a href="/staff/growth/orders" class="text-brand-300 hover:underline font-mono text-xs"><?= esc($r['public_id'] ?: '#' . $r['id']) ?></a></td>
                <td class="text-gray-400"><?= esc(str_replace('_', ' ', (string) $r['purpose'])) ?></td>
                <td><?= esc($r['email'] ?: '—') ?></td>
                <td><span class="<?= in_array($r['status'], ['paid', 'fulfilled'], true) ? 'text-green-400' : ($r['status'] === 'review' ? 'text-amber-400' : 'text-gray-400') ?>"><?= esc($r['status']) ?></span></td>
                <td>$<?= number_format((int) $r['expected_amount_cents'] / 100, 2) ?></td>
                <td class="text-gray-500"><?= esc(substr((string) ($r['paid_at'] ?: $r['created_at']), 0, 10)) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?= \App\Academy\Tours::script('dashboard', 'tour.dashboard') ?>
