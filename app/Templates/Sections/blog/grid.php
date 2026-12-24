<?php
/** Blog — "grid": post cards. Gated by $S['features']['blog'].
 *  Preview shows manifest examples ('Example:'-prefixed); live pulls the
 *  owner's posts — an empty blog renders nothing on live. */
use App\Templates\Section as H;

if (empty($S['features']['blog'])) {
    return;
}
$d     = $S['data'];
$posts = is_array($S['params']['posts'] ?? null) ? $S['params']['posts'] : [];
if ($posts === [] && ! empty($S['demo'])) {
    // Preview mock: manifest preset examples, labelled.
    $posts = array_map(static function ($p) {
        $p['title'] = 'Example: ' . ($p['title'] ?? 'Post');
        return $p;
    }, \App\Templates\Manifest::examplePosts($S['manifest']['slug'] ?? ''));
}
if ($posts === []) {
    return;
}
?>
<section class="t-sec" id="blog">
  <div class="t-wrap">
    <?php if (($v = trim((string) ($d['heading'] ?? ''))) !== ''): ?>
      <h2 class="t-sec-h"<?= H::bind('blog.heading') ?>><?= H::h($v) ?></h2>
    <?php endif; ?>
    <div class="t-cards">
      <?php foreach ($posts as $p): ?>
      <article class="t-card t-post">
        <?php if (($img = trim((string) ($p['featured_image'] ?? ''))) !== ''): ?>
          <?= H::img($img, (string) ($p['title'] ?? ''), 't-post-img') ?>
        <?php endif; ?>
        <h3 class="t-card-t"><?= H::h($p['title'] ?? '') ?></h3>
        <p class="t-card-x"><?= H::h($p['excerpt'] ?? '') ?></p>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
