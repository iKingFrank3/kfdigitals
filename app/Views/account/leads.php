<?php /** /account/leads. Vars: $leads, $statuses, $counts */
$badge = ['new' => 'bg-brand-500/20 text-brand-300', 'contacted' => 'bg-amber-500/20 text-amber-300', 'won' => 'bg-green-500/20 text-green-300', 'lost' => 'bg-gray-500/20 text-gray-400'];
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">Leads</h1>
            <p class="text-sm text-gray-400 mt-1"><?= (int) ($counts['new'] ?? 0) ?> new · <?= array_sum($counts ?? []) ?> total — every form submission from your site lands here.</p>
        </div>
    </div>

    <?php if (empty($leads)): ?>
    <div class="glass rounded-2xl p-10 text-center">
        <i class="fas fa-inbox text-3xl text-gray-600 mb-3"></i>
        <p class="text-gray-400 text-sm">No leads yet — they'll appear when someone submits your site's form.</p>
    </div>
    <?php else: ?>
    <div class="space-y-3">
        <?php foreach ($leads as $l):
            $st = (string) ($l['lead_status'] ?? 'new'); ?>
        <div class="glass rounded-2xl p-5" data-lead="<?= (int) $l['id'] ?>">
            <div class="flex flex-wrap items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center font-bold shrink-0"><?= esc(strtoupper(mb_substr($l['visitor_name'] ?? '?', 0, 1))) ?></div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-semibold"><?= esc($l['visitor_name'] ?? '') ?></span>
                        <span class="lead-badge px-2 py-0.5 rounded-full text-[10px] font-bold <?= $badge[$st] ?? $badge['new'] ?>"><?= esc(strtoupper($st)) ?></span>
                        <span class="text-xs text-gray-500"><?= esc(substr((string) $l['created_at'], 0, 16)) ?></span>
                    </div>
                    <div class="text-xs text-gray-400 mt-1">
                        <a class="hover:text-white" href="mailto:<?= esc($l['visitor_email'] ?? '', 'attr') ?>"><?= esc($l['visitor_email'] ?? '') ?></a>
                        <?php if (!empty($l['visitor_phone'])): ?> · <a class="hover:text-white" href="tel:<?= esc($l['visitor_phone'], 'attr') ?>"><?= esc($l['visitor_phone']) ?></a><?php endif; ?>
                        <?php if (!empty($l['service_type'])): ?> · <?= esc($l['service_type']) ?><?php endif; ?>
                        <?php if (!empty($l['preferred_date'])): ?> · wants <?= esc($l['preferred_date']) ?> <?= esc($l['preferred_time'] ?? '') ?><?php endif; ?>
                    </div>
                    <?php if (!empty($l['notes'])): ?><p class="text-sm text-gray-300 mt-2 leading-relaxed"><?= esc($l['notes']) ?></p><?php endif; ?>
                </div>
                <select class="lead-status w-auto !bg-white/5 !border-white/10 !rounded-lg !px-3 !py-1.5 !text-xs">
                    <?php foreach ($statuses as $s): ?>
                    <option value="<?= esc($s) ?>" <?= $s === $st ? 'selected' : '' ?>><?= esc(ucfirst($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mt-3 pt-3 border-t border-white/5">
                <textarea class="lead-notes !text-xs !py-2" rows="1" placeholder="Add a note…"><?= esc($l['lead_notes'] ?? '') ?></textarea>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<script>
document.querySelectorAll('[data-lead]').forEach(function (card) {
    var id = card.getAttribute('data-lead');
    card.querySelector('.lead-status').addEventListener('change', function (e) {
        acctPost('leads/status', { id: id, status: e.target.value }).then(function (r) {
            acctToast(r.success ? 'Status updated' : (r.message || 'Failed'), r.success);
            if (r.success) location.reload();
        });
    });
    var note = card.querySelector('.lead-notes'), t = null;
    note.addEventListener('input', function () {
        clearTimeout(t);
        t = setTimeout(function () {
            acctPost('leads/notes', { id: id, notes: note.value });
        }, 700);
    });
});
</script>
