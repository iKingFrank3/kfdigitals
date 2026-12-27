<?php
/**
 * /staff/growth/markets/{id} — market detail: scorecard, evidence, keywords,
 * runs, lifecycle actions, review workflow.
 * Vars: $market,$evidence,$score,$rationale,$keywords,$runs,$verdict,$criteria,$sources,$states,$msg,$can
 */
$pb = [
    'discovered' => 'bg-sky-500/20 text-sky-300', 'researching' => 'bg-indigo-500/20 text-indigo-300',
    'review' => 'bg-amber-500/20 text-amber-300', 'approved' => 'bg-green-500/20 text-green-300',
    'held' => 'bg-yellow-500/20 text-yellow-300', 'rejected' => 'bg-red-500/20 text-red-300',
    'active' => 'bg-emerald-500/20 text-emerald-300', 'paused' => 'bg-white/10 text-gray-400',
    'retired' => 'bg-white/10 text-gray-500',
];
$eb = [
    'observed' => 'bg-green-500/15 text-green-300', 'not_found' => 'bg-white/10 text-gray-400',
    'unknown' => 'bg-amber-500/15 text-amber-300', 'error' => 'bg-red-500/15 text-red-300',
];
$critLabels = [
    'demand' => 'Demand (25)', 'supply' => 'Supply shortage (25)', 'unmet_need' => 'Unmet need (20)',
    'economics' => 'Economics (15)', 'partner_fit' => 'Partner fit (10)', 'growth' => 'Growth (5)',
];
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="mb-1 text-xs"><a href="/staff/growth/markets" class="text-gray-500 hover:text-gray-300">← All markets</a></div>
    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
        <div>
            <h1 class="text-2xl font-bold"><?= esc($market['service_name'] ?? $market['service_key']) ?></h1>
            <div class="text-sm text-gray-400"><?= esc($market['geo_name'] ?? $market['geo_key']) ?> <span class="text-gray-600">· <?= esc($market['geo_type']) ?></span></div>
        </div>
        <span class="px-3 py-1 rounded-xl text-sm font-semibold <?= $pb[$market['status']] ?? 'bg-white/10 text-gray-400' ?>"><?= esc($market['status']) ?></span>
    </div>

    <?php if (($msg ?? '') !== ''): ?>
    <div class="mb-4 px-4 py-2.5 rounded-xl bg-brand-500/15 text-brand-200 text-sm"><?= esc($msg) ?></div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-5">

            <!-- Scorecard -->
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-semibold">Scorecard</h2>
                    <?php if ($score): ?>
                    <span class="text-xs text-gray-500">v<?= esc($score['algorithm_version']) ?> · <?= esc(substr((string) $score['created_at'], 0, 16)) ?></span>
                    <?php endif; ?>
                </div>
                <?php if (! $score): ?>
                <p class="text-sm text-gray-500">Not scored yet — queue a research run after capturing evidence.</p>
                <?php else: ?>
                <div class="flex items-baseline gap-4 mb-4">
                    <div class="text-3xl font-bold"><?= esc(number_format((float) $score['lower_score'], 1)) ?><span class="text-base text-gray-500">–<?= esc(number_format((float) $score['upper_score'], 1)) ?></span></div>
                    <div class="text-xs text-gray-500">score range (lower–upper) · coverage <?= esc(number_format((float) $score['evidence_coverage'] * 100, 0)) ?>%</div>
                </div>
                <div class="space-y-1.5">
                    <?php foreach ($critLabels as $ck => $label):
                        $crit = $rationale['criteria'][$ck] ?? null; ?>
                    <div class="flex items-center gap-3 text-xs">
                        <span class="w-40 text-gray-400"><?= esc($label) ?></span>
                        <?php if ($crit === null): ?>
                        <span class="text-gray-600 italic">unknown — no observed evidence</span>
                        <?php else: ?>
                        <div class="flex-1 h-1.5 rounded-full bg-white/10 overflow-hidden">
                            <div class="h-full rounded-full <?= ! empty($crit['proxy']) ? 'bg-amber-400' : 'bg-brand-400' ?>" style="width: <?= max(0, min(100, ((float) $crit['points'] / (float) $crit['max']) * 100)) ?>%"></div>
                        </div>
                        <span class="w-16 text-right text-gray-300"><?= esc(number_format((float) $crit['points'], 1)) ?>/<?= (int) $crit['max'] ?></span>
                        <?php if (! empty($crit['proxy'])): ?><span class="text-amber-300" title="Weak proxy — cannot support approval alone">proxy</span><?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if (! empty($rationale['disqualifiers'])): ?>
                <div class="mt-4 rounded-xl bg-red-500/10 border border-red-500/20 p-3">
                    <div class="text-xs font-semibold text-red-300 mb-1">Disqualifiers</div>
                    <?php foreach ($rationale['disqualifiers'] as $dq): ?>
                    <div class="text-xs text-red-200">· <?= esc(str_replace('_', ' ', (string) $dq['type'])) ?><?= $dq['notes'] !== '' ? ' — ' . esc($dq['notes']) : '' ?></div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Composite: three-score intelligence -->
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-semibold">Composite Score</h2>
                    <?php if ($composite): ?>
                    <span class="text-xs text-gray-500"><?= esc(substr((string) $composite['computed_at'], 0, 16)) ?> · weights <?= esc(number_format((float) $composite['weight_market'] * 100, 0)) ?>/<?= esc(number_format((float) $composite['weight_seo'] * 100, 0)) ?>/<?= esc(number_format((float) $composite['weight_monetization'] * 100, 0)) ?></span>
                    <?php endif; ?>
                </div>
                <?php if (! $composite): ?>
                <p class="text-sm text-gray-500">Not computed yet — composites are written at the end of each research run.</p>
                <?php else: ?>
                <div class="flex items-baseline gap-4 mb-4">
                    <div class="text-3xl font-bold text-brand-300"><?= esc(number_format((float) $composite['composite_score'], 1)) ?></div>
                    <div class="text-xs text-gray-500">lower-bound composite — unknown components contribute zero, never optimistic guesses</div>
                </div>
                <div class="space-y-1.5">
                    <?php
                    $components = [
                        'market'       => ['label' => 'Market Opportunity', 'weight' => (float) $composite['weight_market'], 'score' => $composite['market_opportunity_score'], 'conf' => $composite['market_opportunity_confidence']],
                        'seo'          => ['label' => 'SEO Opportunity', 'weight' => (float) $composite['weight_seo'], 'score' => $composite['seo_opportunity_score'], 'conf' => $composite['seo_opportunity_confidence']],
                        'monetization' => ['label' => 'Monetization Opportunity', 'weight' => (float) $composite['weight_monetization'], 'score' => $composite['monetization_opportunity_score'], 'conf' => $composite['monetization_opportunity_confidence']],
                    ];
                    foreach ($components as $ckey => $c): ?>
                    <div class="flex items-center gap-3 text-xs">
                        <span class="w-44 text-gray-400"><?= esc($c['label']) ?> <span class="text-gray-600">(<?= esc(number_format($c['weight'] * 100, 0)) ?>%)</span></span>
                        <?php if ($c['score'] === null): ?>
                        <span class="text-gray-600 italic">unknown — no inputs yet</span>
                        <?php else: ?>
                        <div class="flex-1 h-1.5 rounded-full bg-white/10 overflow-hidden">
                            <div class="h-full rounded-full bg-brand-400" style="width: <?= max(0, min(100, (float) $c['score'])) ?>%"></div>
                        </div>
                        <span class="w-14 text-right text-gray-300"><?= esc(number_format((float) $c['score'], 1)) ?></span>
                        <span class="w-16 text-gray-500" title="Input coverage — unknown inputs cap confidence"><?= esc(number_format((float) $c['conf'] * 100, 0)) ?>% cov</span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php
                $seoInputs = $compositeInputs['components']['seo']['inputs'] ?? [];
                $unknownSeo = array_keys(array_filter($seoInputs, static fn ($i) => $i === null));
                $monInputs = $compositeInputs['components']['monetization']['inputs'] ?? [];
                $unknownMon = array_keys(array_filter($monInputs, static fn ($i) => $i === null));
                if ($unknownSeo !== [] || $unknownMon !== []): ?>
                <div class="mt-3 text-xs text-gray-500">
                    Missing inputs —
                    <?php if ($unknownSeo !== []): ?>SEO: <?= esc(implode(', ', array_map(static fn ($k) => str_replace('_', ' ', $k), $unknownSeo))) ?>. <?php endif; ?>
                    <?php if ($unknownMon !== []): ?>Monetization: <?= esc(implode(', ', array_map(static fn ($k) => str_replace('_', ' ', $k), $unknownMon))) ?>.<?php endif; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Evidence -->
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-semibold">Evidence <span class="text-gray-500 font-normal">(<?= count($evidence) ?>)</span></h2>
                    <?php if ($can('markets.research')): ?>
                    <button id="evBtn" class="px-3 py-1 rounded-xl bg-green-500/20 text-green-300 text-xs font-semibold">+ Capture evidence</button>
                    <?php endif; ?>
                </div>

                <?php if ($can('markets.research')): ?>
                <div id="evPanel" class="hidden mb-4 rounded-xl border border-white/10 bg-black/20 p-4">
                    <form method="post" action="/staff/growth/markets/<?= (int) $market['id'] ?>/evidence" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <?= csrf_field() ?>
                        <select name="criterion" required class="!py-1.5 text-xs">
                            <?php foreach ($criteria as $c): ?><option value="<?= $c ?>"><?= esc(ucwords(str_replace('_', ' ', $c))) ?></option><?php endforeach; ?>
                        </select>
                        <select name="source_type" required class="!py-1.5 text-xs">
                            <?php foreach ($sources as $s): ?><option value="<?= $s ?>" <?= $s === 'manual' ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $s))) ?></option><?php endforeach; ?>
                        </select>
                        <input name="source_name" required placeholder="Source name (who/what measured)" class="!py-1.5 text-xs">
                        <input name="metric_key" required placeholder="Metric (e.g. monthly_search_volume)" class="!py-1.5 text-xs">
                        <input name="metric_value" placeholder="Value (blank if qualitative)" class="!py-1.5 text-xs">
                        <input name="unit" placeholder="Unit" class="!py-1.5 text-xs">
                        <input name="observed_at" required placeholder="Observed at (YYYY-MM-DD)" class="!py-1.5 text-xs">
                        <select name="result_state" class="!py-1.5 text-xs">
                            <?php foreach ($states as $st): ?><option value="<?= $st ?>"><?= esc(ucwords(str_replace('_', ' ', $st))) ?></option><?php endforeach; ?>
                        </select>
                        <input name="confidence" placeholder="Confidence 0–1" class="!py-1.5 text-xs">
                        <input name="source_url" placeholder="Source URL (optional)" class="!py-1.5 text-xs sm:col-span-2">
                        <textarea name="notes" placeholder="Notes — required for qualitative evidence" rows="2" class="!py-1.5 text-xs sm:col-span-3"></textarea>
                        <div class="sm:col-span-3">
                            <button class="px-4 py-1.5 rounded-xl gradient-accent text-xs font-semibold">Record evidence</button>
                            <span class="text-xs text-gray-500 ml-2">Same observation re-captured converges — no duplicates.</span>
                        </div>
                    </form>
                </div>
                <script>
                document.getElementById('evBtn').addEventListener('click', function () {
                    document.getElementById('evPanel').classList.toggle('hidden');
                });
                </script>
                <?php endif; ?>

                <?php if ($evidence === []): ?>
                <p class="text-sm text-gray-500">No evidence captured. Markets cannot be approved without observed unmet-need and economics evidence.</p>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="text-gray-500">
                            <tr>
                                <th class="text-left py-1.5 pr-3">Observed</th>
                                <th class="text-left py-1.5 pr-3">Criterion</th>
                                <th class="text-left py-1.5 pr-3">Metric</th>
                                <th class="text-left py-1.5 pr-3">Value</th>
                                <th class="text-left py-1.5 pr-3">Source</th>
                                <th class="text-left py-1.5 pr-3">State</th>
                                <th class="text-left py-1.5">Conf</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($evidence as $ev): ?>
                            <tr class="border-t border-white/5">
                                <td class="py-1.5 pr-3 text-gray-400 whitespace-nowrap"><?= esc(substr((string) $ev['observed_at'], 0, 10)) ?></td>
                                <td class="py-1.5 pr-3 text-gray-300"><?= esc(str_replace('_', ' ', (string) $ev['criterion'])) ?></td>
                                <td class="py-1.5 pr-3 text-gray-400"><?= esc($ev['metric_key']) ?></td>
                                <td class="py-1.5 pr-3 text-gray-200"><?= $ev['metric_value'] !== null ? esc(rtrim(rtrim(number_format((float) $ev['metric_value'], 2), '0'), '.')) . ($ev['unit'] ? ' ' . esc($ev['unit']) : '') : '<span class="text-gray-600">—</span>' ?></td>
                                <td class="py-1.5 pr-3 text-gray-400" title="<?= esc((string) $ev['source_type'], 'attr') ?>"><?= esc(mb_strimwidth((string) $ev['source_name'], 0, 28, '…')) ?></td>
                                <td class="py-1.5 pr-3"><span class="px-1.5 py-0.5 rounded <?= $eb[$ev['result_state']] ?? '' ?>"><?= esc(str_replace('_', ' ', (string) $ev['result_state'])) ?></span></td>
                                <td class="py-1.5 text-gray-500"><?= $ev['confidence'] !== null ? esc(number_format((float) $ev['confidence'], 2)) : '—' ?></td>
                            </tr>
                            <?php if (! empty($ev['notes'])): ?>
                            <tr><td colspan="7" class="pb-2 text-gray-500 italic"><?= esc($ev['notes']) ?></td></tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <!-- Keywords -->
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-sm font-semibold mb-3">Keywords <span class="text-gray-500 font-normal">(<?= count($keywords) ?>)</span></h2>
                <?php if ($keywords === []): ?>
                <p class="text-sm text-gray-500">No keyword observations yet. Search-volume figures, when present, are <em>estimates</em> — never guaranteed demand.</p>
                <?php else: ?>
                <table class="w-full text-xs">
                    <thead class="text-gray-500">
                        <tr><th class="text-left py-1.5 pr-3">Keyword</th><th class="text-left py-1.5 pr-3">Intent</th><th class="text-left py-1.5 pr-3">Cluster</th><th class="text-left py-1.5 pr-3">Opportunity</th><th class="text-left py-1.5">Priority</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($keywords as $kw): ?>
                        <tr class="border-t border-white/5">
                            <td class="py-1.5 pr-3 text-gray-200"><?= esc($kw['keyword']) ?></td>
                            <td class="py-1.5 pr-3 text-gray-400"><?= esc($kw['intent']) ?></td>
                            <td class="py-1.5 pr-3 text-gray-500"><?= esc((string) ($kw['cluster_key'] ?? '—')) ?></td>
                            <td class="py-1.5 pr-3"><?= $kw['opportunity_score'] !== null ? '<span class="text-brand-300 font-semibold">' . esc(number_format((float) $kw['opportunity_score'], 1)) . '</span>' : '<span class="text-gray-600 italic">unknown</span>' ?></td>
                            <td class="py-1.5 text-gray-400"><?= esc($kw['priority']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="mt-2 text-xs text-gray-600">Search demand shown here is estimated, not guaranteed.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right rail: actions -->
        <div class="space-y-5">
            <a href="/staff/growth/markets/<?= (int) $market['id'] ?>/brief" class="block rounded-2xl border border-brand-500/30 bg-brand-500/10 p-4 text-center text-sm font-semibold text-brand-300 hover:bg-brand-500/20 transition">View opportunity brief →</a>
            <?php if ($can('markets.review')): ?>
            <form method="post" action="/staff/growth/markets/<?= (int) $market['id'] ?>/share" onsubmit="return confirm('Mint a 7-day share link? The report is sanitized but contains assessment data.')">
                <?= csrf_field() ?>
                <button class="w-full px-3 py-2 rounded-xl bg-white/5 text-gray-300 text-xs font-semibold">Mint share link (7 days, sanitized)</button>
            </form>
            <?php endif; ?>
            <?php if ($can('markets.research')): ?>
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-sm font-semibold mb-3">Research actions</h2>
                <form method="post" action="/staff/growth/markets/<?= (int) $market['id'] ?>/run" class="mb-3">
                    <?= csrf_field() ?>
                    <button class="w-full px-3 py-2 rounded-xl gradient-accent text-xs font-semibold">Queue research run</button>
                    <button name="dry_run" value="1" class="w-full mt-1.5 px-3 py-2 rounded-xl bg-white/5 text-gray-300 text-xs font-semibold">Dry run (writes nothing)</button>
                </form>
                <form method="post" action="/staff/growth/markets/<?= (int) $market['id'] ?>/transition" class="space-y-2">
                    <?= csrf_field() ?>
                    <select name="to" class="w-full !py-1.5 text-xs">
                        <?php foreach (['researching' => 'Start researching', 'review' => 'Send to review', 'paused' => 'Pause', 'retired' => 'Retire'] as $tv => $tl): ?>
                        <option value="<?= $tv ?>"><?= esc($tl) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input name="reason" placeholder="Reason (optional)" class="w-full !py-1.5 text-xs">
                    <button class="w-full px-3 py-2 rounded-xl bg-white/5 text-gray-300 text-xs font-semibold">Move status</button>
                </form>
            </div>
            <?php endif; ?>

            <?php if ($can('markets.review')): ?>
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-sm font-semibold mb-3">Review decision</h2>
                <?php if (! $verdict['ok']): ?>
                <div class="mb-3 rounded-xl bg-amber-500/10 border border-amber-500/20 p-3">
                    <div class="text-xs font-semibold text-amber-300 mb-1">Approval currently blocked</div>
                    <?php foreach ($verdict['blockers'] as $b): ?>
                    <div class="text-xs text-amber-200">· <?= esc($b) ?></div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="mb-3 rounded-xl bg-green-500/10 border border-green-500/20 p-3 text-xs text-green-200">Evidence requirements met — approval possible with rationale.</div>
                <?php endif; ?>
                <form method="post" action="/staff/growth/markets/<?= (int) $market['id'] ?>/review" class="space-y-2">
                    <?= csrf_field() ?>
                    <textarea name="rationale" required placeholder="Reviewer rationale (required)" rows="3" class="w-full !py-1.5 text-xs"></textarea>
                    <div class="grid grid-cols-3 gap-1.5">
                        <button name="decision" value="approved" class="px-2 py-2 rounded-xl bg-green-500/20 text-green-300 text-xs font-semibold">Approve</button>
                        <button name="decision" value="held" class="px-2 py-2 rounded-xl bg-yellow-500/20 text-yellow-300 text-xs font-semibold">Hold</button>
                        <button name="decision" value="rejected" class="px-2 py-2 rounded-xl bg-red-500/20 text-red-300 text-xs font-semibold">Reject</button>
                    </div>
                </form>
                <?php if (! empty($market['reviewed_at'])): ?>
                <div class="mt-3 text-xs text-gray-500">
                    Last review: <?= esc(substr((string) $market['reviewed_at'], 0, 16)) ?>
                    <?php if (! empty($market['review_reason'])): ?><div class="mt-1 italic text-gray-600">"<?= esc($market['review_reason']) ?>"</div><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Assignments -->
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-sm font-semibold mb-3">Research assignments</h2>
                <?php if (($assignees ?? []) === []): ?>
                <p class="text-xs text-gray-500 mb-2">No researchers assigned — non-admin staff cannot write on this market until assigned.</p>
                <?php else: ?>
                <div class="space-y-1 mb-2">
                    <?php foreach ($assignees as $a): ?>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-gray-300"><?= esc($a['username'] ?? '#' . (int) $a['user_id']) ?></span>
                        <?php if (($role ?? 'va') === 'admin'): ?>
                        <form method="post" action="/staff/growth/markets/<?= (int) $market['id'] ?>/unassign" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $a['user_id'] ?>">
                            <button class="text-red-300/70 hover:text-red-300 text-xs" title="Revoke — takes effect immediately">revoke</button>
                        </form>
                        <?php else: ?>
                        <span class="text-gray-600"><?= esc(substr((string) $a['assigned_at'], 0, 10)) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php if (($role ?? 'va') === 'admin' && ($staffList ?? []) !== []): ?>
                <form method="post" action="/staff/growth/markets/<?= (int) $market['id'] ?>/assign" class="flex gap-1.5">
                    <?= csrf_field() ?>
                    <select name="user_id" class="flex-1 !py-1 text-xs">
                        <?php foreach ($staffList as $s): ?>
                        <option value="<?= (int) $s['id'] ?>"><?= esc($s['username']) ?> (<?= esc($s['role']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <button class="px-2.5 py-1 rounded-lg bg-brand-500/20 text-brand-300 text-xs font-semibold">Assign</button>
                </form>
                <?php endif; ?>
                <?php if (($role ?? 'va') !== 'admin' && ! empty($assignedToMe)): ?>
                <p class="text-xs text-green-300/80 mt-1">You are assigned — research writes are enabled for you on this market.</p>
                <?php elseif (($role ?? 'va') !== 'admin'): ?>
                <p class="text-xs text-amber-300/70 mt-1">You are not assigned — writes are locked. Ask an admin for assignment.</p>
                <?php endif; ?>
            </div>

            <!-- Runs -->
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <h2 class="text-sm font-semibold mb-3">Research runs</h2>
                <?php if ($runs === []): ?>
                <p class="text-xs text-gray-500">No runs yet.</p>
                <?php else: ?>
                <div class="space-y-2">
                    <?php foreach (array_slice($runs, 0, 8) as $run): ?>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-gray-400">#<?= (int) $run['id'] ?> <?= esc($run['trigger_type']) ?></span>
                        <span class="px-1.5 py-0.5 rounded <?= $run['status'] === 'complete' ? 'bg-green-500/15 text-green-300' : ($run['status'] === 'partial' ? 'bg-amber-500/15 text-amber-300' : (in_array($run['status'], ['failed', 'cancelled'], true) ? 'bg-red-500/15 text-red-300' : 'bg-white/10 text-gray-400')) ?>"><?= esc($run['status']) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
