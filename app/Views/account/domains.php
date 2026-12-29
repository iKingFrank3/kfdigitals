<?php /** /account/domains. Vars: $domain, $requests, $plan, $username */
$badge = ['pending' => 'bg-amber-500/20 text-amber-300', 'done' => 'bg-green-500/20 text-green-300', 'failed' => 'bg-red-500/20 text-red-300'];
?>
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-6">Domains</h1>

    <!-- Current address -->
    <div class="glass rounded-2xl p-5 mb-6">
        <h2 class="font-bold text-sm mb-3">Your site address</h2>
        <div class="flex items-center gap-3 mb-3">
            <i class="fas fa-link text-gray-500"></i>
            <div>
                <div class="font-semibold"><?= esc(preg_replace('#^https?://#', '', rtrim((string) env('app.baseURL'), '/') . '/' . $username)) ?></div>
                <div class="text-xs text-gray-500">Built-in address — always works</div>
            </div>
        </div>
        <?php if ($domain !== ''): ?>
        <div class="flex items-center gap-3 pt-3 border-t border-white/5">
            <i class="fas fa-globe text-brand-400"></i>
            <div class="flex-1">
                <div class="font-semibold"><?= esc($domain) ?></div>
                <div class="text-xs text-green-400">Connected</div>
            </div>
            <button id="rmDomain" class="text-xs text-red-400/70 hover:text-red-400" data-host="<?= esc($domain, 'attr') ?>">Remove</button>
        </div>
        <?php endif; ?>
    </div>

    <!-- T2.2: no new kfdigitals.com customer addresses — every site publishes
         on a real domain. Existing addresses keep working (grandfathered). -->
    <div class="glass rounded-2xl p-6 mb-5">
        <h2 class="font-bold mb-1">Connect a domain you own</h2>
        <p class="text-xs text-gray-500 mb-3">Available on every plan. Point the domain's nameservers at ours and we'll finish setup — you'll get a status note in Requests below.</p>
        <form id="domForm" class="flex gap-2">
            <input name="host" class="flex-1" placeholder="yourbusiness.com">
            <button class="px-4 py-2.5 rounded-xl gradient-accent text-sm font-semibold shrink-0">Connect</button>
        </form>
    </div>
    <div class="glass rounded-2xl p-6 mb-5">
        <h2 class="font-bold mb-1">Don't have a domain?</h2>
        <p class="text-xs text-gray-500 mb-3">Tell us the name you want — we check availability, quote the registration, and register it in <strong>your</strong> name (we get management access only).</p>
        <form id="assistForm" class="flex gap-2">
            <input name="host" class="flex-1" placeholder="yourbusiness.com">
            <button class="px-4 py-2.5 rounded-xl border border-white/15 text-sm font-semibold shrink-0">Request quote</button>
        </form>
    </div>

    <!-- History -->
    <?php if (!empty($requests)): ?>
    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Requests</h2>
    <div class="space-y-2">
        <?php foreach ($requests as $r): $st = (string) $r['status']; ?>
        <div class="glass rounded-xl px-4 py-3 flex items-center gap-3">
            <div class="flex-1 min-w-0">
                <span class="text-sm font-semibold"><?= esc($r['host']) ?></span>
                <span class="text-xs text-gray-500 ml-2"><?= esc($r['action']) ?> · <?= esc(substr((string) $r['created_at'], 0, 10)) ?></span>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= $badge[$st] ?? $badge['pending'] ?>"><?= esc(strtoupper($st)) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<script>
(function () {
    function bind(id, url, pick) {
        var f = document.getElementById(id);
        if (!f) return;
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            var d = {}; pick(f, d);
            acctPost(url, d).then(function (r) { acctToast(r.message || '', r.success); if (r.success) setTimeout(function(){location.reload()},1200); });
        });
    }
    bind('domForm',    'domains/custom', function (f, d) { d.host = f.host.value; });
    bind('assistForm', 'domains/assist', function (f, d) { d.host = f.host.value; });
    var rm = document.getElementById('rmDomain');
    if (rm) rm.onclick = function () {
        if (!confirm('Remove ' + rm.dataset.host + '?')) return;
        acctPost('domains/remove', { host: rm.dataset.host }).then(function (r) {
            acctToast(r.message || '', r.success); if (r.success) setTimeout(function(){location.reload()},1200);
        });
    };
})();
</script>
