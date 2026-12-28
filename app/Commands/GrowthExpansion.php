<?php

namespace App\Commands;

use App\Services\Growth\ExpansionService;
use App\Services\Growth\MilestoneService;
use App\Services\Growth\MonetizationAdvisor;
use App\Services\GrowthFlags;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark growth:expansion — Phase 8.5 sweep.
 *
 *   milestones — evaluate computable milestone definitions (achievement
 *                detection only; gating needs human verification).
 *   monetize   — generate review-only monetization recommendations per
 *                live market (supersedes stale proposals; never applies).
 *   suggest    — generate milestone-gated expansion suggestions.
 *   expire     — age out stale pending suggestions.
 *
 * Nothing in this command publishes, spends, activates, or applies.
 *
 * Usage:
 *   php spark growth:expansion            # dry run
 *   php spark growth:expansion --commit   # apply
 */
class GrowthExpansion extends BaseCommand
{
    protected $group       = 'Growth';
    protected $name        = 'growth:expansion';
    protected $description = 'Milestone evaluation, monetization recommendations, expansion suggestions.';

    /** Standard milestone definitions — seed once, evaluate always. */
    private const MILESTONES = [
        'first_paid_order'     => ['metric' => 'first_fulfilled_order', 'threshold' => 1, 'label' => 'First paid order fulfilled'],
        'first_lead_sold'      => ['metric' => 'first_lead_sold', 'threshold' => 1, 'label' => 'First exclusive lead sold'],
        'first_lease_active'   => ['metric' => 'first_lease_active', 'threshold' => 1, 'label' => 'First asset lease active'],
        'first_approved_market' => ['metric' => 'first_approved_market', 'threshold' => 1, 'label' => 'First market approved'],
        'expansion_ready'      => ['metric' => 'manual', 'threshold' => 1, 'label' => 'Commercial expansion gate (owner-verified)'],
    ];

    public function run(array $params)
    {
        $commit = in_array('--commit', $params, true);
        $db     = \Config\Database::connect();
        $ms     = new MilestoneService($db);

        CLI::write('Expansion + monetization — ' . gmdate('Y-m-d H:i:s') . ' UTC', 'yellow');

        // Seed standard definitions (idempotent upserts).
        if ($commit) {
            foreach (self::MILESTONES as $key => $def) {
                $ms->upsert($key, $def);
            }
        }
        CLI::write('  milestones defined : ' . count(self::MILESTONES));

        if ($commit) {
            foreach (self::MILESTONES as $key => $def) {
                $r = $ms->evaluate($key);
                CLI::write('  ' . str_pad($key, 24) . ': ' . ($r['met'] === null ? 'manual' : ($r['met'] ? 'met' : 'unmet') . ' (' . ($r['observed'] ?? 0) . '/' . ($r['threshold'] ?? 1) . ')'));
            }
            CLI::write('  expansion gate     : ' . ($ms->isGateOpen(ExpansionService::GATE_MILESTONE) ? 'OPEN (verified)' : 'closed — suggestions cannot be accepted'));
        }

        if (! GrowthFlags::enabled('growth.expansion') && ! GrowthFlags::enabled('growth.monetization')) {
            CLI::write('  growth.expansion + growth.monetization flags OFF — dry summary only.', 'light_gray');
            return;
        }

        if ($commit && GrowthFlags::enabled('growth.monetization')) {
            $recs = (new MonetizationAdvisor($db))->sweep();
            CLI::write('  monetization recs  : ' . count($recs) . ' proposed (review-only)');
        }
        if ($commit && GrowthFlags::enabled('growth.expansion')) {
            $exp = new ExpansionService($db);
            $sugs = $exp->generate();
            CLI::write('  new suggestions    : ' . count($sugs));
            CLI::write('  expired pending    : ' . $exp->sweepExpiry());
        }
    }
}
