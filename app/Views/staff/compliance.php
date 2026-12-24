<?php
/** /staff/compliance — admin compliance ops dashboard.
 *  Vars: $counts, $suppressions, $reports, $privacyRequests, $q, $evidence, $evidenceSubject */
$badge = static function (string $status): string {
    $c = match ($status) {
        'new', 'open'                    => 'bg-red-500/15 text-red-300',
        'in_review', 'in_progress', 'pending_verification' => 'bg-amber-500/15 text-amber-300',
        'resolved', 'completed'          => 'bg-green-500/15 text-green-300',
        default                          => 'bg-white/10 text-gray-400',
    };
    return '<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold ' . $c . '">' . esc(str_replace('_', ' ', $status)) . '</span>';
};
?>
<div class="max-w-6xl mx-auto px-4 py-8 space-y-8">
    <div>
        <h1 class="text-2xl font-bold">Compliance</h1>
        <p class="text-sm text-gray-400 mt-1">Consent evidence, suppressions, content reports, and privacy requests. Legal documents live at the public URLs — publish new versions with the <code class="text-xs bg-white/10 px-1 rounded">compliance:publish</code> command.</p>
    </div>

    <!-- KPI strip -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <?php foreach ([
            ['Clickwrap acceptances', $counts['acceptances'], 'fa-file-signature', 'text-brand-300'],
            ['Billing authorizations', $counts['billing_auth'], 'fa-credit-card', 'text-brand-300'],
            ['Suppressions', $counts['suppressions'], 'fa-ban', 'text-gray-300'],
            ['New content reports', $counts['reports_new'], 'fa-flag', $counts['reports_new'] > 0 ? 'text-red-300' : 'text-green-300'],
            ['Open privacy requests', $counts['privacy_open'], 'fa-user-shield', $counts['privacy_open'] > 0 ? 'text-amber-300' : 'text-green-300'],
        ] as [$label, $num, $icon, $color]): ?>
        <div class="rounded-xl bg-white/5 border border-white/10 p-4">
            <div class="flex items-center gap-2 text-xs text-gray-400"><i class="fas <?= $icon ?> <?= $color ?>"></i><?= esc($label) ?></div>
            <div class="text-2xl font-bold mt-1 <?= $color ?>"><?= (int) $num ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Consent evidence lookup -->
    <section class="rounded-2xl bg-white/5 border border-white/10 p-5">
        <h2 class="font-bold mb-1"><i class="fas fa-magnifying-glass text-brand-400 mr-2"></i>Consent evidence lookup</h2>
        <p class="text-xs text-gray-500 mb-4">Prove what a customer agreed to: document version, hash, exact checkbox text, IP, timestamp. Export the CSV for chargeback or dispute responses.</p>
        <form method="get" action="/staff/compliance" class="flex gap-2 max-w-lg">
            <input name="q" value="<?= esc($q ?? '') ?>" placeholder="Customer email or user id" class="flex-1 px-3 py-2 rounded-lg bg-white/5 border border-white/10 text-sm outline-none focus:border-brand-500">
            <button class="px-4 py-2 rounded-lg bg-brand-500 hover:bg-brand-400 text-sm font-semibold">Look up</button>
        </form>

        <?php if ($evidence !== null): ?>
        <div class="mt-4">
            <?php if (empty($evidence)): ?>
            <p class="text-sm text-gray-500">No acceptance evidence found for <strong><?= esc($evidenceSubject) ?></strong>. If they never reached a checkbox touchpoint, none exists — check leads/drafts for funnel stage.</p>
            <?php else: ?>
            <div class="flex items-center justify-between mb-2">
                <p class="text-xs text-gray-400"><?= count($evidence) ?> acceptance record(s) for <strong><?= esc($evidenceSubject) ?></strong></p>
                <?php if (! is_numeric($evidenceSubject)): ?>
                <a href="/staff/compliance/evidence.csv?email=<?= rawurlencode($evidenceSubject) ?>" class="text-xs px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/15 font-semibold"><i class="fas fa-download mr-1"></i>Export CSV</a>
                <?php endif; ?>
            </div>
            <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead><tr class="text-left text-gray-500 border-b border-white/10">
                    <th class="py-2 pr-3">Document</th><th class="pr-3">Version</th><th class="pr-3">Touchpoint</th><th class="pr-3">IP</th><th class="pr-3">Accepted</th><th>Consent text</th>
                </tr></thead>
                <tbody>
                <?php foreach ($evidence as $r): ?>
                <tr class="border-b border-white/5 align-top">
                    <td class="py-2 pr-3 font-semibold"><?= esc($r['title']) ?></td>
                    <td class="pr-3">v<?= esc($r['version']) ?> <span class="text-gray-600 font-mono" title="<?= esc($r['sha256']) ?>"><?= esc(substr($r['sha256'], 0, 8)) ?>…</span></td>
                    <td class="pr-3"><?= esc($r['touchpoint']) ?></td>
                    <td class="pr-3 font-mono"><?= esc((string) $r['ip_address']) ?></td>
                    <td class="pr-3 whitespace-nowrap"><?= esc($r['accepted_at']) ?></td>
                    <td class="text-gray-400 max-w-xs"><span class="line-clamp-2" title="<?= esc($r['consent_text'], 'attr') ?>"><?= esc($r['consent_text']) ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- Privacy requests queue -->
    <section class="rounded-2xl bg-white/5 border border-white/10 p-5">
        <h2 class="font-bold mb-1"><i class="fas fa-user-shield text-brand-400 mr-2"></i>Privacy requests</h2>
        <p class="text-xs text-gray-500 mb-4">Verified requests run on a 30-day clock from verification. Handle them in order; record what you did in the notes.</p>
        <?php if (empty($privacyRequests)): ?>
        <p class="text-sm text-gray-500">No privacy requests yet.</p>
        <?php else: ?>
        <div class="space-y-3">
        <?php foreach ($privacyRequests as $pr): ?>
            <div class="rounded-xl border border-white/10 bg-white/[.03] p-4">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <?= $badge($pr['status']) ?>
                    <span class="font-semibold capitalize"><?= esc($pr['type']) ?></span>
                    <span class="text-gray-400"><?= esc($pr['email']) ?></span>
                    <span class="text-xs text-gray-600 ml-auto">submitted <?= esc(substr((string) $pr['created_at'], 0, 16)) ?><?= ! empty($pr['verified_at']) ? ' · verified ' . esc(substr((string) $pr['verified_at'], 0, 10)) : '' ?></span>
                </div>
                <?php if (! empty($pr['details'])): ?><p class="text-xs text-gray-400 mt-2"><?= esc($pr['details']) ?></p><?php endif; ?>
                <?php if (! empty($pr['outcome'])): ?><p class="text-xs text-green-300/70 mt-1"><i class="fas fa-note-sticky mr-1"></i><?= esc($pr['outcome']) ?></p><?php endif; ?>
                <?php if (in_array($pr['status'], ['open', 'in_progress'], true)): ?>
                <div class="flex flex-wrap gap-2 mt-3">
                    <input type="text" placeholder="Fulfillment notes…" class="pr-notes flex-1 min-w-[200px] px-2.5 py-1.5 rounded-lg bg-white/5 border border-white/10 text-xs outline-none focus:border-brand-500" data-id="<?= (int) $pr['id'] ?>">
                    <button class="pr-btn px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/15 text-xs font-semibold" data-id="<?= (int) $pr['id'] ?>" data-status="in_progress">Start</button>
                    <button class="pr-btn px-3 py-1.5 rounded-lg bg-green-500/20 hover:bg-green-500/30 text-green-300 text-xs font-semibold" data-id="<?= (int) $pr['id'] ?>" data-status="completed">Complete</button>
                    <button class="pr-btn px-3 py-1.5 rounded-lg bg-red-500/15 hover:bg-red-500/25 text-red-300 text-xs font-semibold" data-id="<?= (int) $pr['id'] ?>" data-status="denied">Deny</button>
                </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- Content reports queue -->
    <section class="rounded-2xl bg-white/5 border border-white/10 p-5">
        <h2 class="font-bold mb-1"><i class="fas fa-flag text-brand-400 mr-2"></i>Content reports</h2>
        <p class="text-xs text-gray-500 mb-4">DMCA notices with complete §512(c)(3) elements are legally valid on arrival — act promptly, notify the site owner, and restore only on a valid counter-notice after the waiting period. See the <a href="/copyright" target="_blank" class="text-brand-400 underline">public policy</a>.</p>
        <?php if (empty($reports)): ?>
        <p class="text-sm text-gray-500">No content reports yet.</p>
        <?php else: ?>
        <div class="space-y-3">
        <?php foreach ($reports as $rep): ?>
            <div class="rounded-xl border border-white/10 bg-white/[.03] p-4">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <?= $badge($rep['status']) ?>
                    <span class="font-semibold capitalize"><?= esc($rep['type']) ?></span>
                    <a href="<?= esc($rep['url'], 'attr') ?>" target="_blank" rel="noopener" class="text-brand-400 underline text-xs break-all"><?= esc(mb_strimwidth((string) $rep['url'], 0, 80, '…')) ?></a>
                    <?php if (! empty($rep['sworn_statement'])): ?><span class="text-[10px] px-1.5 py-0.5 rounded bg-purple-500/15 text-purple-300 font-semibold">§512 SWORN</span><?php endif; ?>
                    <span class="text-xs text-gray-600 ml-auto"><?= esc(substr((string) $rep['created_at'], 0, 16)) ?></span>
                </div>
                <p class="text-xs text-gray-400 mt-2"><?= esc(mb_strimwidth((string) $rep['details'], 0, 300, '…')) ?></p>
                <p class="text-[11px] text-gray-600 mt-1">Reporter: <?= esc((string) ($rep['reporter_name'] ?? '—')) ?> &lt;<?= esc((string) $rep['reporter_email']) ?>&gt;<?= ! empty($rep['reporter_phone']) ? ' · ' . esc($rep['reporter_phone']) : '' ?><?= ! empty($rep['reporter_address']) ? ' · ' . esc($rep['reporter_address']) : '' ?></p>
                <?php if (! empty($rep['notes'])): ?><p class="text-xs text-green-300/70 mt-1"><i class="fas fa-note-sticky mr-1"></i><?= esc($rep['notes']) ?></p><?php endif; ?>
                <?php if (in_array($rep['status'], ['new', 'in_review'], true)): ?>
                <div class="flex flex-wrap gap-2 mt-3">
                    <input type="text" placeholder="Action notes — what did you do?" class="rep-notes flex-1 min-w-[200px] px-2.5 py-1.5 rounded-lg bg-white/5 border border-white/10 text-xs outline-none focus:border-brand-500" data-id="<?= (int) $rep['id'] ?>">
                    <button class="rep-btn px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/15 text-xs font-semibold" data-id="<?= (int) $rep['id'] ?>" data-status="in_review">Reviewing</button>
                    <button class="rep-btn px-3 py-1.5 rounded-lg bg-green-500/20 hover:bg-green-500/30 text-green-300 text-xs font-semibold" data-id="<?= (int) $rep['id'] ?>" data-status="resolved">Resolved</button>
                    <button class="rep-btn px-3 py-1.5 rounded-lg bg-red-500/15 hover:bg-red-500/25 text-red-300 text-xs font-semibold" data-id="<?= (int) $rep['id'] ?>" data-status="dismissed">Dismiss</button>
                </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- Suppressions -->
    <section class="rounded-2xl bg-white/5 border border-white/10 p-5">
        <h2 class="font-bold mb-1"><i class="fas fa-ban text-brand-400 mr-2"></i>Communication suppressions</h2>
        <p class="text-xs text-gray-500 mb-4">Every email/SMS suppression across unsubscribe links, privacy preferences, bounces, and staff blocks. Senders filter against this list automatically.</p>
        <div class="flex flex-wrap gap-2 mb-4 max-w-2xl">
            <input id="supValue" placeholder="email@example.com or +15551234567" class="flex-1 min-w-[220px] px-3 py-2 rounded-lg bg-white/5 border border-white/10 text-sm outline-none focus:border-brand-500">
            <select id="supChannel" class="px-3 py-2 rounded-lg bg-white/5 border border-white/10 text-sm"><option value="email">email</option><option value="sms">sms</option></select>
            <select id="supReason" class="px-3 py-2 rounded-lg bg-white/5 border border-white/10 text-sm"><option value="staff_block">staff block</option><option value="bounce">bounce</option><option value="complaint">complaint</option><option value="legal">legal hold</option></select>
            <button id="supAdd" class="px-4 py-2 rounded-lg bg-brand-500 hover:bg-brand-400 text-sm font-semibold">Suppress</button>
        </div>
        <?php if (empty($suppressions)): ?>
        <p class="text-sm text-gray-500">No suppressions on record.</p>
        <?php else: ?>
        <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead><tr class="text-left text-gray-500 border-b border-white/10"><th class="py-2 pr-3">Value</th><th class="pr-3">Channel</th><th class="pr-3">Source</th><th class="pr-3">Since</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($suppressions as $s): ?>
            <tr class="border-b border-white/5">
                <td class="py-2 pr-3 font-mono"><?= esc((string) ($s['value_raw'] ?? '(hashed)')) ?></td>
                <td class="pr-3"><?= esc($s['channel']) ?></td>
                <td class="pr-3"><?= esc($s['source']) ?></td>
                <td class="pr-3 whitespace-nowrap"><?= esc(substr((string) $s['created_at'], 0, 10)) ?></td>
                <td><button class="sup-lift text-red-300 hover:text-red-200 text-xs font-semibold" data-id="<?= (int) $s['id'] ?>">Lift</button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </section>
