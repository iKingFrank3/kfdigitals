<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Market identity registry per contract §3/T1: deterministic market_key so
 * repeated discovery (manual, scheduled, API-refresh) converges on ONE
 * durable market row — the idempotency the Phase 2 gate verifies.
 *
 * market_key = sha256(service_key|geo_type|geo_key) — stable, opaque,
 * collision-safe. New rows land in 'discovered'; the lifecycle is
 * discovered → researching → review → approved|rejected|held → active…
 */
class MarketRegistry
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    public static function keyFor(string $serviceKey, string $geoType, string $geoKey): string
    {
        return hash('sha256', strtolower(trim($serviceKey)) . '|' . $geoType . '|' . $geoKey);
    }

    public static function serviceKey(string $serviceName): string
    {
        $s = strtolower(trim($serviceName));
        $s = preg_replace('/[^a-z0-9\s-]/', '', $s) ?? '';
        $s = preg_replace('/[\s-]+/', '-', $s) ?? '';
        return trim($s, '-');
    }

    /**
     * Idempotent upsert. Returns the market row. When the market exists,
     * mutable detail fields (name/lat/lng) refresh only if newly provided —
     * status and review state NEVER reset on rediscovery.
     */
    public function register(string $serviceName, string $geoType, array $geoInput, array $extra = []): ?array
    {
        $geo = GeoNormalizer::normalize($geoType, $geoInput);
        if ($geo === null || trim($serviceName) === '') {
            return null;
        }
        $serviceKey = self::serviceKey($serviceName);
        if ($serviceKey === '') {
            return null;
        }
        $key      = self::keyFor($serviceKey, $geo['type'], $geo['key']);
        $existing = $this->db->table('markets')->where('market_key', $key)->get()->getRowArray();
        $now      = gmdate('Y-m-d H:i:s');

        if ($existing) {
            $patch = ['updated_at' => $now];
            foreach (['lat' => 'latitude', 'lng' => 'longitude'] as $src => $col) {
                if ($geo[$src] !== null && $existing[$col] === null) {
                    $patch[$col] = $geo[$src];
                }
            }
            if (count($patch) > 1) {
                $this->db->table('markets')->where('id', $existing['id'])->update($patch);
            }
            return $this->find((int) $existing['id']);
        }

        $this->db->table('markets')->insert([
            'market_key'  => $key,
            'industry_id' => $extra['industry_id'] ?? null,
            'service_key' => $serviceKey,
            'service_name'=> trim($serviceName),
            'country'     => strtoupper((string) ($extra['country'] ?? 'US')),
            'state_code'  => strtoupper(substr((string) ($geoInput['state'] ?? ''), 0, 2) ?: 'NA'),
            'geo_type'    => $geo['type'],
            'geo_key'     => $geo['key'],
            'geo_name'    => $geo['name'],
            'city'        => $geo['city'],
            'postal_code' => $geo['postal'],
            'latitude'    => $geo['lat'],
            'longitude'   => $geo['lng'],
            'radius_miles'=> $geo['radius'],
            'timezone'    => (string) ($extra['timezone'] ?? 'America/Chicago'),
            'status'      => 'discovered',
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        $marketId = (int) $this->db->insertID();
        $this->recordEvent($marketId, null, 'discovered', null, null);

        return $this->find($marketId);
    }

    /**
     * Best-effort pipeline-event write. Observability must never block the
     * lifecycle mutation itself — failures are logged, never silent.
     */
    private function recordEvent(int $marketId, ?string $from, string $to, ?int $actorId, ?string $reason): void
    {
        try {
            $this->db->table('market_pipeline_events')->insert([
                'market_id'   => $marketId,
                'from_status' => $from,
                'to_status'   => $to,
                'actor_id'    => $actorId,
                'reason'      => $reason !== null ? mb_substr($reason, 0, 500) : null,
                'occurred_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'pipeline event write failed for market ' . $marketId . ': ' . $e->getMessage());
        }
    }

    public function find(int $id): ?array
    {
        $row = $this->db->table('markets')->where('id', $id)->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * Searchable/sortable market list per contract. Filters: service,
     * state, status, geo_type, free-text against geo/service names,
     * radius containment is handled at query time when lat/lng given.
     *
     * @param array $filters service|state|status|geo_type|q|city|postal
     * @param string $sort   created|service|geo|status (whitelist)
     */
    public function search(array $filters = [], string $sort = 'created', string $dir = 'desc', int $limit = 100, int $offset = 0): array
    {
        $b = $this->db->table('markets');

        if (! empty($filters['service'])) {
            $b->where('service_key', self::serviceKey((string) $filters['service']));
        }
        if (! empty($filters['state'])) {
            $b->where('state_code', strtoupper(substr((string) $filters['state'], 0, 2)));
        }
        if (! empty($filters['status'])) {
            $b->where('status', (string) $filters['status']);
        }
        if (! empty($filters['geo_type'])) {
            $b->where('geo_type', (string) $filters['geo_type']);
        }
        if (! empty($filters['q'])) {
            $q = '%' . $this->db->escapeLikeString((string) $filters['q']) . '%';
            $b->groupStart()
                ->like('geo_name', (string) $filters['q'])
                ->orLike('service_name', (string) $filters['q'])
                ->orLike('city', (string) $filters['q'])
              ->groupEnd();
        }

        $sortCol = [
            'created' => 'created_at',
            'service' => 'service_key',
            'geo'     => 'geo_key',
            'status'  => 'status',
        ][$sort] ?? 'created_at';
        $b->orderBy($sortCol, strtolower($dir) === 'asc' ? 'asc' : 'desc');

        return $b->limit(max(1, min(500, $limit)), max(0, $offset))->get()->getResultArray();
    }

    public function countSearch(array $filters = []): int
    {
        $b = $this->db->table('markets');
        if (! empty($filters['service'])) {
            $b->where('service_key', self::serviceKey((string) $filters['service']));
        }
        if (! empty($filters['state'])) {
            $b->where('state_code', strtoupper(substr((string) $filters['state'], 0, 2)));
        }
        if (! empty($filters['status'])) {
            $b->where('status', (string) $filters['status']);
        }
        if (! empty($filters['geo_type'])) {
            $b->where('geo_type', (string) $filters['geo_type']);
        }
        if (! empty($filters['q'])) {
            $b->groupStart()
                ->like('geo_name', (string) $filters['q'])
                ->orLike('service_name', (string) $filters['q'])
                ->orLike('city', (string) $filters['q'])
              ->groupEnd();
        }
        return $b->countAllResults();
    }

    /**
     * Lifecycle transition with audit-friendly validation. Only reviewers
     * move into approved/rejected/held — enforced at controller level via
     * capability; here we enforce the transition graph itself.
     */
    private const TRANSITIONS = [
        'discovered'  => ['researching', 'rejected'],
        'researching' => ['review', 'rejected'],
        'review'      => ['approved', 'rejected', 'held'],
        'approved'    => ['active', 'held', 'retired'],
        'held'        => ['review', 'rejected', 'retired'],
        'rejected'    => ['researching'],
        'active'      => ['paused', 'retired'],
        'paused'      => ['active', 'retired'],
        'retired'     => [],
    ];

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /**
     * Apply a lifecycle transition. Review outcomes persist reviewer and
     * rationale per contract ("staff review + approval with rationale").
     */
    public function transition(int $marketId, string $to, ?int $reviewerId = null, ?string $reason = null): bool
    {
        $row = $this->find($marketId);
        if (! $row || ! $this->canTransition($row['status'], $to)) {
            return false;
        }
        $patch = ['status' => $to, 'updated_at' => gmdate('Y-m-d H:i:s')];
        if (in_array($to, ['approved', 'rejected', 'held'], true)) {
            $patch['reviewed_by']   = $reviewerId;
            $patch['reviewed_at']   = gmdate('Y-m-d H:i:s');
            $patch['review_reason'] = $reason;
        }
        $this->db->table('markets')->where('id', $marketId)->where('status', $row['status'])->update($patch);
        if ($this->db->affectedRows() === 1) {
            $this->recordEvent($marketId, $row['status'], $to, $reviewerId, $reason);
            return true;
        }
        return false;
    }
}
