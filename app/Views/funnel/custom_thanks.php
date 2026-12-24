<?php
/** /custom/thanks — return page after embedded payment (or direct visit).
 *  Vars: $req (custom_requests row or null) */
$scopeLabel = ($req['scope'] ?? '') === 'full' ? 'full website' : 'landing page';
?>
<?= view('funnel/layout', [
    'title' => 'Request Received | KF Digitals',
    'body' => <<<HTML
<nav class="fixed top-0 left-0 right-0 z-50 bg-surface-900/95 backdrop-blur-xl border-b border-white/10">
  <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
    <a href="/" class="flex items-center gap-2 text-xl font-bold">
      <div class="w-9 h-9 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-sm"></i></div>
      KF Digitals
    </a>
    <a href="/templates" class="text-sm text-gray-400 hover:text-white">Templates</a>
  </div>
</nav>
<section class="pt-32 pb-24 px-4 text-center">
  <div class="max-w-lg mx-auto glass rounded-3xl p-10">
    <div class="w-16 h-16 mx-auto rounded-full bg-green-500/20 flex items-center justify-center mb-6"><i class="fas fa-check text-green-400 text-2xl"></i></div>
    <h1 class="text-3xl font-bold mb-3">You're in the build queue</h1>
    <p class="text-gray-400 mb-6">Thanks — we have your {$scopeLabel} request and your payment went through. A designer will review your brief and reach out within <b class="text-gray-200">1 business day</b>.</p>
    <p class="text-xs text-gray-600 mb-8">A receipt and sign-in link are on their way to your email.</p>
    <a href="/" class="inline-block px-8 py-3 rounded-xl gradient-accent font-bold">Back to Home</a>
  </div>
</section>
HTML
]) ?>
