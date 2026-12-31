<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Growth work queue (T1.4) — the operational surface where validation,
 * verification and follow-up work lands for staff.
 *
 * Contract constraints baked in:
 *  - idempotent creation: an open/active item for the same (type, entity)
 *    converges instead of duplicating — the same work is never queued twice
 *  - atomic claim: exactly one worker wins even under races (status-guarded
 *    update verified by affectedRows)
 *  - ownership enforcement: non-privileged callers can only move items they
 *    hold; anyone may claim unassigned open work
 *  - status machine is validated — done/cancelled are terminal
 *  - SLA visibility: overdue items sort first; sla breaches are data, never
 *    silent
 */
class WorkQueue
{
    public const TYPES = [
        'market_validation', 'evidence_verification', 'sourcing_followup',
        'provider_recruitment', 'lead_matching', 'highticket_sales',
        'rental_management', 'renewal', 'seo_recommendation',
        'cro_recommendation', 'copy_sale', 'site_build',
    ];

    /** status => allowed next states */
    private const TRANSITIONS = [
        'open'        => ['claimed', 'cancelled'],
        'claimed'     => ['in_progress', 'open', 'cancelled'],
        'in_progress' => ['blocked', 'done', 'cancelled'],
        'blocked'     => ['in_progress', 'cancelled'],
        'done'        => [],
        'cancelled'   => [],
    ];

    private const ACTIVE = ['open', 'claimed', 'in_progress', 'blocked'];

    public function __construct(private readonly BaseConnection $db)
    {
    }

    /**
     * Create a work item, converging on any active item already covering
     * the same (type, entity). Returns ['id'=>…, 'created'=>bool].
     */
    public function create(
        string $type,
        string $entityType,
        int $entityId,
        ?int $marketId = null,
        array $payload = [],
        int $priority = 0,
        ?string $slaDueAt = null,
        ?int $assignedBy = null,
        ?int $assignedTo = null
    ): ?array {
        if (! in_array($type, self::TYPES, true) || $entityType === '' || $entityId < 1) {
            return null;
        }

        $existing = $this->db->table('growth_work_items')
            ->where('type', $type)->where('entity_type', $entityType)->where('entity_id', $entityId)
            ->whereIn('status', self::ACTIVE)
            ->get()->getRowArray();
        if ($existing) {
            return ['id' => (int) $existing['id'], 'created' => false];
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('growth_work_items')->insert([
            'type'           => $type,
            'entity_type'    => mb_substr($entityType, 0, 60),
            'entity_id'      => $entityId,
            'market_id'      => $marketId,
            'priority_score' => $priority,
            'sla_due_at'     => $slaDueAt,
            'status'         => 'open',
            'assigned_to'    => $assignedTo,
            'assigned_by'    => $assignedBy,
            'payload_json'   => json_encode($payload),
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $id = (int) $this->db->insertID();
        return $id > 0 ? ['id' => $id, 'created' => true] : null;
    }

    /** Convenience: a market entering review needs validation work. */
    public function createForMarketReview(int $marketId, ?int $actorId): array
    {
        return $this->create(
            'market_validation',
            'market',
            $marketId,
            $marketId,
            ['reason' => 'Market sent to review — validate evidence before decision'],
            50,
            gmdate('Y-m-d H:i:s', time() + 3 * 86400),
            $actorId
        ) ?? ['id' => 0, 'created' => false];
    }

    public function find(int $id): ?array
    {
        return $this->db->table('growth_work_items')->where('id', $id)->get()->getRowArray() ?: null;
    }

    /**
     * Atomic claim — exactly one worker wins. The claimant may claim work
     * that is open AND (unassigned or pre-assigned to them).
     */
    public function claim(int $id, int $staffId): bool
    {
        $this->db->table('growth_work_items')
            ->where('id', $id)->where('status', 'open')
            ->groupStart()->where('assigned_to', null)->orWhere('assigned_to', $staffId)->groupEnd()
            ->update(['status' => 'claimed', 'assigned_to' => $staffId, 'updated_at' => gmdate('Y-m-d H:i:s')]);
        return $this->db->affectedRows() === 1;
    }

    /**
     * Ownership-checked transition. Non-privileged staff may only move
     * items assigned to themselves; $privileged (admin) bypasses ownership
     * but never the status machine.
     */
    public function transition(int $id, string $to, int $staffId, bool $privileged, ?string $note = null, array $resolution = []): bool
    {
        $row = $this->find($id);
        if (! $row || ! in_array($to, self::TRANSITIONS[$row['status']] ?? [], true)) {
            return false;
        }
        if (! $privileged && (int) ($row['assigned_to'] ?? 0) !== $staffId) {
            return false;
        }

        $patch = ['status' => $to, 'updated_at' => gmdate('Y-m-d H:i:s')];
        if ($to === 'done') {
            // Merge — never overwrite: block/cancel events already recorded
            // are part of the audit trail and survive completion.
            $existing = json_decode((string) ($row['resolution_json'] ?? ''), true) ?: [];
            $patch['resolution_json'] = json_encode($existing + $resolution + [
                'note'        => $note,
                'resolved_by' => $staffId,
                'resolved_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } elseif ($note !== null && $note !== '') {
            // blocked / cancelled reasons are data — never silent.
            $existing = json_decode((string) ($row['resolution_json'] ?? ''), true) ?: [];
            $existing['events'][] = ['at' => gmdate('Y-m-d H:i:s'), 'by' => $staffId, 'to' => $to, 'note' => mb_substr($note, 0, 500)];
            $patch['resolution_json'] = json_encode($existing);
        }
        if ($to === 'open') {
            $patch['assigned_to'] = null; // released back to the pool
        }

        $this->db->table('growth_work_items')
            ->where('id', $id)->where('status', $row['status'])
            ->update($patch);
        return $this->db->affectedRows() === 1;
    }

    /**
     * Queue listing. Overdue-SLA items always surface first, then priority,
     * then age. Filters: status, type, mine (staffId), unassigned, market_id.
     */
    public function listItems(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $b = $this->filtered($filters);
        // Selected alias rather than a raw orderBy expression — the builder
        // can order reliably on it, and the UI gets the flag for free.
        // UTC_TIMESTAMP: all app-written timestamps are UTC (gmdate) — comparing
        // against server-local NOW() would skew SLA detection by the tz offset.
        return $b->select('growth_work_items.*, (sla_due_at IS NOT NULL AND sla_due_at < UTC_TIMESTAMP()) AS overdue', false)
            ->orderBy('overdue', 'DESC')
            ->orderBy('priority_score', 'DESC')
            ->orderBy('id', 'ASC')
            ->limit($limit, $offset)
            ->get()->getResultArray();
    }

    public function count(array $filters = []): int
    {
        return (int) $this->filtered($filters)->countAllResults();
    }

    private function filtered(array $filters)
    {
        $b = $this->db->table('growth_work_items');
        if (! empty($filters['status']) && in_array($filters['status'], array_keys(self::TRANSITIONS), true)) {
            $b->where('status', $filters['status']);
        } elseif (empty($filters['include_done'])) {
            $b->whereIn('status', self::ACTIVE); // default view: the live queue
        }
        if (! empty($filters['type']) && in_array($filters['type'], self::TYPES, true)) {
            $b->where('type', $filters['type']);
        }
        if (! empty($filters['mine'])) {
            $b->where('assigned_to', (int) $filters['mine']);
        }
        if (! empty($filters['unassigned'])) {
            $b->where('assigned_to', null);
        }
        if (! empty($filters['market_id'])) {
            $b->where('market_id', (int) $filters['market_id']);
        }
        return $b;
    }
}
