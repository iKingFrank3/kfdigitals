<?php /** Visitor confirmation (only sent when they gave an email). Vars: $b, $when */ ?>
<p style="font:15px/1.6 Inter,system-ui,sans-serif;color:#111">
    Hi <?= esc($b['name']) ?> — we got your booking request:
</p>
<ul style="font:14px/1.8 Inter,system-ui,sans-serif;color:#333">
    <li><b>Service:</b> <?= esc($b['service'] ?: 'Appointment') ?> (<?= (int) $b['minutes'] ?> min)</li>
    <li><b>Requested time:</b> <?= esc($when) ?></li>
</ul>
<p style="font:14px/1.6 Inter,system-ui,sans-serif;color:#333">
    The business will confirm your appointment shortly. Need to change something?
    Reply to this email or call them directly.
</p>
