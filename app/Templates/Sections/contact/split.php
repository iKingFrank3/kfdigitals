<?php
/** Contact — "split": info column + quote form.
 *  The form shows fake-success UX client-side; on published sites
 *  SiteController's capture script mirrors submissions to the lead inbox. */
use App\Templates\Section as H;

$d     = $S['data'];
$brand = $S['c']['brand'] ?? [];
$info  = array_filter([
    'phone'   => $brand['phone'] ?? '',
    'email'   => $brand['email'] ?? '',
    'address' => (static function () use ($brand): string {
        $addr = trim($brand['address'] ?? '');
        $city = trim($brand['city'] ?? '');
        // Empty address → just the city. Otherwise don't duplicate the
        // city when the address already contains it.
        if ($addr === '' || $city === '' || stripos($addr, $city) !== false) {
            return $addr !== '' ? $addr : $city;
        }
        return trim($addr . ', ' . $city);
    })(),
    'hours'   => $brand['hours'] ?? '',
]);
$formH = trim((string) ($d['form_heading'] ?? '')) ?: 'Request a free quote';
// Instagram DM: only a real handle makes a button — letters, digits,
// dots and underscores per IG rules; anything else is dropped entirely.
$ig = trim((string) ($d['instagram'] ?? ''));
$ig = preg_match('/^[a-zA-Z0-9._]{1,30}$/', ltrim($ig, '@')) ? ltrim($ig, '@') : '';
?>
<section class="t-sec t-alt" id="contact">
  <div class="t-wrap t-contact">
    <div class="t-contact-info">
      <?php if (($v = trim((string) ($d['heading'] ?? ''))) !== ''): ?>
        <h2 class="t-sec-h"<?= H::bind('contact.heading') ?>><?= H::h($v) ?></h2>
      <?php endif; ?>
      <ul class="t-contact-list">
        <?php if (!empty($info['phone'])): ?><li><span class="t-ci">📞</span> <?= H::tel($info['phone'], 't-contact-v') ?></li><?php endif; ?>
        <?php if (!empty($info['email'])): ?><li><span class="t-ci">✉️</span> <?= H::mailto($info['email'], 't-contact-v') ?></li><?php endif; ?>
        <?php if (!empty($info['address'])): ?><li><span class="t-ci">📍</span> <span class="t-contact-v"<?= H::bind('brand.address') ?>><?= H::h($info['address']) ?></span></li><?php endif; ?>
        <?php if (!empty($info['hours'])): ?><li><span class="t-ci">🕐</span> <span class="t-contact-v"<?= H::bind('brand.hours') ?>><?= H::h($info['hours']) ?></span></li><?php endif; ?>
      </ul>
      <?php if ($ig !== ''): ?>
        <p style="margin-top:12px">
          <a class="t-btn t-btn--ghost" href="https://instagram.com/<?= esc($ig, 'attr') ?>" target="_blank" rel="noopener"<?= H::bind('contact.instagram') ?>>📸 DM on Instagram</a>
        </p>
      <?php endif; ?>
      <?php if (! empty($S['features']['booking'])): ?>
        <div class="t-book">
          <div class="t-book-t">Book an appointment</div>
          <p class="t-book-sub">Pick a service and time — we'll confirm your booking.</p>
          <button type="button" class="t-btn t-btn--primary" data-t-book>Book now</button>
        </div>
      <?php endif; ?>
      <?php
      // Storefront map — only when the customer said customers visit them
      // AND gave an address. Google's plain embed needs no API key.
      $mapAddr = trim((string) ($info['address'] ?? ''));
      if (($brand['storefront'] ?? '') === 'yes' && $mapAddr !== ''):
      ?>
        <div class="t-map">
          <iframe src="https://www.google.com/maps?q=<?= esc(rawurlencode($mapAddr), 'attr') ?>&output=embed"
                  title="Map to <?= esc(trim((string) ($brand['name'] ?? 'our location')), 'attr') ?>"
                  loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
        </div>
      <?php endif; ?>
    </div>
    <form class="t-form" data-t-quote>
      <h3 class="t-form-h"<?= H::bind('contact.form_heading') ?>><?= H::h($formH) ?></h3>
      <input name="name" placeholder="Your name" required>
      <input name="email" type="email" placeholder="Email" required>
      <input name="phone" type="tel" placeholder="Phone">
      <textarea name="message" rows="4" placeholder="How can we help?"></textarea>
      <button class="t-btn t-btn--primary t-btn--lg" type="submit">Send request</button>
      <p class="t-form-done" hidden>Thanks — we'll be in touch shortly.</p>
    </form>
  </div>
</section>
<!-- Submit fake-success is delegated in the renderer's site script so it
     survives the builder's postMessage swaps; SiteController mirrors
     submissions to the lead inbox on live sites. -->
