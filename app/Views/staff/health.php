<?php
/** /staff/health — admin system health page. Vars: $results, $counts, $profile, $dbPing, $diskWritable */
$chip = function (string $status): string {
    return match ($status) {
        'pass'  => '<span class="badge bg-emerald-500/20 text-emerald-300">PASS</span>',
        'fail'  => '<span class="badge bg-red-500/20 text-red-300">FAIL</span>',
        'warn'  => '<span class="badge bg-amber-500/20 text-amber-300">WARN</span>',
        default => '<span class="badge bg-white/10 text-gray-400">SKIP</span>',
    };
};
$overall = $counts['fail'] > 0 ? 'red' : ($counts['warn'] > 0 ? 'amber' : 'emerald');
$lastCat = null;
?>
<div class="p-6 max-w-5xl">
    <div class="flex items-center justify-between mb-5">
        <div>
            <h1 class="text-xl font-bold">System health</h1>
            <p class="text-xs text-gray-500 mt-1">Readiness audit — profile: <?= esc($profile) ?> &middot; refreshed <?= esc(date('H:i:s')) ?></p>
        </div>
        <div class="flex gap-2">
            <span class="badge bg-emerald-500/20 text-emerald-300"><?= (int) $counts['pass'] ?> pass</span>
            <span class="badge bg-red-500/20 text-red-300"><?= (int) $counts['fail'] ?> blockers</span>
            <span class="badge bg-amber-500/20 text-amber-300"><?= (int) $counts['warn'] ?> warnings</span>
            <span class="badge bg-white/10 text-gray-400"><?= (int) $counts['skip'] ?> skipped</span>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-3 mb-5">
        <div class="glass rounded-xl p-4">
            <div class="text-[.65rem] font-bold uppercase tracking-wide text-gray-500">Database</div>
            <div class="mt-1 font-bold <?= $dbPing === 'up' ? 'text-emerald-300' : 'text-red-300' ?>"><?= $dbPing === 'up' ? 'Connected' : 'DOWN' ?></div>
        </div>
        <div class="glass rounded-xl p-4">
            <div class="text-[.65rem] font-bold uppercase tracking-wide text-gray-500">writable/</div>
            <div class="mt-1 font-bold <?= $diskWritable ? 'text-emerald-300' : 'text-red-300' ?>"><?= $diskWritable ? 'Writable' : 'NOT writable' ?></div>
        </div>
        <div class="glass rounded-xl p-4">
            <div class="text-[.65rem] font-bold uppercase tracking-wide text-gray-500">Readiness</div>
            <div class="mt-1 font-bold text-<?= $overall ?>-300"><?= $counts['fail'] > 0 ? 'BLOCKED' : ($counts['warn'] > 0 ? 'Ready w/ warnings' : 'Ready') ?></div>
        </div>
    </div>

    <div class="glass rounded-xl overflow-hidden">
        <table class="std">
            <thead><tr><th>Check</th><th>Severity</th><th>Status</th><th>Detail</th></tr></thead>
            <tbody>
            <?php foreach ($results as $r):
                if ($r['category'] !== $lastCat):
                    $lastCat = $r['category']; ?>
                    <tr><td colspan="4" class="!pt-4 text-[.65rem] font-bold uppercase tracking-wide text-brand-300"><?= esc($lastCat) ?></td></tr>
                <?php endif;
                $status = $r['skipped'] ? 'skip' : ($r['pass'] ? 'pass' : ($r['severity'] === 'blocker' ? 'fail' : 'warn')); ?>
                <tr>
                    <td class="font-mono text-xs"><?= esc($r['id']) ?></td>
                    <td class="text-xs"><?= esc($r['severity']) ?></td>
                    <td><?= $chip($status) ?></td>
                    <td class="text-xs text-gray-400"><?= esc($r['detail']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="text-[.7rem] text-gray-600 mt-3">Same checks as <code>php spark readiness:check</code> and <code>tests/unit/EnterpriseReadinessTest.php</code>. Public probe: <a class="text-brand-400" href="/health" target="_blank">/health</a> (JSON).</p>
</div>
