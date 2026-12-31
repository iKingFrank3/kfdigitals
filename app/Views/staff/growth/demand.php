<?php
/** Staff — demand validation dashboard. Data: $stats, $perMarket[], $marketId.
 *  Real numbers only — zero simulated data anywhere on this page. */
$e = static fn ($s) => esc((string) $s);
?>
<div class="flex items-center justify-between mb-6 flex-wrap gap-3">
    <div>
        <h1 class="text-xl font-bold text-gray-100">Demand validation</h1>
        <p class="text-sm text-gray-500">Whether real consumer demand exists before supply is built. Every number here derives from actual intake records — nothing is simulated or projected.</p>
    </div>
    <a href="/staff/growth/leads" class="text-sm text-brand-300 hover:text-brand-300 font-medium">&larr; Lead inbox</a>
</div>

<form method="get" class="mb-5 flex gap-3 items-end">
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">Market</label>
        <select name="market_id" class="border border-white/15 rounded-lg px-3 py-2 text-sm">
            <option value="">All markets (aggregate)</option>
            <?php foreach ($perMarket as $pm): ?>
                <option value="<?= (int) $pm['market_id'] ?>" <?= (int) $marketId === (int) $pm['market_id'] ? 'selected' : '' ?>>
                    <?= $e(($pm['service_name'] ?? '?') . ' — ' . ($pm['geo_name'] ?? '?')) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="px-4 py-2 gradient-accent rounded-lg text-sm font-medium">Apply</button>
</form>

<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
    <?php
    $cards = [
        ['label' => 'Total intake',        'value' => $stats['total'],     'tone' => 'text-gray-100'],
        ['label' => 'Qualified demand',    'value' => $stats['qualified'], 'tone' => 'text-green-300'],
        ['label' => 'Waitlist depth',      'value' => $stats['waitlist'],  'tone' => 'text-amber-300'],
        ['label' => 'Invalid / spam',      'value' => $stats['invalid'],   'tone' => 'text-red-300'],
        ['label' => 'Withdrawn',           'value' => $stats['withdrawn'], 'tone' => 'text-gray-500'],
        ['label' => 'Expired',             'value' => $stats['expired'],   'tone' => 'text-gray-500'],
    ];
    foreach ($cards as $c): ?>
        <div class="bg-white/5 border border-white/10 rounded-xl p-4">
            <div class="text-2xl font-bold <?= $c['tone'] ?>"><?= (int) $c['value'] ?></div>
            <div class="text-xs text-gray-500 mt-1"><?= $e($c['label']) ?></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white/5 border border-white/10 rounded-xl p-5">
        <h2 class="text-sm font-semibold text-gray-100 mb-3">Supply-demand gap</h2>
        <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
            <dt class="text-gray-500">Eligible verified providers</dt>
            <dd class="text-gray-100 font-medium"><?= $stats['eligible_providers'] === null ? 'select one market' : (int) $stats['eligible_providers'] ?></dd>
            <dt class="text-gray-500">Qualified demand</dt>
            <dd class="text-gray-100 font-medium"><?= (int) $stats['qualified'] ?></dd>
            <dt class="text-gray-500">Waitlist depth</dt>
            <dd class="text-gray-100 font-medium"><?= (int) $stats['waitlist'] ?></dd>
            <dt class="text-gray-500">Oldest waitlist age</dt>
            <dd class="text-gray-100 font-medium"><?= (int) $stats['waitlist_age_days'] ?> day(s)</dd>
        </dl>
        <p class="text-xs text-gray-500 mt-3">Unmet qualified demand with waitlist depth is the validated signal that supply expansion is worthwhile. Zero providers + growing waitlist = recruit supply; supply without demand = do not recruit.</p>
    </div>

    <div class="bg-white/5 border border-white/10 rounded-xl p-5">
        <h2 class="text-sm font-semibold text-gray-100 mb-3">Invalid reasons</h2>
        <?php if (empty($stats['invalid_reasons'])): ?>
            <p class="text-sm text-gray-500">No invalidations recorded yet.</p>
        <?php else: ?>
            <table class="w-full text-sm">
                <thead class="text-left text-xs text-gray-500 uppercase">
                    <tr><th class="py-1.5">Reason</th><th class="py-1.5 text-right">Count</th></tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <?php foreach ($stats['invalid_reasons'] as $r): ?>
                        <tr>
                            <td class="py-1.5 text-gray-300"><?= $e($r['reason_code'] ?? '(unspecified)') ?></td>
                            <td class="py-1.5 text-right text-gray-100 font-medium"><?= (int) $r['n'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php if (! empty($perMarket)): ?>
    <div class="bg-white/5 border border-white/10 rounded-xl overflow-hidden mt-6">
        <table class="w-full text-sm">
            <thead class="bg-white/5 text-left text-xs text-gray-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Market</th>
                    <th class="px-4 py-3 text-right">Total intake</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                <?php foreach ($perMarket as $pm): ?>
                    <tr class="hover:bg-white/5">
                        <td class="px-4 py-3 font-medium text-gray-100"><?= $e(($pm['service_name'] ?? '?') . ' — ' . ($pm['geo_name'] ?? '?')) ?></td>
                        <td class="px-4 py-3 text-right text-gray-300"><?= (int) $pm['total'] ?></td>
                        <td class="px-4 py-3 text-right">
                            <a href="/staff/growth/demand?market_id=<?= (int) $pm['market_id'] ?>" class="text-brand-300 hover:text-brand-300 font-medium">Drill in</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
