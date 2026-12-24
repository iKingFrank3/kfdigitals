<?php /** /staff/email — admin-only marketing. Vars: $audience,$unsubbed,$campaigns */ ?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold">Email marketing</h1>
        <button id="testBtn" class="px-3 py-1.5 rounded-xl bg-white/10 text-xs font-semibold">Send test to me</button>
    </div>

    <div class="grid lg:grid-cols-5 gap-4">
        <!-- Audience -->
        <div class="glass rounded-2xl p-5 lg:col-span-2">
            <h2 class="font-bold mb-1">Audience <span class="text-xs font-normal text-gray-500">(<?= count($audience) ?> consented, <?= (int) $unsubbed ?> unsubscribed)</span></h2>
            <table class="std">
                <thead><tr><th>Email</th><th>Business</th><th>Stage</th></tr></thead>
                <tbody>
                <?php foreach (array_slice($audience, 0, 50) as $a): ?>
                <tr>
                    <td class="text-xs"><?= esc($a['email']) ?></td>
                    <td class="text-xs"><?= esc($a['business_name'] ?? '—') ?></td>
                    <td class="text-xs text-gray-500"><?= esc($a['funnel_stage'] ?? '—') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($audience)): ?><tr><td colspan="3" class="text-center text-gray-500 py-6">No consented contacts yet — funnel email captures grow this list</td></tr><?php endif; ?>
                </tbody>
            </table>
            <p class="text-xs text-gray-600 mt-3">Purchasing customers are opted in automatically; every campaign footer carries a one-click unsubscribe.</p>
        </div>

        <!-- Compose + history -->
        <div class="lg:col-span-3 space-y-4">
            <div class="glass rounded-2xl p-5">
                <h2 class="font-bold mb-3">New campaign</h2>
                <input id="eSub" placeholder="Subject" class="!py-2 mb-3">
                <textarea id="eBody" rows="7" placeholder="Message body — plain text; a branded shell + unsubscribe footer is added automatically." class="!py-2"></textarea>
                <button id="eSend" class="px-4 py-2 rounded-xl gradient-accent text-sm font-semibold mt-3 w-full">Send to <?= count($audience) ?> contacts</button>
            </div>

            <div class="glass rounded-2xl p-5">
                <h2 class="font-bold mb-3">Campaign history</h2>
                <table class="std">
                    <thead><tr><th>When</th><th>Subject</th><th>Audience</th><th>Sent</th><th>Failed</th></tr></thead>
                    <tbody>
                    <?php foreach ($campaigns as $c): ?>
                    <tr>
                        <td class="text-xs text-gray-500"><?= esc(substr((string) $c['created_at'], 0, 16)) ?></td>
                        <td class="text-xs max-w-52 truncate" title="<?= esc($c['subject'], 'attr') ?>"><?= esc($c['subject']) ?></td>
                        <td class="text-gray-400"><?= (int) $c['audience_size'] ?></td>
                        <td class="text-green-400"><?= (int) $c['sent'] ?></td>
                        <td class="<?= $c['failed'] ? 'text-red-400' : 'text-gray-600' ?>"><?= (int) $c['failed'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($campaigns)): ?><tr><td colspan="5" class="text-center text-gray-500 py-6">No campaigns yet</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
document.getElementById('testBtn').onclick = function () {
    this.disabled = true;
    staffPost('email/test', {}).then(function (r) { staffToast(r.message || '', r.success); document.getElementById('testBtn').disabled = false; });
};
document.getElementById('eSend').onclick = function () {
    if (!eSub.value.trim() || !eBody.value.trim()) { staffToast('Subject and body required', false); return; }
    if (!confirm('Send to <?= count($audience) ?> consented contacts?')) return;
    this.disabled = true; this.textContent = 'Sending…';
    staffPost('email/send', { subject: eSub.value, body: eBody.value }).then(function (r) {
        staffToast(r.message || '', r.success);
        if (r.success) setTimeout(function () { location.reload(); }, 1200);
        else { document.getElementById('eSend').disabled = false; document.getElementById('eSend').textContent = 'Send'; }
    });
};
</script>
