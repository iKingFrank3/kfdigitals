<?php /** /staff/customers/{id} — detail. Vars: $customer,$sites,$purchases,$leadCount,$domains,$orders,$plans,$isAdmin,$can,$vaFlags */
$vaFlags = $vaFlags ?? ['can_edit_templates' => 0, 'can_view_analytics' => 0, 'can_manage_subscription' => 0];
$canEdit  = !empty($isAdmin) || (int) ($vaFlags['can_edit_templates'] ?? 0);
$canView  = !empty($isAdmin) || (int) ($vaFlags['can_view_analytics'] ?? 0);
$d = fn ($c) => '$' . number_format($c / 100, 0);
$stBadge = ['purchased'=>'bg-white/10 text-gray-300','requested'=>'bg-amber-500/20 text-amber-300','in_progress'=>'bg-brand-500/20 text-brand-300','done'=>'bg-green-500/20 text-green-300'];
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <a href="/staff/customers" class="text-xs text-gray-500 hover:text-gray-300"><i class="fas fa-arrow-left mr-1"></i>Customers</a>
    <div class="flex flex-wrap items-start justify-between gap-4 mt-2 mb-6">
        <div>
            <h1 class="text-2xl font-bold"><?= esc(trim($customer['first_name'] . ' ' . $customer['last_name']) ?: $customer['username']) ?></h1>
            <div class="text-sm text-gray-400 mt-1"><?= esc($customer['email']) ?> · <span class="text-gray-500">@<?= esc($customer['username']) ?></span> · joined <?= esc(substr((string) $customer['created_at'], 0, 10)) ?></div>
        </div>
        <?php if (!empty($isAdmin)): ?>
        <button id="impBtn" class="px-4 py-2 rounded-xl bg-amber-500/20 text-amber-300 text-sm font-semibold hover:bg-amber-500/30" data-id="<?= (int) $customer['id'] ?>"><i class="fas fa-user-secret mr-2"></i>Impersonate</button>
        <?php endif; ?>
    </div>

    <!-- Sites -->
    <div class="glass rounded-2xl p-5 mb-6">
        <h2 class="font-bold mb-3">Sites</h2>
        <table class="std">
            <thead><tr><th>ID</th><th>Template</th><th>Slug</th><th>Status</th><th>Plan</th><th>Domain</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($sites as $s): ?>
            <tr>
                <td class="text-gray-500">#<?= (int) $s['id'] ?></td>
                <td class="font-semibold"><?= esc($s['template_name'] ?? '—') ?></td>
                <td class="text-gray-500"><?= esc($s['slug']) ?></td>
                <td><span class="badge <?= $s['status'] === 'published' ? 'bg-green-500/20 text-green-300' : 'bg-amber-500/20 text-amber-300' ?>"><?= esc(strtoupper($s['status'])) ?></span></td>
                <td>
                    <?php if ($isAdmin): ?>
                    <select class="plan-sel !w-auto !py-1 text-xs" data-site="<?= (int) $s['id'] ?>">
                        <?php foreach ($plans as $p): ?>
                        <option value="<?= esc($p['slug']) ?>" <?= $p['slug'] === ($s['plan'] ?? '') ? 'selected' : '' ?>><?= esc($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php else: ?><?= esc($s['plan'] ?? '—') ?><?php endif; ?>
                </td>
                <td class="text-gray-500"><?= esc($s['domain'] ?: '—') ?></td>
                <td class="whitespace-nowrap">
                    <?php if ($can('sites.edit_assigned') && $canEdit): ?>
                    <button class="edit-site px-2.5 py-1 rounded-lg bg-brand-500/15 text-brand-300 text-xs font-semibold" data-user="<?= (int) $customer['id'] ?>" data-site="<?= (int) $s['id'] ?>">Edit site</button>
                    <?php endif; ?>
                    <?php if ($isAdmin): ?>
                    <a href="https://<?= esc($s['domain'] ?: $s['slug'] . '.kfdigitals.com') ?>" target="_blank" class="text-brand-300 text-sm ml-2"><i class="fas fa-arrow-up-right-from-square"></i></a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($sites)): ?><tr><td colspan="7" class="text-center text-gray-500 py-4">No sites</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="grid md:grid-cols-2 gap-4">
        <!-- Purchases (billing — gated by can_view_analytics) -->
        <div class="glass rounded-2xl p-5">
            <h2 class="font-bold mb-3">Purchases</h2>
            <?php if ($canView): ?>
            <?php foreach ($purchases as $p): $st = (string) ($p['status'] ?? 'purchased'); ?>
            <div class="flex justify-between items-center text-sm py-1.5 border-b border-white/5 last:border-0">
                <span><?= esc($p['kind'] === 'upgrade_full' ? 'Full-site upgrade' : $p['slug']) ?></span>
                <span class="flex items-center gap-2 text-gray-500"><?= $d((int) $p['amount_cents']) ?>
                    <span class="badge <?= $stBadge[$st] ?? $stBadge['purchased'] ?>"><?= esc(strtoupper($st)) ?></span></span>
            </div>
            <?php endforeach; ?>
            <?php if (empty($purchases)): ?><div class="text-sm text-gray-500">No purchases</div><?php endif; ?>
            <div class="text-xs text-gray-500 mt-3">Leads: <?= (int) $leadCount ?></div>
            <?php if (! empty($orders)): ?>
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mt-4 mb-2">Growth orders</h3>
            <?php foreach ($orders as $o): $os = (string) $o['status']; ?>
            <div class="flex justify-between items-center text-sm py-1.5 border-b border-white/5 last:border-0">
                <span class="font-mono text-xs"><?= esc($o['public_id'] ?: '#' . $o['id']) ?> <span class="text-gray-500"><?= esc(str_replace('_', ' ', (string) $o['purpose'])) ?></span></span>
                <span class="flex items-center gap-2 text-gray-500"><?= $d((int) $o['expected_amount_cents']) ?>
                    <span class="badge <?= in_array($os, ['paid', 'fulfilled'], true) ? 'bg-green-500/20 text-green-300' : 'bg-amber-500/20 text-amber-300' ?>"><?= esc(strtoupper($os)) ?></span></span>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
            <?php else: ?>
            <div class="text-sm text-gray-600">Billing details hidden — analytics access not enabled for this assignment.</div>
            <div class="text-xs text-gray-500 mt-3">Leads: <?= (int) $leadCount ?></div>
            <?php endif; ?>
        </div>
        <!-- Customer domains (growth registry) -->
        <div class="glass rounded-2xl p-5">
            <h2 class="font-bold mb-3">Domains</h2>
            <?php foreach ($domains as $r): ?>
            <div class="flex justify-between text-sm py-1.5 border-b border-white/5 last:border-0">
                <span><?= esc($r['host']) ?> <span class="text-gray-500">(<?= esc(str_replace('_', ' ', (string) $r['owner_type'])) ?>)</span></span>
                <span class="badge <?= $r['status'] === 'active' ? 'bg-green-500/20 text-green-300' : ($r['status'] === 'transferred' ? 'bg-sky-500/20 text-sky-300' : 'bg-amber-500/20 text-amber-300') ?>"><?= esc(strtoupper($r['status'])) ?></span>
            </div>
            <?php endforeach; ?>
            <?php if (empty($domains)): ?><div class="text-sm text-gray-500">No domains</div><?php endif; ?>
        </div>
    </div>
</div>
<script>
document.getElementById('impBtn')?.addEventListener('click', function () {
    if (!confirm('Impersonate this customer? Their portal session replaces yours until you stop.')) return;
    staffPost('customers/impersonate', { user_id: this.dataset.id }).then(function (r) {
        if (r.success) location.href = r.redirect || '/account';
        else staffToast(r.message || 'Failed', false);
    });
});
document.querySelectorAll('.edit-site').forEach(function (b) {
    b.onclick = function () {
        staffPost('sites/enter', { user_id: b.dataset.user, site_id: b.dataset.site }).then(function (r) {
            if (r.success) location.href = r.redirect || '/staff/sites/edit';
            else staffToast(r.message || 'Cannot edit site', false);
        });
    };
});
document.querySelectorAll('.plan-sel').forEach(function (sel) {
    sel.onchange = function () {
        staffPost('customers/set-plan', { site_id: sel.dataset.site, plan: sel.value }).then(function (r) {
            staffToast(r.message || '', r.success);
        });
    };
});
</script>
