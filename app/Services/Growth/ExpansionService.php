<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Market expansion intelligence (Phase 8.5 / S1.9).
 *
 * Suggestions are generated from real market performance signals
 * (approved/active markets with providers, leads, or orders) pointing at
 * uncovered geos. Acceptance is MILESTONE-GATED — the commercial gate
 * ('expansion_ready' milestone, verified) must be open before a
 * suggestion can become a research candidate.
 *
 * Acceptance only registers a 'discovered' market — the research queue
 * takes it from there. Nothing here can approve, publish, spend, or
 * activate anything.
 */
class ExpansionService
{
    /** Milestone that must be verified before suggestions may be accepted. */
    public const GATE_MILESTONE = 'expansion_ready';

    /** Pending suggestions die after this many days. */
    private const TTL_DAYS = 45;

    private BaseConnection $db;
    private MilestoneService $milestones;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db         = $db ?? \Config\Database::connect();
        $this->milestones = new MilestoneService($this->db);
    }

    private function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    /**
     * Generate expansion suggestions from performing markets: same
     * service_key + same state, geos with no existing market. Real inputs
     * only — provider coverage, demand (leads), revenue (orders).
     */
    public function generate(): array
    {
        // Source markets: active/approved with demonstrated traction.
        $sources = $this->db->query(
            "SELECT m.id, m.service_key, m.service_name, m.state_code, m.industry_id, m.geo_type, m.geo_key,
                    (SELECT COUNT(*) FROM provider_markets pm WHERE pm.market_id = m.id AND pm.status = 'approved') AS providers,
                    (SELECT COUNT(*) FROM consumer_leads cl WHERE cl.market_id = m.id AND cl.withdrawn_at IS NULL) AS leads,
                    (SELECT COUNT(*) FROM market_assets a WHERE a.market_id = m.id AND a.status = 'published') AS assets
             FROM markets m WHERE m.status IN ('approved','active')"
        )->getResultArray();

        // Geos already covered per (service_key, state) — never suggest
        // what exists.
        $covered = [];
        foreach ($this->db->table('markets')->select('service_key, state_code, geo_key')->get()->getResultArray() as $r) {
            $covered[strtolower($r['service_key'] . '|' . $r['state_code'])][] = strtolower((string) $r['geo_key']);
        }
        $pending = [];
        foreach ($this->db->table('market_expansion_suggestions')->where('status', 'pending')->select('source_market_id, suggested_geo')->get()->getResultArray() as $r) {
            $pending[(int) $r['source_market_id'] . '|' . strtolower((string) $r['suggested_geo'])] = true;
        }

        $created = [];
        foreach ($sources as $m) {
            $providers = (int) $m['providers'];
            $leads     = (int) $m['leads'];
            if ($providers === 0 && $leads === 0) {
                continue; // no traction — nothing to extrapolate from
            }
            // Adjacent-geos heuristic: other approved markets in the same
            // state with a different geo — the pattern already proved
            // viable there. (External geo-intelligence vendors land with
            // real connections in P10 hardening.)
            $neighbors = $this->db->table('markets')
                ->where('state_code', $m['state_code'])
                ->where('geo_key !=', $m['geo_key'])
                ->whereIn('status', ['approved', 'active', 'discovered', 'researching'])
                ->get()->getResultArray();
            foreach ($neighbors as $n) {
                $geo = (string) $n['geo_name'];
                $key = strtolower($m['service_key'] . '|' . $m['state_code']);
                if (in_array(strtolower((string) $n['geo_key']), $covered[$key] ?? [], true)) {
                    continue; // this service already covers that geo
                }
                $dedupeKey = (int) $m['id'] . '|' . strtolower($geo);
                if (isset($pending[$dedupeKey])) {
                    continue;
                }
                $confidence = min(0.9, 0.25 + $providers * 0.1 + min($leads, 10) * 0.02);
                $this->db->table('market_expansion_suggestions')->insert([
                    'source_market_id'       => (int) $m['id'],
                    'suggested_geo'          => mb_substr($geo, 0, 190),
                    'industry_id'            => $m['industry_id'],
                    'similarity_inputs_json' => json_encode([
                        'industry_id'         => $m['industry_id'],
                        'service_key'         => $m['service_key'],
                        'state_code'          => $m['state_code'],
                        'source_providers'    => $providers,
                        'source_leads'        => $leads,
                        'source_assets'       => (int) $m['assets'],
                        'neighbor_geo_type'   => $n['geo_type'],
                        'neighbor_geo_key'    => $n['geo_key'],
                    ]),
                    'confidence'             => round($confidence, 4),
                    'status'                 => 'pending',
                    'created_at'             => $this->now(),
                ]);
                $created[] = (int) $this->db->insertID();
                $pending[$dedupeKey] = true;
            }
        }
        return $created;
    }

    /**
     * Accept → register a 'discovered' market (research-queue intake).
     * The commercial gate MUST be verified first — this is exactly the
     * contract's milestone-gated commercial expansion.
     */
    public function review(int $suggestionId, int $staffUserId, string $decision): array
    {
        $sug = $this->db->table('market_expansion_suggestions')->where('id', $suggestionId)->get()->getRowArray();
        if (! $sug || $sug['status'] !== 'pending') {
            return ['ok' => false, 'error' => 'not_pending'];
        }
        if ($decision === 'reject') {
            $this->db->table('market_expansion_suggestions')->where('id', $suggestionId)->update([
                'status'      => 'rejected',
                'reviewed_by' => $staffUserId,
                'reviewed_at' => $this->now(),
            ]);
            return ['ok' => true, 'error' => null];
        }
        if ($decision !== 'accept') {
            return ['ok' => false, 'error' => 'invalid_decision'];
        }
        if (! $this->milestones->isGateOpen(self::GATE_MILESTONE)) {
            return ['ok' => false, 'error' => 'milestone_not_verified'];
        }

        $source  = $this->db->table('markets')->where('id', (int) $sug['source_market_id'])->get()->getRowArray();
        $inputs  = json_decode((string) $sug['similarity_inputs_json'], true) ?: [];
        $geoType = (string) ($inputs['neighbor_geo_type'] ?? 'city');
        $geoName = (string) $sug['suggested_geo'];
        // suggested_geo is a normalized name; split 'City, ST' forms.
        $city  = preg_replace('/,.*/', '', $geoName);
        $state = strtoupper((string) ($inputs['state_code'] ?? $source['state_code'] ?? ''));
        $market = (new MarketRegistry($this->db))->register(
            (string) ($source['service_name'] ?? 'services'),
            $geoType,
            ['city' => $city, 'state' => $state, 'geo_key' => $inputs['neighbor_geo_key'] ?? null],
            ['industry_id' => $sug['industry_id']]
        );
        if (! $market) {
            return ['ok' => false, 'error' => 'market_register_failed'];
        }

        $this->db->table('market_expansion_suggestions')->where('id', $suggestionId)->update([
            'status'            => 'accepted',
            'reviewed_by'       => $staffUserId,
            'reviewed_at'       => $this->now(),
            'created_market_id' => (int) $market['id'],
        ]);
        return ['ok' => true, 'error' => null, 'market_id' => (int) $market['id']];
    }

    /** Expire stale pending suggestions. */
    public function sweepExpiry(): int
    {
        $this->db->table('market_expansion_suggestions')
            ->where('status', 'pending')
            ->where('created_at <', gmdate('Y-m-d H:i:s', time() - self::TTL_DAYS * 86400))
            ->update(['status' => 'expired']);
        return $this->db->affectedRows();
    }
}
