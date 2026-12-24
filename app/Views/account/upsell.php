<?php /** Feature-gated upsell. Vars: $feature, $features */ 
$labels = [
    'booking'        => 'Online bookings',
    'blog'           => 'Blog',
    'shop'           => 'Online shop',
    'chat'           => 'Website chat',
    'lead_alerts'    => 'Instant lead alerts',
    'reviews_widget' => 'Reviews widget',
    'business_email' => 'Business email',
];
$comingSoon = in_array($feature, ['reviews_widget', 'business_email', 'priority_support'], true);
$label = $labels[$feature] ?? ucfirst(str_replace('_', ' ', $feature));
?>
<div class="max-w-xl mx-auto px-4 py-16 text-center">
    <div class="w-14 h-14 mx-auto rounded-2xl bg-white/5 border border-white/10 flex items-center justify-center mb-5"><i class="fas fa-lock text-brand-400 text-xl"></i></div>
    <h1 class="text-2xl font-bold mb-2"><?= esc($label) ?> isn't on your plan</h1>
    <p class="text-sm text-gray-400 mb-6">Upgrade your plan to unlock <?= esc($label) ?> and more.<?php if ($comingSoon): ?> <span class="text-gray-500">(<?= esc($label) ?> is rolling out soon — upgrading now reserves it on your plan.)</span><?php endif; ?></p>
    <a href="/account/plan" class="inline-block px-6 py-3 rounded-xl gradient-accent font-semibold text-sm">See plans</a>
</div>
