<?php /** /staff/sites/edit — legacy-template site can't be edited. Vars: $site */ ?>
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-16 text-center">
    <i class="fas fa-triangle-exclamation text-3xl text-amber-300 mb-4"></i>
    <h1 class="text-xl font-bold mb-2">This site uses a legacy template</h1>
    <p class="text-sm text-gray-400 mb-6">
        Site #<?= (int) ($site['id'] ?? 0) ?> (<?= esc($site['template_name'] ?? 'legacy') ?>) was built on the
        pre-engine template system and can't be edited here. Ask the customer about a rebuild on a current template.
    </p>
    <form method="post" action="/staff/sites/exit" class="inline">
        <input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
        <button class="px-4 py-2 rounded-xl gradient-accent text-sm font-semibold">Exit editing</button>
    </form>
</div>
