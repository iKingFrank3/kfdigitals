<?php /** /privacy/request/verify result. Vars: $ok */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Privacy request confirmation | KF Digitals</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','system-ui','sans-serif']},colors:{brand:{400:'#818cf8'},surface:{950:'#020617'}}}}}</script>
    <style>.gradient-accent{background:linear-gradient(135deg,#6366f1 0%,#8b5cf6 50%,#a78bfa 100%)}.glass{background:rgba(255,255,255,.05);backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,.1)}</style>
</head>
<body class="bg-surface-950 text-white font-sans antialiased min-h-screen flex items-center justify-center px-4">
    <div class="max-w-md w-full glass rounded-2xl p-8 text-center">
        <?php if (! empty($ok)): ?>
        <div class="w-14 h-14 rounded-full bg-green-500/20 text-green-300 flex items-center justify-center mx-auto mb-4 text-xl"><i class="fas fa-check"></i></div>
        <h1 class="text-xl font-bold mb-2">Request confirmed</h1>
        <p class="text-sm text-gray-400">Your privacy request is verified and in our queue. We respond within 30 days — usually much faster — at the same email address.</p>
        <?php else: ?>
        <div class="w-14 h-14 rounded-full bg-amber-500/20 text-amber-300 flex items-center justify-center mx-auto mb-4 text-xl"><i class="fas fa-link-slash"></i></div>
        <h1 class="text-xl font-bold mb-2">Link expired or already used</h1>
        <p class="text-sm text-gray-400">Verification links work once and expire after 48 hours. Submit a new request if yours didn't confirm.</p>
        <a href="/privacy/request" class="inline-block mt-5 px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold">New privacy request</a>
        <?php endif; ?>
    </div>
</body>
</html>
