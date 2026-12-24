<?php
/** Progressive builder — /create/{code}
 *  Left: 7-step form (each posts to /create/{code}/step and refreshes preview)
 *  Right: live iframe preview at /create/{code}/preview-content
 */
$code   = esc($draft['code']);
$c      = $draft['content'];
$step   = (int) $draft['step'];
$saved  = $draft['status'] !== 'active';
$savedJs = $saved ? '1' : '0'; // bools render '' in heredoc — must be explicit
$expiry = strtotime($draft['expires_at']);

$biz    = esc($c['branding']['business_name'] ?? $c['meta']['business_name'] ?? '');
$ind    = esc($c['meta']['industry'] ?? '');
$hl     = esc($c['hero']['headline'] ?? '');
$tag    = esc($c['branding']['tagline'] ?? '');
$color  = esc($c['branding']['primary_color'] ?? '#6366f1');
$logo   = esc($c['branding']['logo_url'] ?? '');
$ct     = $c['contact'] ?? [];
$owner     = esc($c['branding']['owner_name'] ?? '');
$ctEmail   = esc($ct['email'] ?? ($draft['email'] ?? ''));
$ctPhone   = esc($ct['phone'] ?? '');
$ctAddr    = esc($ct['address']['line1'] ?? '');
$ctCity    = esc($ct['city'] ?? '');
$ctState   = esc($ct['state'] ?? '');
$ctZip     = esc($ct['zip'] ?? '');
$ctHours   = esc($ct['hours'] ?? '');
$draftEmail = esc($draft['email'] ?? '');
$webAddr   = esc($draft['web_address'] ?? '');
$savedTxt  = $saved ? 'saved' : 'unsaved';
$tplName   = esc($tpl['name'] ?? 'Template');
$csrfToken = csrf_token();
$csrfHash  = csrf_hash();
$svcs   = $c['services']['items'] ?? [];
$testis = $c['testimonials']['items'] ?? [];
$why    = array_column($c['why_choose_us']['items'] ?? [], 'label');

$addonRows = '';
foreach ($addons as $a) {
    $price = $a['billing_cycle'] === 'one-time'
        ? '$' . number_format($a['price'], 0) . ' once'
        : '$' . number_format($a['price'], 0) . '/mo';
    $slug  = esc($a['slug']);
    $chk   = in_array($a['slug'], $draft['addons'], true) ? 'checked' : '';
    $addonRows .= "<label class='flex items-start gap-3 glass-light rounded-xl p-3 cursor-pointer'>
        <input type='checkbox' name='addons[]' value='{$slug}' {$chk} class='mt-1 w-4 h-4 accent-brand-500' style='width:auto'>
        <span><span class='font-semibold text-sm'>" . esc($a['name']) . "</span>
        <span class='text-brand-400 text-sm font-bold ml-1'>{$price}</span>
        <span class='block text-xs text-gray-500'>" . esc($a['description']) . "</span></span></label>";
}

$planRows = '';
// Outcome-led line under each plan — buyers pick the address they want,
// not an abstract tier name. Pro clearly says we register/connect the domain.
$planOutcomes = [
    'starter'  => 'Live instantly at a free kfdigitals.com web address.',
    'business' => 'Your own branded subdomain — looks professional in links and search.',
    'pro'      => 'Your business on your own domain — we register and connect it for you.',
];
$draftPlan = $draft['plan'] ?? \App\Services\SiteFeatures::planSlug($draft['hosting_tier'] ?? 'free');
foreach ($plans as $p) {
    $slugP   = esc($p['slug']);
    $sel     = $draftPlan === $p['slug'] ? 'checked' : '';
    $price   = $p['price_cents'] ? '$' . number_format($p['price_cents'] / 100, 0) . '/mo' : 'Free';
    $address = ['path' => 'kfdigitals.com/<b>you</b>', 'subdomain' => '<b>you</b>.kfdigitals.com', 'domain' => '<b>you</b>.com'];
    $outcome = esc($planOutcomes[$p['slug']] ?? $p['description']);
    $planRows .= "<label class='block glass-light rounded-xl p-4 cursor-pointer plan-card' data-tier='{$slugP}'>
        <div class='flex items-center gap-3'>
            <input type='radio' name='tier' value='{$slugP}' {$sel} class='w-4 h-4 accent-brand-500' style='width:auto'>
            <div class='flex-1'><div class='font-bold'>" . esc($p['name']) . " <span class='text-brand-400'>{$price}</span></div>
            <div class='text-xs text-gray-400'>{$outcome}</div>
            <div class='text-xs text-gray-500'>" . esc($p['description']) . "</div></div>
        </div>
        <div class='mt-2 text-xs font-mono text-gray-400'>{$address[$p['address_type']]}</div>
    </label>";
}

