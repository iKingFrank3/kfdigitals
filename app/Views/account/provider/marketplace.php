<?php
/** Account — provider marketplace. Data: $profile, $leads[] (P5 wires real previews) */
?>
<div class="max-w-4xl mx-auto py-8 px-4">
    <h1 class="text-2xl font-bold text-gray-900 mb-2">Lead marketplace</h1>
    <p class="text-gray-500 text-sm mb-6">
        Customer requests in markets where you are eligible. Lead previews are anonymized —
        contact details are only revealed for a lead you explicitly purchase, one provider per lead.
    </p>

    <?php if ($profile['status'] !== 'approved'): ?>
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 text-sm text-amber-900">
            <strong>Verification required.</strong> Your provider profile is currently
            <strong><?= esc($profile['status']) ?></strong>. Once verified and your coverage is
            approved with fresh capacity, eligible customer requests will appear here automatically.
        </div>
    <?php elseif (empty($leads)): ?>
        <div class="bg-white border border-gray-200 rounded-xl p-8 text-center shadow-sm">
            <div class="text-gray-400 text-4xl mb-3"><i class="fa-solid fa-inbox"></i></div>
            <h2 class="font-semibold text-gray-800 mb-1">No leads available right now</h2>
            <p class="text-sm text-gray-500 max-w-md mx-auto">
                There are currently no open customer requests matching your eligible coverage.
                This is the real state of the marketplace — we never show simulated or recycled
                leads. New requests appear here as consumers submit them.
            </p>
        </div>
    <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($leads as $lead): ?>
                <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-4 flex-wrap">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-gray-900"><?= esc($lead['service_key']) ?></span>
                                <span class="text-xs text-gray-500"><?= esc($lead['market_label'] ?? '') ?></span>
                            </div>
                            <div class="text-sm text-gray-600 mt-1">
                                <?= esc($lead['city'] . ', ' . $lead['state_code']) ?>
                                &middot; <span class="capitalize"><?= esc($lead['urgency']) ?></span>
                                &middot; <?= esc(substr((string) $lead['created_at'], 0, 10)) ?>
                            </div>
                            <?php if ((string) ($lead['public_scope'] ?? '') !== ''): ?>
                                <p class="text-sm text-gray-700 mt-2"><?= esc($lead['public_scope']) ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="inline-flex px-2.5 py-1 rounded-lg text-xs font-medium bg-emerald-100 text-emerald-800 shrink-0">
                            <?= esc($lead['status']) ?>
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mt-3">
                        Anonymous preview — contact details are never shown before an exclusive assignment.
                        Lead purchasing is not open yet; these previews show real demand in your coverage.
                    </p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
