<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

/**
 * Growth webhook event dispatcher over the existing stripe_events inbox,
 * using the additive growth_processing_state columns (docs/growth/SCHEMA.md
 * section 4).
 *
 * Contract semantics:
 * - Legacy events keep their existing claim/rollback handling untouched
 *   (growth_processing_state stays 'legacy'); growth events are NEVER
 *   routed to legacy handling.
 * - Growth routing claims each verified event exactly once via an atomic
 *   state transition; concurrent workers cannot double-claim.
 * - Crash recovery: a worker that dies mid-processing leaves the event in
 *   'processing' with an expired lock; recoverStale() returns it to 'retry'
 *   so reconciliation re-fetches the authoritative Stripe object and
 *   re-executes idempotently from the immutable order/ledger/outbox state.
 * - An event is only marked done AFTER the durable paid-state/fulfillment
 *   commit lands — never earlier.
 */
class WebhookDispatcher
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
     * Classify an incoming verified webhook event. Growth order events carry
     * an opaque order reference in their metadata; everything else is legacy.
     * Pure function — no storage, no side effects.
     *
     * @param array|null $metadata Stripe object metadata (already decoded)
     * @return array{kind:string,order_ref:?string}
     */
    public static function classify(?array $metadata): array
    {
        $ref = $metadata['growth_order'] ?? $metadata['kfd_growth_order'] ?? null;
        if (is_string($ref) && preg_match('/^[a-zA-Z0-9]{16,64}$/', $ref)) {
            return ['kind' => 'growth', 'order_ref' => $ref];
        }
        return ['kind' => 'legacy', 'order_ref' => null];
    }

    /**
     * Mark a verified inbox event as growth-routed. Transitions the row from
     * 'legacy' to 'received' atomically — the only valid path out of legacy
     * state, and only when it hasn't been claimed by either system.
     * Returns true when THIS call performed the routing (exactly-once).
     */
    public function routeGrowthEvent(int $eventRowId, string $stripeObjectId, ?int $growthOrderId): bool
    {
        $this->db->table('stripe_events')
            ->set('growth_processing_state', 'received')
            ->set('growth_object_id', substr($stripeObjectId, 0, 255))
            ->set('growth_order_id', $growthOrderId)
            ->set('growth_next_attempt_at', gmdate('Y-m-d H:i:s'))
            ->where('id', $eventRowId)
            ->where('growth_processing_state', 'legacy')
            ->update();

        return $this->db->affectedRows() === 1;
    }

    /**
     * Atomically claim up to $limit due growth events for processing.
     * Single-statement UPDATE: the row lock serializes concurrent workers;
     * the loser matches zero rows.
     *
     * @return array<int,array{event:array,token:string}>
     */
    public function claim(int $limit = 5): array
    {
        $claimed = [];
        $now     = gmdate('Y-m-d H:i:s');
        $leaseTo = gmdate('Y-m-d H:i:s', time() + $this->leaseSeconds);

        for ($i = 0; $i < $limit; $i++) {
            $token = bin2hex(random_bytes(32));

            $this->db->query(
                "UPDATE stripe_events
                 SET growth_processing_state='processing', growth_lock_token=?, growth_locked_until=?,
                     growth_attempts=growth_attempts+1
                 WHERE id = (
                     SELECT id FROM (
                         SELECT id FROM stripe_events
                         WHERE growth_processing_state IN ('received','retry')
                           AND (growth_next_attempt_at IS NULL OR growth_next_attempt_at <= ?)
                         ORDER BY id ASC LIMIT 1
                     ) AS pick
                 )",
                [$token, $leaseTo, $now]
            );

            if ($this->db->affectedRows() === 0) {
                break;
            }

            $event = $this->db->table('stripe_events')->where('growth_lock_token', $token)->get()->getRowArray();
            if ($event) {
                $claimed[] = ['event' => $event, 'token' => $token];
            }
        }

        return $claimed;
    }

    /**
     * Mark a claimed event done. Contract: only after the durable
     * paid-state/fulfillment commit has landed. Token match mandatory.
     */
    public function complete(int $eventRowId, string $lockToken): bool
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('stripe_events')
            ->set('growth_processing_state', 'done')
            ->set('growth_processed_at', $now)
            ->set('growth_lock_token', null)
            ->set('growth_locked_until', null)
            ->set('growth_error_code', null)
            ->where('id', $eventRowId)
            ->where('growth_lock_token', $lockToken)
            ->where('growth_processing_state', 'processing')
            ->update();

        return $this->db->affectedRows() === 1;
    }

    /**
     * Record a processing failure: retry with backoff + jitter on
     * growth_next_attempt_at, or dead after max attempts.
     * Returns 'retry' | 'dead' | 'lost'.
     */
    public function fail(int $eventRowId, string $lockToken, string $errorCode): string
    {
        $event = $this->db->table('stripe_events')
            ->where('id', $eventRowId)
            ->where('growth_lock_token', $lockToken)
            ->get()->getRowArray();

        if (! $event) {
            return 'lost';
        }

        $now      = gmdate('Y-m-d H:i:s');
        $attempts = (int) $event['growth_attempts'];

        if ($attempts >= $this->maxAttempts) {
            $this->db->table('stripe_events')
                ->set('growth_processing_state', 'dead')
                ->set('growth_error_code', substr($errorCode, 0, 100))
                ->set('growth_lock_token', null)
                ->set('growth_locked_until', null)
                ->where('id', $eventRowId)
                ->update();
            return 'dead';
        }

        $backoffSeconds = (2 ** $attempts) * 30 + random_int(0, 29);
        $this->db->table('stripe_events')
            ->set('growth_processing_state', 'retry')
            ->set('growth_next_attempt_at', gmdate('Y-m-d H:i:s', time() + $backoffSeconds))
            ->set('growth_error_code', substr($errorCode, 0, 100))
            ->set('growth_lock_token', null)
            ->set('growth_locked_until', null)
            ->where('id', $eventRowId)
            ->update();

        return 'retry';
    }

    /**
     * Crash recovery: events stuck in 'processing' past their lock expiry
     * return to 'retry' for re-execution. The handler MUST be idempotent —
     * reconciliation re-fetches authoritative Stripe state and re-derives
     * the correct outcome from the immutable order, ledger and outbox rows.
     * Returns count recovered.
     */
    public function recoverStale(): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('stripe_events')
            ->set('growth_processing_state', 'retry')
            ->set('growth_next_attempt_at', $now)
            ->set('growth_lock_token', null)
            ->set('growth_locked_until', null)
            ->where('growth_processing_state', 'processing')
            ->where('growth_locked_until <', $now)
            ->update();

        return $this->db->affectedRows();
    }

    /** Count growth events by processing state — reconciliation surface. */
    public function counts(): array
    {
        $rows = $this->db->table('stripe_events')
            ->select('growth_processing_state, COUNT(*) AS n')
            ->groupBy('growth_processing_state')
            ->get()->getResultArray();

        $out = ['legacy' => 0, 'received' => 0, 'processing' => 0, 'done' => 0, 'retry' => 0, 'dead' => 0];
        foreach ($rows as $row) {
            $state = $row['growth_processing_state'];
            if (isset($out[$state])) {
                $out[$state] = (int) $row['n'];
            }
        }
        return $out;
    }
}
