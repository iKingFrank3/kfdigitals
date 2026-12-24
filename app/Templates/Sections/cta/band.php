<?php
/** CTA — "band": full-width primary-color call-to-action (Comfort Pro). */
use App\Templates\Section as H;

$d = $S['data'];
?>
<section class="t-cta">
  <div class="t-wrap t-cta-in">
    <div>
      <?php if (($v = trim((string) ($d['heading'] ?? ''))) !== ''): ?>
        <h2 class="t-cta-h"<?= H::bind('cta.heading') ?>><?= H::h($v) ?></h2>
      <?php endif; ?>
      <?php if (($v = trim((string) ($d['subheading'] ?? ''))) !== ''): ?>
        <p class="t-cta-sub"<?= H::bind('cta.subheading') ?>><?= H::h($v) ?></p>
      <?php endif; ?>
    </div>
    <div class="t-cta-btns">
      <?= H::link($d['primary_cta'] ?? null, 'cta.primary_cta', 't-btn t-btn--on-primary t-btn--lg') ?>
      <?= H::link($d['secondary_cta'] ?? null, 'cta.secondary_cta', 't-btn t-btn--ghost-light t-btn--lg') ?>
      <?php if (($phone = trim((string) ($S['c']['brand']['phone'] ?? ''))) !== ''): ?>
        <?= H::tel($phone, 't-btn t-btn--on-primary t-btn--lg') ?>
      <?php endif; ?>
    </div>
  </div>
</section>
