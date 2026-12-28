<h1 style="font-size:1.3rem;margin:0 0 1rem">Your market rentals</h1>

<?php if (! $leasing): ?>
  <div style="background:#fff;border:1px solid #e2e5ea;border-radius:10px;padding:2rem;text-align:center;color:#5b6270">
    Market rentals are not currently available. Contact your account manager for early access.
  </div>
<?php elseif (empty($rows)): ?>
  <div style="background:#fff;border:1px solid #e2e5ea;border-radius:10px;padding:2rem;text-align:center;color:#5b6270">
    No rentals yet. Fixed-term branded or redirect rentals are arranged with our team — they appear here once active.
  </div>
<?php else: ?>
  <div style="background:#fff;border:1px solid #e2e5ea;border-radius:10px;overflow:hidden">
    <table style="width:100%;border-collapse:collapse;font-size:.9rem">
      <thead>
        <tr style="background:#f6f7f9;text-align:left">
          <th style="padding:.7rem 1rem">Asset</th>
          <th style="padding:.7rem 1rem">Market</th>
          <th style="padding:.7rem 1rem">Type</th>
          <th style="padding:.7rem 1rem">Term</th>
          <th style="padding:.7rem 1rem">Status</th>
          <th style="padding:.7rem 1rem"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <?php
            $badge = match ($r['status']) {
                'active'              => ['#e3f5e9', '#14532d', 'Active'],
                'pending_activation'  => ['#e0edff', '#1d4ed8', 'Starts ' . date('M j', strtotime((string) $r['starts_at']))],
                'reserved'            => ['#fff7e0', '#8a6100', 'Awaiting payment'],
                'suspended'           => ['#fdecec', '#7a1f1f', 'Suspended'],
                'expired', 'ended'    => ['#eef0f3', '#5b6270', ucfirst($r['status'])],
                default               => ['#eef0f3', '#5b6270', ucfirst($r['status'])],
            };
            $daysLeft = max(0, (int) ceil((strtotime((string) $r['ends_at']) - time()) / 86400));
            $overlay  = json_decode((string) ($r['overlay_content'] ?? ''), true) ?: [];
            $draft    = json_decode((string) ($r['overlay_draft'] ?? ''), true) ?: [];
            $editing  = $r['status'] === 'active' && $r['mode'] === 'branded';
          ?>
          <tr style="border-top:1px solid #eef0f3">
            <td style="padding:.7rem 1rem;font-weight:600"><?= esc($r['asset_name'] ?? ('#' . (int) $r['asset_id'])) ?></td>
            <td style="padding:.7rem 1rem;color:#5b6270"><?= esc(trim(($r['service_name'] ?? '') . ' — ' . ($r['city'] ?? '') . ', ' . ($r['state_code'] ?? ''), ' —,')) ?></td>
            <td style="padding:.7rem 1rem"><?= $r['mode'] === 'redirect' ? 'Redirect' : 'Branded' ?></td>
            <td style="padding:.7rem 1rem">
              <?= esc(date('M j, Y', strtotime((string) $r['starts_at']))) ?> – <?= esc(date('M j, Y', strtotime((string) $r['ends_at']))) ?>
              <?php if ($r['status'] === 'active'): ?>
                <div style="font-size:.78rem;color:#5b6270"><?= $daysLeft ?> day<?= $daysLeft === 1 ? '' : 's' ?> remaining</div>
              <?php endif; ?>
            </td>
            <td style="padding:.7rem 1rem">
              <span style="background:<?= $badge[0] ?>;color:<?= $badge[1] ?>;padding:.2rem .7rem;border-radius:99px;font-size:.78rem;font-weight:600"><?= esc($badge[2]) ?></span>
            </td>
            <td style="padding:.7rem 1rem">
              <?php if ($editing): ?>
                <button type="button" onclick="document.getElementById('ov<?= (int) $r['id'] ?>').style.display='block';this.style.display='none'"
                        style="background:none;border:1px solid #d5dae2;border-radius:8px;padding:.35rem .9rem;font-size:.82rem;cursor:pointer">Edit branding</button>
              <?php endif; ?>
            </td>
          </tr>
          <?php if ($editing): ?>
          <tr id="ov<?= (int) $r['id'] ?>" style="display:none;border-top:1px solid #eef0f3;background:#fafbfd">
            <td colspan="6" style="padding:1rem">
              <form method="post" action="/account/provider/rentals/<?= (int) $r['id'] ?>/overlay" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;max-width:720px">
                <?= csrf_field() ?>
                <div>
                  <label style="display:block;font-size:.8rem;font-weight:600;color:#334155;margin-bottom:4px">Tagline</label>
                  <input name="tagline" maxlength="255" value="<?= esc($draft['tagline'] ?? $overlay['tagline'] ?? '') ?>" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:.85rem;box-sizing:border-box">
                </div>
                <div>
                  <label style="display:block;font-size:.8rem;font-weight:600;color:#334155;margin-bottom:4px">Service area</label>
                  <input name="service_area" maxlength="255" value="<?= esc($draft['service_area'] ?? $overlay['service_area'] ?? '') ?>" placeholder="e.g. Greater Columbus, OH" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:.85rem;box-sizing:border-box">
                </div>
                <div>
                  <label style="display:block;font-size:.8rem;font-weight:600;color:#334155;margin-bottom:4px">Public phone</label>
                  <input name="public_phone" maxlength="120" value="<?= esc($draft['public_phone'] ?? $overlay['public_phone'] ?? '') ?>" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:.85rem;box-sizing:border-box">
                </div>
                <div>
                  <label style="display:block;font-size:.8rem;font-weight:600;color:#334155;margin-bottom:4px">Public email</label>
                  <input name="public_email" maxlength="120" value="<?= esc($draft['public_email'] ?? $overlay['public_email'] ?? '') ?>" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:.85rem;box-sizing:border-box">
                </div>
                <div>
                  <label style="display:block;font-size:.8rem;font-weight:600;color:#334155;margin-bottom:4px">Accent color</label>
                  <input name="accent_color" maxlength="7" value="<?= esc($draft['accent_color'] ?? $overlay['accent_color'] ?? '#1e3a8a') ?>" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:.85rem;box-sizing:border-box">
                </div>
                <div style="display:flex;align-items:flex-end;gap:10px">
                  <button type="submit" style="background:#1d4ed8;color:#fff;border:0;border-radius:8px;padding:8px 18px;font-size:.85rem;font-weight:600;cursor:pointer">Save draft</button>
                  <span style="font-size:.75rem;color:#64748b">Your verified business name is used; staff reviews before it goes live.</span>
                </div>
              </form>
            </td>
          </tr>
          <?php endif; ?>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p style="font-size:.8rem;color:#64748b;margin-top:1rem">
    Rentals end automatically at term end — there is no automatic renewal and no hidden billing. To renew or extend, contact our team before the end date.
  </p>
<?php endif; ?>

