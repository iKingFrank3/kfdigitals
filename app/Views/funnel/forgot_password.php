<?php
/** Password reset request — /forgot-password. Always shows the same
 *  confirmation whether or not the email exists (no user enumeration). */
$err  = isset($error) && $error ? '<div class="text-red-400 text-sm mb-3">' . esc($error) . '</div>' : '';
$done = ! empty($sent)
    ? '<div class="text-green-400 text-sm mb-3">If that email has an account, a reset link is on its way. Check spam too — it expires in 1 hour.</div>'
    : '';
$csrf = csrf_field();
?>
<?= view('funnel/layout', [
    'title' => 'Reset Your Password | KF Digitals',
    'body' => <<<HTML
<div class="min-h-screen grid place-items-center px-4">
  <div class="w-full max-w-md glass rounded-2xl p-8">
    <h1 class="text-2xl font-bold mb-2">Reset your password</h1>
    <p class="text-sm text-gray-400 mb-6">Enter the email on your account and we'll send a link to set a new password.</p>
    {$err}{$done}
    <form method="post" action="/forgot-password">
      {$csrf}
      <label class="field-label">Email</label>
      <input type="email" name="email" required placeholder="you@example.com" class="mb-5" autofocus>
      <button type="submit" class="w-full py-3 rounded-xl gradient-accent font-bold">Send Reset Link</button>
      <a href="/login" class="block text-center text-sm text-gray-400 hover:text-brand-400 mt-4">Back to sign in</a>
    </form>
  </div>
</div>
HTML
]) ?>
