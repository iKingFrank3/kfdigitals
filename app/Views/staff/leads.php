<?php /** /staff/leads — pipeline. Vars: $leads,$statuses,$choosable,$counts,$interactions,$templates,$status,$priority,$mine,$q,$page,$pages,$total,$can */
$pb = ['new' => 'bg-brand-500/20 text-brand-300', 'contacted' => 'bg-sky-500/20 text-sky-300', 'responded' => 'bg-teal-500/20 text-teal-300', 'qualified' => 'bg-cyan-500/20 text-cyan-300', 'preview_sent' => 'bg-indigo-500/20 text-indigo-300', 'proposal_sent' => 'bg-violet-500/20 text-violet-300', 'checkout_sent' => 'bg-purple-500/20 text-purple-300', 'negotiation' => 'bg-amber-500/20 text-amber-300', 'won' => 'bg-green-500/20 text-green-300', 'lost' => 'bg-red-500/20 text-red-300', 'needs_template' => 'bg-fuchsia-500/20 text-fuchsia-300', 'not_interested' => 'bg-white/10 text-gray-400'];
$qs = function ($over = []) use ($status, $priority, $q, $mine) {
    $p = array_filter(array_merge(['status' => $status, 'priority' => $priority, 'q' => $q, 'mine' => $mine ? '1' : null], $over), fn ($v) => $v !== null && $v !== '');
    return '/staff/leads' . ($p ? '?' . http_build_query($p) : '');
};
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
        <h1 class="text-2xl font-bold">Leads <span class="text-sm font-normal text-gray-500">(<?= (int) $total ?>)</span></h1>
        <div class="flex items-center gap-2" data-tour="leads-filters">
            <form method="get" action="/staff/leads" class="flex gap-2">
                <input type="hidden" name="status" value="<?= esc($status, 'attr') ?>">
                <select name="priority" class="!w-auto !py-1.5 text-sm" onchange="this.form.submit()">
                    <option value="">All priorities</option>
                    <?php foreach (['high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $pv => $pl): ?>
                    <option value="<?= $pv ?>" <?= $priority === $pv ? 'selected' : '' ?>><?= $pl ?></option>
                    <?php endforeach; ?>
                </select>
                <input name="q" value="<?= esc($q ?? '', 'attr') ?>" placeholder="Search…" class="!w-48 !py-1.5 text-sm">
                <button class="px-3 py-1.5 rounded-xl gradient-accent text-xs font-semibold">Search</button>
            </form>
            <?php if ($can('leads.manage')): ?>
            <button id="addBtn" data-tour="leads-add" class="px-3 py-1.5 rounded-xl bg-green-500/20 text-green-300 text-xs font-semibold">+ Add lead</button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Status chips -->
    <div class="flex flex-wrap gap-1.5 mb-5">
        <a href="<?= $qs(['status' => null]) ?>" class="px-2.5 py-1 rounded-lg text-xs font-semibold <?= $status === '' ? 'bg-brand-500/20 text-brand-300' : 'bg-white/5 text-gray-400' ?>">All</a>
        <?php if (($role ?? 'va') === 'va'): ?>
        <a href="<?= $qs(['mine' => $mine ? null : '1']) ?>" class="px-2.5 py-1 rounded-lg text-xs font-semibold <?= $mine ? 'bg-amber-500/20 text-amber-300' : 'bg-white/5 text-gray-400' ?>">Mine</a>
        <?php endif; ?>
        <?php foreach ($statuses as $s): if (empty($counts[$s])) continue; ?>
        <a href="<?= $qs(['status' => $s]) ?>" class="px-2.5 py-1 rounded-lg text-xs font-semibold <?= $status === $s ? 'bg-brand-500/20 text-brand-300' : 'bg-white/5 text-gray-400' ?>"><?= esc(ucwords(str_replace('_', ' ', $s))) ?> (<?= $counts[$s] ?>)</a>
        <?php endforeach; ?>
    </div>

    <!-- Add-lead drawer -->
    <div id="addForm" class="glass rounded-2xl p-5 mb-5 hidden">
        <h2 class="font-bold mb-3 text-sm">New lead</h2>
        <div class="grid md:grid-cols-3 gap-3 text-sm">
            <input id="alName" placeholder="Business name *" class="!py-2">
            <input id="alEmail" placeholder="Email" class="!py-2">
            <input id="alPhone" placeholder="Phone" class="!py-2">
            <input id="alCity" placeholder="City" class="!py-2">
            <input id="alState" placeholder="State" class="!py-2">
            <select id="alPri" class="!py-2"><option value="medium">Medium priority</option><option value="high">High</option><option value="low">Low</option></select>
        </div>
        <textarea id="alNotes" placeholder="Notes" rows="2" class="!py-2 mt-3"></textarea>
        <button id="alSave" class="px-4 py-2 rounded-xl gradient-accent text-xs font-semibold mt-3">Save lead</button>
    </div>

    <div class="glass rounded-2xl p-5 overflow-x-auto">
        <table class="std min-w-[700px]">
            <thead><tr><th>Business</th><th>Contact</th><th>Location</th><th>Status</th><th>Priority</th><th>Score</th><th>Follow-up</th><th>Move</th></tr></thead>
            <tbody>
            <?php foreach ($leads as $li => $l): ?>
            <tr class="cursor-pointer lead-row" data-id="<?= (int) $l['id'] ?>" <?= $li === 0 ? 'data-tour="leads-row"' : '' ?>>
                <td class="font-semibold"><?= esc($l['business_name']) ?>
                    <div class="text-xs text-gray-600 font-normal"><?= esc($l['industry'] ?? '') ?>
                        <?php if (! empty($interactions[(int) $l['id']])): ?><span class="text-brand-300">· <?= (int) $interactions[(int) $l['id']] ?> interactions</span><?php endif; ?>
                    </div>
                </td>
                <td><div class="text-xs"><?= esc($l['email'] ?? '—') ?></div><div class="text-xs text-gray-600"><?= esc($l['phone'] ?? '') ?></div></td>
                <td class="text-xs text-gray-500"><?= esc(trim(($l['city'] ?? '') . ', ' . ($l['state'] ?? ''), ' ,')) ?></td>
                <td><span class="badge <?= $pb[$l['lead_status']] ?? 'bg-white/10 text-gray-300' ?>"><?= esc(strtoupper(str_replace('_', ' ', $l['lead_status']))) ?></span></td>
                <td><span class="badge <?= $l['contact_priority'] === 'high' ? 'bg-red-500/20 text-red-300' : ($l['contact_priority'] === 'low' ? 'bg-white/10 text-gray-400' : 'bg-amber-500/20 text-amber-300') ?>"><?= esc(strtoupper($l['contact_priority'])) ?></span></td>
                <td class="text-gray-400"><?= (int) $l['lead_score'] ?></td>
                <td class="text-xs <?= !empty($l['next_followup_date']) && $l['next_followup_date'] < date('Y-m-d') ? 'text-red-400 font-semibold' : 'text-gray-500' ?>"><?= esc(substr((string) $l['next_followup_date'], 0, 10) ?: '—') ?></td>
                <td>
                    <select class="mv !w-auto !py-1 !px-2 text-xs" data-id="<?= (int) $l['id'] ?>" <?= $li === 0 ? 'data-tour="leads-move"' : '' ?>>
                        <option value="">→ stage</option>
                        <?php foreach ($choosable as $s): if ($s === $l['lead_status']) continue; ?>
                        <option value="<?= $s ?>"><?= esc(ucwords(str_replace('_', ' ', $s))) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($leads)): ?><tr><td colspan="8" class="text-center text-gray-500 py-6">No leads match</td></tr><?php endif; ?>
            </tbody>
        </table>
        <?php if ($pages > 1): ?>
        <div class="flex gap-1.5 mt-4 justify-center">
            <?php for ($i = 1; $i <= $pages && $i <= 15; $i++): ?>
            <a href="<?= $qs(['page' => $i]) ?>" class="px-2.5 py-1 rounded text-xs <?= $i === $page ? 'bg-brand-500/20 text-brand-300' : 'bg-white/5 text-gray-400' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Lead detail slide-over -->
<div id="leadDrawer" class="fixed inset-y-0 right-0 w-full sm:w-[26rem] bg-surface-900 border-l border-white/10 shadow-2xl transform translate-x-full transition-transform z-50 flex flex-col">
    <div class="p-4 border-b border-white/10 flex items-center justify-between">
        <b id="ldName">Lead</b>
        <button id="ldClose" class="text-gray-500 hover:text-white text-lg leading-none">&times;</button>
    </div>
    <div class="flex-1 overflow-y-auto p-4 text-sm">
        <div id="ldMeta" class="text-xs text-gray-500 mb-4"></div>
        <div class="flex flex-wrap gap-2 mb-4" data-tour="ld-actions">
            <?php if ($can('sites.create_preview')): ?>
            <select id="ldTpl" class="!w-auto !py-1.5 text-xs">
                <?php foreach ($templates as $t): ?>
                <option value="<?= (int) $t['id'] ?>"><?= esc($t['name']) ?> (<?= esc($t['template_type']) ?>)</option>
                <?php endforeach; ?>
            </select>
            <button id="ldPreview" class="px-3 py-1.5 rounded-lg bg-brand-500/20 text-brand-300 text-xs font-semibold">Create preview</button>
            <button id="ldAccess" class="px-3 py-1.5 rounded-lg bg-green-500/20 text-green-300 text-xs font-semibold">Get client access</button>
            <?php endif; ?>
            <?php if ($can('checkout.create_link')): ?>
            <button id="ldCheckout" class="px-3 py-1.5 rounded-lg bg-purple-500/20 text-purple-300 text-xs font-semibold">Copy checkout link</button>
            <?php endif; ?>
            <?php if ($can('leads.assign') && ($role ?? 'va') !== 'admin'): ?>
            <button id="ldClaim" class="px-3 py-1.5 rounded-lg bg-amber-500/20 text-amber-300 text-xs font-semibold hidden">Claim lead</button>
            <?php endif; ?>
            <a id="ldScripts" href="/staff/scripts" target="_blank" data-tour="ld-scripts" class="px-3 py-1.5 rounded-lg bg-sky-500/20 text-sky-300 text-xs font-semibold"><i class="fas fa-message mr-1"></i>Scripts</a>
            <?php if ($can('leads.manage')): ?>
            <button id="ldEdit" class="px-3 py-1.5 rounded-lg bg-white/10 text-gray-300 text-xs font-semibold"><i class="fas fa-pen mr-1"></i>Edit</button>
            <?php endif; ?>
        </div>
        <?php if ($can('leads.manage')): ?>
        <!-- Edit-lead panel — corrects details on an existing lead; the
             diff is logged to History automatically. -->
        <div id="ldEditForm" class="glass rounded-xl p-3 mb-4 hidden">
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Edit lead</h3>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <input id="leName"  placeholder="Business name *" class="!py-1.5 col-span-2">
                <input id="leEmail" placeholder="Email" class="!py-1.5">
                <input id="lePhone" placeholder="Phone" class="!py-1.5">
                <input id="leCity"  placeholder="City" class="!py-1.5">
                <input id="leState" placeholder="State" class="!py-1.5">
                <input id="leInd"   placeholder="Industry" class="!py-1.5">
                <select id="lePri" class="!py-1.5"><option value="high">High</option><option value="medium">Medium</option><option value="low">Low</option></select>
            </div>
            <textarea id="leNotes" rows="2" placeholder="Notes" class="!py-1.5 mt-2 text-xs"></textarea>
            <div class="flex gap-2 mt-2">
                <button id="leSave" class="px-3 py-1.5 rounded-lg gradient-accent text-xs font-semibold">Save changes</button>
                <button id="leCancel" class="px-3 py-1.5 rounded-lg bg-white/10 text-gray-400 text-xs font-semibold">Cancel</button>
            </div>
        </div>
        <?php endif; ?>
        <div id="ldLinks" class="text-xs mb-4 space-y-1"></div>
        <?php if ($can('leads.interactions')): ?>
        <div class="glass rounded-xl p-3 mb-4" data-tour="ld-log">
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Log interaction</h3>
            <div class="flex gap-2 mb-2">
                <select id="liKind" class="!w-auto !py-1.5 text-xs"><option value="call">Call</option><option value="email">Email</option><option value="meeting">Meeting</option><option value="note" selected>Note</option></select>
                <input id="liFollow" type="date" class="!w-auto !py-1.5 text-xs" title="Next follow-up">
            </div>
            <textarea id="liBody" rows="2" placeholder="What happened?" class="!py-2 text-xs"></textarea>
            <button id="liSave" class="mt-2 px-3 py-1.5 rounded-lg gradient-accent text-xs font-semibold">Log</button>
        </div>
        <?php endif; ?>
        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">History</h3>
        <div id="ldHistory" class="space-y-2 text-xs" data-tour="ld-history"></div>
    </div>
</div>
<div id="ldOverlay" class="fixed inset-0 bg-black/50 z-40 hidden"></div>

<script>
var LEAD_CAPS = {
    preview: <?= $can('sites.create_preview') ? 'true' : 'false' ?>,
    checkout: <?= $can('checkout.create_link') ? 'true' : 'false' ?>,
    interactions: <?= $can('leads.interactions') ? 'true' : 'false' ?>
};
document.getElementById('addBtn')?.addEventListener('click', function () { document.getElementById('addForm').classList.toggle('hidden'); });
document.getElementById('alSave')?.addEventListener('click', function () {
    staffPost('leads/add', {
        business_name: alName.value, email: alEmail.value, phone: alPhone.value,
        city: alCity.value, state: alState.value, contact_priority: alPri.value, notes: alNotes.value
    }).then(function (r) { staffToast(r.message || '', r.success); if (r.success) setTimeout(function () { location.reload(); }, 900); });
});
document.querySelectorAll('.mv').forEach(function (s) {
    s.onchange = function (e) {
        e.stopPropagation();
        if (!s.value) return;
        staffPost('leads/status', { id: s.dataset.id, status: s.value }).then(function (r) {
            staffToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 700); else s.value = '';
        });
    };
    s.onclick = function (e) { e.stopPropagation(); };
});

