<?php
/**
 * Multi-page site editor. Vars: $content, $pages, $layout, $dirty,
 * $palettes, $palette, $frameUrl, $liveUrl, $manifest
 *
 * Shared with the scoped staff editor (/staff/sites) via:
 *   $endpoints — {save,render,layout,upload,publish,discard,
 *                 submit_review,exit} URLs; null = action unavailable
 *   $backUrl   — where the "← Back" link points
 *   $mode      — 'account' (publish/discard) or 'staff' (submit/exit)
 */
$ep = array_merge([
    'save'          => '/account/site/save',
    'render'        => '/account/site/render',
    'layout'        => '/account/site/layout',
    'upload'        => '/account/site/upload',
    'publish'       => '/account/site/publish',
    'discard'       => '/account/site/discard',
    'submit_review' => null,
    'exit'          => null,
    'seo_check'     => '/account/site/seo-check',
], $endpoints ?? []);
$backUrl = $backUrl ?? '/account';
$get = static fn (string $path) => \App\Templates\Schema::get($content, $path, '');

// Per-page SEO inputs can't use dot-paths — slugs contain slashes and
// braces. They write via data-pseo/data-pfield handled in the editor JS.
$pseoVal = static fn (string $slug, string $f) => (string) ($content['seo']['pages'][$slug][$f] ?? '');
$pseoField = static function (string $slug, string $fkey, array $def, mixed $value): string {
    $label   = $def['label'] ?? ucfirst($fkey);
    $max     = (int) ($def['max'] ?? 0);
    $maxAttr = $max ? ' maxlength="' . $max . '"' : '';
    $count   = '';
    if (isset($def['ideal'])) {
        [$lo, $hi] = $def['ideal'];
        $len = mb_strlen((string) $value);
        $ok  = $len >= $lo && $len <= $hi ? ' cb-count--ok' : '';
        $count = '<span class="cb-count' . $ok . '" data-lo="' . (int) $lo . '" data-hi="' . (int) $hi . '">' . $len . '</span>';
    }
    $attrs = ' data-pseo="' . esc($slug, 'attr') . '" data-pfield="' . esc($fkey, 'attr') . '"';
    $input = $fkey === 'description'
        ? '<textarea class="cb-input" rows="2"' . $attrs . $maxAttr . '>' . esc((string) $value) . '</textarea>'
        : '<input class="cb-input" value="' . esc((string) $value, 'attr') . '"' . $attrs . $maxAttr . '>';
    $help = ($def['help'] ?? '') !== '' ? '<p class="cb-help">' . esc($def['help']) . '</p>' : '';
    return '<div class="cb-field"><label class="cb-label">' . esc($label) . $count . '</label>' . $input . $help . '</div>';
};
$liveUrl = (string) ($liveUrl ?? '');
?>
<style>
/* Editor chrome — dark cb-* skin (markup shared with the funnel builder) */
.pe-shell{display:grid;grid-template-columns:400px 1fr;height:calc(100vh - 56px);overflow:hidden}
.pe-left{display:flex;flex-direction:column;background:#0b1220;border-right:1px solid rgba(255,255,255,.08);min-height:0}
.pe-head{padding:12px 18px;border-bottom:1px solid rgba(255,255,255,.08);display:flex;justify-content:space-between;align-items:center;gap:10px}
.pe-head b{font-size:14px}
.pe-head .st{font-size:12px;color:#9ca3af}
.pe-pgbar{display:flex;gap:6px;padding:10px 14px;border-bottom:1px solid rgba(255,255,255,.08);overflow-x:auto;scrollbar-width:none}
.pe-pgbar::-webkit-scrollbar{display:none}
.pe-pg{white-space:nowrap;border:1px solid rgba(255,255,255,.14);background:transparent;color:#cbd5e1;font-size:12px;font-weight:600;padding:6px 12px;border-radius:99px;cursor:pointer}
.pe-pg.on{background:#6366f1;border-color:#6366f1;color:#fff}
.pe-body{flex:1;overflow-y:auto;padding:16px;min-height:0}
.pe-panel{margin-bottom:18px}
.pe-panel>h3{font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:#64748b;margin:0 4px 10px;font-weight:700}
/* cb-* field skin (dark) */
.cb-field{margin-bottom:12px}
.cb-label{display:block;font-size:12px;font-weight:600;margin-bottom:5px;color:#94a3b8}
.cb-input{width:100%;box-sizing:border-box;padding:8px 11px;border:1px solid rgba(255,255,255,.14);border-radius:8px;font:inherit;font-size:13px;background:rgba(255,255,255,.05);color:#fff}
.cb-input:focus{outline:none;border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.18)}
.cb-help{font-size:11px;color:#64748b;margin:4px 0 0}
.cb-count{float:right;font-size:11px;font-weight:400;color:#64748b}
.cb-count--ok{color:#34d399}
.pe-note{font-size:12px;color:#94a3b8;line-height:1.6;margin:6px 0 10px}
.pe-note code{background:rgba(255,255,255,.08);padding:2px 6px;border-radius:5px;font-size:11px;word-break:break-all}
.pe-check{list-style:none;margin:0 0 10px;padding:0}
.pe-check li{display:flex;gap:8px;align-items:flex-start;font-size:12px;color:#cbd5e1;padding:5px 0;border-bottom:1px solid rgba(255,255,255,.05)}
.pe-check li:last-child{border-bottom:0}
.pe-check .pi{flex:none;width:16px;text-align:center}
.pe-check .pass .pi{color:#34d399}
.pe-check .fail .pi{color:#f59e0b}
.pe-check .pn{display:block;color:#64748b;font-size:11px;margin-top:2px;line-height:1.5}
.pe-dfy{border:1px solid rgba(99,102,241,.4);border-radius:10px;padding:12px;margin-top:14px;background:rgba(99,102,241,.08)}
.pe-dfy b{font-size:13px;color:#e2e8f0}
.pe-dfy p{font-size:12px;color:#94a3b8;line-height:1.6;margin:6px 0 10px}
.pe-dfy .cb-btn{text-decoration:none}
.cb-img{display:flex;gap:10px;align-items:center}
.cb-uprights{font-size:10px;color:#6b7280;line-height:1.4;margin-top:4px;max-width:340px}
.cb-thumb{width:52px;height:52px;border-radius:8px;background:#1e293b center/cover;border:1px solid rgba(255,255,255,.12);flex:none}
.cb-items>.cb-item{border:1px solid rgba(255,255,255,.12);border-radius:10px;padding:12px;margin-bottom:10px;background:rgba(255,255,255,.03)}
.cb-rm{font-size:12px;color:#f87171;background:none;border:0;cursor:pointer;padding:2px 0}
.cb-btn{display:inline-block;padding:7px 14px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;border:0}
.cb-btn--pri{background:#6366f1;color:#fff}.cb-btn--ghost{background:rgba(255,255,255,.08);color:#e2e8f0}
.cb-link{display:grid;grid-template-columns:1fr 1.6fr;gap:8px}
select.cb-input option{background:#0f172a}
/* section cards */
.pe-sec{border:1px solid rgba(255,255,255,.1);border-radius:12px;margin-bottom:12px;background:rgba(255,255,255,.02);overflow:hidden}
.pe-sec.off{opacity:.45}
.pe-sec-h{display:flex;align-items:center;gap:8px;padding:10px 12px;cursor:pointer;user-select:none}
.pe-sec-h b{font-size:13px;flex:1}
.pe-sec-h .grab{color:#475569;cursor:grab;font-size:11px}
.pe-sec-h .tb{border:0;background:none;color:#64748b;cursor:pointer;padding:4px 6px;border-radius:6px;font-size:11px}
.pe-sec-h .tb:hover{background:rgba(255,255,255,.08);color:#fff}
.pe-sec-h .tb.off{color:#f59e0b}
.pe-sec-h .car{color:#64748b;font-size:10px;transition:transform .2s}
.pe-sec.open .pe-sec-h .car{transform:rotate(180deg)}
.pe-sec-b{display:none;padding:2px 12px 14px;border-top:1px solid rgba(255,255,255,.07)}
.pe-sec.open .pe-sec-b{display:block}
/* palettes */
.pe-pals{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.pe-pal{border:2px solid rgba(255,255,255,.12);border-radius:10px;padding:8px;cursor:pointer;display:flex;gap:8px;align-items:center}
.pe-pal.on{border-color:#6366f1}
.pe-pal .sw{display:flex;gap:4px}
.pe-pal .sw i{width:18px;height:18px;border-radius:5px;display:block}
.pe-pal span{font-size:12px;font-weight:600;color:#e2e8f0}
/* publish bar */
.pe-foot{padding:12px 16px;border-top:1px solid rgba(255,255,255,.08);display:flex;align-items:center;gap:10px}
.pe-foot .grow{flex:1}
.pe-foot .hint{font-size:11px;color:#64748b}
/* preview */
.pe-right{position:relative;background:#111827;display:flex;flex-direction:column}
.pe-viewbar{display:flex;justify-content:center;gap:6px;padding:8px;background:#0b1220;border-bottom:1px solid rgba(255,255,255,.08)}
.pe-view{border:1px solid rgba(255,255,255,.14);background:transparent;color:#94a3b8;font-size:11px;padding:5px 10px;border-radius:8px;cursor:pointer}
.pe-view.on{color:#fff;border-color:#6366f1}
.pe-framewrap{flex:1;display:flex;justify-content:center;background:#0f172a;transition:padding .2s}
.pe-frame{width:100%;height:100%;border:0;background:#fff}
.pe-framewrap.tab .pe-frame{width:768px}
.pe-framewrap.mob .pe-frame{width:390px}
@media(max-width:900px){.pe-shell{grid-template-columns:1fr}.pe-right{display:none}}
</style>

<div class="pe-shell">
    <div class="pe-left">
        <div class="pe-head">
            <div><b>Site Builder</b><div class="st" id="peStatus"><?= $dirty ? 'Unpublished changes' : 'Published' ?></div></div>
            <a href="<?= esc($backUrl, 'attr') ?>" class="text-xs text-gray-400 hover:text-white whitespace-nowrap">← Back</a>
        </div>
        <div class="pe-pgbar" id="pePgBar">
            <button class="pe-pg" data-page="__brand" type="button">Brand &amp; look</button>
            <?php foreach ($pages as $slug => $p): ?>
            <button class="pe-pg" data-page="<?= esc($slug, 'attr') ?>" type="button"><?= esc($p['title']) ?></button>
            <?php endforeach; ?>
            <button class="pe-pg" data-page="__seo" type="button">SEO &amp; Google</button>
        </div>
        <div class="pe-body" id="peBody">

            <!-- Brand & look panel -->
            <div class="pe-panel" data-panel="__brand">
                <h3>Brand</h3>
                <?= \App\Services\FieldRenderer::render('brand.name',    \App\Templates\Schema::SECTIONS['brand']['fields']['name'],    $get('brand.name')) ?>
                <?= \App\Services\FieldRenderer::render('brand.tagline', \App\Templates\Schema::SECTIONS['brand']['fields']['tagline'], $get('brand.tagline')) ?>
                <?= \App\Services\FieldRenderer::render('brand.logo',    \App\Templates\Schema::SECTIONS['brand']['fields']['logo'],    $get('brand.logo')) ?>
                <?= \App\Services\FieldRenderer::render('brand.city',    \App\Templates\Schema::SECTIONS['brand']['fields']['city'],    $get('brand.city')) ?>
                <h3 style="margin-top:16px">Palette</h3>
                <div class="pe-pals">
                    <?php foreach ($palettes as $pKey => $p): ?>
                    <div class="pe-pal<?= $pKey === $palette ? ' on' : '' ?>" data-pal="<?= esc($pKey, 'attr') ?>">
                        <div class="sw">
                            <i style="background:<?= esc($p['bg'] ?? '#fff') ?>;border:1px solid rgba(255,255,255,.2)"></i>
                            <i style="background:<?= esc($p['primary'] ?? '#000') ?>"></i>
                            <i style="background:<?= esc($p['accent'] ?? '#666') ?>"></i>
                        </div>
                        <span><?= esc($p['label'] ?? $pKey) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <h3 style="margin-top:16px">Contact details</h3>
                <?= \App\Services\FieldRenderer::render('brand.phone',   \App\Templates\Schema::SECTIONS['brand']['fields']['phone'],   $get('brand.phone')) ?>
                <?= \App\Services\FieldRenderer::render('brand.email',   \App\Templates\Schema::SECTIONS['brand']['fields']['email'],   $get('brand.email')) ?>
                <?= \App\Services\FieldRenderer::render('brand.address', \App\Templates\Schema::SECTIONS['brand']['fields']['address'], $get('brand.address')) ?>
                <?= \App\Services\FieldRenderer::render('brand.hours',   \App\Templates\Schema::SECTIONS['brand']['fields']['hours'],   $get('brand.hours')) ?>
                <?= \App\Services\FieldRenderer::render('brand.region',      \App\Templates\Schema::SECTIONS['brand']['fields']['region'],      $get('brand.region')) ?>
                <?= \App\Services\FieldRenderer::render('brand.postal_code', \App\Templates\Schema::SECTIONS['brand']['fields']['postal_code'], $get('brand.postal_code')) ?>
                <?= \App\Services\FieldRenderer::render('brand.service_area', \App\Templates\Schema::SECTIONS['brand']['fields']['service_area'], $get('brand.service_area')) ?>
                <?= \App\Services\FieldRenderer::render('brand.storefront',  \App\Templates\Schema::SECTIONS['brand']['fields']['storefront'],  $get('brand.storefront')) ?>
                <p class="pe-note">These details must match your Google Business Profile exactly — same name, address and phone everywhere is a real local ranking factor.</p>
                <h3 style="margin-top:16px">Profiles &amp; reviews</h3>
                <?= \App\Services\FieldRenderer::render('brand.facebook',       \App\Templates\Schema::SECTIONS['brand']['fields']['facebook'],       $get('brand.facebook')) ?>
                <?= \App\Services\FieldRenderer::render('brand.google_profile', \App\Templates\Schema::SECTIONS['brand']['fields']['google_profile'], $get('brand.google_profile')) ?>
                <?= \App\Services\FieldRenderer::render('brand.review_link',    \App\Templates\Schema::SECTIONS['brand']['fields']['review_link'],    $get('brand.review_link')) ?>
            </div>

            <!-- Per-page panels -->
            <?php foreach ($pages as $slug => $p):
                $lay = $layout['pages'][$slug] ?? [];
                $hidden = $lay['hidden'] ?? [];
                $order  = $lay['order'] ?? array_column($p['sections'], 'key');
                $byKey  = array_column($p['sections'], null, 'key');
                $secList = [];
                foreach ($order as $k) {
                    if (isset($byKey[$k])) {
                        $secList[] = $byKey[$k];
                    }
                }
                foreach ($p['sections'] as $s) {
                    if (! in_array($s['key'], $order, true)) {
                        $secList[] = $s;
                    }
                }
            ?>
            <div class="pe-panel" data-panel="<?= esc($slug, 'attr') ?>" data-slug="<?= esc($slug, 'attr') ?>" hidden>
                <h3><?= esc($p['title']) ?> page</h3>
                <?php foreach ($secList as $s): ?>
                <div class="pe-sec<?= in_array($s['key'], $hidden, true) ? ' off' : '' ?>" data-sec="<?= esc($s['key']) ?>">
                    <div class="pe-sec-h">
                        <span class="grab"><i class="fas fa-grip-vertical"></i></span>
                        <b><?= esc($s['label']) ?></b>
                        <button type="button" class="tb" data-act="up" title="Move up"><i class="fas fa-arrow-up"></i></button>
                        <button type="button" class="tb" data-act="down" title="Move down"><i class="fas fa-arrow-down"></i></button>
                        <button type="button" class="tb<?= in_array($s['key'], $hidden, true) ? ' off' : '' ?>" data-act="hide" title="Show / hide on this page"><i class="fas <?= in_array($s['key'], $hidden, true) ? 'fa-eye-slash' : 'fa-eye' ?>"></i></button>
                        <i class="car fas fa-chevron-down"></i>
                    </div>
                    <div class="pe-sec-b">
                        <?php foreach ($s['fields'] as $f): ?>
                            <?= \App\Services\FieldRenderer::render($f['path'], $f['def'], $get($f['path'])) ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if ($slug !== ''):
                    $isPattern = str_contains((string) $slug, '{');
                ?>
                <div class="pe-sec">
                    <div class="pe-sec-h"><span class="grab"><i class="fas fa-search"></i></span><b>Page SEO</b><i class="car fas fa-chevron-down"></i></div>
                    <div class="pe-sec-b">
                        <?= $pseoField($slug, 'title',       ['label' => 'Page title', 'max' => 70, 'ideal' => [50, 60], 'help' => 'Leave blank for the automatic "' . $p['title'] . ' — your business" title.'], $pseoVal($slug, 'title')) ?>
                        <?= $pseoField($slug, 'description', ['label' => 'Meta description', 'max' => 160, 'ideal' => [120, 160], 'help' => 'One honest sentence for Google results — blank uses the site-wide one.'], $pseoVal($slug, 'description')) ?>
                        <?= $pseoField($slug, 'h1',          ['label' => 'Main heading (H1)', 'max' => 90, 'help' => $isPattern ? 'Blank uses each service\'s own name.' : 'Blank uses "' . $p['title'] . '".'], $pseoVal($slug, 'h1')) ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

            <!-- SEO & Google panel -->
            <div class="pe-panel" data-panel="__seo" hidden>
                <h3>Homepage SEO</h3>
                <?= \App\Services\FieldRenderer::render('seo.title',       \App\Templates\Schema::SECTIONS['seo']['fields']['title'],       $get('seo.title')) ?>
                <?= \App\Services\FieldRenderer::render('seo.description', \App\Templates\Schema::SECTIONS['seo']['fields']['description'], $get('seo.description')) ?>
                <?= \App\Services\FieldRenderer::render('seo.og_image',    \App\Templates\Schema::SECTIONS['seo']['fields']['og_image'],    $get('seo.og_image')) ?>
                <p class="pe-note">The description is also the fallback for pages without their own. Every other page has a <b>Page SEO</b> card in its own panel.</p>

                <h3 style="margin-top:16px">Google tools</h3>
                <?= \App\Services\FieldRenderer::render('seo.gsc_verification', \App\Templates\Schema::SECTIONS['seo']['fields']['gsc_verification'], $get('seo.gsc_verification')) ?>
                <?= \App\Services\FieldRenderer::render('seo.ga4_id',           \App\Templates\Schema::SECTIONS['seo']['fields']['ga4_id'],           $get('seo.ga4_id')) ?>

                <h3 style="margin-top:16px">Your sitemap</h3>
                <?php if ($liveUrl !== ''): ?>
                <p class="pe-note">Your sitemap is live at:<br><code><?= esc(rtrim($liveUrl, '/') . '/sitemap.xml') ?></code></p>
                <p class="pe-note">In <b>Google Search Console → Sitemaps</b>, paste that URL and hit Submit — it helps Google find every page. Verification works once your code above is saved and published.</p>
                <?php else: ?>
                <p class="pe-note">Publish your site and your sitemap goes live at <code>your-address/sitemap.xml</code> — submit it in Google Search Console.</p>
                <?php endif; ?>

                <?php
                $seoCheck = \App\Services\SeoChecker::check($content);
                $isStaff  = str_starts_with((string) $ep['save'], '/staff');
                ?>
                <h3 style="margin-top:16px">SEO basics — <span id="peCheckCount"><?= $seoCheck['done'] ?> of <?= $seoCheck['total'] ?></span> done</h3>
                <p class="pe-note">No scores, no tricks — just the things Google actually reads, checked against what your site really shows.</p>
                <ul class="pe-check" id="peCheckList">
                    <?php foreach ($seoCheck['items'] as $ci): ?>
                    <li class="<?= $ci['pass'] ? 'pass' : 'fail' ?>" data-ci="<?= esc($ci['id'], 'attr') ?>">
                        <span class="pi"><i class="fas <?= $ci['pass'] ? 'fa-check' : 'fa-circle' ?>" style="font-size:9px"></i></span>
                        <span><?= esc($ci['label']) ?>
                            <?php if (! $ci['pass']): ?><span class="pn"><?= esc($ci['next']) ?></span><?php endif; ?>
                        </span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($ep['seo_check'] ?? null): ?>
                <button type="button" class="cb-btn cb-btn--ghost" id="peRecheck" style="margin-bottom:6px"><i class="fas fa-rotate mr-1"></i>Re-check my edits</button>
                <?php endif; ?>
                <?php if (! $isStaff): ?>
                <div class="pe-dfy">
                    <b>Want it all handled?</b>
                    <p>We do every item on this list for you — titles, descriptions, Search Console setup, the lot. One-time <b>$149</b> for a landing page or <b>$249</b> for a full site.</p>
                    <a href="/account/plan" class="cb-btn cb-btn--pri">Get done-for-you SEO</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="pe-foot">
            <span class="hint" id="peHint"></span>
            <div class="grow"></div>
            <?php if ($ep['submit_review']): ?>
            <button type="button" class="cb-btn cb-btn--ghost" id="peExit"><i class="fas fa-right-from-bracket mr-1"></i>Exit editing</button>
            <button type="button" class="cb-btn cb-btn--pri" id="peReview"><i class="fas fa-paper-plane mr-1"></i>Submit for review</button>
            <?php else: ?>
            <button type="button" class="cb-btn cb-btn--ghost" id="peDiscard" <?= $dirty ? '' : 'hidden' ?>>Discard changes</button>
            <button type="button" class="cb-btn cb-btn--pri" id="pePublish"><i class="fas fa-rocket mr-1"></i>Publish</button>
            <?php endif; ?>
        </div>
    </div>
    <div class="pe-right">
        <div class="pe-viewbar">
            <button class="pe-view on" data-vw="" type="button"><i class="fas fa-desktop mr-1"></i>Desktop</button>
            <button class="pe-view" data-vw="tab" type="button"><i class="fas fa-tablet-alt mr-1"></i>Tablet</button>
            <button class="pe-view" data-vw="mob" type="button"><i class="fas fa-mobile-alt mr-1"></i>Mobile</button>
        </div>
        <div class="pe-framewrap" id="peFrameWrap">
            <iframe class="pe-frame" id="peFrame" src="<?= esc($frameUrl, 'attr') ?>" title="Preview"></iframe>
        </div>
    </div>
</div>

<script>
(function () {
    var EP    = <?= json_encode($ep) ?>;
    var CSRF  = { name: <?= json_encode(csrf_token()) ?>, hash: <?= json_encode(csrf_hash()) ?> };
    var toast = window.acctToast || window.staffToast || function () {};
    function post(url, data) {
        var fd = new FormData();
        fd.append(CSRF.name, CSRF.hash);
        Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
        return fetch(url, { method: 'POST', body: fd }).then(function (r) { return r.json(); });
    }
    var frameUrl = <?= json_encode($frameUrl) ?>;
    // {} not [] for empty content — see funnel/create.php: a JS array
    // literal swallows dot-path writes into props JSON.stringify drops.
    var content  = <?= json_encode($content === [] ? (object) [] : $content) ?>;
    if (!content.layout) content.layout = { pages: {} };
    var page    = '__brand'; // '__brand' or manifest page slug ('' = home)
    var status  = document.getElementById('peStatus');
    var frame   = document.getElementById('peFrame');
    var pgBar   = document.getElementById('pePgBar');
    var body    = document.getElementById('peBody');
    var dirty   = <?= $dirty ? 'true' : 'false' ?>;
    var saveT = null, saving = false, saveQueued = null;

    function get(path) { return path.split('.').reduce(function (o, k) { return o && o[k]; }, content); }
    function set(path, val) {
        var ks = path.split('.'), o = content;
        for (var n = 0; n < ks.length - 1; n++) {
            if (o[ks[n]] == null || typeof o[ks[n]] !== 'object') o[ks[n]] = isNaN(+ks[n + 1]) ? {} : [];
            o = o[ks[n]];
        }
        o[ks[ks.length - 1]] = val;
    }
    var discardBtn = document.getElementById('peDiscard');
    function markDirty() {
        dirty = true;
        status.textContent = 'Unpublished changes';
        if (discardBtn) discardBtn.hidden = false;
    }

    // ---- save + render ------------------------------------------------------
    function queueSave() {
        status.textContent = 'Saving…';
        clearTimeout(saveT);
        saveT = setTimeout(save, 600);
    }
    function save() {
        if (saving) { saveQueued = true; return; }
        saving = true;
        var fd = new FormData();
        fd.append(CSRF.name, CSRF.hash);
        fd.append('content', JSON.stringify(content));
        fetch(EP.save, { method: 'POST', body: fd })
            .then(function () { status.textContent = 'Unpublished changes'; })
            .then(function () { reRender(''); })
            .catch(function () { status.textContent = 'Save failed'; })
            .finally(function () {
                saving = false;
                if (saveQueued) { saveQueued = null; save(); }
            });
    }
    function reRender(section) {
        var fd = new FormData();
        fd.append(CSRF.name, CSRF.hash);
        fd.append('content', JSON.stringify(content));
        fd.append('page', page === '__brand' ? '' : page);
        return fetch(EP.render, { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (j.html && frame.contentWindow) {
                    frame.contentWindow.postMessage({
                        kf: 'render', html: j.html, section: section || '',
                        nav: j.nav || '', footer: j.footer || '', style: j.style || ''
                    }, location.origin);
                }
            }).catch(function () {});
    }

    // ---- page panels ---------------------------------------------------------
    function showPage(slug) {
        page = slug;
        pgBar.querySelectorAll('.pe-pg').forEach(function (b) {
            b.classList.toggle('on', b.getAttribute('data-page') === slug);
        });
        body.querySelectorAll('.pe-panel').forEach(function (p) {
            p.hidden = p.getAttribute('data-panel') !== slug;
        });
        body.scrollTop = 0;
        if (slug === '__brand') {
            if (frame.contentWindow) frame.contentWindow.postMessage({ kf: 'scroll', target: { kind: 'top' } }, location.origin);
        } else if (frame.getAttribute('data-cur') !== slug) {
            frame.setAttribute('data-cur', slug);
            frame.src = frameUrl + '?page=' + encodeURIComponent(slug);
        }
    }
    pgBar.addEventListener('click', function (e) {
        var b = e.target.closest('.pe-pg');
        if (b) showPage(b.getAttribute('data-page'));
    });
    frame.setAttribute('data-cur', '');
    showPage('__brand');

    // ---- field edits ----------------------------------------------------------
    body.addEventListener('input', function (e) {
        // Length counters on ideal-ranged fields (SEO titles/descriptions).
        var fld = e.target.closest('.cb-field');
        var cnt = fld && fld.querySelector('.cb-count');
        if (cnt) {
            var len = e.target.value.length;
            cnt.textContent = len;
            cnt.classList.toggle('cb-count--ok', len >= +cnt.getAttribute('data-lo') && len <= +cnt.getAttribute('data-hi'));
        }
        // Per-page SEO — slugs carry slashes/braces, so these write the
        // pagemap directly instead of going through dot-path set().
        if (e.target.hasAttribute('data-pseo')) {
            var ps = e.target.getAttribute('data-pseo');
            if (!content.seo) content.seo = {};
            if (!content.seo.pages) content.seo.pages = {};
            if (!content.seo.pages[ps]) content.seo.pages[ps] = {};
            content.seo.pages[ps][e.target.getAttribute('data-pfield')] = e.target.value;
            markDirty(); queueSave();
            return;
        }
        var p = e.target.getAttribute('data-path');
        if (!p) return;
        set(p, e.target.value);
        markDirty(); queueSave();
    });
    body.addEventListener('change', function (e) {
        if (e.target.type === 'file' && e.target.files[0]) { uploadFile(e.target); return; }
        if (e.target.tagName === 'SELECT' && e.target.hasAttribute('data-path')) { set(e.target.getAttribute('data-path'), e.target.value); markDirty(); queueSave(); }
    });
    function uploadFile(input) {
        var wrap = input.closest('.cb-img'), hidden = wrap.querySelector('input[data-path]');
        var fd = new FormData();
        fd.append(CSRF.name, CSRF.hash);
        fd.append('image', input.files[0]);
        status.textContent = 'Uploading…';
        fetch(EP.upload, { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (!j.success) { status.textContent = j.message || 'Upload failed'; return; }
                hidden.value = j.url;
                set(hidden.getAttribute('data-path'), j.url);
                wrap.querySelector('.cb-thumb').style.backgroundImage = 'url(' + j.url + ')';
                markDirty(); queueSave();
            }).catch(function () { status.textContent = 'Upload failed'; });
    }

    // ---- section card clicks: expand, hide, reorder, repeaters, palette -------
    body.addEventListener('click', function (e) {
        var up = e.target.closest('.cb-upload');
        if (up) { document.getElementById(up.getAttribute('data-target')).click(); return; }
        if (e.target.hasAttribute('data-rm')) {
            var it = e.target.closest('.cb-item'), wrap = e.target.closest('.cb-items');
            it.remove(); reindex(wrap); markDirty(); queueSave(); return;
        }
        var add = e.target.closest('.cb-add');
        if (add) { addItem(add.closest('.cb-items')); return; }
        var pal = e.target.closest('.pe-pal');
        if (pal) {
            body.querySelectorAll('.pe-pal').forEach(function (p) { p.classList.remove('on'); });
            pal.classList.add('on');
            set('brand.palette', pal.getAttribute('data-pal'));
            markDirty(); clearTimeout(saveT); save(); return;
        }
        var sec = e.target.closest('.pe-sec');
        if (!sec) return;
        var tb = e.target.closest('.tb');
        if (tb) {
            e.stopPropagation();
            var act = tb.getAttribute('data-act');
            if (act === 'hide') toggleHide(sec);
            else if (act === 'up') moveSec(sec, -1);
            else if (act === 'down') moveSec(sec, 1);
            return;
        }
        if (e.target.closest('.pe-sec-h') && !e.target.closest('input,textarea,select,button')) {
            sec.classList.toggle('open');
            var k = sec.getAttribute('data-sec');
            if (sec.classList.contains('open') && frame.contentWindow) {
                frame.contentWindow.postMessage({ kf: 'scroll', target: { kind: 'section', section: k } }, location.origin);
            }
        }
    });

    // ---- layout overrides ------------------------------------------------------
    function secKeys(panel) {
        return Array.prototype.map.call(panel.querySelectorAll(':scope > .pe-sec[data-sec]'), function (s) {
            return s.getAttribute('data-sec');
        });
    }
    function persistLayout(panel) {
        var slug = panel.getAttribute('data-slug');
        var hidden = Array.prototype.map.call(panel.querySelectorAll('.pe-sec.off'), function (s) {
            return s.getAttribute('data-sec');
        });
        var order = secKeys(panel);
        content.layout.pages[slug] = { order: order, hidden: hidden };
        markDirty();
        var fd = new FormData();
        fd.append(CSRF.name, CSRF.hash);
        fd.append('page', slug);
        fd.append('order', JSON.stringify(order));
        fd.append('hidden', JSON.stringify(hidden));
        fetch(EP.layout, { method: 'POST', body: fd })
            .then(function () { return reRender(''); });
    }
    function toggleHide(sec) {
        sec.classList.toggle('off');
        var btn = sec.querySelector('.tb[data-act="hide"]');
        btn.classList.toggle('off');
        btn.querySelector('i').className = 'fas ' + (sec.classList.contains('off') ? 'fa-eye-slash' : 'fa-eye');
        persistLayout(sec.closest('.pe-panel'));
    }
    function moveSec(sec, dir) {
        var sib = dir < 0 ? sec.previousElementSibling : sec.nextElementSibling;
        while (sib && !sib.hasAttribute('data-sec')) sib = dir < 0 ? sib.previousElementSibling : sib.nextElementSibling;
        if (!sib) return;
        if (dir < 0) sec.parentNode.insertBefore(sec, sib);
        else sec.parentNode.insertBefore(sib, sec);
        persistLayout(sec.closest('.pe-panel'));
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
        var rows = itemsEl.querySelectorAll(':scope > .cb-item'), arr = [];
        rows.forEach(function (it) {
            var obj = {};
            it.querySelectorAll('[data-path]').forEach(function (inp) {
                obj[inp.getAttribute('data-path').split('.').pop()] = inp.value;
            });
            arr.push(obj);
        });
        set(base, arr);
    }
    function addItem(itemsEl) {
        var rows = itemsEl.querySelectorAll(':scope > .cb-item');
        var max = +itemsEl.getAttribute('data-max') || 8;
        if (rows.length >= max) return;
        var clone = rows[rows.length - 1].cloneNode(true);
        clone.querySelectorAll('input,textarea').forEach(function (el) { el.value = ''; });
        clone.querySelectorAll('.cb-thumb').forEach(function (t) { t.style.backgroundImage = ''; });
        itemsEl.insertBefore(clone, itemsEl.querySelector('.cb-add'));
        reindex(itemsEl); markDirty(); queueSave();
    }

    // ---- viewport + publish ------------------------------------------------------
    document.querySelectorAll('.pe-view').forEach(function (b) {
        b.addEventListener('click', function () {
            document.querySelectorAll('.pe-view').forEach(function (x) { x.classList.remove('on'); });
            b.classList.add('on');
            document.getElementById('peFrameWrap').className = 'pe-framewrap ' + b.getAttribute('data-vw');
        });
    });
    var pubBtn = document.getElementById('pePublish');
    if (pubBtn) pubBtn.addEventListener('click', function () {
        var btn = this; btn.disabled = true;
        post(EP.publish, {}).then(function (r) {
            btn.disabled = false;
            if (!r.success) { toast(r.message || 'Publish failed', false); return; }
            dirty = false;
            status.textContent = 'Published';
            if (discardBtn) discardBtn.hidden = true;
            toast('Site is live' + (r.live ? ' — ' + r.live : ''));
        });
    });
    if (discardBtn) discardBtn.addEventListener('click', function () {
        if (!confirm('Discard unpublished changes?')) return;
        post(EP.discard, {}).then(function (r) { if (r.success) location.reload(); });
    });
    var revBtn = document.getElementById('peReview');
    if (revBtn) revBtn.addEventListener('click', function () {
        var btn = this; btn.disabled = true;
        post(EP.submit_review, {}).then(function (r) {
            btn.disabled = false;
            toast(r.message || 'Submit failed', r.success);
        });
    });
    var exitBtn = document.getElementById('peExit');
    if (exitBtn) exitBtn.addEventListener('click', function () {
        post(EP.exit, {}).then(function (r) {
            location.href = (r && r.redirect) || '<?= esc($backUrl) ?>';
        });
    });

    // ---- SEO basics re-check -------------------------------------------------
    var recheckBtn = document.getElementById('peRecheck');
    if (recheckBtn && EP.seo_check) recheckBtn.addEventListener('click', function () {
        var btn = this; btn.disabled = true;
        var fd = new FormData();
        fd.append(CSRF.name, CSRF.hash);
        fd.append('content', JSON.stringify(content));
        fetch(EP.seo_check, { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                btn.disabled = false;
                if (!j.check) return;
                renderCheck(j.check);
                toast('Checklist updated', true);
            })
            .catch(function () { btn.disabled = false; });
    });
    function renderCheck(ch) {
        document.getElementById('peCheckCount').textContent = ch.done + ' of ' + ch.total;
        var ul = document.getElementById('peCheckList');
        ul.textContent = '';
        ch.items.forEach(function (ci) {
            var li = document.createElement('li');
            li.className = ci.pass ? 'pass' : 'fail';
            var pi = document.createElement('span');
            pi.className = 'pi';
            var ic = document.createElement('i');
            ic.className = 'fas ' + (ci.pass ? 'fa-check' : 'fa-circle');
            ic.style.fontSize = '9px';
            pi.appendChild(ic);
            var body = document.createElement('span');
            body.textContent = ci.label;
            if (!ci.pass && ci.next) {
                var pn = document.createElement('span');
                pn.className = 'pn';
                pn.textContent = ci.next;
                body.appendChild(pn);
            }
            li.appendChild(pi); li.appendChild(body);
            ul.appendChild(li);
        });
    }
})();
</script>
