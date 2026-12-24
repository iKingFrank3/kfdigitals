<?php
/** Template gallery — /templates */
$min = \App\Services\PricingService::dollars($ranges['template_min_cents']);
$max = \App\Services\PricingService::dollars($ranges['template_max_cents']);
$hostMax = \App\Services\PricingService::dollars($ranges['hosting_max_cents']);
$customLand = \App\Services\PricingService::dollars(\App\Services\PricingService::customPrice('landing'));
$year = date('Y');

// Distinct industries for the category filter bar
$industries = [];
foreach ($templates as $t) {
    $industries[$t['industry_slug']] = $t['industry_name'];
}
ksort($industries);
$industryPills = '';
foreach ($industries as $slug => $name) {
    $industryPills .= '    <button type="button" class="cat-pill glass px-4 py-2 rounded-full text-sm text-gray-300 hover:border-brand-500/50 transition-colors" data-cat="' . esc($slug) . '">' . esc($name) . "</button>\n";
}
?>
<?= view('funnel/layout', [
    'title' => 'Website Templates | KF Digitals',
    'body' => <<<HTML
<nav class="fixed top-0 left-0 right-0 z-50 bg-surface-900/95 backdrop-blur-xl border-b border-white/10">
  <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
    <a href="/" class="flex items-center gap-2 text-xl font-bold">
      <div class="w-9 h-9 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-sm"></i></div>
      KF Digitals
    </a>
    <a href="/login" class="text-sm text-brand-400 hover:text-brand-300 font-medium">Sign In</a>
  </div>
</nav>

<section class="gradient-hero relative pt-32 pb-16 text-center px-4">
  <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase bg-brand-500/20 text-brand-300 mb-4">Live Website Templates</span>
  <h1 class="text-4xl lg:text-5xl font-bold mb-4"><span class="gradient-text">Preview Your Website</span></h1>
  <p class="text-gray-400 text-lg max-w-xl mx-auto mb-6">
    Filter by your business type, pick a design, watch your website build itself as you type, and only pay when you love it.
  </p>
  <div class="inline-flex flex-wrap justify-center gap-2 text-sm text-gray-300">
    <span class="glass px-4 py-2 rounded-full">One-time template <b class="text-brand-300">from {$min}</b></span>
    <span class="glass px-4 py-2 rounded-full">Plan <b class="text-brand-300">FREE–{$hostMax}/mo</b></span>
    <span class="glass px-4 py-2 rounded-full">Optional done-for-you services</span>
  </div>
</section>

<section class="max-w-7xl mx-auto px-4 py-16">
  <div id="catBar" class="flex flex-wrap justify-center gap-2 mb-4">
    <button type="button" class="cat-pill glass px-4 py-2 rounded-full text-sm font-semibold text-brand-300 border-brand-500/50 transition-colors" data-cat="all">All Templates</button>
{$industryPills}
  </div>
  <div id="typeBar" class="flex flex-wrap justify-center gap-2 mb-10">
    <button type="button" class="type-pill glass px-4 py-2 rounded-full text-sm font-semibold text-brand-300 border-brand-500/50 transition-colors" data-tf="all">All Types</button>
    <button type="button" class="type-pill glass px-4 py-2 rounded-full text-sm text-gray-300 hover:border-brand-500/50 transition-colors" data-tf="landing-page">Landing Pages</button>
    <button type="button" class="type-pill glass px-4 py-2 rounded-full text-sm text-gray-300 hover:border-brand-500/50 transition-colors" data-tf="full-site">Full Websites</button>
  </div>
  <div id="tplGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
HTML
    . implode('', array_map(function ($t) {
        $type  = $t['template_type'] === 'full-site' ? 'Full Website' : 'Landing Page';
        $price = (int) ($t['price_cents'] ?? 0) > 0
            ? \App\Services\PricingService::dollars((int) $t['price_cents']) . ' one-time'
            : '';
        return <<<TPL
    <a href="/templates/{$t['slug']}" data-industry="{$t['industry_slug']}" data-type="{$t['template_type']}" class="glass rounded-2xl overflow-hidden group hover:border-brand-500/50 transition-colors">
      <div class="aspect-[4/3] bg-surface-800 relative overflow-hidden">
        <iframe src="/templates/{$t['slug']}/frame" loading="lazy" scrolling="no" tabindex="-1" title="{$t['name']} preview"
          style="position:absolute;top:0;left:50%;width:1280px;height:1700px;margin-left:-640px;transform:scale(0.3);transform-origin:top center;border:0;pointer-events:none;"></iframe>
        <span class="absolute top-3 left-3 px-2 py-1 rounded-md text-xs font-semibold bg-surface-900/80 text-brand-300">{$type}</span>
      </div>
      <div class="p-5">
        <div class="text-xs text-gray-500 mb-1">{$t['industry_name']}</div>
        <div class="font-bold text-lg mb-1">{$t['name']}</div>
        <div class="flex items-center justify-between">
          <div class="text-sm text-brand-400 font-medium">Preview &amp; Customize <i class="fas fa-arrow-right text-xs"></i></div>
          <div class="text-sm text-green-400 font-bold">{$price}</div>
        </div>
      </div>
    </a>
TPL;
    }, $templates))
    . <<<HTML
    <a href="/custom" class="glass rounded-2xl overflow-hidden border-2 border-dashed border-brand-500/40 hover:border-brand-400 transition-colors flex flex-col">
      <div class="aspect-[4/3] bg-surface-800 flex items-center justify-center">
        <div class="w-16 h-16 rounded-2xl gradient-accent flex items-center justify-center"><i class="fas fa-pencil-ruler text-2xl"></i></div>
      </div>
      <div class="p-5 flex-1 flex flex-col justify-center">
        <div class="text-xs text-gray-500 mb-1">Done-for-you</div>
        <div class="font-bold text-lg mb-1">Custom Design</div>
        <div class="flex items-center justify-between">
          <div class="text-sm text-brand-400 font-medium">Request a quote <i class="fas fa-arrow-right text-xs"></i></div>
          <div class="text-sm text-green-400 font-bold">from {$customLand}</div>
        </div>
      </div>
    </a>
  </div>

  <div class="mt-16 glass rounded-2xl p-8 text-center">
    <h2 class="text-2xl font-bold mb-3">How pricing works</h2>
    <p class="text-gray-400 max-w-2xl mx-auto mb-6">No surprises. You see the full breakdown only after your site is built — right before checkout.</p>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-left max-w-3xl mx-auto">
      <div class="glass-light rounded-xl p-4"><div class="text-brand-400 font-semibold mb-1">1 · Template</div><div class="text-sm text-gray-400">One-time from {$min} depending on design. Yours forever.</div></div>
      <div class="glass-light rounded-xl p-4"><div class="text-brand-400 font-semibold mb-1">2 · Plan</div><div class="text-sm text-gray-400">Starter is free on a kfdigitals.com address — paid plans (to {$hostMax}/mo) bundle booking, alerts, shop, blog &amp; chat.</div></div>
      <div class="glass-light rounded-xl p-4"><div class="text-brand-400 font-semibold mb-1">3 · Services</div><div class="text-sm text-gray-400">Optional one-time help: content setup, brand kit, domain &amp; email setup.</div></div>
    </div>
  </div>
</section>

<script>
(function () {
  const cards = [...document.querySelectorAll('#tplGrid [data-industry]')];
  const ACTIVE = ['text-brand-300', 'border-brand-500/50', 'font-semibold'];
  let cat = 'all', type = 'all';
  function apply() {
    cards.forEach(c => {
      const ok = (cat === 'all' || c.dataset.industry === cat) && (type === 'all' || c.dataset.type === type);
      c.classList.toggle('hidden', !ok);
    });
  }
  function wire(bar, pill, set) {
    document.querySelector(bar).addEventListener('click', e => {
      const b = e.target.closest(pill);
      if (!b) return;
      document.querySelectorAll(pill).forEach(p => ACTIVE.forEach(c => p.classList.remove(c)));
      ACTIVE.forEach(c => b.classList.add(c));
      set(b.dataset.cat || b.dataset.tf);
      apply();
    });
  }
  wire('#catBar', '.cat-pill', v => cat = v);
  wire('#typeBar', '.type-pill', v => type = v);

  // Deep link: /templates?cat=hvac opens that category pre-filtered
  const initCat = new URLSearchParams(location.search).get('cat');
  if (initCat) {
    const btn = document.querySelector('.cat-pill[data-cat="' + initCat + '"]');
    if (btn) btn.click();
  }
})();
</script>

HTML
]) ?>
