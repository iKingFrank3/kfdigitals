<?php

namespace App\Services\Growth;

/**
 * Host registry — the single authority for first-label ownership on the
 * root domain (kfdigitals.com). Every customer subdomain, market-asset
 * host and infrastructure label funnels through `host_claims`, whose
 * CHECK constraint guarantees exactly one owner class per label:
 *
 *   reserved      — infrastructure/system labels (no owner FKs)
 *   customer      — a users.id owns the label (their published site)
 *   market_asset  — a market_assets.id owns the label (KF-operated asset)
 *
 * Collision rules enforced here:
 *   - normalization is canonical lowercase DNS-label form (ascii)
 *   - a label can never hold two claims — the PRIMARY KEY does the atomic
 *     enforcement, this service translates the duplicate-key error
 *   - market assets may only claim labels not already owned by anyone
 *   - customer username registration consults isAvailable() so a market
 *     asset label can never be stolen by a later signup, and vice versa
 *
 * The registry never deletes rows for paid/active rights — release()
 * exists for explicit staff retirement flows only and refuses live assets.
 */
class HostRegistry
{
    /** Labels that may never be claimed by anyone — hard reservations
     *  beyond the DB-seeded rows (defense in depth: even if the seeded
     *  row is missing, these stay unavailable). */
    private const HARD_RESERVED = [
        'www', 'mail', 'ftp', 'cpanel', 'smtp', 'imap', 'pop', 'ns1', 'ns2',
        'api', 'app', 'staff', 'admin', 'staging', 'new', 'newsales', 'dev',
        'localhost', 'webmail', 'autodiscover', 'cdn',
    ];

    private $db;

