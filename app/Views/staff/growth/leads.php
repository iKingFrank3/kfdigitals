<?php
/** Staff — consumer lead inbox. Data: $rows[], $filters, $markets[].
 *  Rows NEVER contain contact data — only non-identifying fields. */
$statuses = ['', 'new', 'pending_provider', 'qualified', 'available', 'invalid', 'expired', 'withdrawn'];
$labels   = [
    'new' => 'New', 'pending_provider' => 'Waitlist', 'qualified' => 'Qualified',
    'available' => 'Available', 'invalid' => 'Invalid', 'expired' => 'Expired', 'withdrawn' => 'Withdrawn',
];
$badge = [
    'new' => 'bg-blue-100 text-blue-800', 'pending_provider' => 'bg-amber-100 text-amber-800',
    'qualified' => 'bg-green-100 text-green-800', 'available' => 'bg-emerald-100 text-emerald-800',
    'invalid' => 'bg-red-100 text-red-800', 'expired' => 'bg-gray-200 text-gray-500',
    'withdrawn' => 'bg-gray-200 text-gray-500',
];
?>
<div class="flex items-center justify-between mb-6 flex-wrap gap-3">
    <div>
        <h1 class="text-xl font-bold text-gray-900">Consumer leads</h1>
        <p class="text-sm text-gray-500">Encrypted demand intake from market assets. Contact data is never listed here — individual reveal on the detail page is audited.</p>
    </div>
    <a href="/staff/growth/demand" class="text-sm text-brand-600 hover:text-brand-800 font-medium">Demand dashboard &rarr;</a>
</div>

<?php if ($msg = (string) ($_GET['msg'] ?? '')): ?>
    <div class="mb-4 px-4 py-3 bg-blue-50 border border-blue-200 text-blue-900 rounded-lg text-sm"><?= esc($msg) ?></div>
<?php endif; ?>

<form method="get" class="mb-4 flex gap-3 items-end flex-wrap">
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
        <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <?php foreach ($statuses as $s): ?>
                <option value="<?= esc($s) ?>" <?= ($filters['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s === '' ? 'All' : esc($labels[$s]) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">Market</label>
        <select name="market_id" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <option value="">All markets</option>
            <?php foreach ($markets as $m): ?>
                <option value="<?= (int) $m['id'] ?>" <?= (int) ($filters['market_id'] ?? 0) === (int) $m['id'] ? 'selected' : '' ?>><?= esc($m['service_name'] . ' — ' . $m['geo_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="px-4 py-2 bg-gray-900 text-white rounded-lg text-sm font-medium">Filter</button>
</form>

<?php if (empty($rows)): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-8 text-center text-sm text-gray-500">
        No leads match these filters.
    </div>
<?php else: ?>
    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs text-gray-500 uppercase">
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
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($rows as $row): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium text-gray-900 max-w-[220px] truncate">
                            <?= esc($row['public_scope'] !== '' ? $row['public_scope'] : '(no summary)') ?>
                        </td>
                        <td class="px-4 py-3 text-gray-600"><?= esc($row['service_key']) ?></td>
                        <td class="px-4 py-3 text-gray-600"><?= esc($row['city'] . ', ' . $row['state_code']) ?></td>
                        <td class="px-4 py-3 text-gray-600"><?= esc($row['urgency']) ?></td>
                        <td class="px-4 py-3">
                            <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium <?= $badge[$row['status']] ?? 'bg-gray-100 text-gray-700' ?>">
                                <?= esc($labels[$row['status']] ?? $row['status']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-500 text-xs"><?= esc(substr((string) $row['created_at'], 0, 16)) ?></td>
                        <td class="px-4 py-3">
                            <?php if ($row['in_scope']): ?>
                                <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">in scope</span>
                            <?php else: ?>
                                <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-gray-200 text-gray-500">admin only</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="/staff/growth/leads/<?= (int) $row['id'] ?>" class="text-brand-600 hover:text-brand-800 font-medium">Open</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