// ---- lead detail drawer ---------------------------------------------------
var curLead = 0;
function openDrawer(id) {
    curLead = id;
    fetch('/staff/leads/' + id + '/detail').then(function (r) { return r.json(); }).then(function (j) {
        if (!j.success) { staffToast(j.message || 'Cannot open lead', false); return; }
        var l = j.lead;
        document.getElementById('ldName').textContent = l.business_name || ('Lead #' + id);
        document.getElementById('ldMeta').innerHTML =
            (l.email ? esc(l.email) + ' · ' : '') + (l.phone ? esc(l.phone) + ' · ' : '') +
            (l.city || l.state ? esc([l.city, l.state].filter(Boolean).join(', ')) + ' · ' : '') +
            'status ' + esc((l.lead_status || '').replace(/_/g, ' '));
        var ldScripts = document.getElementById('ldScripts');
        if (ldScripts) ldScripts.href = '/staff/scripts?lead=' + id + '&business=' + encodeURIComponent(l.business_name || '');
        // Restore the lead's planned template (blank = first option).
        var ldTplSel = document.getElementById('ldTpl');
        if (ldTplSel) ldTplSel.value = l.template_id || ldTplSel.options[0].value;
        var hist = '';
        (j.interactions || []).forEach(function (i) {
            hist += '<div class="glass rounded-lg p-2"><div class="flex justify-between text-gray-500"><span class="font-semibold text-gray-300">' + esc(i.kind) + '</span><span>' + esc((i.created_at || '').slice(0, 16)) + '</span></div>' +
                (i.body ? '<div class="mt-1 text-gray-400">' + esc(i.body) + '</div>' : '') +
                (i.next_followup_date ? '<div class="mt-1 text-amber-300">Follow-up ' + esc(i.next_followup_date) + '</div>' : '') + '</div>';
        });
        document.getElementById('ldHistory').innerHTML = hist || '<div class="text-gray-600">No interactions yet</div>';
        var claimBtn = document.getElementById('ldClaim');
        if (claimBtn) {
            var unowned = !l.owner_va_id || l.owner_va_id === '0' || l.owner_va_id === 0;
            claimBtn.classList.toggle('hidden', !unowned);
        }
        var links = '';
        (j.drafts || []).forEach(function (d) {
            var actions = '';
            if (['paid', 'expired', 'abandoned'].indexOf(d.status) === -1) {
                actions = ' <button class="dAccess px-1.5 py-0.5 rounded bg-green-500/20 text-green-300 text-[10px]" data-draft="' + d.id + '">access</button>';
            }
            var acc = d.access_code ? ' <span class="font-mono text-amber-300/70">' + esc(d.access_code) + '</span>' : '';
            links += '<div><a class="text-brand-300" href="/create/' + esc(d.code) + '" target="_blank">draft #' + d.id + ' (' + esc(d.status) + ')</a>' + acc + actions + '</div>';
        });
        document.getElementById('ldLinks').innerHTML = links;
        // Prime the edit form with the lead's current details.
        var ef = document.getElementById('ldEditForm');
        if (ef) {
            ef.classList.add('hidden');
            document.getElementById('leName').value = l.business_name || '';
            document.getElementById('leEmail').value = l.email || '';
            document.getElementById('lePhone').value = l.phone || '';
            document.getElementById('leCity').value = l.city || '';
            document.getElementById('leState').value = l.state || '';
            document.getElementById('leInd').value = l.industry || '';
            document.getElementById('lePri').value = l.contact_priority || 'medium';
            document.getElementById('leNotes').value = l.notes || '';
        }
        document.getElementById('leadDrawer').classList.remove('translate-x-full');
        document.getElementById('ldOverlay').classList.remove('hidden');
        // If the leads tour reached the drawer step group, keep it going inside.
        if (window.KFTourDrawer) window.KFTourDrawer();
    });
}
function closeDrawer() {
    document.getElementById('leadDrawer').classList.add('translate-x-full');
    document.getElementById('ldOverlay').classList.add('hidden');
}
function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
document.querySelectorAll('.lead-row').forEach(function (tr) {
    tr.addEventListener('click', function () { openDrawer(tr.dataset.id); });
});
document.getElementById('ldClose').onclick = closeDrawer;
document.getElementById('ldOverlay').onclick = closeDrawer;

