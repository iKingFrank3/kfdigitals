<?php
/** Shared shell for legal pages — renders a published document version.
 *  Vars: title, docTitle, meta, body (HTML, already published/sanitized at
 *  seed time by us — not user input), links (footer), versions, slug,
 *  archive, noindex.
 */
?><!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="KF Digitals <?= esc($docTitle) ?>.">
    <?php if (! empty($noindex)): ?><meta name="robots" content="noindex">
    <?php endif; ?>
    <title><?= esc($title) ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['Inter','system-ui','sans-serif'] },
            colors: {
                brand: {300:'#a5b4fc',400:'#818cf8',500:'#6366f1',600:'#4f46e5'},
                surface: {800:'#1e293b',900:'#0f172a',950:'#020617'}
            }
        }}};
    </script>
    <style>
        .gradient-accent { background: linear-gradient(135deg,#6366f1 0%,#8b5cf6 50%,#a78bfa 100%); }
        .glass { background: rgba(255,255,255,0.05); backdrop-filter: blur(16px); border: 1px solid rgba(255,255,255,0.1); }
        .legal-body h2 { font-size: 1.25rem; font-weight: 600; color: #fff; margin-bottom: .75rem; }
        .legal-body h3 { font-weight: 600; color: #fff; margin-bottom: .25rem; }
        .legal-body ul { list-style: disc; padding-left: 1.25rem; margin-top: .5rem; }
        .legal-body li { margin-bottom: .25rem; }
        .legal-body p { margin-bottom: .5rem; }
        .legal-body a { color: #818cf8; text-decoration: underline; }
        .legal-body a:hover { color: #a5b4fc; }
        .legal-body section { margin-bottom: 2rem; }
    </style>
</head>
<body class="bg-surface-950 text-white font-sans antialiased">
    <nav class="fixed top-0 left-0 right-0 z-50 bg-surface-900/95 backdrop-blur-xl border-b border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 lg:h-20">
                <a href="/" class="flex items-center gap-2 text-xl font-bold text-white">
                    <div class="w-9 h-9 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-sm"></i></div>
                    <span>KF Digitals</span>
                </a>
                <a href="/" class="text-sm text-gray-400 hover:text-white transition-colors"><i class="fas fa-arrow-left mr-1"></i> Back to Home</a>
            </div>
        </div>
    </nav>

    <main class="pt-28 pb-20 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl sm:text-4xl font-bold mb-2"><?= esc($docTitle) ?></h1>
        <p class="text-gray-400 text-sm mb-4"><?= esc($meta) ?></p>

        <?php if (! empty($archive)): ?>
        <div class="mb-8 px-4 py-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 text-sm">
            <i class="fas fa-box-archive mr-2"></i>This is an archived version shown for reference. <a href="<?= esc($links ? (array_values(array_filter($links, fn($l) => $l['slug'] === $slug))[0]['path'] ?? '/') : '/') ?>" class="underline">Read the current version</a>.
        </div>
        <?php endif; ?>

        <div class="legal-body text-gray-300 leading-relaxed">
            <?= $body ?>
        </div>

        <?php if (! empty($versions) && count($versions) > 1 && empty($archive)): ?>
        <div class="mt-12 pt-6 border-t border-white/10">
            <p class="text-xs text-gray-400 mb-2 font-semibold uppercase tracking-wide">Version history</p>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($versions as $i => $v): ?>
                    <?php if ($i === 0): ?>
                        <span class="px-2.5 py-1 rounded-lg bg-brand-500/20 text-brand-300 text-xs font-semibold">v<?= esc($v['version']) ?> · current</span>
                    <?php else: ?>
                        <a href="?v=<?= esc($v['version'], 'attr') ?>" class="px-2.5 py-1 rounded-lg bg-white/5 hover:bg-white/10 text-gray-400 text-xs transition-colors">v<?= esc($v['version']) ?> · <?= esc(date('M j, Y', strtotime((string) $v['published_at']))) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <?= view('compliance/legal_footer', ['links' => $links ?? [], 'activeSlug' => $slug ?? '']) ?>
</body>
</html>
