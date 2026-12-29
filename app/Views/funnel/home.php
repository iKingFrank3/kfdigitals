<?php
/** Home — B2B growth services primary, self-service builder secondary. */
$min = \App\Services\PricingService::dollars($ranges['template_min_cents']);
$max = \App\Services\PricingService::dollars($ranges['template_max_cents']);
$hostMax = \App\Services\PricingService::dollars($ranges['hosting_max_cents']);
$pricing = new \App\Services\PricingService();
$hostBiz = \App\Services\PricingService::dollars($pricing->planPrice('business'));
$svcMin  = \App\Services\PricingService::dollars(min(array_column($pricing->services(), 'price_cents')) ?: 0);
$customLand = \App\Services\PricingService::dollars(\App\Services\PricingService::customPrice('landing'));
$customFull = \App\Services\PricingService::dollars(\App\Services\PricingService::customPrice('full'));

$industries = [];
foreach ($templates as $t) {
    $industries[$t['industry_slug']] = $t['industry_name'];
}
ksort($industries);
$catLinks = '';
foreach ($industries as $slug => $name) {
    $catLinks .= '    <a href="/templates?cat=' . esc($slug) . '" class="glass px-6 py-4 rounded-xl text-center font-semibold text-gray-200 hover:text-brand-300 hover:border-brand-500/50 transition-colors">' . esc($name) . ' <i class="fas fa-arrow-right text-xs text-brand-400" aria-hidden="true"></i></a>' . "\n";
}
?>
<?= view('funnel/layout', [
    'title' => 'KF Digitals — Growth Websites &amp; SEO for Service Businesses',
    'body' => view('funnel/_nav', ['active' => '']) . <<<HTML

<!-- HERO — primary B2B pitch -->
<section class="gradient-hero relative pt-32 pb-20 px-4 overflow-hidden">
  <div class="max-w-4xl mx-auto text-center">
    <span class="inline-block px-4 py-1.5 rounded-full text-xs font-semibold tracking-wider uppercase bg-brand-500/20 text-brand-300 mb-5">Websites engineered around real local demand</span>
    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold mb-6 leading-tight"><span class="gradient-text">A website built on market research — not guesswork.</span></h1>
    <p class="text-gray-400 text-lg mb-8 max-w-2xl mx-auto">We study demand and competition in your service area first, then build a website around what people actually search for. You review the evidence and the site before you pay.</p>
    <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
      <a href="/growth" class="inline-block px-8 py-4 rounded-xl gradient-accent text-lg font-bold hover:opacity-90 transition-opacity">Request a Growth Website</a>
      <a href="/website-builder" class="inline-block px-8 py-4 rounded-xl border-2 border-white/20 text-gray-200 hover:border-brand-500/50 hover:text-brand-300 font-bold transition-colors">Explore the Website Builder</a>
    </div>
    <p class="text-xs text-gray-400 mt-4">Self-service builder is free to try · no ranking or lead guarantees — we show the research and let the evidence speak</p>
  </div>
</section>

<!-- HOW GROWTH WORKS -->
<section class="max-w-5xl mx-auto px-4 py-16">
  <h2 class="text-3xl font-bold text-center mb-2">How a growth website works</h2>
  <p class="text-gray-400 text-center mb-10 max-w-xl mx-auto">Every engagement starts with research you can read — search demand, local competition, and realistic capacity in your market.</p>
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
    <div class="glass rounded-2xl p-6"><div class="w-12 h-12 mx-auto rounded-xl gradient-accent flex items-center justify-center mb-4"><i class="fas fa-magnifying-glass-chart" aria-hidden="true"></i></div><h3 class="font-bold mb-2">1 · We research your market</h3><p class="text-sm text-gray-400">Real search volumes, competitors, and service gaps in your city — documented before anything is built.</p></div>
    <div class="glass rounded-2xl p-6"><div class="w-12 h-12 mx-auto rounded-xl gradient-accent flex items-center justify-center mb-4"><i class="fas fa-file-lines" aria-hidden="true"></i></div><h3 class="font-bold mb-2">2 · We build the site</h3><p class="text-sm text-gray-400">A service-business website written from that research — accurate claims, real contact paths, no filler.</p></div>
    <div class="glass rounded-2xl p-6"><div class="w-12 h-12 mx-auto rounded-xl gradient-accent flex items-center justify-center mb-4"><i class="fas fa-chart-line" aria-hidden="true"></i></div><h3 class="font-bold mb-2">3 · We measure and improve</h3><p class="text-sm text-gray-400">Ongoing SEO audits and recommendations with your approval on every change — nothing edits itself.</p></div>
  </div>
  <div class="text-center mt-8"><a href="/services" class="text-brand-400 hover:text-brand-300 font-semibold text-sm">See all growth services <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a></div>
</section>

<!-- BUILDER — secondary -->
<section id="templates" class="max-w-7xl mx-auto px-4 pb-16">
  <div class="glass rounded-3xl p-8 lg:p-10">
    <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase bg-purple-500/20 text-purple-300 mb-4">Do it yourself</span>
    <h2 class="text-2xl font-bold mb-3">Prefer to build it yourself?</h2>
    <p class="text-gray-400 max-w-xl mb-6">The same platform powers our self-service builder — pick a design, answer a few questions, and watch your site assemble live. Free to build; pay only when it goes live.</p>
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 max-w-3xl">
{$catLinks}    </div>
    <div class="mt-6 flex flex-wrap gap-4 items-center">
      <a href="/website-builder" class="inline-block px-6 py-3 rounded-xl border border-brand-500/60 text-brand-300 hover:bg-brand-500/10 font-bold text-sm transition-colors"><i class="fas fa-magic mr-2" aria-hidden="true"></i>How the builder works</a>
      <a href="/templates" class="text-brand-400 hover:text-brand-300 font-semibold text-sm">Browse templates <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
    </div>
  </div>
</section>

<!-- PROVIDERS -->
<section class="max-w-4xl mx-auto px-4 pb-16">
  <div class="glass rounded-3xl p-8 lg:p-10 text-center">
    <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold tracking-wider uppercase bg-green-500/20 text-green-300 mb-4">For service providers</span>
    <h2 class="text-2xl font-bold mb-3">Run a service business?</h2>
    <p class="text-gray-400 max-w-xl mx-auto mb-6">Join our provider network to purchase consented customer leads in your service area, rent a fully-built website routed to your business, redirect it to your own site, or add your branding with our builder.</p>
    <a href="/account/provider" class="inline-block px-8 py-3 rounded-xl border-2 border-green-500/50 text-green-300 hover:bg-green-500/10 font-bold transition-colors"><i class="fas fa-id-card mr-2" aria-hidden="true"></i>Provider Onboarding</a>
  </div>
</section>

<!-- PRICING EXPLAINER (ranges only) -->
<section id="pricing" class="max-w-4xl mx-auto px-4 pb-20">
  <div class="glass rounded-3xl p-8 lg:p-10">
    <h2 class="text-2xl font-bold text-center mb-2">Simple, honest pricing</h2>
    <p class="text-gray-400 text-center mb-8 max-w-xl mx-auto">You see your exact total at checkout — before you pay. Here's the breakdown:</p>
    <div class="space-y-4">
      <div class="flex items-start gap-4 glass-light rounded-xl p-4">
        <div class="w-9 h-9 rounded-lg bg-brand-500/20 flex items-center justify-center shrink-0"><i class="fas fa-palette text-brand-400" aria-hidden="true"></i></div>
        <div><div class="font-semibold">Website template <span class="text-brand-400 ml-1">from {$min} once</span></div><div class="text-sm text-gray-400">One-time price, depends on the design you pick. Yours forever.</div></div>
      </div>
      <div class="flex items-start gap-4 glass-light rounded-xl p-4">
        <div class="w-9 h-9 rounded-lg bg-purple-500/20 flex items-center justify-center shrink-0"><i class="fas fa-server text-purple-400" aria-hidden="true"></i></div>
        <div><div class="font-semibold">Website plan <span class="text-brand-400 ml-1">Free–{$hostMax}/mo</span></div><div class="text-sm text-gray-400">Starter builds free — every plan publishes on your own domain (connect one you own, or we help you register it) · Business {$hostBiz}/mo adds booking, alerts, shop &amp; blog · Pro {$hostMax}/mo adds chat, business email and hands-on domain setup. Yearly saves 2 months.</div></div>
      </div>
      <div class="flex items-start gap-4 glass-light rounded-xl p-4">
        <div class="w-9 h-9 rounded-lg bg-green-500/20 flex items-center justify-center shrink-0"><i class="fas fa-wand-magic-sparkles text-green-400" aria-hidden="true"></i></div>
        <div><div class="font-semibold">Done-for-you services <span class="text-brand-400 ml-1">from {$svcMin} once</span></div><div class="text-sm text-gray-400">We write and load your content, build your brand kit, or set up your domain &amp; email — one-time, only if you want the help.</div></div>
      </div>
      <div class="flex items-start gap-4 glass-light rounded-xl p-4">
        <div class="w-9 h-9 rounded-lg bg-yellow-500/20 flex items-center justify-center shrink-0"><i class="fas fa-arrow-trend-up text-yellow-400" aria-hidden="true"></i></div>
        <div><div class="font-semibold">Growth services <span class="text-brand-400 ml-1">custom-quoted</span></div><div class="text-sm text-gray-400">Research-backed websites, managed SEO, and lead market access are quoted after we review your market — no surprises.</div></div>
      </div>
    </div>
    <div class="text-center mt-8"><a href="/growth" class="inline-block px-8 py-3 rounded-xl gradient-accent font-bold">Request a Growth Consultation</a></div>
  </div>
</section>

<!-- CUSTOM DESIGN -->
<section class="max-w-4xl mx-auto px-4 pb-16">
  <div class="glass rounded-3xl p-8 lg:p-10 text-center">
    <h2 class="text-2xl font-bold mb-3">Need something fully custom?</h2>
    <p class="text-gray-400 max-w-xl mx-auto mb-6">Tell us about your business and our designers build a one-of-a-kind website — no templates, no compromises. Custom landing pages from <b class="text-brand-300">{$customLand}</b>, full sites from <b class="text-brand-300">{$customFull}</b>. Request a free quote or start with a small deposit.</p>
    <a href="/custom" class="inline-block px-8 py-3 rounded-xl border-2 border-brand-500/60 text-brand-300 hover:bg-brand-500/10 font-bold transition-colors"><i class="fas fa-pencil-ruler mr-2" aria-hidden="true"></i>Request a Custom Design</a>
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
