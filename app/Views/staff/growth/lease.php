<h1 style="font-size:1.3rem;margin:0 0 1rem">Lease #<?= (int) $lease['id'] ?></h1>

<?php if (session()->getFlashdata('success')): ?>
  <div style="background:rgba(34,197,94,.15);color:#86efac;border:1px solid rgba(34,197,94,.35);border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div style="background:rgba(239,68,68,.15);color:#fca5a5;border:1px solid rgba(239,68,68,.35);border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.5rem">
  <section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1.25rem">
    <h2 style="font-size:1rem;margin:0 0 .75rem">Terms</h2>
    <dl style="display:grid;grid-template-columns:auto 1fr;gap:.4rem 1rem;font-size:.88rem;margin:0">
      <dt style="color:#94a3b8">Asset</dt><dd style="margin:0;font-weight:600"><?= esc($lease['asset_name'] ?? '') ?> (<?= esc($lease['hostname_label'] ?? '') ?>)</dd>
      <dt style="color:#94a3b8">Market</dt><dd style="margin:0"><?= esc(($lease['service_name'] ?? '') . ' — ' . ($lease['city'] ?? '') . ', ' . ($lease['state_code'] ?? '')) ?></dd>
      <dt style="color:#94a3b8">Provider</dt><dd style="margin:0"><?= esc($lease['business_name'] ?? '') ?></dd>
      <dt style="color:#94a3b8">Mode</dt><dd style="margin:0"><?= esc(ucfirst((string) $lease['mode'])) ?></dd>
      <dt style="color:#94a3b8">Term</dt><dd style="margin:0"><?= esc($lease['term_months']) ?> months · <?= esc($lease['starts_at']) ?> → <?= esc($lease['ends_at']) ?> UTC</dd>
      <dt style="color:#94a3b8">Status</dt><dd style="margin:0;font-weight:600"><?= esc($lease['status']) ?></dd>
      <dt style="color:#94a3b8">Lead inclusion</dt><dd style="margin:0"><?= esc($lease['lead_inclusion']) ?></dd>
      <?php if ($order): ?>
      <dt style="color:#94a3b8">Order</dt><dd style="margin:0"><a href="/staff/growth/orders/<?= (int) $order['id'] ?>" style="color:#93c5fd">#<?= (int) $order['id'] ?></a> — <?= esc($order['status']) ?></dd>
      <?php endif; ?>
    </dl>
  </section>

  <section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1.25rem">
    <h2 style="font-size:1rem;margin:0 0 .75rem">Controls</h2>

    <?php if ($lease['mode'] === 'redirect'): ?>
      <div style="margin-bottom:1rem">
        <div style="font-size:.82rem;color:#94a3b8;margin-bottom:.4rem">
          Redirect target must be an HTTPS URL on the provider's verified domain (<?= esc($lease['website_url'] ?? 'none on file') ?>).
          <?php if ($lease['redirect_verified_at']): ?>
            <br>Verified <?= esc($lease['redirect_verified_at']) ?>, valid until <?= esc($lease['redirect_valid_until']) ?>.
          <?php else: ?>
            <br><strong style="color:#fca5a5">Not verified — the host serves neutral content, not a redirect.</strong>
          <?php endif; ?>
        </div>
        <form method="post" action="/staff/growth/leases/<?= (int) $lease['id'] ?>/verify-redirect" style="display:flex;gap:8px">
          <?= csrf_field() ?>
          <input name="redirect_url" value="<?= esc($lease['redirect_url'] ?? '') ?>" placeholder="https://provider-domain.com" style="flex:1;padding:8px;border:1px solid rgba(255,255,255,.18);border-radius:8px;font-size:.85rem">
          <button type="submit" style="background:#6366f1;color:#fff;border:0;border-radius:8px;padding:8px 16px;font-size:.82rem;cursor:pointer">Verify</button>
        </form>
      </div>
    <?php endif; ?>

    <?php if ($lease['mode'] === 'branded'): ?>
      <div style="margin-bottom:1rem">
        <div style="font-size:.82rem;color:#94a3b8;margin-bottom:.4rem">
          <?php $d = json_decode((string) ($lease['overlay_draft'] ?? ''), true); $o = json_decode((string) ($lease['overlay_content'] ?? ''), true); ?>
          Overlay: <?= $o ? 'published' : ($d ? 'draft pending review' : 'none') ?>
          <?php if ($d): ?><br>Draft: <?= esc(substr(json_encode($d), 0, 300)) ?><?php endif; ?>
        </div>
        <?php if ($d && ! $o): ?>
          <form method="post" action="/staff/growth/leases/<?= (int) $lease['id'] ?>/publish-overlay" style="display:inline">
            <?= csrf_field() ?>
            <button type="submit" style="background:#6366f1;color:#fff;border:0;border-radius:8px;padding:7px 16px;font-size:.82rem;cursor:pointer">Publish overlay</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if (in_array($lease['status'], ['active', 'suspended', 'pending_activation'], true)): ?>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <?php if ($lease['status'] === 'active'): ?>
          <form method="post" action="/staff/growth/leases/<?= (int) $lease['id'] ?>/suspend">
            <?= csrf_field() ?>
            <input type="hidden" name="reason" value="staff_suspension">
            <button type="submit" onclick="return confirm('Suspend this lease? The asset serves neutral immediately.')" style="background:rgba(245,158,11,.25);color:#fff;border:0;border-radius:8px;padding:7px 16px;font-size:.82rem;cursor:pointer">Suspend</button>
          </form>
        <?php endif; ?>
        <form method="post" action="/staff/growth/leases/<?= (int) $lease['id'] ?>/end">
          <?= csrf_field() ?>
          <input type="hidden" name="reason" value="ended_early_by_staff">
          <button type="submit" onclick="return confirm('End this lease early? The asset returns to neutral. Refunds are a separate ledger action.')" style="background:rgba(239,68,68,.25);color:#fff;border:0;border-radius:8px;padding:7px 16px;font-size:.82rem;cursor:pointer">End early</button>
        </form>
      </div>
    <?php endif; ?>
  </section>
</div>

<section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1.25rem">
  <h2 style="font-size:1rem;margin:0 0 .75rem">Lifecycle</h2>
  <?php if (empty($events)): ?>
    <p style="color:#94a3b8;font-size:.85rem;margin:0">No lifecycle events recorded.</p>
  <?php else: ?>
    <table style="width:100%;border-collapse:collapse;font-size:.85rem">
      <?php foreach ($events as $ev): ?>
        <tr style="border-top:1px solid rgba(255,255,255,.08)">
          <td style="padding:.5rem 0;width:160px;color:#94a3b8"><?= esc($ev['occurred_at']) ?></td>
          <td style="padding:.5rem 0;width:160px;font-weight:600"><?= esc($ev['event']) ?></td>
          <td style="padding:.5rem 0;color:#94a3b8;font-size:.8rem"><?= esc((string) ($ev['details_json'] ?? '')) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</section>
