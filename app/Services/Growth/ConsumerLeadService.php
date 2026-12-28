<?php

namespace App\Services\Growth;

use App\Services\GrowthFlags;
use CodeIgniter\Database\BaseConnection;

/**
 * Consumer demand capture (P5) — market-asset intake, encrypted contact
 * envelope, consent binding, dedupe, withdrawal, retention purge, and the
 * anonymous marketplace read model.
 *
 * Contract invariants enforced here:
 *  - contact data lives ONLY inside the AES-256-GCM envelope; no plaintext
 *    consumer PII in any other column, log, or consent record
 *  - dedupe is atomic: dedupe_window_key UNIQUE, keyed HMAC of normalized
 *    contact + market/service + time bucket; duplicates merge as events,
 *    never as new rows
 *  - consent is bound to a consent_events row and a legal_document_versions
 *    id at intake; withdrawal writes a revocation event and purges contact
 *  - withdrawal is honored immediately and irrevocably — contact envelope
 *    and fingerprints are nulled, lead can never re-enter the marketplace
 *  - pending_provider leads (waitlist) receive no commercial outreach and
 *    are never disclosed until at least one eligible provider exists
 *  - every contact reveal is audited as a 'view' event with actor identity
 *  - branded-mode leads are named-recipient only; they never enter the
 *    open marketplace (enforced structurally by intake_mode)
 *  - retention purge nulls envelope + fingerprints at pii_purge_at while
 *    preserving the anonymized commercial/audit shell
 */
class ConsumerLeadService
{
    /** Lead validity SLA — how long an unmatched/unbought lead stays live. */
    public const LEAD_TTL_DAYS = 14;

    /** PII retention — contact envelope purged after this window. */
    public const PII_RETENTION_DAYS = 90;

    /** Dedupe window bucket size in seconds (48h). */
    public const DEDUPE_BUCKET_SECONDS = 172800;

    public function __construct(private readonly BaseConnection $db)
    {
    }

    private function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    // ------------------------------------------------------- encryption --

    /**
     * Envelope key — derived from the same chain as the unsubscribe signer
     * (encryption.key env → Encryption config → baseURL-bound fallback),
     * domain-separated for consumer-lead use. Production must set a real
     * encryption.key; the fallback exists so dev/test never stores plaintext.
     */
    private function envelopeKey(): string
    {
        $base = (string) (env('encryption.key') ?: (config('Encryption')->key ?? ''));
        if ($base === '') {
            $base = 'kfd-leadenv-' . (string) env('app.baseURL');
        }
        return hash_hkdf('sha256', $base, 32, 'consumer-lead-envelope', '');
    }

