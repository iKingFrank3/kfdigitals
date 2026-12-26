<?php

namespace App\Commands;

use App\Services\Growth\JobQueue;
use App\Services\Growth\Outbox;
use App\Services\Growth\WebhookDispatcher;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Recovery sweep: requeues work whose lease expired mid-processing across
 * all three durable-execution surfaces (jobs, outbox, webhook events).
 * This is the crash-recovery path — handlers must be idempotent because
 * recovered items re-execute. Run on cron alongside the workers.
 *
 *   php spark growth:reconcile
 */
class GrowthReconcile extends BaseCommand
{
    protected $group       = 'Growth';
    protected $name        = 'growth:reconcile';
    protected $description = 'Recover stale-locked growth jobs, outbox events and webhook events.';

    public function run(array $params)
    {
        $jobs     = (new JobQueue())->recoverStale();
        $outbox   = (new Outbox())->recoverStale();
        $webhooks = (new WebhookDispatcher())->recoverStale();

        CLI::write("recovered: jobs={$jobs} outbox={$outbox} webhooks={$webhooks}", 'green');

        $jq = (new JobQueue())->counts();
        $oq = (new Outbox())->counts();
        $wq = (new WebhookDispatcher())->counts();

        CLI::write(sprintf(
            'state: jobs[queued=%d running=%d dead=%d] outbox[pending=%d retry=%d dead=%d] webhooks[received=%d retry=%d dead=%d]',
            $jq['queued'],
            $jq['running'],
            $jq['dead'],
            $oq['pending'],
            $oq['retry'],
            $oq['dead'],
            $wq['received'],
            $wq['retry'],
            $wq['dead']
        ));
    }
}
