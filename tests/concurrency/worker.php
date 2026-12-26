<?php

/**
 * Concurrency-test worker process. NOT part of the application — spawned in
 * parallel by GrowthConcurrencyTest to exercise real InnoDB row-locking
 * races against the dev MariaDB. Each process holds its own independent
 * database connection, so competing claims are genuine multi-connection
 * races, not simulations.
 *
 * Usage:
 *   php tests/concurrency/worker.php claim   <startTs> <workerId> <maxJobs>
 *   php tests/concurrency/worker.php reserve <startTs> <integration> <estimateMicros> <attempts>
 *   php tests/concurrency/worker.php enqueue <startTs> <idempotencyKey>
 *
 * Output lines (parsed by the orchestrating test):
 *   CLAIMED <jobId>        — this worker won that job
 *   RESERVED <usageId>     — reservation granted
 *   ENQUEUED <id|dup>      — insert result for the shared idempotency key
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

    echo "ERROR unknown mode {$mode}\n";
    exit(1);
} catch (\Throwable $e) {
    echo 'ERROR ' . str_replace("\n", ' ', $e->getMessage()) . "\n";
    exit(1);
}
