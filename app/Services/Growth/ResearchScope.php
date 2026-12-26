<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Researcher scoping (P2.6) — assignment-based access control for market
 * research, per the contract: "Staff assignments scoped by market/asset/
 * prospect/production; admin can approve, capability revocation immediate.
 * Ownership checks for all objects."
 *
 * Model:
 *  - admins act on everything (unchanged)
 *  - researchers (markets.research VAs) may WRITE only on markets assigned
 *    to them in market_staff_assignments; read access stays broad so the
 *    inventory is searchable (the capability filter gates access overall)
 *  - assignment management is an admin act, audited, idempotent
 *  - revocation is immediate: checks read the table fresh, no caching
 *  - unassignment never deletes history — it's a join row only
 */
class ResearchScope
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    /** May this staff member perform research WRITE actions on this market? */
    public function canWork(int $marketId, int $staffId, bool $isAdmin): bool
    {
        if ($isAdmin) {
            return true;
        }
        return $this->isAssigned($marketId, $staffId);
    }

    public function isAssigned(int $marketId, int $staffId): bool
    {
        if (! $this->db->tableExists('market_staff_assignments')) {
            return false;
        }
        return $this->db->table('market_staff_assignments')
            ->where('market_id', $marketId)->where('user_id', $staffId)
            ->countAllResults() > 0;
    }

    /** Idempotent assignment — re-assigning converges, never duplicates. */
    public function assign(int $marketId, int $staffId, int $assignedBy): bool
    {
        if ($this->isAssigned($marketId, $staffId)) {
            return true; // already assigned — convergence, not an error
        }
        try {
            $this->db->table('market_staff_assignments')->insert([
                'market_id'   => $marketId,
                'user_id'     => $staffId,
                'assigned_by' => $assignedBy,
                'assigned_at' => gmdate('Y-m-d H:i:s'),
            ]);
            return true;
        } catch (\Throwable) {
            return false; // FK violation — nonexistent market or user
        }
    }

    /** Idempotent unassignment. */
    public function unassign(int $marketId, int $staffId): bool
    {
        $this->db->table('market_staff_assignments')
            ->where('market_id', $marketId)->where('user_id', $staffId)->delete();
        return true;
    }

    /** Market ids a researcher is scoped to — used for list badging/filters. */
    public function assignedMarketIds(int $staffId): array
    {
        if (! $this->db->tableExists('market_staff_assignments')) {
            return [];
        }
        return array_map('intval', array_column(
            $this->db->table('market_staff_assignments')->select('market_id')
                ->where('user_id', $staffId)->get()->getResultArray(),
            'market_id'
        ));
    }

    /** Staff assigned to a market, with usernames for display. */
    public function assigneesForMarket(int $marketId): array
    {
        if (! $this->db->tableExists('market_staff_assignments')) {
            return [];
        }
        return $this->db->table('market_staff_assignments a')
            ->select('a.user_id, a.assigned_at, u.username')
            ->join('users u', 'u.id = a.user_id', 'left')
            ->where('a.market_id', $marketId)
            ->get()->getResultArray();
    }
}
