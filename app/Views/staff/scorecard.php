<?php
/** /staff/scorecard — §37 weekly scorecard.
 *  Vars: $card,$targets,$formulas,$prompts,$vaId,$vas,$isAdmin,$review,
 *        $prevWeek,$nextWeek,$isCurrent */
$a    = $card['actuals'];
$r    = $card['rates'];
$fmt  = static fn ($v, $suffix = '%') => $v === null ? '<span class="text-gray-600">—</span>' : esc((string) $v) . $suffix;
$weekLabel = date('M j', strtotime($card['week_start'])) . ' – ' . date('M j', strtotime($card['week_end']));
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">Weekly scorecard</h1>
            <div class="text-sm text-gray-500 mt-1">Week of <?= esc($weekLabel) ?><?= $card['small_sample'] ? ' · <span class="badge bg-amber-500/20 text-amber-300">SMALL SAMPLE (n&lt;10)</span>' : '' ?></div>
        </div>
        <div class="flex items-center gap-2">
            <a href="/staff/scorecard?week=<?= esc($prevWeek) ?>&va=<?= (int) $vaId ?>" class="px-3 py-1.5 rounded-lg bg-white/5 text-xs text-gray-400">← Prev</a>
            <?php if (! $isCurrent): ?>
            <a href="/staff/scorecard?va=<?= (int) $vaId ?>" class="px-3 py-1.5 rounded-lg bg-brand-500/15 text-brand-300 text-xs font-semibold">This week</a>
            <?php endif; ?>
            <a href="/staff/scorecard?week=<?= esc($nextWeek) ?>&va=<?= (int) $vaId ?>" class="px-3 py-1.5 rounded-lg bg-white/5 text-xs text-gray-400">Next →</a>
            <?php if ($isAdmin && $vas): ?>
            <form method="get" class="inline">
                <input type="hidden" name="week" value="<?= esc($card['week_start']) ?>">
                <select name="va" onchange="this.form.submit()" class="!w-auto !py-1.5 text-xs">
                    <?php foreach ($vas as $v): ?>
                    <option value="<?= (int) $v['id'] ?>" <?= (int) $v['id'] === $vaId ? 'selected' : '' ?>><?= esc($v['email']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Targets vs actuals -->
    <div class="glass rounded-2xl p-5 mb-6" data-tour="score-targets">
        <h2 class="font-bold mb-3 text-sm">Targets vs actual — experiments, not benchmarks</h2>
        <table class="std">
            <thead><tr><th>Metric</th><th>Weekly target</th><th>Actual</th><th>Status</th></tr></thead>
            <tbody>
            <?php
            $actualMap = [
                'researched'     => $a['researched'],
                'first_contacts' => $a['first_contacts'],
                'conversations'  => $a['qualified_convos'],
                'previews'       => $a['previews_sent'],
                'paid'           => $a['paid_customers'],
            ];
            foreach ($targets as $key => $t):
                $act = $actualMap[$key] ?? 0;
                $hit = $act >= $t['min'];
            ?>
            <tr>
                <td><?= esc($t['label']) ?></td>
                <td class="text-gray-500"><?= $t['min'] ?><?= $t['max'] !== null ? '–' . $t['max'] : '+' ?></td>
                <td class="font-bold"><?= (int) $act ?></td>
                <td><span class="badge <?= $hit ? 'bg-green-500/15 text-green-300' : 'bg-white/10 text-gray-500' ?>"><?= $hit ? 'ON TRACK' : 'BELOW' ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Formula rates -->
    <div class="glass rounded-2xl p-5 mb-6" data-tour="score-formulas">
        <h2 class="font-bold mb-3 text-sm">§37 formulas — unique prospects as denominators</h2>
        <table class="std">
            <thead><tr><th>Metric</th><th>Formula</th><th>Value</th></tr></thead>
            <tbody>
            <tr><td>Unique contacted / responding / qualified</td><td class="text-gray-500 text-xs">from CRM interactions + stages</td><td><?= (int) $a['unique_contacted'] ?> / <?= (int) $a['unique_responding'] ?> / <?= (int) $a['qualified_convos'] ?></td></tr>
            <?php foreach ($formulas as $f): ?>
            <tr>
                <td><?= esc($f['label']) ?></td>
                <td class="text-gray-500 text-xs"><?= esc($f['formula']) ?></td>
                <td class="font-bold"><?= $f['key'] === 'revenue_per_hour' ? ($r[$f['key']] === null ? '<span class="text-gray-600">—</span>' : '$' . esc((string) $r[$f['key']])) : $fmt($r[$f['key']] ?? null) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr><td>VA hours reported</td><td class="text-gray-500 text-xs">sum of daily reports</td><td><?= esc(number_format($a['va_hours'], 1)) ?>h</td></tr>
            </tbody>
        </table>
        <?php if ($card['small_sample']): ?>
        <div class="mt-3 text-xs text-amber-300"><i class="fas fa-triangle-exclamation mr-1"></i>Under 10 unique contacts this week — treat every rate as directional, not a trend.</div>
        <?php endif; ?>
    </div>

    <?php if ($isAdmin): ?>
    <!-- Friday review -->
    <div class="glass rounded-2xl p-5">
        <h2 class="font-bold mb-2 text-sm">Friday review <span class="text-xs font-normal text-gray-500">· saved per VA per week</span></h2>
        <ul class="text-xs text-gray-500 mb-3 space-y-0.5">
            <?php foreach ($prompts as $pr): ?><li>· <?= esc($pr) ?></li><?php endforeach; ?>
        </ul>
        <textarea id="reviewNotes" rows="4" class="text-sm" placeholder="Answers to the prompts above…"><?= esc((string) ($review['notes'] ?? '')) ?></textarea>
        <button id="reviewSave" class="mt-3 px-4 py-2 rounded-xl gradient-accent text-xs font-semibold">Save review</button>
    </div>
    <script>
    document.getElementById('reviewSave').onclick = function () {
        staffPost('scorecard/review', {
            user_id: <?= (int) $vaId ?>,
            week_start: <?= json_encode($card['week_start']) ?>,
            notes: document.getElementById('reviewNotes').value
        }).then(function (r) { staffToast(r.message || '', r.success); });
    };
    </script>
    <?php endif; ?>
</div>
<?= \App\Academy\Tours::script('scorecard') ?>
