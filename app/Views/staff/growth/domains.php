<h1 style="font-size:1.3rem;margin:0 0 1rem">Domains</h1>

<?php if (session()->getFlashdata('notice')): ?>
  <div style="background:rgba(34,197,94,.15);color:#86efac;border:1px solid rgba(34,197,94,.35);border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('notice')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div style="background:rgba(239,68,68,.15);color:#fca5a5;border:1px solid rgba(239,68,68,.35);border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1.25rem;margin-bottom:1.25rem">
  <h2 style="font-size:1rem;margin:0 0 .75rem">Open fulfillment tasks</h2>
  <p style="font-size:.8rem;color:#94a3b8;margin:0 0 .75rem">Manual fulfillment — complete the registrar/DNS work, then mark the task done. <b>register/assist</b> = customer is registrant, KF gets delegated management. <b>transfer</b> = KF-owned transferable domain being sold.</p>
  <?php if (empty($tasks)): ?>
    <p style="color:#94a3b8;font-size:.85rem">No open domain tasks.</p>
  <?php else: ?>
  <table style="width:100%;font-size:.82rem;border-collapse:collapse">
    <tr style="color:#94a3b8;text-align:left"><th>Task</th><th>Domain</th><th>Customer</th><th>Created</th><th>Actions</th></tr>
    <?php foreach ($tasks as $t): $payload = json_decode((string) $t['payload_json'], true) ?: []; ?>
      <tr style="border-top:1px solid rgba(255,255,255,.08);vertical-align:top">
        <td style="padding:6px"><b><?= esc($t['kind']) ?></b> <span style="color:#94a3b8">#<?= (int) $t['id'] ?> (<?= esc($t['status']) ?>)</span></td>
        <td style="padding:6px;font-family:monospace"><?= esc($t['host']) ?>
          <?php if (! empty($payload['draft_code'])): ?><br><span style="color:#94a3b8;font-size:.75rem">draft <?= esc($payload['draft_code']) ?></span><?php endif; ?>
        </td>
        <td style="padding:6px"><?= $t['user_id'] ? 'user #' . (int) $t['user_id'] : '<span style="color:#94a3b8">unclaimed</span>' ?></td>
        <td style="padding:6px;color:#94a3b8"><?= esc($t['created_at']) ?></td>
        <td style="padding:6px">
          <form method="post" action="/staff/growth/domains/tasks/<?= (int) $t['id'] ?>/complete" style="display:flex;gap:6px;flex-wrap:wrap">
            <?= csrf_field() ?>
            <input name="registrar_ref" placeholder="registrar ref" style="padding:4px 6px;border:1px solid rgba(255,255,255,.18);border-radius:6px;font-size:.78rem;width:110px">
            <input name="renewal_due_at" placeholder="renewal YYYY-MM-DD" style="padding:4px 6px;border:1px solid rgba(255,255,255,.18);border-radius:6px;font-size:.78rem;width:120px">
            <button style="padding:4px 10px;border:1px solid rgba(34,197,94,.5);color:#86efac;background:rgba(255,255,255,.05);border-radius:6px;font-size:.78rem;cursor:pointer">Complete</button>
          </form>
          <form method="post" action="/staff/growth/domains/tasks/<?= (int) $t['id'] ?>/block" style="display:flex;gap:6px;margin-top:4px">
            <?= csrf_field() ?>
            <input name="reason" placeholder="block reason" style="padding:4px 6px;border:1px solid rgba(255,255,255,.18);border-radius:6px;font-size:.78rem;width:180px">
            <button style="padding:4px 10px;border:1px solid rgba(239,68,68,.5);color:#fca5a5;background:rgba(255,255,255,.05);border-radius:6px;font-size:.78rem;cursor:pointer">Block</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</section>

<section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1.25rem;margin-bottom:1.25rem">
  <h2 style="font-size:1rem;margin:0 0 .75rem">Domain registry</h2>
  <table style="width:100%;font-size:.82rem;border-collapse:collapse">
    <tr style="color:#94a3b8;text-align:left"><th>Host</th><th>Owner</th><th>Registrant</th><th>Status</th><th>Renewal</th><th>Registrar ref</th></tr>
    <?php foreach ($domains as $d): ?>
      <tr style="border-top:1px solid rgba(255,255,255,.08)">
        <td style="padding:6px;font-family:monospace"><?= esc($d['host']) ?></td>
        <td style="padding:6px"><?= esc($d['owner_type']) ?><?= $d['user_id'] ? ' · user #' . (int) $d['user_id'] : '' ?></td>
        <td style="padding:6px"><?= esc($d['registrant']) ?><?= $d['delegated_mgmt'] ? ' <span style="color:#94a3b8">(+KF mgmt)</span>' : '' ?></td>
        <td style="padding:6px"><?= esc($d['status']) ?></td>
        <td style="padding:6px;color:#94a3b8"><?= esc($d['renewal_due_at'] ?? '—') ?></td>
        <td style="padding:6px;color:#94a3b8"><?= esc($d['registrar_ref'] ?? '—') ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
  <form method="post" action="/staff/growth/domains/transferable" style="display:flex;gap:8px;margin-top:.75rem;align-items:center">
    <?= csrf_field() ?>
    <input name="host" placeholder="list a KF-registered domain for transfer (e.g. bestplumbersohio.com)" style="flex:1;max-width:400px;padding:6px 8px;border:1px solid rgba(255,255,255,.18);border-radius:6px;font-size:.82rem">
    <button style="padding:6px 12px;border:1px solid rgba(99,102,241,.5);color:#93c5fd;background:rgba(255,255,255,.05);border-radius:6px;font-size:.78rem;cursor:pointer">List for transfer</button>
  </form>
</section>
