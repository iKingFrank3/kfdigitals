<!doctype html>
<html><body style="font-family:Arial,sans-serif;line-height:1.6;color:#333;background:#f5f5f5;padding:20px">
  <div style="max-width:560px;margin:0 auto;background:#fff;border-radius:12px;padding:32px">
    <?php if ($event === 'nudge_72h'): ?>
    <h2 style="color:#e53e3e;margin-top:0">Your <?= esc($biz) ?> draft expires soon</h2>
    <p>Your saved website draft will expire shortly. Finish it now or lose the work you put in.</p>
    <?php else: ?>
    <h2 style="color:#6366f1;margin-top:0">Your <?= esc($biz) ?> website is waiting</h2>
    <p>You were this close — your website draft is saved and ready. Pick up where you left off.</p>
    <?php endif; ?>
    <p style="text-align:center;margin:28px 0">
      <a href="<?= esc($link) ?>" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;padding:14px 28px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block">Finish My Website</a>
    </p>
    <p style="color:#777;font-size:13px">One payment makes it live — template, hosting and add-ons in a single checkout.</p>
    <hr style="border:none;border-top:1px solid #eee;margin:24px 0">
    <p style="color:#999;font-size:12px">KF Digitals — support@kfdigitals.com<br>
    <?php if (! empty($unsub)): ?><a href="<?= esc($unsub) ?>" style="color:#999">Unsubscribe</a> from these reminders.<?php endif; ?></p>
  </div>
</body></html>
