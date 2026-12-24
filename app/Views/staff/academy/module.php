<?php
/** /staff/academy/{key} — module detail. Vars: $module,$progress,$md,$isAdmin */
$m   = $module;
$p   = $progress ?? ['lessons' => [], 'modules' => []];
$ms  = $p['modules'][$m['key']] ?? null;
$doneLessons = $p['lessons'] ?? [];
$passScore = \App\Academy\Modules::PASS_SCORE;

// Stage-order exercise source data (module crm-sales only).
$stageOrder = ['new','contacted','responded','qualified','preview_sent','proposal_sent','checkout_sent','won','lost'];
?>
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-8">
    <a href="/staff/academy" class="text-xs text-gray-500 hover:text-gray-300"><i class="fas fa-arrow-left mr-1"></i>Academy</a>
    <div class="flex items-start justify-between gap-3 mt-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold"><?= esc($m['title']) ?></h1>
            <div class="text-xs text-gray-500 mt-1"><?= esc($m['ref']) ?></div>
        </div>
        <?php if ($ms && $ms['complete']): ?>
        <span class="badge bg-green-500/20 text-green-300">MODULE COMPLETE</span>
        <?php endif; ?>
    </div>

    <div class="space-y-4 mb-8">
        <?php foreach ($m['lessons'] as $l):
            $lid   = $l['key'];
            $isDone = isset($doneLessons[$lid]);
            $type  = $l['type'] ?? 'read';
        ?>
        <div class="glass rounded-2xl p-5 lesson" id="lesson-<?= esc($lid, 'attr') ?>" data-lesson="<?= esc($lid, 'attr') ?>">
            <div class="flex items-center justify-between gap-3 mb-2">
                <h2 class="font-bold"><?= esc($l['title']) ?></h2>
                <span class="lesson-state text-xs font-semibold <?= $isDone ? 'text-green-300' : 'text-gray-600' ?>">
                    <i class="fas <?= $isDone ? 'fa-circle-check' : 'fa-circle' ?>"></i> <?= $isDone ? 'Done' : 'Pending' ?>
                </span>
            </div>
            <div class="text-sm leading-relaxed"><?= $md($l['body'] ?? '') ?></div>

            <div class="mt-4">
            <?php if ($type === 'ack'): ?>
                <label class="flex items-start gap-3 p-3 rounded-xl bg-white/[.03] border border-white/10 cursor-pointer">
                    <input type="checkbox" class="ack-cb mt-1" data-lesson="<?= esc($lid, 'attr') ?>" <?= $isDone ? 'checked disabled' : '' ?>>
                    <span class="text-sm"><?= esc($l['ack_label'] ?? 'I acknowledge') ?></span>
                </label>
            <?php elseif ($type === 'tour'): ?>
                <?php if ($isDone): ?>
                    <div class="text-sm text-green-300"><i class="fas fa-check mr-1"></i>Tour completed</div>
                <?php else: ?>
                    <a href="<?= esc($l['tour_url'] ?? '#', 'attr') ?>" class="inline-block px-4 py-2 rounded-xl gradient-accent text-sm font-semibold">
                        <i class="fas fa-route mr-1"></i>Start guided tour
                    </a>
                    <div class="text-xs text-gray-600 mt-1">Opens the page in training mode — completing the tour marks this lesson done.</div>
                <?php endif; ?>
            <?php elseif ($type === 'open'): ?>
                <?php if ($isDone): ?>
                    <div class="text-sm text-green-300"><i class="fas fa-check mr-1"></i>Visited</div>
                <?php else: ?>
                    <button class="open-btn px-4 py-2 rounded-xl gradient-accent text-sm font-semibold"
                            data-lesson="<?= esc($lid, 'attr') ?>" data-url="<?= esc($l['open_url'] ?? '#', 'attr') ?>">
                        <i class="fas fa-arrow-up-right-from-square mr-1"></i>Open the page
                    </button>
                <?php endif; ?>
            <?php elseif (($l['widget'] ?? '') === 'calc'): ?>
                <div class="calc-tool bg-white/[.03] rounded-xl p-4 border border-white/10" data-lesson="<?= esc($lid, 'attr') ?>">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Practice prospect — tick what's true</h3>
                    <?php foreach ([
                        ['Posted business work in the last 7 days', 20],
                        ['No adequate standalone website / clear issue', 25],
                        ['Identifiable paid services', 15],
                        ['Active booking, ordering or inquiry process', 15],
                        ['Quality business photos and details', 10],
                        ['Publicly welcomes business inquiries', 10],
                        ['Matches an approved template', 5],
                    ] as $ci => $c): ?>
                    <label class="flex items-center justify-between gap-2 py-1.5 border-b border-white/5 last:border-0 text-sm cursor-pointer">
                        <span><?= esc($c[0]) ?></span>
                        <span class="flex items-center gap-2 shrink-0"><span class="text-xs text-gray-600">+<?= $c[1] ?></span>
                        <input type="checkbox" class="calc-cb" data-pts="<?= $c[1] ?>"></span>
                    </label>
                    <?php endforeach; ?>
                    <div class="flex items-center justify-between mt-3">
                        <div class="text-sm">Score: <b class="calc-total text-brand-300">0</b> · <span class="calc-band text-xs text-gray-500">low priority</span></div>
                        <button class="calc-done px-3 py-1.5 rounded-lg gradient-accent text-xs font-semibold <?= $isDone ? 'hidden' : '' ?>" <?= $isDone ? 'disabled' : '' ?>>Finish exercise</button>
                    </div>
                </div>
            <?php elseif (($l['widget'] ?? '') === 'selfcheck'): ?>
                <div class="selfcheck-tool bg-white/[.03] rounded-xl p-4 border border-white/10" data-lesson="<?= esc($lid, 'attr') ?>">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Confirm each rule before you send</h3>
                    <?php foreach ([
                        'Message is 40–90 words with one genuine observation and one easy question',
                        'I have permission context (public contact route, platform rules allow)',
                        'No fake familiarity, fake audits, false urgency or guaranteed results',
                        'I will ask permission before making a custom mockup or sending attachments',
                        'Only one follow-up planned (3–5 days), then I stop',
                        'Opt-outs get suppressed immediately across channels',
                        'No unsolicited marketing SMS',
                        'Email includes accurate headers, postal address and working opt-out',
                    ] as $rule): ?>
                    <label class="flex items-start gap-2 py-1.5 border-b border-white/5 last:border-0 text-sm cursor-pointer">
                        <input type="checkbox" class="sc-cb mt-1">
                        <span><?= esc($rule) ?></span>
                    </label>
                    <?php endforeach; ?>
                    <button class="sc-done mt-3 px-3 py-1.5 rounded-lg gradient-accent text-xs font-semibold <?= $isDone ? 'hidden' : '' ?>" <?= $isDone ? 'disabled' : '' ?>>All confirmed</button>
                    <div class="sc-hint text-xs text-amber-300 mt-2 hidden">Tick every rule first — they all apply.</div>
                </div>
            <?php elseif (($l['widget'] ?? '') === 'order'): ?>
                <div class="order-tool bg-white/[.03] rounded-xl p-4 border border-white/10" data-lesson="<?= esc($lid, 'attr') ?>">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Order the pipeline stages</h3>
                    <ul class="order-list space-y-1.5">
                        <?php
                        $shuffled = $stageOrder;
                        // deterministic shuffle so the answer is never pre-sorted
                        shuffle($shuffled);
                        foreach ($shuffled as $s): ?>
                        <li class="order-item flex items-center justify-between px-3 py-2 rounded-lg bg-white/5 text-sm" data-stage="<?= $s ?>">
                            <span><?= esc(ucwords(str_replace('_', ' ', $s))) ?></span>
                            <span class="space-x-1">
                                <button class="o-up text-gray-500 hover:text-white px-1">↑</button>
                                <button class="o-dn text-gray-500 hover:text-white px-1">↓</button>
                            </span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="flex items-center gap-3 mt-3">
                        <button class="o-check px-3 py-1.5 rounded-lg gradient-accent text-xs font-semibold <?= $isDone ? 'hidden' : '' ?>">Check order</button>
                        <span class="o-msg text-xs"></span>
                    </div>
                </div>
            <?php elseif (($l['widget'] ?? '') === 'walkthrough'): ?>
                <div class="walkthrough-tool bg-white/[.03] rounded-xl p-4 border border-white/10" data-lesson="<?= esc($lid, 'attr') ?>">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Sample week — check the math</h3>
                    <div class="text-xs text-gray-500 mb-2">40 unique contacted · 12 responding · 6 qualified convos · 3 previews sent · 1 paid · 8 hours · $399 revenue</div>
                    <?php foreach ([
                        ['Response rate', '12 / 40', '30%'],
                        ['Preview acceptance', '3 / 6', '50%'],
                        ['Preview-to-paid', '1 / 3', '33%'],
                        ['Prospect-to-paid', '1 / 40', '2.5%'],
                        ['Revenue per VA hour', '$399 / 8h', '$49.88'],
                    ] as $w): ?>
                    <div class="flex items-center justify-between py-1.5 border-b border-white/5 last:border-0 text-sm">
                        <span><?= esc($w[0]) ?></span>
                        <span class="text-gray-500 text-xs"><?= esc($w[1]) ?> = <b class="text-brand-300"><?= esc($w[2]) ?></b></span>
                    </div>
                    <?php endforeach; ?>
                    <a href="/staff/scorecard" class="inline-block mt-3 px-3 py-1.5 rounded-lg bg-brand-500/20 text-brand-300 text-xs font-semibold">See your live scorecard</a>
                    <button class="wt-done ml-2 px-3 py-1.5 rounded-lg gradient-accent text-xs font-semibold <?= $isDone ? 'hidden' : '' ?>">Got it</button>
                </div>
            <?php else: ?>
                <button class="read-btn px-4 py-2 rounded-xl <?= $isDone ? 'bg-white/10 text-gray-400' : 'gradient-accent' ?> text-sm font-semibold"
                        data-lesson="<?= esc($lid, 'attr') ?>" <?= $isDone ? 'disabled' : '' ?>>
                    <?= $isDone ? 'Read' : 'Mark as read' ?>
                </button>
            <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (! empty($m['quiz']) && ! $isAdmin): ?>
    <div class="glass rounded-2xl p-5" id="quiz">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-bold">Module quiz</h2>
            <span class="text-xs text-gray-500">Pass ≥ <?= $passScore ?>% · unlimited retries · every attempt is recorded</span>
        </div>
        <?php if ($ms && $ms['quiz_passed']): ?>
        <div class="text-sm text-green-300 mb-2"><i class="fas fa-circle-check mr-1"></i>Passed (best <?= (int) $ms['best_score'] ?>%)</div>
        <?php endif; ?>
        <?php foreach ($m['quiz'] as $qi => $q): ?>
        <div class="quiz-q mb-5" data-q="<?= $qi ?>">
            <div class="font-semibold text-sm mb-2"><?= $qi + 1 ?>. <?= esc($q['q']) ?></div>
            <div class="space-y-1.5">
                <?php foreach ($q['options'] as $oi => $opt): ?>
                <label class="quiz-opt flex items-center gap-2 px-3 py-2 rounded-lg bg-white/[.03] hover:bg-white/5 cursor-pointer text-sm">
                    <input type="radio" name="q<?= $qi ?>" value="<?= $oi ?>" class="quiz-ans">
                    <span><?= esc($opt) ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <button id="quizSubmit" class="px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold">Submit answers</button>
        <div id="quizMsg" class="mt-3 text-sm"></div>
    </div>
    <?php endif; ?>
