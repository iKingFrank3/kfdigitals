<?php /** /account/chat. Vars: $settings, $conversations */
$s = $settings ?? [];
$qa = $s['qa'] ?? [];
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-bold mb-1">Chat widget</h1>
    <p class="text-sm text-gray-400 mb-6">The floating "Chat with us" button on your site answers common questions automatically.</p>

    <div class="glass rounded-2xl p-6 mb-6">
        <form id="chatSettings" class="space-y-5">
            <label class="flex items-center gap-3 text-sm">
                <input type="checkbox" name="enabled" value="1" <?= !empty($s['enabled']) ? 'checked' : '' ?>>
                Show the chat widget on my site
            </label>

            <div>
                <label class="field-label">Greeting <span class="font-normal text-gray-600">(first message visitors see)</span></label>
                <input name="greeting" maxlength="300" value="<?= esc($s['greeting'] ?? '') ?>" placeholder="Hi! How can we help you today?">
            </div>
            <div>
                <label class="field-label">Fallback answer <span class="font-normal text-gray-600">(when nothing matches)</span></label>
                <input name="fallback" maxlength="300" value="<?= esc($s['fallback'] ?? '') ?>" placeholder="Thanks for reaching out — leave a message and we'll get back to you.">
            </div>
            <div>
                <label class="field-label">Hours <span class="font-normal text-gray-600">(overrides your site's hours in chat answers)</span></label>
                <input name="hours" maxlength="120" value="<?= esc($s['hours'] ?? '') ?>" placeholder="Mon–Fri 9am–5pm">
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="field-label !mb-0">Custom answers <span class="font-normal text-gray-600">(matched before built-in answers)</span></label>
                    <button type="button" id="addQa" class="text-xs text-brand-300 hover:text-brand-400 font-semibold">+ Add Q&amp;A</button>
                </div>
                <div id="qaList" class="space-y-2">
                    <?php foreach ($qa as $pair): ?>
                    <div class="qa-row flex gap-2 items-start">
                        <input class="qa-q" placeholder="When a visitor asks about…" maxlength="200" value="<?= esc($pair['q'] ?? '') ?>">
                        <input class="qa-a" placeholder="…answer with" maxlength="500" value="<?= esc($pair['a'] ?? '') ?>">
                        <button type="button" class="qa-rm text-gray-500 hover:text-red-400 px-2 pt-2.5 text-sm">×</button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <p class="text-[11px] text-gray-600 mt-2">The chatbot also answers automatically from your site content — business name, phone, email, address, services, and brand colors come from the <a href="/account/site" class="text-brand-400 hover:underline">Site Builder</a>.</p>
            </div>

            <button class="px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold">Save chat settings</button>
        </form>
    </div>

    <!-- Recent conversations -->
    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Recent conversations</h2>
    <?php if (empty($conversations)): ?>
    <div class="glass rounded-2xl p-8 text-center">
        <i class="fas fa-comments text-2xl text-gray-600 mb-3"></i>
        <p class="text-gray-400 text-sm">No chats logged yet — visitor conversations appear here once the widget is live.</p>
    </div>
    <?php else: ?>
    <div class="space-y-2">
        <?php foreach ($conversations as $c): ?>
        <div class="glass rounded-xl p-4">
            <div class="text-[11px] text-gray-500 mb-1.5"><?= esc(substr((string) $c['created_at'], 0, 16)) ?><?= !empty($c['intent_matched']) ? ' · ' . esc($c['intent_matched']) : '' ?></div>
            <div class="text-sm text-gray-300"><span class="text-gray-500">Visitor:</span> <?= esc(mb_substr((string) $c['visitor_message'], 0, 200)) ?></div>
            <div class="text-sm text-gray-400 mt-1"><span class="text-gray-500">Bot:</span> <?= esc(mb_substr((string) $c['bot_response'], 0, 200)) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<script>
(function () {
    var list = document.getElementById('qaList');
    function row() {
        var d = document.createElement('div');
        d.className = 'qa-row flex gap-2 items-start';
        d.innerHTML = '<input class="qa-q" placeholder="When a visitor asks about…" maxlength="200">' +
            '<input class="qa-a" placeholder="…answer with" maxlength="500">' +
            '<button type="button" class="qa-rm text-gray-500 hover:text-red-400 px-2 pt-2.5 text-sm">×</button>';
        return d;
    }
    document.getElementById('addQa').onclick = function () {
        if (list.querySelectorAll('.qa-row').length >= 20) { acctToast('Max 20 Q&A pairs', false); return; }
        list.appendChild(row());
    };
    list.addEventListener('click', function (e) {
        if (e.target.classList.contains('qa-rm')) e.target.closest('.qa-row').remove();
    });
    document.getElementById('chatSettings').addEventListener('submit', function (e) {
        e.preventDefault();
        var fd = {};
        var form = e.target;
        if (form.querySelector('input[name="enabled"]').checked) fd.enabled = '1';
        fd.greeting = form.greeting.value;
        fd.fallback = form.fallback.value;
        fd.hours    = form.hours.value;
        list.querySelectorAll('.qa-row').forEach(function (r, i) {
            fd['qa[' + i + '][q]'] = r.querySelector('.qa-q').value;
            fd['qa[' + i + '][a]'] = r.querySelector('.qa-a').value;
        });
        acctPost('chat/save', fd).then(function (r) { acctToast(r.message || 'Saved', r.success); });
    });
})();
</script>
