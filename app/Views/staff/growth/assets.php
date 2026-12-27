<?php
/** /staff/growth/assets — market asset portfolio. Vars: $assets,$filters,$approved,$audit,$msg,$can */
$pb = [
    'draft'     => 'bg-white/10 text-gray-300',
    'published' => 'bg-green-500/20 text-green-300',
    'paused'    => 'bg-amber-500/20 text-amber-300',
    'retired'   => 'bg-white/10 text-gray-500',
];
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
        <h1 class="text-2xl font-bold">Market assets <span class="text-sm font-normal text-gray-500">(<?= count($assets) ?>)</span></h1>
        <div class="flex gap-2 text-xs">
            <a href="/staff/growth/markets" class="px-3 py-1.5 rounded-xl bg-white/5 text-gray-300 hover:bg-white/10">← Markets</a>
        </div>
    </div>

    <?php if (($msg ?? '') !== ''): ?>
    <div class="mb-4 px-4 py-2.5 rounded-xl bg-brand-500/15 text-brand-200 text-sm"><?= esc($msg) ?></div>
    <?php endif; ?>

    <?php
    $conflicts = count($audit['asset_customer_conflicts'] ?? []);
    $unclaimed = count($audit['unclaimed_active_usernames'] ?? []);
    if ($conflicts > 0): ?>
    <div class="mb-4 px-4 py-2.5 rounded-xl bg-red-500/15 text-red-300 text-sm">
        ⚠ Host collision audit: <?= $conflicts ?> market-asset label(s) collide with active customer usernames — review before publishing.
    </div>
    <?php endif; ?>

    <!-- Create asset from approved market -->
    <?php if ($can('assets.edit') && $approved !== []): ?>
    <div class="mb-5 rounded-2xl border border-white/10 bg-white/5 p-5">
        <h2 class="text-sm font-semibold mb-3">Launch asset for an approved market</h2>
        <form method="post" action="/staff/growth/assets/create" class="flex flex-wrap gap-3 items-end">
            <?= csrf_field() ?>
            <label class="text-xs text-gray-400">Market
                <select name="market_id" required class="block mt-1 !py-1.5 text-sm !w-72">
                    <?php foreach ($approved as $m): ?>
                    <option value="<?= (int) $m['id'] ?>"><?= esc($m['service_name'] . ' — ' . $m['geo_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="text-xs text-gray-400">Template
                <select name="template_id" required class="block mt-1 !py-1.5 text-sm !w-56">
                    <?php foreach (($templates ?? []) as $t): ?>
                    <option value="<?= (int) $t['id'] ?>"><?= esc($t['name']) ?></option>
                    <?php endforeach; ?>
                    <?php if (($templates ?? []) === []): ?>
                    <option value="0">No templates available</option>
                    <?php endif; ?>
                </select>
            </label>
            <button class="px-3 py-1.5 rounded-xl gradient-accent text-xs font-semibold">Create asset</button>
        </form>
        <p class="text-xs text-gray-500 mt-2">Only approved markets appear here. One asset per market — duplicates converge on the existing asset.</p>
    </div>
    <?php endif; ?>

    <!-- Filter -->
    <form method="get" action="/staff/growth/assets" class="flex flex-wrap gap-2 mb-5">
        <select name="status" class="!w-auto !py-1.5 text-sm" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <?php foreach (['draft', 'published', 'paused', 'retired'] as $s): ?>
            <option value="<?= $s ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= esc(ucfirst($s)) ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <!-- Portfolio table -->
    <div class="rounded-2xl border border-white/10 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-white/5 text-gray-400 text-xs uppercase tracking-wide">
                <tr>
                    <th class="text-left px-4 py-3">Asset</th>
                    <th class="text-left px-4 py-3">Market</th>
                    <th class="text-left px-4 py-3">Host</th>
                    <th class="text-left px-4 py-3">Status</th>
                    <th class="text-left px-4 py-3">Updated</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                <?php foreach ($assets as $a): ?>
                <tr class="hover:bg-white/5">
                    <td class="px-4 py-3">
                        <a href="/staff/growth/assets/<?= (int) $a['id'] ?>" class="text-brand-300 hover:underline font-medium"><?= esc($a['name']) ?></a>
                    </td>
                    <td class="px-4 py-3 text-gray-300"><?= esc($a['service_name']) ?> <span class="text-gray-500">·</span> <?= esc($a['geo_name']) ?></td>
                    <td class="px-4 py-3 font-mono text-xs text-gray-400"><?= $a['host_label'] ? esc($a['host_label']) : '<span class="text-gray-600">unassigned</span>' ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs <?= $pb[$a['status']] ?? 'bg-white/10 text-gray-400' ?>"><?= esc($a['status']) ?></span></td>
                    <td class="px-4 py-3 text-gray-500 text-xs"><?= esc($a['updated_at']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if ($assets === []): ?>
                <tr><td colspan="5" class="px-4 py-10 text-center text-gray-500">No market assets yet. Assets are created from approved markets.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p class="text-xs text-gray-600 mt-4">
        Metrics: unavailable until SEO measurement ships (Phase 8) — portfolio never shows invented numbers.
        Host collisions with customer usernames: <?= $conflicts ?> · unclaimed active usernames: <?= $unclaimed ?>
    </p>
</div>
