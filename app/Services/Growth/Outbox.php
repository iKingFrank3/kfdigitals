<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

/**
 * Transactional outbox over `growth_outbox` per docs/growth/SCHEMA.md section 7.
 *
 * Contract semantics:
 * - Writers emit events in the SAME database transaction as their domain
 *   state change — the event cannot be lost between commit and dispatch.
 * - Payloads carry opaque IDs only, never consumer/customer PII.
 * - Dispatch claims rows with lock tokens, retries with backoff, and marks
 *   dead after exhaustion. Deduplication is via the unique event_key.
 */
class Outbox
{
    private BaseConnection $db;
    private int $leaseSeconds;
    private int $maxAttempts;

    public function __construct(?BaseConnection $db = null, int $leaseSeconds = 120, int $maxAttempts = 8)
    {
        $this->db           = $db ?? Database::connect();
        $this->leaseSeconds = $leaseSeconds;
        $this->maxAttempts  = $maxAttempts;
    }

    /**
     * Emit an outbox event. MUST be called inside the caller's transaction
     * alongside the domain write. Returns the event ID, or null when the
     * event key already exists (dedupe — the event is already durable).
     *
     * $payload must contain opaque IDs only — no PII, no raw webhook bodies.
     */
    public function emit(string $eventType, string $aggregateType, int $aggregateId, array $payload, string $eventKey): ?int
    {
        $now = gmdate('Y-m-d H:i:s');
        try {
            $this->db->table('growth_outbox')->insert([
                'event_key'       => hash('sha256', $eventKey),
                'event_type'      => $eventType,
                'aggregate_type'  => $aggregateType,
                'aggregate_id'    => $aggregateId,
                'payload'         => json_encode($payload, JSON_UNESCAPED_SLASHES),
                'status'          => 'pending',
                'attempts'        => 0,
                'next_attempt_at' => $now,
                'created_at'      => $now,
            ]);
        } catch (\Throwable $e) {
            if (str_contains($e->getMessage(), 'Duplicate entry') || str_contains($e->getMessage(), '1062')) {
                return null;
            }
            throw $e;
        }

        return (int) $this->db->insertID();
    }

    /**
     * Atomically claim up to $limit due events for dispatch.
     *
     * @return array<int,array{event:array,token:string}>
     */
    public function claim(int $limit = 10): array
    {
        $claimed = [];
        $now     = gmdate('Y-m-d H:i:s');
        $leaseTo = gmdate('Y-m-d H:i:s', time() + $this->leaseSeconds);

        for ($i = 0; $i < $limit; $i++) {
            $token = bin2hex(random_bytes(32));

            $this->db->query(
                "UPDATE growth_outbox
                 SET status='sending', lock_token=?, locked_until=?, attempts=attempts+1
                 WHERE id = (
                     SELECT id FROM (
                         SELECT id FROM growth_outbox
                         WHERE status IN ('pending','retry') AND next_attempt_at <= ?
                         ORDER BY id ASC LIMIT 1
                     ) AS pick
                 )",
                [$token, $leaseTo, $now]
            );

            if ($this->db->affectedRows() === 0) {
                break;
            }

            $event = $this->db->table('growth_outbox')->where('lock_token', $token)->get()->getRowArray();
            if ($event) {
                $event['payload'] = json_decode((string) $event['payload'], true) ?: [];
                $claimed[]        = ['event' => $event, 'token' => $token];
            }
        }

        return $claimed;
    }

    /** Mark a claimed event sent. Token match mandatory. */
    public function sent(int $eventId, string $lockToken): bool
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('growth_outbox')
            ->set('status', 'sent')
            ->set('sent_at', $now)
            ->set('lock_token', null)
            ->set('locked_until', null)
            ->where('id', $eventId)
            ->where('lock_token', $lockToken)
            ->where('status', 'sending')
            ->update();

        return $this->db->affectedRows() === 1;
    }

    /**
     * Record a dispatch failure: retry with backoff + jitter, dead after
     * max attempts. Returns 'retry' | 'dead' | 'lost'.
     */
    public function failed(int $eventId, string $lockToken, string $errorCode): string
    {
        $event = $this->db->table('growth_outbox')
            ->where('id', $eventId)
            ->where('lock_token', $lockToken)
            ->get()->getRowArray();

        if (! $event) {
            return 'lost';
        }

        $now      = gmdate('Y-m-d H:i:s');
        $attempts = (int) $event['attempts'];

        if ($attempts >= $this->maxAttempts) {
            $this->db->table('growth_outbox')
                ->set('status', 'dead')
                ->set('last_error_code', substr($errorCode, 0, 100))
                ->set('lock_token', null)
                ->set('locked_until', null)
                ->where('id', $eventId)
                ->update();
            return 'dead';
        }

        $backoffSeconds = (2 ** $attempts) * 30 + random_int(0, 29);
        $this->db->table('growth_outbox')
            ->set('status', 'retry')
            ->set('next_attempt_at', gmdate('Y-m-d H:i:s', time() + $backoffSeconds))
            ->set('last_error_code', substr($errorCode, 0, 100))
            ->set('lock_token', null)
            ->set('locked_until', null)
            ->where('id', $eventId)
            ->update();

        return 'retry';
    }

    /**
     * Recover events stuck in 'sending' past their lease (dispatcher crashed
     * after claim). Returns count recovered.
     */
    public function recoverStale(): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('growth_outbox')
            ->set('status', 'retry')
            ->set('lock_token', null)
            ->set('locked_until', null)
            ->where('status', 'sending')
            ->where('locked_until <', $now)
            ->update();

        return $this->db->affectedRows();
    }

    /** Count events by status — readiness/monitoring surface. */
    public function counts(): array
    {
        $rows = $this->db->table('growth_outbox')
            ->select('status, COUNT(*) AS n')
            ->groupBy('status')
            ->get()->getResultArray();

        $out = ['pending' => 0, 'sending' => 0, 'sent' => 0, 'retry' => 0, 'dead' => 0];
        foreach ($rows as $row) {
            $out[$row['status']] = (int) $row['n'];
        }
        return $out;
    }
}
