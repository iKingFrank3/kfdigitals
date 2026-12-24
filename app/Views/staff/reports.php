<?php /** /staff/reports — activity + pipeline metrics.
 * Vars: $d,$days,$vaId,$vas,$isAdmin,$can */
$ints   = $d['interactions'] ?? [];
$conv   = $d['conversion'] ?? [];
$prod   = $d['production'] ?? [];
$maxDay = max(1, max($ints['per_day'] ?: [1]));
$maxPipe = max(1, max($d['pipeline'] ?: [1]));
$sb = ['won' => 'bg-green-500/60', 'lost' => 'bg-red-500/60', 'not_interested' => 'bg-gray-500/50',
       'checkout_sent' => 'bg-purple-500/60', 'negotiation' => 'bg-amber-500/60',
       'preview_sent' => 'bg-indigo-500/60', 'proposal_sent' => 'bg-violet-500/60',
       'qualified' => 'bg-cyan-500/60', 'responded' => 'bg-teal-500/60',
       'contacted' => 'bg-sky-500/60', 'new' => 'bg-brand-500/60', 'needs_template' => 'bg-fuchsia-500/60'];
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-bold">Reports</h1>
        <form method="get" action="/staff/reports" class="flex gap-2 items-center">
            <?php if ($isAdmin): ?>
            <select name="va" class="!w-auto !py-1.5 text-sm" onchange="this.form.submit()">
                <option value="0" <?= $vaId === 0 ? 'selected' : '' ?>>Whole team</option>
                <?php foreach ($vas as $v): ?>
                <option value="<?= (int) $v['id'] ?>" <?= $vaId === (int) $v['id'] ? 'selected' : '' ?>><?= esc($v['username']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <div class="flex gap-1.5">
                <?php foreach ([7 => '7d', 30 => '30d', 90 => '90d'] as $dv => $dl): ?>
                <a href="/staff/reports?days=<?= $dv ?>&va=<?= (int) $vaId ?>" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold <?= $days === $dv ? 'bg-brand-500/20 text-brand-300' : 'bg-white/5 text-gray-400' ?>"><?= $dl ?></a>
                <?php endforeach; ?>
            </div>
        </form>
    </div>

    <div class="grid md:grid-cols-3 gap-4 mb-6">
        <div class="glass rounded-2xl p-5">
            <div class="text-xs uppercase tracking-wider text-gray-500">Interactions (<?= (int) $days ?>d)</div>
            <div class="text-3xl font-bold mt-1"><?= (int) ($ints['total'] ?? 0) ?></div>
            <div class="text-xs text-gray-500 mt-1">
                <?php foreach (($ints['by_kind'] ?? []) as $k => $c): ?>
                <span class="inline-block mr-2"><?= esc($k) ?> <b class="text-gray-300"><?= (int) $c ?></b></span>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="glass rounded-2xl p-5">
            <div class="text-xs uppercase tracking-wider text-gray-500">Production</div>
            <div class="text-3xl font-bold mt-1"><?= (int) ($prod['open'] ?? 0) ?> <span class="text-sm font-normal text-gray-500">open</span></div>
            <div class="text-xs text-gray-500 mt-1"><?= (int) ($prod['completed'] ?? 0) ?> completed · avg <?= $prod['avg_days'] ?? '—' ?>d</div>
        </div>
        <div class="glass rounded-2xl p-5">
            <div class="text-xs uppercase tracking-wider text-gray-500">Send-stage pipeline</div>
            <div class="text-3xl font-bold mt-1"><?= (int) ($conv['won'] ?? 0) ?> <span class="text-sm font-normal text-gray-500">won</span></div>
            <div class="text-xs text-gray-500 mt-1"><?= (int) ($conv['preview_sent'] ?? 0) ?> preview · <?= (int) ($conv['checkout_sent'] ?? 0) ?> checkout</div>
        </div>
    </div>

    <div class="grid md:grid-cols-2 gap-4 mb-6">
        <div class="glass rounded-2xl p-5">
            <h2 class="font-bold text-sm mb-3">Interactions per day</h2>
            <?php if ($ints['per_day'] ?? []): ?>
            <div class="space-y-1.5">
                <?php foreach ($ints['per_day'] as $day => $c): ?>
                <div class="flex items-center gap-2 text-xs">
                    <span class="w-20 text-gray-500"><?= esc($day) ?></span>
                    <div class="flex-1 h-4 rounded bg-white/5 overflow-hidden"><div class="h-full bg-brand-500/70" style="width:<?= (int) round($c / $maxDay * 100) ?>%"></div></div>
                    <span class="w-6 text-right text-gray-400"><?= (int) $c ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?><div class="text-xs text-gray-600">No interactions in range</div><?php endif; ?>
        </div>
        <div class="glass rounded-2xl p-5">
            <h2 class="font-bold text-sm mb-3">Pipeline by status</h2>
            <div class="space-y-1.5">
                <?php foreach ($d['pipeline'] as $s => $c): ?>
                <div class="flex items-center gap-2 text-xs">
                    <span class="w-24 text-gray-500"><?= esc(ucwords(str_replace('_', ' ', $s))) ?></span>
                    <div class="flex-1 h-4 rounded bg-white/5 overflow-hidden"><div class="h-full <?= $sb[$s] ?? 'bg-gray-500/50' ?>" style="width:<?= (int) round($c / $maxPipe * 100) ?>%"></div></div>
                    <span class="w-6 text-right text-gray-400"><?= (int) $c ?></span>
                </div>
                <?php endforeach; ?>
                <?php if (empty($d['pipeline'])): ?><div class="text-xs text-gray-600">No leads yet</div><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="glass rounded-2xl p-5">
        <h2 class="font-bold text-sm mb-3">Follow-ups due <span class="text-xs font-normal text-gray-500">(<?= count($d['followups']) ?>)</span></h2>
        <table class="std">
            <thead><tr><th>Lead</th><th>Status</th><th>Due</th></tr></thead>
            <tbody>
            <?php foreach ($d['followups'] as $f): ?>
            <tr>
                <td class="font-semibold text-xs"><a class="text-brand-300" href="/staff/leads?status=&q=<?= urlencode((string) $f['business_name']) ?>"><?= esc($f['business_name']) ?></a></td>
                <td class="text-xs text-gray-500"><?= esc(str_replace('_', ' ', (string) $f['lead_status'])) ?></td>
                <td class="text-xs <?= $f['next_followup_date'] < date('Y-m-d') ? 'text-red-400 font-semibold' : 'text-amber-300' ?>"><?= esc($f['next_followup_date']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($d['followups'])): ?><tr><td colspan="3" class="text-center text-gray-500 py-4">Nothing due — all caught up</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
