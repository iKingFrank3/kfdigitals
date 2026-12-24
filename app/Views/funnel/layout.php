<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'KF Digitals — Your Website, Built Live') ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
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
                surface:{800:'#1e293b',900:'#0f172a',950:'#020617'}
            }
        }}};
    </script>
    <style>
        .gradient-hero{background:linear-gradient(135deg,#0f172a 0%,#1e1b4b 40%,#312e81 70%,#4338ca 100%)}
        .gradient-accent{background:linear-gradient(135deg,#6366f1 0%,#8b5cf6 50%,#a78bfa 100%)}
        .gradient-text{background:linear-gradient(135deg,#c7d2fe 0%,#e0e7ff 40%,#fff 100%);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
        .glass{background:rgba(255,255,255,.05);backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,.1)}
        .glass-light{background:rgba(255,255,255,.08);backdrop-filter:blur(12px);border:1px solid rgba(255,255,255,.12)}
        input,textarea,select{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:.625rem;padding:.65rem .9rem;color:#fff;width:100%;outline:none;transition:border-color .2s}
        input:focus,textarea:focus{border-color:#6366f1}
        input::placeholder,textarea::placeholder{color:#6b7280}
        .field-label{display:block;font-size:.8rem;font-weight:600;color:#9ca3af;margin-bottom:.35rem}
    </style>
    <?= $head ?? '' ?>
</head>
<body class="bg-surface-950 text-white font-sans antialiased">
<?= $body ?>
<?php if (empty($hideLegalFooter)): ?>
<?= view('compliance/legal_footer') ?>
<?php endif; ?>
</body>
</html>
