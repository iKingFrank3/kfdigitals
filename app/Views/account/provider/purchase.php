<?= $this->extend('account/layout') ?>
<?= $this->section('content') ?>

<?php
$label = (string) ($facts['label'] ?? ucfirst(str_replace('_', ' ', (string) ($offer['purpose'] ?? 'order'))));
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem">
  <h1 style="font-size:1.3rem;margin:0"><?= esc($label) ?></h1>
  <a href="/account/provider/purchases" style="color:#1d4ed8;font-size:.88rem">&larr; All purchases</a>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;align-items:start">
  <div style="background:#fff;border:1px solid #e2e5ea;border-radius:10px;padding:1.25rem">
    <h2 style="font-size:.95rem;margin:0 0 .75rem;color:#5b6270;text-transform:uppercase;letter-spacing:.04em">Order</h2>
    <table style="width:100%;font-size:.9rem;border-collapse:collapse">
      <tr><td style="padding:.35rem 0;color:#5b6270">Reference</td><td style="font-family:monospace;font-size:.82rem"><?= esc((string) $order['public_id']) ?></td></tr>
      <tr><td style="padding:.35rem 0;color:#5b6270">Status</td><td><strong><?= esc(ucfirst(str_replace('_', ' ', (string) $order['status']))) ?></strong></td></tr>
      <tr><td style="padding:.35rem 0;color:#5b6270">Amount</td><td>$<?= esc(number_format(((int) $order['expected_amount_cents']) / 100, 2)) ?> USD</td></tr>
      <tr><td style="padding:.35rem 0;color:#5b6270">Net paid</td><td>$<?= esc($net) ?> USD</td></tr>
      <tr><td style="padding:.35rem 0;color:#5b6270">Placed</td><td><?= esc(date('M j, Y g:ia', strtotime((string) $order['created_at']))) ?> UTC</td></tr>
      <?php if (! empty($order['paid_at'])): ?>
        <tr><td style="padding:.35rem 0;color:#5b6270">Paid</td><td><?= esc(date('M j, Y g:ia', strtotime((string) $order['paid_at']))) ?> UTC</td></tr>
      <?php endif; ?>
      <?php if (! empty($order['review_reason'])): ?>
        <tr><td style="padding:.35rem 0;color:#5b6270">Review</td><td style="color:#7a1f1f">Under staff review — you will be contacted.</td></tr>
      <?php endif; ?>
    </table>

    <?php if (! empty($facts['summary'])): ?>
      <h2 style="font-size:.95rem;margin:1.25rem 0 .75rem;color:#5b6270;text-transform:uppercase;letter-spacing:.04em">Request summary</h2>
      <table style="width:100%;font-size:.9rem;border-collapse:collapse">
        <?php if (! empty($facts['service_key'])): ?>
          <tr><td style="padding:.35rem 0;color:#5b6270">Service</td><td><?= esc(str_replace('_', ' ', (string) $facts['service_key'])) ?></td></tr>
        <?php endif; ?>
        <tr><td style="padding:.35rem 0;color:#5b6270">Location</td><td><?= esc((string) ($facts['summary']['city'] ?? '')) ?>, <?= esc((string) ($facts['summary']['state_code'] ?? '')) ?></td></tr>
        <tr><td style="padding:.35rem 0;color:#5b6270">Urgency</td><td><?= esc(ucfirst((string) ($facts['summary']['urgency'] ?? 'unknown'))) ?></td></tr>
      </table>
    <?php endif; ?>
  </div>

  <div style="background:#fff;border:1px solid #e2e5ea;border-radius:10px;padding:1.25rem">
    <h2 style="font-size:.95rem;margin:0 0 .75rem;color:#5b6270;text-transform:uppercase;letter-spacing:.04em">Contact</h2>
    <?php if ($contact): ?>
      <table style="width:100%;font-size:.9rem;border-collapse:collapse">
        <?php if (! empty($contact['name'])): ?>
          <tr><td style="padding:.35rem 0;color:#5b6270;width:35%">Name</td><td><strong><?= esc((string) $contact['name']) ?></strong></td></tr>
        <?php endif; ?>
        <?php if (! empty($contact['email'])): ?>
          <tr><td style="padding:.35rem 0;color:#5b6270">Email</td><td><a href="mailto:<?= esc((string) $contact['email']) ?>" style="color:#1d4ed8"><?= esc((string) $contact['email']) ?></a></td></tr>
        <?php endif; ?>
        <?php if (! empty($contact['phone'])): ?>
          <tr><td style="padding:.35rem 0;color:#5b6270">Phone</td><td><a href="tel:<?= esc((string) $contact['phone']) ?>" style="color:#1d4ed8"><?= esc((string) $contact['phone']) ?></a></td></tr>
        <?php endif; ?>
      </table>
      <p style="font-size:.8rem;color:#8a919e;margin-top:1rem">
        Access to this contact is audited. Use it only to respond to this consumer's inquiry —
        no marketing reuse, no sharing.
      </p>
    <?php elseif (($offer['purpose'] ?? '') === 'exclusive_lead' && $order['status'] === 'fulfilled'): ?>
      <p style="color:#5b6270;font-size:.9rem">Contact details are no longer available for this lead (retention expiry or consumer withdrawal).</p>
    <?php elseif (($offer['purpose'] ?? '') === 'exclusive_lead'): ?>
      <p style="color:#5b6270;font-size:.9rem">Contact details are disclosed here once payment is confirmed. Payment confirmation is automatic and usually takes under a minute.</p>
    <?php else: ?>
      <p style="color:#5b6270;font-size:.9rem">This purchase does not include consumer contact access. Our team will reach out about your order.</p>
    <?php endif; ?>
  </div>
</div>

<?= $this->endSection() ?>
