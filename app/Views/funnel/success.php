<?php
/** Post-payment confirmation — /checkout/success?session_id=…
 *  The draft was resolved from the Stripe session metadata, so this page
 *  only ever shows THIS buyer's site. State is honest: "publishing" until
 *  the webhook marks the draft paid, then "live" (polled below).
 */
$c    = is_array($draft['content'] ?? null) ? $draft['content'] : (json_decode($draft['content'] ?? '{}', true) ?: []);
$biz  = esc($c['branding']['business_name'] ?? $c['meta']['business_name'] ?? 'Your website');
$code = esc($draft['code'] ?? '');
$tier = $draft['plan'] ?? \App\Services\SiteFeatures::planSlug($draft['hosting_tier'] ?? 'free');
$paid = ! empty($paid);
$ico  = $paid ? 'fa-check text-green-400' : 'fa-circle-notch fa-spin text-brand-400';
$txt  = $paid ? 'Payment confirmed — your site is up!' : 'Payment confirmed — publishing your site now.';
$note = $tier === 'pro'
    ? '<p class="text-xs text-gray-500 mt-2">Custom domain: we\'re registering and connecting it — setup details arrive by email, and DNS can take up to 48 hours. Your site stays reachable at the free address until it resolves.</p>'
    : '';
?>
<?= view('funnel/layout', [
    'title' => 'Welcome aboard | KF Digitals',
    'body' => <<<HTML
<div class="min-h-screen grid place-items-center px-4">
  <div class="text-center max-w-md">
    <div class="w-16 h-16 mx-auto rounded-full bg-green-500/20 flex items-center justify-center mb-6"><i id="stateIco" class="fas {$ico} text-3xl"></i></div>
    <h1 class="text-3xl font-bold mb-3">{$biz}</h1>
    <p id="stateTxt" class="text-gray-400 mb-2">{$txt}</p>
    <div id="ladder" class="text-left max-w-xs mx-auto space-y-2 my-5 text-sm"></div>
    {$note}
    <p id="liveLine" class="text-sm mb-6 hidden">View it at <a id="liveLink" href="#" class="text-brand-400 font-semibold" target="_blank" rel="noopener"></a></p>
    <p id="pathLine" class="text-xs text-gray-500 mb-4 hidden">Already reachable at <a id="pathLink" href="#" class="text-brand-400" target="_blank" rel="noopener"></a></p>
    <p class="text-sm text-gray-500 mb-8">You'll get an email with your link and login. Questions? <a href="mailto:support@kfdigitals.com" class="text-brand-400">support@kfdigitals.com</a></p>
    <a href="/login" class="inline-block px-8 py-3 rounded-xl gradient-accent font-semibold">Sign In to Your Dashboard</a>
  </div>
</div>
<script>
(function () {
  var code = '{$code}';
  var isPaidTier = <?= ($tier === 'business' || $tier === 'pro') ? 'true' : 'false' ?>;
  var STEPS = isPaidTier
    ? [['paid', 'Payment confirmed'], ['published', 'Site published'], ['domain_pending', 'Connecting your address'], ['live', 'Live on your address']]
    : [['paid', 'Payment confirmed'], ['live', 'Site live']];
  var ORDER = {provisioning: 0, paid: 1, published: 2, domain_pending: 3, live: 4};
  function render(state) {
    var reached = ORDER[state] || 0;
    var html = '';
    STEPS.forEach(function (s, i) {
      var done = (i + 1) < reached || (s[0] === 'live' && state === 'live') || (s[0] === 'paid' && reached >= 1);
      var active = !done && ORDER[s[0]] === reached;
      var ic = done ? '<i class="fas fa-check text-green-400 mr-2"></i>'
        : active ? '<i class="fas fa-circle-notch fa-spin text-brand-400 mr-2"></i>'
        : '<i class="fas fa-circle text-gray-700 mr-2" style="font-size:8px"></i>';
      var cls = done || active ? 'text-gray-300' : 'text-gray-600';
      html += '<div class="' + cls + '">' + ic + s[1] + '</div>';
    });
    document.getElementById('ladder').innerHTML = html;
    if (state === 'live') {
      document.getElementById('stateTxt').textContent = 'Your site is live!';
      document.getElementById('stateIco').className = 'fas fa-check text-green-400 text-3xl';
    }
  }
  function goLive(url) {
    render('live');
    if (url) {
      var a = document.getElementById('liveLink');
      a.href = url; a.textContent = url.replace(/^https?:\/\//, '');
      document.getElementById('liveLine').classList.remove('hidden');
    }
  }
  render(<?= $paid ? "'published'" : "'provisioning'" ?>);
  if (!code) { return; }
  var tries = 0;
  var t = setInterval(async function () {
    if (++tries > 120) { clearInterval(t); return; }
    try {
      var r = await fetch('/checkout/status/' + code).then(function (x) { return x.json(); });
      if (!r.state) return;
      if (r.state === 'domain_pending' && r.path_url) {
        var p = document.getElementById('pathLink');
        p.href = r.path_url; p.textContent = r.path_url.replace(/^https?:\/\//, '');
        document.getElementById('pathLine').classList.remove('hidden');
      }
      if (r.state === 'live') { clearInterval(t); goLive(r.url); }
      else render(r.state === 'provisioning' ? 'provisioning' : r.state);
    } catch (e) { /* keep polling */ }
  }, 5000);
})();
</script>
HTML
]) ?>
