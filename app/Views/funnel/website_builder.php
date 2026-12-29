<?php
/** /website-builder — the self-service funnel explained. */
$ranges  = (new \App\Services\PricingService())->publicRanges();
$min     = \App\Services\PricingService::dollars($ranges['template_min_cents']);
$hostMax = \App\Services\PricingService::dollars($ranges['hosting_max_cents']);
?>
<?= view('funnel/layout', [
    'title' => 'Website Builder — KF Digitals',
    'body' => view('funnel/_nav', ['active' => 'builder']) . <<<HTML

<section class="gradient-hero relative pt-32 pb-16 px-4">
  <div class="max-w-3xl mx-auto text-center">
    <span class="inline-block px-4 py-1.5 rounded-full text-xs font-semibold tracking-wider uppercase bg-purple-500/20 text-purple-300 mb-5">Self-service</span>
    <h1 class="text-4xl sm:text-5xl font-bold mb-5 leading-tight"><span class="gradient-text">Watch your website come to life as you type.</span></h1>
    <p class="text-gray-400 text-lg mb-8 max-w-xl mx-auto">Pick a design, answer a few questions about your business, and see your real website update live. Pay only when you love it.</p>
    <a href="/templates" class="inline-block px-10 py-4 rounded-xl gradient-accent text-lg font-bold hover:opacity-90 transition-opacity"><i class="fas fa-magic mr-2" aria-hidden="true"></i>Start Building — Free</a>
    <p class="text-xs text-gray-400 mt-3">Free to build · pay only when it goes live</p>
  </div>
</section>

<section class="max-w-5xl mx-auto px-4 py-16">
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
    <div class="glass rounded-2xl p-6"><div class="w-12 h-12 mx-auto rounded-xl gradient-accent flex items-center justify-center mb-4"><i class="fas fa-hand-pointer" aria-hidden="true"></i></div><h3 class="font-bold mb-2">1 · Pick a design</h3><p class="text-sm text-gray-400">Live-preview real templates built for your industry.</p></div>
    <div class="glass rounded-2xl p-6"><div class="w-12 h-12 mx-auto rounded-xl gradient-accent flex items-center justify-center mb-4"><i class="fas fa-keyboard" aria-hidden="true"></i></div><h3 class="font-bold mb-2">2 · Answer a few questions</h3><p class="text-sm text-gray-400">Your site rebuilds itself live with every answer — name, services, photos, contact info.</p></div>
    <div class="glass rounded-2xl p-6"><div class="w-12 h-12 mx-auto rounded-xl gradient-accent flex items-center justify-center mb-4"><i class="fas fa-rocket" aria-hidden="true"></i></div><h3 class="font-bold mb-2">3 · Pay &amp; go live</h3><p class="text-sm text-gray-400">One checkout covers your template, domain and hosting. Your site is live instantly.</p></div>
  </div>
</section>

<section class="max-w-4xl mx-auto px-4 pb-16">
  <h2 class="text-2xl font-bold text-center mb-8">What you get</h2>
  <div class="grid sm:grid-cols-2 gap-4">
    <div class="glass rounded-xl p-5"><i class="fas fa-paint-brush text-brand-400 mb-2" aria-hidden="true"></i><div class="font-semibold mb-1">Live builder</div><p class="text-sm text-gray-400">Your site rebuilds itself as you type — no code, no waiting.</p></div>
    <div class="glass rounded-xl p-5"><i class="fas fa-globe text-brand-400 mb-2" aria-hidden="true"></i><div class="font-semibold mb-1">Your own address</div><p class="text-sm text-gray-400">Every plan publishes on a domain you own — connect yours or we'll help you register it.</p></div>
    <div class="glass rounded-xl p-5"><i class="fas fa-calendar-check text-brand-400 mb-2" aria-hidden="true"></i><div class="font-semibold mb-1">Booking, shop &amp; blog</div><p class="text-sm text-gray-400">Business adds appointment booking, lead alerts, a shop and a blog.</p></div>
    <div class="glass rounded-xl p-5"><i class="fas fa-comments text-brand-400 mb-2" aria-hidden="true"></i><div class="font-semibold mb-1">Chat &amp; business email</div><p class="text-sm text-gray-400">Pro adds a site chat assistant and email on your domain.</p></div>
    <div class="glass rounded-xl p-5"><i class="fas fa-file-export text-brand-400 mb-2" aria-hidden="true"></i><div class="font-semibold mb-1">Yours to keep</div><p class="text-sm text-gray-400">Website purchases include export rights — download a static site or standalone PHP/MySQL package anytime, even if you cancel hosting.</p></div>
    <div class="glass rounded-xl p-5"><i class="fas fa-server text-brand-400 mb-2" aria-hidden="true"></i><div class="font-semibold mb-1">Hosting, optional</div><p class="text-sm text-gray-400">Stay hosted with us for booking, chat and lead alerts — or take your export to any host. Ownership and hosting are separate.</p></div>
  </div>
  <div class="glass rounded-2xl p-6 mt-6 text-center">
    <p class="text-sm text-gray-400 mb-3">Templates from <b class="text-brand-300">{$min}</b> once · hosting <b class="text-brand-300">Free–{$hostMax}/mo</b> · exact total shown at checkout</p>
    <a href="/templates" class="inline-block px-8 py-3 rounded-xl gradient-accent font-bold">Browse Templates</a>
  </div>
</section>

<section class="max-w-4xl mx-auto px-4 pb-16 text-center">
  <p class="text-sm text-gray-400">Want it done for you instead? <a href="/growth" class="text-brand-400 hover:text-brand-300 font-semibold">See the growth program</a> or <a href="/custom" class="text-brand-400 hover:text-brand-300 font-semibold">request a custom design</a>.</p>
</section>

HTML
]) ?>
