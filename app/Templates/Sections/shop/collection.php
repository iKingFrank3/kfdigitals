<?php
/** Shop — "collection": editorial product cards (image, name+price row).
 *  Gated by $S['features']['shop']. Owner-typed schema items win, then
 *  runtime products params, then labelled examples on the demo frame. */
use App\Templates\Section as H;

if (empty($S['features']['shop'])) {
    return;
}
$d        = $S['data'];
$items    = is_array($d['items'] ?? null) ? $d['items'] : [];
$products = array_map(static function ($i) {
    return [
        'name'  => (string) ($i['title'] ?? ''),
        'price' => $i['price'] ?? null,
        'image' => (string) ($i['image'] ?? ''),
    ];
}, array_values(array_filter($items, static fn ($i) => is_array($i) && trim((string) ($i['title'] ?? '')) !== '')));
if ($products === []) {
    $products = is_array($S['params']['products'] ?? null) ? $S['params']['products'] : [];
}
if ($products === [] && ! empty($S['demo'])) {
    $products = array_map(static function ($p) {
        $p['name'] = 'Example: ' . ($p['name'] ?? 'Product');
        return $p;
    }, \App\Templates\Manifest::exampleProducts($S['manifest']['slug'] ?? ''));
}
if ($products === []) {
    return;
}
?>
<section class="t-sec" id="shop">
  <div class="t-wrap">
    <?php if (($v = trim((string) ($d['heading'] ?? ''))) !== ''): ?>
      <h2 class="t-sec-h"<?= H::bind('shop.heading') ?>><?= H::h($v) ?></h2>
    <?php endif; ?>
    <div class="t-cards">
      <?php foreach ($products as $p): ?>
      <article class="t-card t-product t-product--collection">
        <?php $img = is_array($p['images'] ?? null) ? ($p['images'][0] ?? '') : ($p['image'] ?? '');
        if (trim((string) $img) !== ''): ?>
          <?= H::img((string) $img, (string) ($p['name'] ?? ''), 't-post-img') ?>
        <?php endif; ?>
        <div class="t-collect-row">
          <h3 class="t-card-t"><?= H::h($p['name'] ?? '') ?></h3>
          <?php $price = $p['price'] ?? null;
          if ($price !== null && $price !== ''): ?>
            <div class="t-price"><?= H::h(is_numeric($price) ? '$' . number_format((float) $price, 2) : (string) $price) ?></div>
          <?php endif; ?>
        </div>
        <?php if (($desc = trim((string) ($p['description'] ?? ''))) !== ''): ?>
          <p class="t-card-x"><?= H::h($desc) ?></p>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
