<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Admin funnel report — journey counts, stage conversion, A/B variant
 * split, and Stripe reconciliation (checkout sessions started vs
 * purchases completed vs processed Stripe events).
 *
 *   php spark funnel:report            # last 30 days
 *   php spark funnel:report 7          # last 7 days
 */
class FunnelReport extends BaseCommand
{
    protected $group       = 'Funnel';
    protected $name        = 'funnel:report';
    protected $description = 'Funnel analytics: counts, conversion, A/B split, Stripe reconciliation';
    protected $usage       = 'funnel:report [days]';

    public function run(array $params)
    {
        $db    = \Config\Database::connect();
        $days  = (int) ($params[0] ?? 30) ?: 30;
        $since = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        CLI::write("Funnel report — last {$days} days (since {$since})", 'yellow');
        CLI::newLine();

        // ---- event counts --------------------------------------------------
        CLI::write('Events', 'cyan');
        $rows = $db->table('funnel_events')
            ->select('event, COUNT(*) AS n, COUNT(DISTINCT session_id) AS sessions')
            ->where('created_at >=', $since)
            ->groupBy('event')->orderBy('n', 'desc')->get()->getResultArray();
        foreach ($rows as $r) {
            CLI::write(sprintf('  %-28s %6d events  %6d sessions', $r['event'], $r['n'], $r['sessions']));
        }
        CLI::newLine();

        // ---- funnel stages ---------------------------------------------------
        $count = static fn (string $e) => (int) $db->table('funnel_events')
            ->where('event', $e)->where('created_at >=', $since)->countAllResults();
        $stages = [
            'draft_created'      => $count('draft_created'),
            'email_captured'     => $count('email_captured'),
            'address_chosen'     => $count('address_chosen'),
            'checkout_viewed'    => $count('checkout_viewed'),
            'checkout_started'   => $count('checkout_started'),
            'checkout_error'     => $count('checkout_error'),
            'purchase_completed' => $count('purchase_completed'),
            'site_published'     => $count('site_published'),
        ];
        CLI::write('Journey', 'cyan');
        $prev = null;
        foreach ($stages as $label => $n) {
            $pct = $prev && $prev[1] > 0 ? sprintf(' (%d%% of prev)', round($n / $prev[1] * 100)) : '';
            CLI::write(sprintf('  %-20s %6d%s', $label, $n, $pct));
            $prev = [$label, $n];
        }
        CLI::newLine();

        // ---- A/B variant split ------------------------------------------------
        CLI::write('Builder variant (tagged events)', 'cyan');
        $vrows = $db->table('funnel_events')
            ->select('variant, event, COUNT(*) AS n')
            ->where('created_at >=', $since)->where('variant IS NOT NULL')
            ->whereIn('event', ['draft_created', 'checkout_started', 'purchase_completed'])
            ->groupBy('variant, event')->get()->getResultArray();
        $variants = [];
        foreach ($vrows as $r) {
            $variants[$r['variant']][$r['event']] = (int) $r['n'];
        }
        foreach ($variants as $v => $evs) {
            $conv = ! empty($evs['draft_created'])
                ? round(($evs['purchase_completed'] ?? 0) / $evs['draft_created'] * 100, 1)
                : 0;
            CLI::write(sprintf('  %-10s drafts=%d checkouts=%d purchases=%d conversion=%s%%',
                $v, $evs['draft_created'] ?? 0, $evs['checkout_started'] ?? 0,
                $evs['purchase_completed'] ?? 0, $conv));
        }
        CLI::newLine();

        // ---- Stripe reconciliation --------------------------------------------
        CLI::write('Stripe reconciliation', 'cyan');
        $started   = $count('checkout_started');
        $paid      = $count('purchase_completed');
        $dupes     = (int) $db->table('stripe_events')->where('created_at >=', $since)->countAllResults();
        $paidDrafts = (int) $db->table('site_drafts')->where('status', 'paid')
            ->where('updated_at >=', $since)->countAllResults();
        CLI::write("  checkout sessions created  {$started}");
        CLI::write("  purchase_completed events  {$paid}");
        CLI::write("  drafts marked paid         {$paidDrafts}");
        CLI::write("  stripe events processed    {$dupes}");
        if ($paid !== $paidDrafts) {
            CLI::write("  WARN: purchases ({$paid}) != paid drafts ({$paidDrafts}) — check webhook processing", 'red');
        }
        if ($started > 0) {
            CLI::write(sprintf('  session→purchase rate      %d%%', round($paid / $started * 100)));
        }
    }
}
