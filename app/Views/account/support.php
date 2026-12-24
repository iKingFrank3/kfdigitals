<?php /** /account/support — open tickets + new-ticket form. Vars: $tickets,$categories,$priorities */
$sb = ['open' => 'bg-red-500/20 text-red-300', 'in_progress' => 'bg-amber-500/20 text-amber-300', 'waiting_customer' => 'bg-sky-500/20 text-sky-300', 'resolved' => 'bg-green-500/20 text-green-300', 'closed' => 'bg-white/10 text-gray-400'];
?>
<div class="max-w-4xl mx-auto">
    <h1 class="text-2xl font-bold mb-6">Support</h1>

    <div class="glass rounded-2xl p-5 mb-6">
        <h2 class="font-bold mb-3">Open a ticket</h2>
        <div class="grid md:grid-cols-2 gap-3 mb-3">
            <input id="tSub" placeholder="Subject *" class="!py-2">
            <div class="grid grid-cols-2 gap-3">
                <select id="tCat" class="!py-2">
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= $c ?>" <?= $c === 'general' ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $c))) ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="tPri" class="!py-2">
                    <?php foreach ($priorities as $p): ?>
                    <option value="<?= $p ?>" <?= $p === 'medium' ? 'selected' : '' ?>><?= esc(ucfirst($p)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <textarea id="tMsg" rows="5" placeholder="Describe the issue — what you tried, what happened, any error text *" class="!py-2"></textarea>
        <button id="tSend" class="px-4 py-2 rounded-xl gradient-accent text-sm font-semibold mt-3">Submit ticket</button>
    </div>

    <div class="glass rounded-2xl p-5">
        <h2 class="font-bold mb-3">Your tickets</h2>
        <table class="std">
            <thead><tr><th>Ticket</th><th>Subject</th><th>Category</th><th>Status</th><th>Opened</th></tr></thead>
            <tbody>
            <?php foreach ($tickets as $t): ?>
            <tr>
                <td class="text-xs text-gray-500">#<?= esc($t['ticket_number']) ?></td>
                <td class="text-xs max-w-56 truncate" title="<?= esc($t['subject'], 'attr') ?>"><?= esc($t['subject']) ?></td>
                <td class="text-xs text-gray-400"><?= esc(ucwords(str_replace('_', ' ', $t['category']))) ?></td>
                <td><span class="badge <?= $sb[$t['status']] ?? '' ?>"><?= esc(strtoupper(str_replace('_', ' ', $t['status']))) ?></span></td>
                <td class="text-xs text-gray-500"><?= esc(substr((string) $t['created_at'], 0, 10)) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($tickets)): ?><tr><td colspan="5" class="text-center text-gray-500 py-6">No tickets yet — open one above and we'll jump on it</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
document.getElementById('tSend').onclick = function () {
    if (!tSub.value.trim() || !tMsg.value.trim()) { acctToast('Subject and message required', false); return; }
    this.disabled = true;
    acctPost('support/create', {
        subject: tSub.value, message: tMsg.value, category: tCat.value, priority: tPri.value
    }).then(function (r) {
        acctToast(r.message || '', r.success);
        if (r.success) setTimeout(function () { location.reload(); }, 1000);
        else document.getElementById('tSend').disabled = false;
    });
};
</script>
