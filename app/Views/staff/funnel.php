<?php /** /staff/funnel — leads pipeline + drafts + premium domains. Vars: $stages,$leads,$drafts,$domains */
$order = ['visited','lead','draft','checkout','paid','provisioned','live'];
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-6">Sales funnel</h1>

    <!-- Stage pipeline -->
    <div class="grid grid-cols-3 md:grid-cols-7 gap-2 mb-8">
        <?php foreach ($order as $s): $c = $stages[$s] ?? 0; ?>
        <div class="glass rounded-xl p-3 text-center">
            <div class="text-xl font-extrabold"><?= $c ?></div>
            <div class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider"><?= esc($s) ?></div>
        </div>
        <?php endforeach; ?>
        <?php foreach ($stages as $s => $c): if (in_array($s, $order, true)) continue; ?>
        <div class="glass rounded-xl p-3 text-center">
            <div class="text-xl font-extrabold"><?= $c ?></div>
            <div class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider"><?= esc($s) ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Funnel leads -->
    <div class="glass rounded-2xl p-5 mb-6">
        <h2 class="font-bold mb-3">Leads by stage</h2>
        <table class="std">
            <thead><tr><th>Business</th><th>Contact</th><th>Stage</th><th>Source</th><th>Consent</th><th>Last seen</th></tr></thead>
            <tbody>
            <?php foreach ($leads as $l): ?>
            <tr>
                <td class="font-semibold"><?= esc($l['business_name']) ?></td>
                <td><div class="text-xs"><?= esc($l['email'] ?? '—') ?></div><div class="text-xs text-gray-600"><?= esc($l['phone'] ?? '') ?></div></td>
                <td><span class="badge bg-brand-500/20 text-brand-300"><?= esc(strtoupper($l['funnel_stage'])) ?></span></td>
                <td class="text-gray-500 text-xs"><?= esc($l['source'] ?? '—') ?></td>
                <td><?= !empty($l['marketing_consent']) ? '<span class="text-green-400 text-xs">yes</span>' : '<span class="text-gray-600 text-xs">no</span>' ?></td>
                <td class="text-gray-500 text-xs"><?= esc(substr((string) ($l['last_seen_at'] ?? $l['created_at']), 0, 16)) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($leads)): ?><tr><td colspan="6" class="text-center text-gray-500 py-6">No funnel leads</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="grid lg:grid-cols-2 gap-4">
        <!-- Recent drafts -->
        <div class="glass rounded-2xl p-5">
            <h2 class="font-bold mb-3">Recent drafts</h2>
            <?php foreach ($drafts as $d): ?>
            <div class="flex justify-between items-center text-sm py-1.5 border-b border-white/5 last:border-0">
                <div>
                    <span class="font-semibold"><?= esc($d['template_name'] ?? '—') ?></span>
                    <span class="text-gray-500 text-xs">· <?= esc($d['email'] ?? $d['code']) ?></span>
                </div>
                <div class="flex items-center gap-2 text-xs text-gray-500">
                    <span class="badge <?= $d['status'] === 'paid' ? 'bg-green-500/20 text-green-300' : 'bg-white/10 text-gray-400' ?>"><?= esc(strtoupper($d['status'])) ?></span>
                    <?= esc(substr((string) $d['updated_at'], 0, 10)) ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($drafts)): ?><div class="text-sm text-gray-500">No drafts</div><?php endif; ?>
        </div>
        <!-- Custom-domain drafts (pro plan) -->
        <div class="glass rounded-2xl p-5">
            <h2 class="font-bold mb-3">Custom domain drafts</h2>
            <?php foreach ($domains as $d): ?>
            <div class="flex justify-between items-center text-sm py-1.5 border-b border-white/5 last:border-0">
                <div>
                    <span class="font-semibold"><?= esc($d['web_address'] ?: '—') ?></span>
                    <span class="text-gray-500 text-xs">· <?= esc($d['business_name'] ?? $d['email'] ?? '—') ?></span>
                </div>
                <span class="badge <?= $d['status'] === 'paid' ? 'bg-green-500/20 text-green-300' : 'bg-white/10 text-gray-400' ?>"><?= esc(strtoupper($d['status'])) ?></span>
            </div>
            <?php endforeach; ?>
            <?php if (empty($domains)): ?><div class="text-sm text-gray-500">None</div><?php endif; ?>
        </div>
    </div>
</div>
