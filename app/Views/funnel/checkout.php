<?php
/** Itemized checkout — /checkout/{code}
 *  First place the customer sees a real total (per the funnel design).
 */
$code = esc($draft['code']);
$biz  = esc($draft['content']['brand']['name'] ?? $draft['content']['branding']['business_name'] ?? $draft['content']['meta']['business_name'] ?? 'Your Website');
$d = \App\Services\PricingService::class . '::dollars';

$money = static fn (int $c): string => $c < 0
    ? '−' . \App\Services\PricingService::dollars(-$c, '')
    : \App\Services\PricingService::dollars($c);
$oneRows = '';
foreach ($order['one_time'] as $i) {
    $neg  = ($i['cents'] ?? 0) < 0;
    $note = ! empty($i['note']);
    $right = $note ? esc($i['note']) . ' ✓' : $money((int) $i['cents']);
    $oneRows .= '<div class="flex justify-between text-sm py-1.5"><span class="' . ($neg || $note ? 'text-green-400' : 'text-gray-300') . '">' . esc($i['label']) . '</span><span class="font-semibold ' . ($neg || $note ? 'text-green-400' : '') . '">' . $right . '</span></div>';
}
$interval   = ($order['interval'] ?? 'month') === 'year' ? 'yr' : 'mo';
$recLabel   = $interval === 'yr' ? 'Yearly' : 'Monthly';
$thenLabel  = $interval === 'yr' ? 'Then yearly' : 'Then monthly';
$recRows = '';
foreach ($order['recurring'] as $i) {
    $note = ($i['type'] ?? '') === 'discount';
    $recRows .= '<div class="flex justify-between text-sm py-1.5"><span class="' . ($note ? 'text-green-400' : 'text-gray-300') . '">' . esc($i['label']) . '</span><span class="font-semibold ' . ($note ? 'text-green-400' : '') . '">' . ($note ? '✓' : $money((int) $i['cents']) . ($i['cents'] ? '/' . $interval : '')) . '</span></div>';
}
$promoBadge = !empty($order['promo'])
    ? '<div class="px-3 py-2 rounded-lg bg-green-500/15 text-green-300 text-xs font-semibold flex items-center justify-between gap-2"><span><i class="fas fa-gift mr-1.5"></i>' . esc(\App\Services\PromoService::label($order['promo'])) . '</span><button type="button" id="promoRm" class="text-green-400/70 hover:text-green-200 leading-none" title="Remove promo">&times;</button></div>'
    : '';
$promoHide  = $promoBadge !== '' ? 'hidden' : '';
$dueToday   = \App\Services\PricingService::dollars($order['due_today_cents'] ?? ($order['one_time_cents'] + $order['recurring_cents']));
$recTotal   = \App\Services\PricingService::dollars($order['recurring_cents']);
$firstYear  = \App\Services\PricingService::dollars($order['one_time_cents'] + $order['recurring_cents'] * ($interval === 'yr' ? 1 : 12));
$renewCopy  = $interval === 'yr' ? 'hosting renews yearly' : 'hosting renews monthly';
// Plan-driven address format — same helper the order labels use.
$planItem   = array_values(array_filter($order['recurring'] ?? [], static fn ($i) => ($i['type'] ?? '') === 'plan'))[0] ?? null;
$planRow    = $planItem ? (new \App\Services\PricingService())->plan((string) $planItem['slug']) : null;
$addrPretty = esc(\App\Services\PricingService::prettyAddress(
    $planRow ?: ['address_type' => 'path'],
    (string) ($draft['web_address'] ?? '')
));
$csrfToken = csrf_token();
$csrfHash  = csrf_hash();

// ---- Compliance: recurring-payment disclosure + clickwrap -------------
// The disclosure is computed HERE from the server-side order — the exact
// string the customer reads is the string recorded as evidence.
$hasRecurring  = (int) ($order['recurring_cents'] ?? 0) > 0;
$trialDays     = (int) ($order['trial_days'] ?? 0);
$firstCharge   = $trialDays > 0 ? date('Y-m-d', strtotime('+' . $trialDays . ' days')) : date('Y-m-d');
$recCents      = (int) ($order['recurring_cents'] ?? 0);
$recAmount     = number_format($recCents / 100, $recCents % 100 === 0 ? 0 : 2);
$recInterval   = ($order['interval'] ?? 'month') === 'year' ? 'year' : 'month';
$disclosure    = $hasRecurring
    ? \App\Compliance\Services\Clickwrap::recurringDisclosure($recAmount, $recInterval, $trialDays, $firstCharge)
    : '';
