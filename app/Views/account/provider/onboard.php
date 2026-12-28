<?php
/** Account — provider onboarding. Data: $profile (null here) */
?>
<div class="max-w-2xl mx-auto py-8 px-4">
    <h1 class="text-2xl font-bold text-gray-900 mb-2">Become a service provider</h1>
    <p class="text-gray-600 mb-6">
        KF Digitals operates local-service marketplaces in select markets. As a verified provider,
        you can declare coverage in markets where you actually operate and receive customer referrals
        you choose to purchase. There are no subscriptions and no obligations — you only ever pay for
        a specific lead you explicitly buy.
    </p>
    <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm">
        <h2 class="font-semibold text-gray-900 mb-4">Your business</h2>
        <form id="provOnboard" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Business name *</label>
                <input name="business_name" required maxlength="190"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500"
                       placeholder="e.g. Yuma RV Repair LLC">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Public phone</label>
                    <input name="public_phone" maxlength="40"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"
                           placeholder="(928) 555-0100">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Public email</label>
                    <input name="public_email" type="email" maxlength="190"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"
                           placeholder="office@example.com">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Website</label>
                <input name="website_url" type="url" maxlength="2048"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"
                       placeholder="https://…">
            </div>
            <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 text-xs text-gray-600">
                Verification required: our team reviews every provider before any customer
                referral can reach you. You will declare your real service coverage next —
                coverage you can't actually serve will be rejected.
            </div>
            <button type="submit"
                    class="w-full bg-brand-600 hover:bg-brand-700 text-white font-medium rounded-lg px-4 py-2.5 text-sm transition-colors">
                Create provider profile
            </button>
            <p id="provMsg" class="text-sm hidden"></p>
        </form>
    </div>
</div>
<script>
document.getElementById('provOnboard').addEventListener('submit', async function (e) {
    e.preventDefault();
    const msg = document.getElementById('provMsg');
    const res = await fetch('/account/provider/onboard', {
        method: 'POST',
        body: new FormData(this),
        headers: {'X-Requested-With': 'XMLHttpRequest'}
    });
    const data = await res.json().catch(() => ({success: false, message: 'Request failed'}));
    msg.classList.remove('hidden');
    msg.textContent = data.message || (data.success ? 'Saved' : 'Something went wrong');
    msg.className = 'text-sm ' + (data.success ? 'text-green-700' : 'text-red-700');
    if (data.success) setTimeout(() => location.reload(), 900);
});
</script>
