<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Fixed-term market asset leasing (Phase 7).
 *
 * Contract rules (docs/growth/TASKS.md Phase 7):
 *  - 3/6/12 CALENDAR months, explicit UTC start (inclusive) / end
 *    (exclusive) — no implicit auto-renew, ever. Renewal = a new quote.
 *  - Reservations take an asset row lock and reject any overlapping
 *    non-terminal lease — concurrent double-lease is structurally refused.
 *  - Activation requires BOTH the authoritative paid event AND the term
 *    start — a paid future lease is pending_activation until its clock.
 *  - The request-time resolver is the real enforcement: expiry is computed
 *    from term bounds on every request, so a dead cron can never extend a
 *    lease. Neutral fallback is the default state.
 *  - Redirect leases only serve a 302 to a staff-VERIFIED HTTPS domain
 *    controlled by the approved provider — re-verified on a bounded window,
 *    no path/query forwarding, no local intake while redirect is active.
 *  - Branded overlays are sanitized key-whitelisted content — provider name,
 *    tagline, public contact, service area, accent color. No scripts, no
 *    pixels, no fabricated reviews, no GBP claims.
 */
class LeaseService
{
    private BaseConnection $db;

    private const TERMS = [3, 6, 12];

    /** How long a redirect verification remains valid before re-check. */
    private const REDIRECT_VERIFY_DAYS = 30;

    /** Reservation hold before payment — generous for B2B checkout. */
    private const RESERVE_HOURS = 72;

    /** Overlay keys a provider may set — everything else is stripped. */
    private const OVERLAY_KEYS = [
        'provider_name', 'tagline', 'public_phone', 'public_email', 'service_area', 'accent_color',
    ];

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    private function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    // ------------------------------------------------------------ quoting --

