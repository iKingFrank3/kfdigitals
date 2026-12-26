<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

/**
 * Durable job queue over `growth_jobs` per docs/growth/SCHEMA.md section 7.
 *
 * Semantics per contract:
 * - Idempotent enqueue: idempotency_key unique per logical job; duplicates
 *   return null instead of creating a second job.
 * - Atomic claim: single UPDATE ... WHERE with a unique lock token is the
 *   claim transaction — two workers cannot both win the same row because
 *   InnoDB serializes the row lock, and the loser matches zero rows.
 * - Bounded leases: locked_until expiry + recoverStale() requeue crashed work.
 * - Retries: exponential backoff with jitter; exhausted attempts go dead.
 * - No PII in payloads — callers pass opaque IDs only.
 */
class JobQueue
{
    private BaseConnection $db;

    /** Lease duration in seconds for a claimed job. */
    private int $leaseSeconds;

    public function __construct(?BaseConnection $db = null, int $leaseSeconds = 300)
    {
        $this->db           = $db ?? Database::connect();
        $this->leaseSeconds = $leaseSeconds;
    }

    /**
     * Enqueue a job idempotently. Returns the new job ID, or null when the
     * idempotency key already exists (the logical job is already durable).
     */
    public function enqueue(
        string $type,
        array $payload,
        string $idempotencyKey,
        ?string $availableAt = null,
        int $priority = 0,
        int $maxAttempts = 5
    ): ?int {
        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'idempotency_key' => hash('sha256', $idempotencyKey),
            'job_type'        => $type,
            'payload'         => json_encode($payload, JSON_UNESCAPED_SLASHES),
            'status'          => 'queued',
            'priority'        => $priority,
            'attempts'        => 0,
            'max_attempts'    => $maxAttempts,
            'available_at'    => $availableAt ?? $now,
            'created_at'      => $now,
            'updated_at'      => $now,
        ];

        try {
            $this->db->table('growth_jobs')->insert($row);
        } catch (\Throwable $e) {
            // Duplicate idempotency key → the job already exists durably.
            if ($this->isDuplicateKey($e)) {
                return null;
            }
            throw $e;
        }

        return (int) $this->db->insertID();
    }

    /**
     * Claim up to $limit due jobs for a worker. Each row is atomically
     * transitioned to running with a fresh lock token before being read,
     * so concurrent workers cannot claim the same job.
     *
     * @return array<int,array{job:array,token:string}>
     */
    public function claim(string $workerId, int $limit = 1, array $types = []): array
    {
        $claimed = [];
        $now     = gmdate('Y-m-d H:i:s');
        $leaseTo = gmdate('Y-m-d H:i:s', time() + $this->leaseSeconds);

        for ($i = 0; $i < $limit; $i++) {
            $token = bin2hex(random_bytes(32));

            // Claim the highest-priority, oldest due job. The single-statement
            // UPDATE with derived-table pick is the atomic claim transaction:
            // InnoDB serializes the row lock, so two workers cannot both win
            // the same row and the loser simply matches zero rows.
            $sql = "UPDATE growth_jobs
                    SET status='running', locked_by=?, lock_token=?, locked_until=?,
                        attempts=attempts+1, updated_at=?
                    WHERE id = (
                        SELECT id FROM (
                            SELECT id FROM growth_jobs
                            WHERE status='queued' AND available_at <= ?"
                        . ($types !== [] ? ' AND job_type IN (' . implode(',', array_fill(0, count($types), '?')) . ')' : '')
                        . " ORDER BY priority DESC, id ASC LIMIT 1
                        ) AS pick
                    )";
            $binds = array_merge([$workerId, $token, $leaseTo, $now, $now], $types);
            $this->db->query($sql, $binds);

            if ($this->db->affectedRows() === 0) {
                break; // nothing due
            }

            $job = $this->db->table('growth_jobs')->where('lock_token', $token)->get()->getRowArray();
            if ($job) {
                $job['payload'] = json_decode((string) $job['payload'], true) ?: [];
                $claimed[]      = ['job' => $job, 'token' => $token];
            }
        }

        return $claimed;
    }

    /**
     * Mark a claimed job done. Token match is mandatory — a worker that lost
     * its lease (stale, recovered by another worker) must not complete it.
     */
    public function complete(int $jobId, string $lockToken): bool
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('growth_jobs')
            ->set('status', 'done')
            ->set('completed_at', $now)
            ->set('updated_at', $now)
            ->set('lock_token', null)
            ->set('locked_until', null)
            ->where('id', $jobId)
            ->where('lock_token', $lockToken)
            ->where('status', 'running')
            ->update();

        return $this->db->affectedRows() === 1;
    }

    /**
     * Record a failure: retry with exponential backoff + jitter, or dead
     * when attempts are exhausted. Backoff base: 2^attempts minutes.
     */
    public function fail(int $jobId, string $lockToken, string $errorCode): string
    {
        $job = $this->db->table('growth_jobs')
            ->where('id', $jobId)
            ->where('lock_token', $lockToken)
            ->get()->getRowArray();

        if (! $job) {
            return 'lost'; // token mismatch — lease lost, another worker owns it
        }

        $now      = gmdate('Y-m-d H:i:s');
        $attempts = (int) $job['attempts'];

        if ($attempts >= (int) $job['max_attempts']) {
            $this->db->table('growth_jobs')
                ->set('status', 'dead')
                ->set('last_error_code', substr($errorCode, 0, 100))
                ->set('lock_token', null)
                ->set('locked_until', null)
                ->set('updated_at', $now)
                ->where('id', $jobId)
                ->update();
            return 'dead';
        }

        $backoffSeconds = (2 ** $attempts) * 60 + random_int(0, 59);
        $this->db->table('growth_jobs')
            ->set('status', 'queued')
            ->set('available_at', gmdate('Y-m-d H:i:s', time() + $backoffSeconds))
            ->set('last_error_code', substr($errorCode, 0, 100))
            ->set('lock_token', null)
            ->set('locked_until', null)
            ->set('updated_at', $now)
            ->where('id', $jobId)
            ->update();

        return 'retry';
    }

    /**
     * Requeue jobs whose lease expired while still marked running
     * (worker crashed mid-processing). Returns number recovered.
     */
    public function recoverStale(): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('growth_jobs')
            ->set('status', 'queued')
            ->set('lock_token', null)
            ->set('locked_until', null)
            ->set('locked_by', null)
            ->set('updated_at', $now)
            ->where('status', 'running')
            ->where('locked_until <', $now)
            ->update();

        return $this->db->affectedRows();
    }

    /** Count jobs by status — readiness/monitoring surface. */
    public function counts(): array
    {
        $rows = $this->db->table('growth_jobs')
            ->select('status, COUNT(*) AS n')
            ->groupBy('status')
            ->get()->getResultArray();

        $out = ['queued' => 0, 'running' => 0, 'retry' => 0, 'done' => 0, 'dead' => 0, 'cancelled' => 0];
        foreach ($rows as $row) {
            $out[$row['status']] = (int) $row['n'];
        }
        return $out;
    }

    private function isDuplicateKey(\Throwable $e): bool
    {
        return str_contains($e->getMessage(), 'Duplicate entry')
            || str_contains($e->getMessage(), '1062');
    }
}
