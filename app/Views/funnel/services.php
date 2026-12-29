<?php
/** /services — catalog of what KF Digitals actually offers (truthful, quote-based). */
$pricing   = new \App\Services\PricingService();
$svcMin    = \App\Services\PricingService::dollars(min(array_column($pricing->services(), 'price_cents')) ?: 0);
$customLand = \App\Services\PricingService::dollars(\App\Services\PricingService::customPrice('landing'));
$customFull = \App\Services\PricingService::dollars(\App\Services\PricingService::customPrice('full'));
$ranges    = $pricing->publicRanges();
$tplMin    = \App\Services\PricingService::dollars($ranges['template_min_cents']);
$hostMax   = \App\Services\PricingService::dollars($ranges['hosting_max_cents']);
?>
<?= view('funnel/layout', [
    'title' => 'Services — KF Digitals',
    'body' => view('funnel/_nav', ['active' => 'services']) . <<<HTML

<section class="gradient-hero relative pt-32 pb-14 px-4">
  <div class="max-w-3xl mx-auto text-center">
    <h1 class="text-4xl sm:text-5xl font-bold mb-5 leading-tight"><span class="gradient-text">Everything we do, plainly priced.</span></h1>
    <p class="text-gray-400 text-lg max-w-2xl mx-auto">Self-service tools you can start today, and done-for-you services quoted after we review your needs.</p>
  </div>
</section>

<section class="max-w-5xl mx-auto px-4 py-14 grid md:grid-cols-2 gap-6">
  <div class="glass rounded-2xl p-6">
    <div class="w-11 h-11 rounded-xl bg-brand-500/20 flex items-center justify-center mb-4"><i class="fas fa-arrow-trend-up text-brand-400" aria-hidden="true"></i></div>
    <h2 class="font-bold mb-2">Growth websites</h2>
    <p class="text-sm text-gray-400 mb-4">A service-business website built on documented market research — demand, competition, and search behavior in your city — with measurement built in from day one.</p>
    <p class="text-xs text-gray-500 mb-3">Custom-quoted after a market review · no ranking or lead guarantees</p>
    <a href="/growth" class="text-brand-400 hover:text-brand-300 font-semibold text-sm">How it works <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
  </div>

  <div class="glass rounded-2xl p-6">
    <div class="w-11 h-11 rounded-xl bg-purple-500/20 flex items-center justify-center mb-4"><i class="fas fa-magnifying-glass-chart text-purple-400" aria-hidden="true"></i></div>
    <h2 class="font-bold mb-2">Managed SEO — à la carte</h2>
    <p class="text-sm text-gray-400 mb-4">Ongoing audits, keyword tracking, and content improvements for your website — hosted with us or anywhere else. On KF-hosted sites we optimize and publish with your approval (rollback always available); on externally-hosted sites you get the same measurement plus recommendations you or your developer implement.</p>
    <p class="text-xs text-gray-500 mb-3">Monthly subscription, quoted per site · independent of hosting · no ranking guarantees</p>
    <a href="/custom?interest=seo" class="text-brand-400 hover:text-brand-300 font-semibold text-sm">Request a quote <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
  </div>

  <div class="glass rounded-2xl p-6">
    <div class="w-11 h-11 rounded-xl bg-cyan-500/20 flex items-center justify-center mb-4"><i class="fas fa-globe text-cyan-400" aria-hidden="true"></i></div>
    <h2 class="font-bold mb-2">Domains</h2>
    <p class="text-sm text-gray-400 mb-4">Connect a domain you already own, or let us help you register a new one — you're the registered holder, we get delegated management. Domain purchases bundle three months of hosting free; renewals stay yours to keep or move.</p>
    <p class="text-xs text-gray-500 mb-3">Connect · assisted purchase · registration — quoted per domain</p>
    <a href="/custom?interest=domain" class="text-brand-400 hover:text-brand-300 font-semibold text-sm">Get a domain <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
  </div>

  <div class="glass rounded-2xl p-6">
    <div class="w-11 h-11 rounded-xl bg-orange-500/20 flex items-center justify-center mb-4"><i class="fas fa-file-export text-orange-400" aria-hidden="true"></i></div>
    <h2 class="font-bold mb-2">Own your website</h2>
    <p class="text-sm text-gray-400 mb-4">Website purchases include real export rights — download a portable static site, or a standalone PHP/MySQL package that runs on any host. Host it with us, or take it anywhere; cancelling hosting never takes your files back.</p>
    <p class="text-xs text-gray-500 mb-3">Static + PHP/MySQL exports · rentals stay on KF infrastructure</p>
    <a href="/website-builder" class="text-brand-400 hover:text-brand-300 font-semibold text-sm">Start a site <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
  </div>

  <div class="glass rounded-2xl p-6">
    <div class="w-11 h-11 rounded-xl bg-green-500/20 flex items-center justify-center mb-4"><i class="fas fa-magic text-green-400" aria-hidden="true"></i></div>
    <h2 class="font-bold mb-2">Self-service website builder</h2>
    <p class="text-sm text-gray-400 mb-4">Pick a design for your industry, answer a few questions, and watch your site assemble live. Free to build — pay only when it goes live.</p>
    <p class="text-xs text-gray-500 mb-3">Templates from {$tplMin} once · hosting Free–{$hostMax}/mo</p>
    <a href="/website-builder" class="text-brand-400 hover:text-brand-300 font-semibold text-sm">Try the builder <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
  </div>

  <div class="glass rounded-2xl p-6">
    <div class="w-11 h-11 rounded-xl bg-yellow-500/20 flex items-center justify-center mb-4"><i class="fas fa-pencil-ruler text-yellow-400" aria-hidden="true"></i></div>
    <h2 class="font-bold mb-2">Custom design</h2>
    <p class="text-sm text-gray-400 mb-4">One-of-a-kind websites designed by humans for businesses that don't fit a template — landing pages from <b class="text-brand-300">{$customLand}</b>, full sites from <b class="text-brand-300">{$customFull}</b>.</p>
    <p class="text-xs text-gray-500 mb-3">Free quote, or start with a small deposit</p>
    <a href="/custom" class="text-brand-400 hover:text-brand-300 font-semibold text-sm">Request a custom design <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
  </div>

  <div class="glass rounded-2xl p-6">
    <div class="w-11 h-11 rounded-xl bg-blue-500/20 flex items-center justify-center mb-4"><i class="fas fa-wand-magic-sparkles text-blue-400" aria-hidden="true"></i></div>
    <h2 class="font-bold mb-2">Done-for-you extras</h2>
    <p class="text-sm text-gray-400 mb-4">Content writing, brand kit, domain &amp; email setup — one-time add-ons loaded straight into your site, from {$svcMin}.</p>
    <a href="/login" class="text-brand-400 hover:text-brand-300 font-semibold text-sm">Available in your account <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
  </div>

  <div class="glass rounded-2xl p-6">
    <div class="w-11 h-11 rounded-xl bg-pink-500/20 flex items-center justify-center mb-4"><i class="fas fa-id-card text-pink-400" aria-hidden="true"></i></div>
    <h2 class="font-bold mb-2">Provider network</h2>
    <p class="text-sm text-gray-400 mb-4">For service businesses: buy consented customer leads in your area, rent a locally-built website routed to your business, or redirect it to yours — verified routing, real consent, no shared lists.</p>
    <a href="/account/provider" class="text-brand-400 hover:text-brand-300 font-semibold text-sm">Provider onboarding <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
  </div>
</section>

HTML
]) ?>
