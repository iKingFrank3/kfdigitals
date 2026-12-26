<?php
/**
 * /staff/growth/markets/{id}/brief — the internal opportunity brief.
 * INTERNAL ONLY: includes reviewer rationale, confidence internals, and
 * pipeline history. The sanitized share report is the external counterpart.
 * Vars: $market,$score,$rationale,$evidence,$keywords,$events,$providerCount,$verdict
 */
$critLabels = [
    'demand' => 'Demand', 'supply' => 'Supply shortage', 'unmet_need' => 'Unmet need',
    'economics' => 'Economics', 'partner_fit' => 'Partner feasibility', 'growth' => 'Growth',
];
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
    <div class="mb-1 text-xs"><a href="/staff/growth/markets/<?= (int) $market['id'] ?>" class="text-gray-500 hover:text-gray-300">← Market detail</a></div>
    <h1 class="text-2xl font-bold">Opportunity brief</h1>
    <div class="text-sm text-gray-400 mb-6"><?= esc($market['service_name'] ?? $market['service_key']) ?> — <?= esc($market['geo_name'] ?? $market['geo_key']) ?></div>

    <!-- Verdict summary -->
    <div class="rounded-2xl border border-white/10 bg-white/5 p-5 mb-5">
        <h2 class="text-sm font-semibold mb-3">Assessment summary</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-center">
            <div>
                <div class="text-2xl font-bold"><?= $score ? esc(number_format((float) $score['lower_score'], 0)) . '–' . esc(number_format((float) $score['upper_score'], 0)) : '—' ?></div>
                <div class="text-xs text-gray-500">score range</div>
            </div>
            <div>
                <div class="text-2xl font-bold"><?= $score ? esc(number_format((float) $score['evidence_coverage'] * 100, 0)) . '%' : '—' ?></div>
                <div class="text-xs text-gray-500">evidence coverage</div>
            </div>
            <div>
                <div class="text-2xl font-bold"><?= count($evidence) ?></div>
                <div class="text-xs text-gray-500">evidence rows</div>
            </div>
            <div>
                <div class="text-2xl font-bold"><?= (int) $providerCount ?></div>
                <div class="text-xs text-gray-500">active providers</div>
            </div>
        </div>
        <div class="mt-4 text-xs <?= $verdict['ok'] ? 'text-green-300' : 'text-amber-300' ?>">
            <?= $verdict['ok'] ? 'Evidence requirements for approval are met.' : 'Approval blockers: ' . esc(implode('; ', $verdict['blockers'])) ?>
        </div>
    </div>

    <!-- Criteria -->
    <div class="rounded-2xl border border-white/10 bg-white/5 p-5 mb-5">
        <h2 class="text-sm font-semibold mb-3">Criteria detail (v<?= esc($score['algorithm_version'] ?? '—') ?>)</h2>
        <table class="w-full text-xs">
            <thead class="text-gray-500"><tr><th class="text-left py-1.5">Criterion</th><th class="text-left py-1.5">Score</th><th class="text-left py-1.5">Inputs</th></tr></thead>
            <tbody>
            <?php foreach ($critLabels as $ck => $label):
                $crit = $rationale['criteria'][$ck] ?? null; ?>
            <tr class="border-t border-white/5">
                <td class="py-1.5 text-gray-300"><?= esc($label) ?></td>
                <td class="py-1.5"><?= $crit !== null ? esc(number_format((float) $crit['points'], 1)) . '/' . (int) $crit['max'] . ($crit['proxy'] ? ' (proxy)' : '') : '<span class="text-gray-600 italic">unknown</span>' ?></td>
                <td class="py-1.5 text-gray-500"><?= $crit !== null && isset($crit['inputs']) ? esc(json_encode($crit['inputs'])) : '—' ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (! empty($rationale['disqualifiers'])): ?>
        <div class="mt-3 rounded-xl bg-red-500/10 border border-red-500/20 p-3 text-xs text-red-200">
            <?php foreach ($rationale['disqualifiers'] as $dq): ?>
            <div>· <?= esc(str_replace('_', ' ', (string) $dq['type'])) ?><?= $dq['notes'] !== '' ? ' — ' . esc($dq['notes']) : '' ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Review history -->
    <?php if (! empty($market['reviewed_at']) || $events !== []): ?>
    <div class="rounded-2xl border border-white/10 bg-white/5 p-5 mb-5">
        <h2 class="text-sm font-semibold mb-3">Pipeline history</h2>
        <div class="space-y-1 text-xs">
            <?php foreach ($events as $ev): ?>
            <div class="flex gap-3">
                <span class="text-gray-500 w-32 shrink-0"><?= esc(substr((string) $ev['occurred_at'], 0, 16)) ?></span>
                <span class="text-gray-300"><?= esc($ev['from_status'] ?? '∅') ?> → <span class="font-medium"><?= esc($ev['to_status']) ?></span></span>
                <?php if (! empty($ev['reason'])): ?><span class="text-gray-500 italic">"<?= esc($ev['reason']) ?>"</span><?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Keyword opportunities -->
    <div class="rounded-2xl border border-white/10 bg-white/5 p-5 mb-5">
        <h2 class="text-sm font-semibold mb-3">Keyword opportunities</h2>
        <?php if ($keywords === []): ?>
        <p class="text-xs text-gray-500">No keyword observations yet.</p>
        <?php else: ?>
        <table class="w-full text-xs">
            <thead class="text-gray-500"><tr><th class="text-left py-1.5">Keyword</th><th class="text-left py-1.5">Intent</th><th class="text-left py-1.5">Score</th><th class="text-left py-1.5">Priority</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($keywords, 0, 20) as $kw): ?>
            <tr class="border-t border-white/5">
                <td class="py-1.5 text-gray-200"><?= esc($kw['keyword']) ?></td>
                <td class="py-1.5 text-gray-400"><?= esc($kw['intent']) ?></td>
                <td class="py-1.5"><?= $kw['opportunity_score'] !== null ? esc(number_format((float) $kw['opportunity_score'], 1)) : '<span class="text-gray-600 italic">unknown</span>' ?></td>
                <td class="py-1.5 text-gray-400"><?= esc($kw['priority']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="mt-2 text-xs text-gray-600">Search demand figures are estimates, not guaranteed demand.</p>
        <?php endif; ?>
    </div>

    <!-- Evidence digest -->
    <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
        <h2 class="text-sm font-semibold mb-3">Evidence digest (<?= count($evidence) ?>)</h2>
        <?php foreach ($evidence as $ev): ?>
        <div class="flex flex-wrap gap-x-3 gap-y-0.5 text-xs py-1.5 border-t border-white/5">
            <span class="text-gray-500"><?= esc(substr((string) $ev['observed_at'], 0, 10)) ?></span>
            <span class="text-gray-300"><?= esc(str_replace('_', ' ', (string) $ev['criterion'])) ?></span>
            <span class="text-gray-400"><?= esc($ev['metric_key']) ?><?= $ev['metric_value'] !== null ? ': ' . esc((string) $ev['metric_value']) . ($ev['unit'] ? ' ' . esc($ev['unit']) : '') : '' ?></span>
            <span class="text-gray-500"><?= esc(str_replace('_', ' ', (string) $ev['source_type'])) ?> · conf <?= $ev['confidence'] !== null ? esc(number_format((float) $ev['confidence'], 2)) : '—' ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
