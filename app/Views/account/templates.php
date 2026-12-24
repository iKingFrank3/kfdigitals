<?php /** /account/templates. Vars: $templates, $currentId, $siteType, $newSite, $plans */
$typeLabel = ['landing-page' => 'Landing page', 'full-site' => 'Full site'];
?>
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-1"><?= !empty($newSite) ? 'Start a new site' : 'Templates' ?></h1>
    <?php if (!empty($newSite)): ?>
    <p class="text-sm text-gray-400 mb-4">Pick a template and a plan for your new site. Each site gets its own address and can be managed from the switcher in the sidebar.</p>
    <div class="glass rounded-2xl p-4 mb-6 flex flex-wrap items-center gap-3">
        <span class="text-xs text-gray-500 font-semibold">Plan for the new site:</span>
        <select id="nsPlan" class="!w-auto !py-1.5 text-sm">
            <?php foreach (($plans ?? []) as $p): $pm = (int) ($p['price_cents_monthly'] ?? $p['price_cents'] ?? 0); ?>
            <option value="<?= esc($p['slug']) ?>"><?= esc($p['name']) ?> — $<?= number_format($pm / 100, 0) ?>/mo</option>
            <?php endforeach; ?>
        </select>
        <select id="nsCycle" class="!w-auto !py-1.5 text-sm">
            <option value="monthly">Monthly</option>
            <option value="yearly">Yearly (2 months free)</option>
        </select>
    </div>
    <?php else: ?>
    <p class="text-sm text-gray-400 mb-2">Your current site is a <strong class="text-gray-300"><?= esc($typeLabel[$siteType] ?? $siteType) ?></strong>. Switching to another template of the same type is free — your brand details carry over, other content starts fresh.</p>
    <p class="text-xs text-gray-500 mb-6">Landing → full-site moves are handled as upgrades on <a href="/account/plan" class="text-brand-400 hover:underline">Plan &amp; Billing</a>.</p>
    <?php endif; ?>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($templates as $t): $cur = (int) $t['id'] === (int) $currentId; ?>
        <div class="glass rounded-2xl p-5 flex flex-col <?= $cur ? 'ring-2 ring-brand-500' : '' ?>">
            <div class="flex items-start justify-between gap-2 mb-2">
                <div>
                    <div class="font-bold"><?= esc($t['name']) ?></div>
                    <div class="text-[11px] text-gray-500"><?= esc($t['industry_name'] ?? 'General') ?> · <?= esc($typeLabel[$t['template_type']] ?? $t['template_type']) ?></div>
                </div>
                <?php if ($cur): ?><span class="px-2 py-0.5 rounded-full bg-brand-500/20 text-brand-300 text-[10px] font-bold shrink-0">CURRENT</span><?php endif; ?>
            </div>
            <p class="text-xs text-gray-400 leading-relaxed flex-1"><?= esc(mb_substr((string) ($t['description'] ?? ''), 0, 140)) ?></p>
            <div class="mt-4">
                <?php if (!empty($newSite)): ?>
                <button class="new-site-tpl w-full px-4 py-2 rounded-xl gradient-accent text-sm font-semibold" data-id="<?= (int) $t['id'] ?>" data-name="<?= esc($t['name'], 'attr') ?>">Start site with <?= esc($t['name']) ?></button>
                <?php elseif ($cur): ?>
                <a href="/account/site" class="block text-center px-4 py-2 rounded-xl bg-white/10 text-sm font-semibold">Edit</a>
                <?php elseif ($t['template_type'] === $siteType): ?>
                <button class="switch-tpl w-full px-4 py-2 rounded-xl gradient-accent text-sm font-semibold" data-id="<?= (int) $t['id'] ?>" data-name="<?= esc($t['name'], 'attr') ?>">Switch to this template</button>
                <?php else: ?>
                <a href="/account/plan" class="block text-center px-4 py-2 rounded-xl bg-white/10 hover:bg-white/15 text-sm font-semibold">Upgrade</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<script>
(function () {
    document.querySelectorAll('.new-site-tpl').forEach(function (b) {
        b.onclick = function () {
            var d = { template_id: b.dataset.id,
                      plan: (document.getElementById('nsPlan') || {}).value || 'starter',
                      billing_cycle: (document.getElementById('nsCycle') || {}).value || 'monthly' };
            if (!confirm('Start a new site with "' + b.dataset.name + '"? A checkout opens for the selected plan.')) return;
            acctPost('sites/checkout', d).then(function (r) {
                if (r.success && r.client_secret) { KFCheckout.open(r); return; }
                if (r.success && r.url) { location.href = r.url; return; }
                if (r.success) { acctToast(r.message, true); setTimeout(function(){location.href='/account'},900); return; }
                acctToast(r.message || 'Failed', false);
            });
        };
    });
    document.querySelectorAll('.switch-tpl').forEach(function (b) {
        b.onclick = function () {
            if (!confirm('Switch to "' + b.dataset.name + '"? Your business info carries over, but other page content resets to the template defaults. This goes live immediately.')) return;
            acctPost('templates/switch', { template_id: b.dataset.id }).then(function (r) {
                if (r.success) {
                    acctToast(r.message, true);
                    setTimeout(function () { location.href = '/account/site'; }, 800);
                } else {
                    acctToast(r.message || 'Failed', false);
                }
            });
        };
    });
})();
</script>
