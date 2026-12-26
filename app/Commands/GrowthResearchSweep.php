<?php

namespace App\Commands;

use App\Services\Growth\EvidenceService;
use App\Services\Growth\KeywordIntelligence;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\MarketScoring;
use App\Services\Growth\ResearchRunner;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Sweep due research schedules and enqueue their runs. Cron entry point —
 * pair with growth:work which executes the enqueued research.run jobs.
 *
 *   php spark growth:research-sweep
 */
class GrowthResearchSweep extends BaseCommand
{
    protected $group       = 'Growth';
    protected $name        = 'growth:research-sweep';
    protected $description = 'Enqueue runs for due research schedules (no overlap).';

    public function run(array $params)
    {
        $db       = \Config\Database::connect();
        $evidence = new EvidenceService($db);
        $runner   = new ResearchRunner(
            $db,
            new MarketRegistry($db),
            new MarketScoring($db, $evidence),
            new KeywordIntelligence($db)
        );

        $result = $runner->sweepDue();

        CLI::write(sprintf(
            'due=%d enqueued=%d skipped_overlap=%d',
            $result['due'],
            $result['enqueued'],
            $result['skipped_overlap']
        ), 'green');
    }
}
