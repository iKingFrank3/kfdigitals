<?php /** /account/bookings. Vars: $upcoming (date => rows), $requests, $settings, $statuses, $timezones */
$badge = ['pending' => 'bg-amber-500/20 text-amber-300', 'confirmed' => 'bg-green-500/20 text-green-300', 'cancelled' => 'bg-gray-500/20 text-gray-400'];
$s = $settings ?? [];
$dayList = ['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'];
$fmtDay = static function (string $d): string {
    try { return (new DateTimeImmutable($d))->format('D, M j'); } catch (Throwable) { return $d; }
};
$fmtTime = static function (string $dt): string {
    try { return (new DateTimeImmutable($dt))->format('g:i A'); } catch (Throwable) { return $dt; }
};
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-6">Bookings</h1>

    <!-- Schedule -->
    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Schedule</h2>
    <?php if (empty($upcoming)): ?>
    <div class="glass rounded-2xl p-8 text-center mb-8">
        <i class="fas fa-calendar-check text-2xl text-gray-600 mb-3"></i>
        <p class="text-gray-400 text-sm">No upcoming bookings. Visitors book from your site's Book button.</p>
    </div>
    <?php else: ?>
    <div class="space-y-4 mb-8">
        <?php foreach ($upcoming as $date => $rows): ?>
        <div>
            <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2"><?= esc($fmtDay($date)) ?></div>
            <div class="space-y-2">
                <?php foreach ($rows as $r): $st = (string) ($r['status'] ?? 'pending'); ?>
                <div class="glass rounded-2xl p-5" data-bk="<?= (int) $r['id'] ?>" data-min="<?= (int) ($r['duration_min'] ?? 60) ?>">
                    <div class="flex flex-wrap items-start gap-3">
                        <div class="text-center shrink-0 w-14">
                            <div class="text-sm font-bold"><?= esc($fmtTime((string) $r['start_at'])) ?></div>
                            <div class="text-[10px] text-gray-500"><?= (int) ($r['duration_min'] ?? 60) ?> min</div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold"><?= esc($r['visitor_name'] ?? '') ?></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $badge[$st] ?? $badge['pending'] ?>"><?= esc(strtoupper($st)) ?></span>
                            </div>
                            <div class="text-xs text-gray-400 mt-1">
                                <?php if (!empty($r['service_type'])): ?><b class="text-gray-300"><?= esc($r['service_type']) ?></b> · <?php endif; ?>
                                <?= esc($r['visitor_phone'] ?? '') ?><?= !empty($r['visitor_email']) ? ' · ' . esc($r['visitor_email']) : '' ?>
                            </div>
                            <?php if (!empty($r['notes'])): ?><p class="text-xs text-gray-500 mt-1.5"><?= esc($r['notes']) ?></p><?php endif; ?>
                            <!-- Reschedule picker (hidden until clicked) -->
                            <div class="bk-rsch hidden mt-3 pt-3 border-t border-white/10">
                                <div class="flex flex-wrap gap-2 items-center">
                                    <input type="date" class="bk-rsch-date !w-auto !py-1.5 !text-xs">
                                    <div class="bk-rsch-slots flex flex-wrap gap-1.5"></div>
                                </div>
                            </div>
                        </div>
                        <div class="flex gap-1.5 shrink-0">
                            <?php if ($st === 'pending'): ?>
                            <button class="bk-do px-3 py-1.5 rounded-lg bg-green-500/20 text-green-300 text-xs font-semibold" data-status="confirmed">Confirm</button>
                            <?php endif; ?>
                            <button class="bk-rsch-btn px-3 py-1.5 rounded-lg bg-white/5 text-gray-300 text-xs font-semibold">Reschedule</button>
                            <button class="bk-do px-3 py-1.5 rounded-lg bg-white/5 text-gray-400 text-xs" data-status="cancelled">Cancel</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Other requests (no slot picked — older form submissions) -->
    <?php if (!empty($requests)): ?>
    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Other requests</h2>
    <div class="space-y-3 mb-8">
        <?php foreach ($requests as $r): $st = (string) ($r['status'] ?? 'pending'); ?>
        <div class="glass rounded-2xl p-5" data-req="<?= (int) $r['id'] ?>">
            <div class="flex flex-wrap items-start gap-3">
                <div class="w-10 h-10 rounded-xl gradient-accent flex items-center justify-center shrink-0"><i class="fas fa-calendar-day text-xs"></i></div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-semibold"><?= esc($r['visitor_name'] ?? '') ?></span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $badge[$st] ?? $badge['pending'] ?>"><?= esc(strtoupper($st)) ?></span>
                    </div>
                    <div class="text-xs text-gray-400 mt-1">
                        <?= esc($r['visitor_email'] ?? '') ?><?php if (!empty($r['visitor_phone'])): ?> · <?= esc($r['visitor_phone']) ?><?php endif; ?>
                        <?php if (!empty($r['service_type'])): ?> · <b class="text-gray-300"><?= esc($r['service_type']) ?></b><?php endif; ?>
                    </div>
                    <?php if (!empty($r['preferred_date'])): ?>
                    <div class="text-sm mt-1.5"><i class="far fa-clock text-gray-500 mr-1"></i><?= esc($r['preferred_date']) ?><?= !empty($r['preferred_time']) ? ' at ' . esc($r['preferred_time']) : '' ?><?= !empty($r['consultation_type']) ? ' · ' . esc($r['consultation_type']) : '' ?></div>
                    <?php endif; ?>
                    <?php if (!empty($r['notes'])): ?><p class="text-sm text-gray-300 mt-2"><?= esc($r['notes']) ?></p><?php endif; ?>
                </div>
                <select class="req-status w-auto !bg-white/5 !border-white/10 !rounded-lg !px-3 !py-1.5 !text-xs">
                    <?php foreach ($statuses as $x): ?>
                    <option value="<?= esc($x) ?>" <?= $x === $st ? 'selected' : '' ?>><?= esc(ucfirst($x)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Booking settings -->
    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Booking settings</h2>
    <div class="glass rounded-2xl p-6">
        <form id="bkSettings" class="space-y-4">
            <label class="flex items-center gap-3 text-sm"><input type="checkbox" name="enabled" value="1" class="!w-auto" <?= !empty($s['enabled']) ? 'checked' : '' ?>> Enable online booking on my site</label>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label">Form title</label><input name="form_title" value="<?= esc($s['form_title'] ?? '') ?>"></div>
                <div><label class="field-label">Notify me at</label><input name="notify_email" type="email" placeholder="you@business.com" value="<?= esc($s['notify_email'] ?? '') ?>"></div>
            </div>
            <div>
                <label class="field-label">Services visitors can book <span class="font-normal text-gray-600">(name + duration)</span></label>
                <div id="svcRows" class="space-y-2">
                    <?php foreach (($s['services'] ?: [['name' => '', 'minutes' => 60]]) as $svc): ?>
                    <div class="svc-row flex gap-2">
                        <input name="svc_name[]" placeholder="Service name" value="<?= esc($svc['name'] ?? '') ?>" class="flex-1">
                        <input name="svc_min[]" type="number" min="15" max="480" step="15" value="<?= (int) ($svc['minutes'] ?? 60) ?>" class="!w-24" title="Minutes">
                        <button type="button" class="svc-del text-gray-500 hover:text-red-400 px-2" title="Remove">×</button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" id="svcAdd" class="mt-2 text-xs text-brand-300 font-semibold">+ Add service</button>
            </div>
            <div>
                <label class="field-label">Available days</label>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($dayList as $k => $d): ?>
                    <label class="px-3 py-1.5 rounded-lg border border-white/10 text-xs cursor-pointer has-[:checked]:bg-brand-500/20 has-[:checked]:border-brand-500">
                        <input type="checkbox" name="days[]" value="<?= esc($k) ?>" class="!w-auto mr-1.5" <?= in_array($k, $s['days'] ?? [], true) ? 'checked' : '' ?>><?= esc($d) ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div><label class="field-label">From</label><input type="time" name="from" value="<?= esc($s['hours']['from'] ?? '09:00') ?>"></div>
                <div><label class="field-label">Until</label><input type="time" name="to" value="<?= esc($s['hours']['to'] ?? '17:00') ?>"></div>
                <div>
                    <label class="field-label">Timezone</label>
                    <select name="timezone">
                        <?php foreach ($timezones as $tz => $label): ?>
                        <option value="<?= esc($tz) ?>" <?= $tz === ($s['timezone'] ?? 'America/Chicago') ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div><label class="field-label">Slot every (min)</label><input type="number" name="slot_step_min" min="5" max="240" step="5" value="<?= (int) ($s['step'] ?? 30) ?>"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="field-label">Min notice (min)</label><input type="number" name="lead_time_min" min="0" max="4320" value="<?= (int) ($s['lead'] ?? 60) ?>"></div>
                <div><label class="field-label">Book up to (days ahead)</label><input type="number" name="max_days_ahead" min="1" max="365" value="<?= (int) ($s['max_days'] ?? 60) ?>"></div>
            </div>
            <button class="px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold">Save settings</button>
        </form>
    </div>
</div>
<script>
// ---- Schedule actions -----------------------------------------------------
document.querySelectorAll('[data-bk]').forEach(function (card) {
    var id = card.getAttribute('data-bk');
    var mins = card.getAttribute('data-min') || '60';
    card.querySelectorAll('.bk-do').forEach(function (btn) {
        btn.addEventListener('click', function () {
            acctPost('bookings/status', { id: id, status: btn.getAttribute('data-status') })
                .then(function (r) { if (r.success) location.reload(); else acctToast(r.message || 'Failed', false); });
        });
    });
    var panel = card.querySelector('.bk-rsch');
    var dateIn = card.querySelector('.bk-rsch-date');
    var slotBox = card.querySelector('.bk-rsch-slots');
    card.querySelector('.bk-rsch-btn').addEventListener('click', function () {
        panel.classList.toggle('hidden');
    });
    dateIn.addEventListener('change', function () {
        slotBox.innerHTML = '<span class="text-xs text-gray-500">Loading…</span>';
        fetch('/account/bookings/slots?date=' + encodeURIComponent(dateIn.value) + '&minutes=' + mins + '&exclude=' + id, { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                slotBox.innerHTML = '';
                var list = (j && j.data && j.data.slots) || (j && j.slots) || [];
                if (!list.length) { slotBox.innerHTML = '<span class="text-xs text-gray-500">No open times</span>'; return; }
                list.forEach(function (t) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'px-2.5 py-1 rounded-md bg-brand-500/20 text-brand-300 text-xs font-semibold';
                    b.textContent = t;
                    b.onclick = function () {
                        acctPost('bookings/reschedule', { id: id, date: dateIn.value, time: t })
                            .then(function (r) { if (r.success) location.reload(); else acctToast(r.message || 'Failed', false); });
                    };
                    slotBox.appendChild(b);
                });
            })
            .catch(function () { slotBox.innerHTML = '<span class="text-xs text-gray-500">Failed to load</span>'; });
    });
});
// ---- Legacy request status select -----------------------------------------
document.querySelectorAll('[data-req]').forEach(function (card) {
    var id = card.getAttribute('data-req');
    card.querySelector('.req-status').addEventListener('change', function (e) {
        acctPost('bookings/status', { id: id, status: e.target.value }).then(function (r) {
            acctToast(r.success ? 'Updated' : (r.message || 'Failed'), r.success);
        });
    });
});
// ---- Settings --------------------------------------------------------------
document.getElementById('svcAdd').addEventListener('click', function () {
    var row = document.createElement('div');
    row.className = 'svc-row flex gap-2';
    row.innerHTML = '<input name="svc_name[]" placeholder="Service name" class="flex-1">' +
        '<input name="svc_min[]" type="number" min="15" max="480" step="15" value="60" class="!w-24" title="Minutes">' +
        '<button type="button" class="svc-del text-gray-500 hover:text-red-400 px-2" title="Remove">×</button>';
    document.getElementById('svcRows').appendChild(row);
});
document.getElementById('svcRows').addEventListener('click', function (e) {
    var del = e.target.closest('.svc-del');
    if (del) del.closest('.svc-row').remove();
});
document.getElementById('bkSettings').addEventListener('submit', function (e) {
    e.preventDefault();
    // acctPost takes a plain object — fold repeated keys (svc_name[], days[]) into arrays.
    var obj = {};
    new FormData(e.target).forEach(function (v, k) {
        if (obj[k] === undefined) obj[k] = v;
        else if (Array.isArray(obj[k])) obj[k].push(v);
        else obj[k] = [obj[k], v];
    });
    acctPost('bookings/settings', obj).then(function (r) {
        acctToast(r.message || 'Saved', r.success);
    });
});
</script>
