<?php

/**
 * Concurrency-test worker process. NOT part of the application — spawned in
 * parallel by GrowthConcurrencyTest to exercise real InnoDB row-locking
 * races against the dev MariaDB. Each process holds its own independent
 * database connection, so competing claims are genuine multi-connection
 * races, not simulations.
 *
 * Usage:
 *   php tests/concurrency/worker.php claim        <startTs> <workerId> <maxJobs>
 *   php tests/concurrency/worker.php reserve      <startTs> <integration> <estimateMicros> <attempts>
 *   php tests/concurrency/worker.php enqueue      <startTs> <idempotencyKey>
 *   php tests/concurrency/worker.php lead_reserve <startTs> <leadId> <providerId> <userId> <legalVersionId>
 *   php tests/concurrency/worker.php lease_quote  <startTs> <assetId> <providerId> <legalVersionId> <staffId>
 *
 * Output lines (parsed by the orchestrating test):
 *   CLAIMED <jobId>        — this worker won that job
 *   RESERVED <usageId>     — reservation granted
 *   ENQUEUED <id|dup>      — insert result for the shared idempotency key
 *   LEAD_RESERVED <orderId>— exclusive lead reservation won
 *   LEASE_QUOTED <leaseId> — lease quote+reservation won
 *   REFUSED <code>         — safe reservation refusal (expected for losers)
 *   ERROR <message>        — unexpected failure (counted by the test)
 */

use App\Services\Growth\ApiBudget;
use App\Services\Growth\JobQueue;
use CodeIgniter\Boot;
use Config\Database;
use Config\Paths;

define('FCPATH', realpath(__DIR__ . '/../../public') . DIRECTORY_SEPARATOR);

// bootConsole reads this constant before .env loading finishes — define it
// up front. This harness only ever runs against the dev database.
if (! defined('ENVIRONMENT')) {
    define('ENVIRONMENT', getenv('CI_ENVIRONMENT') ?: 'development');
}

require FCPATH . '../app/Config/Paths.php';
$paths = new Paths();
require $paths->systemDirectory . '/Boot.php';

// Boot the framework in console context WITHOUT routing a spark command:
// Boot::bootConsole returns the framework instance with services ready.
$framework = Boot::bootConsole($paths);

$mode = $argv[1] ?? '';
if ($mode === '') {
    exit("ERROR no mode\n");
}

// Start barrier: all workers align on the same wall-clock instant so the
// race is as sharp as possible.
$startTs = (float) ($argv[2] ?? 0);
while (microtime(true) < $startTs) {
    usleep(200);
}

$db = Database::connect();

try {
    if ($mode === 'claim') {
        $workerId = (string) ($argv[3] ?? 'w');
        $maxJobs  = (int) ($argv[4] ?? 10);
        $queue    = new JobQueue($db, 30);

        // Keep claiming until the queue of test jobs is exhausted. Each
        // claim is the real atomic single-statement UPDATE — the race.
        for ($rounds = 0; $rounds < $maxJobs; $rounds++) {
            $claimed = $queue->claim($workerId, 1, ['conc.test']);
            if ($claimed === []) {
                break;
            }
            foreach ($claimed as $item) {
                echo 'CLAIMED ' . (int) $item['job']['id'] . "\n";
                // Mark done so the row leaves the running state cleanly.
                $queue->complete((int) $item['job']['id'], $item['token']);
            }
        }
        exit(0);
    }

    if ($mode === 'reserve') {
        $integration = (string) ($argv[3] ?? '');
        $estimate    = (int) ($argv[4] ?? 0);
        $attempts    = (int) ($argv[5] ?? 1);
        $budget      = new ApiBudget($db);

        for ($i = 0; $i < $attempts; $i++) {
            $usageId = $budget->reserve($integration, $estimate, $integration . ':' . getmypid() . ':' . $i);
            if ($usageId !== null) {
                echo 'RESERVED ' . $usageId . "\n";
            }
        }
        exit(0);
    }

    if ($mode === 'enqueue') {
        $key   = (string) ($argv[3] ?? '');
        $queue = new JobQueue($db, 30);
        $id    = $queue->enqueue('conc.test', ['race' => true], $key);
        echo 'ENQUEUED ' . ($id === null ? 'dup' : (string) $id) . "\n";
        exit(0);
    }

    if ($mode === 'lead_reserve') {
        $leadId     = (int) ($argv[3] ?? 0);
        $providerId = (int) ($argv[4] ?? 0);
        $userId     = (int) ($argv[5] ?? 0);
        $versionId  = (int) ($argv[6] ?? 0);
        $svc        = new \App\Services\Growth\LeadPurchaseService($db);

        try {
            $r = $svc->reserve($leadId, $providerId, $userId, $versionId, [
                'ip' => '127.0.0.1', 'user_agent' => 'conc-worker',
            ]);
            echo 'LEAD_RESERVED ' . (int) $r['order']['id'] . "\n";
        } catch (\RuntimeException $e) {
            echo 'REFUSED ' . $e->getMessage() . "\n";
        }
        exit(0);
    }

    if ($mode === 'lease_quote') {
        $assetId    = (int) ($argv[3] ?? 0);
        $providerId = (int) ($argv[4] ?? 0);
        $versionId  = (int) ($argv[5] ?? 0);
        $staffId    = (int) ($argv[6] ?? 0);
        $svc        = new \App\Services\Growth\LeaseService($db);

        $r = $svc->quote([
            'asset_id'         => $assetId,
            'provider_id'      => $providerId,
            'mode'             => 'branded',
            'term_months'      => 3,
            'amount_cents'     => 10000,
            'starts_at'        => gmdate('Y-m-d H:i:s', time() + 86400),
            'timezone'         => 'UTC',
            'lead_inclusion'   => 'included',
            'legal_version_id' => $versionId,
            'staff_id'         => $staffId,
        ]);
        echo $r['error'] === null
            ? 'LEASE_QUOTED ' . (int) $r['lease']['id'] . "\n"
            : 'REFUSED ' . $r['error'] . "\n";
        exit(0);
    }

    echo "ERROR unknown mode {$mode}\n";
    exit(1);
} catch (\Throwable $e) {
    echo 'ERROR ' . str_replace("\n", ' ', $e->getMessage()) . "\n";
    exit(1);
}
