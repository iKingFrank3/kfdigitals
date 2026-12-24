<?php /** /staff/production — build queue. Vars: $tasks,$vas,$counts,$status,$statuses,$waitingOn,$isAdmin,$can */
$sb = [
    'pending'          => 'bg-white/10 text-gray-300',
    'in_progress'      => 'bg-brand-500/20 text-brand-300',
    'awaiting_customer'=> 'bg-amber-500/20 text-amber-300',
    'ready_for_review' => 'bg-violet-500/20 text-violet-300',
    'completed'        => 'bg-green-500/20 text-green-300',
];
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-5">Production queue</h1>

    <div class="flex flex-wrap gap-1.5 mb-5" data-tour="prod-statuses">
        <a href="/staff/production" class="px-2.5 py-1 rounded-lg text-xs font-semibold <?= $status === '' ? 'bg-brand-500/20 text-brand-300' : 'bg-white/5 text-gray-400' ?>">All</a>
        <?php foreach ($statuses as $s): ?>
        <a href="/staff/production?status=<?= $s ?>" class="px-2.5 py-1 rounded-lg text-xs font-semibold <?= $status === $s ? 'bg-brand-500/20 text-brand-300' : 'bg-white/5 text-gray-400' ?>"><?= esc(ucwords(str_replace('_', ' ', $s))) ?> (<?= (int) ($counts[$s] ?? 0) ?>)</a>
        <?php endforeach; ?>
    </div>

    <div class="glass rounded-2xl p-5 overflow-x-auto" data-tour="prod-table">
        <table class="std min-w-[800px]">
            <thead><tr><th>Task</th><th>Customer</th><th>Site</th><th>Status</th><th>Waiting on</th><?php if ($isAdmin): ?><th>VA</th><?php endif; ?><th>Missing assets</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($tasks as $ti => $t): ?>
            <tr>
                <td class="font-semibold"><?= esc($t['title']) ?><div class="text-xs text-gray-600 font-normal">#<?= (int) $t['id'] ?> · <?= esc(substr((string) $t['created_at'], 0, 10)) ?></div></td>
                <td><a href="/staff/customers/<?= (int) $t['user_id'] ?>" class="text-brand-300 text-xs"><?= esc($t['customer_email'] ?? '—') ?></a><div class="text-xs text-gray-600">@<?= esc($t['customer_username'] ?? '') ?></div></td>
                <td class="text-xs text-gray-500"><?= esc($t['template_name'] ?? '—') ?><div><?= esc($t['site_slug'] ?? '') ?></div></td>
                <td><span class="badge <?= $sb[$t['status']] ?? 'bg-white/10 text-gray-300' ?>"><?= esc(strtoupper(str_replace('_', ' ', $t['status']))) ?></span></td>
                <td><span class="badge <?= ($waitingOn[$t['status']] ?? '—') === 'va' ? 'bg-brand-500/15 text-brand-300' : 'bg-white/5 text-gray-500' ?>"><?= esc(strtoupper($waitingOn[$t['status']] ?? '—')) ?></span></td>
                <?php if ($isAdmin): ?>
                <td>
                    <select class="va-sel !w-auto !py-1 text-xs" data-id="<?= (int) $t['id'] ?>">
                        <option value="">— unassigned —</option>
                        <?php foreach ($vas as $v): ?>
                        <option value="<?= (int) $v['id'] ?>" <?= (int) $t['va_id'] === (int) $v['id'] ? 'selected' : '' ?>><?= esc($v['email']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <?php endif; ?>
                <td class="text-xs text-gray-500 max-w-[12rem] truncate" title="<?= esc($t['missing_assets'] ?? '', 'attr') ?>"><?= esc($t['missing_assets'] ?: '—') ?></td>
                <td class="text-right whitespace-nowrap" <?= $ti === 0 ? 'data-tour="prod-actions"' : '' ?>>
                    <select class="st-sel !w-auto !py-1 !px-2 text-xs" data-id="<?= (int) $t['id'] ?>">
                        <option value="">→ status</option>
                        <?php foreach ($statuses as $s): if ($s === $t['status']) continue; ?>
                        <option value="<?= $s ?>"><?= esc(ucwords(str_replace('_', ' ', $s))) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (! empty($t['site_id']) && $can('sites.edit_assigned')): ?>
                    <button class="edit-site px-2.5 py-1 rounded-lg bg-brand-500/15 text-brand-300 text-xs font-semibold" data-user="<?= (int) $t['user_id'] ?>" data-site="<?= (int) $t['site_id'] ?>">Edit site</button>
                    <?php endif; ?>
                    <button class="note-btn px-2.5 py-1 rounded-lg bg-white/10 text-gray-300 text-xs font-semibold" data-id="<?= (int) $t['id'] ?>">Note</button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($tasks)): ?><tr><td colspan="8" class="text-center text-gray-500 py-6">No tasks — paid checkouts create them automatically.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= \App\Academy\Tours::script('production', 'tour.production') ?>
<script>
document.querySelectorAll('.st-sel').forEach(function (s) {
    s.onchange = function () {
        if (!s.value) return;
        staffPost('production/status', { id: s.dataset.id, status: s.value }).then(function (r) {
            staffToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 700); else s.value = '';
        });
    };
});
document.querySelectorAll('.va-sel').forEach(function (s) {
    s.onchange = function () {
        staffPost('production/assign', { id: s.dataset.id, va_id: s.value }).then(function (r) {
            staffToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 700);
        });
    };
});
document.querySelectorAll('.note-btn').forEach(function (b) {
    b.onclick = function () {
        var body = prompt('Add a note (or prefix with ! to set missing assets):');
        if (body === null) return;
        if (body.charAt(0) === '!') {
            staffPost('production/missing', { id: b.dataset.id, missing_assets: body.slice(1).trim() }).then(function (r) {
                staffToast(r.message || '', r.success); if (r.success) setTimeout(function () { location.reload(); }, 700);
            });
        } else if (body.trim() !== '') {
            staffPost('production/note', { id: b.dataset.id, body: body }).then(function (r) {
                staffToast(r.message || '', r.success); if (r.success) setTimeout(function () { location.reload(); }, 700);
            });
        }
    };
});
document.querySelectorAll('.edit-site').forEach(function (b) {
    b.onclick = function () {
        staffPost('sites/enter', { user_id: b.dataset.user, site_id: b.dataset.site }).then(function (r) {
            if (r.success) location.href = r.redirect || '/staff/sites/edit';
            else staffToast(r.message || 'Cannot edit site', false);
        });
    };
});
</script>
