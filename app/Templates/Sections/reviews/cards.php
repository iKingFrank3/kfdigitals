<?php
/** Reviews — "cards": quote cards with stars. Preview-only example items
 *  are flagged by the renderer ($S['data']['_examples']) and get an
 *  "Example" badge; they never reach the live render. */
use App\Templates\Section as H;

$d      = $S['data'];
$items  = is_array($d['items'] ?? null) ? $d['items'] : [];
$isDemo = ! empty($d['_examples']);
?>
<section class="t-sec t-alt">
  <div class="t-wrap">
    <?php if (($v = trim((string) ($d['heading'] ?? ''))) !== ''): ?>
      <h2 class="t-sec-h"<?= H::bind('reviews.heading') ?>><?= H::h($v) ?></h2>
    <?php endif; ?>
    <?php if ($isDemo): ?>
      <p class="t-demo-note">Example reviews — add your own to replace these</p>
    <?php endif; ?>
    <div class="t-cards">
      <?php foreach ($items as $i => $it):
        if (trim((string) ($it['text'] ?? '')) === '' && trim((string) ($it['name'] ?? '')) === '') continue; ?>
      <figure class="t-card t-review">
        <?= H::stars($it['rating'] ?? 5) ?>
        <blockquote class="t-review-x"<?= H::bind("reviews.items.{$i}.text") ?>><?= H::h($it['text'] ?? '') ?></blockquote>
        <figcaption>
          <span class="t-review-n"<?= H::bind("reviews.items.{$i}.name") ?>><?= H::h($it['name'] ?? '') ?></span>
          <?php if (($loc = trim((string) ($it['location'] ?? ''))) !== ''): ?>
            <span class="t-review-l"<?= H::bind("reviews.items.{$i}.location") ?>><?= H::h($loc) ?></span>
          <?php endif; ?>
          <?php if ($isDemo): ?><span class="t-demo-badge">Example</span><?php endif; ?>
        </figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
