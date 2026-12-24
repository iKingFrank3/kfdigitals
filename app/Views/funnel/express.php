<?php
/** Express builder (variant B) — 3 stages behind ?v=express / FEATURE_EXPRESS:
 *   1 · Basics      (name, industry prefilled, 1 service, optional tagline)
 *   2 · Preview     (live preview + collapsible optional sections + email save)
 *   3 · Plan & go   (address tier, add-ons, live quote → checkout)
 *  Posts to the SAME endpoints as the 7-step builder (step/save/address/quote/
 *  check) — each step's fields live in a <fieldset data-sstep="N"> so
 *  stepToContent's per-step mapping is untouched.
 */
$code   = esc($draft['code']);
$c      = $draft['content'];
$step   = (int) $draft['step'];
$saved  = $draft['status'] !== 'active';
$savedJs = $saved ? '1' : '0'; // bools render '' in heredoc — must be explicit
$expiry = strtotime($draft['expires_at']);

$biz    = esc($c['branding']['business_name'] ?? $c['meta']['business_name'] ?? '');
// Industry prefilled from the chosen template — confirmed, not typed.
$ind    = esc($c['meta']['industry'] ?? ($tpl['industry_name'] ?? ''));
$tag    = esc($c['branding']['tagline'] ?? '');
$color  = esc($c['branding']['primary_color'] ?? '#6366f1');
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
$tplName   = esc($tpl['name'] ?? 'Template');
$csrfToken = csrf_token();
$csrfHash  = csrf_hash();
$svcs   = $c['services']['items'] ?? [];
$testis = $c['testimonials']['items'] ?? [];
$why    = array_column($c['why_choose_us']['items'] ?? [], 'label');
$svc1Title = esc($svcs[0]['title'] ?? '');
$svc1Desc  = esc($svcs[0]['description'] ?? '');

// Map stored step (legacy 1–7 scale) onto an express stage.
$stage = $step >= 7 ? 3 : ($step >= 4 ? 2 : 1);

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

