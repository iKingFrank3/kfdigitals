<?php
/** Services — "list": elegant numbered rows (Climate Luxe). */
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
    <div class="t-rows">
      <?php $n = 0; foreach ($items as $i => $it):
        $title = trim((string) ($it['title'] ?? ''));
        if ($title === '') continue;
        $n++;
        $price = trim((string) ($it['price'] ?? ''));
        $row = '<span class="t-row-no">' . sprintf('%02d', $n) . '</span>'
            . '<div><h3 class="t-row-t"' . H::bind("services.items.{$i}.title") . '>' . H::h($title) . '</h3>'
            . ($price !== '' ? '<p class="t-price"' . H::bind("services.items.{$i}.price") . '>' . H::h($price) . '</p>' : '')
            . '<p class="t-row-x"' . H::bind("services.items.{$i}.text") . '>' . H::h($it['text'] ?? '') . '</p></div>';
        if ($detail): ?>
            <a class="t-row t-row--link" href="<?= esc($url('services/' . H::slugify($title))) ?>"><?= $row ?><span class="t-row-arrow">→</span></a>
        <?php else: ?>
            <div class="t-row"><?= $row ?></div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
