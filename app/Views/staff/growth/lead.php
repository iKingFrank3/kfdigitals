<?php
/** Staff — consumer lead detail. Data: $lead, $market, $events[], $consent, $inScope.
 *  Contact data is NEVER rendered server-side; the reveal button POSTs and
 *  renders client-side. Every reveal writes an audited event. */
$e = static fn ($s) => esc((string) $s);
$csrfName  = csrf_token();
$csrfHash  = csrf_hash();
?>
<div class="mb-6">
    <a href="/staff/growth/leads" class="text-sm text-brand-300 hover:text-brand-300">&larr; Lead inbox</a>
    <h1 class="text-xl font-bold text-gray-100 mt-2">Consumer lead <span class="text-gray-400 font-normal"><?= $e(substr((string) $lead['public_id'], 0, 12)) ?>&hellip;</span></h1>
    <p class="text-sm text-gray-500">Status transitions, consent evidence and audited contact access. Contact reveal is logged against your account.</p>
</div>

<?php if ($msg = (string) ($_GET['msg'] ?? '')): ?>
    <div class="mb-4 px-4 py-3 bg-blue-500/15 border border-blue-500/30 text-blue-300 rounded-lg text-sm"><?= esc($msg) ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white/5 border border-white/10 rounded-xl p-5">
            <h2 class="text-sm font-semibold text-gray-100 mb-3">Request</h2>
            <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
                <dt class="text-gray-500">Service</dt><dd class="text-gray-100"><?= $e($lead['service_key']) ?></dd>
                <dt class="text-gray-500">Market</dt><dd class="text-gray-100"><?= $e(($market['service_name'] ?? '?') . ' — ' . ($market['geo_name'] ?? '?')) ?></dd>
                <dt class="text-gray-500">Location</dt><dd class="text-gray-100"><?= $e($lead['city'] . ', ' . $lead['state_code'] . ' ' . $lead['postal_code']) ?></dd>
                <dt class="text-gray-500">Urgency</dt><dd class="text-gray-100"><?= $e($lead['urgency']) ?></dd>
                <dt class="text-gray-500">Public scope</dt><dd class="text-gray-100"><?= $lead['public_scope'] !== '' ? $e($lead['public_scope']) : '<span class="text-gray-400">(none provided)</span>' ?></dd>
                <dt class="text-gray-500">Status</dt><dd class="text-gray-100 font-medium"><?= $e($lead['status']) ?></dd>
                <dt class="text-gray-500">Received</dt><dd class="text-gray-100"><?= $e($lead['created_at']) ?></dd>
                <dt class="text-gray-500">Landing page</dt><dd class="text-gray-100"><?= $e($lead['landing_path']) ?></dd>
                <?php if (! empty($lead['expires_at'])): ?>
                    <dt class="text-gray-500">Expires</dt><dd class="text-gray-100"><?= $e($lead['expires_at']) ?></dd>
                <?php endif; ?>
                <?php if (! empty($lead['withdrawn_at'])): ?>
                    <dt class="text-gray-500">Withdrawn</dt><dd class="text-red-300 font-medium"><?= $e($lead['withdrawn_at']) ?></dd>
                <?php endif; ?>
            </dl>
        </div>

        <div class="bg-white/5 border border-white/10 rounded-xl p-5">
            <h2 class="text-sm font-semibold text-gray-100 mb-3">Contact details</h2>
            <?php if ($lead['withdrawn_at'] !== null || $lead['contact_ciphertext'] === null): ?>
                <p class="text-sm text-gray-500">Contact details have been permanently deleted<?= $lead['withdrawn_at'] !== null ? ' (consumer withdrawal)' : ' (retention purge)' ?>.</p>
            <?php elseif (! $inScope): ?>
                <p class="text-sm text-gray-500">This lead is outside your market scope — contact access is admin-only.</p>
            <?php else: ?>
                <p class="text-sm text-gray-500 mb-3">Contact data is encrypted at rest. Revealing it here is <strong>audited against your staff account</strong> and visible in the compliance timeline below.</p>
                <button id="revealBtn" class="px-4 py-2 gradient-accent rounded-lg text-sm font-medium">Reveal contact details</button>
                <div id="revealOut" class="hidden mt-4 border border-amber-500/30 bg-amber-500/15 rounded-lg p-4 text-sm"></div>
                <p id="revealErr" class="hidden mt-3 text-sm text-red-300"></p>
            <?php endif; ?>
        </div>

        <div class="bg-white/5 border border-white/10 rounded-xl p-5">
            <h2 class="text-sm font-semibold text-gray-100 mb-3">Consent evidence</h2>
            <?php if (empty($consent)): ?>
                <p class="text-sm text-red-300">Consent record missing — this lead must not be worked.</p>
            <?php else: ?>
                <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
                    <dt class="text-gray-500">Purpose</dt><dd class="text-gray-100"><?= $e($consent['purpose'] ?? '') ?></dd>
                    <dt class="text-gray-500">Granted</dt><dd class="text-gray-100"><?= ((int) ($consent['granted'] ?? 0)) === 1 ? 'yes' : 'no' ?></dd>
                    <dt class="text-gray-500">Recorded</dt><dd class="text-gray-100"><?= $e($consent['created_at'] ?? '') ?></dd>
                    <dt class="text-gray-500">Legal version</dt><dd class="text-gray-100">#<?= (int) $lead['consent_legal_version_id'] ?></dd>
                </dl>
                <blockquote class="mt-3 border-l-2 border-white/10 pl-3 text-xs text-gray-500 italic"><?= $e($consent['consent_text'] ?? '') ?></blockquote>
            <?php endif; ?>
        </div>

        <div class="bg-white/5 border border-white/10 rounded-xl p-5">
            <h2 class="text-sm font-semibold text-gray-100 mb-3">Lifecycle timeline</h2>
            <?php if (empty($events)): ?>
                <p class="text-sm text-gray-500">No events recorded.</p>
            <?php else: ?>
                <ol class="relative border-l border-white/10 ml-2 space-y-4">
                    <?php foreach ($events as $ev): ?>
                        <li class="ml-4">
                            <div class="absolute w-2 h-2 bg-white/20 rounded-full -left-1 mt-1.5"></div>
                            <div class="text-sm text-gray-100 font-medium"><?= $e($ev['event_type']) ?></div>
                            <div class="text-xs text-gray-500"><?= $e($ev['created_at']) ?> · actor <?= $e($ev['actor_type']) ?><?= $ev['actor_id'] !== null ? ' #' . (int) $ev['actor_id'] : '' ?></div>
                            <?php if (! empty($ev['notes'])): ?>
                                <div class="text-xs text-gray-400 mt-0.5"><?= $e($ev['notes']) ?></div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-6">
        <?php if ($inScope && $lead['withdrawn_at'] === null && in_array($lead['status'], ['new', 'pending_provider'], true)): ?>
            <div class="bg-white/5 border border-white/10 rounded-xl p-5">
                <h2 class="text-sm font-semibold text-gray-100 mb-3">Qualify</h2>
                <p class="text-xs text-gray-500 mb-3">Qualifying marks this request as real and workable. Qualified leads become eligible for provider matching.</p>
                <form method="post" action="/staff/growth/leads/<?= (int) $lead['id'] ?>/qualify">
                    <?= csrf_field() ?>
                    <input type="hidden" name="code" value="staff_verified">
                    <button class="w-full px-4 py-2 bg-green-500/30 text-white rounded-lg text-sm font-medium">Qualify lead</button>
                </form>
            </div>
            <div class="bg-white/5 border border-white/10 rounded-xl p-5">
                <h2 class="text-sm font-semibold text-gray-100 mb-3">Invalidate</h2>
                <p class="text-xs text-gray-500 mb-3">Spam, test submissions, out-of-area requests. A reason is required and recorded.</p>
                <form method="post" action="/staff/growth/leads/<?= (int) $lead['id'] ?>/invalidate">
                    <?= csrf_field() ?>
                    <input type="text" name="reason" required maxlength="255" placeholder="Reason (required)"
                           class="w-full border border-white/15 rounded-lg px-3 py-2 text-sm mb-2">
                    <button class="w-full px-4 py-2 bg-red-500/30 text-white rounded-lg text-sm font-medium">Invalidate lead</button>
                </form>
            </div>
        <?php elseif ($inScope && $lead['status'] === 'qualified'): ?>
            <div class="bg-white/5 border border-white/10 rounded-xl p-5">
                <h2 class="text-sm font-semibold text-gray-100 mb-2">Qualified</h2>
                <p class="text-xs text-gray-500">This lead is qualified and awaiting matching. Provider matching ships in a later phase — no lead sales occur yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    var btn = document.getElementById('revealBtn');
    if (!btn) return;
    btn.addEventListener('click', function () {
        btn.disabled = true;
        btn.textContent = 'Revealing…';
        var body = new URLSearchParams();
        body.set('<?= $csrfName ?>', '<?= $csrfHash ?>');
        fetch('/staff/growth/leads/<?= (int) $lead['id'] ?>/reveal', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: body.toString()
        }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
          .then(function (x) {
              if (x.ok && x.d && x.d.success) {
                  var c = x.d.contact || {};
                  var out = document.getElementById('revealOut');
                  // textContent only — untrusted consumer input never enters innerHTML.
                  out.innerHTML = '';
                  var rows = [['Name', c.name], ['Email', c.email], ['Phone', c.phone], ['Service address', c.service_address], ['Details', c.private_scope]];
                  rows.forEach(function (pair) {
                      if (!pair[1]) return;
                      var div = document.createElement('div');
                      var dt = document.createElement('strong');
                      dt.textContent = pair[0] + ': ';
                      var dd = document.createElement('span');
                      dd.textContent = pair[1];
                      div.appendChild(dt); div.appendChild(dd);
                      out.appendChild(div);
                  });
                  out.classList.remove('hidden');
                  btn.classList.add('hidden');
              } else {
                  var err = document.getElementById('revealErr');
                  err.textContent = (x.d && x.d.message) || 'Reveal failed';
                  err.classList.remove('hidden');
                  btn.disabled = false;
                  btn.textContent = 'Reveal contact details';
              }
          }).catch(function () {
              var err = document.getElementById('revealErr');
              err.textContent = 'Network error — please try again';
              err.classList.remove('hidden');
              btn.disabled = false;
              btn.textContent = 'Reveal contact details';
          });
    });
})();
</script>
