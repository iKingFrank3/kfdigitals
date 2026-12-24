<?php
/** /privacy/request — access/correction/deletion intake. Vars: $done, $error, $old */
$old = $old ?? [];
$typeLabels = [
    'access'     => ['Access my data', 'Get a copy of the personal information we hold about you, including your consent records.'],
    'correction' => ['Correct my data', 'Fix inaccurate information in your account or records.'],
    'deletion'   => ['Delete my data', 'Delete your personal information, except records we must keep for legal, tax, and fraud-prevention purposes.'],
];
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Submit a privacy request — access, correction, or deletion of your KF Digitals data.">
    <title>Privacy Request | KF Digitals</title>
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
        input,textarea{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:.625rem;padding:.65rem .9rem;color:#fff;width:100%;outline:none}
        input:focus,textarea:focus{border-color:#6366f1}
        input::placeholder,textarea::placeholder{color:#6b7280}
        .field-label{display:block;font-size:.8rem;font-weight:600;color:#9ca3af;margin-bottom:.35rem}
    </style>
</head>
<body class="bg-surface-950 text-white font-sans antialiased">
    <nav class="bg-surface-900/95 border-b border-white/10 px-4 h-14 flex items-center justify-between">
        <a href="/" class="flex items-center gap-2 font-bold"><div class="w-8 h-8 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-xs"></i></div>KF Digitals</a>
        <a href="/privacy" class="text-xs text-gray-400 hover:text-brand-400 transition-colors">Privacy Policy</a>
    </nav>

    <main class="max-w-xl mx-auto px-4 py-12">
        <?php if (! empty($done)): ?>
        <div class="glass rounded-2xl p-8 text-center">
            <div class="w-14 h-14 rounded-full bg-brand-500/20 text-brand-300 flex items-center justify-center mx-auto mb-4 text-xl"><i class="fas fa-envelope-open-text"></i></div>
            <h1 class="text-2xl font-bold mb-2">Check your inbox</h1>
            <p class="text-sm text-gray-400 max-w-md mx-auto">We sent a verification link to your email. Click it within 48 hours to confirm the request is really yours — we act on verified requests within 30 days. If it wasn't you, ignore the email and nothing happens.</p>
        </div>
        <?php else: ?>
        <h1 class="text-3xl font-bold mb-2">Privacy request</h1>
        <p class="text-sm text-gray-400 mb-8">Request access, correction, or deletion of your personal information. We verify by email first, then respond within 30 days — usually much faster. See our <a href="/privacy" class="text-brand-400 underline">Privacy Policy</a> for what we hold and why.</p>

        <?php if (! empty($error)): ?>
        <div class="mb-5 px-4 py-3 rounded-xl bg-red-500/10 border border-red-500/30 text-sm text-red-300"><?= esc($error) ?></div>
        <?php endif; ?>

        <form method="post" action="/privacy/request" class="glass rounded-2xl p-6 space-y-5">
            <input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
            <div style="position:absolute;left:-9999px" aria-hidden="true">
                <label>Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off" value=""></label>
            </div>

            <div>
                <span class="field-label">What do you need? *</span>
                <div class="space-y-2">
                    <?php foreach ($typeLabels as $t => [$label, $help]): ?>
                    <label class="flex items-start gap-3 px-4 py-3 rounded-xl border cursor-pointer transition-colors <?= ($old['type'] ?? '') === $t ? 'border-brand-500 bg-brand-500/10' : 'border-white/10 hover:border-white/25' ?>">
                        <input type="radio" name="type" value="<?= esc($t) ?>" class="mt-1 !w-auto" <?= ($old['type'] ?? '') === $t ? 'checked' : '' ?> required>
                        <span>
                            <span class="block text-sm font-semibold"><?= esc($label) ?></span>
                            <span class="block text-xs text-gray-400 mt-0.5"><?= esc($help) ?></span>
                        </span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <label class="field-label" for="prEmail">Your email address *</label>
                <input id="prEmail" name="email" type="email" required maxlength="190" placeholder="The address on your account or draft" value="<?= esc((string) ($old['email'] ?? '')) ?>">
                <p class="text-xs text-gray-400 mt-1">Verification links go here — use the address associated with your account or website draft.</p>
            </div>

            <div>
                <label class="field-label" for="prDetails">Details <span class="text-gray-400 font-normal">(optional but helpful)</span></label>
                <textarea id="prDetails" name="details" rows="4" maxlength="4000" placeholder="Anything that helps us locate your records — website address, business name, what needs correcting…"><?= esc((string) ($old['details'] ?? '')) ?></textarea>
            </div>

            <button class="w-full py-3.5 rounded-xl gradient-accent font-bold">Submit request</button>
            <p class="text-xs text-gray-400 text-center">We never discriminate for exercising privacy rights.</p>
        </form>
        <?php endif; ?>
    </main>

    <?= view('compliance/legal_footer') ?>
</body>
</html>
