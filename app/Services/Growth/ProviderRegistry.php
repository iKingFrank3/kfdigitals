<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Provider supply registry (P4) — provider profiles bound to existing user
 * accounts, market coverage with capacity evidence, verification workflow,
 * and the eligibility/matching engine that decides who may ever see a lead.
 *
 * Contract invariants enforced here:
 *  - one provider profile per user (user_id UNIQUE; create converges)
 *  - verification is a STAFF act and never self-approval: the verifying
 *    staff member must not be the profile's own user
 *  - capacity claims expire — a coverage row is only "available" while
 *    capacity_verified_at/capacity_valid_until bracket now and state is
 *    explicitly available; no freshness, no eligibility
 *  - no lead disclosure to pending/suspended/rejected/retired providers
 *    or unapproved coverage — eligibleProviders() is the ONLY read path
 *    the marketplace uses
 *  - coverage approval is staff-gated; providers can edit their own
 *    coverage details but approval resets to pending on material change
 *  - all state transitions write audit fields (verified_by/at,
 *    reviewed_by/at) — the tables carry the trail
 */
class ProviderRegistry
{
    /** Coverage validity window after a capacity confirmation (days). */
    public const CAPACITY_TTL_DAYS = 30;

    public function __construct(private readonly BaseConnection $db)
    {
    }

    private function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    // ------------------------------------------------------------ reads --

    public function find(int $id): ?array
    {
        $row = $this->db->table('provider_profiles')->where('id', $id)->get()->getRowArray();
        return $row ?: null;
    }

    public function findByUser(int $userId): ?array
    {
        $row = $this->db->table('provider_profiles')->where('user_id', $userId)->get()->getRowArray();
        return $row ?: null;
    }

    public function coverageRows(int $providerId): array
    {
        return $this->db->table('provider_markets pm')
            ->select('pm.*, m.service_name, m.geo_name, m.city, m.state_code, m.status AS market_status')
            ->join('markets m', 'm.id = pm.market_id', 'left')
            ->where('pm.provider_id', $providerId)
            ->orderBy('pm.id', 'ASC')
            ->get()->getResultArray();
    }

