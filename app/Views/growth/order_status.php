<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= esc($heading) ?> — KF Digitals</title>
<style>
  body{font-family:system-ui,-apple-system,sans-serif;background:#f6f7f9;color:#1a1d23;margin:0;padding:2rem 1rem}
  .card{max-width:540px;margin:0 auto;background:#fff;border:1px solid #e2e5ea;border-radius:12px;padding:2rem;text-align:center}
  h1{font-size:1.35rem;margin:0 0 .75rem}
  p{color:#5b6270;font-size:.94rem;line-height:1.55}
  .badge{display:inline-block;padding:.3rem .9rem;border-radius:99px;font-size:.82rem;font-weight:600;margin:.5rem 0 1rem}
  .b-processing{background:#fff7e0;color:#8a6100}
  .b-ok{background:#e3f5e9;color:#14532d}
  .b-neutral{background:#eef0f3;color:#5b6270}
  a.btn{display:inline-block;margin-top:1rem;background:#14532d;color:#fff;text-decoration:none;border-radius:8px;padding:.7rem 1.5rem;font-weight:600;font-size:.95rem}
</style>
</head>
<body>
<div class="card">
  <h1><?= esc($heading) ?></h1>

  <?php if ($state === 'cancelled'): ?>
    <span class="badge b-neutral">No charge made</span>
    <p>Your checkout was cancelled before completion. No payment was taken and no order was created.
       If you still have the offer link, you can return to it while it remains valid.</p>

  <?php elseif ($state === 'unknown'): ?>
    <span class="badge b-neutral">Order not found</span>
    <p>We could not match this browser session to an order. If you completed a payment,
       your receipt arrives by email and staff can look the order up for you.</p>

  <?php elseif (in_array($state, ['paid', 'fulfilled'], true)): ?>
    <span class="badge b-ok"><?= $state === 'fulfilled' ? 'Fulfilled' : 'Payment confirmed' ?></span>
    <p><?= $state === 'fulfilled'
        ? 'Your order is complete. Details are available in your account.'
        : 'Your payment is confirmed and fulfillment is underway. You will receive details by email shortly.' ?></p>
    <?php if (! empty($_SESSION['user']['id'])): ?>
      <a class="btn" href="/account/provider/purchases">View your purchases</a>
    <?php endif; ?>

  <?php else: ?>
    <span class="badge b-processing">Awaiting confirmation</span>
    <p>Your browser returned from checkout, but payment confirmation is still being processed by our
       payment provider. <strong>This page is not proof of payment.</strong> The order status updates
       automatically once confirmed — you do not need to pay again. If you were charged, a receipt
       follows by email.</p>
    <?php if (! empty($_SESSION['user']['id'])): ?>
      <a class="btn" href="/account/provider/purchases">Check order status</a>
    <?php endif; ?>
  <?php endif; ?>
</div>
</body>
</html>
