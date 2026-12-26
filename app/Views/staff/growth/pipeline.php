<?php
/**
 * /staff/growth/markets/pipeline — conversion funnel, time-in-stage,
 * stalls, and review-outcome visibility.
 * Vars: $funnel,$medians,$stalled,$outcomes
 */
$stageLabels = [
    'discovered' => 'Discovered', 'researching' => 'Researching', 'review' => 'In review',
    'approved' => 'Approved', 'active' => 'Active',
];
$rateLabels = [
    'discovered_to_researching' => 'discovered → researching',
    'researching_to_review'     => 'researching → review',
    'review_to_approved'        => 'review → approved',
    'approved_to_active'        => 'approved → active',
];
$maxCount = max(1, ...array_values($funnel['stages']));
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
    <div class="mb-1 text-xs"><a href="/staff/growth/markets" class="text-gray-500 hover:text-gray-300">← All markets</a></div>
    <h1 class="text-2xl font-bold mb-6">Pipeline conversion</h1>

    <!-- Funnel -->
    <div class="rounded-2xl border border-white/10 bg-white/5 p-5 mb-5">
        <h2 class="text-sm font-semibold mb-4">Funnel <span class="text-gray-500 font-normal text-xs">(markets that ever reached each stage — derived from events, not snapshots)</span></h2>
        <div class="space-y-3">
            <?php foreach ($stageLabels as $stage => $label):
                $count = $funnel['stages'][$stage] ?? 0;
                $width = max(2, (int) round(($count / $maxCount) * 100));
            ?>
            <div>
                <div class="flex justify-between text-xs mb-1">
                    <span class="text-gray-300"><?= esc($label) ?></span>
                    <span class="text-gray-500"><?= (int) $count ?> markets</span>
                </div>
                <div class="h-2 rounded-full bg-white/5 overflow-hidden">
                    <div class="h-full rounded-full bg-brand-500/70" style="width: <?= $width ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="mt-4 pt-3 border-t border-white/5 grid grid-cols-2 sm:grid-cols-4 gap-3">
            <?php foreach ($rateLabels as $key => $label):
                $rate = $funnel['rates'][$key] ?? null; ?>
            <div class="text-center">
                <div class="text-lg font-bold <?= $rate === null ? 'text-gray-600' : 'text-brand-300' ?>"><?= $rate === null ? '—' : esc(number_format($rate * 100, 0)) . '%' ?></div>
                <div class="text-xs text-gray-500"><?= esc($label) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="mt-3 text-xs text-gray-600">Rates are null when the source stage is empty — missing data is never zero-filled.</p>
    </div>

    <!-- Time in stage -->
    <div class="rounded-2xl border border-white/10 bg-white/5 p-5 mb-5">
        <h2 class="text-sm font-semibold mb-3">Median time in stage <span class="text-gray-500 font-normal text-xs">(suppressed below 3 completed observations)</span></h2>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            <?php foreach ($stageLabels as $stage => $label):
                $med = $medians[$stage] ?? null; ?>
            <div class="text-center">
                <div class="text-lg font-bold <?= $med === null ? 'text-gray-600' : '' ?>"><?= $med === null ? '—' : esc(number_format($med, 1)) . 'd' ?></div>
                <div class="text-xs text-gray-500"><?= esc($label) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Review outcomes -->
    <div class="rounded-2xl border border-white/10 bg-white/5 p-5 mb-5">
        <h2 class="text-sm font-semibold mb-3">Review outcomes <span class="text-gray-500 font-normal text-xs">(distinct markets)</span></h2>
        <div class="grid grid-cols-3 gap-3 text-center">
            <div><div class="text-lg font-bold text-green-300"><?= (int) $outcomes['approved'] ?></div><div class="text-xs text-gray-500">approved</div></div>
            <div><div class="text-lg font-bold text-yellow-300"><?= (int) $outcomes['held'] ?></div><div class="text-xs text-gray-500">held</div></div>
            <div><div class="text-lg font-bold text-red-300"><?= (int) $outcomes['rejected'] ?></div><div class="text-xs text-gray-500">rejected</div></div>
        </div>
    </div>

    <!-- Stalls -->
    <div class="rounded-2xl border <?= $stalled !== [] ? 'border-amber-500/30' : 'border-white/10' ?> bg-white/5 p-5">
        <h2 class="text-sm font-semibold mb-3">Stalled markets <span class="text-gray-500 font-normal text-xs">(no movement in 14+ days)</span></h2>
        <?php if ($stalled === []): ?>
        <p class="text-xs text-gray-500">No stalls — everything in flight is moving.</p>
        <?php else: ?>
        <div class="space-y-1.5">
            <?php foreach ($stalled as $s): ?>
            <div class="flex items-center gap-3 text-xs">
                <a href="/staff/growth/markets/<?= (int) $s['id'] ?>" class="text-brand-300 hover:underline font-medium"><?= esc($s['service_name']) ?></a>
                <span class="text-gray-400"><?= esc($s['geo_name']) ?></span>
                <span class="px-1.5 py-0.5 rounded bg-white/10 text-gray-400"><?= esc($s['status']) ?></span>
                <span class="text-gray-500 ml-auto">last move <?= esc(substr((string) $s['last_event'], 0, 10)) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
