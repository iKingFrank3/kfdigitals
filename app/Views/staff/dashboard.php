<?php /** /staff — ops dashboard. Vars: $counts, $mrr, $recent */
$card = function ($label, $val, $icon, $accent = 'text-brand-300') {
    return '<div class="glass rounded-2xl p-5">'
        . '<div class="flex items-center justify-between mb-2"><span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">' . esc($label) . '</span><i class="fas ' . $icon . ' ' . $accent . ' text-sm"></i></div>'
        . '<div class="text-2xl font-extrabold">' . esc((string) $val) . '</div></div>';
};
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-6">Dashboard</h1>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8" data-tour="dash-stats">
        <?= $card('Est. MRR', '$' . number_format(($mrr ?? 0) / 100, 0), 'fa-dollar-sign', 'text-green-400') ?>
        <?= $card('Customers', $counts['customers'] ?? 0, 'fa-users') ?>
        <?= $card('Live sites', ($counts['live_sites'] ?? 0) . ' / ' . ($counts['sites'] ?? 0), 'fa-globe') ?>
        <?= $card('Paid plans', $counts['paid_plans'] ?? 0, 'fa-crown', 'text-amber-400') ?>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-8" data-tour="dash-queues">
        <a href="/staff/domains" class="glass rounded-2xl p-5 hover:bg-white/5 transition block">
            <div class="flex items-center justify-between mb-2"><span class="text-xs font-semibold text-gray-500 uppercase">Domain queue</span><i class="fas fa-globe text-brand-300"></i></div>
            <div class="text-2xl font-extrabold <?= ($counts['pending_domains'] ?? 0) > 0 ? 'text-amber-400' : '' ?>"><?= (int) ($counts['pending_domains'] ?? 0) ?> pending</div>
        </a>
        <a href="/staff/services" class="glass rounded-2xl p-5 hover:bg-white/5 transition block">
            <div class="flex items-center justify-between mb-2"><span class="text-xs font-semibold text-gray-500 uppercase">DFY briefs</span><i class="fas fa-briefcase text-brand-300"></i></div>
            <div class="text-2xl font-extrabold <?= ($counts['open_briefs'] ?? 0) > 0 ? 'text-amber-400' : '' ?>"><?= (int) ($counts['open_briefs'] ?? 0) ?> open</div>
        </a>
        <a href="/staff/funnel" class="glass rounded-2xl p-5 hover:bg-white/5 transition block">
            <div class="flex items-center justify-between mb-2"><span class="text-xs font-semibold text-gray-500 uppercase">Funnel leads</span><i class="fas fa-filter text-brand-300"></i></div>
            <div class="text-2xl font-extrabold"><?= (int) ($counts['new_leads'] ?? 0) ?> new</div>
        </a>
        <?php if (isset($counts['my_tasks'])): ?>
        <a href="/staff/production" class="glass rounded-2xl p-5 hover:bg-white/5 transition block">
            <div class="flex items-center justify-between mb-2"><span class="text-xs font-semibold text-gray-500 uppercase">My production queue</span><i class="fas fa-screwdriver-wrench text-brand-300"></i></div>
            <div class="text-2xl font-extrabold <?= ($counts['my_tasks'] ?? 0) > 0 ? 'text-amber-400' : '' ?>"><?= (int) $counts['my_tasks'] ?> open</div>
        </a>
        <?php endif; ?>
        <?php if (isset($counts['unassigned_tasks'])): ?>
        <a href="/staff/production" class="glass rounded-2xl p-5 hover:bg-white/5 transition block">
            <div class="flex items-center justify-between mb-2"><span class="text-xs font-semibold text-gray-500 uppercase">Unassigned tasks</span><i class="fas fa-inbox text-brand-300"></i></div>
            <div class="text-2xl font-extrabold <?= ($counts['unassigned_tasks'] ?? 0) > 0 ? 'text-amber-400' : '' ?>"><?= (int) $counts['unassigned_tasks'] ?></div>
        </a>
        <?php endif; ?>
        <?php if (isset($counts['awaiting_signoff']) || isset($counts['reports_missing'])): ?>
        <a href="/staff/academy/admin" class="glass rounded-2xl p-5 hover:bg-white/5 transition block">
            <div class="flex items-center justify-between mb-2"><span class="text-xs font-semibold text-gray-500 uppercase">Awaiting sign-off</span><i class="fas fa-user-graduate text-brand-300"></i></div>
            <div class="text-2xl font-extrabold <?= ($counts['awaiting_signoff'] ?? 0) > 0 ? 'text-amber-400' : '' ?>"><?= (int) ($counts['awaiting_signoff'] ?? 0) ?></div>
        </a>
        <a href="/staff/reports/daily" class="glass rounded-2xl p-5 hover:bg-white/5 transition block">
            <div class="flex items-center justify-between mb-2"><span class="text-xs font-semibold text-gray-500 uppercase">Reports missing today</span><i class="fas fa-clipboard-check text-brand-300"></i></div>
            <div class="text-2xl font-extrabold <?= ($counts['reports_missing'] ?? 0) > 0 ? 'text-amber-400' : '' ?>"><?= (int) ($counts['reports_missing'] ?? 0) ?></div>
        </a>
        <?php endif; ?>
    </div>

    <div class="glass rounded-2xl p-5" data-tour="dash-recent">
        <h2 class="font-bold mb-3">Newest customers</h2>
        <table class="std">
            <thead><tr><th>Customer</th><th>Email</th><th>Username</th><th>Sites</th><th>Joined</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $r): ?>
            <tr>
                <td><a href="/staff/customers/<?= (int) $r['id'] ?>" class="text-brand-300 hover:underline font-semibold"><?= esc(trim($r['first_name'] . ' ' . $r['last_name']) ?: '—') ?></a></td>
                <td><?= esc($r['email']) ?></td>
                <td class="text-gray-500"><?= esc($r['username']) ?></td>
                <td><?= (int) $r['sites'] ?></td>
                <td class="text-gray-500"><?= esc(substr((string) $r['created_at'], 0, 10)) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= \App\Academy\Tours::script('dashboard', 'tour.dashboard') ?>
