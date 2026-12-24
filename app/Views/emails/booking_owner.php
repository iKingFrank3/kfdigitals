<?php /** Owner alert: new booking request. Vars: $b (booking fields), $when */ ?>
<p style="font:15px/1.6 Inter,system-ui,sans-serif;color:#111">
    New booking request from <b><?= esc($b['name']) ?></b>:
</p>
<ul style="font:14px/1.8 Inter,system-ui,sans-serif;color:#333">
    <li><b>Service:</b> <?= esc($b['service'] ?: 'Appointment') ?> (<?= (int) $b['minutes'] ?> min)</li>
    <li><b>When:</b> <?= esc($when) ?></li>
    <li><b>Phone:</b> <?= esc($b['phone']) ?></li>
    <?php if ($b['email'] !== ''): ?><li><b>Email:</b> <?= esc($b['email']) ?></li><?php endif; ?>
    <?php if ($b['notes'] !== ''): ?><li><b>Notes:</b> <?= esc($b['notes']) ?></li><?php endif; ?>
</ul>
<p style="font:14px/1.6 Inter,system-ui,sans-serif;color:#333">
    Confirm or reschedule in your dashboard:
    <a href="https://kfdigitals.com/account/bookings">kfdigitals.com/account/bookings</a>
</p>
<p style="font:13px/1.6 Inter,system-ui,sans-serif;color:#777">— KF Digitals</p>