$svcRows = '';
foreach (array_pad($svcs, 3, ['title' => '', 'description' => '']) as $s) {
    $svcRows .= '<div class="grid grid-cols-1 gap-2 mb-2"><input name="svc_title[]" placeholder="Service name" value="' . esc($s['title'] ?? '') . '"><textarea name="svc_desc[]" rows="2" placeholder="Short description">' . esc($s['description'] ?? '') . '</textarea></div>';
}
$testiRows = '';
foreach (array_pad($testis, 2, ['name' => '', 'text' => '']) as $t) {
    $testiRows .= '<div class="grid grid-cols-1 gap-2 mb-2"><input name="t_name[]" placeholder="Customer name" value="' . esc($t['name'] ?? '') . '"><textarea name="t_text[]" rows="2" placeholder="What they said about you">' . esc($t['text'] ?? '') . '</textarea></div>';
}
$whyRows = '';
foreach (array_pad($why, 3, '') as $w) {
    $whyRows .= '<input name="why_item[]" placeholder="e.g. 15+ years experience" value="' . esc($w) . '" class="mb-2">';
}

// Capability-gated fields — only shown when the selected template renders them.
$caps        = $caps ?? ['kicker' => false, 'testimonials' => false, 'why_choose_us' => false];
$kickerRow   = '';
if (!empty($caps['kicker'])) {
    $kicker = esc($c['hero']['tagline'] ?? '');
    $kickerRow = '<label class="field-label mt-3">Small label above headline <span class="text-gray-600 font-normal">(optional)</span></label>'
        . '<input name="hero_kicker" value="' . $kicker . '" placeholder="e.g. Award-winning since 2005">';
}
$extrasBlock = '';
if (!empty($caps['testimonials']) || !empty($caps['why_choose_us'])) {
    $testiHtml = !empty($caps['testimonials'])
        ? '<div class="field-label mt-3">Testimonials</div><div id="testiList">' . $testiRows . '</div>' : '';
    $whyHtml = !empty($caps['why_choose_us'])
        ? '<div class="field-label mt-4">Why choose you?</div>' . $whyRows : '';
    $extrasBlock = '<details class="mt-4 rounded-xl border border-white/10">'
        . '<summary class="cursor-pointer px-4 py-3 text-sm text-gray-400 select-none"><i class="fas fa-plus mr-2 text-brand-400"></i>Optional — social proof</summary>'
        . '<fieldset data-sstep="6" class="px-4 pb-4">' . $testiHtml . $whyHtml . '</fieldset></details>';
}
?>
<?= view('funnel/layout', [
    'title' => 'Build Your Website | KF Digitals',
    'body' => <<<HTML
<div class="h-screen flex flex-col overflow-hidden">
  <!-- Top bar -->
  <nav class="bg-surface-900/95 border-b border-white/10 px-4 h-14 flex items-center justify-between shrink-0">
    <a href="/templates" class="flex items-center gap-2 font-bold"><div class="w-8 h-8 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-xs"></i></div><span class="hidden sm:inline">KF Digitals</span></a>
    <div class="text-sm text-gray-400">{$tpl['name']} · <span id="expiryNote" class="text-amber-400"></span></div>
    <div id="saveState" class="text-xs text-gray-500"><i class="fas fa-circle-notch fa-spin hidden"></i><span id="saveText">{$biz}</span></div>
  </nav>

  <div class="flex-1 flex overflow-hidden">
    <!-- Form column -->
    <div class="w-full lg:w-[420px] xl:w-[480px] overflow-y-auto bg-surface-900 border-r border-white/10 shrink-0 p-5" id="formCol">
      <div class="flex gap-1 mb-5" id="stepDots"></div>

      <!-- STEP 1: business identity -->
      <section class="step" data-step="1">
        <h2 class="text-xl font-bold mb-1">What's your business called?</h2>
        <p class="text-sm text-gray-500 mb-4">We'll put it right on your website.</p>
        <fieldset data-sstep="1">
        <label class="field-label">Business name</label>
        <input name="business_name" value="{$biz}" placeholder="e.g. Smith & Sons Plumbing" autofocus>
        <label class="field-label mt-3">Industry</label>
        <input name="industry" value="{$ind}" placeholder="e.g. Plumbing, Legal, Salon">
        </fieldset>
        <button class="nextBtn mt-5 w-full py-3 rounded-xl gradient-accent font-semibold">Continue →</button>
      </section>

      <!-- STEP 2: branding -->
      <section class="step hidden" data-step="2">
        <h2 class="text-xl font-bold mb-1">Make it yours</h2>
        <p class="text-sm text-gray-500 mb-4">Tagline, headline and brand color.</p>
        <fieldset data-sstep="2">
        <label class="field-label">Tagline</label>
        <input name="tagline" value="{$tag}" placeholder="e.g. Fast, honest plumbing since 1998">
        <label class="field-label mt-3">Hero headline <span class="text-gray-600 font-normal">(optional)</span></label>
        <input name="headline" value="{$hl}" placeholder="e.g. Your Neighborhood Plumbing Experts">
        <label class="field-label mt-3">Brand color</label>
        <input type="color" name="primary_color" value="{$color}" class="h-11 p-1 cursor-pointer">
        <label class="field-label mt-3">Logo URL <span class="text-gray-600 font-normal">(optional)</span></label>
        <input name="logo_url" value="{$logo}" placeholder="https://…/logo.png">
        {$kickerRow}
        </fieldset>
        <div class="flex gap-2 mt-5"><button class="backBtn flex-1 py-3 rounded-xl border border-white/15 text-gray-300">← Back</button><button class="nextBtn flex-1 py-3 rounded-xl gradient-accent font-semibold">Continue →</button></div>
      </section>

      <!-- STEP 3: services -->
      <section class="step hidden" data-step="3">
        <h2 class="text-xl font-bold mb-1">What do you offer?</h2>
        <p class="text-sm text-gray-500 mb-4">Add your main services — up to 6.</p>
        <fieldset data-sstep="3">
        <div id="svcList">{$svcRows}</div>
        <button id="addSvc" class="text-sm text-brand-400 hover:text-brand-300"><i class="fas fa-plus mr-1"></i>Add service</button>
        </fieldset>
        <div class="flex gap-2 mt-5"><button class="backBtn flex-1 py-3 rounded-xl border border-white/15 text-gray-300">← Back</button><button class="nextBtn flex-1 py-3 rounded-xl gradient-accent font-semibold">Continue →</button></div>
      </section>

      <!-- STEP 4: email gate -->
      <section class="step hidden" data-step="4">
        <div class="text-center py-4">
          <div class="w-14 h-14 mx-auto rounded-2xl gradient-accent flex items-center justify-center mb-4"><i class="fas fa-bookmark text-xl"></i></div>
          <h2 class="text-xl font-bold mb-1">Looking good!</h2>
          <p class="text-sm text-gray-400 mb-5">Save your progress — we'll email you a link back to your site-in-progress. Unsaved drafts expire in 24 hours.</p>
          <input type="email" name="email" value="{$draftEmail}" placeholder="you@business.com" class="mb-3">
          <label class="flex items-start gap-2 text-xs text-gray-500 text-left mb-4"><input type="checkbox" name="consent" class="mt-0.5 accent-brand-500" style="width:auto">Email me tips and offers about my website. (optional)</label>
          <button id="saveBtn" class="w-full py-3 rounded-xl gradient-accent font-semibold"><i class="fas fa-bookmark mr-1"></i> Save &amp; Continue</button>
          <button class="skipSave mt-3 text-xs text-gray-500 hover:text-gray-300">skip for now — I might lose my progress</button>
          <div><button class="backBtn mt-3 text-xs text-gray-500 hover:text-gray-300">← back</button></div>
        </div>
      </section>

      <!-- STEP 5: contact + optional extras (merged — fields post under sstep 5 and 6) -->
      <section class="step hidden" data-step="5">
        <h2 class="text-xl font-bold mb-1">How do customers reach you?</h2>
        <p class="text-sm text-gray-500 mb-4">These appear on your contact section. Everything here is optional.</p>
        <fieldset data-sstep="5">
        <div class="grid grid-cols-2 gap-2 mb-2"><input name="owner_name" placeholder="Your name" value="{$owner}"><input name="phone" placeholder="Phone" value="{$ctPhone}"></div>
        <input name="email" class="mb-2" placeholder="Public email" value="{$ctEmail}">
        <input name="address" class="mb-2" placeholder="Street address" value="{$ctAddr}">
        <div class="grid grid-cols-3 gap-2 mb-2"><input name="city" placeholder="City" value="{$ctCity}"><input name="state" placeholder="ST" maxlength="2" value="{$ctState}"><input name="zip" placeholder="ZIP" value="{$ctZip}"></div>
        <input name="hours" placeholder="Hours (e.g. Mon–Fri 8am–6pm)" value="{$ctHours}">
        </fieldset>
        {$extrasBlock}
        <div class="flex gap-2 mt-5"><button class="backBtn flex-1 py-3 rounded-xl border border-white/15 text-gray-300">← Back</button><button class="nextBtn flex-1 py-3 rounded-xl gradient-accent font-semibold">Continue →</button></div>
        <button class="skipExtras mt-3 text-xs text-gray-500 hover:text-gray-300">skip — I'll add these later</button>
      </section>

      <!-- STEP 6 (final): web address + add-ons — no fieldset, saved via /address on checkout -->
      <section class="step hidden" data-step="6">
        <h2 class="text-xl font-bold mb-1">Pick your web address</h2>
        <p class="text-sm text-gray-500 mb-4">Start free, upgrade anytime.</p>
        <div class="space-y-3 mb-5">{$planRows}</div>
        <div id="addressPicker" class="mb-5">
          <label class="field-label" id="addressLabel">Choose your page name</label>
          <div class="flex items-center gap-2">
            <span class="text-gray-500 text-sm font-mono" id="addressPrefix">kfdigitals.com/</span>
            <input name="web_address" id="webAddress" value="{$webAddr}" placeholder="yourbusiness" class="flex-1 font-mono">
          </div>
          <div id="availNote" class="text-xs mt-1 h-4"></div>
        </div>
        <div class="field-label">Optional add-ons</div>
        <div class="space-y-2 mb-4">{$addonRows}</div>
        <!-- Live order summary — refreshes from /create/{code}/quote on every pick -->
        <div class="glass rounded-xl p-4 mb-4" id="quoteBox">
          <div class="field-label mb-2">Your order</div>
          <div id="quoteLines" class="text-sm space-y-1"><div class="text-gray-500">Calculating…</div></div>
          <div class="border-t border-white/10 mt-3 pt-3 space-y-1">
            <div class="flex justify-between"><span class="text-gray-400 text-sm">Due today</span><span id="qDue" class="text-xl font-bold text-brand-300">—</span></div>
            <div class="flex justify-between text-sm"><span class="text-gray-500">Then monthly</span><span id="qMo" class="text-gray-300 font-semibold">—</span></div>
            <div class="flex justify-between text-xs"><span class="text-gray-600">First-year total</span><span id="qYr" class="text-gray-500">—</span></div>
          </div>
        </div>
        <div class="flex gap-2"><button class="backBtn flex-1 py-3 rounded-xl border border-white/15 text-gray-300">← Back</button><button id="toCheckout" class="flex-1 py-4 rounded-xl bg-green-500 hover:bg-green-600 font-bold text-lg"><i class="fas fa-lock mr-2"></i>Review &amp; Checkout</button></div>
      </section>
    </div>

    <!-- Live preview column -->
    <div class="flex-1 relative bg-surface-800">
      <div class="absolute top-3 left-1/2 -translate-x-1/2 z-10 glass px-4 py-1.5 rounded-full text-xs text-gray-300"><i class="fas fa-eye mr-1 text-brand-400"></i> Live preview — updates as you type</div>
      <iframe id="pv" src="/create/{$code}/preview-content" class="w-full h-full border-0 bg-white"></iframe>
    </div>
  </div>
</div>

<!-- Exit-intent modal -->
<div id="exitModal" class="fixed inset-0 z-[999] hidden items-center justify-center bg-black/70 backdrop-blur-sm">
  <div class="glass rounded-2xl p-8 max-w-md mx-4 text-center">
    <h3 class="text-2xl font-bold mb-2">Don't lose your website</h3>
    <p class="text-gray-400 text-sm mb-6">Your progress is only saved if you leave your email — or buy now.</p>
    <button onclick="exitAction('buy')" class="w-full py-3 rounded-xl bg-green-500 font-bold mb-2 hover:bg-green-600">Buy it now</button>
    <button onclick="exitAction('save')" class="w-full py-3 rounded-xl gradient-accent font-semibold mb-2">Save my progress</button>
    <button onclick="exitAction('lose')" class="text-xs text-gray-500 hover:text-gray-300">lose my progress</button>
  </div>
</div>

<script>
const CODE = '{$code}';
// draft.step holds content-steps (1-7); slides are now 6 (5+6 merged, 7→6).
const STEP_TO_SLIDE = {1:1,2:2,3:3,4:4,5:5,6:5,7:6};
const START_STEP = STEP_TO_SLIDE[Math.min(Math.max({$step}, 1), 7)] || 1;
let step = START_STEP;
const TOTAL = 6;
const pv = document.getElementById('pv');
let pvTimer, dirty = false;

// ---- step nav ----
const dots = document.getElementById('stepDots');
for (let i = 1; i <= TOTAL; i++) {
  const d = document.createElement('div');
  d.className = 'flex-1 h-1.5 rounded-full bg-white/10 transition-colors';
  d.id = 'dot' + i;
  dots.appendChild(d);
}
function track(evt, meta) {
  const fd = new FormData();
  fd.append('{$csrfToken}', CSRF);
  fd.append('event', evt); fd.append('code', CODE);
  if (meta && meta.step) fd.append('step', meta.step);
  for (const [k, v] of Object.entries(meta || {})) if (k !== 'step') fd.append('meta[' + k + ']', v);
  fetch('/track', {method: 'POST', body: fd}).catch(() => {});
}
function showStep(n) {
  step = n;
  document.querySelectorAll('.step').forEach(s => s.classList.toggle('hidden', +s.dataset.step !== n));
  for (let i = 1; i <= TOTAL; i++) document.getElementById('dot' + i).className = 'flex-1 h-1.5 rounded-full transition-colors ' + (i <= n ? 'gradient-accent' : 'bg-white/10');
  document.querySelector('.step[data-step="' + n + '"] input, .step[data-step="' + n + '"] textarea')?.focus();
  track('builder_step_viewed', {step: n});
  if (n === TOTAL) track('pricing_viewed');
}
const CSRF = '{$csrfHash}';
async function post(path, data) {
  const fd = new FormData();
  fd.append('{$csrfToken}', CSRF);
  for (const [k, v] of Object.entries(data)) {
    if (Array.isArray(v)) v.forEach(x => fd.append(k, x)); else fd.append(k, v);
  }
  const r = await fetch('/create/' + CODE + '/' + path, {method: 'POST', body: fd});
  return r.json();
}
function collect(stepEl) {
  const data = {};
  stepEl.querySelectorAll('input,textarea').forEach(el => {
    if (!el.name) return;
    if (el.type === 'checkbox' || el.type === 'radio') { if (!el.checked) return; }
    if (el.name.endsWith('[]')) { (data[el.name] = data[el.name] || []).push(el.value); }
    else data[el.name] = el.value;
  });
  return data;
}
async function saveCurrent() {
  const el = document.querySelector('.step[data-step="' + step + '"]');
  if (!el) return;
  const fss = el.querySelectorAll('fieldset[data-sstep]');
  if (!fss.length) return; // slides without fieldsets (email gate, checkout) post elsewhere
  document.getElementById('saveText').textContent = 'Saving…';
  let ok = true;
  for (const fs of fss) {
    const res = await post('step', Object.assign({step: +fs.dataset.sstep}, collect(fs)));
    ok = ok && !!res.success;
  }
  document.getElementById('saveText').textContent = ok ? 'Saved ✓' : 'Save failed';
  pv.contentWindow.location.reload();
  dirty = false;
}
document.querySelectorAll('.nextBtn').forEach(b => b.onclick = async () => {
  if (step === 1) {
    const bn = document.querySelector('input[name="business_name"]').value.trim();
    if (!bn) { document.querySelector('input[name="business_name"]').style.borderColor = '#ef4444'; return; }
  }
  if (step === 4) { doSave(true).then(ok => { if (ok !== false) showStep(5); }); return; }
  await saveCurrent();
  showStep(step + 1);
});
document.querySelectorAll('.backBtn').forEach(b => b.onclick = () => showStep(step - 1));
document.getElementById('addSvc').onclick = () => {
  if (document.querySelectorAll('#svcList > div').length >= 6) return;
  const d = document.createElement('div');
  d.className = 'grid grid-cols-1 gap-2 mb-2';
  d.innerHTML = '<input name="svc_title[]" placeholder="Service name"><textarea name="svc_desc[]" rows="2" placeholder="Short description"></textarea>';
  document.getElementById('svcList').appendChild(d);
};

// ---- email gate ----
async function doSave(showErrors) {
  const email = document.querySelector('section[data-step="4"] input[name="email"]').value.trim();
  const consent = document.querySelector('section[data-step="4"] input[name="consent"]').checked ? 1 : 0;
  const r = await post('save', {email, consent});
  if (!r.success) { if (showErrors) document.querySelector('section[data-step="4"] input[name="email"]').style.borderColor = '#ef4444'; return false; }
  return true;
}
document.getElementById('saveBtn').onclick = async () => { if (await doSave(true)) showStep(5); };
document.querySelector('.skipSave').onclick = () => showStep(5);
document.querySelector('.skipExtras').onclick = () => showStep(6);

// ---- step 7: tier + address ----
const prefixes = {starter: 'kfdigitals.com/', business: '', pro: ''};
document.querySelectorAll('input[name="tier"]').forEach(r => r.onchange = () => {
  const t = r.value;
  document.getElementById('addressPrefix').textContent = prefixes[t] ?? '';
  document.getElementById('addressLabel').textContent = t === 'pro' ? 'Your domain' : 'Choose your page name';
  document.getElementById('webAddress').placeholder = t === 'pro' ? 'yourbusiness.com' : 'yourbusiness';
  track('plan_selected', {tier: t});
  refreshQuote();
});

// ---- live order quote ----
const escQ = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let quoteTimer;
async function refreshQuote() {
  const tier = document.querySelector('input[name="tier"]:checked')?.value || 'starter';
  const addons = [...document.querySelectorAll('input[name="addons[]"]:checked')].map(a => a.value);
  try {
    const q = await post('quote', {tier, 'addons[]': addons});
    if (!q.success) return;
    const rows = q.one_time.map(i => '<div class="flex justify-between"><span class="text-gray-300">' + escQ(i.label) + '</span><span>' + escQ(i.price) + ' once</span></div>')
        .concat(q.recurring.map(i => '<div class="flex justify-between"><span class="text-gray-400">' + escQ(i.label) + '</span><span class="text-gray-400">' + escQ(i.price) + '/mo</span></div>'));
    document.getElementById('quoteLines').innerHTML = rows.join('');
    document.getElementById('qDue').textContent = q.due_today;
    document.getElementById('qMo').textContent  = q.then_monthly + '/mo';
    document.getElementById('qYr').textContent  = q.first_year;
  } catch (e) { /* keep last good quote */ }
}
function queueQuote() { clearTimeout(quoteTimer); quoteTimer = setTimeout(refreshQuote, 250); }
document.querySelectorAll('input[name="addons[]"]').forEach(a => a.addEventListener('change', () => {
  track(a.checked ? 'addon_selected' : 'addon_removed', {addon: a.value});
  queueQuote();
}));
// Only fetch once the buyer actually reaches the final slide.
const _showStep = showStep;
showStep = function (n) { _showStep(n); if (n === TOTAL) refreshQuote(); };
let availTimer;
document.getElementById('webAddress').addEventListener('input', e => {
  clearTimeout(availTimer);
  const v = e.target.value.trim();
  const note = document.getElementById('availNote');
  const tier = document.querySelector('input[name="tier"]:checked')?.value || 'starter';
  if (tier === 'pro') { note.textContent = ''; return; }
  if (v.length < 3) { note.textContent = ''; return; }
  availTimer = setTimeout(async () => {
    const r = await fetch('/create/' + CODE + '/check/' + encodeURIComponent(v)).then(x => x.json());
    note.textContent = r.available ? '✓ available' : '✗ taken — try another';
    note.className = 'text-xs mt-1 h-4 ' + (r.available ? 'text-green-400' : 'text-red-400');
  }, 350);
});
document.getElementById('toCheckout').onclick = async () => {
  const tier = document.querySelector('input[name="tier"]:checked')?.value || 'starter';
  const address = document.getElementById('webAddress').value.trim();
  const addons = [...document.querySelectorAll('input[name="addons[]"]:checked')].map(a => a.value);
  const r = await post('address', {tier, address, 'addons[]': addons});
  if (r.success) { allowLeave = true; location.href = r.checkout; }
  else { const n = document.getElementById('availNote'); n.textContent = r.message; n.className = 'text-xs mt-1 h-4 text-red-400'; }
};

// ---- live typing → debounced preview refresh ----
document.getElementById('formCol').addEventListener('input', () => {
  dirty = true;
  clearTimeout(pvTimer);
  pvTimer = setTimeout(saveCurrent, 900);
});

// ---- expiry countdown ----
const expiry = {$expiry} * 1000;
function tick() {
  const ms = expiry - Date.now();
  if (ms <= 0) { document.getElementById('expiryNote').textContent = 'expired'; return; }
  const h = Math.floor(ms / 3.6e6), m = Math.floor(ms % 3.6e6 / 6e4);
  document.getElementById('expiryNote').textContent = ({$savedJs} ? 'saved' : 'unsaved') + ' · ' + (h > 0 ? h + 'h ' : '') + m + 'm left';
}
tick(); setInterval(tick, 60000);

// ---- exit intent — real window-leave only, 15s dwell, once per draft per 24h ----
const EXIT_DWELL_MS = 15000;
const EXIT_COOLDOWN_KEY = 'kf_exit_shown_' + CODE;
const loadAt = Date.now();
let exitShown = false;
let pendingNav = null, allowLeave = false;
function openExitModal(nav) {
  pendingNav = nav || null;
  document.getElementById('exitModal').classList.replace('hidden', 'flex');
  track('exit_intercepted');
}
document.addEventListener('mouseout', e => {
  if (e.relatedTarget) return;                       // bubbled child→child crossing (incl. iframe) — not leaving
  if (e.clientY > 8) return;                          // only exits toward the tab bar (top edge)
  if (exitShown || {$savedJs} || allowLeave) return;
  if (Date.now() - loadAt < EXIT_DWELL_MS) return;
  if (+localStorage.getItem(EXIT_COOLDOWN_KEY) > Date.now() - 864e5) return;
  exitShown = true;
  localStorage.setItem(EXIT_COOLDOWN_KEY, Date.now());
  openExitModal();
});
// Intercept in-page links that leave the builder (logo home etc.) — unsaved
// drafts see the save/buy modal first.
document.querySelectorAll('a[href]').forEach(a => {
  a.addEventListener('click', e => {
    const href = a.getAttribute('href') || '';
    if (!href || href.startsWith('/create/') || href.startsWith('#')) return;
    if ({$savedJs} || allowLeave) return;
    e.preventDefault();
    openExitModal(a.href);
  });
});
// Real tab close / refresh / browser-back — browsers only allow the native prompt.
window.addEventListener('beforeunload', e => {
  if ({$savedJs} || allowLeave) return;
  e.preventDefault();
  e.returnValue = '';
});
function exitAction(a) {
  document.getElementById('exitModal').classList.replace('flex', 'hidden');
  if (a === 'save') { showStep(4); }
  if (a === 'buy')  { showStep(TOTAL); }
  if (a === 'lose' && pendingNav) { allowLeave = true; location.href = pendingNav; }
}

showStep(START_STEP);
</script>
HTML
]) ?>
