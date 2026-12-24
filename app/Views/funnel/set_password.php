<?php
/** Single-use set-password form — /set-password/{token} from the welcome email. */
$tok   = esc($token ?? '');
$err   = $error ? '<div class="text-red-400 text-sm mb-3">' . esc($error) . '</div>' : '';
$csrf  = csrf_field();
?>
<?= view('funnel/layout', [
    'title' => 'Set Your Password | KF Digitals',
    'body' => <<<HTML
<div class="min-h-screen grid place-items-center px-4">
  <div class="w-full max-w-md glass rounded-2xl p-8">
    <h1 class="text-2xl font-bold mb-2">Set your password</h1>
    <p class="text-sm text-gray-400 mb-6">One step and you're in — this link only works once.</p>
    {$err}
    <form method="post" action="/set-password/{$tok}">
      {$csrf}
      <label class="field-label">New password</label>
      <input type="password" name="password" minlength="8" placeholder="8+ characters" class="mb-5" autofocus>
      <button type="submit" class="w-full py-3 rounded-xl gradient-accent font-bold">Set Password &amp; Sign In</button>
    </form>
  </div>
</div>
HTML
]) ?>
