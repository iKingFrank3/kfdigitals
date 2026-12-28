<?php

namespace App\Commands;

use App\Services\Growth\SeoAuditService;
use App\Services\Growth\SeoExperimentService;
use App\Services\Growth\SeoMetricsService;
use App\Services\Growth\SeoRecommendationService;
use App\Services\GrowthFlags;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark growth:seo — SEO pipeline sweeps (Phase 8).
 *
 *   keywords     — map market_keywords onto each active asset target
 *                  (idempotent converge).
 *   audit        — baseline audit for targets that have none yet.
 *   stale        — flip proposed/approved recommendations whose base
 *                  revision has been superseded to 'stale'.
 *   experiments  — report (never auto-decide) experiments whose minimum
 *                  28-day window has elapsed → work queue items for staff.
 *   automation   — apply eligible low-risk recs ONLY on targets with a
 *                  recorded autopublish opt-in.
 *
 * Rank tracking and metric import need verified seo_connections — without
 * them the command reports 'unconfigured' honestly and writes nothing.
 *
 * Usage:
 *   php spark growth:seo            # dry run — counts only
 *   php spark growth:seo --commit   # apply all passes
 */
class GrowthSeo extends BaseCommand
{
    protected $group       = 'Growth';
    protected $name        = 'growth:seo';
    protected $description = 'Keyword mapping, baseline audits, stale-rec sweeps, experiment reminders, gated autopublish.';

    public function run(array $params)
    {
        $commit = in_array('--commit', $params, true);
        $db     = \Config\Database::connect();
        $now    = gmdate('Y-m-d H:i:s');

        CLI::write('SEO pipeline — ' . $now . ' UTC', 'yellow');

        if (! GrowthFlags::enabled('growth.seo')) {
            CLI::write('  growth.seo flag OFF — nothing to do.', 'light_gray');
            return;
        }

        $targets = $db->table('seo_targets')->where('status', 'active')->get()->getResultArray();
        $metrics = new SeoMetricsService($db);
        $audits  = new SeoAuditService($db);
        $recs    = new SeoRecommendationService($db);
        $exps    = new SeoExperimentService($db);

        // Connections without a verified status mean external collection
        // is unconfigured — say so rather than pretending to measure.
        $verified = $db->table('seo_connections')->where('status', 'verified')->countAllResults();
        if ($verified === 0) {
            CLI::write('  no verified connections — rank/metric collection unconfigured, skipped.', 'light_gray');
        }

        $kw = 0;
        $audited = 0;
        $stale = 0;
        $auto = 0;
        foreach ($targets as $t) {
            $tid = (int) $t['id'];
            if ($commit) {
                if (! empty($t['asset_id'])) {
                    $kw += $metrics->mapMarketKeywords($tid);
                }
                if ($db->table('seo_audits')->where('target_id', $tid)->countAllResults() === 0) {
                    $r = $audits->runBaseline($tid, 'scheduled');
                    if ($r['ok']) {
                        $audited++;
                    }
                }
                $stale += $recs->markStale($tid);
                $auto  += $recs->applyDueAutomation($tid);
            }
        }
        CLI::write('  active targets     : ' . count($targets));
        CLI::write('  keyword targets    : ' . ($commit ? $kw : '(dry run)'));
        CLI::write('  baselines run      : ' . ($commit ? $audited : '(dry run)'));
        CLI::write('  recs marked stale  : ' . ($commit ? $stale : '(dry run)'));
        CLI::write('  auto-applied (low) : ' . ($commit ? $auto : '(dry run)'));

        $due = $exps->dueForEvaluation();
        CLI::write('  experiments due    : ' . count($due));
        if ($commit && $due !== []) {
            $queue = new \App\Services\Growth\WorkQueue($db);
            $queued = 0;
            foreach ($due as $e) {
                // Human decision required — surface as a work item, never
                // auto-decide.
                try {
                    $type = ($e['kind'] ?? 'seo') === 'cro' ? 'cro_recommendation' : 'seo_recommendation';
                    if ($queue->create($type, 'seo_experiments', (int) $e['id'], null,
                        ['note' => 'minimum window elapsed — decide retain/revise/revert or expect inconclusive'], 3)) {
                        $queued++;
                    }
                } catch (\Throwable $err) {
                    CLI::write('  work-item failed for experiment ' . $e['id'] . ': ' . $err->getMessage(), 'red');
                }
            }
            CLI::write('  work items queued  : ' . $queued);
        }
    }
}
