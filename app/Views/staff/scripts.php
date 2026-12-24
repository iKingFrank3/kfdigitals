<?php
/** /staff/scripts — Part IV message library.
 *  Vars: $groups,$prefill */
$all = [];
foreach ($groups as $g => $scripts) {
    foreach ($scripts as $s) {
        $s['group'] = $g;
        $all[] = $s;
    }
}
?>
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Scripts library</h1>
        <p class="text-sm text-gray-500 mt-1">Frameworks, not copy-paste — replace every <code class="text-brand-300">[placeholder]</code> with a truthful, verified detail. First contacts stay 40–90 words.</p>
    </div>
    <div class="grid lg:grid-cols-5 gap-4">
        <!-- List -->
        <div class="lg:col-span-2 space-y-4" data-tour="scripts-list">
            <?php $idx = 0; foreach ($groups as $group => $scripts): ?>
            <div class="glass rounded-2xl p-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2"><?= esc($group) ?></h2>
                <div class="space-y-1">
                    <?php foreach ($scripts as $s): ?>
                    <button class="script-btn w-full text-left px-3 py-2 rounded-lg text-sm hover:bg-white/5 transition" data-i="<?= $idx++ ?>">
                        <?= esc($s['title']) ?>
                        <?php if (! empty($s['word_min'])): ?><span class="text-[10px] text-gray-600 ml-1">(<?= $s['word_min'] ?>–<?= $s['word_max'] ?> words)</span><?php endif; ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Editor -->
        <div class="lg:col-span-3">
            <div class="glass rounded-2xl p-5 sticky top-4" data-tour="scripts-preview">
                <div class="flex items-center justify-between mb-3">
                    <h2 id="scTitle" class="font-bold">Pick a script</h2>
                    <span id="scGroup" class="badge bg-brand-500/15 text-brand-300 hidden"></span>
                </div>
                <div id="scFields" class="flex flex-wrap gap-2 mb-3"></div>
                <textarea id="scBody" rows="9" class="text-sm font-mono leading-relaxed" placeholder="Select a script on the left — its raw template appears here, then fills as you type placeholders."></textarea>
                <div class="flex flex-wrap items-center justify-between gap-2 mt-3">
                    <div class="text-xs">
                        <span id="scWords" class="text-gray-500">0 words</span>
                        <span id="scGuide" class="ml-2 hidden"></span>
                    </div>
                    <button id="scCopy" class="px-4 py-2 rounded-xl gradient-accent text-xs font-semibold" disabled><i class="fas fa-copy mr-1"></i>Copy message</button>
                </div>
                <div class="text-xs text-gray-600 mt-3"><i class="fas fa-shield-halved mr-1"></i>Never fabricate details, reviews or urgency. Opt-outs suppress immediately.</div>
            </div>
        </div>
    </div>
</div>
<?= \App\Academy\Tours::script('scripts', 'tour.scripts') ?>
<script>
(function () {
    var SCRIPTS = <?= json_encode($all, JSON_UNESCAPED_SLASHES) ?>;
    var PREFILL = <?= json_encode($prefill, JSON_UNESCAPED_SLASHES) ?>;
    var cur = -1, fields = {};

    var title = document.getElementById('scTitle'), group = document.getElementById('scGroup'),
        body  = document.getElementById('scBody'), words = document.getElementById('scWords'),
        guide = document.getElementById('scGuide'), copy = document.getElementById('scCopy'),
        fieldBox = document.getElementById('scFields');

    function wordCount(t) { var m = (t || '').trim().match(/\S+/g); return m ? m.length : 0; }

    function render() {
        if (cur < 0) return;
        var text = SCRIPTS[cur].body;
        Object.keys(fields).forEach(function (k) {
            if (fields[k].trim() !== '') {
                text = text.split('[' + k + ']').join(fields[k].trim());
            }
        });
        body.value = text;
        var w = wordCount(text), s = SCRIPTS[cur];
        words.textContent = w + ' words';
        if (s.word_min) {
            guide.classList.remove('hidden');
            var ok = w >= s.word_min && w <= s.word_max;
            guide.textContent = ok ? '✓ within ' + s.word_min + '–' + s.word_max : '⚠ aim for ' + s.word_min + '–' + s.word_max + ' words';
            guide.className = 'ml-2 ' + (ok ? 'text-green-300' : 'text-amber-300');
        } else {
            guide.classList.add('hidden');
        }
    }

    function select(i) {
        cur = i; fields = {};
        var s = SCRIPTS[i];
        title.textContent = s.title;
        group.textContent = s.group; group.classList.remove('hidden');
        copy.disabled = false;
        // placeholder chips → fill inputs
        var ph = [], m, re = /\[([^\]]+)\]/g;
        while ((m = re.exec(s.body)) !== null) { if (ph.indexOf(m[1]) === -1) ph.push(m[1]); }
        fieldBox.innerHTML = '';
        ph.forEach(function (k) {
            var pre = '';
            if (PREFILL.business && /business/i.test(k)) pre = PREFILL.business;
            if (PREFILL.name && /name/i.test(k) && !/business/i.test(k)) pre = PREFILL.name;
            var inp = document.createElement('input');
            inp.className = '!w-44 !py-1 !px-2 text-xs'; inp.placeholder = '[' + k + ']';
            inp.value = pre; fields[k] = pre;
            inp.oninput = function () { fields[k] = inp.value; render(); };
            fieldBox.appendChild(inp);
        });
        render();
    }

    document.querySelectorAll('.script-btn').forEach(function (b) {
        b.onclick = function () { select(parseInt(b.dataset.i, 10)); };
    });
    copy.onclick = function () {
        if (navigator.clipboard) { navigator.clipboard.writeText(body.value); staffToast('Copied — personalize any remaining [placeholders] before sending', true); }
    };
    // Auto-open first script
    if (SCRIPTS.length) select(0);
})();
</script>
