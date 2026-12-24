<?php
/** About — "split": text left, image right (stacks on mobile). */
use App\Templates\Section as H;

$d   = $S['data'];
$img = trim((string) ($d['image'] ?? ''));
?>
<section class="t-sec">
  <div class="t-wrap t-split">
    <div class="t-split-copy">
      <?php if (($v = trim((string) ($d['heading'] ?? ''))) !== ''): ?>
        <h2 class="t-sec-h"<?= H::bind('about.heading') ?>><?= H::h($v) ?></h2>
      <?php endif; ?>
      <div class="t-prose"<?= H::bind('about.body') ?>><?= H::paras($d['body'] ?? '') ?></div>
    </div>
    <?php if ($img !== ''): ?>
      <div class="t-split-media"><?= H::img($img, trim((string) ($d['image_alt'] ?? '')) !== '' ? (string) $d['image_alt'] : (string) ($d['heading'] ?? ''), 't-photo', 'about.image') ?></div>
    <?php endif; ?>
  </div>
</section>
