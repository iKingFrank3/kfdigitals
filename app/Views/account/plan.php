<?php
/** /account/plan. Vars: $plan,$cycle,$plans,$planRows,$services,$bought,
 *  $hasSub,$hasCard,$fullTpl,$fullPrice,$isLanding,$purchases */
$d = static fn (int $c) => \App\Services\PricingService::dollars($c);
$cur = $plan ?? 'starter';
$cy  = $cycle ?? 'monthly';
?>
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-1">Plan &amp; Billing</h1>
    <p class="text-sm text-gray-400 mb-6">Change your plan, manage payment methods, or add done-for-you services.</p>

    <?php if (isset($_GET['upgraded']) || isset($_GET['service']) || isset($_GET['upgraded_full'])): ?>
    <div class="mb-5 px-4 py-3 rounded-xl bg-green-500/10 border border-green-500/30 text-sm text-green-300"><i class="fas fa-check-circle mr-2"></i>Payment received — your account updates in a moment.</div>
    <?php endif; ?>

    <!-- Plan picker -->
    <div class="glass rounded-2xl p-6 mb-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-bold">Your plan</h2>
            <div class="flex bg-white/5 rounded-lg p-1 text-xs font-semibold" id="cycleToggle">
                <button class="px-3 py-1.5 rounded-md <?= $cy === 'monthly' ? 'bg-white/15' : '' ?>" data-cy="monthly">Monthly</button>
                <button class="px-3 py-1.5 rounded-md <?= $cy === 'yearly' ? 'bg-white/15' : '' ?>" data-cy="yearly">Yearly <span class="text-green-400">2 mo free</span></button>
            </div>
        </div>
        <div class="grid sm:grid-cols-3 gap-3" id="planCards">
            <?php foreach ($plans as $slug => $p):
                $cents = $cy === 'yearly' ? (int) ($p['yearly_price_cents'] ?? 0) : (int) ($p['price_cents'] ?? 0);
            ?>
            <button type="button" class="plan-card text-left border-2 rounded-xl p-4 transition-colors <?= $slug === $cur ? 'border-brand-500 bg-brand-500/10' : 'border-white/10 hover:border-white/25' ?>" data-plan="<?= esc($slug) ?>"
                data-m="<?= (int) ($p['price_cents'] ?? 0) ?>" data-y="<?= (int) ($p['yearly_price_cents'] ?? 0) ?>">
                <div class="flex items-center justify-between">
                    <span class="font-bold"><?= esc($p['name']) ?></span>
                    <?php if ($slug === $cur): ?><span class="text-[10px] px-2 py-0.5 rounded-full bg-brand-500/20 text-brand-300 font-semibold">CURRENT</span><?php endif; ?>
                </div>
                <div class="price text-lg font-bold mt-1"><?= $cents > 0 ? esc($d($cents)) . ($cy === 'yearly' ? '/yr' : '/mo') : 'Free' ?></div>
                <div class="text-xs text-gray-400 mt-2 leading-relaxed"><?= esc($p['description'] ?? '') ?></div>
            </button>
            <?php endforeach; ?>
        </div>
        <div class="flex items-center gap-3 mt-4">
            <button id="applyPlan" class="px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold disabled:opacity-40" disabled>Apply change</button>
            <span class="text-xs text-gray-500" id="planHint"></span>
        </div>
    </div>

    <!-- Billing account -->
    <div class="glass rounded-2xl p-6 mb-5">
        <h2 class="font-bold mb-2">Payment methods &amp; invoices</h2>
        <p class="text-sm text-gray-400 mb-4">Update your card, download invoices, or cancel — handled securely by Stripe.</p>
        <?php if ($hasCard): ?>
        <button id="portalBtn" class="px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-sm font-semibold"><i class="fas fa-external-link-alt mr-2"></i>Open Billing Portal</button>
        <?php else: ?>
        <p class="text-xs text-gray-500">No billing account yet — one is created when you buy a plan or service.</p>
        <?php endif; ?>
    </div>

    <?php if (!empty($hosting)): ?>
    <!-- Growth hosting entitlements — separate from website ownership (T2.6) -->
    <div class="glass rounded-2xl p-6 mb-5">
        <h2 class="font-bold mb-3">Website hosting packages</h2>
        <p class="text-xs text-gray-500 mb-4">Hosting is independent of your website purchase — cancelling hosting never removes your site, copy, or export rights.</p>
        <div class="space-y-2">
            <?php foreach ($hosting as $h): ?>
            <div class="flex items-center gap-3 rounded-xl border border-white/5 px-4 py-3">
                <div class="flex-1">
                    <div class="font-semibold text-sm"><?= esc($h['package']) ?></div>
                    <div class="text-xs text-gray-500">
                        <?= !empty($h['comp_until']) ? 'Included with domain purchase until ' . esc(substr((string) $h['comp_until'], 0, 10)) : 'Active' ?>
                    </div>
                </div>
                <button class="cancelHosting text-xs text-red-400/70 hover:text-red-400" data-id="<?= (int) $h['id'] ?>">Cancel</button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Subscription cancellation — plain, online, no retention friction -->
    <?php if (!empty($hasSub)): ?>
    <div class="glass rounded-2xl p-6 mb-5" id="cancelCard">
        <?php if (!empty($cancelUntil)): ?>
        <div class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl bg-amber-500/20 text-amber-300 flex items-center justify-center shrink-0"><i class="fas fa-calendar-times"></i></div>
            <div class="flex-1">
                <h2 class="font-bold">Cancellation scheduled</h2>
                <p class="text-sm text-gray-400 mt-1">Your subscription is canceled and will not renew. You keep paid access until <b class="text-gray-200"><?= esc($cancelUntil) ?></b>; after that your site stays live on the free Starter plan. A confirmation was emailed to you.</p>
                <button id="resumeBtn" class="mt-3 px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold">Keep my plan — undo cancellation</button>
            </div>
        </div>
        <?php else: ?>
        <h2 class="font-bold mb-2">Cancel subscription</h2>
        <p class="text-sm text-gray-400 mb-4">Cancel online any time — no fees, no calls, no hoops. You keep paid access until the end of your current billing period, and your website stays live on the free Starter plan after that. See the <a href="/subscription-terms" target="_blank" class="text-brand-400 underline">Subscription Terms</a> and <a href="/refund-policy" target="_blank" class="text-brand-400 underline">Refund Policy</a>.</p>
        <div id="cancelStep1">
            <button id="cancelAsk" class="px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-sm font-semibold text-gray-300">Cancel my subscription</button>
        </div>
        <div id="cancelStep2" class="hidden rounded-xl border border-red-500/30 bg-red-500/5 p-4">
            <p class="text-sm text-gray-300 mb-3">Confirm cancellation? Your plan stays active until the end of the paid period — nothing is deleted and your site stays online on the free plan.</p>
            <div class="flex items-center gap-3">
                <button id="cancelConfirm" class="px-5 py-2.5 rounded-xl bg-red-500/80 hover:bg-red-500 text-sm font-semibold">Yes, cancel at period end</button>
                <button id="cancelNevermind" class="px-4 py-2.5 rounded-xl text-sm text-gray-400 hover:text-white">Never mind</button>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- DFY services -->
    <?php if (!empty($services)): ?>
    <div class="glass rounded-2xl p-6 mb-5">
        <h2 class="font-bold mb-4">Done-for-you services <span class="text-xs font-normal text-gray-500">one-time</span></h2>
        <div class="space-y-2">
            <?php foreach ($services as $s): $owned = in_array($s['slug'], $bought ?? [], true); ?>
            <label class="svc-row flex items-center gap-3 px-4 py-3.5 rounded-xl border transition-colors <?= $owned
                ? 'border-green-500/30 bg-green-500/5'
                : 'border-white/10 hover:border-white/25 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-500/10 cursor-pointer' ?>">
                <?php if ($owned): ?>
                <i class="fas fa-check-circle text-green-400"></i>
                <?php else: ?>
                <input type="checkbox" class="svc-ck" value="<?= esc($s['slug']) ?>" data-cents="<?= (int) $s['price_cents'] ?>">
                <?php endif; ?>
                <span class="flex-1 min-w-0">
                    <span class="block text-sm font-semibold"><?= esc($s['name']) ?></span>
                    <span class="block text-xs text-gray-400 mt-0.5 leading-relaxed"><?= esc($s['description'] ?? '') ?></span>
                    <?php $sl = (int) ($s['price_cents_landing'] ?? 0); $sf = (int) ($s['price_cents_full'] ?? 0);
                    if ($sl !== $sf && $sl > 0 && $sf > 0): ?>
                    <span class="block text-xs text-gray-500 mt-0.5">Landing <?= esc($d($sl)) ?> · Full site <?= esc($d($sf)) ?></span>
                    <?php endif; ?>
                </span>
                <span class="text-sm font-bold shrink-0"><?= esc($d((int) $s['price_cents'])) ?></span>
            </label>
            <?php endforeach; ?>
        </div>
        <div class="flex items-center gap-3 mt-4">
            <button id="buyServices" class="px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold disabled:opacity-40" disabled>Buy selected</button>
            <span class="text-xs text-gray-500" id="svcTotal"></span>
        </div>
    </div>
    <?php endif; ?>

    <!-- Landing → full upgrade -->
    <?php if (!empty($isLanding) && !empty($fullTpl)): ?>
    <div class="glass rounded-2xl p-6 mb-5">
        <div class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl gradient-accent flex items-center justify-center shrink-0"><i class="fas fa-expand-arrows-alt"></i></div>
            <div class="flex-1">
                <h2 class="font-bold">Grow into a full site</h2>
                <p class="text-sm text-gray-400 mt-1">Upgrade <?= esc($site['template_name'] ?? 'your landing page') ?> to <b class="text-gray-200"><?= esc($fullTpl['name']) ?></b> — your content carries over and you get multiple pages.</p>
                <button id="upgradeBtn" class="mt-3 px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold">Upgrade — <?= esc($d((int) $fullPrice)) ?></button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Purchase history -->
    <?php if (!empty($purchases)):
        $stBadge = ['purchased' => 'bg-white/10 text-gray-300', 'requested' => 'bg-amber-500/20 text-amber-300', 'in_progress' => 'bg-brand-500/20 text-brand-300', 'done' => 'bg-green-500/20 text-green-300'];
        $stLabel = ['purchased' => 'Submit brief', 'requested' => 'Brief received', 'in_progress' => 'In progress', 'done' => 'Done'];
        $intakeFields = [
            'dfy-content' => [['pages', 'Which pages need copy? (e.g. home, services, about)'], ['tone', 'Tone/style (friendly, professional, luxury…)']],
            'dfy-brand'   => [['vibe', 'Brand vibe + industry context'], ['colors', 'Colors you like/dislike']],
            'dfy-domain'  => [['domain', 'Desired domain name(s)']],
            'dfy-seo'     => [['gbp', 'Google Business Profile link (if you have one)'], ['areas', 'Areas you serve (towns, neighborhoods)'], ['access', 'Best email for Search Console setup']],
        ];
    ?>
    <div class="glass rounded-2xl p-6">
        <h2 class="font-bold mb-3">Purchases</h2>
        <div class="space-y-2 text-sm">
            <?php foreach ($purchases as $p):
                $st = (string) ($p['status'] ?? 'purchased');
                $isSvc = $p['kind'] === 'service'; ?>
            <div class="rounded-xl <?= $isSvc ? 'border border-white/5 px-3 py-2.5' : '' ?>">
                <div class="flex items-center justify-between gap-3 text-gray-300">
                    <span><?= esc($p['kind'] === 'upgrade_full' ? 'Full-site upgrade' : $p['slug']) ?></span>
                    <span class="flex items-center gap-2 text-gray-500 shrink-0">
                        <?= esc($d((int) $p['amount_cents'])) ?> · <?= esc(substr((string) $p['created_at'], 0, 10)) ?>
                        <?php if ($isSvc): ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $stBadge[$st] ?? $stBadge['purchased'] ?>"><?= esc($stLabel[$st] ?? strtoupper($st)) ?></span>
                        <?php endif; ?>
                    </span>
                </div>
                <?php if ($isSvc && $st === 'purchased'): ?>
                <button class="intake-toggle text-xs text-brand-300 hover:text-brand-400 font-semibold mt-1.5" data-pid="<?= (int) $p['id'] ?>">Submit brief →</button>
                <form class="intake-form hidden mt-2 space-y-2" data-pid="<?= (int) $p['id'] ?>">
                    <?php foreach (($intakeFields[$p['slug']] ?? []) as [$fk, $fl]): ?>
                    <input class="intake-f" data-key="<?= esc($fk) ?>" placeholder="<?= esc($fl, 'attr') ?>" maxlength="2000">
                    <?php endforeach; ?>
                    <textarea class="intake-notes" rows="2" placeholder="Anything else we should know?" maxlength="2000"></textarea>
                    <button class="px-4 py-1.5 rounded-lg gradient-accent text-xs font-semibold">Send brief</button>
                </form>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
