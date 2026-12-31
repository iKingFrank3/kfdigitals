<?php
/** Staff — growth orders + reconciliation. Data: $rows, $stats, $status */
$fmt = static fn (int $cents): string => '$' . number_format($cents / 100, 2);
?>

<div class="flex items-center justify-between mb-4 flex-wrap gap-3">
    <h1 class="text-xl font-bold text-gray-100">Growth orders</h1>
    <form method="get" class="flex items-center gap-2 text-sm">
        <select name="status" class="border border-white/15 rounded-lg px-2 py-1.5">
            <option value="">All statuses</option>
            <?php foreach (['pending','processing','paid','fulfilled','cancelled','failed','refund_pending','refunded','partially_refunded','disputed','review'] as $s): ?>
                <option value="<?= esc($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= esc(ucfirst(str_replace('_',' ',$s))) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="px-3 py-1.5 rounded-lg gradient-accent text-xs font-semibold">Filter</button>
    </form>
</div>

<div class="bg-blue-500/15 border border-blue-500/30 rounded-lg px-4 py-2.5 text-xs text-blue-300 mb-4">
    All figures below come from the verified payment ledger (Stripe test mode until owner approval).
    Revenue is net of refunds and dispute debits. No card data is ever stored or displayed.
</div>

<?php if ($msg = session()->getFlashdata('success')): ?>
    <div class="bg-emerald-500/15 border border-emerald-500/30 rounded-lg px-4 py-2.5 text-xs text-emerald-300 mb-4 break-all"><?= esc($msg) ?></div>
<?php endif; ?>
<?php if ($msg = session()->getFlashdata('error')): ?>
    <div class="bg-red-500/15 border border-red-500/30 rounded-lg px-4 py-2.5 text-xs text-red-300 mb-4"><?= esc($msg) ?></div>
<?php endif; ?>

<?php if ($can('growth_orders.manage')): ?>
<details class="bg-white/5 border border-white/10 rounded-xl mb-5">
    <summary class="px-4 py-3 text-sm font-semibold text-gray-200 cursor-pointer select-none">
        Issue website package quote
    </summary>
    <form method="post" action="/staff/growth/quotes" class="px-4 pb-4 pt-1 grid md:grid-cols-2 gap-3 text-sm">
        <?= csrf_field() ?>
        <label class="block">
            <span class="text-xs text-gray-500">CRM prospect lead ID</span>
            <input type="number" name="prospect_lead_id" required min="1"
                   class="mt-1 w-full border border-white/15 rounded-lg px-2 py-1.5">
        </label>
        <label class="block">
            <span class="text-xs text-gray-500">Source draft ID</span>
            <input type="number" name="draft_id" required min="1"
                   class="mt-1 w-full border border-white/15 rounded-lg px-2 py-1.5">
        </label>
        <label class="block">
            <span class="text-xs text-gray-500">Amount (USD)</span>
            <input type="number" name="amount_dollars" required min="0" step="0.01"
                   oninput="this.form.amount_cents.value = Math.round(this.value * 100)"
                   class="mt-1 w-full border border-white/15 rounded-lg px-2 py-1.5">
            <input type="hidden" name="amount_cents" value="0">
        </label>
        <label class="block">
            <span class="text-xs text-gray-500">Catalog ID (optional)</span>
            <input type="number" name="catalog_id" min="1"
                   class="mt-1 w-full border border-white/15 rounded-lg px-2 py-1.5">
        </label>
        <label class="block md:col-span-2">
            <span class="text-xs text-gray-500">Written scope — frozen into the immutable offer, shown to the buyer</span>
            <textarea name="scope" required rows="3"
                      class="mt-1 w-full border border-white/15 rounded-lg px-2 py-1.5"
                      placeholder="e.g. 5-page growth website, copy polish, contact form, 2 revision rounds, 4-week delivery"></textarea>
        </label>
        <div class="md:col-span-2 flex items-center gap-3">
            <button class="px-4 py-2 rounded-lg bg-emerald-500/20 text-white text-sm font-semibold hover:bg-emerald-500/30">
                Issue offer link
            </button>
            <span class="text-xs text-gray-400">Offer expires in 14 days. Issued offers are immutable — revoke and re-issue to change terms.</span>
        </div>
    </form>
</details>
<?php endif; ?>

<?php if (! empty($stats)): ?>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
    <?php foreach ($stats as $s): ?>
        <div class="bg-white/5 border border-white/10 rounded-xl p-4">
            <div class="text-xs text-gray-500 uppercase tracking-wide"><?= esc(str_replace('_', ' ', (string) $s['purpose'])) ?></div>
            <div class="text-lg font-bold text-gray-100"><?= esc($fmt((int) $s['net_cents'])) ?></div>
            <div class="text-xs text-gray-400"><?= (int) $s['orders'] ?> order(s) net</div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="bg-white/5 border border-white/10 rounded-xl overflow-hidden">
    <?php if (empty($rows)): ?>
        <div class="p-8 text-center text-sm text-gray-500">No growth orders yet.</div>
    <?php else: ?>
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-white/5 text-left text-xs text-gray-500">
                <th class="px-4 py-2.5">Order</th>
                <th class="px-4 py-2.5">Purpose</th>
                <th class="px-4 py-2.5">Buyer</th>
                <th class="px-4 py-2.5">Expected</th>
                <th class="px-4 py-2.5">Net paid</th>
                <th class="px-4 py-2.5">Status</th>
                <th class="px-4 py-2.5">Created</th>
                <th class="px-4 py-2.5"></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
                <?php
                $badge = match ($r['status']) {
                    'fulfilled' => 'bg-emerald-500/15 text-emerald-300',
                    'paid'      => 'bg-blue-500/20 text-blue-300',
                    'review', 'disputed' => 'bg-red-500/15 text-red-300',
                    'refunded', 'partially_refunded', 'cancelled', 'failed' => 'bg-white/10 text-gray-400',
                    default     => 'bg-amber-500/15 text-amber-300',
                };
                ?>
                <tr class="border-t border-white/5">
                    <td class="px-4 py-2.5 font-mono text-xs"><?= esc(substr((string) $r['public_id'], 0, 12)) ?></td>
                    <td class="px-4 py-2.5"><?= esc(str_replace('_', ' ', (string) ($r['purpose'] ?? '—'))) ?></td>
                    <td class="px-4 py-2.5 text-xs"><?= esc((string) ($r['buyer_email'] ?? '—')) ?></td>
                    <td class="px-4 py-2.5"><?= esc($fmt((int) $r['expected_amount_cents'])) ?></td>
                    <td class="px-4 py-2.5 font-semibold"><?= esc($fmt((int) $r['net_paid'])) ?></td>
                    <td class="px-4 py-2.5">
                        <span class="inline-flex px-2 py-0.5 rounded-lg text-xs font-medium <?= $badge ?>">
                            <?= esc(str_replace('_', ' ', (string) $r['status'])) ?>
                        </span>
                        <?php if (! empty($r['review_reason'])): ?>
                            <div class="text-xs text-red-300 mt-0.5"><?= esc((string) $r['review_reason']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-2.5 text-xs text-gray-500"><?= esc(substr((string) $r['created_at'], 0, 16)) ?></td>
                    <td class="px-4 py-2.5"><a class="text-blue-300 text-xs font-semibold" href="/staff/growth/orders/<?= (int) $r['id'] ?>">Detail</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
