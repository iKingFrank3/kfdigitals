<?php /** /staff/domains — domain_requests queue. Vars: $requests, $status */
$badge = ['pending' => 'bg-amber-500/20 text-amber-300', 'done' => 'bg-green-500/20 text-green-300', 'failed' => 'bg-red-500/20 text-red-300'];
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl font-bold">Domain requests</h1>
        <div class="flex items-center gap-2">
            <a href="/staff/domains" class="px-3 py-1.5 rounded-lg text-xs font-semibold <?= $status === '' ? 'bg-brand-500/20 text-brand-300' : 'bg-white/5 text-gray-400' ?>">All</a>
            <?php foreach (['pending', 'done', 'failed'] as $s): ?>
            <a href="/staff/domains?status=<?= $s ?>" class="px-3 py-1.5 rounded-lg text-xs font-semibold <?= $status === $s ? 'bg-brand-500/20 text-brand-300' : 'bg-white/5 text-gray-400' ?>"><?= ucfirst($s) ?></a>
            <?php endforeach; ?>
            <button id="runBtn" data-tour="dom-run" class="px-4 py-2 rounded-xl gradient-accent text-xs font-semibold"><i class="fas fa-play mr-1"></i>Process queue</button>
        </div>
    </div>
    <div class="glass rounded-2xl p-5" data-tour="dom-table">
        <table class="std">
            <thead><tr><th>#</th><th>Host</th><th>Kind</th><th>Action</th><th>Customer</th><th>Status</th><th>Detail</th><th>Requested</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($requests as $r): ?>
            <tr>
                <td class="text-gray-500">#<?= (int) $r['id'] ?></td>
                <td class="font-semibold"><?= esc($r['host']) ?></td>
                <td><?= esc($r['kind']) ?></td>
                <td><?= esc($r['action']) ?></td>
                <td><span class="text-gray-300"><?= esc($r['username'] ?? '—') ?></span><div class="text-xs text-gray-600"><?= esc($r['email'] ?? '') ?></div></td>
                <td><span class="badge <?= $badge[$r['status']] ?? '' ?>"><?= esc(strtoupper($r['status'])) ?></span></td>
                <td class="text-xs text-gray-500 max-w-48 truncate" title="<?= esc($r['detail'] ?? '', 'attr') ?>"><?= esc($r['detail'] ?? '—') ?></td>
                <td class="text-gray-500 text-xs"><?= esc(substr((string) $r['created_at'], 0, 16)) ?></td>
                <td class="text-right whitespace-nowrap">
                    <?php if ($r['status'] !== 'done'): ?>
                    <button class="res px-2.5 py-1 rounded-lg bg-green-500/15 text-green-300 text-xs font-semibold" data-id="<?= (int) $r['id'] ?>" data-res="done">Done</button>
                    <?php endif; ?>
                    <?php if ($r['status'] === 'pending'): ?>
                    <button class="res px-2.5 py-1 rounded-lg bg-red-500/15 text-red-300 text-xs font-semibold" data-id="<?= (int) $r['id'] ?>" data-res="failed">Fail</button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($requests)): ?><tr><td colspan="9" class="text-center text-gray-500 py-6">No requests</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= \App\Academy\Tours::script('domains', 'tour.domains') ?>
<script>
document.getElementById('runBtn').onclick = function () {
    staffPost('domains/run', {}).then(function (r) {
        staffToast(r.message || '', r.success);
        if (r.success) setTimeout(function () { location.reload(); }, 1000);
    });
};
document.querySelectorAll('.res').forEach(function (b) {
    b.onclick = function () {
        var detail = b.dataset.res === 'failed' ? prompt('Failure reason (optional):') : '';
        if (b.dataset.res === 'failed' && detail === null) return;
        staffPost('domains/resolve', { id: b.dataset.id, result: b.dataset.res, detail: detail || '' }).then(function (r) {
            staffToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 800);
        });
    };
});
</script>
