<?php
/** Hero — "refined" variant (Climate Luxe): split layout, editorial type,
 *  generous whitespace, side image. */
use App\Templates\Section as H;

$d   = $S['data'];
$img = trim((string) ($d['image'] ?? ''));
$tag = trim((string) ($d['kicker'] ?? ($S['c']['brand']['tagline'] ?? '')));
$city = trim((string) ($S['c']['brand']['city'] ?? ''));
?>
<section class="t-hero t-hero--refined">
  <div class="t-wrap t-hero-split">
    <div class="t-hero-copy">
      <?php if ($tag !== ''): ?>
        <span class="t-kicker"<?= H::bind('hero.kicker') ?>><?= H::h($tag) ?></span>
      <?php endif; ?>
      <h1 class="t-hero-h"<?= H::bind('hero.headline') ?>><?= H::v($d, 'headline') ?></h1>
      <?php if (($v = trim((string) ($d['subheadline'] ?? ''))) !== ''): ?>
        <p class="t-hero-sub"<?= H::bind('hero.subheadline') ?>><?= H::h($v) ?></p>
      <?php endif; ?>
      <div class="t-hero-ctas">
        <?= H::link($d['primary_cta'] ?? null, 'hero.primary_cta', 't-btn t-btn--primary') ?>
        <?= H::link($d['secondary_cta'] ?? null, 'hero.secondary_cta', 't-btn t-btn--line') ?>
      </div>
      <?php if ($city !== ''): ?>
        <p class="t-hero-city"<?= H::bind('brand.city') ?>>Serving <?= H::h($city) ?></p>
      <?php endif; ?>
    </div>
    <?php if ($img !== ''): ?>
      <div class="t-hero-media"><?= H::img($img, trim((string) ($d['image_alt'] ?? '')) !== '' ? (string) $d['image_alt'] : (string) ($d['headline'] ?? ''), 't-hero-photo', 'hero.image') ?></div>
    <?php endif; ?>
  </div>
</section>
