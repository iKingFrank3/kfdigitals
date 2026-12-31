<?php
/** Staff — provider review detail.
 *  Data: $profile, $account, $coverage[], $credentials[], $businesses[], $prospects[], $inScope, $msg */
$pid = (int) $profile['id'];
?>
<div class="mb-6">
    <a href="/staff/growth/providers" class="text-sm text-gray-500 hover:text-gray-300">&larr; Verification queue</a>
    <div class="flex items-start justify-between flex-wrap gap-3 mt-2">
        <div>
            <h1 class="text-xl font-bold text-gray-100"><?= esc($profile['business_name']) ?></h1>
            <p class="text-sm text-gray-500">
                Account: <?= esc($account['username'] ?? '?') ?> (<?= esc($account['email'] ?? '') ?>)
                · applied <?= esc(substr((string) $profile['created_at'], 0, 10)) ?>
            </p>
        </div>
        <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold <?=
            $profile['status'] === 'approved' ? 'bg-green-500/15 text-green-300'
            : ($profile['status'] === 'pending' ? 'bg-amber-500/15 text-amber-300' : 'bg-red-500/15 text-red-300') ?>">
            <?= esc(ucfirst($profile['status'])) ?>
        </span>
    </div>
</div>

<?php if ($msg !== ''): ?>
    <div class="mb-4 px-4 py-3 bg-blue-500/15 border border-blue-500/30 text-blue-300 rounded-lg text-sm"><?= esc($msg) ?></div>
<?php endif; ?>

