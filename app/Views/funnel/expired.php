<?= view('funnel/layout', [
    'title' => 'Draft Expired | KF Digitals',
    'body' => <<<'HTML'
<div class="min-h-screen grid place-items-center px-4">
  <div class="text-center max-w-md">
    <div class="w-16 h-16 mx-auto rounded-2xl bg-white/5 border border-white/10 flex items-center justify-center mb-6"><i class="fas fa-clock text-2xl text-gray-400"></i></div>
    <h1 class="text-3xl font-bold mb-3">This draft expired</h1>
    <p class="text-gray-400 mb-8">Website drafts expire to keep our preview links private. The good news: building a new one only takes a couple of minutes.</p>
    <a href="/templates" class="inline-block px-8 py-3 rounded-xl gradient-accent font-semibold hover:opacity-90">Start a New Website</a>
    <p class="mt-4"><a href="/" class="text-sm text-gray-500 hover:text-gray-300">← Back to KF Digitals</a></p>
  </div>
</div>
HTML
]) ?>
