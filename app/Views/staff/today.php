<?php
/** /staff/today — daily ops hub.
 *  Vars: $schedule,$cadence,$weekNo,$weekFocus,$opening,$closing,$openingItems,
 *        $closingItems,$elapsed,$queues,$report,$reportFields,$prefill,$today */
$training = ! empty($_SESSION['va_training']);
// Current schedule block index from minutes elapsed since opening checklist.
$currentBlock = -1;
if ($elapsed !== null) {
    foreach ($schedule as $i => $b) {
        if ($elapsed >= $b['start'] && $elapsed < $b['end']) { $currentBlock = $i; break; }
    }
    if ($elapsed >= 120) { $currentBlock = count($schedule) - 1; }
}
$openingDone  = $opening ? (json_decode((string) $opening['items'], true) ?: []) : [];
$closingDone  = $closing ? (json_decode((string) $closing['items'], true) ?: []) : [];
$top3         = $opening ? (json_decode((string) $opening['top3'], true) ?: []) : ['', '', ''];
$reportMetrics= $report ? (json_decode((string) $report['metrics'], true) ?: []) : [];
$tomorrow     = $report ? (json_decode((string) $report['tomorrow'], true) ?: []) : ['', '', ''];
$checklistBox = function (string $kind, array $items, array $done) {
    $html = '<div class="space-y-1.5" id="cl-' . $kind . '">';
    foreach ($items as $i => $item) {
        $on = in_array($i, $done, true);
        $html .= '<label class="flex items-start gap-2.5 px-3 py-2 rounded-lg bg-white/[.03] text-sm cursor-pointer">'
            . '<input type="checkbox" class="cl-cb mt-0.5" data-kind="' . $kind . '" value="' . $i . '"' . ($on ? ' checked' : '') . '>'
            . '<span class="' . ($on ? 'text-gray-500' : '') . '">' . esc($item) . '</span></label>';
    }
    return $html . '</div>';
};
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">Today <span class="text-sm font-normal text-gray-500"><?= esc($today) ?></span></h1>
            <p class="text-sm text-gray-500 mt-1">Day <?= (int) date('N') <= 5 ? esc(['1'=>'Mon','2'=>'Tue','3'=>'Wed','4'=>'Thu','5'=>'Fri','6'=>'Sat','7'=>'Sun'][date('N')]) : '' ?> · <?= esc($cadence) ?></p>
        </div>
        <div class="glass rounded-xl px-4 py-2 text-xs">
            <div class="text-gray-500 uppercase tracking-wider font-semibold">30-day arc</div>
            <div class="font-bold text-brand-300">Week <?= (int) $weekNo ?> of 4</div>
            <div class="text-gray-400 max-w-xs"><?= esc($weekFocus) ?></div>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-4 mb-6">
        <!-- Schedule -->
        <div class="glass rounded-2xl p-5 lg:col-span-1" data-tour="today-schedule">
            <h2 class="font-bold mb-3 text-sm">Two-hour schedule <?= $elapsed !== null ? '<span class="text-xs font-normal text-gray-500">· ' . (int) $elapsed . ' min in</span>' : '' ?></h2>
            <div class="space-y-2">
            <?php foreach ($schedule as $i => $b): ?>
                <div class="px-3 py-2.5 rounded-xl text-sm <?= $i === $currentBlock ? 'bg-brand-500/15 border border-brand-500/40' : 'bg-white/[.03]' ?>">
                    <div class="flex justify-between"><b><?= (int) $b['start'] ?>–<?= (int) $b['end'] ?> min</b>
                        <?= $i === $currentBlock ? '<span class="badge bg-brand-500/30 text-brand-200">NOW</span>' : '' ?></div>
                    <div class="text-gray-300"><?= esc($b['action']) ?></div>
                    <div class="text-xs text-gray-600"><?= esc($b['deliverable']) ?></div>
                </div>
            <?php endforeach; ?>
            </div>
            <div class="text-xs text-amber-300/80 mt-3"><i class="fas fa-triangle-exclamation mr-1"></i>Override: blocked paid work or a waiting prospect outranks new outreach.</div>
        </div>

        <!-- Queues -->
        <div class="glass rounded-2xl p-5 lg:col-span-2" data-tour="today-queues">
            <h2 class="font-bold mb-3 text-sm">Live queues</h2>
            <div class="grid md:grid-cols-2 gap-4 text-sm">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-red-300 mb-2">Follow-ups due (<?= count($queues['followups']) ?>)</h3>
                    <?php foreach ($queues['followups'] as $l): ?>
                    <a href="/staff/leads" class="block py-1 hover:text-brand-300 <?= $l['next_followup_date'] < $today ? 'text-red-300' : 'text-gray-300' ?>">• <?= esc($l['business_name']) ?> <span class="text-xs text-gray-600"><?= esc($l['next_followup_date']) ?></span></a>
                    <?php endforeach; ?>
                    <?php if (empty($queues['followups'])): ?><div class="text-xs text-gray-600">Nothing due.</div><?php endif; ?>

                    <h3 class="text-xs font-bold uppercase tracking-wider text-teal-300 mt-4 mb-2">Warm leads (<?= count($queues['warm']) ?>)</h3>
                    <?php foreach ($queues['warm'] as $l): ?>
                    <a href="/staff/leads?status=<?= esc($l['lead_status']) ?>" class="block py-1 hover:text-brand-300">• <?= esc($l['business_name']) ?> <span class="text-xs text-gray-600"><?= esc(str_replace('_', ' ', $l['lead_status'])) ?></span></a>
                    <?php endforeach; ?>
                    <?php if (empty($queues['warm'])): ?><div class="text-xs text-gray-600">No warm leads yet.</div><?php endif; ?>
                </div>
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-violet-300 mb-2">Pending closes (<?= count($queues['pending']) ?>)</h3>
                    <?php foreach ($queues['pending'] as $l): ?>
                    <a href="/staff/leads?status=<?= esc($l['lead_status']) ?>" class="block py-1 hover:text-brand-300">• <?= esc($l['business_name']) ?> <span class="text-xs text-gray-600"><?= esc(str_replace('_', ' ', $l['lead_status'])) ?></span></a>
                    <?php endforeach; ?>
                    <?php if (empty($queues['pending'])): ?><div class="text-xs text-gray-600">No previews or checkouts in flight.</div><?php endif; ?>

                    <h3 class="text-xs font-bold uppercase tracking-wider text-brand-300 mt-4 mb-2">My production (<?= count($queues['tasks']) ?>)</h3>
                    <?php foreach ($queues['tasks'] as $t): ?>
                    <a href="/staff/production" class="block py-1 hover:text-brand-300">• <?= esc($t['title']) ?> <span class="text-xs text-gray-600"><?= esc(str_replace('_', ' ', $t['status'])) ?><?= !empty($t['missing_assets']) ? ' · missing assets' : '' ?></span></a>
                    <?php endforeach; ?>
                    <?php if (empty($queues['tasks'])): ?><div class="text-xs text-gray-600">Queue clear.</div><?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($training): ?>
    <div class="glass rounded-2xl p-5 mb-6 text-sm text-gray-400">
        <i class="fas fa-graduation-cap text-amber-300 mr-2"></i><b>Training preview.</b> This is your daily hub once signed off — checklists and the daily report unlock with your working tools.
    </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-2 gap-4 mb-6">
        <!-- Opening -->
        <div class="glass rounded-2xl p-5" data-tour="today-opening">
            <h2 class="font-bold mb-3 text-sm"><i class="fas fa-sun text-amber-300 mr-1"></i>Opening checklist</h2>
            <?= $checklistBox('opening', $openingItems, $openingDone) ?>
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mt-4 mb-2">Today's top 3</h3>
            <div class="space-y-2">
                <?php for ($i = 0; $i < 3; $i++): ?>
                <input class="top3 !py-2 text-sm" placeholder="Priority <?= $i + 1 ?>" value="<?= esc($top3[$i] ?? '', 'attr') ?>" <?= $training ? 'disabled' : '' ?>>
                <?php endfor; ?>
            </div>
            <?php if (! $training): ?>
            <button class="cl-save mt-4 px-4 py-2 rounded-xl gradient-accent text-xs font-semibold" data-kind="opening">Save opening checklist</button>
            <?php endif; ?>
        </div>

        <!-- Closing -->
        <div class="glass rounded-2xl p-5" data-tour="today-closing">
            <h2 class="font-bold mb-3 text-sm"><i class="fas fa-moon text-brand-300 mr-1"></i>Closing checklist</h2>
            <?= $checklistBox('closing', $closingItems, $closingDone) ?>
            <?php if (! $training): ?>
            <button class="cl-save mt-4 px-4 py-2 rounded-xl gradient-accent text-xs font-semibold" data-kind="closing">Save closing checklist</button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Daily report -->
    <div class="glass rounded-2xl p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-bold"><i class="fas fa-clipboard-list text-brand-300 mr-1"></i>Daily report</h2>
            <?php if ($report): ?><span class="badge bg-green-500/20 text-green-300">SUBMITTED <?= esc(substr((string) $report['submitted_at'], 11, 5)) ?></span><?php endif; ?>
        </div>
        <?php
        $groups = [
            'Research'   => ['candidates_reviewed', 'leads_added', 'niche'],
            'Outreach'   => ['dms', 'emails', 'community', 'followups'],
            'Replies'    => ['replies_total', 'replies_positive', 'replies_negative', 'opt_outs'],
            'Sales'      => ['qualified_convos', 'previews_requested', 'previews_delivered', 'checkout_links', 'client_access', 'sales', 'revenue'],
            'Production' => ['prod_started', 'prod_completed', 'prod_waiting'],
        ];
        $fieldMap = array_column($reportFields, null, 'key');
        ?>
        <div class="grid md:grid-cols-2 lg:grid-cols-5 gap-4 mb-4">
            <?php foreach ($groups as $group => $keys): ?>
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2"><?= esc($group) ?></h3>
                <?php foreach ($keys as $k):
                    $f   = $fieldMap[$k];
                    $val = $reportMetrics[$k] ?? ($f['source'] === 'auto' ? ($prefill[$k] ?? 0) : '');
                ?>
                <label class="block text-xs text-gray-400 mb-1.5">
                    <?= esc($f['label']) ?><?= $f['source'] === 'auto' ? ' <span class="text-brand-400/70" title="Auto-filled from CRM">•auto</span>' : '' ?>
                    <input class="rep-m !py-1.5 !px-2 text-sm mt-0.5" data-key="<?= esc($k, 'attr') ?>"
                           value="<?= esc((string) $val, 'attr') ?>" <?= $f['source'] === 'manual_text' ? 'type="text"' : 'type="number" step="any" min="0"' ?> <?= $training ? 'disabled' : '' ?>>
                </label>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="grid md:grid-cols-2 gap-4 mb-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Hours worked</label>
                <input id="repHours" type="number" step="0.5" min="0" class="!py-2 text-sm" value="<?= esc((string) ($report['hours'] ?? '2'), 'attr') ?>" <?= $training ? 'disabled' : '' ?>>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mt-3 mb-1">Blockers — issue + requested owner action</label>
                <textarea id="repBlockers" rows="2" class="!py-2 text-sm" <?= $training ? 'disabled' : '' ?>><?= esc((string) ($report['blockers'] ?? '')) ?></textarea>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mt-3 mb-1">Learning — message, niche or objection pattern</label>
                <textarea id="repLearning" rows="2" class="!py-2 text-sm" <?= $training ? 'disabled' : '' ?>><?= esc((string) ($report['learning'] ?? '')) ?></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Tomorrow's top 3</label>
                <?php for ($i = 0; $i < 3; $i++): ?>
                <input class="rep-t3 !py-2 text-sm mb-2" placeholder="<?= $i + 1 ?>." value="<?= esc($tomorrow[$i] ?? '', 'attr') ?>" <?= $training ? 'disabled' : '' ?>>
                <?php endfor; ?>
            </div>
        </div>
        <?php if (! $training): ?>
        <button id="repSubmit" class="px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold"><?= $report ? 'Update report' : 'Submit daily report' ?></button>
        <?php endif; ?>
    </div>
