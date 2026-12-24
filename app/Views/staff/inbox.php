<?php /** /staff/inbox — tickets + contact submissions.
 * Vars: $tickets,$contacts,$staffers,$scope,$isAdmin,$me,$hasContactAssignee,$can */
$tb = ['open' => 'bg-red-500/20 text-red-300', 'in_progress' => 'bg-amber-500/20 text-amber-300', 'resolved' => 'bg-green-500/20 text-green-300', 'closed' => 'bg-white/10 text-gray-400'];
$cb = ['new' => 'bg-red-500/20 text-red-300', 'contacted' => 'bg-amber-500/20 text-amber-300', 'in_progress' => 'bg-brand-500/20 text-brand-300', 'completed' => 'bg-green-500/20 text-green-300', 'cancelled' => 'bg-white/10 text-gray-400'];
$sel = function ($type, $id, $current, $opts) {
    $o = '<select class="ist !w-auto !py-1 !px-2 text-xs" data-type="' . $type . '" data-id="' . (int) $id . '"><option value="">→ status</option>';
    foreach ($opts as $s) {
        if ($s === $current) continue;
        $o .= '<option value="' . $s . '">' . esc(ucwords(str_replace('_', ' ', $s))) . '</option>';
    }
    return $o . '</select>';
};
/** Owner cell: name badge; Claim for unassigned (VA); reassign select (admin). */
$own = function ($type, $row) use ($isAdmin, $me, $staffers) {
    $a = (int) ($row['assigned_to'] ?? 0);
    $o = '<span class="text-xs ' . ($a === $me ? 'text-amber-300 font-semibold' : 'text-gray-500') . '">'
       . ($a ? esc($row['assignee_name'] ?? ('#' . $a)) : '—') . '</span>';
    if (! $a && ! $isAdmin) {
        $o .= ' <button class="claim px-2 py-0.5 rounded bg-amber-500/20 text-amber-300 text-xs" data-type="' . $type . '" data-id="' . (int) $row['id'] . '">Claim</button>';
    } elseif ($isAdmin) {
        $o .= ' <select class="ias !w-auto !py-0.5 !px-1 text-xs" data-type="' . $type . '" data-id="' . (int) $row['id'] . '"><option value="0">—</option>';
        foreach ($staffers as $s) {
            $o .= '<option value="' . (int) $s['id'] . '"' . ($a === (int) $s['id'] ? ' selected' : '') . '>' . esc($s['username']) . '</option>';
        }
        $o .= '</select>';
    }
    return $o;
};
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold">Inbox</h1>
        <?php if ($isAdmin): ?>
        <div class="flex gap-1.5">
            <?php foreach (['' => 'All', 'mine' => 'Mine', 'unassigned' => 'Unassigned'] as $sv => $sl): ?>
            <a href="/staff/inbox<?= $sv !== '' ? '?scope=' . $sv : '' ?>" class="px-2.5 py-1 rounded-lg text-xs font-semibold <?= $scope === $sv ? 'bg-brand-500/20 text-brand-300' : 'bg-white/5 text-gray-400' ?>"><?= $sl ?></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="glass rounded-2xl p-5 mb-6">
        <h2 class="font-bold mb-3">Support tickets <span class="text-xs font-normal text-gray-500">(<?= count($tickets) ?>)</span></h2>
        <table class="std">
            <thead><tr><th>Ticket</th><th>Customer</th><th>Subject</th><th>Category</th><th>Priority</th><th>Status</th><th>Owner</th><th>Opened</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($tickets as $t): ?>
            <tr>
                <td class="text-gray-500">#<?= esc($t['ticket_number'] ?? $t['id']) ?></td>
                <td><div class="text-xs"><?= esc($t['customer_name'] ?? '—') ?></div><div class="text-xs text-gray-600"><?= esc($t['customer_email'] ?? '') ?></div></td>
                <td class="text-xs max-w-52 truncate"><button type="button" class="imsg text-left text-brand-300 hover:text-brand-200 underline decoration-dotted underline-offset-2 cursor-pointer" data-type="ticket" data-id="<?= (int) $t['id'] ?>" title="Open full ticket"><?= esc($t['subject'] ?? '—') ?></button></td>
                <td class="text-xs text-gray-500"><?= esc($t['category'] ?? '—') ?></td>
                <td><span class="badge <?= in_array($t['priority'], ['urgent', 'high'], true) ? 'bg-red-500/20 text-red-300' : 'bg-white/10 text-gray-400' ?>"><?= esc(strtoupper($t['priority'] ?? 'med')) ?></span></td>
                <td><span class="badge <?= $tb[$t['status']] ?? '' ?>"><?= esc(strtoupper(str_replace('_', ' ', $t['status']))) ?></span></td>
                <td><?= $own('ticket', $t) ?></td>
                <td class="text-xs text-gray-500"><?= esc(substr((string) $t['created_at'], 0, 10)) ?></td>
                <td><?= $sel('ticket', $t['id'], $t['status'], ['open', 'in_progress', 'waiting_customer', 'resolved', 'closed']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($tickets)): ?><tr><td colspan="9" class="text-center text-gray-500 py-6">No tickets — queue is empty</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="glass rounded-2xl p-5">
        <h2 class="font-bold mb-3">Contact submissions <span class="text-xs font-normal text-gray-500">(<?= count($contacts) ?>)</span></h2>
        <table class="std">
            <thead><tr><th>Name</th><th>Company</th><th>Contact</th><th>Services</th><th>Message</th><th>Source</th><th>Status</th><th>Owner</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($contacts as $c): ?>
            <tr>
                <td class="font-semibold text-xs"><?= esc($c['name'] ?? '—') ?></td>
                <td class="text-xs"><?= esc($c['company'] ?? '—') ?></td>
                <td><div class="text-xs"><?= esc($c['email'] ?? '') ?></div><div class="text-xs text-gray-600"><?= esc($c['phone'] ?? '') ?></div></td>
                <td class="text-xs text-gray-400"><?= esc($c['services'] ?? '—') ?></td>
                <td class="text-xs text-gray-500 max-w-56 truncate"><button type="button" class="imsg text-left text-brand-300 hover:text-brand-200 underline decoration-dotted underline-offset-2 cursor-pointer" data-type="contact" data-id="<?= (int) $c['id'] ?>" title="Open full message"><?= esc($c['message'] ?? '—') ?></button></td>
                <td class="text-xs text-gray-500"><?= esc($c['source'] ?? '—') ?></td>
                <td><span class="badge <?= $cb[$c['status']] ?? '' ?>"><?= esc(strtoupper(str_replace('_', ' ', $c['status']))) ?></span></td>
                <td><?= !empty($hasContactAssignee) ? $own('contact', $c) : '<span class="text-xs text-gray-600">—</span>' ?></td>
                <td><?= $sel('contact', $c['id'], $c['status'], ['new', 'contacted', 'in_progress', 'completed', 'cancelled']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($contacts)): ?><tr><td colspan="9" class="text-center text-gray-500 py-6">No submissions — queue is empty</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php /* Full-message modal — opened by clicking a ticket subject or contact
   message. Content is fetched fresh per click and rendered via textContent
   only: every field is untrusted customer input. */ ?>
