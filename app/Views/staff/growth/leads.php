<?php
/** Staff — consumer lead inbox. Data: $rows[], $filters, $markets[].
 *  Rows NEVER contain contact data — only non-identifying fields. */
$statuses = ['', 'new', 'pending_provider', 'qualified', 'available', 'invalid', 'expired', 'withdrawn'];
$labels   = [
    'new' => 'New', 'pending_provider' => 'Waitlist', 'qualified' => 'Qualified',
    'available' => 'Available', 'invalid' => 'Invalid', 'expired' => 'Expired', 'withdrawn' => 'Withdrawn',
];
$badge = [
    'new' => 'bg-blue-500/20 text-blue-300', 'pending_provider' => 'bg-amber-500/15 text-amber-300',
    'qualified' => 'bg-green-500/15 text-green-300', 'available' => 'bg-emerald-500/15 text-emerald-300',
    'invalid' => 'bg-red-500/15 text-red-300', 'expired' => 'bg-white/15 text-gray-500',
    'withdrawn' => 'bg-white/15 text-gray-500',
];
?>
<div class="flex items-center justify-between mb-6 flex-wrap gap-3">
    <div>
        <h1 class="text-xl font-bold text-gray-100">Leads</h1>
        <p class="text-sm text-gray-500">Encrypted demand intake from market assets. Contact data is never listed here — individual reveal on the detail page is audited.</p>
    </div>
    <a href="/staff/growth/demand" class="text-sm text-brand-300 hover:text-brand-300 font-medium">Demand dashboard &rarr;</a>
</div>

<?php if ($msg = (string) ($_GET['msg'] ?? '')): ?>
    <div class="mb-4 px-4 py-3 bg-blue-500/15 border border-blue-500/30 text-blue-300 rounded-lg text-sm"><?= esc($msg) ?></div>
<?php endif; ?>

<form method="get" class="mb-4 flex gap-3 items-end flex-wrap">
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
        <select name="status" class="border border-white/15 rounded-lg px-3 py-2 text-sm">
            <?php foreach ($statuses as $s): ?>
                <option value="<?= esc($s) ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s === '' ? 'All' : esc($labels[$s]) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">Market</label>
        <select name="market_id" class="border border-white/15 rounded-lg px-3 py-2 text-sm">
            <option value="">All markets</option>
            <?php foreach ($markets as $m): ?>
                <option value="<?= (int) $m['id'] ?>" <?= (int) ($filters['market_id'] ?? 0) === (int) $m['id'] ? 'selected' : '' ?>><?= esc($m['service_name'] . ' — ' . $m['geo_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="px-4 py-2 gradient-accent rounded-lg text-sm font-medium">Filter</button>
</form>

<?php if (empty($rows)): ?>
    <div class="bg-white/5 border border-white/10 rounded-xl p-8 text-center text-sm text-gray-500">
        No leads match these filters.
    </div>
<?php else: ?>
    <div class="bg-white/5 border border-white/10 rounded-xl overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-white/5 text-left text-xs text-gray-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Request</th>
                    <th class="px-4 py-3">Market</th>
                    <th class="px-4 py-3">Location</th>
                    <th class="px-4 py-3">Urgency</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Received</th>
                    <th class="px-4 py-3">Scope</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                <?php foreach ($rows as $row): ?>
                    <tr class="hover:bg-white/5">
                        <td class="px-4 py-3 font-medium text-gray-100 max-w-[220px] truncate">
                            <?= esc($row['public_scope'] !== '' ? $row['public_scope'] : '(no summary)') ?>
                        </td>
                        <td class="px-4 py-3 text-gray-400"><?= esc($row['service_key']) ?></td>
                        <td class="px-4 py-3 text-gray-400"><?= esc($row['city'] . ', ' . $row['state_code']) ?></td>
                        <td class="px-4 py-3 text-gray-400"><?= esc($row['urgency']) ?></td>
                        <td class="px-4 py-3">
                            <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium <?= $badge[$row['status']] ?? 'bg-white/10 text-gray-300' ?>">
                                <?= esc($labels[$row['status']] ?? $row['status']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-500 text-xs"><?= esc(substr((string) $row['created_at'], 0, 16)) ?></td>
                        <td class="px-4 py-3">
                            <?php if ($row['in_scope']): ?>
                                <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-green-500/15 text-green-300">in scope</span>
                            <?php else: ?>
                                <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-white/15 text-gray-500">admin only</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="/staff/growth/leads/<?= (int) $row['id'] ?>" class="text-brand-300 hover:text-brand-300 font-medium">Open</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
