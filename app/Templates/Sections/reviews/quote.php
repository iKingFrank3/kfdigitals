<?php
/** Reviews — "quote": large pull-quotes for refined themes. */
use App\Templates\Section as H;

$d      = $S['data'];
$items  = is_array($d['items'] ?? null) ? $d['items'] : [];
$isDemo = ! empty($d['_examples']);
?>
<section class="t-sec">
  <div class="t-wrap">
    <?php if (($v = trim((string) ($d['heading'] ?? ''))) !== ''): ?>
      <h2 class="t-sec-h"<?= H::bind('reviews.heading') ?>><?= H::h($v) ?></h2>
    <?php endif; ?>
    <?php if ($isDemo): ?>
      <p class="t-demo-note">Example reviews — add your own to replace these</p>
    <?php endif; ?>
    <div class="t-quotes">
      <?php foreach ($items as $i => $it):
        if (trim((string) ($it['text'] ?? '')) === '') continue; ?>
      <figure class="t-quote">
        <div class="t-quote-mark">“</div>
        <?= H::stars($it['rating'] ?? 5) ?>
        <blockquote class="t-quote-x"<?= H::bind("reviews.items.{$i}.text") ?>><?= H::h($it['text'] ?? '') ?></blockquote>
        <figcaption>
          <span<?= H::bind("reviews.items.{$i}.name") ?>><?= H::h($it['name'] ?? '') ?></span>
          <?php if (($loc = trim((string) ($it['location'] ?? ''))) !== ''): ?>
            <span class="t-mute"<?= H::bind("reviews.items.{$i}.location") ?>> · <?= H::h($loc) ?></span>
          <?php endif; ?>
          <?php if ($isDemo): ?><span class="t-demo-badge">Example</span><?php endif; ?>
        </figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
