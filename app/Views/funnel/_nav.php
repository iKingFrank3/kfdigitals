<?php
/** Shared public marketing nav — responsive, keyboard/screen-reader accessible. */
$current = $active ?? '';
$link = static function (string $key, string $href, string $label) use ($current): string {
    $cls = $current === $key ? 'text-white' : 'text-gray-300 hover:text-white';
    $aria = $current === $key ? ' aria-current="page"' : '';
    return '<a href="' . $href . '"' . $aria . ' class="' . $cls . ' text-sm font-medium">' . esc($label) . '</a>';
};
?>
<nav class="fixed top-0 left-0 right-0 z-50 bg-surface-900/95 backdrop-blur-xl border-b border-white/10" aria-label="Main">
  <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
    <a href="/" class="flex items-center gap-2 text-xl font-bold">
      <div class="w-9 h-9 rounded-lg gradient-accent flex items-center justify-center" aria-hidden="true"><i class="fas fa-code text-sm"></i></div>
      KF Digitals
    </a>
    <div class="hidden md:flex items-center gap-5">
      <?= $link('growth', '/growth', 'Growth') ?>
      <?= $link('services', '/services', 'Services') ?>
      <?= $link('builder', '/website-builder', 'Website Builder') ?>
      <?= $link('templates', '/templates', 'Templates') ?>
      <a href="/#pricing" class="text-sm text-gray-300 hover:text-white font-medium">Pricing</a>
      <a href="/login" class="text-sm px-4 py-2 rounded-lg border border-brand-500/40 text-brand-400 hover:bg-brand-500/10 font-semibold">Sign In</a>
    </div>
    <button id="mnav-btn" class="md:hidden p-2 rounded-lg text-gray-300 hover:text-white" aria-expanded="false" aria-controls="mnav" aria-label="Open menu">
      <i class="fas fa-bars" aria-hidden="true"></i>
    </button>
  </div>
  <div id="mnav" class="hidden md:hidden px-4 pb-4 space-y-1 bg-surface-900 border-t border-white/10">
    <?= $link('growth', '/growth', 'Growth') ?><br>
    <?= $link('services', '/services', 'Services') ?><br>
    <?= $link('builder', '/website-builder', 'Website Builder') ?><br>
    <?= $link('templates', '/templates', 'Templates') ?><br>
    <a href="/#pricing" class="text-sm text-gray-300 hover:text-white font-medium">Pricing</a><br>
    <a href="/login" class="text-sm text-brand-400 font-semibold">Sign In</a>
  </div>
</nav>
<script>
(function(){var b=document.getElementById('mnav-btn'),m=document.getElementById('mnav');
if(!b||!m)return;b.addEventListener('click',function(){var open=!m.classList.contains('hidden');
m.classList.toggle('hidden',open);b.setAttribute('aria-expanded',String(!open));
b.setAttribute('aria-label',open?'Open menu':'Close menu');});
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!m.classList.contains('hidden')){
m.classList.add('hidden');b.setAttribute('aria-expanded','false');b.focus();}});})();
</script>
