<?php
/** /custom — "Request a custom design" brief + optional payment.
 *  Vars: $csrfToken,$csrfHash,$landPrice,$fullPrice,$landDep,$fullDep,$industries */
?>
<?= view('funnel/layout', [
    'title' => 'Custom Website Design | KF Digitals',
    'body' => <<<HTML
<nav class="fixed top-0 left-0 right-0 z-50 bg-surface-900/95 backdrop-blur-xl border-b border-white/10">
  <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
    <a href="/" class="flex items-center gap-2 text-xl font-bold">
      <div class="w-9 h-9 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-sm"></i></div>
      KF Digitals
    </a>
    <a href="/templates" class="text-sm text-gray-400 hover:text-white"><i class="fas fa-arrow-left mr-1"></i> Templates</a>
  </div>
</nav>

<section class="pt-28 pb-16 px-4">
  <div class="max-w-3xl mx-auto">
    <div class="text-center mb-8">
      <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase bg-brand-500/20 text-brand-300 mb-4">Custom Design</span>
      <h1 class="text-4xl lg:text-5xl font-bold mb-4"><span class="gradient-text">A website designed just for you</span></h1>
      <p class="text-gray-400 text-lg max-w-xl mx-auto">Tell us about your business and our designers build a one-of-a-kind site — no templates, no compromises.</p>
      <div class="inline-flex flex-wrap justify-center gap-2 text-sm text-gray-300 mt-5">
        <span class="glass px-4 py-2 rounded-full">Landing page <b class="text-brand-300">{$landPrice}</b></span>
        <span class="glass px-4 py-2 rounded-full">Full site <b class="text-brand-300">{$fullPrice}</b></span>
        <span class="glass px-4 py-2 rounded-full">Start with a deposit</span>
      </div>
    </div>

    <div class="glass rounded-2xl p-6 sm:p-8" id="reqCard">
      <form id="reqForm" class="space-y-5">
        <!-- honeypot: humans never see or fill this -->
        <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

        <div class="grid sm:grid-cols-2 gap-4">
          <div><label class="block text-xs font-semibold text-gray-400 mb-1.5">Your name *</label><input name="name" required maxlength="150" placeholder="Jane Smith"></div>
          <div><label class="block text-xs font-semibold text-gray-400 mb-1.5">Email *</label><input type="email" name="email" required maxlength="255" placeholder="jane@yourbusiness.com"></div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
          <div><label class="block text-xs font-semibold text-gray-400 mb-1.5">Business name</label><input name="business" maxlength="150" placeholder="Jane's Salon"></div>
          <div><label class="block text-xs font-semibold text-gray-400 mb-1.5">Industry</label>
            <select name="industry"><option value="">—</option>
HTML
    . implode('', array_map(static fn ($i) => '<option value="' . esc($i['slug'], 'attr') . '">' . esc($i['name']) . '</option>', $industries ?? []))
    . <<<HTML
            </select>
          </div>
        </div>
        <div><label class="block text-xs font-semibold text-gray-400 mb-1.5">What should your site say &amp; feel like?</label>
          <textarea name="details" rows="4" maxlength="4000" placeholder="Services, pages you need, style (modern / luxury / friendly…), colors, must-haves"></textarea></div>
        <div><label class="block text-xs font-semibold text-gray-400 mb-1.5">Reference sites <span class="text-gray-600">(optional — links you like)</span></label>
          <input name="links" maxlength="1000" placeholder="https://example.com, https://another.com"></div>

        <div>
          <div class="text-xs font-semibold text-gray-400 mb-2">What do you need?</div>
          <div class="grid sm:grid-cols-2 gap-3" id="scopeRow">
            <label class="glass-light rounded-xl p-4 block relative cursor-pointer has-[:checked]:border-brand-500 has-[:checked]:bg-brand-500/10 border-2 border-transparent transition-colors">
              <input type="radio" name="scope" value="landing" checked class="sr-only peer">
              <span class="pointer-events-none absolute top-4 right-4 w-5 h-5 rounded-full border-2 border-white/25 peer-checked:border-brand-400 peer-checked:bg-brand-500 transition-colors"></span>
              <b class="block">Landing page</b>
              <span class="block text-xs text-gray-400 mt-1">One page — hero, services, contact. {$landPrice}</span>
            </label>
            <label class="glass-light rounded-xl p-4 block relative cursor-pointer has-[:checked]:border-brand-500 has-[:checked]:bg-brand-500/10 border-2 border-transparent transition-colors">
              <input type="radio" name="scope" value="full" class="sr-only peer">
              <span class="pointer-events-none absolute top-4 right-4 w-5 h-5 rounded-full border-2 border-white/25 peer-checked:border-brand-400 peer-checked:bg-brand-500 transition-colors"></span>
              <b class="block">Full website</b>
              <span class="block text-xs text-gray-400 mt-1">Multiple pages — home, services, about, contact. {$fullPrice}</span>
            </label>
          </div>
        </div>

        <div>
          <div class="text-xs font-semibold text-gray-400 mb-2">How do you want to start?</div>
          <div class="space-y-2" id="optRow">
            <label class="glass-light rounded-xl p-4 block relative cursor-pointer has-[:checked]:border-brand-500 has-[:checked]:bg-brand-500/10 border-2 border-transparent transition-colors">
              <input type="radio" name="pay_option" value="free" checked class="sr-only peer">
              <span class="pointer-events-none absolute top-4 right-4 w-5 h-5 rounded-full border-2 border-white/25 peer-checked:border-brand-400 peer-checked:bg-brand-500 transition-colors"></span>
              <b class="block">Request a quote — free</b>
              <span class="block text-xs text-gray-400 mt-0.5">We review your brief and reply within 1 business day.</span>
            </label>
            <label class="glass-light rounded-xl p-4 block relative cursor-pointer has-[:checked]:border-brand-500 has-[:checked]:bg-brand-500/10 border-2 border-transparent transition-colors">
              <input type="radio" name="pay_option" value="deposit" class="sr-only peer">
              <span class="pointer-events-none absolute top-4 right-4 w-5 h-5 rounded-full border-2 border-white/25 peer-checked:border-brand-400 peer-checked:bg-brand-500 transition-colors"></span>
              <b class="block">Pay a deposit — <span class="dep text-brand-300">{$landDep}</span></b>
              <span class="block text-xs text-gray-400 mt-0.5">Skip the queue — design starts now, balance due on delivery.</span>
            </label>
            <label class="glass-light rounded-xl p-4 block relative cursor-pointer has-[:checked]:border-brand-500 has-[:checked]:bg-brand-500/10 border-2 border-transparent transition-colors">
              <input type="radio" name="pay_option" value="full" class="sr-only peer">
              <span class="pointer-events-none absolute top-4 right-4 w-5 h-5 rounded-full border-2 border-white/25 peer-checked:border-brand-400 peer-checked:bg-brand-500 transition-colors"></span>
              <b class="block">Pay in full — <span class="tot text-brand-300">{$landPrice}</span></b>
              <span class="block text-xs text-gray-400 mt-0.5">Fastest path — fully covered, priority build.</span>
            </label>
          </div>
        </div>

        <button id="reqBtn" class="w-full py-4 rounded-xl gradient-accent font-bold text-lg"><i class="fas fa-paper-plane mr-2"></i><span id="btnLabel">Send Request — Free</span></button>
        <div id="reqNote" class="text-xs text-red-400 h-4 text-center"></div>
        <p class="text-[11px] text-gray-600 text-center">Payment handled securely by Stripe — never leaves this page.</p>
      </form>
    </div>

    <div id="ckWrap" class="glass rounded-2xl p-0 overflow-hidden hidden">
      <div class="px-4 py-3 flex items-center justify-between border-b border-white/10">
        <span class="text-sm font-semibold"><i class="fas fa-lock text-green-400 mr-2"></i>Secure payment</span>
        <button id="ckBack" class="text-xs text-gray-400 hover:text-gray-200">← Back to form</button>
      </div>
      <div id="ckMount" class="bg-white" style="min-height:420px"></div>
    </div>
  </div>
</section>

<script src="/assets/js/embedded-checkout.js"></script>
<script>
(function () {
  const form = document.getElementById('reqForm');
  const btn = document.getElementById('reqBtn');
  const btnLabel = document.getElementById('btnLabel');
  const card = document.getElementById('reqCard');
  const ckWrap = document.getElementById('ckWrap');
  const PRICES = { landing: { dep: '{$landDep}', tot: '{$landPrice}' }, full: { dep: '{$fullDep}', tot: '{$fullPrice}' } };
  let ckInstance = null;

  function scope() { return (form.querySelector('input[name=scope]:checked') || {}).value || 'landing'; }
  function opt() { return (form.querySelector('input[name=pay_option]:checked') || {}).value || 'free'; }
  function refresh() {
    const p = PRICES[scope()];
    form.querySelectorAll('.dep').forEach(e => e.textContent = p.dep);
    form.querySelectorAll('.tot').forEach(e => e.textContent = p.tot);
    const o = opt();
    btnLabel.textContent = o === 'free' ? 'Send Request — Free'
      : o === 'deposit' ? 'Continue to Deposit — ' + p.dep
      : 'Continue to Payment — ' + p.tot;
  }
  form.addEventListener('change', refresh); refresh();

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    btn.disabled = true;
    const fd = new FormData(form);
    fd.append('{$csrfToken}', '{$csrfHash}');
    const r = await fetch('/custom/request', { method: 'POST', body: fd })
      .then(x => x.json()).catch(() => ({ success: false }));
    if (!r.success) {
      document.getElementById('reqNote').textContent = r.message || 'Something went wrong';
      btn.disabled = false;
      return;
    }
    if (r.checkout_url) { location.href = r.checkout_url; return; } // hosted fallback
    if (!r.client_secret) { // free request — done
      card.innerHTML = '<div class="p-8 text-center"><i class="fas fa-check-circle text-green-400 text-4xl mb-4"></i><h2 class="text-xl font-bold mb-2">Request received</h2><p class="text-gray-400 text-sm">' + (r.message || 'We\\'ll reply within 1 business day.') + '</p></div>';
      return;
    }
    card.classList.add('hidden'); ckWrap.classList.remove('hidden');
    try {
      ckInstance = await KFCheckout.mount(document.getElementById('ckMount'), r);
    } catch (err) {
      ckWrap.classList.add('hidden'); card.classList.remove('hidden');
      document.getElementById('reqNote').textContent = 'Payment form could not load — try again';
      btn.disabled = false;
    }
  });
  document.getElementById('ckBack').onclick = function () {
    try { if (ckInstance && ckInstance.destroy) ckInstance.destroy(); } catch (e) {}
    ckWrap.classList.add('hidden'); card.classList.remove('hidden'); btn.disabled = false;
  };
})();
</script>
HTML
]) ?>
