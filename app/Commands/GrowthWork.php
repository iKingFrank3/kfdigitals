<?php

namespace App\Commands;

use App\Services\Growth\JobWorker;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Bounded job-worker pass: claims and executes due growth_jobs, then exits.
 * Designed for cron every 5 minutes per contract cadence — never overlaps
 * because each pass is bounded and lock-leased.
 *
 *   php spark growth:work                 # up to 5 jobs, any type
 *   php spark growth:work --limit=20
 *   php spark growth:work --types=research.run,seo.import
 */
class GrowthWork extends BaseCommand
{
    protected $group       = 'Growth';
    protected $name        = 'growth:work';
    protected $description = 'Run one bounded job-worker pass over growth_jobs.';

    public function run(array $params)
    {
        $limit = 5;
        $types = [];
        foreach ($params as $p) {
            $p = (string) $p;
            if (str_starts_with($p, '--limit=')) {
                $limit = max(1, min(100, (int) substr($p, 8)));
            } elseif (str_starts_with($p, '--types=')) {
                $types = array_filter(array_map('trim', explode(',', substr($p, 8))));
            }
        }

        $worker   = new JobWorker();
        $workerId = 'cli-' . getmypid();

        $db       = \Config\Database::connect();
        $evidence = new \App\Services\Growth\EvidenceService($db);
        $runner   = new \App\Services\Growth\ResearchRunner(
            $db,
            new \App\Services\Growth\MarketRegistry($db),
            new \App\Services\Growth\MarketScoring($db, $evidence),
            new \App\Services\Growth\KeywordIntelligence($db)
        );
        $runner->registerHandler($worker);
        (new \App\Services\Growth\StaticExportService($db))->registerHandler($worker);

        $result = $worker->workOnce($workerId, $limit, $types);

        CLI::write(sprintf(
            'worked=%d completed=%d failed=%d nohandler=%d',
            $result['worked'],
            $result['completed'],
            $result['failed'],
            $result['nohandler']
        ), 'green');
    }
}
