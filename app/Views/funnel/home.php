<?php
/** SaaS home — hero, live template gallery, pricing explainer (ranges only). */
$min = \App\Services\PricingService::dollars($ranges['template_min_cents']);
$max = \App\Services\PricingService::dollars($ranges['template_max_cents']);
$hostMax = \App\Services\PricingService::dollars($ranges['hosting_max_cents']);
$pricing = new \App\Services\PricingService();
$hostBiz = \App\Services\PricingService::dollars($pricing->planPrice('business'));
$svcMin  = \App\Services\PricingService::dollars(min(array_column($pricing->services(), 'price_cents')) ?: 0);
$customLand = \App\Services\PricingService::dollars(\App\Services\PricingService::customPrice('landing'));
$customFull = \App\Services\PricingService::dollars(\App\Services\PricingService::customPrice('full'));
$year = date('Y');

// Industry word links — consolidated alternative to the card grid
$industries = [];
foreach ($templates as $t) {
    $industries[$t['industry_slug']] = $t['industry_name'];
}
ksort($industries);
$catLinks = '';
foreach ($industries as $slug => $name) {
    $catLinks .= '    <a href="/templates?cat=' . esc($slug) . '" class="glass px-6 py-4 rounded-xl text-center font-semibold text-gray-200 hover:text-brand-300 hover:border-brand-500/50 transition-colors">' . esc($name) . ' <i class="fas fa-arrow-right text-xs text-brand-400"></i></a>' . "\n";
}
?>
<?= view('funnel/layout', [
    'title' => 'KF Digitals — Your Website, Built Live',
    'body' => <<<HTML
<nav class="fixed top-0 left-0 right-0 z-50 bg-surface-900/95 backdrop-blur-xl border-b border-white/10">
  <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
    <a href="/" class="flex items-center gap-2 text-xl font-bold">
      <div class="w-9 h-9 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-sm"></i></div>
      KF Digitals
    </a>
    <div class="flex items-center gap-5">
      <a href="/templates" class="text-sm text-gray-300 hover:text-white font-medium">Templates</a>
      <a href="#features" class="text-sm text-gray-300 hover:text-white font-medium">Features</a>
      <a href="#pricing" class="text-sm text-gray-300 hover:text-white font-medium">Pricing</a>
      <a href="/login" class="text-sm px-4 py-2 rounded-lg border border-brand-500/40 text-brand-400 hover:bg-brand-500/10 font-semibold">Sign In</a>
    </div>
  </div>
</nav>

<!-- HERO -->
<section class="gradient-hero relative pt-32 pb-20 text-center px-4 overflow-hidden">
  <div class="max-w-3xl mx-auto">
    <span class="inline-block px-4 py-1.5 rounded-full text-xs font-semibold tracking-wider uppercase bg-brand-500/20 text-brand-300 mb-5">Websites that build themselves</span>
    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold mb-6 leading-tight"><span class="gradient-text">Watch your website come to life as you type.</span></h1>
    <p class="text-gray-400 text-lg mb-8 max-w-xl mx-auto">Pick a design, answer a few questions about your business, and see your real website update live. Pay only when you love it.</p>
    <a href="/templates" class="inline-block px-10 py-4 rounded-xl gradient-accent text-lg font-bold hover:opacity-90 transition-opacity"><i class="fas fa-magic mr-2"></i>Preview Your Website</a>
    <p class="text-xs text-gray-400 mt-3">Free to build · pay only when it goes live</p>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="max-w-5xl mx-auto px-4 py-16">
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
    <div class="glass rounded-2xl p-6"><div class="w-12 h-12 mx-auto rounded-xl gradient-accent flex items-center justify-center mb-4"><i class="fas fa-hand-pointer"></i></div><h3 class="font-bold mb-2">1 · Pick a design</h3><p class="text-sm text-gray-400">Live-preview real templates built for your industry.</p></div>
    <div class="glass rounded-2xl p-6"><div class="w-12 h-12 mx-auto rounded-xl gradient-accent flex items-center justify-center mb-4"><i class="fas fa-keyboard"></i></div><h3 class="font-bold mb-2">2 · Answer a few questions</h3><p class="text-sm text-gray-400">Your site rebuilds itself live with every answer — name, services, photos, contact info.</p></div>
    <div class="glass rounded-2xl p-6"><div class="w-12 h-12 mx-auto rounded-xl gradient-accent flex items-center justify-center mb-4"><i class="fas fa-rocket"></i></div><h3 class="font-bold mb-2">3 · Pay &amp; go live</h3><p class="text-sm text-gray-400">One checkout covers your template, address and hosting. Your site is live instantly.</p></div>
  </div>
</section>

<!-- TEMPLATE GALLERY -->
<section id="templates" class="max-w-7xl mx-auto px-4 pb-16">
  <h2 class="text-3xl font-bold text-center mb-2">Preview Your Website</h2>
  <p class="text-gray-400 text-center mb-8">Pick your business type to see live sites built for it.</p>
  <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 max-w-3xl mx-auto">
{$catLinks}  </div>
  <div class="text-center mt-6"><a href="/templates" class="text-brand-400 hover:text-brand-300 font-semibold text-sm">View all templates <i class="fas fa-arrow-right text-xs"></i></a></div>
</section>

<!-- FEATURES -->
<section id="features" class="max-w-4xl mx-auto px-4 pb-16">
  <h2 class="text-2xl font-bold text-center mb-8">What you get</h2>
  <div class="grid sm:grid-cols-2 gap-4">
    <div class="glass rounded-xl p-5"><i class="fas fa-paint-brush text-brand-400 mb-2"></i><div class="font-semibold mb-1">Live builder</div><p class="text-sm text-gray-400">Your site rebuilds itself as you type — no code, no waiting.</p></div>
    <div class="glass rounded-xl p-5"><i class="fas fa-globe text-brand-400 mb-2"></i><div class="font-semibold mb-1">Your own address</div><p class="text-sm text-gray-400">Free on kfdigitals.com — or yourname.com with Pro.</p></div>
    <div class="glass rounded-xl p-5"><i class="fas fa-calendar-check text-brand-400 mb-2"></i><div class="font-semibold mb-1">Booking, shop &amp; blog</div><p class="text-sm text-gray-400">Business adds appointment booking, lead alerts, a shop and a blog.</p></div>
    <div class="glass rounded-xl p-5"><i class="fas fa-comments text-brand-400 mb-2"></i><div class="font-semibold mb-1">Chat &amp; business email</div><p class="text-sm text-gray-400">Pro adds a site chat assistant and email on your domain.</p></div>
  </div>
</section>

<!-- CUSTOM DESIGN -->
<section class="max-w-4xl mx-auto px-4 pb-16">
  <div class="glass rounded-3xl p-8 lg:p-10 text-center">
    <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase bg-purple-500/20 text-purple-300 mb-4">Done-for-you</span>
    <h2 class="text-2xl font-bold mb-3">Don't see your industry? Get a custom design.</h2>
    <p class="text-gray-400 max-w-xl mx-auto mb-6">Tell us about your business and our designers build a one-of-a-kind website — no templates, no compromises. Custom landing pages from <b class="text-brand-300">{$customLand}</b>, full sites from <b class="text-brand-300">{$customFull}</b>. Request a free quote or start with a small deposit.</p>
    <a href="/custom" class="inline-block px-8 py-3 rounded-xl border-2 border-brand-500/60 text-brand-300 hover:bg-brand-500/10 font-bold transition-colors"><i class="fas fa-pencil-ruler mr-2"></i>Request a Custom Design</a>
  </div>
</section>

<!-- PRICING EXPLAINER (ranges only) -->
<section id="pricing" class="max-w-4xl mx-auto px-4 pb-20">
  <div class="glass rounded-3xl p-8 lg:p-10">
    <h2 class="text-2xl font-bold text-center mb-2">Simple, honest pricing</h2>
    <p class="text-gray-400 text-center mb-8 max-w-xl mx-auto">You see your exact total at checkout — after your site is built. Here's the breakdown:</p>
    <div class="space-y-4">
      <div class="flex items-start gap-4 glass-light rounded-xl p-4">
        <div class="w-9 h-9 rounded-lg bg-brand-500/20 flex items-center justify-center shrink-0"><i class="fas fa-palette text-brand-400"></i></div>
        <div><div class="font-semibold">Website template <span class="text-brand-400 ml-1">from {$min} once</span></div><div class="text-sm text-gray-400">One-time price, depends on the design you pick. Yours forever.</div></div>
      </div>
      <div class="flex items-start gap-4 glass-light rounded-xl p-4">
        <div class="w-9 h-9 rounded-lg bg-purple-500/20 flex items-center justify-center shrink-0"><i class="fas fa-server text-purple-400"></i></div>
        <div><div class="font-semibold">Website plan <span class="text-brand-400 ml-1">Free–{$hostMax}/mo</span></div><div class="text-sm text-gray-400">Starter is free forever on a kfdigitals.com address · Business {$hostBiz}/mo adds booking, alerts, shop &amp; blog · Pro {$hostMax}/mo adds a custom domain we register plus chat and business email. Yearly saves 2 months.</div></div>
      </div>
      <div class="flex items-start gap-4 glass-light rounded-xl p-4">
        <div class="w-9 h-9 rounded-lg bg-green-500/20 flex items-center justify-center shrink-0"><i class="fas fa-wand-magic-sparkles text-green-400"></i></div>
        <div><div class="font-semibold">Done-for-you services <span class="text-brand-400 ml-1">from {$svcMin} once</span></div><div class="text-sm text-gray-400">We write and load your content, build your brand kit, or set up your domain &amp; email — one-time, only if you want the help.</div></div>
      </div>
    </div>
    <div class="text-center mt-8"><a href="/templates" class="inline-block px-8 py-3 rounded-xl gradient-accent font-bold">Start Building — Free</a></div>
  </div>
</section>

<!-- RECENTLY LAUNCHED (compact strip) -->
<section class="max-w-xl mx-auto px-4 pb-12 text-center">
  <p class="text-xs text-gray-400 uppercase tracking-wider mb-3">Recently launched — real client sites</p>
  <div class="grid grid-cols-2 gap-3">
    <a href="https://marieallen.com/" target="_blank" rel="noopener" class="glass rounded-xl overflow-hidden hover:border-brand-500/50 transition-colors">
      <div class="aspect-[16/9] bg-surface-800 relative overflow-hidden">
        <iframe src="https://marieallen.com/" loading="lazy" scrolling="no" tabindex="-1" title="Marie Allen — live client site"
          style="position:absolute;top:0;left:50%;width:1280px;height:720px;margin-left:-640px;transform:scale(0.16);transform-origin:top center;border:0;pointer-events:none;"></iframe>
      </div>
      <div class="px-3 py-2 text-xs font-semibold text-gray-300">Marie Allen</div>
    </a>
    <a href="https://sodaafricanhairbraiding.com/" target="_blank" rel="noopener" class="glass rounded-xl overflow-hidden hover:border-brand-500/50 transition-colors">
      <div class="aspect-[16/9] bg-surface-800 relative overflow-hidden">
        <iframe src="https://sodaafricanhairbraiding.com/" loading="lazy" scrolling="no" tabindex="-1" title="Soda African Hair Braiding — live client site"
          style="position:absolute;top:0;left:50%;width:1280px;height:720px;margin-left:-640px;transform:scale(0.16);transform-origin:top center;border:0;pointer-events:none;"></iframe>
      </div>
      <div class="px-3 py-2 text-xs font-semibold text-gray-300">Soda African Hair Braiding</div>
    </a>
  </div>
</section>

HTML
]) ?>