$planOutcomes = [
    'starter'  => 'Live instantly at a free kfdigitals.com web address.',
    'business' => 'Your own branded subdomain — looks professional in links and search.',
    'pro'      => 'Your business on your own domain — we register and connect it for you.',
];
$planRows = '';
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
foreach (array_slice($svcs, 0, 6) as $s) {
    $svcRows .= '<div class="grid grid-cols-1 gap-2 mb-2"><input name="svc_title[]" placeholder="Service name" value="' . esc($s['title'] ?? '') . '"><textarea name="svc_desc[]" rows="2" placeholder="Short description">' . esc($s['description'] ?? '') . '</textarea></div>';
}
if ($svcRows === '') {
    $svcRows = '<div class="grid grid-cols-1 gap-2 mb-2"><input name="svc_title[]" placeholder="Service name"><textarea name="svc_desc[]" rows="2" placeholder="Short description"></textarea></div>';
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
$kickerInput = '';
if (!empty($caps['kicker'])) {
    $kickerInput = '<input name="hero_kicker" value="' . esc($c['hero']['tagline'] ?? '')
        . '" placeholder="Label above headline (optional)" class="mt-2">';
}
$extrasBlock = '';
if (!empty($caps['testimonials']) || !empty($caps['why_choose_us'])) {
    $testiHtml = !empty($caps['testimonials']) ? '<div id="testiList">' . $testiRows . '</div>' : '';
    $whyHtml   = !empty($caps['why_choose_us']) ? '<div class="mt-3">' . $whyRows . '</div>' : '';
    $extrasBlock = '<details class="glass-light rounded-xl p-3 mb-3">'
        . '<summary class="font-semibold text-sm cursor-pointer"><i class="fas fa-star text-brand-400 mr-2"></i>Testimonials &amp; reasons to choose you</summary>'
        . '<fieldset data-sstep="6" class="mt-3">' . $testiHtml . $whyHtml . '</fieldset></details>';
}
?>
<?= view('funnel/layout', [
    'title' => 'Build Your Website | KF Digitals',
    'body' => <<<HTML
<div class="h-screen flex flex-col overflow-hidden">
  <nav class="bg-surface-900/95 border-b border-white/10 px-4 h-14 flex items-center justify-between shrink-0">
    <a href="/templates" class="flex items-center gap-2 font-bold"><div class="w-8 h-8 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-xs"></i></div><span class="hidden sm:inline">KF Digitals</span></a>
    <div class="text-sm text-gray-400">{$tplName} · <span id="expiryNote" class="text-amber-400"></span></div>
    <div class="flex items-center gap-3">
      <button id="pvToggle" class="lg:hidden text-xs px-3 py-1.5 rounded-lg border border-white/15 text-gray-300"><i class="fas fa-eye mr-1"></i>Preview</button>
      <div class="text-xs text-gray-500"><span id="saveText">{$biz}</span></div>
    </div>
  </nav>

  <div class="flex-1 flex overflow-hidden">
    <div class="w-full lg:w-[440px] overflow-y-auto bg-surface-900 border-r border-white/10 shrink-0 p-5" id="formCol">
      <div class="flex gap-1 mb-5" id="stageDots"></div>

      <!-- STAGE 1: basics -->
      <section class="stage" data-stage="1">
        <h2 class="text-xl font-bold mb-1">What's your business called?</h2>
        <p class="text-sm text-gray-500 mb-4">Watch it appear on your site instantly.</p>
        <fieldset data-sstep="1">
          <label class="field-label">Business name</label>
          <input name="business_name" value="{$biz}" placeholder="e.g. Smith & Sons Plumbing" autofocus>
          <label class="field-label mt-3">Industry</label>
          <input name="industry" value="{$ind}" placeholder="e.g. Plumbing, Legal, Salon">
        </fieldset>
        <fieldset data-sstep="3" class="mt-4">
          <label class="field-label">One thing you do</label>
          <input name="svc_title[]" value="{$svc1Title}" placeholder="e.g. Emergency repairs">
          <input type="hidden" name="svc_desc[]" value="{$svc1Desc}">
        </fieldset>
        <details class="mt-3">
          <summary class="text-sm text-brand-400 cursor-pointer">Add a tagline <span class="text-gray-600">(optional)</span></summary>
          <fieldset data-sstep="2" class="mt-2">
            <input name="tagline" value="{$tag}" placeholder="e.g. Fast, honest plumbing since 1998">
            <input type="hidden" name="primary_color" value="{$color}">
            {$kickerInput}
          </fieldset>
        </details>
        <button class="nextBtn mt-6 w-full py-4 rounded-xl gradient-accent font-bold text-lg">See it live →</button>
      </section>

      <!-- STAGE 2: preview-first + optional sections + inline email save -->
      <section class="stage hidden" data-stage="2">
        <h2 class="text-xl font-bold mb-1">That's your website</h2>
        <p class="text-sm text-gray-500 mb-4">Flesh it out below — everything is optional.</p>

        <details class="glass-light rounded-xl p-3 mb-3" open>
          <summary class="font-semibold text-sm cursor-pointer"><i class="fas fa-bookmark text-brand-400 mr-2"></i>Save my site <span class="text-gray-500 font-normal">— get a link to finish later</span></summary>
          <div class="mt-3">
            <input type="email" name="email" id="saveEmail" value="{$draftEmail}" placeholder="you@business.com" class="mb-2">
            <label class="flex items-start gap-2 text-xs text-gray-500 mb-2"><input type="checkbox" name="consent" id="saveConsent" class="mt-0.5 accent-brand-500" style="width:auto">Email me tips and offers about my website. (optional)</label>
            <button id="saveBtn" type="button" class="w-full py-2.5 rounded-xl gradient-accent font-semibold text-sm">Email me my link</button>
            <div id="saveNote" class="text-xs h-4 mt-1"></div>
          </div>
        </details>

        <details class="glass-light rounded-xl p-3 mb-3">
          <summary class="font-semibold text-sm cursor-pointer"><i class="fas fa-address-book text-brand-400 mr-2"></i>Contact details</summary>
          <fieldset data-sstep="5" class="mt-3">
            <div class="grid grid-cols-2 gap-2 mb-2"><input name="owner_name" placeholder="Your name" value="{$owner}"><input name="phone" placeholder="Phone" value="{$ctPhone}"></div>
            <input name="email" class="mb-2" placeholder="Public email" value="{$ctEmail}">
            <input name="address" class="mb-2" placeholder="Street address" value="{$ctAddr}">
            <div class="grid grid-cols-3 gap-2 mb-2"><input name="city" placeholder="City" value="{$ctCity}"><input name="state" placeholder="ST" maxlength="2" value="{$ctState}"><input name="zip" placeholder="ZIP" value="{$ctZip}"></div>
            <input name="hours" placeholder="Hours (e.g. Mon–Fri 8am–6pm)" value="{$ctHours}">
          </fieldset>
        </details>

        <details class="glass-light rounded-xl p-3 mb-3">
          <summary class="font-semibold text-sm cursor-pointer"><i class="fas fa-list text-brand-400 mr-2"></i>More services</summary>
          <fieldset data-sstep="3" class="mt-3"><div id="svcList">{$svcRows}</div>
            <button id="addSvc" type="button" class="text-sm text-brand-400"><i class="fas fa-plus mr-1"></i>Add service</button>
          </fieldset>
        </details>

        {$extrasBlock}

        <div class="flex gap-2 mt-5"><button class="backBtn flex-1 py-3 rounded-xl border border-white/15 text-gray-300">← Back</button><button class="nextBtn flex-1 py-3 rounded-xl gradient-accent font-bold">Pick my address →</button></div>
      </section>

      <!-- STAGE 3: plan & launch -->
      <section class="stage hidden" data-stage="3">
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
        <div class="glass rounded-xl p-4 mb-4" id="quoteBox">
          <div class="field-label mb-2">Your order</div>
          <div id="quoteLines" class="text-sm space-y-1"><div class="text-gray-500">Calculating…</div></div>
          <div class="border-t border-white/10 mt-3 pt-3 space-y-1">
            <div class="flex justify-between"><span class="text-gray-400 text-sm">Due today</span><span id="qDue" class="text-xl font-bold text-brand-300">—</span></div>
            <div class="flex justify-between text-sm"><span class="text-gray-500">Then monthly</span><span id="qMo" class="text-gray-300 font-semibold">—</span></div>
            <div class="flex justify-between text-xs"><span class="text-gray-600">First-year total</span><span id="qYr" class="text-gray-500">—</span></div>
          </div>
        </div>
        <div class="flex gap-2"><button class="backBtn flex-1 py-3 rounded-xl border border-white/15 text-gray-300">← Back</button><button id="toCheckout" class="flex-1 py-4 rounded-xl bg-green-500 hover:bg-green-600 font-bold text-lg"><i class="fas fa-lock mr-2"></i>Checkout</button></div>
      </section>
    </div>

    <div class="flex-1 relative bg-surface-800" id="pvCol">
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
const START_STAGE = {$stage};
let stage = START_STAGE;
const pv = document.getElementById('pv');
const pvCol = document.getElementById('pvCol');
let pvTimer, saveSeq = 0;

// Mobile: preview column is overlay — toggle via button, hidden by default.
function isMobile() { return window.innerWidth < 1024; }
function applyPvLayout() {
  if (isMobile()) {
    pvCol.classList.add('hidden');
    pvCol.style.position = 'fixed'; pvCol.style.inset = '0'; pvCol.style.zIndex = '40';
  } else {
    pvCol.classList.remove('hidden');
    pvCol.style.position = ''; pvCol.style.inset = ''; pvCol.style.zIndex = '';
  }
}
applyPvLayout();
window.addEventListener('resize', applyPvLayout);
document.getElementById('pvToggle').onclick = () => {
  const showing = !pvCol.classList.contains('hidden');
  if (showing) { pvCol.classList.add('hidden'); document.getElementById('pvToggle').innerHTML = '<i class="fas fa-eye mr-1"></i>Preview'; }
  else { pvCol.classList.remove('hidden'); document.getElementById('pvToggle').innerHTML = '<i class="fas fa-times mr-1"></i>Close'; }
};

// ---- stage nav ----
const dots = document.getElementById('stageDots');
for (let i = 1; i <= 3; i++) {
  const d = document.createElement('div');
  d.className = 'flex-1 h-1.5 rounded-full bg-white/10 transition-colors';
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
function showStage(n) {
  stage = n;
  document.querySelectorAll('.stage').forEach(s => s.classList.toggle('hidden', +s.dataset.stage !== n));
  [...dots.children].forEach((d, i) => d.className = 'flex-1 h-1.5 rounded-full transition-colors ' + (i < n ? 'gradient-accent' : 'bg-white/10'));
  if (isMobile()) pvCol.classList.add('hidden');
  if (n === 2 && isMobile()) { pvCol.classList.remove('hidden'); document.getElementById('pvToggle').innerHTML = '<i class="fas fa-times mr-1"></i>Close'; }
  if (n === 3) refreshQuote();
  track('builder_step_viewed', {step: n === 1 ? 1 : n === 2 ? 5 : 7});
  if (n === 3) track('pricing_viewed');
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
function collect(el) {
  const data = {};
  el.querySelectorAll('input,textarea').forEach(el2 => {
    if (!el2.name) return;
    if ((el2.type === 'checkbox' || el2.type === 'radio') && !el2.checked) return;
    if (el2.name.endsWith('[]')) { (data[el2.name] = data[el2.name] || []).push(el2.value); }
    else data[el2.name] = el2.value;
  });
  return data;
}
// Save every fieldset in the visible stage, grouped by its step number so
// stepToContent maps each field exactly like the 7-step builder.
let saving = false;
async function saveCurrent() {
  const my = ++saveSeq;
  if (saving) return;
  saving = true;
  const el = document.querySelector('.stage[data-stage="' + stage + '"]');
  if (!el) { saving = false; return; }
  document.getElementById('saveText').textContent = 'Saving…';
  for (const fs of el.querySelectorAll('fieldset[data-sstep]')) {
    if (my !== saveSeq) break;               // a newer save superseded this one
    await post('step', Object.assign({step: +fs.dataset.sstep}, collect(fs)));
  }
  if (my === saveSeq) {
    document.getElementById('saveText').textContent = 'Saved ✓';
    pv.contentWindow.location.reload();
  }
  saving = false;
}
document.querySelectorAll('.nextBtn').forEach(b => b.onclick = async () => {
  if (stage === 1) {
    const bn = document.querySelector('.stage[data-stage="1"] input[name="business_name"]');
    if (!bn.value.trim()) { bn.style.borderColor = '#ef4444'; return; }
  }
  await saveCurrent();
  showStage(stage + 1);
});
document.querySelectorAll('.backBtn').forEach(b => b.onclick = () => showStage(stage - 1));
document.getElementById('addSvc').onclick = () => {
  if (document.querySelectorAll('#svcList > div').length >= 6) return;
  const d = document.createElement('div');
  d.className = 'grid grid-cols-1 gap-2 mb-2';
  d.innerHTML = '<input name="svc_title[]" placeholder="Service name"><textarea name="svc_desc[]" rows="2" placeholder="Short description"></textarea>';
  document.getElementById('svcList').appendChild(d);
};

// ---- email save (inline, stage 2) — tap-friendly, not exit-intent ----
document.getElementById('saveBtn').onclick = async () => {
  const email = document.getElementById('saveEmail').value.trim();
  const consent = document.getElementById('saveConsent').checked ? 1 : 0;
  const note = document.getElementById('saveNote');
  note.className = 'text-xs h-4 mt-1 text-gray-400'; note.textContent = 'Sending…';
  const r = await post('save', {email, consent});
  if (r.success) { note.className = 'text-xs h-4 mt-1 text-green-400'; note.textContent = '✓ Link sent — check your inbox'; }
  else { note.className = 'text-xs h-4 mt-1 text-red-400'; note.textContent = r.message || 'Check that email'; }
};

// ---- stage 3: tier, address, quote (same behavior as 7-step step 7) ----
const prefixes = {starter: 'kfdigitals.com/', business: '', pro: ''};
document.querySelectorAll('input[name="tier"]').forEach(r => r.onchange = () => {
  const t = r.value;
  document.getElementById('addressPrefix').textContent = prefixes[t] ?? '';
  document.getElementById('addressLabel').textContent = t === 'pro' ? 'Your domain' : 'Choose your page name';
  document.getElementById('webAddress').placeholder = t === 'pro' ? 'yourbusiness.com' : 'yourbusiness';
  track('plan_selected', {tier: t});
  refreshQuote();
});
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
  } catch (e) {}
}
function queueQuote() { clearTimeout(quoteTimer); quoteTimer = setTimeout(refreshQuote, 250); }
document.querySelectorAll('input[name="addons[]"]').forEach(a => a.addEventListener('change', () => {
  track(a.checked ? 'addon_selected' : 'addon_removed', {addon: a.value});
  queueQuote();
}));

let availTimer;
document.getElementById('webAddress').addEventListener('input', e => {
  clearTimeout(availTimer);
  const v = e.target.value.trim();
  const note = document.getElementById('availNote');
  const tier = document.querySelector('input[name="tier"]:checked')?.value || 'starter';
  if (tier === 'pro' || v.length < 3) { note.textContent = ''; return; }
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

// ---- debounced autosave on typing ----
document.getElementById('formCol').addEventListener('input', () => {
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
  if (a === 'save') { showStage(2); }
  if (a === 'buy')  { showStage(3); }
  if (a === 'lose' && pendingNav) { allowLeave = true; location.href = pendingNav; }
}

showStage(START_STAGE);
</script>
HTML
]) ?>
