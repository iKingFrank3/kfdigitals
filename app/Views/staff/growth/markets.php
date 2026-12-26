<?php
/** /staff/growth/markets — searchable market list. Vars: $markets,$filters,$sort,$dir,$page,$pages,$total,$msg,$can */
$pb = [
    'discovered'  => 'bg-sky-500/20 text-sky-300',
    'researching' => 'bg-indigo-500/20 text-indigo-300',
    'review'      => 'bg-amber-500/20 text-amber-300',
    'approved'    => 'bg-green-500/20 text-green-300',
    'held'        => 'bg-yellow-500/20 text-yellow-300',
    'rejected'    => 'bg-red-500/20 text-red-300',
    'active'      => 'bg-emerald-500/20 text-emerald-300',
    'paused'      => 'bg-white/10 text-gray-400',
    'retired'     => 'bg-white/10 text-gray-500',
];
$qs = function (array $over = []) use ($filters, $sort, $dir) {
    $p = array_filter(array_merge($filters, ['sort' => $sort, 'dir' => $dir], $over), static fn ($v) => $v !== null && $v !== '');
    return '/staff/growth/markets' . ($p ? '?' . http_build_query($p) : '');
};
$sortLink = function (string $col, string $label) use ($qs, $sort, $dir) {
    $next = ($sort === $col && $dir === 'desc') ? 'asc' : 'desc';
    $arrow = $sort === $col ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
    return '<a href="' . $qs(['sort' => $col, 'dir' => $next]) . '" class="hover:text-gray-200">' . esc($label) . $arrow . '</a>';
};
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
        <h1 class="text-2xl font-bold">Market research <span class="text-sm font-normal text-gray-500">(<?= (int) $total ?>)</span> <a href="/staff/growth/markets/pipeline" class="text-xs font-normal text-brand-300 hover:underline ml-2">Pipeline →</a></h1>
        <?php if ($can('markets.research')): ?>
        <button id="addBtn" class="px-3 py-1.5 rounded-xl bg-green-500/20 text-green-300 text-xs font-semibold">+ Register market</button>
        <?php endif; ?>
    </div>

    <?php if (($msg ?? '') !== ''): ?>
    <div class="mb-4 px-4 py-2.5 rounded-xl bg-brand-500/15 text-brand-200 text-sm"><?= esc($msg) ?></div>
    <?php endif; ?>

    <!-- Filters -->
    <form method="get" action="/staff/growth/markets" class="flex flex-wrap gap-2 mb-5">
        <input name="q" value="<?= esc($filters['q'] ?? '', 'attr') ?>" placeholder="Search service or geography…" class="!w-56 !py-1.5 text-sm">
        <input name="service" value="<?= esc($filters['service'] ?? '', 'attr') ?>" placeholder="Service" class="!w-36 !py-1.5 text-sm">
        <input name="state" value="<?= esc($filters['state'] ?? '', 'attr') ?>" placeholder="State" maxlength="2" class="!w-16 !py-1.5 text-sm uppercase">
        <select name="geo_type" class="!w-auto !py-1.5 text-sm" onchange="this.form.submit()">
            <option value="">All geo types</option>
            <?php foreach (['city' => 'City', 'county' => 'County', 'zip' => 'ZIP', 'metro' => 'Metro', 'radius' => 'Radius'] as $gv => $gl): ?>
            <option value="<?= $gv ?>" <?= ($filters['geo_type'] ?? '') === $gv ? 'selected' : '' ?>><?= $gl ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="!w-auto !py-1.5 text-sm" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <?php foreach (['discovered', 'researching', 'review', 'approved', 'held', 'rejected', 'active', 'paused', 'retired'] as $s): ?>
            <option value="<?= $s ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= esc(ucfirst($s)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="px-3 py-1.5 rounded-xl gradient-accent text-xs font-semibold">Search</button>
    </form>

    <!-- Register-market drawer -->
    <?php if ($can('markets.research')): ?>
    <div id="addPanel" class="hidden mb-5 rounded-2xl border border-white/10 bg-white/5 p-5">
        <h2 class="text-sm font-semibold mb-3">Register a market candidate</h2>
        <form method="post" action="/staff/growth/markets/create" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <?= csrf_field() ?>
            <input name="service" required placeholder="Service (e.g. Water heater repair)" class="!py-1.5 text-sm">
            <select name="geo_type" required class="!py-1.5 text-sm">
                <option value="city">City</option>
                <option value="county">County</option>
                <option value="zip">ZIP</option>
                <option value="metro">Metro</option>
            </select>
            <input name="city" placeholder="City" class="!py-1.5 text-sm">
            <input name="state" placeholder="State (TX)" maxlength="2" class="!py-1.5 text-sm uppercase">
            <input name="county" placeholder="County (for county type)" class="!py-1.5 text-sm">
            <input name="zip" placeholder="ZIP (for zip type)" maxlength="10" class="!py-1.5 text-sm">
            <input name="metro" placeholder="Metro name (for metro type)" class="!py-1.5 text-sm">
            <input name="cbsa" placeholder="CBSA code (optional)" maxlength="8" class="!py-1.5 text-sm">
            <div class="sm:col-span-3">
                <button class="px-4 py-1.5 rounded-xl gradient-accent text-xs font-semibold">Register</button>
                <span class="text-xs text-gray-500 ml-2">Rediscovery converges — never duplicates or resets lifecycle.</span>
            </div>
        </form>
    </div>
    <script>
    document.getElementById('addBtn').addEventListener('click', function () {
        document.getElementById('addPanel').classList.toggle('hidden');
    });
    </script>
    <?php endif; ?>

    <!-- Market table -->
    <div class="rounded-2xl border border-white/10 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-white/5 text-xs text-gray-400">
                <tr>
                    <th class="text-left px-4 py-2.5"><?= $sortLink('service', 'Service') ?></th>
                    <th class="text-left px-4 py-2.5"><?= $sortLink('geo', 'Geography') ?></th>
                    <th class="text-left px-4 py-2.5">Type</th>
                    <th class="text-left px-4 py-2.5">Status</th>
                    <th class="text-left px-4 py-2.5"><?= $sortLink('created', 'Registered') ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if ($markets === []): ?>
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No markets match. Register a candidate or adjust filters.</td></tr>
            <?php endif; ?>
            <?php foreach ($markets as $m): ?>
                <tr class="border-t border-white/5 hover:bg-white/5">
                    <td class="px-4 py-2.5">
                        <a href="/staff/growth/markets/<?= (int) $m['id'] ?>" class="font-medium text-brand-300 hover:underline"><?= esc($m['service_name'] ?? $m['service_key']) ?></a>
                    </td>
                    <td class="px-4 py-2.5 text-gray-300"><?= esc($m['geo_name'] ?? $m['geo_key']) ?></td>
                    <td class="px-4 py-2.5 text-gray-500 text-xs"><?= esc($m['geo_type']) ?></td>
                    <td class="px-4 py-2.5">
                        <span class="px-2 py-0.5 rounded-lg text-xs font-semibold <?= $pb[$m['status']] ?? 'bg-white/10 text-gray-400' ?>"><?= esc($m['status']) ?></span>
                    </td>
                    <td class="px-4 py-2.5 text-gray-500 text-xs"><?= esc(substr((string) $m['created_at'], 0, 10)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <div class="flex gap-2 mt-4 text-xs">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a href="<?= $qs(['page' => $i]) ?>" class="px-2.5 py-1 rounded-lg <?= $i === $page ? 'bg-brand-500/20 text-brand-300 font-semibold' : 'bg-white/5 text-gray-400' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>
