<?php
/** Account — provider dashboard.
 *  Data: $profile, $coverage[], $credentials[], $markets[] (joinable) */
$statusColors = [
    'approved'  => 'bg-green-100 text-green-800',
    'pending'   => 'bg-amber-100 text-amber-800',
    'suspended' => 'bg-red-100 text-red-800',
    'rejected'  => 'bg-red-100 text-red-800',
    'retired'   => 'bg-gray-200 text-gray-600',
];
$pStatus = (string) $profile['status'];
?>
<div class="max-w-4xl mx-auto py-8 px-4 space-y-8">
    <div class="flex items-start justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900"><?= esc($profile['business_name']) ?></h1>
            <p class="text-gray-500 text-sm mt-1">Provider dashboard</p>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold <?= $statusColors[$pStatus] ?? 'bg-gray-100 text-gray-700' ?>">
            <?= esc(ucfirst($pStatus)) ?>
        </span>
    </div>

    <?php if ($pStatus === 'pending'): ?>
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-900">
            Your profile is under review. You can declare coverage and submit credentials now —
            they become effective only after verification.
        </div>
    <?php elseif ($pStatus === 'suspended'): ?>
        <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-sm text-red-900">
            Your provider profile is suspended. Contact support if you believe this is an error.
        </div>
    <?php elseif ($pStatus === 'rejected'): ?>
        <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-sm text-red-900">
            Your provider application was not approved.
            <?= ! empty($profile['review_notes']) ? 'Note: ' . esc($profile['review_notes']) : '' ?>
        </div>
    <?php endif; ?>

    <!-- Coverage -->
    <section class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm">
        <h2 class="font-semibold text-gray-900 mb-1">Market coverage</h2>
        <p class="text-sm text-gray-500 mb-4">
            Declare only markets you can actually serve. Capacity confirmation expires after
            <?= \App\Services\Growth\ProviderRegistry::CAPACITY_TTL_DAYS ?> days — stale capacity
            automatically removes you from lead eligibility.
        </p>

        <?php if (empty($coverage)): ?>
            <p class="text-sm text-gray-500 italic">No coverage declared yet.</p>
        <?php else: ?>
            <div class="space-y-3 mb-6">
                <?php foreach ($coverage as $cov): ?>
                    <div class="border border-gray-200 rounded-lg p-4 flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-medium text-gray-900 text-sm">
                                <?= esc($cov['service_name'] ?? 'Market') ?> — <?= esc($cov['geo_name'] ?? $cov['city'] ?? '') ?>
                            </div>
                            <div class="text-xs text-gray-500 mt-1">
                                <?= count($cov['coverage_decoded']['zips'] ?? []) ?> ZIPs
                                <?= ! empty($cov['coverage_decoded']['radius_miles']) ? '· ' . (int) $cov['coverage_decoded']['radius_miles'] . 'mi radius' : '' ?>
                                <?= $cov['max_leads_daily'] !== null ? '· max ' . (int) $cov['max_leads_daily'] . ' leads/day' : '' ?>
                            </div>
                            <div class="flex flex-wrap gap-2 mt-2">
                                <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium <?= $cov['status'] === 'approved' ? 'bg-green-100 text-green-800' : ($cov['status'] === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') ?>">
                                    coverage <?= esc($cov['status']) ?>
                                </span>
                                <?php if ($cov['capacity_fresh']): ?>
                                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">capacity available</span>
                                <?php elseif ($cov['capacity_state'] === 'unavailable'): ?>
                                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-gray-200 text-gray-600">unavailable</span>
                                <?php else: ?>
                                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-gray-200 text-gray-600">capacity stale — confirm below</span>
                                <?php endif; ?>
                                <?php if (! empty($cov['eligible'])): ?>
                                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-green-600 text-white">eligible for leads</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <form class="provCapacity flex gap-2" data-market="<?= (int) $cov['market_id'] ?>">
                            <input type="hidden" name="market_id" value="<?= (int) $cov['market_id'] ?>">
                            <button type="submit" data-available="1"
                                    class="text-xs bg-blue-600 hover:bg-blue-700 text-white rounded-lg px-3 py-1.5 font-medium">
                                Confirm capacity
                            </button>
                            <button type="submit" data-available="0"
                                    class="text-xs bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg px-3 py-1.5 font-medium">
                                Pause
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (! empty($markets) && in_array($pStatus, ['pending', 'approved'], true)): ?>
            <details class="border border-gray-200 rounded-lg">
                <summary class="px-4 py-3 text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-50">
                    Add coverage in a market
                </summary>
                <form id="provCoverage" class="px-4 pb-4 pt-2 space-y-3 border-t border-gray-100">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Market</label>
                        <select name="market_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            <?php foreach ($markets as $m): ?>
                                <option value="<?= (int) $m['id'] ?>">
                                    <?= esc($m['service_name']) ?> — <?= esc($m['geo_name'] ?? $m['city']) ?><?= $m['state_code'] ? ', ' . esc($m['state_code']) : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">ZIPs (comma-separated)</label>
                            <input name="zips" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" placeholder="85364, 85365">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Radius (miles)</label>
                            <input name="radius_miles" type="number" min="0" max="500" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Max leads/day</label>
                            <input name="max_leads_daily" type="number" min="0" max="1000" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Notes for reviewers</label>
                        <input name="notes" maxlength="500" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" placeholder="Service area details, crew size, constraints">
                    </div>
                    <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium rounded-lg px-4 py-2">
                        Save coverage
                    </button>
                    <p id="covMsg" class="text-xs hidden"></p>
                </form>
            </details>
        <?php endif; ?>
    </section>

    <!-- Credentials -->
    <section class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm">
        <h2 class="font-semibold text-gray-900 mb-1">Credentials</h2>
        <p class="text-sm text-gray-500 mb-4">
            Identity verification is required for all providers. Licensed trades (electrical, plumbing,
            HVAC, roofing, contracting) additionally require a verified license. Credential documents
            are never public.
        </p>
        <?php if (! empty($credentials)): ?>
            <div class="space-y-2 mb-4">
                <?php foreach ($credentials as $cr): ?>
                    <div class="flex items-center justify-between border border-gray-100 rounded-lg px-3 py-2 text-sm">
                        <span class="text-gray-800">
                            <?= esc(ucfirst($cr['credential_type'])) ?>
                            <?= $cr['issuer'] ? '· ' . esc($cr['issuer']) : '' ?>
                        </span>
                        <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium <?=
                            $cr['status'] === 'verified' ? 'bg-green-100 text-green-800'
                            : ($cr['status'] === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') ?>">
                            <?= esc($cr['status']) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-sm text-gray-500 italic mb-4">No credentials submitted yet.</p>
        <?php endif; ?>

        <details class="border border-gray-200 rounded-lg">
            <summary class="px-4 py-3 text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-50">Submit a credential</summary>
            <form id="provCred" class="px-4 pb-4 pt-2 space-y-3 border-t border-gray-100">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Type</label>
                        <select name="credential_type" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            <option value="identity">Identity</option>
                            <option value="business">Business registration</option>
                            <option value="license">Trade license</option>
                            <option value="insurance">Insurance</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Issuer</label>
                        <input name="issuer" maxlength="190" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" placeholder="e.g. Arizona ROC">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Reference / license number</label>
                        <input name="proof_ref" maxlength="255" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Expiry (if any)</label>
                        <input name="expires_at" type="date" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium rounded-lg px-4 py-2">Submit for review</button>
                <p id="credMsg" class="text-xs hidden"></p>
            </form>
        </details>
    </section>

    <!-- Marketplace entry -->
    <section class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="font-semibold text-gray-900">Lead marketplace</h2>
                <p class="text-sm text-gray-500">Browse anonymized customer requests in your eligible markets. You only pay for a lead you explicitly choose to buy.</p>
            </div>
            <div class="flex gap-2">
                <a href="/account/provider/rentals" class="bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 text-sm font-medium rounded-lg px-4 py-2">Your rentals</a>
                <a href="/account/provider/marketplace" class="bg-brand-600 hover:bg-brand-700 text-white text-sm font-medium rounded-lg px-4 py-2">Open marketplace</a>
            </div>
        </div>
    </section>
</div>

<script>
async function provPost(url, form, msgEl) {
    const res = await fetch(url, {method: 'POST', body: new FormData(form), headers: {'X-Requested-With': 'XMLHttpRequest'}});
    const data = await res.json().catch(() => ({success: false, message: 'Request failed'}));
    if (msgEl) {
        msgEl.classList.remove('hidden');
        msgEl.textContent = data.message || '';
        msgEl.className = 'text-xs ' + (data.success ? 'text-green-700' : 'text-red-700');
    }
    if (data.success) setTimeout(() => location.reload(), 900);
}
document.querySelectorAll('form.provCapacity').forEach(function (f) {
    f.addEventListener('submit', function (e) {
        e.preventDefault();
        const btn = e.submitter;
        const fd = new FormData(f);
        fd.set('available', btn && btn.dataset.available === '1' ? '1' : '0');
        fetch('/account/provider/coverage/confirm', {method: 'POST', body: fd, headers: {'X-Requested-With': 'XMLHttpRequest'}})
            .then(r => r.json()).then(d => { if (d.success) location.reload(); });
    });
});
const covForm = document.getElementById('provCoverage');
if (covForm) covForm.addEventListener('submit', e => { e.preventDefault(); provPost('/account/provider/coverage', covForm, document.getElementById('covMsg')); });
const credForm = document.getElementById('provCred');
if (credForm) credForm.addEventListener('submit', e => { e.preventDefault(); provPost('/account/provider/credentials', credForm, document.getElementById('credMsg')); });
</script>
