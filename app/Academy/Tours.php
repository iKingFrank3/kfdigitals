<?php

namespace App\Academy;

/**
 * Guided-tour step definitions. Each tour is a list of {sel, title, text}
 * steps; `sel` is a CSS selector resolved via data-tour attributes
 * ([data-tour="x"] → selector [data-tour="x"]) or a plain selector.
 *
 * Rendered by public/assets/js/staff-tour.js — dependency-free spotlight
 * overlay. Views opt in by echoing Tours::script('key').
 */
class Tours
{
    /** tour key => steps[]. */
    private const TOURS = [
        'dashboard' => [
            ['sel' => 'dash-stats',  'title' => 'Revenue',           'text' => 'Top-line numbers: month-to-date and all-time growth revenue, customers and new leads.'],
            ['sel' => 'dash-queues', 'title' => 'Fulfillment pipeline', 'text' => 'Each card is a live queue — domain tasks, export builds, hosting expirations, orders in review, DNS ops.'],
            ['sel' => 'dash-recent', 'title' => 'Recent orders',     'text' => 'Latest growth orders across every product line.'],
        ],
        'leads' => [
            ['sel' => 'leads-filters', 'title' => 'Filters',           'text' => 'Filter by status, priority or search. VAs can chip-filter to just their own leads.'],
            ['sel' => 'leads-add',     'title' => 'Add a lead',        'text' => 'Every prospect starts here — business name plus the details you verified during research.'],
            ['sel' => 'leads-row',     'title' => 'The pipeline',      'text' => 'One row per prospect: status, priority, score and next follow-up. Click a row to open the drawer.'],
            ['sel' => 'leads-move',    'title' => 'Move stages',       'text' => 'Advance a lead through the pipeline. "Won" never appears here — only a verified payment sets it.'],
        ],
        'lead-drawer' => [
            ['sel' => 'ld-actions',   'title' => 'Lead actions',   'text' => 'Claim, edit and open scripts from here. Checkout offers for a prospect are issued as quotes from Growth → Orders.'],
            ['sel' => 'ld-scripts',   'title' => 'Scripts',        'text' => 'Opens the scripts library pre-filled with this business name.'],
            ['sel' => 'ld-log',       'title' => 'Log interactions','text' => 'Every contact gets logged with kind, note and an optional next-follow-up date.'],
            ['sel' => 'ld-history',   'title' => 'History',        'text' => 'The full audit trail for this prospect: notes, calls, emails, previews and checkouts.'],
        ],
        'today' => [
            ['sel' => 'today-schedule',  'title' => 'Your two hours',   'text' => 'The daily schedule blocks. The current block is highlighted — customers and warm leads always come first.'],
            ['sel' => 'today-queues',    'title' => 'Live queues',      'text' => 'Follow-ups due, warm leads, pending closes and your growth work items — pulled live from the CRM.'],
            ['sel' => 'today-opening',   'title' => 'Opening checklist','text' => 'Run this every morning; your top 3 priorities save with it.'],
            ['sel' => 'today-closing',   'title' => 'Closing + report', 'text' => 'End of shift: closing checklist, then the daily report — most counts are already filled in for you.'],
        ],
        'scripts' => [
            ['sel' => 'scripts-list',    'title' => 'The library',    'text' => 'Every approved message, grouped by stage. Placeholders like [name] must become truthful, verified details.'],
            ['sel' => 'scripts-preview', 'title' => 'Preview & copy', 'text' => 'Fill the placeholders, watch the word count (first contacts stay 40–90 words), then copy with one click.'],
        ],
        'scorecard' => [
            ['sel' => 'score-targets',  'title' => 'Targets vs actual', 'text' => 'Weekly experiment targets next to your actual numbers for the selected week.'],
            ['sel' => 'score-formulas', 'title' => 'The formulas',      'text' => 'Rates are computed on unique prospects, not message counts. Watch for the small-sample warning.'],
        ],
    ];

    /** Steps for a tour key, or null. */
    public static function for(string $key): ?array
    {
        return self::TOURS[$key] ?? null;
    }

    /**
     * Emit the window.KF_TOUR config + script tag for a view.
     * staff-tour.js is loaded once by the staff layout.
     */
    public static function script(string $key, ?string $lessonKey = null): string
    {
        $steps = self::for($key);
        if (! $steps) {
            return '';
        }
        $cfg = ['tour' => $key, 'steps' => $steps];
        if ($lessonKey !== null) {
            $cfg['lesson'] = $lessonKey;
        }
        return '<script>window.KF_TOUR = ' . json_encode($cfg, JSON_UNESCAPED_SLASHES) . ';</script>';
    }
}