</div>

<script>
(function () {
    document.getElementById('supAdd').addEventListener('click', function () {
        staffPost('compliance/suppression', {
            value: document.getElementById('supValue').value,
            channel: document.getElementById('supChannel').value,
            reason: document.getElementById('supReason').value
        }).then(function (r) {
            staffToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 700);
        });
    });
    document.querySelectorAll('.sup-lift').forEach(function (b) {
        b.addEventListener('click', function () {
            if (! confirm('Lift this suppression? Sends can reach them again.')) return;
            staffPost('compliance/suppression/lift', { id: b.getAttribute('data-id') }).then(function (r) {
                staffToast(r.message || '', r.success);
                if (r.success) setTimeout(function () { location.reload(); }, 700);
            });
        });
    });
    document.querySelectorAll('.pr-btn').forEach(function (b) {
        b.addEventListener('click', function () {
            var id = b.getAttribute('data-id');
            var notes = document.querySelector('.pr-notes[data-id="' + id + '"]');
            staffPost('compliance/privacy', { id: id, status: b.getAttribute('data-status'), notes: notes ? notes.value : '' }).then(function (r) {
                staffToast(r.message || '', r.success);
                if (r.success) setTimeout(function () { location.reload(); }, 700);
            });
        });
    });
    document.querySelectorAll('.rep-btn').forEach(function (b) {
        b.addEventListener('click', function () {
            var id = b.getAttribute('data-id');
            var notes = document.querySelector('.rep-notes[data-id="' + id + '"]');
            staffPost('compliance/report', { id: id, status: b.getAttribute('data-status'), notes: notes ? notes.value : '' }).then(function (r) {
                staffToast(r.message || '', r.success);
                if (r.success) setTimeout(function () { location.reload(); }, 700);
            });
        });
    });
})();
</script>
