<?php
/** One-click unsubscribe confirmation — /unsubscribe?e=…&s=… */
$ok = ! empty($done);
?>
<?= view('funnel/layout', [
    'title' => 'Unsubscribed | KF Digitals',
    'body' => ($ok
        ? '<div class="min-h-screen grid place-items-center px-4"><div class="text-center max-w-md">
            <div class="w-16 h-16 mx-auto rounded-full bg-green-500/20 flex items-center justify-center mb-6"><i class="fas fa-check text-3xl text-green-400"></i></div>
            <h1 class="text-2xl font-bold mb-3">You\'re unsubscribed</h1>
            <p class="text-gray-400">You won\'t get any more reminder emails from us.</p>
          </div></div>'
        : '<div class="min-h-screen grid place-items-center px-4"><div class="text-center max-w-md">
            <h1 class="text-2xl font-bold mb-3">Link not valid</h1>
            <p class="text-gray-400">This unsubscribe link is invalid or incomplete — check the link in your email, or contact <a href="mailto:support@kfdigitals.com" class="text-brand-400">support@kfdigitals.com</a>.</p>
          </div></div>'),
]) ?>