<?php if (! $inScope): ?>
    <div class="mb-4 px-4 py-3 bg-white/10 border border-white/15 text-gray-300 rounded-lg text-sm">
        Outside your market scope — verification actions are disabled. Ask an admin to assign the market.
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Verification actions -->
    <section class="bg-white/5 border border-white/10 rounded-xl p-5">
        <h2 class="font-semibold text-gray-100 mb-3">Verification</h2>
        <dl class="text-sm space-y-1.5 mb-4">
            <div class="flex gap-2"><dt class="text-gray-500 w-28">Website</dt><dd class="text-gray-200"><?= esc($profile['website_url'] ?? '—') ?></dd></div>
            <div class="flex gap-2"><dt class="text-gray-500 w-28">Public phone</dt><dd class="text-gray-200"><?= esc($profile['public_phone'] ?? '—') ?></dd></div>
            <div class="flex gap-2"><dt class="text-gray-500 w-28">Public email</dt><dd class="text-gray-200"><?= esc($profile['public_email'] ?? '—') ?></dd></div>
            <div class="flex gap-2"><dt class="text-gray-500 w-28">Verified by</dt><dd class="text-gray-200"><?= $profile['verified_by'] ? 'staff #' . (int) $profile['verified_by'] . ' at ' . esc((string) $profile['verified_at']) : '—' ?></dd></div>
        </dl>

        <?php if ($inScope): ?>
            <form method="post" action="/staff/growth/providers/<?= $pid ?>/verify" class="space-y-3">
                <?= csrf_field() ?>
                <textarea name="notes" rows="2" maxlength="2000" placeholder="Review notes (visible internally)"
                          class="w-full border border-white/15 rounded-lg px-3 py-2 text-sm"></textarea>
                <div class="flex flex-wrap gap-2">
                    <button name="decision" value="approve" class="bg-green-500/20 hover:bg-green-500/30 text-white text-sm font-medium rounded-lg px-4 py-2">Approve</button>
                    <button name="decision" value="reject" class="bg-red-500/20 hover:bg-red-500/30 text-white text-sm font-medium rounded-lg px-4 py-2"
                            onclick="return confirm('Reject this provider application?')">Reject</button>
                </div>
            </form>
            <form method="post" action="/staff/growth/providers/<?= $pid ?>/status" class="flex flex-wrap gap-2 mt-3 pt-3 border-t border-white/5">
                <?= csrf_field() ?>
                <button name="status" value="suspended" class="text-xs bg-amber-500/15 hover:bg-amber-500/30 text-amber-300 rounded-lg px-3 py-1.5 font-medium">Suspend</button>
                <button name="status" value="pending" class="text-xs bg-white/10 hover:bg-white/15 text-gray-300 rounded-lg px-3 py-1.5 font-medium">Reset to pending</button>
                <button name="status" value="retired" class="text-xs bg-white/15 hover:bg-white/20 text-gray-400 rounded-lg px-3 py-1.5 font-medium"
                        onclick="return confirm('Retire this provider? They will permanently lose marketplace access.')">Retire</button>
            </form>
        <?php endif; ?>
    </section>

    <!-- Coverage review -->
    <section class="bg-white/5 border border-white/10 rounded-xl p-5">
        <h2 class="font-semibold text-gray-100 mb-3">Coverage</h2>
        <?php if (empty($coverage)): ?>
            <p class="text-sm text-gray-500 italic">No coverage declared.</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($coverage as $cov): ?>
                    <div class="border border-white/10 rounded-lg p-3">
                        <div class="flex items-start justify-between gap-2 flex-wrap">
                            <div>
                                <div class="font-medium text-sm text-gray-100"><?= esc($cov['service_name'] ?? '') ?> — <?= esc($cov['geo_name'] ?? '') ?></div>
                                <div class="text-xs text-gray-500 mt-0.5">
                                    <?= count($cov['coverage_decoded']['zips'] ?? []) ?> ZIPs
                                    · max <?= (int) ($cov['max_leads_daily'] ?? 0) ?>/day
                                    · capacity <?= esc($cov['capacity_state']) ?><?= $cov['capacity_fresh'] ? ' (fresh)' : ' (stale/expired)' ?>
                                </div>
                                <?php if (! empty($cov['coverage_decoded']['notes'])): ?>
                                    <div class="text-xs text-gray-500 mt-1 italic"><?= esc($cov['coverage_decoded']['notes']) ?></div>
                                <?php endif; ?>
                            </div>
                            <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium <?=
                                $cov['status'] === 'approved' ? 'bg-green-500/15 text-green-300'
                                : ($cov['status'] === 'pending' ? 'bg-amber-500/15 text-amber-300' : 'bg-red-500/15 text-red-300') ?>">
                                <?= esc($cov['status']) ?>
                            </span>
                        </div>
                        <?php if ($inScope): ?>
                            <form method="post" action="/staff/growth/providers/coverage/<?= (int) $cov['id'] ?>/review" class="flex gap-2 mt-2">
                                <?= csrf_field() ?>
                                <button name="decision" value="approve" class="text-xs bg-green-500/20 hover:bg-green-500/30 text-white rounded px-2.5 py-1 font-medium">Approve</button>
                                <button name="decision" value="reject" class="text-xs bg-red-500/15 hover:bg-red-500/30 text-red-300 rounded px-2.5 py-1 font-medium">Reject</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Credentials -->
    <section class="bg-white/5 border border-white/10 rounded-xl p-5">
        <h2 class="font-semibold text-gray-100 mb-3">Credentials</h2>
        <?php if (empty($credentials)): ?>
            <p class="text-sm text-gray-500 italic">None submitted.</p>
        <?php else: ?>
            <div class="space-y-2">
                <?php foreach ($credentials as $cr): ?>
                    <div class="border border-white/10 rounded-lg p-3 flex items-start justify-between gap-2 flex-wrap">
                        <div class="text-sm">
                            <span class="font-medium text-gray-100"><?= esc(ucfirst($cr['credential_type'])) ?></span>
                            <?php if ($cr['issuer']): ?> · <?= esc($cr['issuer']) ?><?php endif; ?>
                            <div class="text-xs text-gray-500 mt-0.5">
                                ref <?= esc($cr['private_file_ref'] ?? '—') ?>
                                <?= $cr['expires_at'] ? '· expires ' . esc(substr((string) $cr['expires_at'], 0, 10)) : '' ?>
                                · <span class="font-medium"><?= esc($cr['status']) ?></span>
                            </div>
                        </div>
                        <?php if ($inScope): ?>
                            <form method="post" action="/staff/growth/providers/credentials/<?= (int) $cr['id'] ?>/review" class="flex gap-1.5">
                                <?= csrf_field() ?>
                                <button name="decision" value="verified" class="text-xs bg-green-500/20 hover:bg-green-500/30 text-white rounded px-2 py-1">Verify</button>
                                <button name="decision" value="rejected" class="text-xs bg-red-500/15 hover:bg-red-500/30 text-red-300 rounded px-2 py-1">Reject</button>
                                <button name="decision" value="expired" class="text-xs bg-white/10 hover:bg-white/15 text-gray-400 rounded px-2 py-1">Expire</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Directory linking -->
    <section class="bg-white/5 border border-white/10 rounded-xl p-5">
        <h2 class="font-semibold text-gray-100 mb-3">Directory linking</h2>
        <?php if (! empty($businesses)): ?>
            <div class="mb-4">
                <h3 class="text-xs font-semibold text-gray-500 uppercase mb-2">Linked businesses</h3>
                <?php foreach ($businesses as $b): ?>
                    <div class="text-sm text-gray-200 py-1 border-b border-white/5">
                        <?= esc($b['name']) ?> <span class="text-xs text-gray-500">(<?= esc($b['service_name'] ?? '') ?> — <?= esc($b['geo_name'] ?? '') ?>)</span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($inScope && ! empty($prospects)): ?>
            <h3 class="text-xs font-semibold text-gray-500 uppercase mb-2">Unlinked supplier candidates</h3>
            <div class="space-y-2">
                <?php foreach (array_slice($prospects, 0, 20) as $p): ?>
                    <form method="post" action="/staff/growth/providers/<?= $pid ?>/link-business"
                          class="flex items-center justify-between gap-2 border border-white/5 rounded-lg px-3 py-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="business_id" value="<?= (int) $p['id'] ?>">
                        <span class="text-sm text-gray-200 truncate">
                            <?= esc($p['name']) ?>
                            <span class="text-xs text-gray-400"><?= $p['rating'] !== null ? esc((string) $p['rating']) . '★' : '' ?> <?= esc($p['website_url'] ?? '') ?></span>
                        </span>
                        <button class="text-xs bg-brand-500/20 hover:bg-brand-500/30 text-white rounded px-2.5 py-1 font-medium shrink-0"
                                onclick="return confirm('Link this discovered business to the provider account? Only do this when identity is confirmed.')">Link</button>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php elseif ($inScope): ?>
            <p class="text-sm text-gray-500 italic">No unlinked supplier candidates in this provider's markets.</p>
        <?php endif; ?>
    </section>
</div>
