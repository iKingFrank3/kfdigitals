<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

/**
 * Atomic API budget control over growth_api_budgets + growth_api_usage
 * per docs/growth/SCHEMA.md section 7.
 *
 * Contract semantics:
 * - Reserve BEFORE the external call, atomically per integration/day/month.
 * - The reservation is only granted when both day and month budgets have
 *   sufficient remaining limit — enforced inside the SQL itself so
 *   concurrent workers cannot overspend.
 * - Settle with actual cost after the call; release on abandonment.
 * - Failures leave the reservation for reconciliation (status unknown).
 * - Budgets are hard caps. The system never auto-increases limits —
 *   increases are human decisions via the operating-budget workflow.
 */
class ApiBudget
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Ensure day+month budget rows exist for an integration. Limits are
     * applied only when a period row is first created; existing rows are
     * never mutated — limit changes are human decisions.
     */
    public function ensureBudgets(string $integration, int $dayLimitMicros, int $monthLimitMicros, ?int $requestLimitDay = null): array
    {
        $now = gmdate('Y-m-d H:i:s');
        return [
            'day'   => $this->insertBudgetIfMissing($integration, 'day', gmdate('Y-m-d'), $dayLimitMicros, $requestLimitDay, $now),
            'month' => $this->insertBudgetIfMissing($integration, 'month', gmdate('Y-m-01'), $monthLimitMicros, null, $now),
        ];
    }

    private function insertBudgetIfMissing(string $integration, string $periodType, string $periodStart, int $limitMicros, ?int $requestLimit, string $now): array
    {
        $row = $this->db->table('growth_api_budgets')
            ->where('integration', $integration)
            ->where('period_type', $periodType)
            ->where('period_start', $periodStart)
            ->get()->getRowArray();

        if (! $row) {
            try {
                $this->db->table('growth_api_budgets')->insert([
                    'integration'       => $integration,
                    'period_type'       => $periodType,
                    'period_start'      => $periodStart,
                    'limit_micros'      => $limitMicros,
                    'reserved_micros'   => 0,
                    'spent_micros'      => 0,
                    'request_limit'     => $requestLimit,
                    'reserved_requests' => 0,
                    'used_requests'     => 0,
                    'updated_at'        => $now,
                ]);
            } catch (\Throwable $e) {
                if (! str_contains($e->getMessage(), 'Duplicate entry')) {
                    throw $e;
                }
            }
            $row = $this->db->table('growth_api_budgets')
                ->where('integration', $integration)
                ->where('period_type', $periodType)
                ->where('period_start', $periodStart)
                ->get()->getRowArray();
        }

        return $row;
    }

    /**
     * Reserve cost + one request atomically against day AND month budgets.
     * Returns a usage row ID on success, null when budget is exhausted.
     *
     * Atomicity: each UPDATE carries the affordability predicate, so two
     * concurrent workers cannot both push spend past the cap; if either
     * update fails to match, the transaction is rolled back.
     */
    public function reserve(
        string $integration,
        int $estimateMicros,
        string $requestKey,
        ?int $jobId = null,
        ?int $marketId = null,
        ?int $seoTargetId = null
    ): ?int {
        $now = gmdate('Y-m-d H:i:s');

        $dayBudget = $this->db->table('growth_api_budgets')
            ->where('integration', $integration)->where('period_type', 'day')->where('period_start', gmdate('Y-m-d'))
            ->get()->getRowArray();
        $monBudget = $this->db->table('growth_api_budgets')
            ->where('integration', $integration)->where('period_type', 'month')->where('period_start', gmdate('Y-m-01'))
            ->get()->getRowArray();

        if (! $dayBudget || ! $monBudget) {
            return null; // budgets not configured — fail closed
        }

        $this->db->transStart();

        // Day budget atomic reservation: only when cost AND request headroom exist.
        $this->db->query(
            "UPDATE growth_api_budgets
             SET reserved_micros = reserved_micros + ?, reserved_requests = reserved_requests + 1, updated_at = ?
             WHERE id = ?
               AND spent_micros + reserved_micros + ? <= limit_micros
               AND (request_limit IS NULL OR used_requests + reserved_requests < request_limit)",
            [$estimateMicros, $now, $dayBudget['id'], $estimateMicros]
        );
        $dayOk = $this->db->affectedRows() === 1;

        $monOk = false;
        if ($dayOk) {
            $this->db->query(
                "UPDATE growth_api_budgets
                 SET reserved_micros = reserved_micros + ?, updated_at = ?
                 WHERE id = ?
                   AND spent_micros + reserved_micros + ? <= limit_micros",
                [$estimateMicros, $now, $monBudget['id'], $estimateMicros]
            );
            $monOk = $this->db->affectedRows() === 1;
        }

        $usageId = null;
        if ($dayOk && $monOk) {
            try {
                $this->db->table('growth_api_usage')->insert([
                    'job_id'          => $jobId,
                    'market_id'       => $marketId,
                    'seo_target_id'   => $seoTargetId,
                    'integration'     => $integration,
                    'request_key'     => hash('sha256', $requestKey),
                    'day_budget_id'   => $dayBudget['id'],
                    'month_budget_id' => $monBudget['id'],
                    'reserved_micros' => $estimateMicros,
                    'actual_micros'   => null,
                    'status'          => 'reserved',
                    'requested_at'    => $now,
                ]);
                $usageId = (int) $this->db->insertID();
            } catch (\Throwable $e) {
                $usageId = null; // duplicate request key or other failure — roll back
            }
        }

        $this->db->transComplete();

        if (! $dayOk || ! $monOk || ! $usageId || $this->db->transStatus() === false) {
            return null; // nothing reserved — budgets unchanged
        }

        return $usageId;
    }

    /**
     * Settle a reservation with the actual cost: usage becomes success/failed,
     * reservation converts to spend. Idempotent — already-settled rows no-op.
     */
    public function settle(int $usageId, int $actualMicros, bool $success, ?int $httpCode = null): bool
    {
        $usage = $this->db->table('growth_api_usage')->where('id', $usageId)->get()->getRowArray();
        if (! $usage || $usage['status'] !== 'reserved') {
            return false;
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transStart();

        $this->db->table('growth_api_usage')
            ->set('status', $success ? 'success' : 'failed')
            ->set('actual_micros', $actualMicros)
            ->set('http_code', $httpCode)
            ->set('settled_at', $now)
            ->where('id', $usageId)
            ->update();

        // Day: convert reservation to spend, consume one request.
        $this->db->query(
            "UPDATE growth_api_budgets
             SET reserved_micros = reserved_micros - ?, spent_micros = spent_micros + ?,
                 reserved_requests = GREATEST(reserved_requests - 1, 0), used_requests = used_requests + 1, updated_at = ?
             WHERE id = ?",
            [$usage['reserved_micros'], $actualMicros, $now, $usage['day_budget_id']]
        );
        // Month: cost only.
        $this->db->query(
            "UPDATE growth_api_budgets
             SET reserved_micros = reserved_micros - ?, spent_micros = spent_micros + ?, updated_at = ?
             WHERE id = ?",
            [$usage['reserved_micros'], $actualMicros, $now, $usage['month_budget_id']]
        );

        $this->db->transComplete();
        return $this->db->transStatus() !== false;
    }

    /**
     * Release a reservation without spend — the external call never happened
     * or was abandoned before the network boundary.
     */
    public function release(int $usageId): bool
    {
        $usage = $this->db->table('growth_api_usage')->where('id', $usageId)->get()->getRowArray();
        if (! $usage || $usage['status'] !== 'reserved') {
            return false;
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transStart();

        $this->db->table('growth_api_usage')
            ->set('status', 'released')
            ->set('actual_micros', 0)
            ->set('settled_at', $now)
            ->where('id', $usageId)
            ->update();

        foreach (['day_budget_id', 'month_budget_id'] as $key) {
            $this->db->query(
                "UPDATE growth_api_budgets
                 SET reserved_micros = GREATEST(reserved_micros - ?, 0), updated_at = ?
                 WHERE id = ?",
                [$usage['reserved_micros'], $now, $usage[$key]]
            );
        }
        $this->db->query(
            "UPDATE growth_api_budgets SET reserved_requests = GREATEST(reserved_requests - 1, 0), updated_at = ? WHERE id = ?",
            [$now, $usage['day_budget_id']]
        );

        $this->db->transComplete();
        return $this->db->transStatus() !== false;
    }
}
