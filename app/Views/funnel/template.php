<?php
/** Single template preview — /templates/{slug} */
$slug = esc($tpl['slug']);
$type = $tpl['template_type'] === 'full-site' ? 'Full Website' : 'Landing Page';
$csrfField = csrf_field();
?>
<?= view('funnel/layout', [
    'title' => esc($tpl['name']) . ' Template | KF Digitals',
    'body' => <<<HTML
<nav class="fixed top-0 left-0 right-0 z-50 bg-surface-900/95 backdrop-blur-xl border-b border-white/10">
  <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
    <a href="/" class="flex items-center gap-2 text-xl font-bold">
      <div class="w-9 h-9 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-sm"></i></div>
      KF Digitals
    </a>
    <a href="/templates" class="text-sm text-gray-400 hover:text-white"><i class="fas fa-arrow-left mr-1"></i> All Templates</a>
  </div>
</nav>

<section class="pt-24 pb-8 max-w-7xl mx-auto px-4">
  <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
    <div>
      <div class="text-xs text-brand-400 font-semibold uppercase tracking-wider mb-1">{$type} · Live Preview</div>
      <h1 class="text-3xl font-bold">{$tpl['name']}</h1>
      <div class="text-green-400 font-bold mt-1">{$price} one-time <span class="text-xs text-gray-500 font-normal">+ plan (free tier included) · optional done-for-you services</span></div>
    </div>
    <form method="post" action="/create">
      {$csrfField}
      <input type="hidden" name="template" value="{$slug}">
      <button type="submit" class="px-8 py-4 rounded-xl gradient-accent font-bold text-lg hover:opacity-90 transition-opacity flex items-center gap-3">
        <i class="fas fa-magic"></i> Start Customizing — Free
      </button>
    </form>
  </div>
  <p class="text-gray-400 mb-6 max-w-2xl">This is the live template. Hit <b class="text-white">Start Customizing</b> and watch it become <i>your</i> website as you fill in a few quick details. No payment until you're happy. <a href="/custom" class="text-brand-400 hover:text-brand-300 font-semibold">Need something more bespoke? Request a custom design →</a></p>

  <div class="rounded-2xl overflow-hidden border border-white/10" style="height:75vh">
    <iframe src="/templates/{$slug}/frame" class="w-full h-full bg-white" title="Template preview"></iframe>
  </div>
</section>
HTML
]) ?>
