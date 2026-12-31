<h1 style="font-size:1.3rem;margin:0 0 1rem">Website exports</h1>

<?php if (session()->getFlashdata('notice')): ?>
  <div style="background:rgba(34,197,94,.15);color:#86efac;border:1px solid rgba(34,197,94,.35);border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('notice')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div style="background:rgba(239,68,68,.15);color:#fca5a5;border:1px solid rgba(239,68,68,.35);border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1.25rem;margin-bottom:1.25rem">
  <h2 style="font-size:1rem;margin:0 0 .75rem">Export builds</h2>
  <p style="font-size:.8rem;color:#94a3b8;margin:0 0 .75rem">Every customer export request — <b>static</b> = HTML/CSS bundle, <b>php</b> = standalone PHP/MySQL package (website_package orders only). Failed/expired rows can be requeued; the worker rebuilds the same version.</p>
  <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.75rem">
    <a href="/staff/growth/exports" style="padding:.3rem .7rem;border-radius:8px;font-size:.78rem;font-weight:600;<?= $status === '' ? 'background:#6366f1;color:#fff' : 'background:rgba(255,255,255,.05);color:#94a3b8' ?>">All (<?= array_sum($count) ?>)</a>
    <?php foreach (['queued', 'building', 'ready', 'failed', 'expired'] as $s): ?>
    <a href="/staff/growth/exports?status=<?= $s ?>" style="padding:.3rem .7rem;border-radius:8px;font-size:.78rem;font-weight:600;<?= $status === $s ? 'background:#6366f1;color:#fff' : 'background:rgba(255,255,255,.05);color:#94a3b8' ?>"><?= ucfirst($s) ?> (<?= (int) ($count[$s] ?? 0) ?>)</a>
    <?php endforeach; ?>
  </div>
  <?php if (empty($rows)): ?>
    <p style="color:#94a3b8;font-size:.85rem">No exports.</p>
  <?php else: ?>
  <table style="width:100%;font-size:.82rem;border-collapse:collapse">
    <tr style="color:#94a3b8;text-align:left"><th>ID</th><th>Source</th><th>Kind</th><th>Customer</th><th>Status</th><th>Size / downloads</th><th>Created</th><th>Actions</th></tr>
    <?php foreach ($rows as $e):
      $site = $e['domain'] ?: ($e['subdomain'] ? $e['subdomain'] . '.kfdigitals.com' : 'site #' . (int) $e['source_id']);
      $badge = ['ready' => '#86efac', 'failed' => '#fca5a5', 'expired' => '#fcd34d', 'building' => '#93c5fd', 'queued' => '#94a3b8'][$e['status']] ?? '#94a3b8';
      $report = json_decode((string) ($e['compat_report_json'] ?? ''), true) ?: [];
    ?>
      <tr style="border-top:1px solid rgba(255,255,255,.08);vertical-align:top">
        <td style="padding:6px;font-family:monospace">#<?= (int) $e['id'] ?> v<?= (int) $e['version'] ?></td>
        <td style="padding:6px"><?= esc($e['source_type']) ?><br><span style="color:#94a3b8;font-size:.75rem"><?= esc($site) ?></span></td>
        <td style="padding:6px"><b><?= esc($e['kind']) ?></b></td>
        <td style="padding:6px"><?= esc($e['email'] ?: ('user #' . (int) $e['user_id'])) ?>
          <?php if (! empty($e['order_public_id'])): ?><br><span style="color:#94a3b8;font-size:.75rem">order <?= esc($e['order_public_id']) ?></span><?php endif; ?></td>
        <td style="padding:6px"><span style="color:<?= $badge ?>;font-weight:600"><?= esc($e['status']) ?></span>
          <?php if (! empty($e['expires_at'])): ?><br><span style="color:#94a3b8;font-size:.72rem">exp <?= esc(substr((string) $e['expires_at'], 0, 10)) ?></span><?php endif; ?>
          <?php if (! empty($report['needs_backend'])): ?><br><span style="color:#fcd34d;font-size:.72rem">⚠ needs backend</span><?php endif; ?>
        </td>
        <td style="padding:6px"><?= $e['size_bytes'] ? number_format((int) $e['size_bytes'] / 1048576, 1) . ' MB' : '—' ?>
          <?php if ($e['downloaded_at']): ?><br><span style="color:#94a3b8;font-size:.72rem">dl <?= esc(substr((string) $e['downloaded_at'], 0, 16)) ?></span><?php endif; ?></td>
        <td style="padding:6px;color:#94a3b8"><?= esc(substr((string) $e['created_at'], 0, 16)) ?></td>
        <td style="padding:6px">
          <?php if (in_array($e['status'], ['failed', 'expired'], true)): ?>
          <form method="post" action="/staff/growth/exports/<?= (int) $e['id'] ?>/requeue">
            <?= csrf_field() ?>
            <button style="padding:4px 10px;border:1px solid rgba(99,102,241,.5);color:#93c5fd;background:rgba(255,255,255,.05);border-radius:6px;font-size:.78rem;cursor:pointer">Requeue</button>
          </form>
          <?php else: ?><span style="color:#cbd5e1">—</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</section>
