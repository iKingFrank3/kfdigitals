<?php
/** /account overview. Vars: $site, $plan, $cycle, $planLabel, $checklist,
 *  $services, $leadCount, $nextInvoice, $features, $liveUrl */
$site     = $site ?? null;
$plan     = $plan ?? [];
$features = $features ?? [];
$cycle    = $cycle ?? 'monthly';
?>
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8">

    <?php if (! $site): ?>
    <!-- No site yet -->
    <div class="glass rounded-2xl p-8 text-center">
        <div class="w-14 h-14 mx-auto rounded-2xl gradient-accent flex items-center justify-center mb-4"><i class="fas fa-rocket text-xl"></i></div>
        <h2 class="text-2xl font-bold mb-2">Build your website</h2>
        <p class="text-gray-400 text-sm mb-6">Pick a template and we'll walk you through it — most sites launch in under an hour.</p>
        <a href="/templates" class="inline-block px-6 py-3 rounded-xl gradient-accent font-semibold">Browse templates</a>
    </div>
    <?php else: ?>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">Welcome<?= !empty($user['first_name']) ? ', ' . esc($user['first_name']) : '' ?></h1>
            <p class="text-sm text-gray-400 mt-1"><?= esc($site['template_name'] ?? '') ?> · <?= esc($site['industry_name'] ?? '') ?></p>
        </div>
        <a href="/account/site" class="px-5 py-2.5 rounded-xl gradient-accent text-sm font-semibold hover:opacity-90"><i class="fas fa-paint-brush mr-2"></i>Open Site Builder</a>
    </div>

    <?php if (!empty($sites)): ?>
    <div class="flex flex-wrap items-center gap-2 mb-6">
        <span class="text-xs text-gray-500 font-semibold mr-1">Sites:</span>
        <?php foreach ($sites as $s): ?>
        <button class="site-chip px-3 py-1.5 rounded-lg text-xs font-semibold <?= (int) $s['id'] === (int) $site['id'] ? 'bg-brand-500/20 text-brand-300 ring-1 ring-brand-500/40' : 'bg-white/5 text-gray-400 hover:bg-white/10' ?>" data-id="<?= (int) $s['id'] ?>">
            <?= esc($s['template_name']) ?><?= ($s['status'] ?? '') === 'published' ? '' : ' · draft' ?>
        </button>
        <?php endforeach; ?>
        <a href="/account/templates?new=1" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-dashed border-white/20 text-gray-400 hover:text-white hover:border-white/40"><i class="fas fa-plus mr-1"></i>Add site</a>
    </div>
    <?php endif; ?>
    <script>
    document.querySelectorAll('.site-chip').forEach(function (b) {
        b.onclick = function () { acctPost('sites/switch', { site_id: b.dataset.id }).then(function () { location.reload(); }); };
    });
    </script>

    <!-- Status + plan cards -->
    <div class="grid md:grid-cols-3 gap-4 mb-6">
        <div class="glass rounded-2xl p-5">
            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Your site</div>
            <div class="text-lg font-bold mb-1"><?= esc($site['template_name'] ?? 'Website') ?></div>
            <div class="flex items-center gap-2 text-sm">
                <span class="w-2 h-2 rounded-full <?= ($site['status'] ?? '') === 'published' ? 'bg-green-400' : 'bg-amber-400' ?>"></span>
                <span class="text-gray-300"><?= ($site['status'] ?? '') === 'published' ? 'Live' : 'Draft — not published' ?></span>
            </div>
            <?php if (!empty($liveUrl)): ?>
            <a href="<?= esc($liveUrl, 'attr') ?>" target="_blank" rel="noopener" class="block mt-3 text-xs text-brand-300 hover:text-brand-400 truncate"><i class="fas fa-link mr-1"></i><?= esc(preg_replace('#^https?://#', '', $liveUrl)) ?></a>
            <?php endif; ?>
        </div>

        <div class="glass rounded-2xl p-5">
            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Plan</div>
            <div class="text-lg font-bold mb-1"><?= esc($plan['name'] ?? 'Starter') ?></div>
            <div class="text-sm text-gray-300"><?= esc($planLabel ?? 'Free') ?><?= $cycle === 'yearly' ? ' <span class="text-xs text-green-400">(yearly)</span>' : '' ?></div>
            <a href="/account/plan" class="inline-block mt-3 text-xs text-brand-300 hover:text-brand-400">Manage plan <i class="fas fa-arrow-right ml-1"></i></a>
        </div>

        <div class="glass rounded-2xl p-5">
            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Leads</div>
            <div class="text-lg font-bold mb-1"><?= (int) ($leadCount ?? 0) ?></div>
            <div class="text-sm text-gray-400">form submissions captured</div>
            <a href="/account/leads" class="inline-block mt-3 text-xs text-brand-300 hover:text-brand-400">Open inbox <i class="fas fa-arrow-right ml-1"></i></a>
        </div>
    </div>

    <!-- Activation checklist -->
    <?php if (!empty($checklist)): $remaining = count(array_filter($checklist, fn($i) => ! $i['done'])); ?>
    <?php if ($remaining > 0): ?>
    <div class="glass rounded-2xl p-5 mb-6">
        <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Get set up — <?= $remaining ?> left</div>
        <div class="space-y-3">
            <?php foreach ($checklist as $item): ?>
            <div class="flex items-start gap-3">
                <div class="w-5 h-5 mt-0.5 rounded-full flex items-center justify-center shrink-0 <?= $item['done'] ? 'bg-green-500/20 text-green-400' : 'border border-white/20 text-gray-600' ?>">
                    <?php if ($item['done']): ?><i class="fas fa-check text-[10px]"></i><?php endif; ?>
                </div>
                <div class="flex-1">
                    <div class="text-sm font-medium <?= $item['done'] ? 'text-gray-500 line-through' : '' ?>"><?= esc($item['label']) ?></div>
                    <?php if (!empty($item['hint']) && ! $item['done']): ?><div class="text-xs text-gray-500 mt-0.5"><?= esc($item['hint']) ?></div><?php endif; ?>
                </div>
                <?php if (!empty($item['cta']) && ! $item['done']): ?>
                <a href="<?= esc($item['cta']) ?>" class="text-xs text-brand-300 hover:text-brand-400 shrink-0">Go <i class="fas fa-arrow-right ml-1"></i></a>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- Feature strip: what this plan includes / unlocks -->
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
        <?php
        $toolCards = [
            ['key' => 'booking', 'icon' => 'fa-calendar-check', 'label' => 'Bookings',  'href' => '/account/bookings'],
            ['key' => 'blog',    'icon' => 'fa-pen-nib',        'label' => 'Blog',      'href' => '/account/blog'],
            ['key' => 'shop',    'icon' => 'fa-store',          'label' => 'Shop',      'href' => '/account/shop'],
            ['key' => 'chat',    'icon' => 'fa-comments',       'label' => 'Chat',      'href' => '/account/plan'],
        ];
        foreach ($toolCards as $t): $on = !empty($features[$t['key']]); ?>
        <a href="<?= esc($t['href']) ?>" class="glass rounded-xl p-4 flex items-center gap-3 hover:bg-white/[0.07] transition-colors">
            <div class="w-9 h-9 rounded-lg <?= $on ? 'gradient-accent' : 'bg-white/5' ?> flex items-center justify-center shrink-0"><i class="fas <?= esc($t['icon']) ?> text-xs <?= $on ? '' : 'text-gray-500' ?>"></i></div>
            <div class="min-w-0">
                <div class="text-sm font-semibold"><?= esc($t['label']) ?></div>
                <div class="text-xs <?= $on ? 'text-green-400' : 'text-gray-500' ?>"><?= $on ? 'Active' : 'Upgrade to unlock' ?></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Purchased services -->
    <?php if (!empty($services)): ?>
    <div class="glass rounded-2xl p-5">
        <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Done-for-you services</div>
        <div class="flex flex-wrap gap-2">
            <?php foreach ($services as $slug => $name): ?>
            <span class="px-3 py-1.5 rounded-full bg-white/5 border border-white/10 text-xs text-gray-300"><i class="fas fa-check-circle text-green-400 mr-1"></i><?= esc($name) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
