<?php
/** Services — "cards": icon cards grid; titles link to /services/{slug}
 *  when the manifest declares a services/{service} page (full sites). */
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
    <div class="t-cards">
      <?php foreach ($items as $i => $it):
        $title = trim((string) ($it['title'] ?? ''));
        if ($title === '') continue;
        $price = trim((string) ($it['price'] ?? ''));
        $inner = '<span class="t-card-ico">' . H::icon($it['icon'] ?? 'check') . '</span>'
            . '<h3 class="t-card-t"' . H::bind("services.items.{$i}.title") . '>' . H::h($title) . '</h3>'
            . ($price !== '' ? '<p class="t-price"' . H::bind("services.items.{$i}.price") . '>' . H::h($price) . '</p>' : '')
            . '<p class="t-card-x"' . H::bind("services.items.{$i}.text") . '>' . H::h($it['text'] ?? '') . '</p>';
        if ($detail):
            $href = $url('services/' . H::slugify($title)); ?>
            <a class="t-card t-card--link" href="<?= esc($href) ?>"><?= $inner ?><span class="t-card-more">Learn more →</span></a>
        <?php else: ?>
            <div class="t-card"><?= $inner ?></div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