(function () {
    // --- DFY intake briefs --------------------------------------------
    document.querySelectorAll('.intake-toggle').forEach(function (b) {
        b.onclick = function () {
            var form = document.querySelector('.intake-form[data-pid="' + b.dataset.pid + '"]');
            if (form) form.classList.toggle('hidden');
        };
    });
    document.querySelectorAll('.intake-form').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            var d = { purchase_id: f.dataset.pid, notes: f.querySelector('.intake-notes').value };
            f.querySelectorAll('.intake-f').forEach(function (i) {
                d['fields[' + i.dataset.key + ']'] = i.value;
            });
            acctPost('services/intake', d).then(function (r) {
                acctToast(r.message || '', r.success);
                if (r.success) setTimeout(function () { location.reload(); }, 1200);
            });
        });
    });

    var cur = <?= json_encode($cur) ?>, curCycle = <?= json_encode($cy) ?>;
    var sel = cur, selCycle = curCycle;
    var fmt = function (c) { return '$' + (c / 100).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }); };

    function refresh() {
        document.querySelectorAll('.plan-card').forEach(function (el) {
            el.classList.toggle('border-brand-500', el.dataset.plan === sel);
            el.classList.toggle('bg-brand-500/10', el.dataset.plan === sel);
            el.classList.toggle('border-white/10', el.dataset.plan !== sel);
            var c = +(selCycle === 'yearly' ? el.dataset.y : el.dataset.m);
            el.querySelector('.price').textContent = c > 0 ? fmt(c) + (selCycle === 'yearly' ? '/yr' : '/mo') : 'Free';
        });
        var changed = sel !== cur || selCycle !== curCycle;
        document.getElementById('applyPlan').disabled = !changed;
        document.getElementById('planHint').textContent =
            !changed ? '' :
            sel === 'starter' ? 'Downgrades apply at the end of your billing period.' :
            'Prorated charges apply immediately to your card on file.';
    }
    document.getElementById('planCards').addEventListener('click', function (e) {
        var el = e.target.closest('.plan-card'); if (!el) return;
        sel = el.dataset.plan; refresh();
    });
    document.getElementById('cycleToggle').addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b) return;
        selCycle = b.dataset.cy;
        this.querySelectorAll('button').forEach(function (x) { x.classList.toggle('bg-white/15', x === b); });
        refresh();
    });
    document.getElementById('applyPlan').addEventListener('click', function () {
        var btn = this; btn.disabled = true;
        acctPost('plan/change', { plan: sel, billing_cycle: selCycle }).then(function (r) {
            if (r.client_secret || r.checkout_url) {
                KFCheckout.open(r, { onClose: function () { btn.disabled = false; } });
                return;
            }
            acctToast(r.message || (r.success ? 'Plan updated' : 'Failed'), r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 1200);
            else btn.disabled = false;
        });
    });
    document.getElementById('portalBtn')?.addEventListener('click', function () {
        acctPost('billing-portal', {}).then(function (r) {
            if (r.url) location.href = r.url; else acctToast(r.message || 'Failed', false);
        });
    });
    // --- Cancellation — one click in, one confirm, done ---------------
    document.querySelectorAll('.cancelHosting').forEach(function (b) {
        b.addEventListener('click', function () {
            if (!confirm('Cancel this hosting package? Your website purchase and exports are unaffected.')) return;
            acctPost('plan/hosting/cancel', { entitlement_id: b.dataset.id }).then(function (r) {
                acctToast(r.message || '', r.success); if (r.success) setTimeout(function(){location.reload()},1200);
            });
        });
    });
    document.getElementById('cancelAsk')?.addEventListener('click', function () {
        document.getElementById('cancelStep1').classList.add('hidden');
        document.getElementById('cancelStep2').classList.remove('hidden');
    });
    document.getElementById('cancelNevermind')?.addEventListener('click', function () {
        document.getElementById('cancelStep2').classList.add('hidden');
        document.getElementById('cancelStep1').classList.remove('hidden');
    });
    document.getElementById('cancelConfirm')?.addEventListener('click', function () {
        var btn = this; btn.disabled = true; btn.textContent = 'Canceling…';
        acctPost('plan/cancel', {}).then(function (r) {
            acctToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 1500);
            else { btn.disabled = false; btn.textContent = 'Yes, cancel at period end'; }
        });
    });
    document.getElementById('resumeBtn')?.addEventListener('click', function () {
        var btn = this; btn.disabled = true;
        acctPost('plan/resume', {}).then(function (r) {
            acctToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 1200);
            else btn.disabled = false;
        });
    });
    document.querySelectorAll('.svc-ck').forEach(function (c) {
        c.addEventListener('change', function () {
            var total = 0, n = 0;
            document.querySelectorAll('.svc-ck:checked').forEach(function (x) { total += +x.dataset.cents; n++; });
            document.getElementById('buyServices').disabled = n === 0;
            document.getElementById('svcTotal').textContent = n ? 'Total: ' + fmt(total) : '';
        });
    });
    document.getElementById('buyServices').addEventListener('click', function () {
        var sel = []; document.querySelectorAll('.svc-ck:checked').forEach(function (x) { sel.push(x.value); });
        var fd = { }; sel.forEach(function (s, i) { fd['services[' + i + ']'] = s; });
        acctPost('services/checkout', fd).then(function (r) {
            if (r.client_secret || r.checkout_url) KFCheckout.open(r);
            else acctToast(r.message || 'Checkout failed', false);
        });
    });
    document.getElementById('upgradeBtn')?.addEventListener('click', function () {
        acctPost('upgrade-full/checkout', {}).then(function (r) {
            if (r.client_secret || r.checkout_url) KFCheckout.open(r);
            else acctToast(r.message || 'Checkout failed', false);
        });
    });
    refresh();
})();
</script>