document.getElementById('ldPreview')?.addEventListener('click', function () {
    staffPost('prospects/preview', { lead_id: curLead, template_id: document.getElementById('ldTpl').value }).then(function (r) {
        staffToast(r.message || '', r.success);
        if (r.success && r.create_url) {
            document.getElementById('ldLinks').innerHTML =
                '<div><b class="text-gray-400">View only — share with prospect:</b> <a class="text-brand-300" href="' + r.preview_url + '" target="_blank">' + r.preview_url + '</a></div>' +
                '<div><b class="text-gray-400">Edit — internal:</b> <a class="text-gray-400" href="' + r.create_url + '" target="_blank">' + r.create_url + '</a></div>' +
                (r.copy_text ? '<button id="ldPvCopy" class="mt-1 px-2.5 py-1 rounded bg-brand-500/20 text-brand-300 font-semibold">Copy message</button>' : '');
            if (r.copy_text) {
                document.getElementById('ldPvCopy').onclick = function () {
                    if (navigator.clipboard) { navigator.clipboard.writeText(r.copy_text); staffToast('Copied — paste it to the prospect', true); }
                };
            }
        }
    });
});
// Template choice persists as the lead's planned template — the same
// value feeds Create preview, so picking once sets both.
document.getElementById('ldTpl')?.addEventListener('change', function () {
    staffPost('leads/update', { id: curLead, template_id: this.value }).then(function (r) {
        staffToast(r.message || '', r.success);
    });
});
document.getElementById('ldCheckout')?.addEventListener('click', function () {
    staffPost('prospects/checkout', { lead_id: curLead }).then(function (r) {
        staffToast(r.message || '', r.success);
        if (r.success && r.checkout_url) {
            document.getElementById('ldLinks').innerHTML = '<div><a class="text-purple-300" href="' + r.checkout_url + '" target="_blank">' + r.checkout_url + '</a></div>';
            if (navigator.clipboard) navigator.clipboard.writeText(r.checkout_url);
        }
    });
});
document.getElementById('ldAccess')?.addEventListener('click', function () {
    staffPost('prospects/access', { lead_id: curLead }).then(function (r) {
        staffToast(r.message || '', r.success);
        if (r.success && r.copy_text) {
            var box = '<div class="glass rounded-lg p-3 text-xs">'
                + '<div class="mb-1"><b>Portal:</b> <a class="text-brand-300" href="' + r.portal_url + '" target="_blank">' + r.portal_url + '</a></div>'
                + '<div class="mb-1"><b>Access code:</b> <span class="font-mono text-amber-300">' + esc(r.access_code) + '</span> · <b>Passcode:</b> <span class="font-mono text-amber-300">' + esc(r.passcode) + '</span></div>'
                + '<button id="ldCopy" class="mt-1 px-2.5 py-1 rounded bg-brand-500/20 text-brand-300 font-semibold">Copy message</button></div>';
            document.getElementById('ldLinks').insertAdjacentHTML('afterbegin', box);
            document.getElementById('ldCopy').onclick = function () {
                if (navigator.clipboard) { navigator.clipboard.writeText(r.copy_text); staffToast('Copied — paste it to the client', true); }
            };
        }
    });
});
// Draft access minting (rendered rows in the history links area)
document.getElementById('ldLinks').addEventListener('click', function (e) {
    if (!e.target.classList.contains('dAccess')) return;
    staffPost('prospects/access', { draft_id: e.target.dataset.draft }).then(function (r) {
        staffToast(r.message || '', r.success);
        if (r.success && r.copy_text) {
            var box = '<div class="glass rounded-lg p-3 text-xs">'
                + '<div class="mb-1"><b>Portal:</b> <a class="text-brand-300" href="' + r.portal_url + '" target="_blank">' + r.portal_url + '</a></div>'
                + '<div class="mb-1"><b>Access code:</b> <span class="font-mono text-amber-300">' + esc(r.access_code) + '</span> · <b>Passcode:</b> <span class="font-mono text-amber-300">' + esc(r.passcode) + '</span></div>'
                + '<button class="dCopy mt-1 px-2.5 py-1 rounded bg-brand-500/20 text-brand-300 font-semibold" data-text="' + esc(r.copy_text).replace(/"/g, '&quot;') + '">Copy message</button></div>';
            e.target.closest('div').insertAdjacentHTML('afterend', box);
        }
    });
    if (e.target.classList.contains('dCopy') && navigator.clipboard) {
        navigator.clipboard.writeText(e.target.dataset.text || '');
        staffToast('Copied — paste it to the client', true);
    }
});
document.getElementById('ldClaim')?.addEventListener('click', function () {
    staffPost('leads/claim', { lead_id: curLead }).then(function (r) {
        staffToast(r.message || '', r.success);
        if (r.success) { document.getElementById('ldClaim').classList.add('hidden'); openDrawer(curLead); }
    });
});
document.getElementById('ldEdit')?.addEventListener('click', function () {
    document.getElementById('ldEditForm').classList.toggle('hidden');
});
document.getElementById('leCancel')?.addEventListener('click', function () {
    document.getElementById('ldEditForm').classList.add('hidden');
});
document.getElementById('leSave')?.addEventListener('click', function () {
    staffPost('leads/update', {
        id: curLead,
        business_name: document.getElementById('leName').value,
        email: document.getElementById('leEmail').value,
        phone: document.getElementById('lePhone').value,
        city: document.getElementById('leCity').value,
        state: document.getElementById('leState').value,
        industry: document.getElementById('leInd').value,
        contact_priority: document.getElementById('lePri').value,
        notes: document.getElementById('leNotes').value
    }).then(function (r) {
        staffToast(r.message || '', r.success);
        if (r.success) setTimeout(function () { location.reload(); }, 700);
    });
});
document.getElementById('liSave')?.addEventListener('click', function () {
    staffPost('leads/interactions', {
        lead_id: curLead, kind: document.getElementById('liKind').value,
        body: document.getElementById('liBody').value, next_followup: document.getElementById('liFollow').value
    }).then(function (r) {
        staffToast(r.message || '', r.success);
        if (r.success) { document.getElementById('liBody').value = ''; openDrawer(curLead); }
    });
});
</script>
<?= \App\Academy\Tours::script('leads', 'tour.leads') ?>
<script>
// Drawer-leg of the leads tour: after the list steps, clicking a row
// (auto-opened by the tour) continues inside the drawer.
(function () {
    var m = location.search.match(/[?&]tour=([a-z0-9-]+)/i);
    if (!m || m[1] !== 'leads') return;
    window.KFTourDrawer = function () {
        var steps = <?= json_encode(\App\Academy\Tours::for('lead-drawer') ?? [], JSON_UNESCAPED_SLASHES) ?>;
        if (steps.length) {
            window.KF_TOUR = { tour: 'lead-drawer', steps: steps, lesson: 'tour.leads' };
        }
    };
    // Chain: when the list tour finishes, open the first lead and run the drawer leg.
    var orig = window.KF_TOUR_DONE;
    window.KF_TOUR_DONE = function (done) {
        if (orig) orig(done);
        if (done && window.KF_TOUR && window.KF_TOUR.tour === 'leads') {
            var first = document.querySelector('.lead-row');
            if (first) first.click();
        }
    };
    // Swap config when the drawer opens mid-tour.
    var _open = openDrawer;
    openDrawer = function (id) {
        _open(id);
        if (window.KF_TOUR && window.KF_TOUR.tour === 'lead-drawer' && window.KFTour) {
            window.KFTour.start();
        }
    };
})();
</script>
