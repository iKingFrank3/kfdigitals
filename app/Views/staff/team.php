<?php /** /staff/team — admin-only staff management. Vars: $team,$customers,$assigns,$caps,$registry */ ?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-6">Team</h1>

    <div class="glass rounded-2xl p-5 mb-6">
        <h2 class="font-bold mb-3">Staff accounts</h2>
        <table class="std">
            <thead><tr><th>Name</th><th>Email</th><th>Username</th><th>Role</th><th>Status</th><th>Onboarding</th><th>Last login</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($team as $t): ?>
            <tr>
                <td class="font-semibold"><?= esc(trim($t['first_name'] . ' ' . $t['last_name']) ?: '—') ?></td>
                <td><?= esc($t['email']) ?></td>
                <td class="text-gray-500"><?= esc($t['username']) ?></td>
                <td><span class="badge <?= $t['role'] === 'admin' ? 'bg-brand-500/20 text-brand-300' : 'bg-amber-500/20 text-amber-300' ?>"><?= esc(strtoupper($t['role'])) ?></span></td>
                <td><span class="badge <?= $t['is_active'] ? 'bg-green-500/20 text-green-300' : 'bg-red-500/20 text-red-300' ?>"><?= $t['is_active'] ? 'ACTIVE' : 'INACTIVE' ?></span></td>
                <td>
                    <?php if ($t['role'] === 'va'):
                        $ob = $onboarding[(int) $t['id']] ?? ['status' => 'not_started', 'percent' => 0];
                        $obBadge = ['not_started' => 'bg-white/10 text-gray-400', 'in_progress' => 'bg-brand-500/20 text-brand-300',
                                    'awaiting_signoff' => 'bg-amber-500/20 text-amber-300', 'complete' => 'bg-green-500/20 text-green-300'];
                    ?>
                    <div class="flex items-center gap-2">
                        <span class="badge <?= $obBadge[$ob['status']] ?? 'bg-white/10' ?>"><?= esc(strtoupper(str_replace('_', ' ', $ob['status']))) ?></span>
                        <div class="w-14 h-1.5 rounded-full bg-white/10 overflow-hidden" title="<?= (int) $ob['percent'] ?>%"><div class="h-full gradient-accent" style="width:<?= (int) $ob['percent'] ?>%"></div></div>
                        <a href="/staff/academy/admin?va=<?= (int) $t['id'] ?>" class="text-brand-300 text-xs hover:underline" title="Academy detail">detail</a>
                    </div>
                    <?php else: ?>
                    <span class="text-xs text-gray-600">—</span>
                    <?php endif; ?>
                </td>
                <td class="text-gray-500 text-xs"><?= esc(substr((string) $t['last_login'], 0, 16) ?: 'never') ?></td>
                <td class="text-right whitespace-nowrap">
                    <?php if ($t['role'] === 'va'):
                        $obst = ($onboarding[(int) $t['id']]['status'] ?? 'not_started'); ?>
                    <button class="cap-toggle px-2.5 py-1 rounded-lg bg-brand-500/15 text-brand-300 text-xs font-semibold" data-id="<?= (int) $t['id'] ?>">Capabilities</button>
                    <?php if ($obst !== 'complete'): ?>
                    <button class="ob-act px-2.5 py-1 rounded-lg bg-green-500/15 text-green-300 text-xs font-semibold" data-va="<?= (int) $t['id'] ?>" data-act="signoff" title="Complete onboarding and grant working capabilities">Sign off</button>
                    <?php else: ?>
                    <button class="ob-act px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-300 text-xs font-semibold" data-va="<?= (int) $t['id'] ?>" data-act="require-onboarding" title="Send back through the Academy">Require onboarding</button>
                    <?php endif; ?>
                    <?php endif; ?>
                    <button class="tgl px-2.5 py-1 rounded-lg <?= $t['is_active'] ? 'bg-red-500/15 text-red-300' : 'bg-green-500/15 text-green-300' ?> text-xs font-semibold" data-id="<?= (int) $t['id'] ?>"><?= $t['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                    <button class="rst px-2.5 py-1 rounded-lg bg-white/10 text-gray-300 text-xs font-semibold" data-id="<?= (int) $t['id'] ?>">Reset pw</button>
                </td>
            </tr>
            <?php if ($t['role'] === 'va'):
                $mine = $caps[(int) $t['id']] ?? []; ?>
            <tr class="cap-row hidden" data-id="<?= (int) $t['id'] ?>">
                <td colspan="8" class="!py-3">
                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-1.5 text-xs">
                        <?php foreach ($registry as $key => $meta):
                            $p2 = (int) ($meta['phase'] ?? 1) === 2; ?>
                        <label class="flex items-start gap-2 px-2 py-1.5 rounded-lg bg-white/[.03] <?= $p2 ? 'border border-amber-500/20' : '' ?>" title="<?= esc($meta['description'] ?? '', 'attr') ?>">
                            <input type="checkbox" class="cap-cb mt-0.5" data-va="<?= (int) $t['id'] ?>" value="<?= esc($key, 'attr') ?>"
                                <?= in_array($key, $mine, true) ? 'checked' : '' ?>>
                            <span><?= esc($meta['label'] ?? $key) ?><?= $p2 ? ' <span class="text-amber-400/70">P2</span>' : '' ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <button class="cap-save mt-3 px-4 py-1.5 rounded-xl gradient-accent text-xs font-semibold" data-va="<?= (int) $t['id'] ?>">Save capabilities</button>
                </td>
            </tr>
            <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="grid lg:grid-cols-2 gap-4">
        <!-- Create VA -->
        <div class="glass rounded-2xl p-5">
            <h2 class="font-bold mb-3">Create VA account</h2>
            <div class="space-y-3 text-sm">
                <div class="grid grid-cols-2 gap-3">
                    <input id="vaFirst" placeholder="First name" class="!py-2">
                    <input id="vaLast" placeholder="Last name" class="!py-2">
                </div>
                <input id="vaEmail" type="email" placeholder="Email" class="!py-2">
                <div class="grid grid-cols-2 gap-3">
                    <input id="vaUser" placeholder="Username" class="!py-2">
                    <input id="vaPass" type="text" placeholder="Password (8+)" class="!py-2">
                </div>
                <button id="vaCreate" class="px-4 py-2 rounded-xl gradient-accent text-sm font-semibold w-full">Create VA</button>
                <div class="text-xs text-gray-500"><i class="fas fa-graduation-cap mr-1"></i>New VAs start in the Academy — working capabilities are granted at admin sign-off, not at creation.</div>
            </div>
        </div>
        <!-- Assign VA to customer -->
        <div class="glass rounded-2xl p-5">
            <h2 class="font-bold mb-3">VA assignments</h2>
            <div class="flex gap-2 mb-3">
                <select id="asVa" class="!py-2">
                    <?php foreach ($team as $t): if ($t['role'] !== 'va' || ! $t['is_active']) continue; ?>
                    <option value="<?= (int) $t['id'] ?>"><?= esc($t['email']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="asUser" class="!py-2">
                    <?php foreach ($customers as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= esc($c['email']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button id="asBtn" class="px-4 py-2 rounded-xl gradient-accent text-xs font-semibold whitespace-nowrap">Assign</button>
            </div>
            <?php foreach ($assigns as $a): ?>
            <div class="flex justify-between items-center text-sm py-1.5 border-b border-white/5 last:border-0">
                <span><span class="text-amber-300"><?= esc($a['va_email']) ?></span> <span class="text-gray-500">→</span> <?= esc($a['user_email']) ?></span>
                <button class="un px-2 py-1 rounded bg-red-500/15 text-red-300 text-xs" data-va="<?= (int) $a['va_id'] ?>" data-user="<?= (int) $a['user_id'] ?>">Remove</button>
            </div>
            <?php endforeach; ?>
            <?php if (empty($assigns)): ?><div class="text-sm text-gray-500">No assignments yet.</div><?php endif; ?>
        </div>
    </div>
</div>
<script>
document.getElementById('vaCreate').onclick = function () {
    staffPost('team/create', {
        first_name: vaFirst.value, last_name: vaLast.value,
        email: vaEmail.value, username: vaUser.value, password: vaPass.value
    }).then(function (r) { staffToast(r.message || '', r.success); if (r.success) setTimeout(function () { location.reload(); }, 900); });
};
document.querySelectorAll('.tgl').forEach(function (b) {
    b.onclick = function () { staffPost('team/toggle', { id: b.dataset.id }).then(function (r) { staffToast(r.message || '', r.success); if (r.success) setTimeout(function () { location.reload(); }, 700); }); };
});
document.querySelectorAll('.rst').forEach(function (b) {
    b.onclick = function () {
        var p = prompt('New password (8+ chars):');
        if (!p) return;
        staffPost('team/reset-password', { id: b.dataset.id, password: p }).then(function (r) { staffToast(r.message || '', r.success); });
    };
});
document.getElementById('asBtn').onclick = function () {
    staffPost('team/assign', { va_id: asVa.value, user_id: asUser.value, action: 'assign' }).then(function (r) { staffToast(r.message || '', r.success); if (r.success) setTimeout(function () { location.reload(); }, 900); });
};
document.querySelectorAll('.un').forEach(function (b) {
    b.onclick = function () { staffPost('team/assign', { va_id: b.dataset.va, user_id: b.dataset.user, action: 'unassign' }).then(function (r) { staffToast(r.message || '', r.success); if (r.success) setTimeout(function () { location.reload(); }, 700); }); };
});
document.querySelectorAll('.ob-act').forEach(function (b) {
    b.onclick = function () {
        var label = { signoff: 'Sign off this VA and grant working capabilities?', 'require-onboarding': 'Send this VA back through onboarding?' }[b.dataset.act];
        if (!confirm(label)) return;
        staffPost('academy/' + b.dataset.act, { user_id: b.dataset.va }).then(function (r) {
            staffToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 900);
        });
    };
});
document.querySelectorAll('.cap-toggle').forEach(function (b) {
    b.onclick = function () {
        var row = document.querySelector('.cap-row[data-id="' + b.dataset.id + '"]');
        if (row) row.classList.toggle('hidden');
    };
});
document.querySelectorAll('.cap-save').forEach(function (b) {
    b.onclick = function () {
        var va = b.dataset.va;
        var caps = Array.prototype.map.call(
            document.querySelectorAll('.cap-cb[data-va="' + va + '"]:checked'),
            function (cb) { return cb.value; }
        );
        staffPost('team/capabilities', { va_id: va, capabilities: caps.join(',') }).then(function (r) {
            staffToast(r.message || '', r.success);
        });
    };
});
</script>
