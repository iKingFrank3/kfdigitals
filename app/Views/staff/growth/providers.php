<?php
/** Staff — provider verification queue. Data: $queue[], $stats */
?>
<div class="flex items-center justify-between mb-6 flex-wrap gap-3">
    <div>
        <h1 class="text-xl font-bold text-gray-900">Provider verification</h1>
        <p class="text-sm text-gray-500">Review provider applications, coverage and credentials. Verification outside your assigned markets is admin-only.</p>
    </div>
    <div class="flex gap-3 text-sm">
        <span class="px-3 py-1.5 bg-amber-100 text-amber-800 rounded-lg font-medium"><?= (int) $stats['pending'] ?> pending</span>
        <span class="px-3 py-1.5 bg-green-100 text-green-800 rounded-lg font-medium"><?= (int) $stats['approved'] ?> approved</span>
        <span class="px-3 py-1.5 bg-red-100 text-red-800 rounded-lg font-medium"><?= (int) $stats['suspended'] ?> suspended</span>
    </div>
</div>

<?php if ($msg = (string) ($_GET['msg'] ?? '')): ?>
    <div class="mb-4 px-4 py-3 bg-blue-50 border border-blue-200 text-blue-900 rounded-lg text-sm"><?= esc($msg) ?></div>
<?php endif; ?>

<?php if (empty($queue)): ?>
    <div class="bg-white border border-gray-200 rounded-xl p-8 text-center text-sm text-gray-500">
        No providers awaiting verification.
    </div>
<?php else: ?>
    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs text-gray-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Business</th>
                    <th class="px-4 py-3">Account</th>
                    <th class="px-4 py-3">Coverage</th>
                    <th class="px-4 py-3">Applied</th>
                    <th class="px-4 py-3">Scope</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($queue as $row): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium text-gray-900"><?= esc($row['business_name']) ?></td>
                        <td class="px-4 py-3 text-gray-600"><?= esc($row['username'] ?? '') ?><br><span class="text-xs text-gray-400"><?= esc($row['email'] ?? '') ?></span></td>
                        <td class="px-4 py-3 text-gray-600"><?= count((array) $row['coverage_markets']) ?> market(s)</td>
                        <td class="px-4 py-3 text-gray-500 text-xs"><?= esc(substr((string) $row['created_at'], 0, 10)) ?></td>
                        <td class="px-4 py-3">
                            <?php if ($row['in_scope']): ?>
                                <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">in scope</span>
                            <?php else: ?>
                                <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-gray-200 text-gray-500">admin only</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="/staff/growth/providers/<?= (int) $row['id'] ?>" class="text-brand-600 hover:text-brand-800 font-medium">Review</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
