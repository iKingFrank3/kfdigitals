<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Business milestones (Phase 8.5 / S1.5 + T1.8).
 *
 * Milestones gate COMMERCIAL expansion, never technical work. Each row
 * has a machine-computable definition (metric + threshold) so
 * evaluate() can detect achievement from real evidence rows — but a
 * milestone only counts as GATING when a human has verified it
 * (achieved_at + verified_by both set).
 */
class MilestoneService
{
    /**
     * Known metrics → evidence queries. Additive only.
     */
    private const METRICS = [
        'first_fulfilled_order' => "SELECT COUNT(*) FROM growth_orders WHERE status = 'fulfilled'",
        'first_qualified_lead'  => "SELECT COUNT(*) FROM consumer_leads WHERE status IN ('qualified','available','reserved','sold','assigned')",
        'first_lead_sold'       => "SELECT COUNT(*) FROM consumer_leads WHERE status IN ('sold','assigned')",
        'first_lease_active'    => "SELECT COUNT(*) FROM asset_leases WHERE status IN ('active','pending_activation')",
        'first_published_asset' => "SELECT COUNT(*) FROM market_assets WHERE status = 'published'",
        'first_approved_market' => "SELECT COUNT(*) FROM markets WHERE status IN ('approved','active')",
        'approved_markets'      => "SELECT COUNT(*) FROM markets WHERE status IN ('approved','active')",
        'fulfilled_orders'      => "SELECT COUNT(*) FROM growth_orders WHERE status = 'fulfilled'",
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    /**
     * Register or update a milestone definition. definition_json:
     * {'metric': <key>, 'threshold': <int>, 'label': <string>}.
     * 'manual' metric = human-verified only (no computable evidence).
     */
    public function upsert(string $key, array $definition): ?int
    {
        $metric = (string) ($definition['metric'] ?? 'manual');
        if ($metric !== 'manual' && ! array_key_exists($metric, self::METRICS)) {
            return null;
        }
        $now      = gmdate('Y-m-d H:i:s');
        $existing = $this->db->table('business_milestones')->where('milestone_key', $key)->get()->getRowArray();
        $fields   = [
            'definition_json' => json_encode($definition),
            'updated_at'      => $now,
        ];
        if ($existing) {
            $this->db->table('business_milestones')->where('id', (int) $existing['id'])->update($fields);
            return (int) $existing['id'];
        }
        $this->db->table('business_milestones')->insert($fields + [
            'milestone_key'       => $key,
            'evidence_refs_json'  => '[]',
            'created_at'          => $now,
        ]);
        return (int) $this->db->insertID();
    }

    /**
     * Compute a milestone's achievement from its metric. Sets achieved_at
     * when the threshold is met — verification stays a human act.
     */
    public function evaluate(string $key): array
    {
        $m = $this->db->table('business_milestones')->where('milestone_key', $key)->get()->getRowArray();
        if (! $m) {
            return ['ok' => false, 'error' => 'not_found'];
        }
        $def = json_decode((string) $m['definition_json'], true) ?: [];
        $metric = (string) ($def['metric'] ?? 'manual');
        if ($metric === 'manual') {
            return ['ok' => true, 'met' => null, 'detail' => 'manual verification only'];
        }
        $value = (int) ($this->db->query(self::METRICS[$metric])->getRowArray()['COUNT(*)'] ?? 0);
        $threshold = (int) ($def['threshold'] ?? 1);
        $met = $value >= $threshold;
        $fields = [
            'evidence_refs_json' => json_encode(['metric' => $metric, 'observed' => $value, 'evaluated_at' => gmdate('Y-m-d H:i:s')]),
            'updated_at'         => gmdate('Y-m-d H:i:s'),
        ];
        if ($met && empty($m['achieved_at'])) {
            $fields['achieved_at'] = gmdate('Y-m-d H:i:s');
        }
        $this->db->table('business_milestones')->where('id', (int) $m['id'])->update($fields);
        return ['ok' => true, 'met' => $met, 'observed' => $value, 'threshold' => $threshold];
    }

    /** Human verification — the gate opens only on this. */
    public function verify(string $key, int $staffUserId, ?string $notes = null): array
    {
        $m = $this->db->table('business_milestones')->where('milestone_key', $key)->get()->getRowArray();
        if (! $m) {
            return ['ok' => false, 'error' => 'not_found'];
        }
        $this->db->table('business_milestones')->where('id', (int) $m['id'])->update([
            'achieved_at' => $m['achieved_at'] ?? gmdate('Y-m-d H:i:s'),
            'verified_by' => $staffUserId,
            'notes'       => $notes,
            'updated_at'  => gmdate('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'error' => null];
    }

    /** True only when a human has verified the milestone. */
    public function isGateOpen(string $key): bool
    {
        $m = $this->db->table('business_milestones')->where('milestone_key', $key)->get()->getRowArray();
        return $m !== null && $m['achieved_at'] !== null && $m['verified_by'] !== null;
    }

    public function all(): array
    {
        return $this->db->table('business_milestones')->orderBy('milestone_key')->get()->getResultArray();
    }
}
