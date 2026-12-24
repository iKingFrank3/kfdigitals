<?php
/** Shared legal footer — every legal, funnel and account page links the
 *  full document set here. $links comes from LegalDocuments::footerLinks()
 *  (or the static fallback when the DB is unreachable); $activeSlug
 *  highlights the current page.
 */
if (! isset($links) || ! is_array($links) || $links === []) {
    $links = [
        ['slug' => 'terms',              'title' => 'Terms of Service',       'path' => '/terms'],
        ['slug' => 'privacy',            'title' => 'Privacy Policy',         'path' => '/privacy'],
        ['slug' => 'subscription-terms', 'title' => 'Subscription Terms',     'path' => '/subscription-terms'],
        ['slug' => 'refund-policy',      'title' => 'Refund & Cancellation',  'path' => '/refund-policy'],
        ['slug' => 'acceptable-use',     'title' => 'Acceptable Use',         'path' => '/acceptable-use'],
        ['slug' => 'cookie-policy',      'title' => 'Cookie Policy',          'path' => '/cookie-policy'],
        ['slug' => 'accessibility',      'title' => 'Accessibility',          'path' => '/accessibility'],
        ['slug' => 'copyright',          'title' => 'Copyright & DMCA',       'path' => '/copyright'],
    ];
}
?>
<footer class="py-10 bg-surface-950 border-t border-white/5">
    <div class="max-w-4xl mx-auto px-4 text-center">
        <p class="text-gray-400 text-sm">&copy; <?= date('Y') ?> KF Digitals LLC. All rights reserved.</p>
        <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2 mt-3 text-sm">
            <?php foreach ($links as $l): ?>
                <a href="<?= esc($l['path'], 'attr') ?>" class="<?= ($activeSlug ?? '') === $l['slug'] ? 'text-brand-400 font-medium' : 'text-gray-400 hover:text-white transition-colors' ?>"><?= esc($l['title']) ?></a>
            <?php endforeach; ?>
            <a href="/help" class="text-gray-400 hover:text-white transition-colors">Help</a>
            <a href="/report" class="text-gray-400 hover:text-white transition-colors">Report Content</a>
            <a href="/privacy/preferences" class="text-gray-400 hover:text-white transition-colors">Privacy Preferences</a>
        </div>
    </div>
</footer>
