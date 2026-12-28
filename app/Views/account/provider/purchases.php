<h1 style="font-size:1.3rem;margin:0 0 1rem">Your purchases</h1>

<?php if (empty($rows)): ?>
  <div style="background:#fff;border:1px solid #e2e5ea;border-radius:10px;padding:2rem;text-align:center;color:#5b6270">
    No purchases yet. Exclusive leads you buy from the marketplace appear here.
  </div>
<?php else: ?>
  <div style="background:#fff;border:1px solid #e2e5ea;border-radius:10px;overflow:hidden">
    <table style="width:100%;border-collapse:collapse;font-size:.9rem">
      <thead>
        <tr style="background:#f6f7f9;text-align:left">
          <th style="padding:.7rem 1rem">Order</th>
          <th style="padding:.7rem 1rem">Type</th>
          <th style="padding:.7rem 1rem">Amount</th>
          <th style="padding:.7rem 1rem">Status</th>
          <th style="padding:.7rem 1rem">Date</th>
          <th style="padding:.7rem 1rem"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <?php
            $snap  = json_decode((string) ($r['snapshot'] ?? '{}'), true);
            $label = (string) ($snap['facts']['label'] ?? ucfirst(str_replace('_', ' ', (string) $r['purpose'])));
            $badge = match ($r['status']) {
                'fulfilled' => ['#e3f5e9', '#14532d', 'Fulfilled'],
                'paid'      => ['#e0edff', '#1d4ed8', 'Paid'],
                'pending', 'processing' => ['#fff7e0', '#8a6100', 'Processing'],
                'refunded', 'partially_refunded' => ['#fdecec', '#7a1f1f', ucfirst(str_replace('_', ' ', $r['status']))],
                'cancelled', 'failed' => ['#eef0f3', '#5b6270', ucfirst($r['status'])],
                default     => ['#fff7e0', '#8a6100', ucfirst($r['status'])],
            };
          ?>
          <tr style="border-top:1px solid #eef0f3">
            <td style="padding:.7rem 1rem;font-family:monospace;font-size:.82rem"><?= esc(substr((string) $r['public_id'], 0, 12)) ?></td>
            <td style="padding:.7rem 1rem"><?= esc($label) ?></td>
            <td style="padding:.7rem 1rem">$<?= esc(number_format(((int) $r['expected_amount_cents']) / 100, 2)) ?></td>
            <td style="padding:.7rem 1rem">
              <span style="background:<?= $badge[0] ?>;color:<?= $badge[1] ?>;padding:.2rem .7rem;border-radius:99px;font-size:.78rem;font-weight:600"><?= esc($badge[2]) ?></span>
            </td>
            <td style="padding:.7rem 1rem;color:#5b6270"><?= esc(date('M j, Y', strtotime((string) $r['created_at']))) ?></td>
            <td style="padding:.7rem 1rem"><a href="/account/provider/purchases/<?= (int) $r['id'] ?>" style="color:#1d4ed8">Details</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?= $this->endSection() ?>
