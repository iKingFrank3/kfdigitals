<?php
/** /staff/reports/daily — admin daily-report review.
 *  Vars: $reports,$missing,$fields,$date,$vaId,$vas */
$label = array_column($fields, 'label', 'key');
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-bold">Daily reports</h1>
        <form method="get" class="flex items-center gap-2">
            <input type="date" name="date" value="<?= esc($date, 'attr') ?>" class="!w-auto !py-1.5 text-sm" onchange="this.form.submit()">
            <select name="va" class="!w-auto !py-1.5 text-sm" onchange="this.form.submit()">
                <option value="0">All VAs</option>
                <?php foreach ($vas as $v): ?>
                <option value="<?= (int) $v['id'] ?>" <?= $vaId === (int) $v['id'] ? 'selected' : '' ?>><?= esc($v['email']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if (! empty($missing)): ?>
    <div class="glass rounded-2xl p-4 mb-5 border border-amber-500/30">
        <span class="badge bg-amber-500/20 text-amber-300 mr-2">MISSING <?= esc($date) ?></span>
        <?php foreach ($missing as $m): ?>
        <span class="text-sm text-gray-300 mr-3"><i class="fas fa-user-clock text-amber-300/60 mr-1"></i><?= esc(trim($m['first_name'] . ' ' . $m['last_name']) ?: $m['email']) ?></span>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="space-y-4">
        <?php foreach ($reports as $r):
            $m  = json_decode((string) $r['metrics'], true) ?: [];
            $t3 = json_decode((string) $r['tomorrow'], true) ?: [];
            $rid = (int) $r['id'];
        ?>
        <div class="glass rounded-2xl p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <b><?= esc(trim($r['first_name'] . ' ' . $r['last_name']) ?: $r['email']) ?></b>
                    <span class="text-xs text-gray-500 ml-2"><?= esc($r['report_date']) ?> · <?= esc(number_format((float) $r['hours'], 1)) ?>h · submitted <?= esc(substr((string) $r['submitted_at'], 11, 5)) ?></span>
                </div>
                <span class="badge <?= $r['reviewed_at'] ? 'bg-green-500/20 text-green-300' : 'bg-white/10 text-gray-500' ?>">
                    <?= $r['reviewed_at'] ? 'REVIEWED' : 'UNREVIEWED' ?>
                </span>
            </div>
            <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-6 gap-2 text-xs mb-3">
                <?php foreach ($fields as $f):
                    $v = $m[$f['key']] ?? null;
                    if ($v === null || $v === '' || $v === 0 || $v === '0') continue; ?>
                <div class="bg-white/[.03] rounded-lg px-2 py-1.5">
                    <div class="text-gray-600 text-[10px]"><?= esc($f['label']) ?></div>
                    <div class="font-semibold"><?= esc((string) $v) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (! empty($r['blockers'])): ?><div class="text-sm mb-1"><span class="text-amber-300 text-xs font-bold uppercase">Blockers:</span> <?= esc($r['blockers']) ?></div><?php endif; ?>
            <?php if (! empty($r['learning'])): ?><div class="text-sm mb-1"><span class="text-brand-300 text-xs font-bold uppercase">Learning:</span> <?= esc($r['learning']) ?></div><?php endif; ?>
            <?php if (! empty($t3)): ?><div class="text-sm mb-1"><span class="text-gray-500 text-xs font-bold uppercase">Tomorrow:</span> <?= esc(implode(' · ', $t3)) ?></div><?php endif; ?>
            <div class="flex gap-2 mt-3">
                <input class="rep-note !py-1.5 !px-2 text-xs flex-1" placeholder="Admin note…" value="<?= esc((string) ($r['admin_note'] ?? ''), 'attr') ?>">
                <button class="rep-review px-3 py-1.5 rounded-lg <?= $r['reviewed_at'] ? 'bg-white/10 text-gray-300' : 'bg-green-500/20 text-green-300' ?> text-xs font-semibold"
                        data-id="<?= $rid ?>" data-reviewed="<?= $r['reviewed_at'] ? 0 : 1 ?>">
                    <?= $r['reviewed_at'] ? 'Unmark' : 'Mark reviewed' ?>
                </button>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($reports)): ?>
        <div class="glass rounded-2xl p-8 text-center text-gray-500 text-sm">No reports submitted for <?= esc($date) ?>.</div>
        <?php endif; ?>
    </div>
</div>
<script>
document.querySelectorAll('.rep-review').forEach(function (b) {
    b.onclick = function () {
        var note = b.parentElement.querySelector('.rep-note').value;
        staffPost('reports/daily/review', { id: b.dataset.id, reviewed: b.dataset.reviewed, admin_note: note }).then(function (r) {
            staffToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 800);
        });
    };
});
</script>
