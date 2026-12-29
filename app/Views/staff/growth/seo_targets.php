<h1 style="font-size:1.3rem;margin:0 0 1rem">SEO targets</h1>

<?php if (session()->getFlashdata('notice')): ?>
  <div style="background:#e3f5e9;color:#14532d;border:1px solid #b7e2c5;border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('notice')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div style="background:#fdecec;color:#7a1f1f;border:1px solid #f2c9c9;border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<section style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1.25rem">
  <table style="width:100%;border-collapse:collapse;font-size:.85rem">
    <thead>
      <tr style="text-align:left;color:#64748b;border-bottom:1px solid #e2e8f0">
        <th style="padding:8px">#</th><th>Target</th><th>Status</th><th>Canonical origin</th>
        <th>Autopublish</th><th>Keywords</th><th>Open recs</th><th></th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($targets as $t): ?>
      <tr style="border-bottom:1px solid #f1f5f9">
        <td style="padding:8px"><?= (int) $t['id'] ?></td>
        <td>
          <?php if (! empty($t['asset_id'])): ?>
            Asset: <?= esc($t['asset_name'] ?? ('#' . $t['asset_id'])) ?><?= $t['hostname_label'] ? ' · ' . esc($t['hostname_label']) : '' ?>
          <?php elseif (! empty($t['external_url'])): ?>
            External: <?= esc($t['external_url']) ?> <span style="color:#b45309">(advisory only)</span>
          <?php else: ?>
            Site: <?= esc($t['site_domain'] ?? ($t['site_slug'] ?? ('#' . $t['site_id']))) ?> <span style="color:#64748b">(managed)</span>
          <?php endif; ?>
        </td>
        <td><?= esc($t['status']) ?></td>
        <td style="font-size:.8rem;color:#475569"><?= esc($t['canonical_origin'] ?? '—') ?></td>
        <td><?= ((int) $t['automation_enabled']) ? 'opted-in' : 'off' ?></td>
        <td><?= (int) $t['active_keywords'] ?></td>
        <td><?= (int) $t['open_recs'] ?></td>
        <td><a href="/staff/growth/seo/<?= (int) $t['id'] ?>" style="color:#2563eb">Open</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($targets)): ?>
      <tr><td colspan="8" style="padding:16px;color:#64748b">No SEO targets yet — asset targets appear on publish; site targets on managed-SEO orders.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</section>
