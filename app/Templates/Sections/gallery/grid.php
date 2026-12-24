<?php
/** Gallery — "grid": photo grid with captions. */
use App\Templates\Section as H;

$d     = $S['data'];
$items = is_array($d['items'] ?? null) ? $d['items'] : [];
?>
<section class="t-sec">
  <div class="t-wrap">
    <?php if (($v = trim((string) ($d['heading'] ?? ''))) !== ''): ?>
      <h2 class="t-sec-h"<?= H::bind('gallery.heading') ?>><?= H::h($v) ?></h2>
    <?php endif; ?>
    <div class="t-grid">
      <?php foreach ($items as $i => $it):
        $src = trim((string) ($it['image'] ?? ''));
        if ($src === '') continue; ?>
      <figure class="t-g-item">
        <?= H::img($src, (string) ($it['alt'] ?? ''), 't-g-img', "gallery.items.{$i}.image") ?>
        <?php if (($cap = trim((string) ($it['alt'] ?? ''))) !== ''): ?>
          <figcaption class="t-g-cap"<?= H::bind("gallery.items.{$i}.alt") ?>><?= H::h($cap) ?></figcaption>
        <?php endif; ?>
      </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
