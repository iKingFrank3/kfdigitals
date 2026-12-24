<?php
/** Services — "columns": two-column index of practice areas (Counsel).
 *  Serif titles over thin rules — no icons, no numbers. Titles link to
 *  /services/{slug} when the manifest declares a services/{service} page. */
use App\Templates\Section as H;

$d      = $S['data'];
$items  = is_array($d['items'] ?? null) ? $d['items'] : [];
$detail = isset($S['manifest']['pages']['services/{service}']);
$url    = $S['url'];
?>
<section class="t-sec">
  <div class="t-wrap">
    <?php if (($v = trim((string) ($d['heading'] ?? ''))) !== ''): ?>
      <h2 class="t-sec-h"<?= H::bind('services.heading') ?>><?= H::h($v) ?></h2>
    <?php endif; ?>
    <?php if (($v = trim((string) ($d['subheading'] ?? ''))) !== ''): ?>
      <p class="t-sec-sub"<?= H::bind('services.subheading') ?>><?= H::h($v) ?></p>
    <?php endif; ?>
    <div class="t-svc-cols">
      <?php foreach ($items as $i => $it):
        $title = trim((string) ($it['title'] ?? ''));
        if ($title === '') continue;
        $price = trim((string) ($it['price'] ?? ''));
        $inner = '<h3 class="t-svc-t"' . H::bind("services.items.{$i}.title") . '>' . H::h($title) . '</h3>'
            . ($price !== '' ? '<p class="t-price"' . H::bind("services.items.{$i}.price") . '>' . H::h($price) . '</p>' : '')
            . '<p class="t-svc-x"' . H::bind("services.items.{$i}.text") . '>' . H::h($it['text'] ?? '') . '</p>'
            . ($detail ? '<span class="t-svc-more">Learn more →</span>' : '');
        if ($detail): ?>
            <a class="t-svc t-svc--link" href="<?= esc($url('services/' . H::slugify($title))) ?>"><?= $inner ?></a>
        <?php else: ?>
            <div class="t-svc"><?= $inner ?></div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
