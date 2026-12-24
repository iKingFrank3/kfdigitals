<?php
/** Services — "detail": single-service page body for /services/{slug}.
 *  Resolves the service from $S['params']['service']. */
use App\Templates\Section as H;

$d      = $S['data'];
$items  = is_array($d['items'] ?? null) ? $d['items'] : [];
$param  = (string) ($S['params']['service'] ?? '');
$match  = null;
foreach ($items as $it) {
    if (H::slugify((string) ($it['title'] ?? '')) === $param) {
        $match = $it;
        break;
    }
}
$url = $S['url'];
?>
<section class="t-sec">
  <div class="t-wrap t-narrow">
    <?php if ($match === null): ?>
      <p class="t-mute">That service isn't listed. <a href="<?= esc($url('services')) ?>">See all services →</a></p>
    <?php else: ?>
      <span class="t-card-ico t-detail-ico"><?= H::icon($match['icon'] ?? 'check') ?></span>
      <?php /* The banner carries this page's H1 (service name) — no duplicate heading here. */ ?>
      <?php if (($p = trim((string) ($match['price'] ?? ''))) !== ''): ?>
        <p class="t-price t-price--lg"<?= H::bind('services.items.price') ?>><?= H::h($p) ?></p>
      <?php endif; ?>
      <div class="t-prose"><?= H::paras($match['text'] ?? '') ?></div>
      <div class="t-hero-ctas">
        <a class="t-btn t-btn--primary" href="<?= esc($url('contact')) ?>">Get a quote</a>
        <a class="t-btn t-btn--line" href="<?= esc($url('services')) ?>">All services</a>
      </div>
    <?php endif; ?>
  </div>
</section>
