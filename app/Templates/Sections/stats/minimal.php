<?php
/** Stats — "minimal": quiet inline figures for refined themes. */
use App\Templates\Section as H;

$items = is_array($S['data']['items'] ?? null) ? $S['data']['items'] : [];
?>
<section class="t-sec t-stats-min">
  <div class="t-wrap t-stats-row">
    <?php foreach ($items as $i => $it):
        if (trim((string) ($it['number'] ?? '')) === '') continue; ?>
      <div class="t-stat">
        <div class="t-stat-n t-serif"<?= H::bind("stats.items.{$i}.number") ?>><?= H::h($it['number'] ?? '') ?></div>
        <div class="t-stat-l"<?= H::bind("stats.items.{$i}.label") ?>><?= H::h($it['label'] ?? '') ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
