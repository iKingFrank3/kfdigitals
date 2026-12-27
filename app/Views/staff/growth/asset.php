<?php
/** /staff/growth/assets/{id} — asset detail. Vars: $asset,$market,$claim,$template,$versions,$events,$draft,$previewUrl,$rootDomain,$msg,$can */
$pb = [
    'draft'     => 'bg-white/10 text-gray-300',
    'published' => 'bg-green-500/20 text-green-300',
    'paused'    => 'bg-amber-500/20 text-amber-300',
    'retired'   => 'bg-white/10 text-gray-500',
];
$draftJson = json_encode($draft, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
        <h1 class="text-2xl font-bold">
            <a href="/staff/growth/assets" class="text-gray-500 hover:text-gray-300 text-lg">←</a>
            <?= esc($asset['name']) ?>
            <span class="px-2 py-0.5 rounded-full text-xs align-middle <?= $pb[$asset['status']] ?? 'bg-white/10' ?>"><?= esc($asset['status']) ?></span>
        </h1>
        <?php if ($previewUrl): ?>
        <a href="<?= esc($previewUrl, 'attr') ?>" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-xl bg-sky-500/20 text-sky-300 text-xs font-semibold">Preview draft ↗</a>
        <?php endif; ?>
    </div>

    <?php if (($msg ?? '') !== ''): ?>
    <div class="mb-4 px-4 py-2.5 rounded-xl bg-brand-500/15 text-brand-200 text-sm"><?= esc($msg) ?></div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-5">

            <!-- Identity + host -->
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-sm font-semibold mb-3">Identity &amp; host</h2>
                <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
                    <dt class="text-gray-500">Market</dt>
                    <dd><a href="/staff/growth/markets/<?= (int) $asset['market_id'] ?>" class="text-brand-300 hover:underline"><?= esc(($market['service_name'] ?? '?') . ' — ' . ($market['geo_name'] ?? '?')) ?></a>
                        <span class="text-xs text-gray-500">(<?= esc($market['status'] ?? '?') ?>)</span></dd>
                    <dt class="text-gray-500">Template</dt>
                    <dd class="text-gray-300"><?= esc($template['name'] ?? 'unknown') ?> <span class="text-xs text-gray-500">(<?= esc($template['slug'] ?? '?') ?>)</span></dd>
                    <dt class="text-gray-500">Host label</dt>
                    <dd class="font-mono text-xs">
                        <?php if ($claim): ?>
                            <?= esc($claim['host_label']) ?>.<?= esc($rootDomain) ?>
                            <?php if ($asset['status'] === 'published'): ?>
                            — <a href="https://<?= esc($claim['host_label'] . '.' . $rootDomain, 'attr') ?>" target="_blank" rel="noopener" class="text-sky-300 hover:underline">live ↗</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-gray-600">unassigned</span>
                        <?php endif; ?>
                    </dd>
                    <dt class="text-gray-500">Content hash</dt>
                    <dd class="font-mono text-xs text-gray-500"><?= $asset['content_hash'] ? esc(substr($asset['content_hash'], 0, 16)) . '…' : '—' ?></dd>
                    <dt class="text-gray-500">Published</dt>
                    <dd class="text-gray-400 text-xs"><?= esc($asset['published_at'] ?? 'never') ?></dd>
                    <dt class="text-gray-500">Lock version</dt>
                    <dd class="text-gray-400 text-xs"><?= (int) $asset['lock_version'] ?></dd>
                </dl>

                <?php if ($can('assets.edit') && $asset['status'] !== 'retired'): ?>
                <form method="post" action="/staff/growth/assets/<?= (int) $asset['id'] ?>/host" class="flex gap-2 mt-4 items-end">
                    <?= csrf_field() ?>
                    <label class="text-xs text-gray-400">Assign host label
                        <input name="host_label" required pattern="[a-z0-9-]{1,63}" placeholder="yuma-rv-rental" class="block mt-1 !py-1.5 text-sm !w-56 font-mono">
                    </label>
                    <button class="px-3 py-1.5 rounded-xl bg-white/10 text-xs font-semibold hover:bg-white/15">Claim host</button>
                </form>
                <?php if ($claim && $can('assets.publish')): ?>
                <form method="post" action="/staff/growth/assets/<?= (int) $asset['id'] ?>/host/release" class="mt-2" onsubmit="return confirm('Release this host label? It becomes claimable by others.')">
                    <?= csrf_field() ?>
                    <button class="text-xs text-red-400 hover:underline">Release host</button>
                </form>
                <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Draft editor -->
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-sm font-semibold mb-1">Neutral content draft</h2>
                <p class="text-xs text-gray-500 mb-3">
                    Content v2 JSON rendered by the <?= esc($template['slug'] ?? 'market-neutral') ?> engine.
                    Truthful local copy only — no fabricated contact details, reviews, badges, or provider claims.
                </p>
                <?php if ($can('assets.edit') && $asset['status'] !== 'retired'): ?>
                <form method="post" action="/staff/growth/assets/<?= (int) $asset['id'] ?>/draft">
                    <?= csrf_field() ?>
                    <input type="hidden" name="lock_version" value="<?= (int) $asset['lock_version'] ?>">
                    <textarea name="draft_json" rows="18" class="w-full font-mono text-xs !leading-relaxed" spellcheck="false"><?= esc($draftJson) ?></textarea>
                    <div class="flex items-center gap-3 mt-3">
                        <button class="px-3 py-1.5 rounded-xl bg-white/10 text-xs font-semibold hover:bg-white/15">Save draft</button>
                        <span class="text-xs text-gray-600">Stale-session saves are refused — reload if someone else edited first.</span>
                    </div>
                </form>
                <?php else: ?>
                <pre class="text-xs font-mono text-gray-400 whitespace-pre-wrap"><?= esc($draftJson) ?></pre>
                <?php endif; ?>
            </div>

            <!-- Version history -->
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-sm font-semibold mb-3">Immutable versions</h2>
                <table class="w-full text-xs">
                    <thead class="text-gray-500 uppercase tracking-wide">
                        <tr><th class="text-left py-1">Rev</th><th class="text-left py-1">Reason</th><th class="text-left py-1">Hash</th><th class="text-left py-1">Created</th><th class="text-left py-1"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php foreach ($versions as $v): ?>
                        <tr>
                            <td class="py-1.5 text-gray-300">r<?= (int) $v['revision'] ?> <span class="text-gray-600"><?= esc($v['scope']) ?></span></td>
                            <td class="py-1.5 text-gray-400"><?= esc($v['reason']) ?><?= $v['based_on_id'] ? ' ← v' . (int) $v['based_on_id'] : '' ?></td>
                            <td class="py-1.5 font-mono text-gray-500"><?= esc(substr((string) $v['content_hash'], 0, 12)) ?></td>
                            <td class="py-1.5 text-gray-500"><?= esc($v['created_at']) ?></td>
                            <td class="py-1.5 text-right">
                                <?php if ($can('assets.publish') && $v['scope'] === 'neutral'): ?>
                                <form method="post" action="/staff/growth/assets/<?= (int) $asset['id'] ?>/rollback" class="inline" onsubmit="return confirm('Roll back live content to revision <?= (int) $v['revision'] ?>? A new rollback revision is created — history is never rewritten.')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="version_id" value="<?= (int) $v['id'] ?>">
                                    <button class="text-amber-300 hover:underline">rollback</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if ($versions === []): ?>
                        <tr><td colspan="5" class="py-4 text-center text-gray-600">No versions yet — the initial revision appears at asset creation.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-5">
            <!-- Actions -->
            <?php if ($can('assets.publish') && $asset['status'] !== 'retired'): ?>
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-sm font-semibold mb-3">Publish workflow</h2>
                <form method="post" action="/staff/growth/assets/<?= (int) $asset['id'] ?>/publish" class="mb-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="lock_version" value="<?= (int) $asset['lock_version'] ?>">
                    <button class="w-full px-3 py-2 rounded-xl bg-green-500/20 text-green-300 text-xs font-semibold hover:bg-green-500/30">
                        <?= $asset['status'] === 'published' ? 'Republish current draft' : 'Publish draft live' ?>
                    </button>
                </form>
                <?php if ($asset['status'] === 'published'): ?>
                <form method="post" action="/staff/growth/assets/<?= (int) $asset['id'] ?>/pause" class="mb-2">
                    <?= csrf_field() ?>
                    <button class="w-full px-3 py-2 rounded-xl bg-amber-500/20 text-amber-300 text-xs font-semibold hover:bg-amber-500/30">Pause (neutral fallback)</button>
                </form>
                <?php endif; ?>
                <form method="post" action="/staff/growth/assets/<?= (int) $asset['id'] ?>/retire" onsubmit="return confirm('Retire permanently? The host can then be released. This does not delete rows.')">
                    <?= csrf_field() ?>
                    <button class="w-full px-3 py-2 rounded-xl bg-red-500/15 text-red-300 text-xs font-semibold hover:bg-red-500/25">Retire asset</button>
                </form>
                <p class="text-xs text-gray-600 mt-3">Publish is refused unless the market is approved. Live visibility also requires the growth.assets flag — currently controlled at the platform level.</p>
            </div>
            <?php endif; ?>

            <!-- Lifecycle events -->
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-sm font-semibold mb-3">Lifecycle</h2>
                <ul class="space-y-2 text-xs">
                    <?php foreach ($events as $e): ?>
                    <li class="flex justify-between gap-2">
                        <span class="text-gray-300"><?= esc($e['event']) ?></span>
                        <span class="text-gray-600"><?= esc($e['occurred_at']) ?></span>
                    </li>
                    <?php endforeach; ?>
                    <?php if ($events === []): ?>
                    <li class="text-gray-600">No events recorded.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
