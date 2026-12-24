<?php
/** Shop — "grid": product cards. Gated by $S['features']['shop'].
 *  Preview shows manifest examples ('Example:'-prefixed); live pulls the
 *  owner's products — an empty shop renders nothing on live. */
use App\Templates\Section as H;

if (empty($S['features']['shop'])) {
    return;
}
$d        = $S['data'];
// Owner-typed inventory (schema items: title/price/image) wins, then any
// runtime products param, then labelled examples on the demo frame.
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
      <article class="t-card t-product">
        <?php $img = is_array($p['images'] ?? null) ? ($p['images'][0] ?? '') : ($p['image'] ?? '');
        if (trim((string) $img) !== ''): ?>
          <?= H::img((string) $img, (string) ($p['name'] ?? ''), 't-post-img') ?>
        <?php endif; ?>
        <h3 class="t-card-t"><?= H::h($p['name'] ?? '') ?></h3>
        <p class="t-card-x"><?= H::h($p['description'] ?? '') ?></p>
        <?php $price = $p['price'] ?? null;
        if ($price !== null && $price !== ''): ?>
          <div class="t-price"><?= H::h(is_numeric($price) ? '$' . number_format((float) $price, 2) : (string) $price) ?></div>
        <?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
