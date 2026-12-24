<?php
/** CTA — "elegant": quiet centered prompt for refined themes. */
use App\Templates\Section as H;

$d = $S['data'];
?>
<section class="t-sec t-cta-el">
  <div class="t-wrap t-center">
    <?php if (($v = trim((string) ($d['heading'] ?? ''))) !== ''): ?>
      <h2 class="t-sec-h t-serif"<?= H::bind('cta.heading') ?>><?= H::h($v) ?></h2>
    <?php endif; ?>
    <?php if (($v = trim((string) ($d['subheading'] ?? ''))) !== ''): ?>
      <p class="t-sec-sub"<?= H::bind('cta.subheading') ?>><?= H::h($v) ?></p>
    <?php endif; ?>
    <div class="t-hero-ctas t-center-x">
      <?= H::link($d['primary_cta'] ?? null, 'cta.primary_cta', 't-btn t-btn--primary t-btn--lg') ?>
      <?= H::link($d['secondary_cta'] ?? null, 'cta.secondary_cta', 't-btn t-btn--line t-btn--lg') ?>
    </div>
  </div>
</section>
