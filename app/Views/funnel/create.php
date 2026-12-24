<?php
/**
 * Guided builder for manifest (new-engine) templates.
 * Left: schema-driven steps; right: live preview iframe that re-renders
 * in place via postMessage (server: /create/{code}/render).
 *
 * Vars: $draft, $tpl, $manifest, $steps, $plans, $services, $baseUrl
 */
$code      = $draft['code'];
$content   = $draft['content'] ?? [];
$plan      = $draft['plan'] ?? 'starter';
$cycle     = $draft['billing_cycle'] ?? 'monthly';
$selSvcs   = (array) ($draft['services'] ?? []);
$palettes  = $manifest['palettes'] ?? [];
$palette   = $content['brand']['palette'] ?? array_key_first($palettes);
$addressT  = ['starter' => 'path', 'business' => 'subdomain', 'pro' => 'domain'];
$tplType   = ($tpl['template_type'] ?? '') === 'full-site' ? 'full' : 'landing';
$csrfToken = csrf_token();
$csrfHash  = csrf_hash();

/** Schema field inputs — shared with the portal site editor. */
$field = static fn (string $path, array $def, $value = ''): string =>
    \App\Services\FieldRenderer::render($path, $def, $value);

$get = static fn (string $path) => \App\Templates\Schema::get($content, $path, '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Build your site — <?= esc($tpl['name'] ?? '') ?></title>
<style>
/* guided builder chrome (kept out of funnel.css — engine-specific) */
.cb-shell{display:grid;grid-template-columns:440px 1fr;height:100vh;overflow:hidden;font-family:Inter,system-ui,sans-serif}
.cb-left{display:flex;flex-direction:column;background:#fff;border-right:1px solid #e5e7eb;min-height:0}
.cb-head{padding:14px 20px;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center}
.cb-head b{font-size:15px}.cb-head span{font-size:12px;color:#6b7280}
.cb-home{font-size:12px;color:#6366f1;text-decoration:none;font-weight:600;margin-right:10px;white-space:nowrap}
.cb-home:hover{text-decoration:underline}
.cb-exit{position:fixed;inset:0;background:rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;z-index:99}
.cb-exit[hidden]{display:none}
.cb-exit-card{background:#fff;border-radius:12px;padding:24px;max-width:340px;width:calc(100% - 40px);text-align:center;box-shadow:0 20px 50px rgba(0,0,0,.3)}
.cb-exit-card b{font-size:17px;display:block;margin-bottom:6px}
.cb-exit-card p{font-size:13px;color:#6b7280;margin:0 0 16px}
.cb-exit-card .cb-btn{display:block;width:100%;margin-bottom:8px}
.cb-exit-leave{background:none;border:0;color:#6b7280;font-size:12px;cursor:pointer;text-decoration:underline;padding:4px}
.cb-progress{height:4px;background:#f3f4f6}.cb-progress i{display:block;height:100%;background:#6366f1;transition:width .3s}
.cb-body{flex:1;overflow-y:auto;padding:22px;min-height:0}
.cb-step{display:none}.cb-step.on{display:block}
.cb-step h2{font-size:20px;margin:0 0 4px}.cb-step .sub{color:#6b7280;font-size:14px;margin:0 0 18px}
.cb-field{margin-bottom:14px}.cb-label{display:block;font-size:13px;font-weight:600;margin-bottom:5px}
.cb-input{width:100%;max-width:340px;box-sizing:border-box;padding:9px 12px;border:1px solid #d1d5db;border-radius:8px;font:inherit;font-size:14px}
.cb-input:focus{outline:none;border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.12)}
.cb-help{font-size:12px;color:#9ca3af;margin:4px 0 0}
.cb-img{display:flex;gap:10px;align-items:center}
.cb-uprights{font-size:10px;color:#6b7280;line-height:1.4;margin-top:4px;max-width:340px}
.cb-thumb{width:56px;height:56px;border-radius:8px;background:#f3f4f6 center/cover;border:1px solid #e5e7eb;flex:none}
.cb-items>.cb-item{border:1px solid #e5e7eb;border-radius:10px;padding:12px;margin-bottom:10px;background:#fafafa}
.cb-rm{font-size:12px;color:#dc2626;background:none;border:0;cursor:pointer;padding:4px 0}
.cb-btn{display:inline-block;padding:9px 16px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;border:0}
.cb-btn--pri{background:#6366f1;color:#fff}.cb-btn--ghost{background:#f3f4f6;color:#374151}
.cb-link{display:grid;grid-template-columns:1fr 1.6fr;gap:8px}
.cb-foot{padding:14px 20px;border-top:1px solid #e5e7eb;display:flex;justify-content:space-between;gap:10px}
.cb-right{position:relative;background:#0f172a;display:flex;flex-direction:column;min-height:0}
.cb-right iframe{width:100%;flex:1;min-height:0;border:0;background:#fff}
.cb-pages{flex:none;background:#0f172a;padding:6px 8px;display:flex;gap:2px;z-index:5;justify-content:center;border-bottom:1px solid #1e293b}
.cb-pages button{background:none;border:0;color:#cbd5e1;font-size:12px;padding:4px 10px;border-radius:99px;cursor:pointer}
.cb-pages button.on{background:#6366f1;color:#fff}
.cb-pals{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:18px}
.cb-pal{border:2px solid #e5e7eb;border-radius:10px;padding:10px;cursor:pointer;display:flex;gap:8px;align-items:center}
.cb-pal.on{border-color:#6366f1}
.cb-pal .sw{display:flex;gap:4px}
.cb-pal .sw i{width:20px;height:20px;border-radius:6px;display:block}
.cb-pal span{font-size:13px;font-weight:600}
.cb-plans{display:grid;gap:10px;margin-bottom:16px}
.cb-plan{border:2px solid #e5e7eb;border-radius:12px;padding:14px;cursor:pointer}
.cb-plan.on{border-color:#6366f1;background:#eef2ff}
.cb-plan .t{display:flex;justify-content:space-between;font-weight:700}
.cb-plan .f{font-size:12px;color:#6b7280;margin-top:6px;line-height:1.7}
.cb-cycle{display:flex;background:#f3f4f6;border-radius:8px;padding:3px;margin-bottom:14px;width:fit-content}
.cb-cycle button{border:0;background:none;padding:6px 14px;font-size:13px;font-weight:600;border-radius:6px;cursor:pointer}
.cb-cycle button.on{background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.12)}
.cb-svc{display:flex;gap:10px;border:1px solid #e5e7eb;border-radius:10px;padding:12px;margin-bottom:8px;cursor:pointer;align-items:flex-start}
.cb-svc input{margin-top:3px}
.cb-svc .p{margin-left:auto;font-weight:700;white-space:nowrap}
.cb-svc small{color:#6b7280;display:block}
.cb-addr{display:flex;align-items:center;gap:8px;margin:14px 0}
.cb-addr .pre{font-size:13px;color:#6b7280;white-space:nowrap}
.cb-addr .suf{font-size:13px;color:#6b7280;white-space:nowrap;margin-left:-4px}
.cb-amode{display:flex;background:#f3f4f6;border-radius:8px;padding:3px;margin-bottom:8px;width:fit-content}
.cb-amode[hidden]{display:none}
.cb-amode button{border:0;background:none;padding:6px 12px;font-size:12px;font-weight:600;border-radius:6px;cursor:pointer}
.cb-amode button.on{background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.12)}
.cb-addrstat{font-size:12px;margin:6px 0 0}
.cb-addrstat.ok{color:#059669}.cb-addrstat.bad{color:#dc2626}
.cb-quote{background:#f8fafc;border:1px solid #e5e7eb;border-radius:10px;padding:12px;font-size:13px;margin:14px 0;line-height:1.8}
.cb-quote b{font-size:16px}
.cb-saveok{display:none;color:#059669;font-size:13px;margin-top:8px}
.cb-count{float:right;font-size:11px;font-weight:400;color:#9ca3af}
.cb-count--ok{color:#059669}
.cb-err{color:#dc2626;font-size:13px;margin-top:8px;display:none}
@media(max-width:900px){.cb-shell{grid-template-columns:1fr;grid-template-rows:1fr auto}.cb-right{display:none}}
</style>
</head>
<body>
<div class="cb-shell">
  <div class="cb-left">
    <div class="cb-head"><div><a href="/" class="cb-home" id="cbHome">← Home</a><b><?= esc($tpl['name'] ?? 'Your site') ?></b></div><span id="cbStatus">Draft</span></div>
    <div class="cb-progress"><i id="cbBar" style="width:8%"></i></div>
    <div class="cb-body" id="cbBody">
      <?php foreach ($steps as $si => $st): ?>
      <section class="cb-step<?= $si === 0 ? ' on' : '' ?>" data-step="<?= $si ?>" data-key="<?= esc($st['key']) ?>" data-target="<?= esc(json_encode($st['target'] ?? ['kind' => 'top']), 'attr') ?>">
        <h2><?= esc($st['title']) ?></h2>
        <p class="sub"><?= esc($st['sub']) ?></p>

        <?php if ($st['kind'] === 'basics'): ?>
          <?= $field('brand.name', ['type'=>'text','label'=>'Business name *','max'=>60], $get('brand.name')) ?>
          <p class="cb-err" id="cbBasicsErr"></p>
          <?= $field('brand.city', ['type'=>'text','label'=>'City & service area','max'=>80], $get('brand.city')) ?>

        <?php elseif ($st['kind'] === 'look'): ?>
          <div class="cb-pals">
            <?php foreach ($palettes as $pKey => $p): ?>
            <div class="cb-pal<?= $pKey === $palette ? ' on' : '' ?>" data-pal="<?= esc($pKey) ?>">
              <div class="sw">
                <i style="background:<?= esc($p['bg']) ?>;border:1px solid #e5e7eb"></i>
                <i style="background:<?= esc($p['primary']) ?>"></i>
                <i style="background:<?= esc($p['accent']) ?>"></i>
              </div>
              <span><?= esc($p['label'] ?? $pKey) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
          <?= $field('brand.logo', ['type'=>'image','label'=>'Your logo','max'=>500], $get('brand.logo')) ?>

        <?php elseif ($st['kind'] === 'section' && !empty($st['fields'])): ?>
          <?php foreach ($st['fields'] as $f): ?>
            <?= $field($f['path'], $f['def'], $get($f['path'])) ?>
          <?php endforeach; ?>

        <?php elseif ($st['kind'] === 'contact'): ?>
          <?php foreach (($st['fields'] ?? []) as $f): ?>
            <?= $field($f['path'], $f['def'], $get($f['path'])) ?>
          <?php endforeach; ?>

        <?php elseif ($st['kind'] === 'seo'): ?>
          <div class="cb-field">
            <button type="button" class="cb-btn cb-btn--ghost" id="cbSeoSuggest">&#10024; Fill in suggestions</button>
            <p class="cb-help" id="cbSeoNote">Built from your business name, services and city — edit anything after.</p>
          </div>
          <?= $field('seo.title',       \App\Templates\Schema::SECTIONS['seo']['fields']['title'],       $get('seo.title')) ?>
          <?= $field('seo.description', \App\Templates\Schema::SECTIONS['seo']['fields']['description'], $get('seo.description')) ?>
          <p class="cb-help" style="margin-top:6px">This is what shows in Google results. It doesn't change how your site looks — and honest beats clever: say what you do and where.</p>

        <?php elseif ($st['kind'] === 'save'): ?>
          <?php $staffDraft = ! empty($draft['created_by_staff_id']); ?>
          <div class="cb-field">
            <label class="cb-label" for="cbEmail"><?= $staffDraft ? "Prospect's email" : 'Your email' ?></label>
            <input type="email" id="cbEmail" class="cb-input" placeholder="you@business.com" value="<?= esc((string) ($draft['email'] ?? '')) ?>">
            <p class="cb-help"><?= $staffDraft
                ? 'Staff build — the prospect will NOT be emailed; share the preview link below.'
                : 'We email you a link back to this draft — nothing else without consent.' ?></p>
          </div>
          <?php if (! $staffDraft): ?>
          <label style="font-size:13px;display:flex;gap:8px;align-items:flex-start;margin-bottom:10px">
            <input type="checkbox" id="cbTerms" style="margin-top:3px" required>
            <span><?= \App\Compliance\Services\Clickwrap::label('save') ?></span>
          </label>
          <?php endif; ?>
          <label style="font-size:13px;display:flex;gap:8px;align-items:flex-start">
            <input type="checkbox" id="cbConsent" style="margin-top:3px">
            <span>Send me occasional tips & offers (optional)</span>
          </label>
          <p class="cb-saveok" id="cbSaveOk"><?= $staffDraft
              ? 'Saved — preview link is live for 30 days.'
              : 'Saved — check your inbox for the resume link.' ?></p>
          <p class="cb-err" id="cbSaveErr"></p>
          <div style="position:absolute;left:-9999px" aria-hidden="true">
            <label>Leave this field empty<input type="text" name="honeypot" tabindex="-1" autocomplete="off" value=""></label>
          </div>
          <div class="cb-field" style="margin-top:14px">
            <label class="cb-label" for="cbPvLink">Share a live preview</label>
            <div style="display:flex;gap:8px;align-items:center;max-width:340px">
              <input id="cbPvLink" class="cb-input" readonly value="<?= esc($baseUrl . '/create/' . $code . '/preview') ?>" style="flex:1;font-size:12px">
              <button type="button" class="cb-btn cb-btn--ghost" id="cbPvCopy" style="white-space:nowrap">Copy</button>
            </div>
            <p class="cb-help">Read-only link — send it to anyone who should see the site.</p>
          </div>

        <?php elseif ($st['kind'] === 'launch'): ?>
          <div class="cb-cycle" id="cbCycle">
            <button data-cy="monthly" class="<?= $cycle === 'monthly' ? 'on' : '' ?>">Monthly</button>
            <button data-cy="yearly" class="<?= $cycle === 'yearly' ? 'on' : '' ?>">Yearly <small style="color:#059669">2 mo free</small></button>
          </div>
          <div class="cb-plans">
            <?php foreach ($plans as $pSlug => $p): ?>
            <div class="cb-plan<?= $pSlug === $plan ? ' on' : '' ?>" data-plan="<?= esc($pSlug) ?>" data-addr="<?= esc($p['address_type'] ?? 'path') ?>">
              <div class="t"><span><?= esc($p['name']) ?></span>
                <span class="cb-pp" data-m="<?= esc(\App\Services\PricingService::dollars((int)$p['price_cents']) . '/mo') ?>"
                      data-y="<?= esc(\App\Services\PricingService::dollars((int)($p['yearly_price_cents'] ?? 0)) . '/yr') ?>"></span></div>
              <div class="f"><?= esc($p['description'] ?? '') ?></div>
            </div>
            <?php endforeach; ?>
          </div>

          <label class="cb-label">Your web address</label>
          <div class="cb-amode" id="cbAMode" hidden>
            <button type="button" data-am="sub" class="on">yourname.kfdigitals.com</button>
            <button type="button" data-am="domain">I have my own domain</button>
          </div>
          <div class="cb-addr">
            <span class="pre" id="cbAddrPre"></span>
            <input class="cb-input" id="cbAddr" placeholder="yourbusiness" value="<?= esc((string) ($draft['web_address'] ?? '')) ?>">
            <span class="suf" id="cbAddrSuf"></span>
          </div>
          <p class="cb-help" id="cbAddrHint"></p>
          <p class="cb-addrstat" id="cbAddrStat"></p>
          <p class="cb-err" id="cbAddrErr"></p>

          <?php if ($services): ?>
          <label class="cb-label">Done-for-you help (one-time)</label>
          <?php foreach ($services as $s):
            $sLand = (int) ($s['price_cents_landing'] ?? 0);
            $sFull = (int) ($s['price_cents_full'] ?? 0);
            $sTier = $sLand !== $sFull && $sLand > 0 && $sFull > 0;
          ?>
          <label class="cb-svc">
            <input type="checkbox" class="cb-svcck" value="<?= esc($s['slug']) ?>"<?= in_array($s['slug'], $selSvcs, true) ? ' checked' : '' ?>>
            <span><b><?= esc($s['name']) ?></b><small><?= esc($s['description'] ?? '') ?><?php if ($sTier): ?> <em>— landing <?= esc(\App\Services\PricingService::dollars($sLand)) ?>, full site <?= esc(\App\Services\PricingService::dollars($sFull)) ?></em><?php endif; ?></small></span>
            <span class="p" data-slug="<?= esc($s['slug']) ?>" data-price="<?= esc(\App\Services\PricingService::dollars((int) $s['price_cents'])) ?>"><?= esc(\App\Services\PricingService::dollars((int) $s['price_cents'])) ?></span>
          </label>
          <?php endforeach; ?>
          <?php endif; ?>

          <div class="cb-quote" id="cbQuote">Pick a plan to see your total…</div>
          <p class="cb-err" id="cbLaunchErr"></p>
        <?php endif; ?>
      </section>
      <?php endforeach; ?>
    </div>
    <div class="cb-foot">
      <button class="cb-btn cb-btn--ghost" id="cbBack">← Back</button>
      <button class="cb-btn cb-btn--pri" id="cbNext">Continue →</button>
    </div>
  </div>
  <div class="cb-right">
    <div class="cb-pages" id="cbPages"></div>
    <iframe id="cbFrame" src="/create/<?= esc($code) ?>/preview-content?builder=1" title="Preview"></iframe>
  </div>
</div>

<!-- Leaving-the-builder prompt -->
<div id="cbExit" class="cb-exit" hidden>
  <div class="cb-exit-card">
    <b>Don't lose your website</b>
    <p>Your draft is autosaved — but you haven't finished yet. Leaving now loses your spot.</p>
    <button type="button" class="cb-btn" id="cbExitStay">Keep building</button>
    <button type="button" class="cb-btn cb-btn--ghost" id="cbExitSave">Save my progress</button>
    <button type="button" class="cb-exit-leave" id="cbExitLeave">Leave anyway</button>
  </div>
</div>
<script>
(function () {
  var CODE    = <?= json_encode($code) ?>;
  var CSRF    = '<?= $csrfHash ?>';
  var CSRF_N  = '<?= $csrfToken ?>';
  function withCsrf(fd) { fd.append(CSRF_N, CSRF); return fd; }
  // Empty content MUST encode as {} — a [] literal makes `content` a JS
  // array, and set() then writes named props that JSON.stringify drops,
  // so every save POSTed "[]" while the UI showed Autosaved.
  var content = <?= json_encode($content === [] ? (object) [] : $content) ?>;
  document.getElementById('cbPvCopy').addEventListener('click', function () {
    var inp = document.getElementById('cbPvLink'), btn = this;
    function done() { var t = btn.textContent; btn.textContent = 'Copied ✓'; setTimeout(function(){ btn.textContent = t; }, 1500); }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(inp.value).then(done, function(){ inp.select(); document.execCommand('copy'); done(); });
    } else { inp.select(); document.execCommand('copy'); done(); }
  });
  var steps   = Array.prototype.slice.call(document.querySelectorAll('.cb-step'));
  var frame   = document.getElementById('cbFrame');
  var i = 0, plan = <?= json_encode($plan) ?>, cycle = <?= json_encode($cycle) ?>, page = '';

  // ---- content helpers ----------------------------------------------------
  function get(path) {
    return path.split('.').reduce(function (o, k) { return o && o[k]; }, content);
  }
  function set(path, val) {
    var ks = path.split('.'), o = content;
    for (var n = 0; n < ks.length - 1; n++) {
      if (o[ks[n]] == null || typeof o[ks[n]] !== 'object') o[ks[n]] = isNaN(+ks[n + 1]) ? {} : [];
      o = o[ks[n]];
    }
    o[ks[ks.length - 1]] = val;
  }

  // ---- preview + autosave --------------------------------------------------
  var saveT = null, status = document.getElementById('cbStatus');
  var saving = false, saveQueued = null;
  function dirty(section) {
    status.textContent = 'Saving…';
    clearTimeout(saveT);
    saveT = setTimeout(function () { save(section); }, 650);
  }
  function save(section) {
    // Serialize: overlapping POSTs can land out of order server-side —
    // queue a resend so the latest content always writes last.
    if (saving) { saveQueued = section; return; }
    saving = true;
    var fd = withCsrf(new FormData());
    fd.append('step', i + 1);
    fd.append('content', JSON.stringify(content));
    fetch('/create/' + CODE + '/step', { method: 'POST', body: fd })
      .then(function (r) {
        if (!r.ok) { status.textContent = 'Save failed (' + r.status + ')'; return null; }
        status.textContent = 'Autosaved';
      })
      .then(function () { return reRender(section); })
      .catch(function () { status.textContent = 'Save failed'; })
      .finally(function () {
        saving = false;
        if (saveQueued !== null) { var s = saveQueued; saveQueued = null; save(s); }
      });
  }
  function reRender(section) {
    var fd = withCsrf(new FormData());
    fd.append('content', JSON.stringify(content));
    fd.append('page', page);
    return fetch('/create/' + CODE + '/render', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.html && frame.contentWindow) {
          frame.contentWindow.postMessage({
            kf: 'render', html: j.html, section: section || '',
            nav: j.nav || '', footer: j.footer || '', style: j.style || '',
          }, location.origin);
        }
      }).catch(function () {});
  }

  // ---- inputs ----------------------------------------------------------------
  document.getElementById('cbBody').addEventListener('input', function (e) {
    // Length counters on ideal-ranged fields (SEO title/description).
    var fld = e.target.closest('.cb-field');
    var cnt = fld && fld.querySelector('.cb-count');
    if (cnt) {
      var len = e.target.value.length;
      cnt.textContent = len;
      cnt.classList.toggle('cb-count--ok', len >= +cnt.getAttribute('data-lo') && len <= +cnt.getAttribute('data-hi'));
    }
    var p = e.target.getAttribute('data-path');
    if (!p) return;
    set(p, e.target.value);
    dirty(stepKey());
  });
  function stepKey() { return steps[i].getAttribute('data-key'); }

  // ---- seo step: honest auto-suggest (fills EMPTY fields only) ------------
  var seoBtn = document.getElementById('cbSeoSuggest');
  if (seoBtn) seoBtn.addEventListener('click', function () {
    var note = document.getElementById('cbSeoNote');
    var biz  = ((get('brand.name') || '') + '').trim();
    var city = ((get('brand.city') || '') + '').trim();
    if (!biz) { note.textContent = 'Add your business name on step 1 first.'; return; }
    var svcs = [];
    ((content.services && content.services.items) || []).forEach(function (it) {
      var t = ((it && it.title) || '').trim();
      if (t) svcs.push(t);
    });
    var first  = svcs[0] || '';
    var titleT = first && city ? first + ' in ' + city + ' \u2014 ' + biz
      : biz + (city ? ' \u2014 ' + city : '');
    var svcList = svcs.slice(0, 3).join(', ');
    var descT = biz + (svcList ? ' \u2014 ' + svcList : '') + (city ? ' in ' + city : '')
      + '. Call or request a quote online.';
    var filled = 0;
    [['seo.title', titleT], ['seo.description', descT]].forEach(function (pair) {
      var inp = document.querySelector('[data-path="' + pair[0] + '"]');
      if (inp && !inp.value.trim()) {
        inp.value = pair[1];
        inp.dispatchEvent(new Event('input', { bubbles: true }));
        filled++;
      }
    });
    note.textContent = filled
      ? 'Filled in \u2014 edit anything you like.'
      : 'Already filled \u2014 edit the fields directly.';
  });

  // ---- uploads ---------------------------------------------------------------
  document.getElementById('cbBody').addEventListener('click', function (e) {
    if (e.target.classList.contains('cb-upload')) {
      // Sibling lookup, not getElementById — cloned repeater rows
      // duplicate the f_* ids, so id lookup can open the wrong input.
      var imgWrap = e.target.closest('.cb-img');
      var fileIn  = imgWrap && imgWrap.querySelector('input[type="file"]');
      if (fileIn) fileIn.click();
    }
    if (e.target.hasAttribute('data-rm')) {
      var itemsEl = e.target.closest('.cb-items');
      e.target.closest('.cb-item').remove();
      reindex(itemsEl);
      dirty(stepKey());
    }
    if (e.target.classList.contains('cb-add')) {
      addItem(e.target.closest('.cb-items'));
    }
    if (e.target.closest('.cb-pal')) { pickPalette(e.target.closest('.cb-pal')); }
    if (e.target.closest('.cb-plan')) { pickPlan(e.target.closest('.cb-plan')); }
  });
  document.getElementById('cbBody').addEventListener('change', function (e) {
    if (e.target.type === 'file' && e.target.files[0]) { uploadFile(e.target); return; }
    if (e.target.tagName === 'SELECT' && e.target.hasAttribute('data-path')) { dirty(stepKey()); }
  });
  function uploadFile(input) {
    var wrap = input.closest('.cb-img'), hidden = wrap.querySelector('input[data-path]');
    var fd = withCsrf(new FormData()); fd.append('image', input.files[0]);
    status.textContent = 'Uploading…';
    fetch('/create/' + CODE + '/upload', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.success) { status.textContent = j.message || 'Upload failed'; return; }
        hidden.value = j.url; set(hidden.getAttribute('data-path'), j.url);
        wrap.querySelector('.cb-thumb').style.backgroundImage = 'url(' + j.url + ')';
        dirty(stepKey());
      }).catch(function () { status.textContent = 'Upload failed'; });
  }

  // ---- repeaters ---------------------------------------------------------------
  function reindex(itemsEl) {
    if (!itemsEl) return;
    var base = itemsEl.getAttribute('data-items');
    Array.prototype.forEach.call(itemsEl.querySelectorAll(':scope > .cb-item'), function (it, n) {
      it.setAttribute('data-i', n);
      it.querySelectorAll('[data-path]').forEach(function (inp) {
        var p = inp.getAttribute('data-path').split('.');
        p[p.length - 2] = n;
        inp.setAttribute('data-path', p.join('.'));
      });
    });
    // rebuild content list in order
    var rows = itemsEl.querySelectorAll(':scope > .cb-item'), arr = [];
    rows.forEach(function (it, n) {
      var obj = {};
      it.querySelectorAll('[data-path]').forEach(function (inp) {
        obj[inp.getAttribute('data-path').split('.').pop()] = inp.value;
      });
      arr.push(obj);
    });
    set(base, arr);
  }
  function addItem(itemsEl) {
    var base = itemsEl.getAttribute('data-items');
    var max = +itemsEl.getAttribute('data-max') || 8;
    var rows = itemsEl.querySelectorAll(':scope > .cb-item');
    if (rows.length >= max) return;
    var clone;
    if (rows.length) {
      clone = rows[rows.length - 1].cloneNode(true);
    } else {
      // Every row removed → clone the renderer's blank-row template.
      var tpl = itemsEl.querySelector(':scope > template');
      if (!tpl || !tpl.content || !tpl.content.firstElementChild) return;
      clone = tpl.content.firstElementChild.cloneNode(true);
    }
    clone.querySelectorAll('input,textarea').forEach(function (el) { el.value = ''; });
    clone.querySelectorAll('select').forEach(function (el) { el.selectedIndex = 0; });
    clone.querySelectorAll('.cb-thumb').forEach(function (t) { t.style.backgroundImage = ''; });
    itemsEl.insertBefore(clone, itemsEl.querySelector('.cb-add'));
    reindex(itemsEl); dirty(stepKey());
  }

  // ---- look step ------------------------------------------------------------
  function pickPalette(el) {
    document.querySelectorAll('.cb-pal').forEach(function (p) { p.classList.remove('on'); });
    el.classList.add('on');
    set('brand.palette', el.getAttribute('data-pal'));
    // Save NOW (no debounce) then swap in place — palette colors live in
    // the body's --c-* vars which arrive in the render response's style
    // part. A frame.src reload raced the debounced save and painted the
    // OLD palette, which is what made palette picking look broken.
    status.textContent = 'Saving…';
    clearTimeout(saveT);
    save('look');
  }

  // ---- launch step ------------------------------------------------------------
  var planAddrType = 'path', addrMode = 'sub', addrT = null, persistT = null;
  var addrInput = document.getElementById('cbAddr');
  var addrPre   = document.getElementById('cbAddrPre');
  var addrSuf   = document.getElementById('cbAddrSuf');
  var addrHint  = document.getElementById('cbAddrHint');
  var addrStat  = document.getElementById('cbAddrStat');
  var addrModeEl = document.getElementById('cbAMode');
  var HOST = <?= json_encode(parse_url($baseUrl, PHP_URL_HOST) ?: 'kfdigitals.com') ?>;

  function hideErr(el) { el.style.display = 'none'; el.textContent = ''; }
  function inDomainMode() {
    return planAddrType === 'domain' || (planAddrType === 'subdomain' && addrMode === 'domain');
  }
  /** dfy-domain is bundled with Pro — flip its card price to "Included". */
  function syncSvcLabels() {
    document.querySelectorAll('.cb-svc .p').forEach(function (p) {
      p.textContent = (p.getAttribute('data-slug') === 'dfy-domain' && plan === 'pro')
        ? 'Included ✓'
        : p.getAttribute('data-price');
    });
  }
  function renderAddrUI() {
    syncSvcLabels();
    var el = document.querySelector('.cb-plan[data-plan="' + plan + '"]');
    planAddrType = el ? (el.getAttribute('data-addr') || 'path') : 'path';
    var dom = inDomainMode();
    addrModeEl.hidden = planAddrType !== 'subdomain';
    addrModeEl.querySelectorAll('button').forEach(function (b) {
      b.classList.toggle('on', b.getAttribute('data-am') === addrMode);
    });
    addrPre.textContent = planAddrType === 'path' ? HOST + '/' : '';
    addrSuf.textContent = (!dom && planAddrType === 'subdomain') ? '.' + HOST : '';
    addrInput.placeholder = dom ? 'yourbusiness.com' : 'yourbusiness';
    addrHint.textContent =
      planAddrType === 'path' ? 'Customers find you at ' + HOST + '/yourname.' :
      planAddrType === 'domain' ? 'We register it for you — leave blank if undecided.' :
      dom ? 'Enter the domain you already own.' : '';
    checkAddress();
  }
  // Launch-gate: an invalid (non-empty) address disables "Go to checkout".
  var addrBad = false;
  var savedAddr = { sub: '', domain: '' };
  function updateLaunchBtn() {
    if (steps[i] && steps[i].getAttribute('data-key') === 'launch') {
      document.getElementById('cbNext').disabled = addrBad;
    }
  }
  function checkAddress() {
    var v = addrInput.value.trim();
    addrStat.className = 'cb-addrstat';
    addrBad = false;
    if (v === '') { addrStat.textContent = ''; updateLaunchBtn(); return; }
    if (inDomainMode()) {
      var ok = /^[a-z0-9][a-z0-9.\-]*\.[a-z]{2,}$/.test(v);
      addrStat.textContent = ok ? 'Looks like a valid domain' : 'Enter a full domain like yourbusiness.com';
      addrStat.classList.add(ok ? 'ok' : 'bad');
      addrBad = !ok;
      updateLaunchBtn();
      return;
    }
    if (!/^[a-z0-9][a-z0-9\-]{2,30}$/.test(v)) {
      addrStat.textContent = '3\u201331 characters: letters, numbers and dashes only';
      addrStat.classList.add('bad');
      addrBad = true;
      updateLaunchBtn();
      return;
    }
    addrStat.textContent = 'Checking\u2026';
    fetch('/create/' + CODE + '/check/' + encodeURIComponent(v))
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (addrInput.value.trim() !== v) return; // typed more while waiting
        addrStat.textContent = j.available ? '\u2713 Available' : 'Taken \u2014 try another';
        addrStat.className = 'cb-addrstat ' + (j.available ? 'ok' : 'bad');
        addrBad = !j.available;
        updateLaunchBtn();
      }).catch(function () { addrStat.textContent = ''; updateLaunchBtn(); });
  }
  addrModeEl.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var nextMode = b.getAttribute('data-am');
    if (nextMode === addrMode) return;
    // Stash the value typed for the current mode, restore the other mode's
    // saved entry — otherwise a domain stays in the field and reads as an
    // invalid subdomain until the buyer retypes.
    savedAddr[addrMode] = addrInput.value.trim();
    addrMode = nextMode;
    addrInput.value = savedAddr[addrMode] || '';
    hideErr(document.getElementById('cbAddrErr'));
    hideErr(document.getElementById('cbLaunchErr'));
    renderAddrUI(); persistSel();
  });
  addrInput.addEventListener('input', function () {
    addrInput.value = addrInput.value.toLowerCase()
      .replace(inDomainMode() ? /[^a-z0-9.\-]/g : /[^a-z0-9\-]/g, '');
    hideErr(document.getElementById('cbAddrErr'));
    hideErr(document.getElementById('cbLaunchErr'));
    clearTimeout(addrT);
    addrT = setTimeout(function () { checkAddress(); persistSel(); }, 400);
  });

  function pickPlan(el) {
    document.querySelectorAll('.cb-plan').forEach(function (p) { p.classList.remove('on'); });
    el.classList.add('on');
    plan = el.getAttribute('data-plan');
    if (el.getAttribute('data-addr') !== 'subdomain') addrMode = 'sub';
    renderAddrUI(); quote(); persistSel();
  }
  document.getElementById('cbCycle').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    cycle = b.getAttribute('data-cy');
    this.querySelectorAll('button').forEach(function (x) { x.classList.remove('on'); });
    b.classList.add('on');
    document.querySelectorAll('.cb-pp').forEach(function (s) {
      s.textContent = cycle === 'yearly' ? s.getAttribute('data-y') : s.getAttribute('data-m');
    });
    quote(); persistSel();
  });
  document.querySelectorAll('.cb-pp').forEach(function (s) {
    s.textContent = cycle === 'yearly' ? s.getAttribute('data-y') : s.getAttribute('data-m');
  });
  function quote() {
    var fd = withCsrf(new FormData());
    fd.append('plan', plan); fd.append('billing_cycle', cycle);
    document.querySelectorAll('.cb-svcck:checked').forEach(function (c) { fd.append('services[]', c.value); });
    fetch('/create/' + CODE + '/quote', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.success) return;
        var lines = (j.one_time || []).concat(j.recurring || []).map(function (it) {
          return '<div style="display:flex;justify-content:space-between;gap:12px"><span>'
            + it.label + '</span><span>' + it.price + '</span></div>';
        }).join('');
        document.getElementById('cbQuote').innerHTML =
          lines +
          '<hr style="border:0;border-top:1px solid #e5e7eb;margin:8px 0">' +
          'Due today: <b>' + j.due_today + '</b><br>Then ' +
          (j.then_interval === 'year' ? 'yearly' : 'monthly') + ': ' + j.then_monthly +
          '<br><span style="color:#6b7280">First year total: ' + j.first_year + '</span>';
      });
  }
  document.querySelectorAll('.cb-svcck').forEach(function (c) {
    c.addEventListener('change', function () { quote(); persistSel(); });
  });

  /** Soft-save plan/cycle/services/address so a refresh restores them. */
  function persistSel() {
    clearTimeout(persistT);
    persistT = setTimeout(function () {
      var fd = withCsrf(new FormData());
      fd.append('persist', '1');
      fd.append('plan', plan); fd.append('billing_cycle', cycle);
      fd.append('address', addrInput.value.trim());
      fd.append('address_mode', addrMode);
      document.querySelectorAll('.cb-svcck:checked').forEach(function (c) { fd.append('services[]', c.value); });
      fetch('/create/' + CODE + '/address', { method: 'POST', body: fd }).catch(function () {});
    }, 600);
  }

  // ---- step nav ---------------------------------------------------------------
  // ---- preview page + scroll targeting ----------------------------------------
  var pendingScroll = null;
  frame.addEventListener('load', function () {
    if (pendingScroll === null) return;
    var t = pendingScroll; pendingScroll = null;
    setTimeout(function () { postScroll(t); }, 60); // let the frame lay out
  });
  function postScroll(t) {
    if (frame.contentWindow) {
      frame.contentWindow.postMessage({ kf: 'scroll', target: t }, location.origin);
    }
  }
  function switchPage(slug, target) {
    page = slug;
    pgEl.querySelectorAll('button').forEach(function (x) {
      x.classList.toggle('on', x.getAttribute('data-slug') === slug);
    });
    pendingScroll = target;
    frame.src = '/create/' + CODE + '/preview-content?builder=1&page=' + encodeURIComponent(page);
  }
  /** Step change → aim the preview. Only place allowed to move its scroll. */
  function aimPreview() {
    var t = {};
    try { t = JSON.parse(steps[i].getAttribute('data-target') || '{}'); } catch (e) {}
    var kind = t.kind || 'top';
    if (kind === 'top') {
      if (page !== '') { switchPage('', 'top'); } else { postScroll('top'); }
      return;
    }
    if (kind === 'footer') { postScroll('footer'); return; }
    if (kind === 'section') {
      var pg = t.page || '';
      if (pg !== page) { switchPage(pg, t.section); } else { postScroll(t.section); }
    }
  }

  // ?step=<key> (e.g. 'launch' from checkout's Edit choices) jumps straight
  // to that step instead of starting at Step 1 — applied via show() below.
  var startStep = (function () {
    var want = new URLSearchParams(location.search).get('step');
    var s = want ? document.querySelector('.cb-step[data-key="' + want + '"]') : null;
    return s ? +s.getAttribute('data-step') : -1;
  })();

  var pages = <?= json_encode(array_values(array_map(static fn ($p) => ['slug' => array_search($p, $manifest['pages']), 'title' => $p['title'] ?? ''], array_filter($manifest['pages'], static fn ($p) => ($p['nav'] ?? true))))) ?>;
  var pgEl = document.getElementById('cbPages');
  if (pages.length > 1) pages.forEach(function (p, n) {
    var b = document.createElement('button');
    b.textContent = p.title; b.setAttribute('data-slug', p.slug || '');
    if (n === 0) b.classList.add('on');
    b.onclick = function () { switchPage(p.slug || '', 'top'); };
    pgEl.appendChild(b);
  }); else pgEl.style.display = 'none';

  var bar = document.getElementById('cbBar');
  function show(n) {
    steps[i].classList.remove('on'); i = Math.max(0, Math.min(steps.length - 1, n));
    steps[i].classList.add('on');
    bar.style.width = ((i + 1) / steps.length * 100) + '%';
    document.getElementById('cbBack').style.visibility = i === 0 ? 'hidden' : 'visible';
    document.getElementById('cbNext').textContent =
      i === steps.length - 1 ? 'Go to checkout →' :
      steps[i].getAttribute('data-key') === 'save' ? 'Save & continue →' : 'Continue →';
    document.getElementById('cbNext').disabled =
      steps[i].getAttribute('data-key') === 'launch' && addrBad;
    document.getElementById('cbBody').scrollTop = 0;
    if (steps[i].getAttribute('data-key') === 'launch') { renderAddrUI(); quote(); }
    aimPreview();
  }
  if (startStep > 0) { show(startStep); }
  document.getElementById('cbBack').onclick = function () { show(i - 1); };
  document.getElementById('cbNext').onclick = function () {
    var key = stepKey();
    if (key === 'basics') {
      var nameIn = steps[i].querySelector('[data-path="brand.name"]');
      var be = document.getElementById('cbBasicsErr');
      if (!nameIn.value.trim()) {
        be.textContent = 'Your business name is required — it goes right on the site.';
        be.style.display = 'block';
        nameIn.focus();
        return;
      }
      hideErr(be);
    }
    if (key === 'save') { return doSave(); }
    if (key === 'launch') { return doLaunch(); }
    save(key); show(i + 1);
  };

  function doSave() {
    var email = document.getElementById('cbEmail').value.trim();
    var terms = document.getElementById('cbTerms');
    if (terms && !terms.checked) {
      var te = document.getElementById('cbSaveErr');
      te.textContent = 'Please agree to the Terms of Service to save your site.';
      te.style.display = 'block';
      terms.focus();
      return;
    }
    var fd = withCsrf(new FormData());
    fd.append('email', email);
    fd.append('consent', document.getElementById('cbConsent').checked ? '1' : '');
    fd.append('terms_accept', terms && terms.checked ? '1' : '');
    fetch('/create/' + CODE + '/save', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.success) {
          var e = document.getElementById('cbSaveErr');
          e.textContent = j.message || 'Could not save'; e.style.display = 'block'; return;
        }
        document.getElementById('cbSaveOk').style.display = 'block';
        show(i + 1);
      });
  }

  var launching = false;
  function doLaunch() {
    if (launching) return;
    var addr = addrInput.value.trim();
    var next = document.getElementById('cbNext');
    var reset = function () {
      launching = false; next.disabled = false; next.textContent = 'Go to checkout \u2192';
    };
    launching = true; next.disabled = true; next.textContent = 'Preparing checkout\u2026';
    var fd = withCsrf(new FormData());
    fd.append('plan', plan); fd.append('billing_cycle', cycle); fd.append('address', addr);
    fd.append('address_mode', addrMode);
    document.querySelectorAll('.cb-svcck:checked').forEach(function (c) { fd.append('services[]', c.value); });
    fetch('/create/' + CODE + '/address', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.success) {
          var e = document.getElementById('cbLaunchErr');
          e.textContent = j.message || 'Something went wrong'; e.style.display = 'block';
          e.scrollIntoView({ behavior: 'smooth', block: 'center' });
          reset(); return;
        }
        location.href = j.checkout;
      })
      .catch(function () {
        var e = document.getElementById('cbLaunchErr');
        e.textContent = 'Could not reach the server — check your connection and try again.';
        e.style.display = 'block';
        e.scrollIntoView({ behavior: 'smooth', block: 'center' });
        reset();
      });
  }
  renderAddrUI();

  // ---- leaving the builder: prompt before losing your spot ----
  var pendingNav = null;
  function openExitModal(nav) {
    pendingNav = nav || null;
    document.getElementById('cbExit').hidden = false;
  }
  function closeExitModal() {
    document.getElementById('cbExit').hidden = true;
    pendingNav = null;
  }
  document.querySelectorAll('a[href]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      var href = a.getAttribute('href') || '';
      if (!href || href.startsWith('/create/') || href.startsWith('#')) return;
      e.preventDefault();
      openExitModal(a.href);
    });
  });
  document.getElementById('cbExitStay').addEventListener('click', closeExitModal);
  document.getElementById('cbExitSave').addEventListener('click', function () {
    closeExitModal();
    var s = document.querySelector('.cb-step[data-key="save"]');
    if (s) show(+s.getAttribute('data-step'));
  });
  document.getElementById('cbExitLeave').addEventListener('click', function () {
    var nav = pendingNav;
    closeExitModal();
    if (nav) location.href = nav;
  });
})();
</script>
</body>
</html>
