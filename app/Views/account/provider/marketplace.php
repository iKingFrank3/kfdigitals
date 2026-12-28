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
                        <div class="shrink-0 text-right">
                            <span class="inline-flex px-2.5 py-1 rounded-lg text-xs font-medium bg-emerald-100 text-emerald-800">
                                <?= esc($lead['status']) ?>
                            </span>
                            <?php if (! empty($commerce) && ! empty($lead['price_cents'])): ?>
                                <div class="mt-2">
                                    <div class="text-sm font-semibold text-gray-900 mb-1">
                                        $<?= esc(number_format(((int) $lead['price_cents']) / 100, 2)) ?>
                                    </div>
                                    <button type="button"
                                            class="buy-lead px-3 py-1.5 rounded-lg bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800 disabled:opacity-50"
                                            data-lead="<?= (int) $lead['id'] ?>">
                                        Buy exclusive access
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <p class="text-xs text-gray-400 mt-3">
                        Anonymous preview — contact details are never shown before an exclusive assignment.
                        <?php if (empty($commerce)): ?>
                            Lead purchasing is not open yet; these previews show real demand in your coverage.
                        <?php elseif (empty($lead['price_cents'])): ?>
                            This market has not been priced by staff yet — purchase is unavailable.
                        <?php else: ?>
                            Exclusive purchase: one provider per lead, non-refundable after contact disclosure.
                        <?php endif; ?>
                    </p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (! empty($commerce)): ?>
<script>
(function () {
    var csrfName  = <?= json_encode(csrf_token()) ?>;
    var csrfHash  = <?= json_encode(csrf_hash()) ?>;
    document.querySelectorAll('.buy-lead').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (! window.confirm(
                'Buy exclusive access to this lead?\n\n' +
                'You will be the only provider who receives the contact details. ' +
                'The purchase is non-refundable once contact information is disclosed.'
            )) {
                return;
            }
            btn.disabled = true;
            btn.textContent = 'Reserving…';
            var body = new URLSearchParams();
            body.set('terms_accept', '1');
            body.set(csrfName, csrfHash);
            fetch('/account/provider/leads/' + encodeURIComponent(btn.getAttribute('data-lead')) + '/purchase', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                body: body.toString()
            }).then(function (res) {
                return res.json().then(function (data) { return { status: res.status, data: data }; });
            }).then(function (out) {
                if (out.status === 200 && out.data.checkout_url) {
                    window.location.assign(out.data.checkout_url);
                    return;
                }
                var msg = {
                    lead_already_reserved: 'Another provider just reserved this lead.',
                    lead_not_purchasable: 'This lead is no longer available.',
                    provider_capacity_exhausted: 'Your confirmed daily capacity for this market is reached.',
                    provider_not_eligible: 'Your coverage or verification no longer covers this market.',
                    payment_unavailable: 'Payment initialization failed — please try again.',
                    terms_required: 'Please accept the terms to purchase.'
                }[out.data.error] || 'Purchase could not be completed. Please try again.';
                window.alert(msg);
                btn.disabled = false;
                btn.textContent = 'Buy exclusive access';
            }).catch(function () {
                window.alert('Network error — please try again.');
                btn.disabled = false;
                btn.textContent = 'Buy exclusive access';
            });
        });
    });
})();
</script>
<?php endif; ?>
