<?php /** /staff/services — DFY brief queue. Vars: $purchases */
$badge = ['purchased' => 'bg-white/10 text-gray-300', 'requested' => 'bg-amber-500/20 text-amber-300', 'in_progress' => 'bg-brand-500/20 text-brand-300', 'done' => 'bg-green-500/20 text-green-300',
          'new' => 'bg-amber-500/20 text-amber-300', 'contacted' => 'bg-brand-500/20 text-brand-300', 'delivered' => 'bg-green-500/20 text-green-300', 'canceled' => 'bg-white/10 text-gray-500',
          'paid_deposit' => 'bg-brand-500/20 text-brand-300', 'paid_full' => 'bg-brand-500/20 text-brand-300'];
$nextSp = ['requested' => 'in_progress', 'in_progress' => 'done'];
$nextCr = ['new' => 'contacted', 'contacted' => 'in_progress', 'in_progress' => 'delivered'];
$label = ['in_progress' => 'Start work', 'done' => 'Mark done', 'contacted' => 'Mark contacted', 'delivered' => 'Mark delivered'];
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-6">DFY service briefs</h1>
    <div class="space-y-4" data-tour="svc-table">
        <?php foreach ($purchases as $p):
            $st = (string) ($p['status'] ?? 'purchased'); $in = $p['intake'] ?? null;
            $isCr = ($p['rk'] ?? 'sp') === 'cr';
            $next = $isCr ? $nextCr : $nextSp;
            $isSeo = ! $isCr && ($p['slug'] ?? '') === 'dfy-seo';
            $seoDone = $isSeo && \App\Services\DfySeo::complete($p['fulfillment'] ?? []); ?>
        <div class="glass rounded-2xl p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="font-bold"><?= esc($p['slug']) ?> <span class="text-gray-500 font-normal">· <?= esc($p['kind']) ?> · <?= $isCr ? 'quote ' : '' ?>$<?= number_format(((int) $p['amount_cents']) / 100, 0) ?></span></div>
                    <div class="text-sm text-gray-400 mt-0.5"><?= esc(trim($p['first_name'] . ' ' . $p['last_name']) ?: $p['username']) ?> — <a href="/staff/customers/<?= (int) $p['user_id'] ?>" class="text-brand-300 hover:underline"><?= esc($p['email']) ?></a></div>
                    <div class="text-xs text-gray-600 mt-0.5">Purchased <?= esc(substr((string) $p['created_at'], 0, 10)) ?><?= !empty($p['intake_at']) ? ' · brief ' . esc(substr((string) $p['intake_at'], 0, 10)) : '' ?></div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="badge <?= $badge[$st] ?? $badge['purchased'] ?>"><?= esc(strtoupper(str_replace('_', ' ', $st))) ?></span>
                    <?php if (isset($next[$st])): ?>
                    <?php $blocked = $isSeo && $next[$st] === 'done' && ! $seoDone; ?>
                    <button class="adv px-3 py-1.5 rounded-lg gradient-accent text-xs font-semibold<?= $blocked ? ' opacity-40 cursor-not-allowed' : '' ?>" data-id="<?= (int) $p['id'] ?>" data-rk="<?= $isCr ? 'cr' : 'sp' ?>" data-to="<?= $next[$st] ?>"<?= $blocked ? ' disabled title="Tick every SEO deliverable first"' : '' ?>><?= $label[$next[$st]] ?? 'Advance' ?></button>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($in): ?>
            <div class="mt-3 pt-3 border-t border-white/5 text-sm">
                <?php foreach (($in['fields'] ?? []) as $k => $v): ?>
                <div class="flex gap-2 py-0.5"><span class="text-gray-500 w-24 shrink-0"><?= esc(ucfirst($k)) ?>:</span><span class="text-gray-300"><?= esc((string) $v) ?></span></div>
                <?php endforeach; ?>
                <?php if (trim((string) ($in['notes'] ?? '')) !== ''): ?>
                <div class="mt-1.5 text-gray-400"><span class="text-gray-500">Notes:</span> <?= esc((string) $in['notes']) ?></div>
                <?php endif; ?>
            </div>
            <?php elseif ($st === 'purchased'): ?>
            <div class="mt-2 text-xs text-gray-600">No brief submitted yet.</div>
            <?php endif; ?>
            <?php if ($isSeo): ?>
            <div class="mt-3 pt-3 border-t border-white/5">
                <div class="text-xs font-bold text-gray-400 mb-1.5">SEO deliverables — all required before done<?= $seoDone ? ' <span class="text-green-400 font-normal">✓ complete</span>' : '' ?></div>
                <div class="grid sm:grid-cols-2 gap-x-6">
                    <?php foreach (\App\Services\DfySeo::ITEMS as $fk => $fl): ?>
                    <label class="flex items-start gap-2 py-1 text-xs text-gray-300 cursor-pointer">
                        <input type="checkbox" class="ffchk mt-0.5" data-id="<?= (int) $p['id'] ?>" data-item="<?= esc($fk) ?>"<?= ! empty(($p['fulfillment'] ?? [])[$fk]) ? ' checked' : '' ?><?= $st === 'done' ? ' disabled' : '' ?>>
                        <span><?= esc($fl) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if (empty($purchases)): ?><div class="glass rounded-2xl p-8 text-center text-gray-500">No service purchases yet.</div><?php endif; ?>
    </div>
</div>
<?= \App\Academy\Tours::script('services', 'tour.services') ?>
<script>
document.querySelectorAll('.adv').forEach(function (b) {
    b.onclick = function () {
        staffPost('services/status', { id: b.dataset.id, status: b.dataset.to, rk: b.dataset.rk || 'sp' }).then(function (r) {
            staffToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 800);
        });
    };
});
// dfy-seo fulfillment checklist — persists per checkbox.
document.querySelectorAll('.ffchk').forEach(function (c) {
    c.onchange = function () {
        staffPost('services/fulfillment', { id: c.dataset.id, item: c.dataset.item, checked: c.checked ? '1' : '0' }).then(function (r) {
            if (!r.success) { c.checked = !c.checked; staffToast(r.message || 'Save failed', false); return; }
            staffToast(r.complete ? 'Checklist complete — ready to mark done' : 'Saved', true);
            if (r.complete) setTimeout(function () { location.reload(); }, 700);
        });
    };
});
</script>
