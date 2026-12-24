<?php
/** Team — "grid": photo cards with name + role. */
use App\Templates\Section as H;

$d     = $S['data'];
$items = is_array($d['items'] ?? null) ? $d['items'] : [];
?>
<section class="t-sec">
  <div class="t-wrap">
    <?php if (($v = trim((string) ($d['heading'] ?? ''))) !== ''): ?>
      <h2 class="t-sec-h"<?= H::bind('team.heading') ?>><?= H::h($v) ?></h2>
    <?php endif; ?>
    <div class="t-cards">
      <?php foreach ($items as $i => $it):
        $name = trim((string) ($it['name'] ?? ''));
        if ($name === '') continue; ?>
      <div class="t-card t-member">
        <?php if (($img = trim((string) ($it['image'] ?? ''))) !== ''): ?>
          <?= H::img($img, $name, 't-member-img', "team.items.{$i}.image") ?>
        <?php endif; ?>
        <h3 class="t-member-n"<?= H::bind("team.items.{$i}.name") ?>><?= H::h($name) ?></h3>
        <?php if (($role = trim((string) ($it['role'] ?? ''))) !== ''): ?>
          <p class="t-member-r"<?= H::bind("team.items.{$i}.role") ?>><?= H::h($role) ?></p>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
