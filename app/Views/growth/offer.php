<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Offer — KF Digitals</title>
<style>
  body{font-family:system-ui,-apple-system,sans-serif;background:#f6f7f9;color:#1a1d23;margin:0;padding:2rem 1rem}
  .card{max-width:620px;margin:0 auto;background:#fff;border:1px solid #e2e5ea;border-radius:12px;padding:2rem}
  h1{font-size:1.4rem;margin:0 0 .25rem}
  .sub{color:#5b6270;font-size:.9rem;margin-bottom:1.5rem}
  .amount{font-size:2rem;font-weight:700;margin:.5rem 0 1.25rem}
  table{width:100%;border-collapse:collapse;font-size:.92rem;margin-bottom:1.5rem}
  td{padding:.55rem .25rem;border-bottom:1px solid #eef0f3;vertical-align:top}
  td:first-child{color:#5b6270;width:40%}
  .notice{background:#f0f4ff;border:1px solid #d3defc;border-radius:8px;padding:.85rem 1rem;font-size:.85rem;color:#33415e;margin-bottom:1.5rem}
  label.cb{display:flex;gap:.6rem;align-items:flex-start;font-size:.88rem;margin-bottom:1.25rem;cursor:pointer}
  label.cb input{margin-top:.2rem}
  button{background:#14532d;color:#fff;border:0;border-radius:8px;padding:.8rem 1.6rem;font-size:1rem;font-weight:600;cursor:pointer;width:100%}
  button:hover{background:#0d4022}
  .err{background:#fdecec;border:1px solid #f5c6c6;color:#7a1f1f;border-radius:8px;padding:.7rem 1rem;font-size:.88rem;margin-bottom:1rem}
  .closed{color:#7a1f1f;font-weight:600}
  .meta{font-size:.78rem;color:#8a919e;margin-top:1.5rem}
</style>
</head>
<body>
<div class="card">
  <?php if (session()->getFlashdata('error')): ?>
    <div class="err"><?= esc(session()->getFlashdata('error')) ?></div>
  <?php endif; ?>

  <h1><?= esc($facts['label'] ?? 'KF Digitals offer') ?></h1>
  <div class="sub">Offer <?= esc(substr((string) $offer['snapshot_hash'], 0, 12)) ?> · expires <?= esc(date('M j, Y g:ia', strtotime((string) $offer['expires_at']))) ?> UTC</div>

  <div class="amount">$<?= esc($amount) ?> USD</div>

  <?php if (! empty($facts['summary']) || ! empty($facts['service_key'])): ?>
  <table>
    <?php if (! empty($facts['service_key'])): ?>
      <tr><td>Service</td><td><?= esc(str_replace('_', ' ', (string) $facts['service_key'])) ?></td></tr>
    <?php endif; ?>
    <?php if (! empty($facts['summary']['city'])): ?>
      <tr><td>Location</td><td><?= esc($facts['summary']['city']) ?>, <?= esc($facts['summary']['state_code'] ?? '') ?></td></tr>
    <?php endif; ?>
    <?php if (! empty($facts['summary']['urgency'])): ?>
      <tr><td>Urgency</td><td><?= esc(ucfirst((string) $facts['summary']['urgency'])) ?></td></tr>
    <?php endif; ?>
    <?php if (! empty($facts['scope'])): ?>
      <tr><td>Scope</td><td><?= esc((string) $facts['scope']) ?></td></tr>
    <?php endif; ?>
  </table>
  <?php endif; ?>

  <?php if (($offer['purpose'] ?? '') === 'exclusive_lead'): ?>
    <div class="notice">
      You are purchasing <strong>exclusive access</strong> to this consumer inquiry. Contact details are
      disclosed only after payment is confirmed. Purchases are non-refundable once contact information
      has been disclosed. KF Digitals is a referral marketplace — the consumer is not guaranteed to hire you.
    </div>
  <?php else: ?>
    <div class="notice">
      Payment is processed securely by Stripe. Work begins after payment confirmation;
      you will receive setup instructions by email.
    </div>
  <?php endif; ?>

  <?php if ($order && in_array($order['status'], ['paid','fulfilled'], true)): ?>
    <p class="closed">This offer has already been accepted and paid.</p>
  <?php elseif ($offer['status'] !== 'issued'): ?>
    <p class="closed">This offer is <?= esc($offer['status']) ?> and can no longer be accepted.</p>
  <?php else: ?>
    <form method="post" action="<?= esc(site_url('growth/offer/' . $token . '/accept')) ?>">
      <?= csrf_field() ?>
      <?php if (empty($_SESSION['user']['id'])): ?>
        <p style="font-size:.88rem;margin-bottom:1rem">
          <label>Email for your receipt and account setup<br>
          <input type="email" name="email" required style="width:100%;padding:.5rem;margin-top:.3rem;border:1px solid #d2d6dd;border-radius:6px"></label>
        </p>
      <?php else: ?>
        <input type="hidden" name="email" value="<?= esc($_SESSION['user']['email'] ?? '') ?>">
      <?php endif; ?>
      <label class="cb">
        <input type="checkbox" name="terms_accept" value="1" required>
        <span>I agree to the <a href="/legal/terms" target="_blank" rel="noopener">Terms of Service</a> and understand this purchase is governed by the immutable offer terms shown above.</span>
      </label>
      <button type="submit">Accept and pay $<?= esc($amount) ?></button>
    </form>
  <?php endif; ?>

  <div class="meta">
    KF Digitals · secure payment via Stripe · snapshot <?= esc(substr((string) $offer['snapshot_hash'], 0, 16)) ?>
  </div>
</div>
</body>
</html>
