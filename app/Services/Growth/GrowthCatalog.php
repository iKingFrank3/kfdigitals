<?php

namespace App\Services\Growth;

use CodeIgniter\Database\ConnectionInterface;

/**
 * Growth commerce catalog + offer issuance.
 *
 * Contract rules (docs/growth/SCHEMA.md §4):
 *  - Catalog rows ship INACTIVE; owner enables real SKUs/pricing explicitly.
 *    Nothing here is purchasable while active=0.
 *  - Offers are immutable once issued: a canonical JSON snapshot plus its
 *    sha256 hash is frozen at issuance. The raw URL token is shown once and
 *    only its hash is stored — a leaked DB does not leak offer links.
 *  - Amounts are integer cents; money math never floats.
 */
class GrowthCatalog
{
    private ConnectionInterface $db;

    public function __construct(?ConnectionInterface $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    // ------------------------------------------------------------ catalog --

    /**
     * Illustrative inactive seed rows per the owner-decisions section of
     * TASKS.md. Idempotent on sku. Amounts are NOT price commitments — the
     * owner flips active=1 only after commercial/legal approval.
     */
    public function seedCatalog(int $staffUserId): int
    {
        $now   = $this->now();
        $seeds = [
            ['growth-site-startup', 'website_package', 'Growth Website — Startup', 49900,  null, 'one_time'],
            ['growth-site-growth',  'website_package', 'Growth Website — Growth',  99900,  null, 'one_time'],
            ['growth-site-scale',   'website_package', 'Growth Website — Scale',   199900, null, 'one_time'],
            ['managed-seo-basic',   'managed_seo',     'Managed SEO — Basic',      9900,   null, 'monthly'],
            ['managed-seo-plus',    'managed_seo',     'Managed SEO — Plus',       19900,  null, 'monthly'],
            ['managed-seo-pro',     'managed_seo',     'Managed SEO — Pro',        29900,  null, 'monthly'],
            ['exclusive-lead',      'exclusive_lead',  'Exclusive Market Lead (per-lead staff pricing)', 0, null, 'one_time'],
            ['asset-lease-3mo',     'asset_lease',     'Market Asset Lease — 3 months (staff quoted)',   0, 3, 'one_time'],
            ['asset-lease-6mo',     'asset_lease',     'Market Asset Lease — 6 months (staff quoted)',   0, 6, 'one_time'],
            ['asset-lease-12mo',    'asset_lease',     'Market Asset Lease — 12 months (staff quoted)',  0, 12, 'one_time'],
        ];

        $inserted = 0;
        foreach ($seeds as [$sku, $type, $name, $cents, $term, $cycle]) {
            $exists = $this->db->table('growth_catalog')->where('sku', $sku)->countAllResults() > 0;
            if ($exists) {
                continue;
            }
            $this->db->table('growth_catalog')->insert([
                'sku'          => $sku,
                'product_type' => $type,
                'name'         => $name,
                'description'  => 'Inactive seed entry. Owner reviews scope, pricing and terms before activation. Lead/lease prices are set per-offer by staff.',
                'amount_cents' => $cents,
                'currency'     => 'USD',
                'term_months'  => $term,
                'billing_cycle' => $cycle,
                'scope_json'   => '{}',
                'active'       => 0,
                'updated_by'   => $staffUserId,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
            $inserted++;
        }

        return $inserted;
    }

    public function catalogRow(int $catalogId): ?array
    {
        $row = $this->db->table('growth_catalog')->where('id', $catalogId)->get()->getRowArray();
        return $row ?: null;
    }

    // ------------------------------------------------------------- offers --

    /**
     * Issue an immutable offer.
     *
     * @param array $facts purpose-specific frozen facts, e.g. for
     *                     exclusive_lead: market/service/geo/urgency public
     *                     summary + provider + price. The snapshot is the
     *                     whole truth of what the buyer is buying — it must
     *                     never contain consumer contact data.
     * @return array{offer_id:int,token:string} raw token returned ONCE
     */
    public function issueOffer(array $params, array $facts): array
    {
        $purpose = (string) ($params['purpose'] ?? '');
        $allowed = ['website_package', 'site_copy', 'asset_lease', 'exclusive_lead', 'managed_seo',
                    'domain_registration', 'domain_transfer', 'domain_connect', 'hosting_package'];
        if (! in_array($purpose, $allowed, true)) {
            throw new \InvalidArgumentException('unknown offer purpose');
        }
        $amount = (int) ($params['amount_cents'] ?? -1);
        if ($amount < 0) {
            throw new \InvalidArgumentException('amount_cents must be >= 0');
        }
        $legalVersionId = (int) ($params['legal_version_id'] ?? 0);
        if ($legalVersionId <= 0) {
            throw new \InvalidArgumentException('legal_version_id required');
        }

        $snapshot = [
            'version'      => 1,
            'purpose'      => $purpose,
            'amount_cents' => $amount,
            'currency'     => 'USD',
            'facts'        => $facts,
            'issued_at'    => $this->now(),
        ];
        // Canonical encoding: sorted keys, no whitespace — the hash is the
        // integrity proof quoted on receipts and in refund review.
        $canonical       = $this->canonicalJson($snapshot);
        $snapshot['snapshot_hash'] = hash('sha256', $canonical);
        $snapshotJson    = json_encode($snapshot, JSON_UNESCAPED_SLASHES);

        $token  = bin2hex(random_bytes(24));
        $expiry = (string) ($params['expires_at'] ?? date('Y-m-d H:i:s', time() + 7 * 86400));

        $this->db->table('growth_offers')->insert([
            'token_hash'       => hash('sha256', $token),
            'catalog_id'       => $params['catalog_id'] ?? null,
            'purpose'          => $purpose,
            'buyer_user_id'    => $params['buyer_user_id'] ?? null,
            'prospect_lead_id' => $params['prospect_lead_id'] ?? null,
            'provider_id'      => $params['provider_id'] ?? null,
            'asset_id'         => $params['asset_id'] ?? null,
            'target_site_id'   => $params['target_site_id'] ?? null,
            'draft_id'         => $params['draft_id'] ?? null,
            'consumer_lead_id' => $params['consumer_lead_id'] ?? null,
            'source_revision_id' => $params['source_revision_id'] ?? null,
            'amount_cents'     => $amount,
            'currency'         => 'USD',
            'snapshot'         => $snapshotJson,
            'snapshot_hash'    => $snapshot['snapshot_hash'],
            'legal_version_id' => $legalVersionId,
            'status'           => 'issued',
            'expires_at'       => $expiry,
            'approved_by'      => (int) ($params['approved_by'] ?? 0),
            'created_at'       => $this->now(),
        ]);

        return ['offer_id' => (int) $this->db->insertID(), 'token' => $token];
    }

    /** Deterministic JSON: recursively key-sorted so hashing is stable. */
    private function canonicalJson(array $data): string
    {
        ksort($data);
        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $data[$k] = $this->sortRecursive($v);
            }
        }
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function sortRecursive(array $arr): array
    {
        if (array_keys($arr) !== range(0, count($arr) - 1)) {
            ksort($arr);
        }
        return array_map(fn ($v) => is_array($v) ? $this->sortRecursive($v) : $v, $arr);
    }

    /** Resolve an offer by raw URL token. Null when unknown/revoked/expired. */
    public function resolveOffer(string $token, bool $includeExpired = false): ?array
    {
        if (! preg_match('/^[a-f0-9]{48}$/', $token)) {
            return null;
        }
        $row = $this->db->table('growth_offers')
            ->where('token_hash', hash('sha256', $token))
            ->get()->getRowArray();
        if (! $row) {
            return null;
        }
        if (! $includeExpired && $row['status'] === 'issued' && strtotime($row['expires_at']) < time()) {
            $this->db->table('growth_offers')->where('id', $row['id'])->where('status', 'issued')
                ->update(['status' => 'expired']);
            $row['status'] = 'expired';
        }
        return $row;
    }

    /** Snapshot integrity re-verification — used before checkout and in dispute review. */
    public function verifySnapshot(array $offer): bool
    {
        $snapshot = json_decode((string) $offer['snapshot'], true);
        if (! is_array($snapshot) || ! isset($snapshot['snapshot_hash'])) {
            return false;
        }
        $claimed = $snapshot['snapshot_hash'];
        unset($snapshot['snapshot_hash']);
        return hash_equals($claimed, hash('sha256', $this->canonicalJson($snapshot)));
    }
}
