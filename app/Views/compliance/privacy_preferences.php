<?php
/** /privacy/preferences — cookie + marketing preferences. Vars: $done, $error, $email, $current */
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manage your KF Digitals privacy preferences — cookies and marketing email.">
    <title>Privacy Preferences | KF Digitals</title>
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
        input[type=email]{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:.625rem;padding:.65rem .9rem;color:#fff;width:100%;outline:none}
        input[type=email]:focus{border-color:#6366f1}
        .field-label{display:block;font-size:.8rem;font-weight:600;color:#9ca3af;margin-bottom:.35rem}
    </style>
</head>
<body class="bg-surface-950 text-white font-sans antialiased">
    <nav class="bg-surface-900/95 border-b border-white/10 px-4 h-14 flex items-center justify-between">
        <a href="/" class="flex items-center gap-2 font-bold"><div class="w-8 h-8 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-xs"></i></div>KF Digitals</a>
        <a href="/privacy" class="text-xs text-gray-400 hover:text-brand-400 transition-colors">Privacy Policy</a>
    </nav>

    <main class="max-w-xl mx-auto px-4 py-12">
        <h1 class="text-3xl font-bold mb-2">Privacy preferences</h1>
        <p class="text-sm text-gray-400 mb-8">Control optional cookies and marketing email for your address. Strictly necessary cookies (sign-in, security) are always on — the site cannot work without them. We honor the Global Privacy Control browser signal automatically.</p>

        <?php if ($done): ?>
        <div class="mb-5 px-4 py-3 rounded-xl bg-green-500/10 border border-green-500/30 text-sm text-green-300"><i class="fas fa-check-circle mr-2"></i>Preferences saved. Your choices apply to every future message and visit from this browser and address.</div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
        <div class="mb-5 px-4 py-3 rounded-xl bg-red-500/10 border border-red-500/30 text-sm text-red-300"><?= esc($error) ?></div>
        <?php endif; ?>

        <form method="post" action="/privacy/preferences" class="glass rounded-2xl p-6 space-y-5">
            <input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
            <div>
                <label class="field-label" for="ppEmail">Email address these preferences apply to *</label>
                <input id="ppEmail" name="email" type="email" required maxlength="190" placeholder="you@example.com" value="<?= esc($email ?? '') ?>">
            </div>

            <div class="rounded-xl border border-white/10 bg-white/5 p-4">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="analytics" value="1" class="mt-1 shrink-0" style="width:auto" <?= ($current['analytics'] ?? false) ? 'checked' : '' ?>>
                    <span>
                        <span class="block text-sm font-semibold">Analytics cookies</span>
                        <span class="block text-xs text-gray-400 mt-0.5">Help us understand product usage in aggregate. Never advertising, never sold. Off means no optional tracking for this browser and address.</span>
                    </span>
                </label>
            </div>

            <div class="rounded-xl border border-white/10 bg-white/5 p-4">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="marketing" value="1" class="mt-1 shrink-0" style="width:auto" <?= ($current['marketing'] ?? false) ? 'checked' : '' ?>>
                    <span>
                        <span class="block text-sm font-semibold">Marketing email — tips &amp; offers</span>
                        <span class="block text-xs text-gray-400 mt-0.5">Occasional emails about your website and our services. Turning this off unsubscribes you everywhere at once — transactional messages (receipts, sign-in links, renewal notices) still arrive because they are part of the service.</span>
                    </span>
                </label>
            </div>

            <button class="w-full py-3.5 rounded-xl gradient-accent font-bold">Save preferences</button>
        </form>

        <p class="text-xs text-gray-400 text-center mt-5">Need your data? <a href="/privacy/request" class="text-brand-400 underline">Request access, correction, or deletion</a>.</p>
    </main>

    <?= view('compliance/legal_footer') ?>
</body>
</html>