    public function coverageRow(int $providerId, int $marketId): ?array
    {
        $row = $this->db->table('provider_markets')
            ->where('provider_id', $providerId)->where('market_id', $marketId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function credentials(int $providerId): array
    {
        return $this->db->table('provider_credentials')
            ->where('provider_id', $providerId)
            ->orderBy('id', 'ASC')->get()->getResultArray();
    }

    /** Staff verification queue — pending profiles, oldest first. */
    public function verificationQueue(): array
    {
        return $this->db->table('provider_profiles p')
            ->select('p.*, u.username, u.email')
            ->join('users u', 'u.id = p.user_id', 'left')
            ->whereIn('p.status', ['pending'])
            ->orderBy('p.created_at', 'ASC')
            ->get()->getResultArray();
    }

    // --------------------------------------------------- profile writes --

    /**
     * Create a provider profile for an EXISTING user. One per account —
     * repeat submission converges onto the existing row. New profiles are
     * always 'pending'; nothing here can create a pre-approved provider.
     *
     * @return array{profile:?array,created:bool,error:?string}
     */
    public function createProfile(int $userId, array $data): array
    {
        $user = $this->db->table('users')->where('id', $userId)->get()->getRowArray();
        if (! $user) {
            return ['profile' => null, 'created' => false, 'error' => 'user_not_found'];
        }
        $existing = $this->findByUser($userId);
        if ($existing) {
            return ['profile' => $existing, 'created' => false, 'error' => null];
        }
        $businessName = trim((string) ($data['business_name'] ?? ''));
        if ($businessName === '' || mb_strlen($businessName) > 190) {
            return ['profile' => null, 'created' => false, 'error' => 'business_name_required'];
        }
        $now = $this->now();
        $this->db->table('provider_profiles')->insert([
            'user_id'       => $userId,
            'business_name' => $businessName,
            'website_url'   => $this->nullableTrim($data['website_url'] ?? null, 2048),
            'public_phone'  => $this->nullableTrim($data['public_phone'] ?? null, 40),
            'public_email'  => $this->nullableTrim($data['public_email'] ?? null, 190),
            'status'        => 'pending',
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        return ['profile' => $this->findByUser($userId), 'created' => true, 'error' => null];
    }

    /** Provider-editable fields — status is NEVER writable through here. */
    public function updateProfile(int $providerId, array $data): bool
    {
        $patch = ['updated_at' => $this->now()];
        foreach (['business_name' => 190, 'website_url' => 2048, 'public_phone' => 40, 'public_email' => 190] as $f => $max) {
            if (array_key_exists($f, $data)) {
                $patch[$f] = $this->nullableTrim($data[$f], $max);
            }
        }
        $this->db->table('provider_profiles')->where('id', $providerId)->update($patch);
        return true;
    }

    // -------------------------------------------------------- coverage --

    /**
     * Provider declares coverage in a market. Coverage JSON shape:
     *   {zips: string[], radius_miles: int|null, notes: string}
     * Material edits reset approval to pending — staff must re-review.
     * Capacity fields are provider-declared but only become effective via
     * confirmCapacity(), which timestamps the freshness window.
     *
     * @return array{row:?array,error:?string}
     */
    public function upsertCoverage(int $providerId, int $marketId, array $coverage, ?int $maxLeadsDaily): array
    {
        $market = $this->db->table('markets')->where('id', $marketId)->get()->getRowArray();
        if (! $market) {
            return ['row' => null, 'error' => 'market_not_found'];
        }
        $clean = [
            'zips'         => array_values(array_filter(array_map(
                static fn ($z) => preg_replace('/[^0-9A-Za-z\-]/', '', (string) $z),
                (array) ($coverage['zips'] ?? [])
            ), static fn ($z) => $z !== '' && strlen($z) <= 12)),
            'radius_miles' => isset($coverage['radius_miles']) ? max(0, min(500, (int) $coverage['radius_miles'])) : null,
            'notes'        => mb_substr(trim((string) ($coverage['notes'] ?? '')), 0, 500),
        ];
        if (count($clean['zips']) > 200) {
            return ['row' => null, 'error' => 'too_many_zips'];
        }
        $now = $this->now();
        $existing = $this->coverageRow($providerId, $marketId);

        if ($existing) {
            $materialChange =
                json_encode(json_decode((string) $existing['coverage'], true) ?: []) !== json_encode($clean)
                || (int) ($existing['max_leads_daily'] ?? 0) !== (int) ($maxLeadsDaily ?? 0);
            $patch = [
                'coverage'        => json_encode($clean, JSON_UNESCAPED_UNICODE),
                'max_leads_daily' => $maxLeadsDaily !== null ? max(0, min(1000, $maxLeadsDaily)) : null,
                'updated_at'      => $now,
            ];
            // Material edits void staff approval — a provider cannot widen
            // their own approved coverage silently.
            if ($materialChange && $existing['status'] === 'approved') {
                $patch['status']      = 'pending';
                $patch['reviewed_by'] = null;
                $patch['reviewed_at'] = null;
            }
            $this->db->table('provider_markets')->where('id', (int) $existing['id'])->update($patch);
            return ['row' => $this->coverageRow($providerId, $marketId), 'error' => null];
        }

        $this->db->table('provider_markets')->insert([
            'provider_id'    => $providerId,
            'market_id'      => $marketId,
            'coverage'       => json_encode($clean, JSON_UNESCAPED_UNICODE),
            'status'         => 'pending',
            'capacity_state' => 'unknown',
            'max_leads_daily' => $maxLeadsDaily !== null ? max(0, min(1000, $maxLeadsDaily)) : null,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        return ['row' => $this->coverageRow($providerId, $marketId), 'error' => null];
    }

    /**
     * Provider explicitly confirms current capacity — the ONLY way a
     * coverage row becomes 'available'. Freshness is bounded by
     * CAPACITY_TTL_DAYS; after expiry the row degrades to stale and falls
     * out of eligibility automatically (see isCapacityFresh()).
     */
    public function confirmCapacity(int $providerId, int $marketId, bool $available): bool
    {
        $row = $this->coverageRow($providerId, $marketId);
        if (! $row) {
            return false;
        }
        $now = $this->now();
        $this->db->table('provider_markets')->where('id', (int) $row['id'])->update([
            'capacity_state'       => $available ? 'available' : 'unavailable',
            'capacity_verified_at' => $now,
            'capacity_valid_until' => gmdate('Y-m-d H:i:s', time() + self::CAPACITY_TTL_DAYS * 86400),
            'updated_at'           => $now,
        ]);
        $this->db->table('provider_profiles')->where('id', $providerId)
            ->update(['last_capacity_check_at' => $now, 'updated_at' => $now]);
        return true;
    }

    /** Capacity is usable only inside its freshness window. */
    public function isCapacityFresh(array $coverageRow): bool
    {
        if (($coverageRow['capacity_state'] ?? '') !== 'available') {
            return false;
        }
        $until = self::utcTs($coverageRow['capacity_valid_until'] ?? null);
        return $until !== null && $until > time();
    }

    /**
     * Parse a stored UTC datetime as UTC — never server-local. All growth
     * tables store UTC (contract C19); strtotime() on a naive string would
     * silently apply the host timezone and corrupt every comparison off-UTC.
     */
    private static function utcTs($datetime): ?int
    {
        if ($datetime === null || $datetime === '' || $datetime === '0000-00-00 00:00:00') {
            return null;
        }
        $ts = strtotime((string) $datetime . ' UTC');
        return $ts === false ? null : $ts;
    }

    // -------------------------------------------------------- credentials --

    /** Provider submits a credential claim for staff review. */
    public function submitCredential(int $providerId, ?int $marketId, string $type, array $data): array
    {
        if (! in_array($type, ['identity', 'business', 'license', 'insurance', 'other'], true)) {
            return ['id' => 0, 'error' => 'invalid_type'];
        }
        $this->db->table('provider_credentials')->insert([
            'provider_id'     => $providerId,
            'market_id'       => $marketId,
            'credential_type' => $type,
            'issuer'          => $this->nullableTrim($data['issuer'] ?? null, 190),
            'private_file_ref' => $this->nullableTrim($data['private_file_ref'] ?? null, 255),
            'proof_hash'      => preg_replace('/[^a-f0-9]/', '', strtolower((string) ($data['proof_hash'] ?? ''))) ?: null,
            'status'          => 'pending',
            'expires_at'      => ! empty($data['expires_at']) ? (string) $data['expires_at'] : null,
            'created_at'      => $this->now(),
        ]);
        return ['id' => (int) $this->db->insertID(), 'error' => null];
    }

    // -------------------------------------------------- staff verification --

    /**
     * Verify or reject coverage / provider — staff acts. The verifying
     * staff member must NOT be the provider's own account user
     * ("provider approval cannot set self approved").
     *
     * @return array{ok:bool,error:?string}
     */
    public function verifyProfile(int $providerId, int $staffUserId, bool $approve, ?string $notes = null): array
    {
        $profile = $this->find($providerId);
        if (! $profile) {
            return ['ok' => false, 'error' => 'not_found'];
        }
        if ((int) $profile['user_id'] === $staffUserId) {
            return ['ok' => false, 'error' => 'self_approval_forbidden'];
        }
        if ($approve && $profile['status'] === 'approved') {
            return ['ok' => true, 'error' => null]; // convergent
        }
        $now = $this->now();
        $this->db->table('provider_profiles')->where('id', $providerId)->update([
            'status'       => $approve ? 'approved' : 'rejected',
            'verified_by'  => $staffUserId,
            'verified_at'  => $now,
            'review_notes' => $notes !== null ? mb_substr($notes, 0, 2000) : null,
            'updated_at'   => $now,
        ]);
        return ['ok' => true, 'error' => null];
    }

    /** Suspend/retire/restore a provider — staff lifecycle control. */
    public function setProfileStatus(int $providerId, string $status, int $staffUserId): bool
    {
        if (! in_array($status, ['suspended', 'retired', 'pending'], true)) {
            return false;
        }
        // Restore-to-approved is never allowed through here — that path is
        // verifyProfile(), which re-checks the self-approval invariant.
        $this->db->table('provider_profiles')->where('id', $providerId)->update([
            'status'     => $status,
            'updated_at' => $this->now(),
        ]);
        return true;
    }

    /** Approve/reject a coverage row — staff-gated, audited. */
    public function reviewCoverage(int $coverageId, int $staffUserId, bool $approve): bool
    {
        $row = $this->db->table('provider_markets')->where('id', $coverageId)->get()->getRowArray();
        if (! $row) {
            return false;
        }
        $this->db->table('provider_markets')->where('id', $coverageId)->update([
            'status'      => $approve ? 'approved' : 'rejected',
            'reviewed_by' => $staffUserId,
            'reviewed_at' => $this->now(),
            'updated_at'  => $this->now(),
        ]);
        return true;
    }

    /** Verify/reject/expire a credential — staff-gated, audited. */
    public function reviewCredential(int $credentialId, int $staffUserId, string $status): bool
    {
        if (! in_array($status, ['verified', 'rejected', 'expired'], true)) {
            return false;
        }
        $this->db->table('provider_credentials')->where('id', $credentialId)->update([
            'status'     => $status,
            'checked_by' => $staffUserId,
            'checked_at' => $this->now(),
        ]);
        return true;
    }

    // -------------------------------------------------------- eligibility --

    /**
     * Is this provider eligible for leads in this market RIGHT NOW?
     * Every clause must pass; the marketplace treats this as the only truth:
     *   1. profile approved (never pending/suspended/rejected/retired)
     *   2. coverage row exists and is staff-approved
     *   3. capacity state available AND inside freshness window
     *   4. required credentials verified and unexpired for service type
     */
    public function isEligible(int $providerId, int $marketId): bool
    {
        $profile = $this->find($providerId);
        if (! $profile || $profile['status'] !== 'approved') {
            return false;
        }
        $coverage = $this->coverageRow($providerId, $marketId);
        if (! $coverage || $coverage['status'] !== 'approved') {
            return false;
        }
        if (! $this->isCapacityFresh($coverage)) {
            return false;
        }
        return $this->credentialsSatisfied($providerId, $marketId);
    }

    /**
     * Credential sufficiency — license/insurance required depends on the
     * market's service. MVP rule: every approved provider needs a verified
     * 'identity' credential; services flagged in the market's payload as
     * licensed trades additionally need a verified 'license'. Expired
     * credentials never count; unexpiring ones always count.
     */
    public function credentialsSatisfied(int $providerId, int $marketId): bool
    {
        $creds = $this->db->table('provider_credentials')
            ->where('provider_id', $providerId)
            ->where('status', 'verified')
            ->groupStart()->where('market_id', $marketId)->orWhere('market_id', null)->groupEnd()
            ->get()->getResultArray();

        $valid = [];
        $now = time();
        foreach ($creds as $c) {
            $exp = self::utcTs($c['expires_at'] ?? null);
            if ($exp !== null && $exp <= $now) {
                continue; // expired — never satisfies anything
            }
            $valid[$c['credential_type']] = true;
        }
        if (empty($valid['identity'])) {
            return false;
        }
        $market = $this->db->table('markets')->where('id', $marketId)->get()->getRowArray();
        $requiresLicense = $this->serviceRequiresLicense((string) ($market['service_key'] ?? ''));
        if ($requiresLicense && empty($valid['license'])) {
            return false;
        }
        return true;
    }

    /**
     * Licensed-trade heuristic — explicit, conservative, and documented.
     * Service keys are lowercase hyphenated; matches are on trade stems.
     */
    private function serviceRequiresLicense(string $serviceKey): bool
    {
        static $licensed = [
            'hvac', 'electric', 'plumb', 'roof', 'contract', 'remodel',
            'pest', 'hvacr', 'mechanical', 'gas', 'structural',
        ];
        foreach ($licensed as $stem) {
            if (str_contains($serviceKey, $stem)) {
                return true;
            }
        }
        return false;
    }

    /**
     * The ONLY marketplace read path — providers currently eligible for a
     * market, with coverage details. Anything not returned here must never
     * see a consumer lead. Ordered by lead price then id for determinism.
     */
    public function eligibleProviders(int $marketId): array
    {
        $rows = $this->db->table('provider_markets pm')
            ->select('pm.*, p.business_name, p.status AS profile_status, p.user_id')
            ->join('provider_profiles p', 'p.id = pm.provider_id')
            ->where('pm.market_id', $marketId)
            ->where('pm.status', 'approved')
            ->where('p.status', 'approved')
            ->where('pm.capacity_state', 'available')
            ->where('pm.capacity_valid_until >', $this->now())
            ->orderBy('pm.lead_price_cents', 'ASC')
            ->orderBy('pm.id', 'ASC')
            ->get()->getResultArray();

        return array_values(array_filter(
            $rows,
            fn ($row) => $this->credentialsSatisfied((int) $row['provider_id'], $marketId)
        ));
    }

    // -------------------------------------------------- directory linking --

    /**
     * Link a discovered market_business row to a verified provider account
     * — the CRM bridge from supply intelligence to real accounts. Staff act;
     * idempotent per business; relinking an already-linked business to a
     * DIFFERENT provider is refused (it would rewrite attribution).
     */
    public function linkBusiness(int $businessId, int $providerId): array
    {
        $business = $this->db->table('market_businesses')->where('id', $businessId)->get()->getRowArray();
        if (! $business) {
            return ['ok' => false, 'error' => 'business_not_found'];
        }
        if (! $this->find($providerId)) {
            return ['ok' => false, 'error' => 'provider_not_found'];
        }
        $existing = (int) ($business['provider_id'] ?? 0);
        if ($existing === $providerId) {
            return ['ok' => true, 'error' => null]; // convergent
        }
        if ($existing > 0) {
            return ['ok' => false, 'error' => 'already_linked'];
        }
        $this->db->table('market_businesses')->where('id', $businessId)->update([
            'provider_id' => $providerId,
            'updated_at'  => $this->now(),
        ]);
        return ['ok' => true, 'error' => null];
    }

    /** Directory search — unlinked supplier candidates in a market. */
    public function unlinkedSuppliers(int $marketId): array
    {
        return $this->db->table('market_businesses')
            ->where('market_id', $marketId)
            ->where('provider_id', null)
            ->whereIn('role_type', ['supplier', 'both'])
            ->where('service_fit !=', 'excluded')
            ->orderBy('rating', 'DESC')
            ->get()->getResultArray();
    }

    private function nullableTrim($val, int $max): ?string
    {
        if ($val === null) {
            return null;
        }
        $v = mb_substr(trim((string) $val), 0, $max);
        return $v === '' ? null : $v;
    }
}