    public function __construct($db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    // ------------------------------------------------------ normalization --

    /**
     * Canonical label form or null when the input can never be a valid
     * host label. DNS rules: 1-63 chars, lowercase ascii alnum + hyphen,
     * no leading/trailing hyphen. Internationalized input is rejected —
     * punycode conversion is a deployment concern, not a registry one.
     */
    public static function normalize(string $label): ?string
    {
        $label = strtolower(trim($label));
        // Strip a trailing dot or root-domain suffix if a full host was passed.
        $label = explode('.', $label)[0];
        if ($label === '' || strlen($label) > 63) {
            return null;
        }
        if (! preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/', $label)) {
            return null;
        }
        return $label;
    }

    /** First label of a full host header under our root domain, or null. */
    public static function labelFromHost(string $host, string $rootDomain): ?string
    {
        $host = strtolower(explode(':', trim($host))[0]);
        $suffix = '.' . strtolower($rootDomain);
        if (! str_ends_with($host, $suffix)) {
            return null;
        }
        $label = substr($host, 0, -strlen($suffix));
        // Multi-label prefixes (a.b.kfdigitals.com) are not claimable hosts.
        if (strpos($label, '.') !== false) {
            return null;
        }
        return self::normalize($label);
    }

    // ---------------------------------------------------------- lookups --

    /** The claim row for a label, or null. */
    public function resolve(string $label): ?array
    {
        $label = self::normalize($label) ?? '';
        if ($label === '') {
            return null;
        }
        $row = $this->db->table('host_claims')->where('host_label', $label)->get()->getRowArray();
        return $row ?: null;
    }

    /** Resolve with the owning market asset joined in (when any). */
    public function resolveWithAsset(string $label): ?array
    {
        $claim = $this->resolve($label);
        if (! $claim || $claim['claim_type'] !== 'market_asset') {
            return $claim;
        }
        $asset = $this->db->table('market_assets')
            ->where('id', (int) $claim['market_asset_id'])
            ->get()->getRowArray();
        $claim['asset'] = $asset ?: null;
        return $claim;
    }

    /**
     * Whether a label may be newly claimed by anyone. False when:
     * invalid syntax, hard-reserved, DB-reserved, or already claimed.
     */
    public function isAvailable(string $label): bool
    {
        $normalized = self::normalize($label);
        if ($normalized === null || in_array($normalized, self::HARD_RESERVED, true)) {
            return false;
        }
        return $this->resolve($normalized) === null;
    }

    // ----------------------------------------------------------- claims --

    /**
     * Atomically claim a label for a market asset. Returns the claim row
     * on success; null when the label is unavailable/invalid. The PRIMARY
     * KEY on host_label makes concurrent claims single-winner; the loser
     * gets a duplicate-key error which we translate to null.
     */
    public function claimForAsset(string $label, int $assetId): ?array
    {
        $normalized = self::normalize($label);
        if ($normalized === null || in_array($normalized, self::HARD_RESERVED, true)) {
            return null;
        }

        try {
            $this->db->table('host_claims')->insert([
                'host_label'      => $normalized,
                'claim_type'      => 'market_asset',
                'user_id'         => null,
                'market_asset_id' => $assetId,
                'created_at'      => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // Duplicate key or FK failure both mean: not yours to claim.
            return null;
        }

        return $this->resolve($normalized);
    }

    /**
     * Atomically claim a label for a customer user. Same single-winner
     * semantics as claimForAsset. Used by username registration/publish
     * paths going forward; existing customer rows were backfilled.
     */
    public function claimForCustomer(string $label, int $userId): ?array
    {
        $normalized = self::normalize($label);
        if ($normalized === null || in_array($normalized, self::HARD_RESERVED, true)) {
            return null;
        }

        try {
            $this->db->table('host_claims')->insert([
                'host_label'      => $normalized,
                'claim_type'      => 'customer',
                'user_id'         => $userId,
                'market_asset_id' => null,
                'created_at'      => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            return null;
        }

        return $this->resolve($normalized);
    }

    /**
     * Release a market-asset claim. Refuses while the asset is publicly
     * live (published) — retire or pause the asset first so a paid/active
     * hostname is never silently dropped. Returns true when released.
     */
    public function releaseAssetClaim(string $label): bool
    {
        $claim = $this->resolve($label);
        if (! $claim || $claim['claim_type'] !== 'market_asset') {
            return false;
        }
        $asset = $this->db->table('market_assets')
            ->where('id', (int) $claim['market_asset_id'])->get()->getRowArray();
        if ($asset && $asset['status'] === 'published') {
            return false;
        }
        // A rented label is NEVER released to anyone else — any non-terminal
        // lease on the asset holds the claim even if the asset is paused.
        if ($this->db->tableExists('asset_leases')
            && $this->db->table('asset_leases')
                ->where('asset_id', (int) $claim['market_asset_id'])
                ->whereIn('status', ['reserved', 'pending_activation', 'active'])
                ->countAllResults() > 0) {
            return false;
        }
        $this->db->table('host_claims')->where('host_label', $claim['host_label'])->delete();
        return true;
    }

    // -------------------------------------------------------- auditing --

    /**
     * Collision audit: compare live data sources against the claim table
     * and report drift. Read-only — the report feeds staff review, never
     * automated mutation.
     *
     * @return array{missing_customer_claims:array,orphan_customer_claims:array,asset_customer_conflicts:array,unclaimed_active_usernames:array}
     */
    public function collisionAudit(): array
    {
        $report = [
            'missing_customer_claims'   => [],
            'orphan_customer_claims'    => [],
            'asset_customer_conflicts'  => [],
            'unclaimed_active_usernames' => [],
        ];

        // Active usernames without any claim row.
        $rows = $this->db->query(
            'SELECT u.username FROM users u
             LEFT JOIN host_claims hc ON hc.host_label = u.username
             WHERE u.is_active = 1 AND hc.host_label IS NULL
             ORDER BY u.username'
        )->getResultArray();
        $report['unclaimed_active_usernames'] = array_column($rows, 'username');

        // Customer claims pointing at users that no longer exist/active.
        $rows = $this->db->query(
            'SELECT hc.host_label, hc.user_id FROM host_claims hc
             LEFT JOIN users u ON u.id = hc.user_id
             WHERE hc.claim_type = "customer" AND (u.id IS NULL OR u.is_active = 0)'
        )->getResultArray();
        $report['orphan_customer_claims'] = $rows;

        // Labels where a customer username string equals a market-asset
        // claim — the direct collision class the registry exists to prevent.
        $rows = $this->db->query(
            'SELECT hc.host_label, hc.market_asset_id, u.id AS user_id, u.username
             FROM host_claims hc
             JOIN users u ON u.username = hc.host_label AND u.is_active = 1
             WHERE hc.claim_type = "market_asset"'
        )->getResultArray();
        $report['asset_customer_conflicts'] = $rows;

        return $report;
    }

    /** All reserved labels (DB rows + hard list, unioned, sorted). */
    public function reservedLabels(): array
    {
        $rows = $this->db->table('host_claims')->select('host_label')
            ->where('claim_type', 'reserved')->get()->getResultArray();
        $labels = array_unique(array_merge(array_column($rows, 'host_label'), self::HARD_RESERVED));
        sort($labels);
        return $labels;
    }
}
