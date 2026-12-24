<?php /** /staff/customers — list + search. Vars: $customers, $q */ ?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl font-bold">Customers</h1>
        <form method="get" action="/staff/customers" class="flex gap-2">
            <input name="q" value="<?= esc($q ?? '', 'attr') ?>" placeholder="Search email, name, username…" class="!w-64 !py-2 text-sm">
            <button class="px-4 py-2 rounded-xl gradient-accent text-sm font-semibold">Search</button>
        </form>
    </div>
    <div class="glass rounded-2xl p-5">
        <table class="std">
            <thead><tr><th>Customer</th><th>Email</th><th>Username</th><th>Plan</th><th>Sites</th><th>Joined</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
            <tr>
                <td class="font-semibold"><?= esc(trim($c['first_name'] . ' ' . $c['last_name']) ?: '—') ?></td>
                <td><?= esc($c['email']) ?></td>
                <td class="text-gray-500"><?= esc($c['username']) ?></td>
                <td class="text-gray-400"><?= esc($c['hosting_tier'] ?? '—') ?></td>
                <td><?= (int) $c['sites'] ?></td>
                <td class="text-gray-500"><?= esc(substr((string) $c['created_at'], 0, 10)) ?></td>
                <td><a href="/staff/customers/<?= (int) $c['id'] ?>" class="text-brand-300 hover:underline text-sm font-semibold">View →</a></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($customers)): ?><tr><td colspan="7" class="text-center text-gray-500 py-6">No customers found</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