<div id="imModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="imTitle">
    <div id="imBackdrop" class="absolute inset-0 bg-black/70"></div>
    <div class="relative glass rounded-2xl w-full max-w-2xl max-h-[85vh] flex flex-col">
        <div class="flex items-start justify-between gap-4 p-5 border-b border-white/10">
            <div class="min-w-0">
                <div id="imKicker" class="text-xs text-gray-500 mb-1"></div>
                <h3 id="imTitle" class="font-bold text-lg leading-snug break-words"></h3>
            </div>
            <button type="button" id="imClose" class="shrink-0 px-2 py-1 rounded-lg bg-white/5 hover:bg-white/10 text-gray-400 hover:text-gray-200 text-sm" aria-label="Close">✕</button>
        </div>
        <div id="imScroll" class="overflow-y-auto p-5 space-y-4">
            <div id="imLoading" class="text-sm text-gray-500 py-8 text-center">Loading…</div>
            <div id="imError" class="hidden text-sm text-red-300 py-8 text-center"></div>
            <div id="imContent" class="hidden space-y-4">
                <dl id="imMeta" class="grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-3"></dl>
                <div>
                    <div id="imBodyLabel" class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5"></div>
                    <div id="imBody" class="text-sm leading-relaxed whitespace-pre-wrap break-words bg-white/5 rounded-xl p-4 max-h-72 overflow-y-auto"></div>
                </div>
                <div id="imNotesWrap" class="hidden">
                    <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">Internal notes</div>
                    <div id="imNotes" class="text-sm leading-relaxed whitespace-pre-wrap break-words bg-amber-500/10 border border-amber-500/20 rounded-xl p-4"></div>
                </div>
                <div id="imResolutionWrap" class="hidden">
                    <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">Resolution</div>
                    <div id="imResolution" class="text-sm leading-relaxed whitespace-pre-wrap break-words bg-green-500/10 border border-green-500/20 rounded-xl p-4"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('imModal');
    var close = function () { modal.classList.add('hidden'); modal.classList.remove('flex'); };
    document.getElementById('imClose').onclick = close;
    document.getElementById('imBackdrop').onclick = close;
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) close();
    });

    // Meta field row — textContent assignment is the escaping boundary.
    function meta(dl, label, value, href) {
        if (value === null || value === undefined || value === '') return;
        var wrap = document.createElement('div');
        var dt = document.createElement('dt');
        dt.className = 'text-xs text-gray-500';
        dt.textContent = label;
        var dd = document.createElement('dd');
        dd.className = 'text-xs font-medium break-words';
        if (href) {
            var a = document.createElement('a');
            a.className = 'text-brand-300 hover:text-brand-200 underline';
            a.href = href;
            a.textContent = value;
            dd.appendChild(a);
        } else {
            dd.textContent = value;
        }
        wrap.appendChild(dt); wrap.appendChild(dd);
        dl.appendChild(wrap);
    }

    function show(state) {
        document.getElementById('imLoading').classList.toggle('hidden', state !== 'loading');
        document.getElementById('imError').classList.toggle('hidden', state !== 'error');
        document.getElementById('imContent').classList.toggle('hidden', state !== 'ready');
    }

    function openItem(type, id) {
        modal.classList.remove('hidden'); modal.classList.add('flex');
        show('loading');
        fetch('/staff/inbox/item/' + encodeURIComponent(type) + '/' + encodeURIComponent(id), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) { return r.json(); }).then(function (r) {
            if (!r.success || !r.item) {
                document.getElementById('imError').textContent = r.message || 'Could not load this message';
                show('error');
                return;
            }
            var it = r.item;
            var dl = document.getElementById('imMeta');
            dl.innerHTML = '';
            var notesWrap = document.getElementById('imNotesWrap');
            var resWrap = document.getElementById('imResolutionWrap');

            if (r.type === 'ticket') {
                document.getElementById('imKicker').textContent = 'Ticket #' + (it.ticket_number || it.id) + ' · ' + (it.status || '').replace(/_/g, ' ') + ' · ' + (it.priority || '') + ' priority';
                document.getElementById('imTitle').textContent = it.subject || '(no subject)';
                meta(dl, 'Customer', it.customer_name);
                meta(dl, 'Email', it.customer_email, it.customer_email ? 'mailto:' + it.customer_email : null);
                meta(dl, 'Phone', it.customer_phone, it.customer_phone ? 'tel:' + it.customer_phone : null);
                meta(dl, 'Category', it.category);
                meta(dl, 'Opened', (it.created_at || '').slice(0, 16));
                meta(dl, 'Resolved', it.resolved_at ? it.resolved_at.slice(0, 16) : '');
                document.getElementById('imBodyLabel').textContent = 'Full message';
                document.getElementById('imBody').textContent = it.description || '(no message body)';
                document.getElementById('imNotes').textContent = it.admin_notes || '';
                notesWrap.classList.toggle('hidden', !it.admin_notes);
                document.getElementById('imResolution').textContent = it.resolution || '';
                resWrap.classList.toggle('hidden', !it.resolution);
            } else {
                document.getElementById('imKicker').textContent = 'Contact submission #' + it.id + ' · ' + (it.status || '').replace(/_/g, ' ') + (it.source ? ' · via ' + it.source : '');
                document.getElementById('imTitle').textContent = (it.name || '(no name)') + (it.company ? ' — ' + it.company : '');
                meta(dl, 'Email', it.email, it.email ? 'mailto:' + it.email : null);
                meta(dl, 'Phone', it.phone, it.phone ? 'tel:' + it.phone : null);
                meta(dl, 'Services', it.services);
                meta(dl, 'Timeline', it.timeline);
                meta(dl, 'Received', (it.created_at || '').slice(0, 16));
                meta(dl, 'IP', it.ip_address);
                document.getElementById('imBodyLabel').textContent = 'Full message';
                document.getElementById('imBody').textContent = it.message || '(no message body)';
                document.getElementById('imNotes').textContent = it.notes || '';
                notesWrap.classList.toggle('hidden', !it.notes);
                resWrap.classList.add('hidden');
            }
            show('ready');
        }).catch(function () {
            document.getElementById('imError').textContent = 'Network error — try again';
            show('error');
        });
    }

    document.querySelectorAll('.imsg').forEach(function (b) {
        b.onclick = function () { openItem(b.dataset.type, b.dataset.id); };
    });
})();
</script>
<script>
document.querySelectorAll('.ist').forEach(function (s) {
    s.onchange = function () {
        if (!s.value) return;
        staffPost('inbox/status', { type: s.dataset.type, id: s.dataset.id, status: s.value }).then(function (r) {
            staffToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 700); else s.value = '';
        });
    };
});
// VA self-claim (unassigned rows only — server enforces).
document.querySelectorAll('.claim').forEach(function (b) {
    b.onclick = function () {
        staffPost('inbox/assign', { type: b.dataset.type, id: b.dataset.id, assignee: <?= (int) $me ?> }).then(function (r) {
            staffToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 700);
        });
    };
});
// Admin reassign/unassign (0 = unassign).
document.querySelectorAll('.ias').forEach(function (s) {
    s.onchange = function () {
        staffPost('inbox/assign', { type: s.dataset.type, id: s.dataset.id, assignee: s.value }).then(function (r) {
            staffToast(r.message || '', r.success);
            if (r.success) setTimeout(function () { location.reload(); }, 700); else s.value = '';
        });
    };
});
</script>
