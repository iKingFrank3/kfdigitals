<?php
/** /growth — the demand-driven growth program explained. */
?>
<?= view('funnel/layout', [
    'title' => 'KF Digitals Growth — Research-Backed Websites for Service Businesses',
    'body' => view('funnel/_nav', ['active' => 'growth']) . <<<HTML

<section class="gradient-hero relative pt-32 pb-16 px-4">
  <div class="max-w-3xl mx-auto text-center">
    <span class="inline-block px-4 py-1.5 rounded-full text-xs font-semibold tracking-wider uppercase bg-brand-500/20 text-brand-300 mb-5">Growth program</span>
    <h1 class="text-4xl sm:text-5xl font-bold mb-5 leading-tight"><span class="gradient-text">Demand first. Website second.</span></h1>
    <p class="text-gray-400 text-lg max-w-2xl mx-auto">Most agencies build a website and hope people find it. We do the research first — then build, measure, and improve around it.</p>
  </div>
</section>

<section class="max-w-4xl mx-auto px-4 py-14 space-y-6">
  <div class="glass rounded-2xl p-6">
    <h2 class="text-xl font-bold mb-2"><i class="fas fa-magnifying-glass-chart text-brand-400 mr-2" aria-hidden="true"></i>Market research you can read</h2>
    <p class="text-sm text-gray-400">Before anything is built, we document real search demand, local competition, and service gaps for your trade and city. You review the same evidence we do — keyword volumes, competitor presence, and a written rationale. If a market doesn't support the investment, we say so.</p>
  </div>
  <div class="glass rounded-2xl p-6">
    <h2 class="text-xl font-bold mb-2"><i class="fas fa-file-lines text-brand-400 mr-2" aria-hidden="true"></i>A website written from the evidence</h2>
    <p class="text-sm text-gray-400">Pages are written for the services and questions your customers actually search for. Accurate claims only — no invented credentials, no stock testimonials, no "best in town" we can't support. Your site is built on a platform you can also edit yourself.</p>
  </div>
  <div class="glass rounded-2xl p-6">
    <h2 class="text-xl font-bold mb-2"><i class="fas fa-chart-line text-brand-400 mr-2" aria-hidden="true"></i>Measured, audited, improved</h2>
    <p class="text-sm text-gray-400">We track how the site actually performs — visits, form submissions, qualified leads — and run scheduled SEO audits. Recommendations go to you (or your account) for approval; nothing changes silently, and every published change keeps a rollback point.</p>
  </div>
  <div class="glass rounded-2xl p-6">
    <h2 class="text-xl font-bold mb-2"><i class="fas fa-handshake text-brand-400 mr-2" aria-hidden="true"></i>What we don't do</h2>
    <p class="text-sm text-gray-400">We don't guarantee rankings, leads, or revenue — no one honestly can. We don't use fake reviews, doorway pages, or keyword stuffing. If a tactic risks your domain or your reputation, it's off the table.</p>
  </div>
</section>

<section class="max-w-4xl mx-auto px-4 pb-16">
  <div class="glass rounded-3xl p-8 lg:p-10 text-center">
    <h2 class="text-2xl font-bold mb-3">Request a growth consultation</h2>
    <p class="text-gray-400 max-w-xl mx-auto mb-6">Tell us about your business and service area. We'll review the market and come back with the evidence — and a straight answer about whether this fits.</p>
    <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
      <a href="/custom?interest=growth" class="inline-block px-8 py-4 rounded-xl gradient-accent text-lg font-bold hover:opacity-90 transition-opacity">Request a Growth Website</a>
      <a href="/services" class="text-brand-400 hover:text-brand-300 font-semibold text-sm">Compare all services <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
    </div>
  </div>
</section>

HTML
]) ?>
