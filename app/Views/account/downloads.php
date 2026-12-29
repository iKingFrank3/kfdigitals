<?php /** /account/downloads (P8.7/T2). Vars: $sources, $exports */
$badge = [
    'queued'   => 'bg-amber-500/20 text-amber-300',
    'building' => 'bg-amber-500/20 text-amber-300',
    'ready'    => 'bg-green-500/20 text-green-300',
    'failed'   => 'bg-red-500/20 text-red-300',
    'expired'  => 'bg-gray-500/20 text-gray-400',
];
$purposeLabel = ['website_package' => 'Website purchase', 'site_copy' => 'Website copy purchase'];
?>
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-2">Website downloads &amp; ownership</h1>
    <p class="text-sm text-gray-400 mb-6">Websites you purchased outright can be downloaded as a portable static site — yours to keep and host anywhere, forever.</p>

    <!-- Eligibility -->
    <?php if (empty($sources)): ?>
    <div class="glass rounded-2xl p-6 text-center mb-6">
        <i class="fas fa-box-open text-2xl text-gray-600 mb-3"></i>
        <div class="font-bold mb-1">No exportable websites yet</div>
        <p class="text-sm text-gray-400">Outright website purchases include export rights. Rented market websites stay on KF infrastructure — <a href="/services" class="text-brand-400 underline">purchase a copy</a> to own a version you can download.</p>
    </div>
    <?php else: ?>
    <div class="space-y-3 mb-8">
        <?php foreach ($sources as $src): ?>
        <div class="glass rounded-2xl p-5 flex items-center gap-4">
            <i class="fas fa-file-code text-brand-400 text-lg"></i>
            <div class="flex-1 min-w-0">
                <div class="font-semibold"><?= esc($src['domain'] ?: $src['name']) ?></div>
                <div class="text-xs text-gray-500"><?= esc($purposeLabel[$src['purpose']] ?? $src['purpose']) ?> · export rights retained even if hosting ends</div>
            </div>
            <div class="flex gap-2 shrink-0">
                <button class="reqExport px-4 py-2 rounded-xl border border-white/15 text-sm font-semibold" data-site="<?= (int) $src['site_id'] ?>" data-kind="static">Static export</button>
                <?php if ($src['purpose'] === 'website_package'): ?>
                <button class="reqExport px-4 py-2 rounded-xl gradient-accent text-sm font-semibold" data-site="<?= (int) $src['site_id'] ?>" data-kind="php">PHP site export</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- What an export includes -->
    <div class="glass rounded-2xl p-5 mb-8">
        <h2 class="font-bold text-sm mb-3">What an export includes</h2>
        <div class="grid sm:grid-cols-2 gap-x-6 gap-y-1.5 text-xs text-gray-400">
            <div><i class="fas fa-check text-green-400 mr-1.5"></i>All pages, images, styling, SEO meta</div>
            <div><i class="fas fa-check text-green-400 mr-1.5"></i>robots.txt + sitemap.xml + deploy README</div>
            <div><i class="fas fa-check text-green-400 mr-1.5"></i>Works without KF infrastructure — yours forever</div>
            <div><i class="fas fa-check text-green-400 mr-1.5"></i>PHP export adds a working contact form + message inbox</div>
        </div>
        <p class="text-[11px] text-gray-500 mt-3">A compatibility report ships inside every archive. PHP/MySQL export is included with outright website purchases — booking, chat and the KF lead inbox stay platform-only.</p>
    </div>

    <!-- History -->
    <?php if (!empty($exports)): ?>
    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Export history</h2>
    <div class="space-y-2 mb-8">
        <?php foreach ($exports as $e): $st = (string) $e['status']; ?>
        <div class="glass rounded-xl px-4 py-3 flex items-center gap-3">
            <div class="flex-1 min-w-0">
                <span class="text-sm font-semibold">v<?= (int) $e['version'] ?> · <?= esc($e['kind']) ?></span>
                <span class="text-xs text-gray-500 ml-2"><?= esc(substr((string) $e['created_at'], 0, 16)) ?>
                    <?php if ($st === 'ready' && !empty($e['expires_at'])): ?>· link expires <?= esc(substr((string) $e['expires_at'], 0, 10)) ?><?php endif; ?>
                    <?php if (!empty($e['downloaded_at'])): ?>· downloaded <?= esc(substr((string) $e['downloaded_at'], 0, 10)) ?><?php endif; ?>
                </span>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= $badge[$st] ?? $badge['queued'] ?>"><?= esc(strtoupper($st)) ?></span>
            <?php if ($st === 'ready'): ?>
            <a href="/account/downloads/file/<?= (int) $e['id'] ?>" class="px-3 py-1.5 rounded-lg border border-white/15 text-xs font-semibold">Download</a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Next steps -->
    <div class="grid sm:grid-cols-2 gap-4">
        <a href="/account/domains" class="glass rounded-2xl p-5 block hover:border-brand-500/40 transition-colors">
            <i class="fas fa-globe text-brand-400 mb-2"></i>
            <div class="font-bold text-sm">Connect your domain</div>
            <p class="text-xs text-gray-500 mt-1">Point your domain at KF hosting — or take the export anywhere.</p>
        </a>
        <a href="/account/plan" class="glass rounded-2xl p-5 block hover:border-brand-500/40 transition-colors">
            <i class="fas fa-server text-brand-400 mb-2"></i>
            <div class="font-bold text-sm">Hosting &amp; upgrades</div>
            <p class="text-xs text-gray-500 mt-1">Hosting is separate from ownership — cancel anytime and keep your exports.</p>
        </a>
    </div>
</div>
<script>
(function () {
    document.querySelectorAll('.reqExport').forEach(function (b) {
        b.addEventListener('click', function () {
            b.disabled = true;
            acctPost('downloads/request', { site_id: b.dataset.site, kind: b.dataset.kind }).then(function (r) {
                acctToast(r.message || '', r.success);
                if (r.success) setTimeout(function () { location.reload(); }, 1500); else b.disabled = false;
            });
        });
    });
})();
</script>
