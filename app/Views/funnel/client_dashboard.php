<?php
/** /my-site/dashboard — VA-built site review + purchase.
 *  Vars: $draft,$tpl,$biz,$plans,$services,$planLabel,$promoLabel,$csrfToken,$csrfHash */
$code      = esc($draft['code']);
$plan      = esc($draft['plan'] ?? 'starter');
$cycle     = ($draft['billing_cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';
$selSvcs   = array_map('esc', (array) $draft['services']);
$address   = esc($draft['web_address'] ?? '');
$checkedYearly = $cycle === 'yearly' ? 'checked' : '';
$promoHtml = $promoLabel !== ''
    ? '<div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-green-500/15 text-green-300 text-sm font-semibold mb-4"><i class="fas fa-gift"></i>' . esc($promoLabel) . '</div>'
    : '';

$planCards = '';
foreach ($plans as $slug => $p) {
    $checked = $slug === $plan ? ' checked' : '';
    $monthly = esc(\App\Services\PricingService::dollars((int) $p['price_cents']));
    $yearly  = esc(\App\Services\PricingService::dollars((int) ($p['yearly_price_cents'] ?? 0), ''));
    $feats   = implode('', array_map(
        static fn ($f) => '<li class="text-xs text-gray-400 flex gap-1.5"><i class="fas fa-check text-brand-400 text-[10px] mt-0.5"></i>' . esc($f) . '</li>',
        array_slice((array) $p['features'], 0, 4)
    ));
    $slugE   = esc($slug);
    $planCards .= <<<CARD
    <label class="glass-light rounded-xl p-4 block relative cursor-pointer has-[:checked]:border-brand-500 has-[:checked]:bg-brand-500/10 border-2 border-transparent transition-colors">
      <input type="radio" name="plan" value="{$slugE}"{$checked} class="sr-only peer">
      <span class="pointer-events-none absolute top-4 right-4 w-5 h-5 rounded-full border-2 border-white/25 peer-checked:border-brand-400 peer-checked:bg-brand-500 transition-colors"></span>
      <b class="block">{$p['name']}</b>
      <span class="block text-brand-300 font-bold mt-0.5"><span class="pl-price" data-m="{$monthly}" data-y="{$yearly}">{$monthly}</span><span class="pl-per">/mo</span></span>
      <ul class="mt-2 space-y-1">{$feats}</ul>
    </label>
CARD;
}

$svcCards = '';
foreach ($services as $s) {
    $checked = in_array($s['slug'], (array) $draft['services'], true) ? ' checked' : '';
    $slugE   = esc($s['slug']);
    $nameE   = esc($s['name']);
    $priceE  = esc(\App\Services\PricingService::dollars((int) $s['price_cents']));
    $descE   = esc((string) ($s['description'] ?? ''));
    $svcCards .= <<<CARD
    <label class="glass-light rounded-xl p-4 flex items-start gap-3 relative cursor-pointer has-[:checked]:border-brand-500 has-[:checked]:bg-brand-500/10 border-2 border-transparent transition-colors">
      <input type="checkbox" name="services[]" value="{$slugE}"{$checked} class="sr-only peer">
      <span class="pointer-events-none absolute top-4 right-4 w-5 h-5 rounded-md border-2 border-white/25 peer-checked:border-brand-400 peer-checked:bg-brand-500 transition-colors"></span>
      <div class="pr-8"><b class="block text-sm">{$nameE} <span class="text-brand-300 font-semibold">{$priceE}</span></b>
      <span class="block text-xs text-gray-400 mt-0.5">{$descE}</span></div>
    </label>
CARD;
}
?>
<?= view('funnel/layout', [
    'title' => esc($biz) . ' — Your Website | KF Digitals',
    'body' => <<<HTML
<nav class="fixed top-0 left-0 right-0 z-50 bg-surface-900/95 backdrop-blur-xl border-b border-white/10">
  <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
    <a href="/" class="flex items-center gap-2 text-xl font-bold">
      <div class="w-9 h-9 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-sm"></i></div>
      KF Digitals
    </a>
    <form method="post" action="/my-site/logout"><button class="text-sm text-gray-400 hover:text-white">Sign out <i class="fas fa-arrow-right ml-1"></i></button></form>
  </div>
</nav>

<section class="pt-24 pb-16 px-4">
  <div class="max-w-7xl mx-auto">
    <div class="text-center mb-8">
      {$promoHtml}
      <h1 class="text-3xl lg:text-4xl font-bold mb-2">{$biz} — built just for you</h1>
      <p class="text-gray-400">Your designer made this for you. Make it yours below, then go live.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
      <!-- Preview -->
      <div>
        <div class="rounded-2xl overflow-hidden border border-white/10 mb-4" style="height:520px">
          <iframe src="/create/{$code}/preview-content" class="w-full h-full bg-white" title="Your website preview"></iframe>
        </div>
        <a href="/create/{$code}" class="block w-full py-3.5 rounded-xl border-2 border-brand-500/60 text-brand-300 hover:bg-brand-500/10 font-bold text-center transition-colors">
          <i class="fas fa-pen mr-2"></i>Edit the content (text, photos, colors)
        </a>
      </div>

      <!-- Options + checkout -->
      <div class="space-y-6">
        <div>
          <div class="flex items-center justify-between mb-2">
            <div class="text-xs font-semibold text-gray-400">Hosting plan</div>
            <div class="flex items-center gap-2 text-xs">
              <span class="text-gray-400">Monthly</span>
              <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="yearlyTgl" class="sr-only peer" {$checkedYearly}>
                <span class="w-9 h-5 rounded-full bg-white/10 peer-checked:bg-brand-500 transition-colors"></span>
                <span class="absolute left-0.5 top-0.5 w-4 h-4 rounded-full bg-white transition-transform peer-checked:translate-x-4"></span>
              </label>
              <span class="text-gray-400">Yearly <span class="text-green-400">(2 months free)</span></span>
            </div>
          </div>
          <div class="grid sm:grid-cols-3 gap-3">{$planCards}</div>
        </div>

        <div>
          <div class="text-xs font-semibold text-gray-400 mb-2">Add-ons <span class="text-gray-600">(optional, one-time)</span></div>
          <div class="space-y-2">{$svcCards}</div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-400 mb-1.5">Web address <span class="text-gray-600">(optional — we can pick one for you)</span></label>
          <input id="addrInput" maxlength="60" value="{$address}" placeholder="yourbusiness">
        </div>

        <div class="glass rounded-2xl p-5">
          <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Your price</div>
          <div id="quoteBox" class="space-y-1 text-sm"><div class="text-gray-500">Loading…</div></div>
          <button id="goBtn" class="w-full mt-4 py-4 rounded-xl bg-green-500 hover:bg-green-600 font-bold text-lg"><i class="fas fa-lock mr-2"></i>Review &amp; Pay</button>
          <div id="goNote" class="text-xs text-red-400 h-4 mt-2 text-center"></div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  const CODE   = '{$code}';
  const form   = document;
  const box    = document.getElementById('quoteBox');
  const goBtn  = document.getElementById('goBtn');
  const yearly = document.getElementById('yearlyTgl');

  const sel = n => (form.querySelector('input[name="' + n + '"]:checked') || {}).value;
  const svcs = () => [...form.querySelectorAll('input[name="services[]"]:checked')].map(c => c.value);
  const cyc  = () => yearly.checked ? 'yearly' : 'monthly';

  function swapPrices() {
    form.querySelectorAll('.pl-price').forEach(el => {
      el.textContent = cyc() === 'yearly' ? el.dataset.y : el.dataset.m;
    });
    form.querySelectorAll('.pl-per').forEach(el => el.textContent = cyc() === 'yearly' ? '/yr' : '/mo');
  }

  let quoteT = null;
  async function quote() {
    const fd = new FormData();
    fd.append('plan', sel('plan') || 'starter');
    fd.append('billing_cycle', cyc());
    svcs().forEach(s => fd.append('services[]', s));
    fd.append('{$csrfToken}', '{$csrfHash}');
    const r = await fetch('/create/' + CODE + '/quote', { method: 'POST', body: fd })
      .then(x => x.json()).catch(() => ({ success: false }));
    if (!r.success) { box.innerHTML = '<div class="text-red-400">' + (r.message || 'Price unavailable') + '</div>'; return; }
    let h = '';
    r.one_time.forEach(i => h += '<div class="flex justify-between"><span class="text-gray-300">' + i.label + '</span><b>' + i.price + '</b></div>');
    h += '<div class="border-t border-white/10 my-2"></div>';
    r.recurring.forEach(i => h += '<div class="flex justify-between"><span class="text-gray-300">' + i.label + '</span><b>' + i.price + '</b></div>');
    h += '<div class="border-t border-white/10 my-2"></div>'
       + '<div class="flex justify-between text-base"><span class="text-gray-400">Due today</span><span class="font-bold text-brand-300 text-xl">' + r.due_today + '</span></div>'
       + '<div class="flex justify-between text-gray-500"><span>Then ' + r.then_interval + '</span><span>' + r.then_monthly + '</span></div>';
    box.innerHTML = h;
  }
  function queue() { swapPrices(); clearTimeout(quoteT); quoteT = setTimeout(quote, 250); }
  form.addEventListener('change', function (e) {
    if (e.target.closest('input[name="plan"],input[name="services[]"],#yearlyTgl')) queue();
  });
  quote(); swapPrices();

  goBtn.onclick = async function () {
    goBtn.disabled = true;
    const addr = document.getElementById('addrInput').value.trim().toLowerCase();
    const fd = new FormData();
    fd.append('plan', sel('plan') || 'starter');
    fd.append('billing_cycle', cyc());
    svcs().forEach(s => fd.append('services[]', s));
    fd.append('persist', '1');
    fd.append('address', addr);
    fd.append('address_mode', addr.includes('.') ? 'domain' : 'handle');
    fd.append('{$csrfToken}', '{$csrfHash}');
    const r = await fetch('/create/' + CODE + '/address', { method: 'POST', body: fd })
      .then(x => x.json()).catch(() => ({ success: false }));
    if (r.success) { location.href = r.checkout || ('/checkout/' + CODE); return; }
    document.getElementById('goNote').textContent = r.message || 'Something went wrong';
    goBtn.disabled = false;
  };
})();
</script>
HTML
]) ?>
