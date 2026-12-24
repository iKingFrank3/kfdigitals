<?php
/** /my-site — client portal login (access code + passcode). Vars: $csrfToken,$csrfHash */
?>
<?= view('funnel/layout', [
    'title' => 'Access Your Website | KF Digitals',
    'body' => <<<HTML
<nav class="fixed top-0 left-0 right-0 z-50 bg-surface-900/95 backdrop-blur-xl border-b border-white/10">
  <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
    <a href="/" class="flex items-center gap-2 text-xl font-bold">
      <div class="w-9 h-9 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-sm"></i></div>
      KF Digitals
    </a>
    <a href="/" class="text-sm text-gray-400 hover:text-white"><i class="fas fa-arrow-left mr-1"></i> Home</a>
  </div>
</nav>

<section class="pt-32 pb-20 px-4">
  <div class="max-w-md mx-auto">
    <div class="text-center mb-8">
      <div class="w-14 h-14 rounded-2xl gradient-accent flex items-center justify-center mx-auto mb-5"><i class="fas fa-key text-xl"></i></div>
      <h1 class="text-3xl font-bold mb-2">Your website is waiting</h1>
      <p class="text-gray-400 text-sm">Enter the access code and passcode your designer gave you.</p>
    </div>

    <div class="glass rounded-2xl p-6 sm:p-8">
      <form id="loginForm" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-gray-400 mb-1.5">Access code</label>
          <input name="access_code" required maxlength="12" placeholder="KF-7H3K9" autocomplete="off"
                 class="uppercase tracking-widest font-mono text-center text-lg">
        </div>
        <div>
          <label class="block text-xs font-semibold text-gray-400 mb-1.5">Passcode</label>
          <input name="passcode" type="password" required maxlength="6" inputmode="numeric" placeholder="••••••"
                 autocomplete="off" class="tracking-widest font-mono text-center text-lg">
        </div>
        <button id="loginBtn" class="w-full py-4 rounded-xl gradient-accent font-bold">View My Website</button>
        <div id="loginNote" class="text-xs text-red-400 h-4 text-center"></div>
      </form>
    </div>
    <p class="text-[11px] text-gray-600 text-center mt-6">Lost your code? Ask your designer to send it again.</p>
  </div>
</section>

<script>
document.getElementById('loginForm').addEventListener('submit', async function (e) {
  e.preventDefault();
  const btn = document.getElementById('loginBtn');
  btn.disabled = true;
  const fd = new FormData(this);
  fd.append('{$csrfToken}', '{$csrfHash}');
  const r = await fetch('/my-site/login', { method: 'POST', body: fd })
    .then(x => x.json()).catch(() => ({ success: false }));
  if (r.success && r.redirect) { location.href = r.redirect; return; }
  document.getElementById('loginNote').textContent = r.message || 'Something went wrong';
  btn.disabled = false;
});
</script>
HTML
]) ?>