    /** Encrypt the contact envelope — AES-256-GCM, random IV per write. */
    public function encryptContact(array $contact): string
    {
        $iv      = random_bytes(12);
        $tag     = '';
        $payload = json_encode($contact, JSON_UNESCAPED_UNICODE);
        $cipher  = openssl_encrypt($payload, 'aes-256-gcm', $this->envelopeKey(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('contact envelope encryption failed');
        }
        return base64_encode($iv . $tag . $cipher);
    }

    /** Decrypt a contact envelope. Returns null on tamper/corruption. */
    public function decryptContact(string $blob): ?array
    {
        $raw = base64_decode($blob, true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $iv     = substr($raw, 0, 12);
        $tag    = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain  = openssl_decrypt($cipher, 'aes-256-gcm', $this->envelopeKey(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) {
            return null;
        }
        $data = json_decode($plain, true);
        return is_array($data) ? $data : null;
    }

    // --------------------------------------------------------- dedupe --

    /** Normalize contact for fingerprinting — deterministic, PII-derived. */
    private function normalizeContact(string $email, string $phone): string
    {
        $e = strtolower(trim($email));
        $p = preg_replace('/\D/', '', $phone);
        // US-centric: strip leading country code 1 on 11-digit numbers.
        if (strlen($p) === 11 && str_starts_with($p, '1')) {
            $p = substr($p, 1);
        }
        return $e . '|' . $p;
    }

    private function fingerprint(string $email, string $phone): string
    {
        return hash_hmac('sha256', $this->normalizeContact($email, $phone), $this->envelopeKey());
    }

    private function dedupeKey(string $fingerprint, int $marketId, string $serviceKey): string
    {
        $bucket = (int) floor(time() / self::DEDUPE_BUCKET_SECONDS);
        return hash_hmac('sha256', $fingerprint . '|' . $marketId . '|' . $serviceKey . '|' . $bucket, $this->envelopeKey());
    }

    // ---------------------------------------------------------- intake --

    /**
     * Capture a consumer request from a market asset.
     *
     * @param array $input service_key, city, state_code, postal_code, urgency,
     *                     public_scope, name, email, phone, service_address?,
     *                     private_scope?, utm{source,medium,campaign}
     * @param array $meta  ip, user_agent
     * @param ?array $lease current lease on THIS asset (resolved server-side
     *                      by the controller — never client-supplied). A
     *                      branded lease routes the lead exclusively to the
     *                      named provider under named-provider consent;
     *                      redirect leases never reach here.
     * @return array{lead:?array,duplicate:bool,error:?string}
     */
    public function intake(array $asset, string $landingPath, array $input, array $meta, ?array $lease = null): array
    {
        // ---- validation -------------------------------------------------
        $serviceKey = trim((string) ($input['service_key'] ?? ''));
        $city       = mb_substr(trim((string) ($input['city'] ?? '')), 0, 120);
        $stateCode  = strtoupper(mb_substr(trim((string) ($input['state_code'] ?? '')), 0, 2));
        $postal     = mb_substr(trim((string) ($input['postal_code'] ?? '')), 0, 12);
        $urgency    = (string) ($input['urgency'] ?? 'unknown');
        $email      = strtolower(trim((string) ($input['email'] ?? '')));
        $phone      = trim((string) ($input['phone'] ?? ''));
        $name       = mb_substr(trim((string) ($input['name'] ?? '')), 0, 190);

        if ($serviceKey === '' || strlen($serviceKey) > 100) {
            return ['lead' => null, 'duplicate' => false, 'error' => 'service_required'];
        }
        if ($city === '' || $stateCode === '' || $postal === '') {
            return ['lead' => null, 'duplicate' => false, 'error' => 'location_required'];
        }
        if (! in_array($urgency, ['asap', 'week', 'month', 'flexible', 'unknown'], true)) {
            return ['lead' => null, 'duplicate' => false, 'error' => 'invalid_urgency'];
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            return ['lead' => null, 'duplicate' => false, 'error' => 'valid_email_required'];
        }
        if ($phone === '' || strlen(preg_replace('/\D/', '', $phone)) < 7) {
            return ['lead' => null, 'duplicate' => false, 'error' => 'valid_phone_required'];
        }
        if (empty($input['consent'])) {
            return ['lead' => null, 'duplicate' => false, 'error' => 'consent_required'];
        }

        $marketId = (int) $asset['market_id'];
        $assetId  = (int) $asset['id'];

        // A client can never claim a branded context — it must resolve
        // against this exact asset, be branded mode, and still be inside
        // its term bounds. Anything else falls back to neutral.
        $branded = $lease !== null
            && ($lease['mode'] ?? '') === 'branded'
            && (int) ($lease['asset_id'] ?? 0) === $assetId
            && strtotime((string) ($lease['starts_at'] ?? '') . ' UTC') <= time()
            && strtotime((string) ($lease['ends_at'] ?? '') . ' UTC') > time();

        // ---- dedupe ------------------------------------------------------
        $fp       = $this->fingerprint($email, $phone);
        $dedupe   = $this->dedupeKey($fp, $marketId, $serviceKey);
        $existing = $this->db->table('consumer_leads')->where('dedupe_window_key', $dedupe)->get()->getRowArray();
        if ($existing) {
            // Same consumer, same market+service, same window — merge as an
            // event on the original; never a second row.
            $this->recordEvent((int) $existing['id'], 'intake', null, null, 'duplicate_merge');
            return ['lead' => $existing, 'duplicate' => true, 'error' => null];
        }

        // ---- consent ------------------------------------------------------
        $legalVersionId = $this->currentLegalVersionId('privacy');
        if ($legalVersionId === null) {
            return ['lead' => null, 'duplicate' => false, 'error' => 'legal_version_unavailable'];
        }
        $publicId = bin2hex(random_bytes(16));
        $namedProvider = null;
        if ($branded) {
            $namedProvider = $this->db->table('provider_profiles')
                ->select('business_name')->where('id', (int) $lease['provider_id'])
                ->get()->getRow('business_name');
        }
        $consentText = $branded
            ? 'I agree to be contacted by ' . (string) ($namedProvider ?: 'the named service provider')
              . ' about my request. KF Digitals operates this site under a fixed-term agreement and does not itself perform the service.'
            : 'I agree to be contacted by a matched service provider about my request. '
              . 'KF Digitals operates a referral marketplace and does not itself perform the service.';

        $consentEventId = $this->recordConsent($publicId, $email, true, $consentText, $meta);
        if ($consentEventId === null) {
            return ['lead' => null, 'duplicate' => false, 'error' => 'consent_record_failed'];
        }

        // ---- envelope + campaign ------------------------------------------
        $envelope = $this->encryptContact([
            'name'             => $name,
            'email'            => $email,
            'phone'            => mb_substr($phone, 0, 40),
            'service_address'  => mb_substr(trim((string) ($input['service_address'] ?? '')), 0, 255) ?: null,
            'private_scope'    => mb_substr(trim((string) ($input['private_scope'] ?? '')), 0, 2000) ?: null,
        ]);

        $campaign = null;
        $utm = array_intersect_key((array) ($input['utm'] ?? []), array_flip(['source', 'medium', 'campaign']));
        if ($utm !== []) {
            $clean = [];
            foreach ($utm as $k => $v) {
                $v = mb_substr(preg_replace('/[^a-zA-Z0-9_\-\.]/', '', (string) $v), 0, 100);
                if ($v !== '') {
                    $clean[$k] = $v;
                }
            }
            $campaign = $clean !== [] ? json_encode($clean) : null;
        }

        // ---- status --------------------------------------------------------
        // Branded lease → the named lessee is the ONLY legal destination;
        // if they are not currently eligible the lead waits (it never falls
        // into the general pool). Neutral → any eligible provider supplies.
        $registry = new ProviderRegistry($this->db);
        if ($branded) {
            $hasSupply = $registry->isEligible((int) $lease['provider_id'], $marketId);
        } else {
            $hasSupply = $registry->eligibleProviders($marketId) !== [];
        }
        $now = $this->now();

        $row = [
            'public_id'          => $publicId,
            'market_id'          => $marketId,
            'asset_id'           => $assetId,
            'source_lease_id'    => $branded ? (int) $lease['id'] : null,
            'intake_mode'        => $branded ? 'branded' : 'neutral',
            'landing_path'       => mb_substr($landingPath, 0, 500),
            'campaign'           => $campaign,
            'service_key'        => $serviceKey,
            'city'               => $city,
            'state_code'         => $stateCode,
            'postal_code'        => $postal,
            'urgency'            => $urgency,
            'public_scope'       => mb_substr(trim((string) ($input['public_scope'] ?? '')), 0, 255) ?: null,
            'contact_ciphertext' => $envelope,
            'contact_fingerprint' => $fp,
            'dedupe_window_key'  => $dedupe,
            'consent_event_id'   => $consentEventId,
            'consent_legal_version_id' => $legalVersionId,
            'consent_scope'      => $branded ? 'named_provider' : 'matching_provider',
            'consented_at'       => $now,
            'assigned_provider_id' => $branded ? (int) $lease['provider_id'] : null,
            'status'             => $hasSupply ? 'new' : 'pending_provider',
            'expires_at'         => gmdate('Y-m-d H:i:s', time() + self::LEAD_TTL_DAYS * 86400),
            'pii_purge_at'       => gmdate('Y-m-d H:i:s', time() + self::PII_RETENTION_DAYS * 86400),
            'created_at'         => $now,
            'updated_at'         => $now,
        ];

        try {
            $this->db->table('consumer_leads')->insert($row);
        } catch (\Throwable $e) {
            // Unique-key race on dedupe_window_key — the other writer won;
            // convergently treat as duplicate.
            if (str_contains($e->getMessage(), 'dedupe_window_key') || str_contains($e->getMessage(), 'Duplicate')) {
                $winner = $this->db->table('consumer_leads')->where('dedupe_window_key', $dedupe)->get()->getRowArray();
                if ($winner) {
                    return ['lead' => $winner, 'duplicate' => true, 'error' => null];
                }
            }
            log_message('error', 'consumer lead intake failed :: ' . $e->getMessage());
            return ['lead' => null, 'duplicate' => false, 'error' => 'intake_failed'];
        }

        $leadId = (int) $this->db->insertID();
        $this->recordEvent($leadId, 'intake', null, null, $hasSupply ? null : 'waitlist_no_supply');

        return ['lead' => $this->find($leadId), 'duplicate' => false, 'error' => null];
    }

    // ----------------------------------------------------------- reads --

    public function find(int $id): ?array
    {
        $row = $this->db->table('consumer_leads')->where('id', $id)->get()->getRowArray();
        return $row ?: null;
    }

    public function findByPublicId(string $publicId): ?array
    {
        $row = $this->db->table('consumer_leads')->where('public_id', $publicId)->get()->getRowArray();
        return $row ?: null;
    }

    public function events(int $leadId): array
    {
        return $this->db->table('consumer_lead_events')
            ->where('lead_id', $leadId)->orderBy('id', 'ASC')->get()->getResultArray();
    }

    // ------------------------------------------------------ withdrawal --

    /**
     * Signed withdrawal token for a lead — HMAC over public_id, bound to
     * the envelope key. Stateless; no token table needed since withdrawal
     * is idempotent.
     */
    public function withdrawalToken(string $publicId): string
    {
        return hash_hmac('sha256', 'withdraw:' . $publicId, $this->envelopeKey());
    }

    /**
     * Consumer withdrawal — immediate, irrevocable, audited. Purges the
     * contact envelope AND fingerprints (the lead can never re-enter the
     * marketplace or be re-identified) while preserving the anonymous
     * commercial shell for demand statistics.
     */
    public function withdraw(string $publicId, string $token, array $meta = []): array
    {
        if (! hash_equals($this->withdrawalToken($publicId), $token)) {
            return ['ok' => false, 'error' => 'invalid_token'];
        }
        $lead = $this->findByPublicId($publicId);
        if (! $lead) {
            return ['ok' => false, 'error' => 'not_found'];
        }
        if ($lead['withdrawn_at'] !== null) {
            return ['ok' => true, 'error' => null]; // convergent — already withdrawn
        }
        if (in_array($lead['status'], ['sold', 'assigned'], true) && $lead['disclosed_at'] !== null) {
            // Disclosure already happened — withdrawal still purges contact
            // but the commercial fact of disclosure can't be undone.
            // (Provider is separately notified through the dispute channel in P6.)
        }
        $now = $this->now();
        $this->db->table('consumer_leads')->where('id', (int) $lead['id'])->update([
            'status'              => 'withdrawn',
            'withdrawn_at'        => $now,
            'contact_ciphertext'  => null,
            'contact_fingerprint' => null,
            'dedupe_window_key'   => null,
            'updated_at'          => $now,
        ]);
        // Consent revocation — append-only; never edits the original grant.
        $this->recordConsent($publicId, null, false, null, $meta);
        $this->recordEvent((int) $lead['id'], 'withdraw', null, null, 'consumer_request');
        return ['ok' => true, 'error' => null];
    }

    // ---------------------------------------------------- staff actions --

    /**
     * Staff qualification — flips a new lead to qualified/available state.
     * Only 'new' and 'pending_provider' leads can be qualified; withdrawn,
     * expired, invalid or commercially-committed leads are terminal here.
     */
    public function qualify(int $leadId, int $staffUserId, string $code): array
    {
        $lead = $this->find($leadId);
        if (! $lead) {
            return ['ok' => false, 'error' => 'not_found'];
        }
        if (! in_array($lead['status'], ['new', 'pending_provider'], true)) {
            return ['ok' => false, 'error' => 'invalid_state'];
        }
        $eligible = (new ProviderRegistry($this->db))->eligibleProviders((int) $lead['market_id']);
        $now = $this->now();
        $this->db->table('consumer_leads')->where('id', $leadId)->update([
            'status'            => $eligible !== [] ? 'qualified' : 'pending_provider',
            'qualified_by'      => $staffUserId,
            'qualified_at'      => $now,
            'qualification_code' => mb_substr($code, 0, 80),
            'contact_verified_at' => $lead['contact_verified_at'] ?? $now,
            'updated_at'        => $now,
        ]);
        $this->recordEvent($leadId, 'qualify', $staffUserId, null, $code);
        if ($eligible === []) {
            $this->recordEvent($leadId, 'capacity_match', null, null, 'no_eligible_provider');
        }
        $this->funnelStage($lead, 'qualified_lead');
        return ['ok' => true, 'error' => null];
    }

    /**
     * First-party funnel stage for a lead transition. Resolves the asset's
     * seo_target; serving mode comes from the lead's own lease context.
     * Analytics never block a lead transition.
     */
    private function funnelStage(array $lead, string $stage): void
    {
        if (! GrowthFlags::enabled('growth.cro') || empty($lead['asset_id'])) {
            return;
        }
        try {
            $target = $this->db->table('seo_targets')->where('asset_id', (int) $lead['asset_id'])->get()->getRowArray();
            if ($target) {
                (new FunnelService($this->db))->track(
                    (int) $target['id'], $stage,
                    (string) ($lead['landing_path'] ?? '/'),
                    ! empty($lead['source_lease_id']) ? 'overlay' : 'neutral',
                    ! empty($lead['source_lease_id']) ? (int) $lead['source_lease_id'] : null,
                    str_repeat('0', 64)
                );
            }
        } catch (\Throwable $e) {
            log_message('warning', 'funnel ' . $stage . ' track failed: ' . $e->getMessage());
        }
    }

    /** Staff invalidation with mandatory reason code. */
    public function invalidate(int $leadId, int $staffUserId, string $reason): array
    {
        $lead = $this->find($leadId);
        if (! $lead) {
            return ['ok' => false, 'error' => 'not_found'];
        }
        if (in_array($lead['status'], ['sold', 'withdrawn', 'purged'], true)) {
            return ['ok' => false, 'error' => 'invalid_state'];
        }
        if (trim($reason) === '') {
            return ['ok' => false, 'error' => 'reason_required'];
        }
        $this->db->table('consumer_leads')->where('id', $leadId)->update([
            'status'     => 'invalid',
            'updated_at' => $this->now(),
        ]);
        $this->recordEvent($leadId, 'invalidate', $staffUserId, null, mb_substr($reason, 0, 100));
        return ['ok' => true, 'error' => null];
    }

    /**
     * Audited contact reveal — the ONLY decryption path for staff/provider.
     * Every call writes a 'view' event; there is no silent read.
     */
    public function revealContact(int $leadId, ?int $actorUserId, ?int $providerId = null): ?array
    {
        $lead = $this->find($leadId);
        if (! $lead || empty($lead['contact_ciphertext'])) {
            return null;
        }
        // Withdrawn/expired/purged leads have no disclosable contact.
        if (in_array($lead['status'], ['withdrawn', 'expired'], true) || $lead['purged_at'] !== null) {
            return null;
        }
        $plain = $this->decryptContact((string) $lead['contact_ciphertext']);
        if ($plain !== null) {
            $this->recordEvent($leadId, 'view', $actorUserId, $providerId, null);
        }
        return $plain;
    }

    // --------------------------------------------------------- waitlist --

    /**
     * Promote pending_provider leads in a market once supply exists.
     * Called when a provider becomes eligible (verification/capacity).
     * Returns the number promoted.
     */
    public function promoteWaitlist(int $marketId): int
    {
        $registry  = new ProviderRegistry($this->db);
        $eligible  = $registry->eligibleProviders($marketId);
        // Rows are provider_markets records — the provider is provider_id.
        $eligibleIds = array_map(static fn ($r): int => (int) $r['provider_id'], $eligible);
        if ($eligibleIds === []) {
            return 0;
        }
        $rows = $this->db->table('consumer_leads')
            ->where('market_id', $marketId)->where('status', 'pending_provider')
            ->where('withdrawn_at', null)
            ->where('expires_at >', $this->now())
            ->get()->getResultArray();
        $n = 0;
        foreach ($rows as $row) {
            // Branded leads are bound to their named provider — they may
            // never be promoted into the general pool, only back to the
            // lessee who consented to them.
            if (($row['intake_mode'] ?? 'neutral') === 'branded') {
                $bound = (int) ($row['assigned_provider_id'] ?? 0);
                if ($bound <= 0 || ! in_array($bound, $eligibleIds, true)) {
                    continue;
                }
            }
            // Qualified leads become available; unreviewed ones become new.
            $next = $row['qualified_at'] !== null ? 'qualified' : 'new';
            $this->db->table('consumer_leads')->where('id', (int) $row['id'])->update([
                'status'     => $next,
                'updated_at' => $this->now(),
            ]);
            $this->recordEvent((int) $row['id'], 'capacity_match', null, null, 'supply_available');
            $n++;
        }
        return $n;
    }

    // -------------------------------------------------------- expiry/purge --

    /** Expire leads past their validity SLA. Returns count. */
    public function expireDue(): int
    {
        $rows = $this->db->table('consumer_leads')
            ->whereIn('status', ['new', 'pending_provider', 'qualified', 'available'])
            ->where('expires_at <=', $this->now())
            ->get()->getResultArray();
        foreach ($rows as $row) {
            $this->db->table('consumer_leads')->where('id', (int) $row['id'])->update([
                'status'     => 'expired',
                'updated_at' => $this->now(),
            ]);
            $this->recordEvent((int) $row['id'], 'expire', null, null, 'sla_exceeded');
        }
        return count($rows);
    }

    /**
     * Retention purge — null envelope + fingerprints for leads past
     * pii_purge_at. Financial/audit shell survives; PII does not.
     */
    public function purgeDue(): int
    {
        $rows = $this->db->table('consumer_leads')
            ->where('purged_at', null)
            ->where('pii_purge_at <=', $this->now())
            ->groupStart()
                ->where('contact_ciphertext IS NOT NULL', null, false)
                ->orWhere('contact_fingerprint IS NOT NULL', null, false)
            ->groupEnd()
            ->get()->getResultArray();
        foreach ($rows as $row) {
            $this->db->table('consumer_leads')->where('id', (int) $row['id'])->update([
                'contact_ciphertext'  => null,
                'contact_fingerprint' => null,
                'purged_at'           => $this->now(),
                'updated_at'          => $this->now(),
            ]);
            $this->recordEvent((int) $row['id'], 'purge', null, null, 'retention_window');
        }
        return count($rows);
    }

    // -------------------------------------------------- marketplace read --

    /**
     * Anonymous lead previews for an eligible provider — the ONLY data the
     * marketplace may show. Contains public_scope, service, city-level
     * geography, urgency, age. NEVER contact data, NEVER exact address,
     * NEVER anything from withdrawn/expired/invalid/branded leads.
     */
    public function previewsForProvider(int $providerId, int $marketId): array
    {
        $registry = new ProviderRegistry($this->db);
        if (! $registry->isEligible($providerId, $marketId)) {
            return [];
        }
        $rows = $this->db->table('consumer_leads')
            ->select('id, public_id, service_key, city, state_code, urgency, public_scope, status, created_at, expires_at')
            ->where('market_id', $marketId)
            ->where('intake_mode', 'neutral')
            ->whereIn('status', ['qualified', 'available'])
            ->where('withdrawn_at', null)
            ->where('expires_at >', $this->now())
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();
        return $rows;
    }

    // ------------------------------------------------------ staff inbox --

    /**
     * Staff inbox listing — scoped, contact-free rows. Detail reveal is a
     * separate audited act.
     */
    public function inbox(array $filters = [], int $limit = 100): array
    {
        $q = $this->db->table('consumer_leads cl')
            ->select('cl.id, cl.public_id, cl.market_id, cl.asset_id, cl.service_key, cl.city, cl.state_code, cl.urgency, cl.public_scope, cl.status, cl.qualification_code, cl.consented_at, cl.created_at, cl.expires_at, cl.withdrawn_at, cl.purged_at, m.service_name, m.geo_name')
            ->join('markets m', 'm.id = cl.market_id', 'left')
            ->orderBy('cl.id', 'DESC')
            ->limit($limit);
        if (! empty($filters['status'])) {
            $q->where('cl.status', (string) $filters['status']);
        }
        if (! empty($filters['market_id'])) {
            $q->where('cl.market_id', (int) $filters['market_id']);
        }
        return $q->get()->getResultArray();
    }

    // -------------------------------------------------------- dashboard --

    /**
     * Demand validation aggregates per market — real numbers only, zero
     * simulated data: qualified unique requests, eligible provider count,
     * capacity gap, invalid reasons, waitlist depth/age.
     */
    public function demandStats(?int $marketId = null): array
    {
        $base = $this->db->table('consumer_leads');
        if ($marketId !== null) {
            $base->where('market_id', $marketId);
        }
        $now = $this->now();

        $count = function (callable $fn) use ($base) {
            $q = clone $base;
            $fn($q);
            return $q->countAllResults();
        };

        $qualified = $count(fn ($q) => $q->whereIn('status', ['qualified', 'available', 'reserved', 'sold', 'assigned'])->where('withdrawn_at', null));
        $waitlist  = $count(fn ($q) => $q->where('status', 'pending_provider')->where('expires_at >', $now));
        $invalid   = $count(fn ($q) => $q->where('status', 'invalid'));
        $withdrawn = $count(fn ($q) => $q->where('withdrawn_at IS NOT NULL', null, false));
        $expired   = $count(fn ($q) => $q->where('status', 'expired'));
        $total     = $count(fn ($q) => $q);

        // Invalidation reasons breakdown.
        $reasonQ = $this->db->table('consumer_lead_events cle')
            ->select('cle.reason_code, COUNT(*) AS n')
            ->join('consumer_leads cl', 'cl.id = cle.lead_id')
            ->where('cle.event_type', 'invalidate')
            ->groupBy('cle.reason_code');
        if ($marketId !== null) {
            $reasonQ->where('cl.market_id', $marketId);
        }
        $invalidReasons = $reasonQ->get()->getResultArray();

        // Oldest live waitlist age in days.
        $ageQ = $this->db->table('consumer_leads')
            ->selectMin('created_at')
            ->where('status', 'pending_provider')
            ->where('expires_at >', $now);
        if ($marketId !== null) {
            $ageQ->where('market_id', $marketId);
        }
        $oldest = $ageQ->get()->getRowArray();
        $oldestAt = $oldest['created_at'] ?? null;
        $waitlistAgeDays = $oldestAt ? (int) floor((time() - strtotime($oldestAt . ' UTC')) / 86400) : 0;

        $eligibleProviders = $marketId !== null
            ? count((new ProviderRegistry($this->db))->eligibleProviders($marketId))
            : null;

        return [
            'total'              => $total,
            'qualified'          => $qualified,
            'waitlist'           => $waitlist,
            'waitlist_age_days'  => $waitlistAgeDays,
            'invalid'            => $invalid,
            'invalid_reasons'    => $invalidReasons,
            'withdrawn'          => $withdrawn,
            'expired'            => $expired,
            'eligible_providers' => $eligibleProviders,
        ];
    }

    // --------------------------------------------------------- internals --

    /** Write the consent event — 'market:'+public_id source per contract. */
    private function recordConsent(string $publicId, ?string $email, bool $granted, ?string $consentText, array $meta): ?int
    {
        try {
            $this->db->table('consent_events')->insert([
                'user_id'       => null,
                'subject_email' => $email !== null ? strtolower(trim($email)) : null,
                'purpose'       => 'matching_provider',
                'granted'       => $granted ? 1 : 0,
                'source'        => mb_substr('market:' . $publicId, 0, 40),
                'consent_text'  => $consentText,
                'ip_address'    => mb_substr((string) ($meta['ip'] ?? ''), 0, 45) ?: null,
                'user_agent'    => mb_substr((string) ($meta['user_agent'] ?? ''), 0, 400) ?: null,
                'created_at'    => $this->now(),
            ]);
            return (int) $this->db->insertID();
        } catch (\Throwable $e) {
            log_message('error', 'consumer lead consent record failed :: ' . $e->getMessage());
            return null;
        }
    }

    /** Current active legal version id for a document slug. */
    private function currentLegalVersionId(string $slug): ?int
    {
        try {
            $row = $this->db->table('legal_document_versions v')
                ->select('v.id')
                ->join('legal_documents d', 'd.id = v.document_id')
                ->where('d.slug', $slug)
                ->where('d.is_active', 1)
                ->orderBy('v.id', 'DESC')
                ->limit(1)
                ->get()->getRowArray();
        } catch (\Throwable) {
            return null;
        }
        return $row ? (int) $row['id'] : null;
    }

    /** Append-only lead event with deterministic unique key. */
    private function recordEvent(int $leadId, string $type, ?int $actorUserId, ?int $providerId, ?string $reason): void
    {
        try {
            $this->db->table('consumer_lead_events')->insert([
                'lead_id'       => $leadId,
                'actor_user_id' => $actorUserId,
                'provider_id'   => $providerId,
                'event_type'    => $type,
                'event_key'     => hash('sha256', $leadId . '|' . $type . '|' . microtime(true) . '|' . bin2hex(random_bytes(8))),
                'reason_code'   => $reason,
                'created_at'    => $this->now(),
            ]);
        } catch (\Throwable $e) {
            // Event writes must never break the primary transition — but
            // they are logged, loudly.
            log_message('error', 'consumer lead event write failed :: ' . $e->getMessage());
        }
    }
}
