<?php
/**
 * Hero — "urgent" variant (Comfort Pro): bold headline, 24/7 energy,
 * phone-first CTA, optional kicker pill and full-bleed photo backdrop.
 * Context: $S (see App\Templates\Section).
 */
use App\Templates\Section as H;

$d    = $S['data'];
$img  = trim((string) ($d['image'] ?? ''));
$tag  = trim((string) ($d['kicker'] ?? ($S['c']['brand']['tagline'] ?? '')));
$city = trim((string) ($S['c']['brand']['city'] ?? ''));
$bg   = $img !== '' ? ' style="--hero-img:url(' . esc($img, 'attr') . ')"' : '';
$alt  = trim((string) ($d['image_alt'] ?? ''));
$aria = $img !== '' && $alt !== '' ? ' role="img" aria-label="' . esc($alt) . '"' : '';
?>
<section class="t-hero t-hero--urgent<?= $img !== '' ? ' t-hero--img' : '' ?>"<?= $bg . $aria ?>>
  <div class="t-wrap t-hero-in">
    <?php if ($tag !== ''): ?>
      <span class="t-pill"<?= H::bind('hero.kicker') ?>><?= H::h($tag) ?></span>
    <?php endif; ?>
    <h1 class="t-hero-h"<?= H::bind('hero.headline') ?>><?= H::v($d, 'headline') ?></h1>
    <?php if (($v = trim((string) ($d['subheadline'] ?? ''))) !== ''): ?>
      <p class="t-hero-sub"<?= H::bind('hero.subheadline') ?>><?= H::h($v) ?></p>
    <?php endif; ?>
    <div class="t-hero-ctas">
      <?= H::link($d['primary_cta'] ?? null, 'hero.primary_cta', 't-btn t-btn--primary t-btn--lg') ?>
      <?= H::link($d['secondary_cta'] ?? null, 'hero.secondary_cta', 't-btn t-btn--ghost t-btn--lg') ?>
      <?php $phone = $S['c']['brand']['phone'] ?? '';
      if ($phone !== ''): ?>
        <?= H::tel($phone, 't-btn t-btn--call t-btn--lg') ?>
      <?php endif; ?>
    </div>
    <?php if ($city !== ''): ?>
      <p class="t-hero-city"<?= H::bind('brand.city') ?>>Serving <?= H::h($city) ?></p>
    <?php endif; ?>
  </div>
</section>
