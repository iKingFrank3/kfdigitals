<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Monetization recommendations (Phase 8.5 / S1.4).
 *
 * REVIEW-ONLY by contract: the service proposes; staff review; there is
 * deliberately NO apply() — applied_by/at only records that a human
 * changed a real commercial setting elsewhere. Nothing here can touch
 * prices, offers, leases, or spend.
 *
 * Generation rules are evidence-bound: every proposal cites the rows it
 * derived from (orders, leads, performance dailies) in evidence_json —
 * a recommendation without evidence cannot exist.
 */
class MonetizationAdvisor
{
    /** Recs expire when untouched past this horizon. */
    private const TTL_DAYS = 30;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    private function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    /**
     * Generate proposals for one market. Idempotent shape: older
     * 'proposed' recs of the same (scope,type) flip to 'superseded' so the
     * review list always shows the freshest signal.
     *
     * @return array<int> created recommendation ids
     */
    public function generateForMarket(int $marketId): array
    {
        $created = [];

        // --- lead_price: observed clearing rate vs ask ------------------
        $leadStats = $this->db->query(
            "SELECT
               COUNT(*) AS total,
               SUM(CASE WHEN status IN ('sold','assigned') THEN 1 ELSE 0 END) AS sold,
               SUM(CASE WHEN status IN ('qualified','available') THEN 1 ELSE 0 END) AS waiting,
               SUM(CASE WHEN status = 'pending_provider' THEN 1 ELSE 0 END) AS unmatched
             FROM consumer_leads
             WHERE market_id = ? AND withdrawn_at IS NULL",
            [$marketId]
        )->getRowArray();

        if ((int) ($leadStats['total'] ?? 0) >= 5) {
            $sold    = (int) $leadStats['sold'];
            $waiting = (int) $leadStats['waiting'];
            $unmatched = (int) $leadStats['unmatched'];
            $cov = $this->db->table('provider_markets')
                ->where('market_id', $marketId)->where('status', 'approved')
                ->get()->getResultArray();

            if ($waiting >= 3 && $cov !== []) {
                // Qualified leads sitting unsold → the ask exceeds clearing.
                $ask = array_sum(array_map(fn ($c) => (int) $c['lead_price_cents'], $cov)) / count($cov);
                $created[] = $this->propose('market', $marketId, 'lead_price', [
                    'avg_ask_cents' => (int) round($ask),
                    'sold'          => $sold,
                    'waiting'       => $waiting,
                ], [
                    'recommended_ask_cents' => (int) round($ask * 0.85),
                    'reason'              => $waiting . ' qualified leads unsold — test a lower ask before discounting capacity',
                ], [
                    'qualified_unsold' => $waiting,
                    'sold'             => $sold,
                    'coverage_rows'    => array_map(fn ($c) => (int) $c['id'], $cov),
                ], min(0.9, 0.3 + $waiting * 0.1));
            }

            if ($unmatched >= 3 && $cov === []) {
                // Demand with zero capacity → recruitment pricing signal.
                $created[] = $this->propose('market', $marketId, 'packaging', [
                    'unmatched_demand' => $unmatched,
                ], [
                    'action' => 'provider_recruitment_before_pricing',
                    'reason' => $unmatched . ' consumer requests have no eligible provider — recruit before changing price',
                ], [
                    'unmatched' => $unmatched,
                ], 0.6);
            }
        }

        // --- rental_terms: lease fill rate vs idle published assets -----
        $assets = $this->db->table('market_assets')->where('market_id', $marketId)
            ->where('status', 'published')->get()->getResultArray();
        if ($assets !== []) {
            $assetIds = array_map(fn ($a) => (int) $a['id'], $assets);
            $leased = $this->db->table('asset_leases')->whereIn('asset_id', $assetIds)
                ->whereIn('status', ['active', 'pending_activation', 'reserved'])
                ->countAllResults();
            $idle = count($assetIds) - $leased;
            if ($idle > 0 && $leased > 0) {
                $created[] = $this->propose('market', $marketId, 'rental_terms', [
                    'published_assets' => count($assetIds),
                    'leased'           => $leased,
                    'idle'             => $idle,
                ], [
                    'action' => 'quote_idle_assets',
                    'reason' => $idle . ' of ' . count($assetIds) . ' published assets idle while ' . $leased . ' leased — quote comparable terms',
                ], [
                    'asset_ids' => $assetIds,
                ], 0.7);
            }
        }

        // --- managed_seo: paying lead buyers with no managed-SEO order --
        $buyers = $this->db->query(
            "SELECT DISTINCT o.buyer_user_id FROM growth_orders o
             JOIN growth_offers f ON f.id = o.offer_id
             WHERE f.purpose = 'exclusive_lead' AND o.status = 'fulfilled'
               AND o.buyer_user_id IS NOT NULL",
            []
        )->getResultArray();
        $seoBuyers = $this->db->query(
            "SELECT DISTINCT o.buyer_user_id FROM growth_orders o
             JOIN growth_offers f ON f.id = o.offer_id
             WHERE f.purpose = 'managed_seo' AND o.status IN ('paid','fulfilled')",
            []
        )->getResultArray();
        $seoIds = array_map(fn ($r) => (int) $r['buyer_user_id'], $seoBuyers);
        $prospects = array_values(array_filter(
            array_map(fn ($r) => (int) $r['buyer_user_id'], $buyers),
            fn ($id) => $id > 0 && ! in_array($id, $seoIds, true)
        ));
        if ($prospects !== []) {
            $created[] = $this->propose('market', $marketId, 'managed_seo', [
                'paying_lead_buyers' => count($prospects),
            ], [
                'action' => 'offer_managed_seo',
                'reason' => count($prospects) . ' paying lead buyers have no managed-SEO subscription',
            ], [
                'buyer_user_ids' => $prospects,
            ], 0.5);
        }

        return array_filter($created);
    }

