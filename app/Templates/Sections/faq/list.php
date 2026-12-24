<?php
/** FAQ — "list": native <details> accordions (accessible, no JS). */
use App\Templates\Section as H;

$d     = $S['data'];
$items = is_array($d['items'] ?? null) ? $d['items'] : [];
?>
<section class="t-sec">
  <div class="t-wrap t-narrow">
    <?php if (($v = trim((string) ($d['heading'] ?? ''))) !== ''): ?>
      <h2 class="t-sec-h"<?= H::bind('faq.heading') ?>><?= H::h($v) ?></h2>
    <?php endif; ?>
    <div class="t-faqs">
      <?php foreach ($items as $i => $it):
        $q = trim((string) ($it['q'] ?? ''));
        if ($q === '') continue; ?>
      <details class="t-faq">
        <summary<?= H::bind("faq.items.{$i}.q") ?>><?= H::h($q) ?></summary>
        <div class="t-faq-a"<?= H::bind("faq.items.{$i}.a") ?>><?= H::paras($it['a'] ?? '') ?></div>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
