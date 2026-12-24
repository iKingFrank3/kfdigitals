<?php
/** /staff/academy — course index. Vars: $modules,$progress,$ob,$isAdmin */
$p      = $progress ?? ['modules' => [], 'percent' => 0, 'all_complete' => false];
$status = $ob['status'] ?? 'not_started';
$badge  = [
    'not_started'      => ['bg-white/10 text-gray-400',        'Not started'],
    'in_progress'      => ['bg-brand-500/20 text-brand-300',   'In progress'],
    'awaiting_signoff' => ['bg-amber-500/20 text-amber-300',   'Awaiting sign-off'],
    'complete'         => ['bg-green-500/20 text-green-300',   'Complete'],
];
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">VA Academy</h1>
            <p class="text-sm text-gray-500 mt-1">Complete every lesson and pass every quiz — then an admin signs off and your working tools unlock.</p>
        </div>
        <?php if (! $isAdmin): ?>
        <span class="badge <?= $badge[$status][0] ?? $badge['not_started'][0] ?>"><?= $badge[$status][1] ?? $status ?></span>
        <?php endif; ?>
    </div>

    <?php if (! $isAdmin): ?>
    <div class="glass rounded-2xl p-5 mb-6">
        <div class="flex items-center justify-between text-xs text-gray-400 mb-2">
            <span class="font-semibold uppercase tracking-wider">Course progress</span>
            <span><?= (int) ($p['percent'] ?? 0) ?>%</span>
        </div>
        <div class="h-2.5 rounded-full bg-white/10 overflow-hidden">
            <div class="h-full gradient-accent transition-all" style="width:<?= (int) ($p['percent'] ?? 0) ?>%"></div>
        </div>
        <?php if ($status === 'awaiting_signoff'): ?>
        <div class="mt-3 text-sm text-amber-300"><i class="fas fa-clock mr-1"></i>All modules complete — waiting for an admin to sign off. You'll get full tool access right after.</div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="space-y-3">
        <?php foreach ($modules as $i => $m):
            $s        = $p['modules'][$m['key']] ?? null;
            $done     = $s && $s['complete'];
            $started  = $s && ($s['lessons_done'] > 0 || $s['best_score'] !== null);
            $locked   = false; // sequential unlocking would frustrate review — all open
        ?>
        <a href="/staff/academy/<?= esc($m['key']) ?>" class="glass rounded-2xl p-5 flex items-center gap-4 hover:bg-white/5 transition block">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 font-bold
                <?= $done ? 'bg-green-500/20 text-green-300' : 'bg-brand-500/15 text-brand-300' ?>">
                <?= $done ? '<i class="fas fa-check"></i>' : $i ?>
            </div>
            <div class="flex-1 min-w-0">
                <div class="font-bold"><?= esc($m['title']) ?></div>
                <div class="text-xs text-gray-500"><?= esc($m['ref']) ?> · <?= count($m['lessons']) ?> lessons · <?= count($m['quiz']) ?>-question quiz</div>
            </div>
            <?php if ($s): ?>
            <div class="text-right shrink-0">
                <div class="text-xs text-gray-500"><?= (int) $s['lessons_done'] ?>/<?= (int) $s['lessons_total'] ?> lessons</div>
                <?php if ($s['best_score'] !== null): ?>
                <div class="text-xs <?= $s['quiz_passed'] ? 'text-green-300' : 'text-amber-300' ?>">quiz best <?= (int) $s['best_score'] ?>%</div>
                <?php else: ?>
                <div class="text-xs text-gray-600"><?= $started ? 'quiz not taken' : '' ?></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <i class="fas fa-chevron-right text-gray-600 shrink-0"></i>
        </a>
        <?php endforeach; ?>
    </div>
</div>