    /** Sweep all live markets; also expires stale proposals. */
    public function sweep(): array
    {
        $this->db->table('monetization_recommendations')
            ->where('status', 'proposed')
            ->where('created_at <', gmdate('Y-m-d H:i:s', time() - self::TTL_DAYS * 86400))
            ->update(['status' => 'expired']);

        $markets = $this->db->table('markets')->whereIn('status', ['approved', 'active'])->get()->getResultArray();
        $created = [];
        foreach ($markets as $m) {
            $created = array_merge($created, $this->generateForMarket((int) $m['id']));
        }
        return $created;
    }

    private function propose(string $scopeType, int $scopeId, string $type, array $current, array $recommended, array $evidence, float $confidence): ?int
    {
        // Supersede any still-open proposal of the same scope+type — the
        // list must show the freshest signal, never a pile of stale asks.
        $this->db->table('monetization_recommendations')
            ->where('scope_type', $scopeType)->where('scope_id', $scopeId)
            ->where('recommendation_type', $type)->where('status', 'proposed')
            ->update(['status' => 'superseded']);

        $this->db->table('monetization_recommendations')->insert([
            'scope_type'            => $scopeType,
            'scope_id'              => $scopeId,
            'recommendation_type'   => $type,
            'current_value_json'    => json_encode($current),
            'recommended_value_json' => json_encode($recommended),
            'evidence_json'         => json_encode($evidence),
            'confidence'            => round(max(0, min(1, $confidence)), 4),
            'status'                => 'proposed',
            'created_at'            => $this->now(),
        ]);
        return (int) $this->db->insertID() ?: null;
    }

    /** Staff review — 'accepted' marks intent; nothing auto-applies. */
    public function review(int $recId, int $staffUserId, string $decision): array
    {
        $rec = $this->db->table('monetization_recommendations')->where('id', $recId)->get()->getRowArray();
        if (! $rec || $rec['status'] !== 'proposed') {
            return ['ok' => false, 'error' => 'not_proposed'];
        }
        if (! in_array($decision, ['accepted', 'rejected'], true)) {
            return ['ok' => false, 'error' => 'invalid_decision'];
        }
        $this->db->table('monetization_recommendations')->where('id', $recId)->update([
            'status'      => $decision,
            'reviewed_by' => $staffUserId,
            'reviewed_at' => $this->now(),
        ]);
        return ['ok' => true, 'error' => null];
    }

    /**
     * Record that a human applied an accepted recommendation OUTSIDE the
     * system (price edit, new quote, etc). This is audit, not execution —
     * the system never applies recommendations itself.
     */
    public function markApplied(int $recId, int $staffUserId): array
    {
        $rec = $this->db->table('monetization_recommendations')->where('id', $recId)->get()->getRowArray();
        if (! $rec || $rec['status'] !== 'accepted') {
            return ['ok' => false, 'error' => 'not_accepted'];
        }
        $this->db->table('monetization_recommendations')->where('id', $recId)->update([
            'applied_by' => $staffUserId,
            'applied_at' => $this->now(),
        ]);
        return ['ok' => true, 'error' => null];
    }
}
