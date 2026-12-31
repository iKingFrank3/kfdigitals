<?php
/** /staff/growth/work — the growth work queue. Vars: $items,$names,$filters,$types,$page,$pages,$total,$msg,$can,$staff */
$sb = [
    'open'        => 'bg-sky-500/20 text-sky-300',
    'claimed'     => 'bg-indigo-500/20 text-indigo-300',
    'in_progress' => 'bg-brand-500/20 text-brand-300',
    'blocked'     => 'bg-red-500/20 text-red-300',
    'done'        => 'bg-green-500/20 text-green-300',
    'cancelled'   => 'bg-white/10 text-gray-500',
];
$typeLabels = [
    'market_validation'      => 'Market validation',
    'evidence_verification'  => 'Evidence verification',
    'sourcing_followup'      => 'Sourcing follow-up',
    'provider_recruitment'   => 'Provider recruitment',
    'lead_matching'          => 'Lead matching',
    'highticket_sales'       => 'High-ticket sales',
    'rental_management'      => 'Rental management',
    'renewal'                => 'Renewal',
    'seo_recommendation'     => 'SEO recommendation',
    'cro_recommendation'     => 'CRO recommendation',
    'copy_sale'              => 'Copy sale',
    'site_build'             => 'Site build',
];
$qs = function (array $over = []) use ($filters) {
    $p = array_filter(array_merge([
        'status' => $filters['status'] ?? null, 'type' => $filters['type'] ?? null,
        'mine' => ! empty($filters['mine']) ? '1' : null, 'unassigned' => ! empty($filters['unassigned']) ? '1' : null,
    ], $over), static fn ($v) => $v !== null && $v !== '');
    return '/staff/growth/work' . ($p ? '?' . http_build_query($p) : '');
};
$me = (int) ($staff['id'] ?? 0);
$isAdmin = ($role ?? 'va') === 'admin';
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-5">Growth work queue <span class="text-sm font-normal text-gray-500">(<?= (int) $total ?>)</span></h1>

    <?php if (($msg ?? '') !== ''): ?>
    <div class="mb-4 px-4 py-2.5 rounded-xl bg-brand-500/15 text-brand-200 text-sm"><?= esc($msg) ?></div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="flex flex-wrap gap-1.5 mb-5">
        <a href="<?= $qs(['mine' => null, 'unassigned' => null]) ?>" class="px-2.5 py-1 rounded-lg text-xs font-semibold <?= empty($filters['mine']) && empty($filters['unassigned']) ? 'bg-brand-500/20 text-brand-300' : 'bg-white/5 text-gray-400' ?>">All</a>
        <a href="<?= $qs(['mine' => empty($filters['mine']) ? '1' : null, 'unassigned' => null]) ?>" class="px-2.5 py-1 rounded-lg text-xs font-semibold <?= ! empty($filters['mine']) ? 'bg-amber-500/20 text-amber-300' : 'bg-white/5 text-gray-400' ?>">Mine</a>
        <a href="<?= $qs(['unassigned' => empty($filters['unassigned']) ? '1' : null, 'mine' => null]) ?>" class="px-2.5 py-1 rounded-lg text-xs font-semibold <?= ! empty($filters['unassigned']) ? 'bg-teal-500/20 text-teal-300' : 'bg-white/5 text-gray-400' ?>">Unassigned</a>
        <form method="get" action="/staff/growth/work" class="flex gap-1.5 ml-2">
            <select name="type" class="!w-auto !py-1 text-xs" onchange="this.form.submit()">
                <option value="">All types</option>
                <?php foreach ($types as $t): ?>
                <option value="<?= $t ?>" <?= ($filters['type'] ?? '') === $t ? 'selected' : '' ?>><?= esc($typeLabels[$t] ?? $t) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="!w-auto !py-1 text-xs" onchange="this.form.submit()">
                <option value="">Active only</option>
                <?php foreach (['open', 'claimed', 'in_progress', 'blocked', 'done', 'cancelled'] as $s): ?>
                <option value="<?= $s ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $s))) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <!-- Queue -->
    <div class="space-y-2.5">
        <?php if ($items === []): ?>
        <div class="rounded-2xl border border-white/10 bg-white/5 p-8 text-center text-gray-500 text-sm">Queue is empty. Validation work appears automatically when markets enter review.</div>
        <?php endif; ?>
        <?php foreach ($items as $item):
            $payload = json_decode((string) $item['payload_json'], true) ?: [];
            $resolution = json_decode((string) ($item['resolution_json'] ?? ''), true) ?: [];
            $isMine = (int) ($item['assigned_to'] ?? 0) === $me;
        ?>
        <div class="rounded-2xl border <?= ! empty($item['overdue']) ? 'border-red-500/30' : 'border-white/10' ?> bg-white/5 p-4">
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="text-sm font-medium"><?= esc($typeLabels[$item['type']] ?? $item['type']) ?></span>
                <span class="px-2 py-0.5 rounded-lg text-xs font-semibold <?= $sb[$item['status']] ?? 'bg-white/10 text-gray-400' ?>"><?= esc(str_replace('_', ' ', $item['status'])) ?></span>
                <?php if (! empty($item['overdue'])): ?>
                <span class="px-2 py-0.5 rounded-lg text-xs font-semibold bg-red-500/20 text-red-300">overdue</span>
                <?php endif; ?>
                <span class="text-xs text-gray-500">priority <?= (int) $item['priority_score'] ?></span>
                <span class="flex-1"></span>
                <span class="text-xs text-gray-500">
                    <?php if (! empty($item['assigned_to'])): ?>
                    <?= esc($names[(int) $item['assigned_to']] ?? '#' . (int) $item['assigned_to']) ?>
                    <?php else: ?>unassigned<?php endif; ?>
                    <?php if (! empty($item['sla_due_at'])): ?> · due <?= esc(substr((string) $item['sla_due_at'], 0, 10)) ?><?php endif; ?>
                </span>
            </div>
            <div class="text-xs text-gray-400 mb-2">
                <?= esc($item['entity_type']) ?> #<?= (int) $item['entity_id'] ?>
                <?php if (! empty($item['market_id'])): ?> · <a href="/staff/growth/markets/<?= (int) $item['market_id'] ?>" class="text-brand-300 hover:underline">market</a><?php endif; ?>
                <?php if (! empty($payload['reason'])): ?> — <?= esc($payload['reason']) ?><?php endif; ?>
            </div>

            <?php if (! empty($resolution['events'])): ?>
            <div class="text-xs text-gray-500 mb-2 space-y-0.5">
                <?php foreach (array_slice($resolution['events'], -2) as $ev): ?>
                <div>· <?= esc(ucfirst((string) $ev['to'])) ?> — <?= esc($ev['note']) ?> <span class="text-gray-600">(<?= esc(substr((string) $ev['at'], 0, 10)) ?>)</span></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if (! empty($resolution['note']) && $item['status'] === 'done'): ?>
            <div class="text-xs text-green-300/70 mb-2">Resolved: <?= esc($resolution['note']) ?></div>
            <?php endif; ?>

            <?php if ($can('workitems.manage') && in_array($item['status'], ['open', 'claimed', 'in_progress', 'blocked'], true)): ?>
            <div class="flex flex-wrap items-center gap-1.5 mt-2">
                <?php if ($item['status'] === 'open' && (empty($item['assigned_to']) || $isMine)): ?>
                <form method="post" action="/staff/growth/work/<?= (int) $item['id'] ?>/claim" class="inline">
                    <?= csrf_field() ?>
                    <button class="px-2.5 py-1 rounded-lg bg-brand-500/20 text-brand-300 text-xs font-semibold">Claim</button>
                </form>
                <?php endif; ?>
                <?php if ($isMine || ($isAdmin ?? false)): ?>
                <form method="post" action="/staff/growth/work/<?= (int) $item['id'] ?>/transition" class="flex flex-wrap items-center gap-1.5">
                    <?= csrf_field() ?>
                    <input name="note" placeholder="Note / reason" class="!w-44 !py-1 text-xs">
                    <?php if (in_array($item['status'], ['claimed', 'blocked'], true)): ?>
                    <button name="to" value="in_progress" class="px-2.5 py-1 rounded-lg bg-brand-500/20 text-brand-300 text-xs font-semibold">Start</button>
                    <?php endif; ?>
                    <?php if ($item['status'] === 'in_progress'): ?>
                    <button name="to" value="done" class="px-2.5 py-1 rounded-lg bg-green-500/20 text-green-300 text-xs font-semibold">Done</button>
                    <button name="to" value="blocked" class="px-2.5 py-1 rounded-lg bg-red-500/20 text-red-300 text-xs font-semibold">Block</button>
                    <?php endif; ?>
                    <?php if (in_array($item['status'], ['claimed', 'in_progress', 'blocked'], true)): ?>
                    <button name="to" value="open" class="px-2.5 py-1 rounded-lg bg-white/5 text-gray-400 text-xs font-semibold" title="Release back to the pool">Release</button>
                    <?php endif; ?>
                </form>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
    <div class="flex gap-2 mt-4 text-xs">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a href="<?= $qs(['page' => $i]) ?>" class="px-2.5 py-1 rounded-lg <?= $i === $page ? 'bg-brand-500/20 text-brand-300 font-semibold' : 'bg-white/5 text-gray-400' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>
