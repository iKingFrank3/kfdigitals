<?php
/** Material-change re-acceptance interstitial. Vars: $docs, $next */
$titles = array_column($docs ?? [], 'title');
$acceptText = 'I have reviewed and accept the updated ' . implode(' and ', array_map('esc', $titles)) . '.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Updated terms — review required | KF Digitals</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['Inter','system-ui','sans-serif'] },
            colors: { brand:{300:'#a5b4fc',400:'#818cf8',500:'#6366f1'}, surface:{800:'#1e293b',900:'#0f172a',950:'#020617'} }
        }}};
    </script>
    <style>
        .gradient-accent{background:linear-gradient(135deg,#6366f1 0%,#8b5cf6 50%,#a78bfa 100%)}
        .glass{background:rgba(255,255,255,.05);backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,.1)}
    </style>
</head>
<body class="bg-surface-950 text-white font-sans antialiased min-h-screen flex items-center justify-center px-4">
    <div class="max-w-lg w-full glass rounded-2xl p-8">
        <div class="w-12 h-12 rounded-xl gradient-accent flex items-center justify-center mb-4"><i class="fas fa-file-contract"></i></div>
        <h1 class="text-xl font-bold mb-2">We've updated our legal terms</h1>
        <p class="text-sm text-gray-400 mb-5">Before continuing, please review <?= count($docs) === 1 ? 'this updated document' : 'these updated documents' ?>. They apply to your account and subscription going forward.</p>

        <div class="space-y-2 mb-5">
            <?php foreach ($docs as $d): ?>
            <a href="<?= esc($d['path'], 'attr') ?>" target="_blank" rel="noopener" class="flex items-center justify-between px-4 py-3 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 transition-colors">
                <span class="text-sm font-semibold"><i class="fas fa-arrow-up-right-from-square text-xs text-brand-400 mr-2"></i><?= esc($d['title']) ?></span>
                <span class="text-xs text-gray-500">v<?= esc($d['version']) ?> · <?= esc($d['date']) ?></span>
            </a>
            <?php endforeach; ?>
        </div>

        <label class="flex items-start gap-3 text-sm text-gray-300 leading-relaxed cursor-pointer rounded-xl border border-white/10 bg-white/5 p-4 mb-4">
            <input type="checkbox" id="raAccept" class="mt-1 shrink-0" style="width:auto">
            <span><?= $acceptText ?></span>
        </label>
        <p id="raErr" class="text-xs text-red-400 h-4 mb-2"></p>

        <button id="raBtn" class="w-full py-3.5 rounded-xl gradient-accent font-bold disabled:opacity-40" disabled>Continue to my account</button>
        <p class="text-xs text-gray-500 text-center mt-3">Questions? Email <a href="mailto:contact@kfdigitals.com" class="text-brand-400 underline">contact@kfdigitals.com</a> — or <a href="/logout" class="text-gray-400 underline">log out</a>.</p>
    </div>

<script>
(function () {
    var ck = document.getElementById('raAccept');
    var btn = document.getElementById('raBtn');
    ck.addEventListener('change', function () { btn.disabled = !ck.checked; });
    btn.addEventListener('click', function () {
        btn.disabled = true; btn.textContent = 'Saving…';
        var fd = new FormData();
        fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
        fd.append('accept', '1');
        fetch('/account/reaccept', { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (j.success) {
                    location.href = <?= json_encode(($next ?? '') !== '' && str_starts_with((string) ($next ?? ''), '/account') ? $next : '/account') ?>;
                    return;
                }
                document.getElementById('raErr').textContent = j.message || 'Could not save — try again';
                btn.disabled = false; btn.textContent = 'Continue to my account';
            })
            .catch(function () {
                document.getElementById('raErr').textContent = 'Network error — try again';
                btn.disabled = false; btn.textContent = 'Continue to my account';
            });
    });
})();
</script>
</body>
</html>
