<h1 style="font-size:1.3rem;margin:0 0 1rem">SEO targets</h1>

<?php if (session()->getFlashdata('notice')): ?>
  <div style="background:rgba(34,197,94,.15);color:#86efac;border:1px solid rgba(34,197,94,.35);border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('notice')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div style="background:rgba(239,68,68,.15);color:#fca5a5;border:1px solid rgba(239,68,68,.35);border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1.25rem">
  <table style="width:100%;border-collapse:collapse;font-size:.85rem">
    <thead>
      <tr style="text-align:left;color:#94a3b8;border-bottom:1px solid rgba(255,255,255,.10)">
        <th style="padding:8px">#</th><th>Target</th><th>Status</th><th>Canonical origin</th>
        <th>Autopublish</th><th>Keywords</th><th>Open recs</th><th></th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($targets as $t): ?>
      <tr style="border-bottom:1px solid rgba(255,255,255,.08)">
        <td style="padding:8px"><?= (int) $t['id'] ?></td>
        <td>
          <?php if (! empty($t['asset_id'])): ?>
            Asset: <?= esc($t['asset_name'] ?? ('#' . $t['asset_id'])) ?><?= $t['hostname_label'] ? ' · ' . esc($t['hostname_label']) : '' ?>
          <?php elseif (! empty($t['external_url'])): ?>
            External: <?= esc($t['external_url']) ?> <span style="color:#fcd34d">(advisory only)</span>
          <?php else: ?>
            Site: <?= esc($t['site_domain'] ?? ($t['site_slug'] ?? ('#' . $t['site_id']))) ?> <span style="color:#94a3b8">(managed)</span>
          <?php endif; ?>
        </td>
        <td><?= esc($t['status']) ?></td>
        <td style="font-size:.8rem;color:#94a3b8"><?= esc($t['canonical_origin'] ?? '—') ?></td>
        <td><?= ((int) $t['automation_enabled']) ? 'opted-in' : 'off' ?></td>
        <td><?= (int) $t['active_keywords'] ?></td>
        <td><?= (int) $t['open_recs'] ?></td>
        <td><a href="/staff/growth/seo/<?= (int) $t['id'] ?>" style="color:#93c5fd">Open</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($targets)): ?>
      <tr><td colspan="8" style="padding:16px;color:#94a3b8">No SEO targets yet — asset targets appear on publish; site targets on managed-SEO orders.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</section>
