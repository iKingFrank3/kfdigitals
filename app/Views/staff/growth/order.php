<?php
/** Staff — growth order detail. Data: $order, $events, $leadEvents, $facts */
$fmt = static fn (int $cents): string => '$' . number_format($cents / 100, 2);
$offer = (array) ($order['offer'] ?? []);
?>

<div class="flex items-center justify-between mb-4">
    <h1 class="text-xl font-bold text-gray-100">Order <span class="font-mono text-base"><?= esc((string) $order['public_id']) ?></span></h1>
    <a href="/staff/growth/orders" class="text-sm text-blue-300">&larr; All orders</a>
</div>

<div class="grid md:grid-cols-2 gap-4 items-start">
    <div class="bg-white/5 border border-white/10 rounded-xl p-5">
        <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Order state</h2>
        <table class="w-full text-sm">
            <tr><td class="py-1.5 text-gray-500 w-36">Status</td><td class="font-semibold"><?= esc(str_replace('_', ' ', (string) $order['status'])) ?></td></tr>
            <tr><td class="py-1.5 text-gray-500">Purpose</td><td><?= esc(str_replace('_', ' ', (string) ($offer['purpose'] ?? '—'))) ?></td></tr>
            <tr><td class="py-1.5 text-gray-500">Expected</td><td><?= esc($fmt((int) $order['expected_amount_cents'])) ?> USD</td></tr>
            <tr><td class="py-1.5 text-gray-500">Net paid</td><td class="font-semibold"><?= esc($fmt((int) $order['net_paid'])) ?> USD</td></tr>
            <tr><td class="py-1.5 text-gray-500">Created</td><td class="text-xs"><?= esc((string) $order['created_at']) ?> UTC</td></tr>
            <?php if (! empty($order['paid_at'])): ?>
                <tr><td class="py-1.5 text-gray-500">Paid</td><td class="text-xs"><?= esc((string) $order['paid_at']) ?> UTC</td></tr>
            <?php endif; ?>
            <?php if (! empty($order['fulfilled_at'])): ?>
                <tr><td class="py-1.5 text-gray-500">Fulfilled</td><td class="text-xs"><?= esc((string) $order['fulfilled_at']) ?> UTC</td></tr>
            <?php endif; ?>
            <?php if (! empty($order['fulfilled_site_id'])): ?>
                <tr><td class="py-1.5 text-gray-500">Site</td><td class="text-xs font-mono">user_templates #<?= (int) $order['fulfilled_site_id'] ?></td></tr>
            <?php endif; ?>
            <?php if (! empty($order['review_reason'])): ?>
                <tr><td class="py-1.5 text-gray-500 align-top">Review reason</td><td class="text-xs text-red-300"><?= esc((string) $order['review_reason']) ?></td></tr>
            <?php endif; ?>
        </table>

        <?php if (! empty($facts['label'])): ?>
            <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mt-5 mb-2">Offer facts (immutable snapshot)</h2>
            <div class="text-sm font-medium text-gray-200 mb-1"><?= esc((string) $facts['label']) ?></div>
            <?php if (! empty($facts['scope'])): ?>
                <p class="text-xs text-gray-400 whitespace-pre-wrap"><?= esc((string) $facts['scope']) ?></p>
            <?php endif; ?>
            <div class="text-xs text-gray-400 mt-2 font-mono">hash <?= esc(substr((string) ($offer['snapshot_hash'] ?? ''), 0, 24)) ?></div>
        <?php endif; ?>
    </div>

    <div class="space-y-4">
        <div class="bg-white/5 border border-white/10 rounded-xl p-5">
            <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Payment ledger</h2>
            <?php if (empty($order['ledger'])): ?>
                <p class="text-sm text-gray-500">No ledger entries yet.</p>
            <?php else: ?>
                <table class="w-full text-sm">
                    <?php foreach ($order['ledger'] as $l): ?>
                        <tr class="border-t border-white/5">
                            <td class="py-1.5 text-xs"><?= esc(str_replace('_', ' ', (string) $l['action'])) ?></td>
                            <td class="py-1.5 text-xs text-right font-semibold <?= ((int) $l['amount_cents']) < 0 ? 'text-red-300' : 'text-emerald-300' ?>">
                                <?= ((int) $l['amount_cents']) < 0 ? '−' : '+' ?><?= esc($fmt(abs((int) $l['amount_cents']))) ?>
                            </td>
                            <td class="py-1.5 text-xs text-gray-400 text-right font-mono"><?= esc(substr((string) $l['stripe_object_id'], 0, 18)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>

        <?php if (! empty($events)): ?>
        <div class="bg-white/5 border border-white/10 rounded-xl p-5">
            <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Webhook processing</h2>
            <table class="w-full text-xs">
                <?php foreach ($events as $e): ?>
                    <tr class="border-t border-white/5">
                        <td class="py-1.5 font-mono"><?= esc(substr((string) $e['event_id'], 0, 20)) ?></td>
                        <td class="py-1.5"><?= esc((string) $e['type']) ?></td>
                        <td class="py-1.5">
                            <span class="inline-flex px-1.5 py-0.5 rounded <?= $e['growth_processing_state'] === 'done' ? 'bg-emerald-500/15 text-emerald-300' : ($e['growth_processing_state'] === 'dead' ? 'bg-red-500/15 text-red-300' : 'bg-amber-500/15 text-amber-300') ?>">
                                <?= esc((string) $e['growth_processing_state']) ?>
                            </span>
                            <?php if ((int) ($e['growth_attempts'] ?? 0) > 1): ?>
                                <span class="text-gray-400">×<?= (int) $e['growth_attempts'] ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <?php endif; ?>

        <?php if (! empty($leadEvents)): ?>
        <div class="bg-white/5 border border-white/10 rounded-xl p-5">
            <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Lead lifecycle</h2>
            <table class="w-full text-xs">
                <?php foreach ($leadEvents as $le): ?>
                    <tr class="border-t border-white/5">
                        <td class="py-1.5"><?= esc((string) $le['event_type']) ?></td>
                        <td class="py-1.5 text-gray-500"><?= esc((string) ($le['reason_code'] ?? '')) ?></td>
                        <td class="py-1.5 text-gray-400 text-right"><?= esc((string) $le['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
