<?php
/** /report — public content-report form. Vars: $types, $done, $error, $old */
$old = $old ?? [];
$v = static fn (string $k) => esc((string) ($old[$k] ?? ''));
$typeLabels = [
    'copyright'     => ['Copyright infringement (DMCA)', 'fa-copyright'],
    'trademark'     => ['Trademark or other IP complaint', 'fa-trademark'],
    'abuse'         => ['Fraud, spam, malware, or abuse', 'fa-triangle-exclamation'],
    'accessibility' => ['Accessibility barrier', 'fa-universal-access'],
];
?><!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Report copyright infringement, abuse, or accessibility barriers on KF Digitals hosted content.">
    <title>Report Content | KF Digitals</title>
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
        input,textarea,select{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:.625rem;padding:.65rem .9rem;color:#fff;width:100%;outline:none;transition:border-color .2s}
        input:focus,textarea:focus,select:focus{border-color:#6366f1}
        input::placeholder,textarea::placeholder{color:#6b7280}
        .field-label{display:block;font-size:.8rem;font-weight:600;color:#9ca3af;margin-bottom:.35rem}
    </style>
</head>
<body class="bg-surface-950 text-white font-sans antialiased">
    <nav class="bg-surface-900/95 border-b border-white/10 px-4 h-14 flex items-center justify-between">
        <a href="/" class="flex items-center gap-2 font-bold"><div class="w-8 h-8 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-xs"></i></div>KF Digitals</a>
        <a href="/copyright" class="text-xs text-gray-400 hover:text-brand-400 transition-colors">Copyright &amp; DMCA policy</a>
    </nav>

    <main class="max-w-2xl mx-auto px-4 py-12">
        <?php if (! empty($done)): ?>
        <div class="glass rounded-2xl p-8 text-center">
            <div class="w-14 h-14 rounded-full bg-green-500/20 text-green-300 flex items-center justify-center mx-auto mb-4 text-xl"><i class="fas fa-check"></i></div>
            <h1 class="text-2xl font-bold mb-2">Report received</h1>
            <p class="text-sm text-gray-400 max-w-md mx-auto">Thank you. We review every report and act on valid complaints as described in our policies. Copyright complainants: if your notice is complete, we respond promptly and notify the site owner. Accessibility reports are acknowledged within 3 business days.</p>
            <a href="/" class="inline-block mt-6 px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold">Back to KF Digitals</a>
        </div>
        <?php else: ?>
        <h1 class="text-3xl font-bold mb-2">Report content</h1>
        <p class="text-sm text-gray-400 mb-8">Report copyright infringement, abuse, or accessibility barriers on KF Digitals pages or websites we host. Our <a href="/copyright" class="text-brand-400 underline">Copyright &amp; DMCA Policy</a> explains the process, including counter-notification rights.</p>

        <?php if (! empty($error)): ?>
        <div class="mb-5 px-4 py-3 rounded-xl bg-red-500/10 border border-red-500/30 text-sm text-red-300"><i class="fas fa-exclamation-circle mr-2"></i><?= esc($error) ?></div>
        <?php endif; ?>

        <form method="post" action="/report" class="glass rounded-2xl p-6 space-y-5">
            <input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
            <div style="position:absolute;left:-9999px" aria-hidden="true">
                <label>Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off" value=""></label>
            </div>

            <div>
                <span class="field-label">What are you reporting? *</span>
                <div class="grid sm:grid-cols-2 gap-2">
                    <?php foreach ($typeLabels as $t => [$label, $icon]): ?>
                    <label class="flex items-center gap-2.5 px-3.5 py-3 rounded-xl border cursor-pointer transition-colors <?= ($old['type'] ?? '') === $t ? 'border-brand-500 bg-brand-500/10' : 'border-white/10 hover:border-white/25' ?>">
                        <input type="radio" name="type" value="<?= esc($t) ?>" class="!w-auto" <?= ($old['type'] ?? '') === $t ? 'checked' : '' ?> required>
                        <i class="fas <?= esc($icon) ?> text-brand-400 text-sm"></i>
                        <span class="text-sm"><?= esc($label) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <label class="field-label" for="rUrl">Web address of the content *</label>
                <input id="rUrl" name="url" type="text" maxlength="500" required placeholder="https://example.kfdigitals.com/page-with-the-content" value="<?= $v('url') ?>">
                <p class="text-xs text-gray-400 mt-1">The exact page URL helps us locate it quickly.</p>
            </div>

            <div>
                <label class="field-label" for="rDetails">Describe the issue *</label>
                <textarea id="rDetails" name="details" rows="5" required placeholder="For copyright: identify your work and what is infringing. For abuse: what the site is doing. For accessibility: the barrier, the page, and the assistive technology you use."><?= $v('details') ?></textarea>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="field-label" for="rName">Your full name <span class="text-gray-400 font-normal">(required for copyright)</span></label>
                    <input id="rName" name="name" type="text" maxlength="190" placeholder="Full legal name" value="<?= $v('name') ?>">
                </div>
                <div>
                    <label class="field-label" for="rEmail">Your email *</label>
                    <input id="rEmail" name="email" type="email" maxlength="190" required placeholder="you@example.com" value="<?= $v('email') ?>">
                </div>
                <div>
                    <label class="field-label" for="rPhone">Phone <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input id="rPhone" name="phone" type="tel" maxlength="40" value="<?= $v('phone') ?>">
                </div>
                <div>
                    <label class="field-label" for="rAddress">Mailing address <span class="text-gray-400 font-normal">(required for copyright)</span></label>
                    <input id="rAddress" name="address" type="text" maxlength="400" value="<?= $v('address') ?>">
                </div>
            </div>

            <div id="swornWrap" class="hidden">
                <label class="flex items-start gap-2.5 text-xs text-gray-300 leading-relaxed cursor-pointer rounded-xl border border-white/10 bg-white/5 p-3.5">
                    <input type="checkbox" name="sworn" value="1" class="mt-0.5 shrink-0 !w-auto" <?= ! empty($old['sworn']) ? 'checked' : '' ?>>
                    <span>I have a good-faith belief that the use of the material described above is not authorized by the copyright owner, its agent, or the law. I declare, under penalty of perjury, that the information in this report is accurate and that I am the copyright owner or am authorized to act on the owner's behalf. My typed name above is my electronic signature.</span>
                </label>
            </div>

            <button class="w-full py-3.5 rounded-xl gradient-accent font-bold">Submit report</button>
            <p class="text-xs text-gray-400 text-center">Prefer email? Write to <a href="mailto:contact@kfdigitals.com" class="text-brand-400 underline">contact@kfdigitals.com</a>.</p>
        </form>
        <?php endif; ?>
    </main>

    <?= view('compliance/legal_footer') ?>

<script>
(function () {
    // The sworn DMCA statement only appears for copyright reports.
    var wrap = document.getElementById('swornWrap');
    function sync() {
        var sel = document.querySelector('input[name="type"]:checked');
        wrap.classList.toggle('hidden', !sel || sel.value !== 'copyright');
    }
    document.querySelectorAll('input[name="type"]').forEach(function (r) { r.addEventListener('change', sync); });
    sync();
})();
</script>
</body>
</html>