$termsLabel    = \App\Compliance\Services\Clickwrap::label('checkout');
// Recurring-authorization checkbox — plain-text disclosure escaped;
// empty string when the order has no recurring items (nothing to auth).
$billAuthBox   = $hasRecurring
    ? '<label class="flex items-start gap-2.5 text-xs text-gray-300 leading-relaxed cursor-pointer rounded-lg border border-white/10 bg-white/5 p-3">'
        . '<input type="checkbox" id="ckBillAuth" class="mt-0.5 shrink-0" style="width:auto">'
        . '<span>' . esc($disclosure) . '</span></label>'
    : '';
?>
<?= view('funnel/layout', [
    'title' => 'Checkout | KF Digitals',
    'body' => <<<HTML
<nav class="bg-surface-900/95 border-b border-white/10 px-4 h-14 flex items-center justify-between">
  <a href="/" class="flex items-center gap-2 font-bold"><div class="w-8 h-8 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-xs"></i></div>KF Digitals</a>
  <a href="/create/{$code}?step=launch" class="text-xs text-gray-400 hover:text-brand-400 transition-colors"><i class="fas fa-pen mr-1"></i>Edit choices</a>
  <span class="text-xs text-gray-500"><i class="fas fa-lock text-green-400 mr-1"></i>Secure checkout</span>
</nav>

<div class="max-w-5xl mx-auto px-4 py-10 grid grid-cols-1 lg:grid-cols-5 gap-8">
  <!-- Your site recap -->
  <div class="lg:col-span-3">
    <h1 class="text-2xl font-bold mb-1">{$biz} is ready to go live</h1>
    <p class="text-sm text-gray-500 mb-5">Everything below is included. Pay once for the template — {$renewCopy} and can be canceled anytime.</p>
    <div class="rounded-xl overflow-hidden border border-white/10 mb-5" style="height:380px">
      <iframe src="/create/{$code}/preview-content?sample=1" class="w-full h-full bg-white" title="Your website"></iframe>
    </div>
    <div class="glass rounded-xl p-4 text-sm flex items-center justify-between">
      <span class="text-gray-400">Your address</span>
      <span class="font-mono text-brand-300">{$addrPretty}</span>
    </div>
  </div>

  <!-- Order summary -->
  <div class="lg:col-span-2">
    <div class="glass rounded-2xl p-6 sticky top-6">
      <h2 class="font-bold mb-4">Order summary</h2>
      <div class="field-label">One-time</div>
      {$oneRows}
      <div class="border-t border-white/10 my-3"></div>
      <div class="field-label">{$recLabel}</div>
      {$recRows}
      <div class="border-t border-white/10 my-4"></div>
      <div class="flex justify-between mb-1"><span class="text-gray-400">Due today</span><span class="text-2xl font-bold text-brand-300">{$dueToday}</span></div>
      <div class="flex justify-between text-sm text-gray-500 mb-1"><span>{$thenLabel}</span><span>{$recTotal}/{$interval}</span></div>
      <div class="flex justify-between text-xs text-gray-600 mb-5"><span>First-year total</span><span>{$firstYear}</span></div>

      <div id="promoRow" class="{$promoHide}">
        <div class="flex gap-2 mb-2">
          <input id="promoIn" type="text" maxlength="32" autocomplete="off" placeholder="Promo code"
                 class="flex-1 min-w-0 px-3 py-2 rounded-lg bg-white/5 border border-white/10 text-sm placeholder-gray-600 focus:border-brand-400 focus:outline-none">
          <button id="promoBtn" type="button" class="px-3 py-2 rounded-lg bg-brand-500/20 text-brand-300 text-sm font-semibold whitespace-nowrap">Apply</button>
        </div>
        <div id="promoNote" class="text-xs text-red-400 h-4 mb-2"></div>
      </div>
      <div class="mb-4">{$promoBadge}</div>

      <div class="text-xs text-gray-500 mb-4">We'll email your receipt and sign-in link to <b class="text-gray-300">{$draft['email']}</b></div>

      <!-- Compliance: recurring-payment authorization + terms clickwrap -->
      <div class="mb-4 space-y-2.5">
        {$billAuthBox}
        <label class="flex items-start gap-2.5 text-xs text-gray-300 leading-relaxed cursor-pointer rounded-lg border border-white/10 bg-white/5 p-3">
          <input type="checkbox" id="ckTerms" class="mt-0.5 shrink-0" style="width:auto">
          <span>{$termsLabel}</span>
        </label>
      </div>

      <button id="payBtn" class="w-full py-4 rounded-xl bg-green-500 hover:bg-green-600 font-bold text-lg opacity-50 cursor-not-allowed" disabled><i class="fas fa-lock mr-2"></i>Pay &amp; Go Live</button>
      <div id="pwNote" class="text-xs text-red-400 h-4 mb-3 mt-2"></div>
      <p class="text-[11px] text-gray-600 mt-3 text-center">Powered by Stripe. Hosting cancels anytime — your site stays live on the free address.</p>
    </div>
    <div id="ckWrap" class="glass rounded-2xl p-0 overflow-hidden hidden">
      <div class="px-4 py-3 flex items-center justify-between border-b border-white/10">
        <span class="text-sm font-semibold"><i class="fas fa-lock text-green-400 mr-2"></i>Secure payment</span>
        <button id="ckBack" class="text-xs text-gray-400 hover:text-gray-200">← Back to summary</button>
      </div>
      <div id="ckMount" class="bg-white" style="min-height:420px"></div>
    </div>
  </div>
</div>

<script src="/assets/js/embedded-checkout.js"></script>
<script>
const btn = document.getElementById('payBtn');
const sumCard = btn.closest('.glass');
const ckWrap = document.getElementById('ckWrap');
const ckTerms = document.getElementById('ckTerms');
const ckBill = document.getElementById('ckBillAuth'); // null when no recurring items
let ckInstance = null;

// Pay stays locked until every required consent box is affirmatively
// checked — mirrors the server-side gate, never a substitute for it.
function syncPayBtn() {
  const ok = ckTerms.checked && (!ckBill || ckBill.checked);
  btn.disabled = !ok;
  btn.classList.toggle('opacity-50', !ok);
  btn.classList.toggle('cursor-not-allowed', !ok);
}
ckTerms.addEventListener('change', syncPayBtn);
if (ckBill) ckBill.addEventListener('change', syncPayBtn);
syncPayBtn();

btn.onclick = async () => {
  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Opening secure checkout…';
  const fd = new FormData(); fd.append('{$csrfToken}', '{$csrfHash}');
  fd.append('terms_accept', ckTerms.checked ? '1' : '');
  fd.append('billing_authorize', ckBill && ckBill.checked ? '1' : '');
  const r = await fetch('/checkout/{$code}/session', {method:'POST', body:fd}).then(x=>x.json()).catch(()=>({success:false}));
  if (!r.success) {
    document.getElementById('pwNote').textContent = r.message || 'Something went wrong';
    btn.innerHTML='<i class="fas fa-lock mr-2"></i>Pay &amp; Go Live';
    syncPayBtn();
    return;
  }
  if (r.checkout_url) { location.href = r.checkout_url; return; } // hosted fallback
  sumCard.classList.add('hidden');
  ckWrap.classList.remove('hidden');
  try {
    ckInstance = await KFCheckout.mount(document.getElementById('ckMount'), r);
  } catch (e) {
    ckWrap.classList.add('hidden'); sumCard.classList.remove('hidden');
    document.getElementById('pwNote').textContent = 'Payment form could not load — try again';
    btn.innerHTML='<i class="fas fa-lock mr-2"></i>Pay &amp; Go Live';
    syncPayBtn();
  }
};
document.getElementById('ckBack').onclick = () => {
  try { if (ckInstance && ckInstance.destroy) ckInstance.destroy(); } catch (e) {}
  ckWrap.classList.add('hidden'); sumCard.classList.remove('hidden');
  btn.innerHTML = '<i class="fas fa-lock mr-2"></i>Pay &amp; Go Live';
  syncPayBtn();
};

// Promo code — the server validates + stores it on the draft, then the
// page reloads so every total re-renders server-side (the client never
// computes money).
const postPromo = async (val) => {
  const fd = new FormData(); fd.append('{$csrfToken}', '{$csrfHash}'); fd.append('promo', val);
  return fetch('/checkout/{$code}/promo', {method:'POST', body:fd}).then(x=>x.json()).catch(()=>({success:false}));
};
const promoIn   = document.getElementById('promoIn');
const promoBtn  = document.getElementById('promoBtn');
const promoNote = document.getElementById('promoNote');
const applyPromo = async () => {
  const v = promoIn.value.trim();
  if (!v) { promoNote.textContent = ''; return; }
  promoBtn.disabled = true;
  const r = await postPromo(v);
  if (r.success) { location.reload(); return; }
  promoNote.textContent = r.message || 'Invalid promo code';
  promoBtn.disabled = false;
};
promoBtn.onclick = applyPromo;
promoIn.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); applyPromo(); } });
const rmBtn = document.getElementById('promoRm');
if (rmBtn) rmBtn.onclick = async () => { await postPromo(''); location.reload(); };
</script>
HTML
]) ?>