    /**
     * Staff lease quote + reservation under the asset row lock.
     *
     * @param array $params asset_id, provider_id, mode, term_months,
     *                      amount_cents, starts_at (Y-m-d H:i:s UTC),
     *                      timezone, lead_inclusion, redirect_url?, staff_id
     * @return array{lease:?array,offer:?array,token:?string,error:?string}
     */
    public function quote(array $params): array
    {
        $assetId    = (int) ($params['asset_id'] ?? 0);
        $providerId = (int) ($params['provider_id'] ?? 0);
        $mode       = (string) ($params['mode'] ?? '');
        $months     = (int) ($params['term_months'] ?? 0);
        $amount     = (int) ($params['amount_cents'] ?? -1);
        $startsAt   = (string) ($params['starts_at'] ?? '');
        $timezone   = trim((string) ($params['timezone'] ?? 'UTC')) ?: 'UTC';
        $inclusion  = (string) ($params['lead_inclusion'] ?? 'included');
        $staffId    = (int) ($params['staff_id'] ?? 0);

        if ($assetId <= 0 || $providerId <= 0) {
            return $this->bad('asset_and_provider_required');
        }
        if (! in_array($mode, ['branded', 'redirect'], true)) {
            return $this->bad('invalid_mode');
        }
        if (! in_array($months, self::TERMS, true)) {
            return $this->bad('invalid_term');
        }
        if ($amount < 0) {
            return $this->bad('invalid_amount');
        }
        if ($mode === 'redirect' && $inclusion !== 'none') {
            return $this->bad('redirect_leads_none'); // schema CHECK mirrors this
        }
        if (! in_array($inclusion, ['included', 'none'], true)) {
            return $this->bad('invalid_lead_inclusion');
        }
        $startTs = strtotime($startsAt . ' UTC');
        if ($startTs === false) {
            return $this->bad('invalid_starts_at');
        }
        // Exclusive end: 3/6/12 CALENDAR months after start.
        $endsAt = gmdate('Y-m-d H:i:s', strtotime('+' . $months . ' months', $startTs));

        $registry = new ProviderRegistry($this->db);
        $provider = $registry->find($providerId);
        if (! $provider || $provider['status'] !== 'approved') {
            return $this->bad('provider_not_approved');
        }

        $legalVersionId = (int) ($params['legal_version_id'] ?? 0);
        if ($legalVersionId <= 0) {
            return $this->bad('legal_version_required');
        }

        $this->db->transStart();

        // Asset row lock — the only authority for overlap decisions.
        $asset = $this->db->query(
            'SELECT id, name, market_id, status FROM market_assets WHERE id = ? FOR UPDATE',
            [$assetId]
        )->getRowArray();
        if (! $asset) {
            $this->db->transComplete();
            return $this->bad('asset_not_found');
        }
        if (in_array($asset['status'], ['retired'], true)) {
            $this->db->transComplete();
            return $this->bad('asset_retired');
        }

        // Non-overlap: any non-terminal lease intersecting [start, end).
        $conflict = $this->db->table('asset_leases')
            ->where('asset_id', $assetId)
            ->whereIn('status', ['reserved', 'pending_activation', 'active'])
            ->where('starts_at <', $endsAt)
            ->where('ends_at >', gmdate('Y-m-d H:i:s', $startTs))
            ->countAllResults();
        if ($conflict > 0) {
            $this->db->transComplete();
            return $this->bad('lease_overlap');
        }

        $snapshotFacts = [
            'label'          => 'Market asset lease — ' . (string) ($asset['name'] ?? 'asset') . ' (' . $months . ' mo)',
            'mode'           => $mode,
            'term_months'    => $months,
            'starts_at'      => gmdate('Y-m-d H:i:s', $startTs),
            'ends_at'        => $endsAt,
            'timezone'       => $timezone,
            'lead_inclusion' => $inclusion,
            'provider_name'  => (string) ($provider['business_name'] ?? ''),
            'redirect_host'  => $mode === 'redirect' ? $this->hostOf((string) ($params['redirect_url'] ?? '')) : null,
        ];

        $catalog = new GrowthCatalog($this->db);
        $issued  = $catalog->issueOffer([
            'purpose'          => 'asset_lease',
            'provider_id'      => $providerId,
            'asset_id'         => $assetId,
            'amount_cents'     => $amount,
            'legal_version_id' => $legalVersionId,
            'expires_at'       => gmdate('Y-m-d H:i:s', time() + self::RESERVE_HOURS * 3600),
            'approved_by'      => $staffId,
        ], $snapshotFacts);

        $now = $this->now();
        $this->db->table('asset_leases')->insert([
            'asset_id'        => $assetId,
            'provider_id'     => $providerId,
            'offer_id'        => $issued['offer_id'],
            'mode'            => $mode,
            'term_months'     => $months,
            'timezone'        => mb_substr($timezone, 0, 64),
            'starts_at'       => gmdate('Y-m-d H:i:s', $startTs),
            'ends_at'         => $endsAt,
            'status'          => 'reserved',
            'reserved_until'  => gmdate('Y-m-d H:i:s', time() + self::RESERVE_HOURS * 3600),
            'lead_inclusion'  => $inclusion,
            'redirect_url'    => $mode === 'redirect' ? mb_substr((string) ($params['redirect_url'] ?? ''), 0, 2048) : null,
            'approved_by'     => $staffId,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        $leaseId = (int) $this->db->insertID();

        $this->lifecycle((int) $assetId, 'leased', 'staff', $staffId, [
            'lease_id' => $leaseId, 'mode' => $mode, 'months' => $months,
            'starts_at' => gmdate('Y-m-d H:i:s', $startTs), 'ends_at' => $endsAt,
        ]);

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            return $this->bad('lease_quote_failed');
        }

        return [
            'lease' => $this->db->table('asset_leases')->where('id', $leaseId)->get()->getRowArray(),
            'offer' => $this->db->table('growth_offers')->where('id', $issued['offer_id'])->get()->getRowArray(),
            'token' => $issued['token'],
            'error' => null,
        ];
    }

    private function bad(string $error): array
    {
        return ['lease' => null, 'offer' => null, 'token' => null, 'error' => $error];
    }

    // -------------------------------------------------------- fulfillment --

    /**
     * Verified-payment fulfillment for an asset_lease offer. Runs inside
     * the webhook transaction — the lease binds the order and becomes
     * pending_activation (future term) or active (term already started).
     */
    public function fulfillPaidOrder(array $order, array $offer): void
    {
        $lease = $this->db->query(
            'SELECT * FROM asset_leases WHERE offer_id = ? FOR UPDATE',
            [$offer['id']]
        )->getRowArray();

        if (! $lease) {
            throw new \RuntimeException('lease missing for offer ' . $offer['id']);
        }
        // Idempotent replay — order already bound.
        if (! empty($lease['order_id']) && (int) $lease['order_id'] === (int) $order['id']) {
            $this->db->table('growth_orders')->where('id', $order['id'])->update([
                'status' => 'fulfilled', 'fulfilled_at' => $this->now(), 'updated_at' => $this->now(),
            ]);
            return;
        }
        if (! in_array($lease['status'], ['reserved'], true)) {
            // Paid event for a lease that left reservation (cancelled,
            // expired hold, suspended) — park for staff refund review.
            $this->db->table('growth_orders')->where('id', $order['id'])->update([
                'status'        => 'review',
                'review_reason' => 'lease_not_reserved:' . $lease['status'],
                'updated_at'    => $this->now(),
            ]);
            return;
        }
        if (! empty($lease['order_id']) && (int) $lease['order_id'] !== (int) $order['id']) {
            $this->db->table('growth_orders')->where('id', $order['id'])->update([
                'status'        => 'review',
                'review_reason' => 'lease_order_conflict',
                'updated_at'    => $this->now(),
            ]);
            return;
        }

        $now     = $this->now();
        $started = strtotime($lease['starts_at'] . ' UTC') <= time();
        $status  = $started ? 'active' : 'pending_activation';

        $update = [
            'order_id'    => (int) $order['id'],
            'status'      => $status,
            'updated_at'  => $now,
        ];
        if ($started) {
            $update['activated_at'] = $now;
            // Publish any pre-approved overlay draft at activation.
            if (! empty($lease['overlay_draft']) && empty($lease['overlay_content'])) {
                $update['overlay_content'] = $lease['overlay_draft'];
                $update['overlay_hash']    = hash('sha256', (string) $lease['overlay_draft']);
            }
        }
        $this->db->table('asset_leases')->where('id', $lease['id'])
            ->where('status', 'reserved')
            ->update($update);
        if ((int) $this->db->affectedRows() !== 1) {
            throw new \RuntimeException('lease_activation_race');
        }

        $this->lifecycle((int) $lease['asset_id'], 'leased', 'system', null, [
            'lease_id' => (int) $lease['id'], 'status' => $status, 'order_id' => (int) $order['id'],
        ]);

        $this->db->table('growth_orders')->where('id', $order['id'])->update([
            'status' => 'fulfilled', 'fulfilled_at' => $now, 'updated_at' => $now,
        ]);
    }

    // -------------------------------------------------------- resolution --

    /**
     * The lease governing THIS request, right now — the only authority for
     * serving branded/redirect content. Expiry is evaluated from term
     * bounds per request, never from a cron-maintained flag.
     */
    public function currentForAsset(int $assetId): ?array
    {
        $now = $this->now();
        $lease = $this->db->table('asset_leases')
            ->where('asset_id', $assetId)
            ->where('status', 'active')
            ->where('starts_at <=', $now)
            ->where('ends_at >', $now)
            ->orderBy('starts_at', 'DESC')
            ->limit(1)
            ->get()->getRowArray();

        if (! $lease) {
            return null;
        }
        // Redirect mode additionally requires live verification — an
        // unverified or stale-verified redirect serves neutral, not the URL.
        if ($lease['mode'] === 'redirect'
            && ! $this->redirectCurrentlyValid($lease)) {
            $lease['redirect_blocked'] = true;
        }
        return $lease;
    }

    /** Redirect currently servable? Verified HTTPS, within validity window. */
    public function redirectCurrentlyValid(array $lease): bool
    {
        if (empty($lease['redirect_url']) || empty($lease['redirect_verified_at'])) {
            return false;
        }
        if (empty($lease['redirect_valid_until'])
            || strtotime($lease['redirect_valid_until'] . ' UTC') <= time()) {
            return false;
        }
        return $this->safeRedirectUrl((string) $lease['redirect_url']) !== null;
    }

    /** Canonical verified redirect target for serving (null when unsafe). */
    public static function redirectTarget(array $lease): ?string
    {
        $url = (string) ($lease['redirect_url'] ?? '');
        $self = new self();
        return $self->safeRedirectUrl($url);
    }

    /** Strict URL hygiene — https only, no userinfo, no query. */
    private function safeRedirectUrl(string $url): ?string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            return null;
        }
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query'])) {
            return null;
        }
        if (! preg_match('/^[a-z0-9][a-z0-9\-\.]{0,252}$/i', (string) $parts['host'])) {
            return null;
        }
        $path = isset($parts['path']) ? '/' . ltrim((string) $parts['path'], '/') : '/';
        // No traversal or double-encoding games in the verified target.
        if (str_contains($path, '..') || str_contains($path, '%')) {
            return null;
        }
        return 'https://' . strtolower((string) $parts['host']) . rtrim($path, '/');
    }

    private function hostOf(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);
        return is_string($host) ? strtolower($host) : null;
    }

    /**
     * Staff verification of a redirect target. Verification proof = the URL
     * host exactly matches the provider's verified profile website host —
     * no arbitrary destinations. Bounded validity window forces re-check.
     */
    public function verifyRedirect(int $leaseId, string $url, int $staffId): ?string
    {
        $lease = $this->db->table('asset_leases')->where('id', $leaseId)->get()->getRowArray();
        if (! $lease || $lease['mode'] !== 'redirect') {
            return 'not_a_redirect_lease';
        }
        $safe = $this->safeRedirectUrl($url);
        if ($safe === null) {
            return 'unsafe_redirect_url';
        }
        $provider = (new ProviderRegistry($this->db))->find((int) $lease['provider_id']);
        $expected = $provider ? $this->hostOf((string) ($provider['website_url'] ?? '')) : null;
        if ($expected === null || $this->hostOf($safe) !== $expected) {
            return 'redirect_host_not_verified_domain';
        }

        $now = $this->now();
        $this->db->table('asset_leases')->where('id', $leaseId)->update([
            'redirect_url'          => $safe,
            'redirect_verified_at'  => $now,
            'redirect_valid_until'  => gmdate('Y-m-d H:i:s', time() + self::REDIRECT_VERIFY_DAYS * 86400),
            'redirect_verified_by'  => $staffId,
            'updated_at'            => $now,
        ]);
        return null;
    }

    // --------------------------------------------------------- lifecycle --

    /** pending_activation leases whose term has started → active. */
    public function activateDue(): int
    {
        $rows = $this->db->table('asset_leases')
            ->where('status', 'pending_activation')
            ->where('starts_at <=', $this->now())
            ->get()->getResultArray();
        $n = 0;
        foreach ($rows as $lease) {
            // Paid orders only — activation authority is the paid event.
            $order = $this->db->table('growth_orders')->where('id', $lease['order_id'])->get()->getRowArray();
            if (! $order || ! in_array($order['status'], ['paid', 'fulfilled'], true)) {
                continue;
            }
            $update = ['status' => 'active', 'activated_at' => $this->now(), 'updated_at' => $this->now()];
            if (! empty($lease['overlay_draft']) && empty($lease['overlay_content'])) {
                $update['overlay_content'] = $lease['overlay_draft'];
                $update['overlay_hash']    = hash('sha256', (string) $lease['overlay_draft']);
            }
            $this->db->table('asset_leases')->where('id', $lease['id'])
                ->where('status', 'pending_activation')->update($update);
            if ((int) $this->db->affectedRows() === 1) {
                $n++;
            }
        }
        return $n;
    }

    /**
     * Expire leases past their exclusive end. The request-time resolver
     * already stops serving them — this writes the durable terminal state
     * + audit so dashboards and audits agree.
     */
    public function expireDue(): int
    {
        $rows = $this->db->table('asset_leases')
            ->whereIn('status', ['active', 'suspended'])
            ->where('ends_at <=', $this->now())
            ->get()->getResultArray();
        $n = 0;
        foreach ($rows as $lease) {
            $this->db->transStart();
            $this->db->table('asset_leases')->where('id', $lease['id'])
                ->whereIn('status', ['active', 'suspended'])
                ->update([
                    'status'      => 'expired',
                    'ended_at'    => $this->now(),
                    'end_reason'  => 'term_expired',
                    'updated_at'  => $this->now(),
                ]);
            $this->lifecycle((int) $lease['asset_id'], 'lease_expired', 'system', null, [
                'lease_id' => (int) $lease['id'], 'provider_id' => (int) $lease['provider_id'],
            ]);
            $this->db->transComplete();
            $n++;
        }
        return $n;
    }

    /** Release reservations whose payment never arrived. */
    public function cancelStaleReservations(): int
    {
        $rows = $this->db->table('asset_leases')
            ->where('status', 'reserved')
            ->where('reserved_until <=', $this->now())
            ->get()->getResultArray();
        $n = 0;
        foreach ($rows as $lease) {
            // If the order actually paid, leave it — fulfillment owns it.
            if (! empty($lease['order_id'])) {
                $order = $this->db->table('growth_orders')->where('id', $lease['order_id'])->get()->getRowArray();
                if ($order && in_array($order['status'], ['paid', 'fulfilled', 'review'], true)) {
                    continue;
                }
            }
            $this->db->table('asset_leases')->where('id', $lease['id'])
                ->where('status', 'reserved')
                ->update(['status' => 'cancelled', 'end_reason' => 'reservation_unpaid', 'ended_at' => $this->now(), 'updated_at' => $this->now()]);
            if ((int) $this->db->affectedRows() === 1) {
                $n++;
            }
        }
        return $n;
    }

    /** Staff suspension — immediately stops branded/redirect serving. */
    public function suspend(int $leaseId, int $staffId, string $reason): bool
    {
        $lease = $this->db->table('asset_leases')->where('id', $leaseId)->get()->getRowArray();
        if (! $lease || $lease['status'] !== 'active') {
            return false;
        }
        $this->db->table('asset_leases')->where('id', $leaseId)->where('status', 'active')->update([
            'status' => 'suspended', 'end_reason' => mb_substr('suspended:' . $reason, 0, 250), 'updated_at' => $this->now(),
        ]);
        $this->lifecycle((int) $lease['asset_id'], 'suspended', 'staff', $staffId, [
            'lease_id' => $leaseId, 'reason' => $reason,
        ]);
        return true;
    }

    /** Early end (mutual/agreed) — terminal, asset returns to neutral. */
    public function endEarly(int $leaseId, int $staffId, string $reason): bool
    {
        $lease = $this->db->table('asset_leases')->where('id', $leaseId)->get()->getRowArray();
        if (! $lease || ! in_array($lease['status'], ['active', 'suspended', 'pending_activation'], true)) {
            return false;
        }
        $this->db->table('asset_leases')->where('id', $leaseId)
            ->whereIn('status', ['active', 'suspended', 'pending_activation'])->update([
                'status' => 'ended', 'ended_at' => $this->now(),
                'end_reason' => mb_substr($reason, 0, 250), 'updated_at' => $this->now(),
            ]);
        $this->lifecycle((int) $lease['asset_id'], 'suspended', 'staff', $staffId, [
            'lease_id' => $leaseId, 'reason' => 'ended_early:' . $reason,
        ]);
        return true;
    }

    /**
     * Renewal reminders via the outbox — 14 and 3 days before term end.
     * Deterministic event keys mean the sweep is safe to run repeatedly.
     */
    public function renewalReminders(): int
    {
        $outbox = new Outbox($this->db);
        $n      = 0;
        foreach ([14, 3] as $days) {
            $lo = gmdate('Y-m-d H:i:s', time() + $days * 86400);
            $hi = gmdate('Y-m-d H:i:s', time() + ($days + 1) * 86400);
            $rows = $this->db->table('asset_leases')
                ->where('status', 'active')
                ->where('ends_at >=', $lo)->where('ends_at <', $hi)
                ->get()->getResultArray();
            foreach ($rows as $lease) {
                $id = $outbox->emit('lease.expiring', 'asset_lease', (int) $lease['id'], [
                    'lease_id'    => (int) $lease['id'],
                    'asset_id'    => (int) $lease['asset_id'],
                    'provider_id' => (int) $lease['provider_id'],
                    'ends_at'     => (string) $lease['ends_at'],
                    'days'        => $days,
                ], 'lease:' . $lease['id'] . ':expiry:' . $days . 'd');
                if ($id !== null) {
                    // Also surface in the work queue — renewals are human work.
                    (new WorkQueue($this->db))->create(
                        'renewal', 'asset_lease', (int) $lease['id'], null,
                        ['ends_at' => (string) $lease['ends_at'], 'days' => $days],
                        70, $lease['ends_at']
                    );
                    $n++;
                }
            }
        }
        return $n;
    }

    // ----------------------------------------------------------- overlay --

    /**
     * Provider saves overlay draft during the ACTIVE term. Whitelist keys,
     * strip tags, bound lengths — the overlay can never carry scripts,
     * tracking, review widgets, or contact-form HTML.
     */
    public function saveOverlayDraft(int $leaseId, int $providerUserId, array $overlay): ?string
    {
        $lease = $this->db->table('asset_leases')->where('id', $leaseId)->get()->getRowArray();
        if (! $lease) {
            return 'lease_not_found';
        }
        $provider = (new ProviderRegistry($this->db))->findByUser($providerUserId);
        if (! $provider || (int) $lease['provider_id'] !== (int) $provider['id']) {
            return 'not_your_lease';
        }
        if ($lease['mode'] !== 'branded') {
            return 'not_branded_lease';
        }
        if ($lease['status'] !== 'active' || strtotime($lease['ends_at'] . ' UTC') <= time()) {
            return 'lease_not_active';
        }

        $clean = [];
        foreach (self::OVERLAY_KEYS as $key) {
            if (! array_key_exists($key, $overlay)) {
                continue;
            }
            $v = trim(strip_tags((string) $overlay[$key]));
            if ($key === 'accent_color' && ! preg_match('/^#[0-9a-fA-F]{6}$/', $v)) {
                continue; // invalid color silently dropped — never inject CSS
            }
            if ($key === 'public_email' && $v !== '' && ! filter_var($v, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $clean[$key] = mb_substr($v, 0, $key === 'tagline' || $key === 'service_area' ? 255 : 120);
        }
        // The provider's VERIFIED business name is pinned server-side — the
        // overlay cannot rename the tenant into something unverified.
        $clean['provider_name'] = mb_substr((string) ($provider['business_name'] ?? ''), 0, 120);

        $this->db->table('asset_leases')->where('id', $leaseId)->update([
            'overlay_draft' => json_encode($clean, JSON_UNESCAPED_SLASHES),
            'updated_at'    => $this->now(),
        ]);
        return null;
    }

    /** Staff publishes the sanitized draft → live overlay content + hash. */
    public function publishOverlay(int $leaseId, int $staffId): ?string
    {
        $lease = $this->db->table('asset_leases')->where('id', $leaseId)->get()->getRowArray();
        if (! $lease) {
            return 'lease_not_found';
        }
        if ($lease['mode'] !== 'branded' || empty($lease['overlay_draft'])) {
            return 'no_overlay_draft';
        }
        $this->db->table('asset_leases')->where('id', $leaseId)->update([
            'overlay_content' => $lease['overlay_draft'],
            'overlay_hash'    => hash('sha256', (string) $lease['overlay_draft']),
            'updated_at'      => $this->now(),
        ]);
        return null;
    }

    /** Provider's own lease list for /account/rentals. */
    public function providerLeases(int $providerId): array
    {
        return $this->db->table('asset_leases l')
            ->select('l.*, a.name AS asset_name, m.service_name, m.city, m.state_code')
            ->join('market_assets a', 'a.id = l.asset_id', 'left')
            ->join('markets m', 'm.id = a.market_id', 'left')
            ->where('l.provider_id', $providerId)
            ->orderBy('l.created_at', 'DESC')
            ->get()->getResultArray();
    }

    public function find(int $leaseId): ?array
    {
        $row = $this->db->table('asset_leases')->where('id', $leaseId)->get()->getRowArray();
        return $row ?: null;
    }

    /** Append-only asset lifecycle audit. */
    private function lifecycle(int $assetId, string $event, string $actorType, ?int $actorId, array $details): void
    {
        if (! $this->db->tableExists('asset_lifecycle_events')) {
            return;
        }
        $this->db->table('asset_lifecycle_events')->insert([
            'asset_type'   => 'market_asset',
            'asset_id'     => $assetId,
            'event'        => $event,
            'actor_type'   => $actorType,
            'actor_id'     => $actorId,
            'details_json' => json_encode($details),
            'occurred_at'  => $this->now(),
        ]);
    }
}
