<?php
/** /staff/academy/admin — per-VA detail + founder checklist.
 *  Vars: $vas,$vaId,$detail,$modules,$founderItems,$founderDone */
$statusBadge = [
    'not_started'      => 'bg-white/10 text-gray-400',
    'in_progress'      => 'bg-brand-500/20 text-brand-300',
    'awaiting_signoff' => 'bg-amber-500/20 text-amber-300',
    'complete'         => 'bg-green-500/20 text-green-300',
];
$sel = $vaId > 0 ? ($vas[$vaId] ?? null) : null;
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-6">Academy — admin</h1>

    <div class="glass rounded-2xl p-5 mb-6">
        <h2 class="font-bold mb-3">VA onboarding</h2>
        <table class="std">
            <thead><tr><th>VA</th><th>Status</th><th>Progress</th><th>Best scores</th><th>Signed off</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($vas as $id => $va):
                $st  = $va['onboarding']['status'] ?? 'not_started';
                $pr  = $va['progress'];
            ?>
            <tr>
                <td>
                    <a href="/staff/academy/admin?va=<?= (int) $id ?>" class="text-brand-300 hover:underline font-semibold"><?= esc(trim($va['first_name'] . ' ' . $va['last_name']) ?: $va['email']) ?></a>
                    <div class="text-xs text-gray-600"><?= esc($va['email']) ?></div>
                </td>
                <td><span class="badge <?= $statusBadge[$st] ?? 'bg-white/10' ?>"><?= esc(strtoupper(str_replace('_', ' ', $st))) ?></span></td>
                <td>
                    <div class="w-28 h-2 rounded-full bg-white/10 overflow-hidden"><div class="h-full gradient-accent" style="width:<?= (int) $pr['percent'] ?>%"></div></div>
                    <div class="text-xs text-gray-500 mt-1"><?= (int) $pr['percent'] ?>%</div>
                </td>
                <td class="text-xs text-gray-500">
                    <?php foreach ($pr['modules'] as $mk => $ms): if ($ms['best_score'] === null) continue; ?>
                    <span class="badge <?= $ms['quiz_passed'] ? 'bg-green-500/15 text-green-300' : 'bg-amber-500/15 text-amber-300' ?> mr-1"><?= (int) $ms['best_score'] ?>%</span>
                    <?php endforeach; ?>
                </td>
                <td class="text-xs text-gray-500"><?= esc(substr((string) ($va['onboarding']['signed_off_at'] ?? ''), 0, 10) ?: '—') ?></td>
                <td class="text-right whitespace-nowrap">
                    <?php if ($st !== 'complete'): ?>
                    <button class="ob-act px-2.5 py-1 rounded-lg bg-green-500/15 text-green-300 text-xs font-semibold" data-va="<?= (int) $id ?>" data-act="signoff">Sign off</button>
                    <?php else: ?>
                    <button class="ob-act px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-300 text-xs font-semibold" data-va="<?= (int) $id ?>" data-act="require-onboarding">Require onboarding</button>
                    <?php endif; ?>
                    <button class="ob-act px-2.5 py-1 rounded-lg bg-red-500/15 text-red-300 text-xs font-semibold" data-va="<?= (int) $id ?>" data-act="reset">Reset</button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($sel && $detail): ?>
    <div class="glass rounded-2xl p-5 mb-6">
        <h2 class="font-bold mb-3"><?= esc($sel['email']) ?> — detail</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Lessons</h3>
                <?php foreach ($modules as $m): ?>
                <div class="mb-3">
                    <div class="text-sm font-semibold"><?= esc($m['title']) ?></div>
                    <?php foreach ($m['lessons'] as $l): ?>
                    <div class="text-xs py-0.5 <?= isset($detail['progress']['lessons'][$l['key']]) ? 'text-green-300' : 'text-gray-600' ?>">
                        <i class="fas <?= isset($detail['progress']['lessons'][$l['key']]) ? 'fa-circle-check' : 'fa-circle' ?> mr-1"></i><?= esc($l['title']) ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Quiz attempts (<?= count($detail['attempts']) ?>)</h3>
                <div class="space-y-2 max-h-96 overflow-y-auto">
                <?php foreach ($detail['attempts'] as $a):
                    $answers = json_decode((string) $a['answers'], true) ?: [];
                    $mod = \App\Academy\Modules::find($a['module_key']);
                ?>
                    <div class="bg-white/[.03] rounded-lg p-3 text-xs">
                        <div class="flex justify-between">
                            <b><?= esc($mod['title'] ?? $a['module_key']) ?></b>
                            <span class="badge <?= $a['passed'] ? 'bg-green-500/15 text-green-300' : 'bg-red-500/15 text-red-300' ?>"><?= (int) $a['score'] ?>% <?= $a['passed'] ? 'PASS' : 'FAIL' ?></span>
                        </div>
                        <div class="text-gray-600 mt-0.5"><?= esc(substr((string) $a['created_at'], 0, 16)) ?></div>
                        <?php if ($mod): foreach ($mod['quiz'] as $qi => $q):
                            $picked = $answers[$qi] ?? null;
                            $right  = $picked !== null && (int) $picked === (int) $q['correct'];
                        ?>
                        <div class="mt-1 <?= $right ? 'text-green-300' : 'text-red-300' ?>">
                            Q<?= $qi + 1 ?>: <?= esc(mb_strimwidth($q['q'], 0, 60, '…')) ?>
                            — answered "<?= esc($picked !== null ? ($q['options'][$picked] ?? '?') : '—') ?>"
                            <?= $right ? '' : ' (correct: "' . esc($q['options'][$q['correct']]) . '")' ?>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($detail['attempts'])): ?><div class="text-sm text-gray-500">No quiz attempts yet.</div><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="glass rounded-2xl p-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-bold">Founder setup checklist</h2>
            <span class="text-xs text-gray-500">§42 — shared across admins</span>
        </div>
        <div class="grid md:grid-cols-2 gap-1.5">
        <?php foreach ($founderItems as $i => $item): ?>
            <label class="flex items-start gap-2 px-3 py-2 rounded-lg bg-white/[.03] text-sm cursor-pointer">
                <input type="checkbox" class="fc-cb mt-1" value="<?= $i ?>" <?= in_array($i, $founderDone, true) ? 'checked' : '' ?>>
                <span class="<?= in_array($i, $founderDone, true) ? 'text-gray-500 line-through' : '' ?>"><?= esc($item) ?></span>
            </label>
        <?php endforeach; ?>
        </div>
        <button id="fcSave" class="mt-4 px-4 py-2 rounded-xl gradient-accent text-xs font-semibold">Save checklist</button>
    </div>
</div>
<script>
document.querySelectorAll('.ob-act').forEach(function (b) {
    b.onclick = function () {
        var label = { signoff: 'Sign off this VA and grant working capabilities?', 'require-onboarding': 'Send this VA back through onboarding?', reset: 'Wipe ALL progress for this VA?' }[b.dataset.act];
        if (!confirm(label)) return;
        staffPost('academy/' + b.dataset.act, { user_id: b.dataset.va }).then(function (r) {
            staffToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 900);
        });
    };
});
document.getElementById('fcSave').onclick = function () {
    var items = Array.prototype.map.call(document.querySelectorAll('.fc-cb:checked'), function (c) { return c.value; });
    staffPost('academy/founder-checklist', { items: items }).then(function (r) { staffToast(r.message || '', r.success); });
};
</script>
