<?php /** /account/settings. Vars: $user, $stripeConnect */ ?>
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-6">Settings</h1>

    <!-- Profile -->
    <div class="glass rounded-2xl p-6 mb-5">
        <h2 class="font-bold mb-4">Profile</h2>
        <form id="profileForm" class="space-y-4">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label">First name</label><input name="first_name" value="<?= esc($user['first_name'] ?? '') ?>"></div>
                <div><label class="field-label">Last name</label><input name="last_name" value="<?= esc($user['last_name'] ?? '') ?>"></div>
            </div>
            <div><label class="field-label">Phone</label><input name="phone" type="tel" value="<?= esc($user['phone'] ?? '') ?>"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label">Email</label><input value="<?= esc($user['email'] ?? '') ?>" disabled class="opacity-50 cursor-not-allowed"></div>
                <div><label class="field-label">Username</label><input value="<?= esc($user['username'] ?? '') ?>" disabled class="opacity-50 cursor-not-allowed"></div>
            </div>
            <button class="px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold">Save profile</button>
        </form>
    </div>

    <!-- Password -->
    <div class="glass rounded-2xl p-6 mb-5">
        <h2 class="font-bold mb-4">Change password</h2>
        <form id="pwForm" class="space-y-4">
            <div><label class="field-label">Current password</label><input type="password" name="current_password" required autocomplete="current-password"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label">New password</label><input type="password" name="new_password" required minlength="8" autocomplete="new-password"></div>
                <div><label class="field-label">Confirm new</label><input type="password" name="confirm_password" required minlength="8" autocomplete="new-password"></div>
            </div>
            <button class="px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold">Update password</button>
        </form>
    </div>

    <!-- Stripe Connect status (shop payouts) -->
    <div class="glass rounded-2xl p-6">
        <h2 class="font-bold mb-4">Payouts</h2>
        <?php if (!empty($stripeConnect['connected'])): ?>
        <div class="flex items-center gap-3 text-sm">
            <i class="fas fa-check-circle text-green-400"></i>
            <span class="text-gray-300">Stripe account connected<?= !empty($stripeConnect['payouts_enabled']) ? ' — payouts enabled' : ' — finish setup in Stripe to enable payouts' ?></span>
        </div>
        <?php else: ?>
        <p class="text-sm text-gray-400 mb-3">Connect a Stripe account to take payments in your site's shop.</p>
        <button id="stripeConnectBtn" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-sm font-semibold"><i class="fab fa-stripe-s mr-1"></i>Connect Stripe</button>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('profileForm').addEventListener('submit', function (e) {
    e.preventDefault();
    acctPost('settings/profile', Object.fromEntries(new FormData(e.target))).then(function (r) {
        acctToast(r.message || (r.success ? 'Saved' : 'Failed'), r.success);
    });
});
document.getElementById('pwForm').addEventListener('submit', function (e) {
    e.preventDefault();
    acctPost('settings/password', Object.fromEntries(new FormData(e.target))).then(function (r) {
        acctToast(r.message || (r.success ? 'Password updated' : 'Failed'), r.success);
        if (r.success) e.target.reset();
    });
});
document.getElementById('stripeConnectBtn')?.addEventListener('click', function () {
    acctPost('shop/connect', {}).then(function (r) {
        if (r.success && r.url) location.href = r.url;
        else acctToast(r.message || 'Could not start Stripe Connect', false);
    });
});
</script>
