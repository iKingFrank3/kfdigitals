<h1 style="font-size:1.3rem;margin:0 0 1rem">Hosting entitlements</h1>

<?php if (session()->getFlashdata('notice')): ?>
  <div style="background:#e3f5e9;color:#14532d;border:1px solid #b7e2c5;border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('notice')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div style="background:#fdecec;color:#7a1f1f;border:1px solid #f2c9c9;border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<section style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1.25rem;margin-bottom:1.25rem">
  <h2 style="font-size:1rem;margin:0 0 .75rem">Entitlements</h2>
  <p style="font-size:.8rem;color:#64748b;margin:0 0 .75rem">Hosted-site entitlements decoupled from ownership — a <b>comp_until</b> row is the 3-month free-hosting bundle that ships with domain registrations. Cancelling hosting never touches export rights (website_package/site_copy orders keep their export eligibility).</p>
  <?php if (empty($rows)): ?>
    <p style="color:#94a3b8;font-size:.85rem">No entitlements.</p>
  <?php else: ?>
  <table style="width:100%;font-size:.82rem;border-collapse:collapse">
    <tr style="color:#64748b;text-align:left"><th>ID</th><th>Customer</th><th>Site</th><th>Package</th><th>Comp until</th><th>Status</th><th>Order</th><th>Actions</th></tr>
    <?php foreach ($rows as $h):
      $site = $h['domain'] ?: ($h['subdomain'] ? $h['subdomain'] . '.kfdigitals.com' : ($h['site_id'] ? 'site #' . (int) $h['site_id'] : '—'));
      $compActive = $h['comp_until'] && $h['comp_until'] > $now;
      $compSoon = $compActive && $h['comp_until'] <= gmdate('Y-m-d H:i:s', strtotime('+30 days'));
      $badge = ['active' => '#14532d', 'cancelled' => '#64748b', 'expired' => '#92400e'][$h['status']] ?? '#475569';
    ?>
      <tr style="border-top:1px solid #f1f5f9;vertical-align:top">
        <td style="padding:6px;font-family:monospace">#<?= (int) $h['id'] ?></td>
        <td style="padding:6px"><?= esc($h['email'] ?: ('user #' . (int) $h['user_id'])) ?></td>
        <td style="padding:6px"><?= esc($site) ?></td>
        <td style="padding:6px"><b><?= esc($h['package']) ?></b></td>
        <td style="padding:6px">
          <?php if ($h['comp_until']): ?>
            <span style="color:<?= $compActive ? ($compSoon ? '#b45309' : '#14532d') : '#94a3b8' ?>"><?= esc(substr((string) $h['comp_until'], 0, 10)) ?></span>
            <?php if ($compSoon): ?><br><span style="font-size:.72rem;color:#b45309">expiring soon</span><?php endif; ?>
          <?php else: ?><span style="color:#cbd5e1">—</span><?php endif; ?>
        </td>
        <td style="padding:6px"><span style="color:<?= $badge ?>;font-weight:600"><?= esc($h['status']) ?></span>
          <?php if ($h['cancelled_at']): ?><br><span style="color:#94a3b8;font-size:.72rem"><?= esc(substr((string) $h['cancelled_at'], 0, 10)) ?></span><?php endif; ?></td>
        <td style="padding:6px;font-family:monospace;font-size:.75rem"><?= $h['order_public_id'] ? esc($h['order_public_id']) : '—' ?></td>
        <td style="padding:6px">
          <?php if ($h['status'] === 'active'): ?>
          <form method="post" action="/staff/growth/hosting/<?= (int) $h['id'] ?>/cancel" onsubmit="return confirm('Cancel this hosting entitlement? Export rights are preserved.');">
            <?= csrf_field() ?>
            <button style="padding:4px 10px;border:1px solid #b91c1c;color:#b91c1c;background:#fff;border-radius:6px;font-size:.78rem;cursor:pointer">Cancel</button>
          </form>
          <?php else: ?><span style="color:#cbd5e1">—</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</section>