</div>
<?= \App\Academy\Tours::script('today', 'tour.today') ?>
<script>
document.querySelectorAll('.cl-save').forEach(function (b) {
    b.onclick = function () {
        var kind = b.dataset.kind;
        var items = Array.prototype.map.call(
            document.querySelectorAll('.cl-cb[data-kind="' + kind + '"]:checked'),
            function (c) { return c.value; });
        var top3 = kind === 'opening'
            ? Array.prototype.map.call(document.querySelectorAll('.top3'), function (i) { return i.value; })
            : [];
        staffPost('today/checklist', { kind: kind, items: items, top3: top3 }).then(function (r) {
            staffToast(r.message || '', r.success);
        });
    };
});
var repBtn = document.getElementById('repSubmit');
if (repBtn) repBtn.onclick = function () {
    var data = { hours: document.getElementById('repHours').value,
                 blockers: document.getElementById('repBlockers').value,
                 learning: document.getElementById('repLearning').value,
                 tomorrow: Array.prototype.map.call(document.querySelectorAll('.rep-t3'), function (i) { return i.value; }) };
    document.querySelectorAll('.rep-m').forEach(function (i) { data['m_' + i.dataset.key] = i.value; });
    staffPost('today/report', data).then(function (r) {
        staffToast(r.message || '', r.success);
        if (r.success) setTimeout(function () { location.reload(); }, 900);
    });
};
</script>
