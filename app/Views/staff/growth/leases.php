<h1 style="font-size:1.3rem;margin:0 0 1rem">Asset leases</h1>

<?php if (session()->getFlashdata('success')): ?>
  <div style="background:rgba(34,197,94,.15);color:#86efac;border:1px solid rgba(34,197,94,.35);border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div style="background:rgba(239,68,68,.15);color:#fca5a5;border:1px solid rgba(239,68,68,.35);border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.9rem"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<section style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:1.25rem;margin-bottom:1.5rem">
  <h2 style="font-size:1rem;margin:0 0 .75rem">Quote a lease</h2>
  <form method="post" action="/staff/growth/leases/quote" style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px">
    <?= csrf_field() ?>
    <div>
      <label style="display:block;font-size:.8rem;font-weight:600;color:#cbd5e1;margin-bottom:4px">Asset</label>
      <select name="asset_id" required style="width:100%;padding:8px;border:1px solid rgba(255,255,255,.18);border-radius:8px;font-size:.85rem">
        <option value="">— select —</option>
        <?php foreach ($assets as $a): ?>
          <option value="<?= (int) $a['id'] ?>"><?= esc(($a['name'] ?? 'asset') . ' · ' . ($a['service_name'] ?? '') . ' ' . ($a['city'] ?? '') . ', ' . ($a['state_code'] ?? '')) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label style="display:block;font-size:.8rem;font-weight:600;color:#cbd5e1;margin-bottom:4px">Provider</label>
      <select name="provider_id" required style="width:100%;padding:8px;border:1px solid rgba(255,255,255,.18);border-radius:8px;font-size:.85rem">
        <option value="">— select —</option>
        <?php foreach ($providers as $p): ?>
          <option value="<?= (int) $p['id'] ?>"><?= esc($p['business_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label style="display:block;font-size:.8rem;font-weight:600;color:#cbd5e1;margin-bottom:4px">Mode</label>
      <select name="mode" required style="width:100%;padding:8px;border:1px solid rgba(255,255,255,.18);border-radius:8px;font-size:.85rem">
        <option value="branded">Branded</option>
        <option value="redirect">Redirect</option>
      </select>
    </div>
    <div>
      <label style="display:block;font-size:.8rem;font-weight:600;color:#cbd5e1;margin-bottom:4px">Term</label>
      <select name="term_months" required style="width:100%;padding:8px;border:1px solid rgba(255,255,255,.18);border-radius:8px;font-size:.85rem">
        <option value="3">3 months</option><option value="6">6 months</option><option value="12">12 months</option>
      </select>
    </div>
    <div>
      <label style="display:block;font-size:.8rem;font-weight:600;color:#cbd5e1;margin-bottom:4px">Price (USD cents)</label>
      <input name="amount_cents" type="number" min="0" required style="width:100%;padding:8px;border:1px solid rgba(255,255,255,.18);border-radius:8px;font-size:.85rem">
    </div>
    <div>
      <label style="display:block;font-size:.8rem;font-weight:600;color:#cbd5e1;margin-bottom:4px">Starts at (UTC)</label>
      <input name="starts_at" required placeholder="<?= esc(gmdate('Y-m-d H:i:s')) ?>" style="width:100%;padding:8px;border:1px solid rgba(255,255,255,.18);border-radius:8px;font-size:.85rem">
    </div>
    <div>
      <label style="display:block;font-size:.8rem;font-weight:600;color:#cbd5e1;margin-bottom:4px">Lead inclusion</label>
      <select name="lead_inclusion" style="width:100%;padding:8px;border:1px solid rgba(255,255,255,.18);border-radius:8px;font-size:.85rem">
        <option value="included">Included</option><option value="none">None</option>
      </select>
    </div>
    <div>
      <label style="display:block;font-size:.8rem;font-weight:600;color:#cbd5e1;margin-bottom:4px">Redirect URL (redirect only)</label>
      <input name="redirect_url" placeholder="https://provider-domain.com" style="width:100%;padding:8px;border:1px solid rgba(255,255,255,.18);border-radius:8px;font-size:.85rem">
    </div>
    <div style="grid-column:1/-1">
      <button type="submit" style="background:#6366f1;color:#fff;border:0;border-radius:8px;padding:9px 22px;font-size:.88rem;font-weight:600;cursor:pointer">Quote &amp; reserve (72h hold)</button>
      <span style="font-size:.78rem;color:#94a3b8;margin-left:10px">Terms are fixed at quote time; the offer link expires with the hold. Redirect hosts are verified after payment.</span>
    </div>
  </form>
</section>

<?php if (empty($rows)): ?>
  <div style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.08);border-radius:10px;padding:2rem;text-align:center;color:#94a3b8">No leases yet.</div>
<?php else: ?>
  <div style="background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.08);border-radius:10px;overflow:hidden">
    <table style="width:100%;border-collapse:collapse;font-size:.88rem">
      <thead>
        <tr style="background:rgba(255,255,255,.05);text-align:left">
          <th style="padding:.7rem 1rem">#</th>
          <th style="padding:.7rem 1rem">Asset</th>
          <th style="padding:.7rem 1rem">Provider</th>
          <th style="padding:.7rem 1rem">Mode</th>
          <th style="padding:.7rem 1rem">Term</th>
          <th style="padding:.7rem 1rem">Status</th>
          <th style="padding:.7rem 1rem">Order</th>
          <th style="padding:.7rem 1rem"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <?php $badge = match ($r['status']) {
              'active' => ['rgba(34,197,94,.15)','#86efac'], 'pending_activation' => ['rgba(59,130,246,.15)','#93c5fd'],
              'reserved' => ['rgba(245,158,11,.15)','#fcd34d'], 'suspended' => ['rgba(239,68,68,.15)','#fca5a5'],
              default => ['rgba(255,255,255,.06)','#94a3b8'],
          }; ?>
          <tr style="border-top:1px solid rgba(255,255,255,.08)">
            <td style="padding:.7rem 1rem"><?= (int) $r['id'] ?></td>
            <td style="padding:.7rem 1rem"><?= esc($r['asset_name'] ?? '') ?><div style="font-size:.75rem;color:#94a3b8"><?= esc($r['hostname_label'] ?? '') ?></div></td>
            <td style="padding:.7rem 1rem"><?= esc($r['business_name'] ?? '') ?></td>
            <td style="padding:.7rem 1rem"><?= esc(ucfirst((string) $r['mode'])) ?></td>
            <td style="padding:.7rem 1rem;font-size:.8rem"><?= esc(date('M j, y', strtotime((string) $r['starts_at']))) ?> → <?= esc(date('M j, y', strtotime((string) $r['ends_at']))) ?></td>
            <td style="padding:.7rem 1rem"><span style="background:<?= $badge[0] ?>;color:<?= $badge[1] ?>;padding:.2rem .7rem;border-radius:99px;font-size:.78rem;font-weight:600"><?= esc($r['status']) ?></span></td>
            <td style="padding:.7rem 1rem;font-size:.8rem"><?= $r['order_status'] ? esc($r['order_status']) : '<span style="color:#94a3b8">—</span>' ?></td>
            <td style="padding:.7rem 1rem"><a href="/staff/growth/leases/<?= (int) $r['id'] ?>" style="color:#93c5fd">Manage</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
