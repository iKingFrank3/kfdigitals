<!doctype html>
<html><body style="font-family:Arial,sans-serif;line-height:1.6;color:#333;background:#f5f5f5;padding:20px">
  <div style="max-width:560px;margin:0 auto;background:#fff;border-radius:12px;padding:32px">
    <h2 style="color:#6366f1;margin-top:0"><?= esc($biz) ?> is live 🎉</h2>
    <p>Your website is published and ready for visitors:</p>
    <p style="text-align:center;margin:24px 0">
      <a href="<?= esc($addr) ?>" style="color:#6366f1;font-weight:bold;font-size:18px"><?= esc($addr) ?></a>
    </p>
    <p>Edit your site, blog, store and more from your dashboard:</p>
    <p style="text-align:center;margin:24px 0">
      <?php if (! empty($setpw)): ?>
      <a href="<?= esc($setpw) ?>" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;padding:14px 28px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block">Set My Password &amp; Sign In</a>
      <p style="color:#999;font-size:12px;margin-top:8px">One-time link, good for 48 hours.</p>
      <?php else: ?>
      <a href="<?= esc($login) ?>" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;padding:14px 28px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block">Open My Dashboard</a>
      <?php endif; ?>
    </p>
    <p style="color:#777;font-size:13px">Monthly hosting powers your custom address — cancel anytime from the dashboard and your site stays live on the free address.</p>
    <hr style="border:none;border-top:1px solid #eee;margin:24px 0">
    <p style="color:#999;font-size:12px">KF Digitals — support@kfdigitals.com</p>
  </div>
</body></html>