</div>

<script>
(function () {
    var MODULE = <?= json_encode($m['key']) ?>;
    var STAGE_ORDER = <?= json_encode($stageOrder) ?>;

    function markDone(lessonKey) {
        return staffPost('academy/complete', { lesson: lessonKey });
    }
    function setDone(box, lessonKey) {
        var state = box.querySelector('.lesson-state');
        if (state) { state.innerHTML = '<i class="fas fa-circle-check"></i> Done'; state.className = 'lesson-state text-xs font-semibold text-green-300'; }
    }

    // ---- read / ack / open -------------------------------------------------
    document.querySelectorAll('.read-btn').forEach(function (b) {
        b.onclick = function () {
            markDone(b.dataset.lesson).then(function (r) {
                if (r.success) { b.textContent = 'Read'; b.disabled = true; b.className = 'px-4 py-2 rounded-xl bg-white/10 text-gray-400 text-sm font-semibold'; setDone(b.closest('.lesson'), b.dataset.lesson); }
                else staffToast(r.message || 'Failed', false);
            });
        };
    });
    document.querySelectorAll('.ack-cb').forEach(function (cb) {
        cb.onchange = function () {
            if (!cb.checked) return;
            markDone(cb.dataset.lesson).then(function (r) {
                if (r.success) { cb.disabled = true; setDone(cb.closest('.lesson'), cb.dataset.lesson); staffToast('Rules acknowledged', true); }
                else { cb.checked = false; staffToast(r.message || 'Failed', false); }
            });
        };
    });
    document.querySelectorAll('.open-btn').forEach(function (b) {
        b.onclick = function () {
            markDone(b.dataset.lesson).then(function (r) {
                if (r.success) { window.open(b.dataset.url, '_blank'); setDone(b.closest('.lesson'), b.dataset.lesson); b.outerHTML = '<div class="text-sm text-green-300"><i class="fas fa-check mr-1"></i>Visited</div>'; }
            });
        };
    });

    // ---- calc widget --------------------------------------------------------
    document.querySelectorAll('.calc-tool').forEach(function (tool) {
        var total = tool.querySelector('.calc-total'), band = tool.querySelector('.calc-band');
        tool.querySelectorAll('.calc-cb').forEach(function (cb) {
            cb.onchange = function () {
                var t = 0;
                tool.querySelectorAll('.calc-cb:checked').forEach(function (c) { t += parseInt(c.dataset.pts, 10); });
                total.textContent = t;
                var label = t >= 75 ? 'high priority' : (t >= 50 ? 'medium priority' : 'low priority');
                band.textContent = label;
                band.className = 'calc-band text-xs ' + (t >= 75 ? 'text-green-300' : (t >= 50 ? 'text-amber-300' : 'text-gray-500'));
            };
        });
        var btn = tool.querySelector('.calc-done');
        if (btn) btn.onclick = function () {
            markDone(tool.dataset.lesson).then(function (r) {
                if (r.success) { btn.classList.add('hidden'); setDone(tool.closest('.lesson'), tool.dataset.lesson); }
            });
        };
    });

    // ---- selfcheck widget ---------------------------------------------------
    document.querySelectorAll('.selfcheck-tool').forEach(function (tool) {
        var btn = tool.querySelector('.sc-done'), hint = tool.querySelector('.sc-hint');
        if (btn) btn.onclick = function () {
            var all = tool.querySelectorAll('.sc-cb').length === tool.querySelectorAll('.sc-cb:checked').length;
            if (!all) { hint.classList.remove('hidden'); return; }
            hint.classList.add('hidden');
            markDone(tool.dataset.lesson).then(function (r) {
                if (r.success) { btn.classList.add('hidden'); setDone(tool.closest('.lesson'), tool.dataset.lesson); }
            });
        };
    });

    // ---- order widget -------------------------------------------------------
    document.querySelectorAll('.order-tool').forEach(function (tool) {
        var list = tool.querySelector('.order-list'), msg = tool.querySelector('.o-msg');
        tool.querySelectorAll('.o-up,.o-dn').forEach(function (b) {
            b.onclick = function () {
                var li = b.closest('.order-item');
                if (b.classList.contains('o-up') && li.previousElementSibling) list.insertBefore(li, li.previousElementSibling);
                if (b.classList.contains('o-dn') && li.nextElementSibling) list.insertBefore(li.nextElementSibling, li);
            };
        });
        var btn = tool.querySelector('.o-check');
        if (btn) btn.onclick = function () {
            var cur = Array.prototype.map.call(list.querySelectorAll('.order-item'), function (li) { return li.dataset.stage; });
            var ok = JSON.stringify(cur) === JSON.stringify(STAGE_ORDER);
            if (ok) {
                msg.textContent = 'Correct!'; msg.className = 'o-msg text-xs text-green-300';
                markDone(tool.dataset.lesson).then(function (r) { if (r.success) { btn.classList.add('hidden'); setDone(tool.closest('.lesson'), tool.dataset.lesson); } });
            } else {
                msg.textContent = 'Not quite — check the stage table above and reorder.'; msg.className = 'o-msg text-xs text-amber-300';
            }
        };
    });
    document.querySelectorAll('.walkthrough-tool .wt-done').forEach(function (btn) {
        btn.onclick = function () {
            markDone(btn.closest('.walkthrough-tool').dataset.lesson).then(function (r) {
                if (r.success) { btn.classList.add('hidden'); setDone(btn.closest('.lesson'), btn.closest('.walkthrough-tool').dataset.lesson); }
            });
        };
    });

    // ---- quiz ----------------------------------------------------------------
    var submit = document.getElementById('quizSubmit');
    if (submit) submit.onclick = function () {
        var answers = {};
        document.querySelectorAll('.quiz-q').forEach(function (q) {
            var sel = q.querySelector('.quiz-ans:checked');
            if (sel) answers[q.dataset.q] = sel.value;
        });
        staffPost('academy/quiz', { module: MODULE, answers: answers }).then(function (r) {
            var msg = document.getElementById('quizMsg');
            if (!r.success) { msg.textContent = r.message || 'Failed'; msg.className = 'mt-3 text-sm text-red-300'; return; }
            // colour per-question results
            if (r.correctness) {
                Object.keys(r.correctness).forEach(function (qi) {
                    var q = document.querySelector('.quiz-q[data-q="' + qi + '"]');
                    if (q) q.style.borderLeft = r.correctness[qi] ? '3px solid #34d399' : '3px solid #f87171';
                });
            }
            msg.textContent = r.message;
            msg.className = 'mt-3 text-sm ' + (r.passed ? 'text-green-300' : 'text-amber-300');
            if (r.passed) {
                document.querySelectorAll('.quiz-ans').forEach(function (i) { i.disabled = true; });
                submit.disabled = true;
                if (r.status === 'awaiting_signoff') {
                    msg.innerHTML += '<br><span class="text-amber-300 font-semibold">All modules complete — an admin will sign you off shortly.</span>';
                }
                setTimeout(function () { location.reload(); }, 1600);
            }
        });
    };
})();
</script>
