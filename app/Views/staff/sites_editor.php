<?php
/**
 * /staff/sites/edit — scoped VA site editor.
 * Thin wrapper: the editor chrome + JS live in account/site_editor;
 * this just hands it staff endpoints (no publish/discard — submit for
 * review instead). Vars: $site,$customer,$content,$pages,$layout,
 * $dirty,$palettes,$palette,$frameUrl,$endpoints,$backUrl
 */
?>
<div class="px-4 sm:px-6 pt-4 flex items-center justify-between text-xs text-gray-500">
    <span>Editing as staff — saves go to the customer's <b>draft</b> only. The customer publishes from their portal.</span>
    <span class="text-gray-600"><?= esc($customer['email'] ?? '') ?></span>
</div>
<?= view('account/site_editor', [
    'content'   => $content,
    'pages'     => $pages,
    'layout'    => $layout,
    'dirty'     => $dirty,
    'palettes'  => $palettes,
    'palette'   => $palette,
    'frameUrl'  => $frameUrl,
    'endpoints' => $endpoints,
    'backUrl'   => $backUrl,
    'liveUrl'   => '',
    'mode'      => 'staff',
]) ?>
