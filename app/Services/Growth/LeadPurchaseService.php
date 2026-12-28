<?php

namespace App\Services\Growth;

use App\Services\GrowthFlags;
use CodeIgniter\Database\BaseConnection;

/**
 * Exclusive per-lead purchase — the heart of Phase 6.
 *
 * Contract rules (docs/growth/TASKS.md Phase 6 + acceptance matrix):
 *  - Reservation locks the lead row FOR UPDATE; exactly one in-flight order
 *    per lead. Two simultaneous buyers: one wins, the other is denied.
 *  - Price comes from the provider's coverage row (lead_price_cents), frozen
 *    into an immutable offer snapshot that never contains contact data.
 *  - On the verified paid event everything is revalidated — capacity,
 *    freshness, consent, match. Mismatch means review/refund, NEVER
 *    disclosure.
 *  - After disclosure a lead is never relisted, even if refunded.
 *  - Unpaid reservations expire and release the lead back to its prior
 *    state, with audit.
 */
class LeadPurchaseService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    /** Reservation hold minutes — configurable, owner-approved before launch. */
    private function holdMinutes(): int
    {
        return max(5, min(240, (int) (env('growth.leadHoldMinutes') ?: 30)));
    }

    // -------------------------------------------------------- reservation --

    /**
     * Reserve a lead for exclusive purchase; returns offer/order/token for
     * the Stripe session. Throws RuntimeException with a safe reason code.
     *
     * @return array{offer:array,order:array,token:string}
     */
    public function reserve(int $leadId, int $providerId, int $userId, int $acceptanceVersionId, array $evidence): array
    {
        $now = $this->now();
        $this->db->transStart();

        $locked = $this->db->query(
            'SELECT * FROM consumer_leads WHERE id = ? FOR UPDATE',
            [$leadId]
        )->getRowArray();

        if (! $locked) {
            return $this->refuse('lead_not_found');
        }
        if (! in_array($locked['status'], ['qualified', 'available'], true)) {
            return $this->refuse('lead_not_purchasable');
        }
        if (! empty($locked['withdrawn_at'])) {
            return $this->refuse('lead_withdrawn');
        }
        if (strtotime((string) $locked['expires_at']) <= time()) {
            return $this->refuse('lead_expired');
        }

        // One in-flight reservation per lead. An expired unpaid hold is
        // released inline so the new buyer can proceed.
        if (! empty($locked['reserved_order_id'])) {
            $expiredHold = ! empty($locked['reserved_until']) && strtotime((string) $locked['reserved_until']) <= time();
            $heldOrder   = $this->db->table('growth_orders')->where('id', $locked['reserved_order_id'])->get()->getRowArray();
            $heldPaid    = $heldOrder && in_array($heldOrder['status'], ['paid', 'fulfilled'], true);
            if ($heldPaid || ! $expiredHold) {
                return $this->refuse('lead_already_reserved');
            }
            $this->releaseLockedLead($leadId, $heldOrder, 'hold_expired_inline');
        }

        $registry = new ProviderRegistry($this->db);
        if (! $registry->isEligible($providerId, (int) $locked['market_id'])) {
            return $this->refuse('provider_not_eligible');
        }
        $coverage = $registry->coverageRow($providerId, (int) $locked['market_id']);
        $price    = (int) ($coverage['lead_price_cents'] ?? 0);
        if ($price <= 0) {
            return $this->refuse('lead_price_not_set');
        }

        $maxDaily = (int) ($coverage['max_leads_daily'] ?? 0);
        if ($maxDaily > 0) {
            $soldToday = (int) $this->db->table('consumer_leads')
                ->where('assigned_provider_id', $providerId)
                ->where('market_id', (int) $locked['market_id'])
                ->where('disclosed_at >=', date('Y-m-d 00:00:00'))
                ->countAllResults();
            if ($soldToday >= $maxDaily) {
                return $this->refuse('provider_capacity_exhausted');
            }
        }

        // Acceptance evidence FIRST — the order requires it and it must
        // predate any charge.
        $this->db->table('user_legal_acceptances')->insert([
            'user_id'      => $userId,
            'version_id'   => $acceptanceVersionId,
            'touchpoint'   => 'growth_lead_purchase',
            'method'       => 'checkbox',
            'consent_text' => 'Exclusive lead purchase: non-refundable after contact disclosure, subject to the marketplace terms accepted.',
            'ip_address'   => (string) ($evidence['ip'] ?? ''),
            'user_agent'   => mb_substr((string) ($evidence['user_agent'] ?? ''), 0, 400),
            'accepted_at'  => $now,
        ]);
        $acceptanceId = (int) $this->db->insertID();

        // Immutable offer — anonymous facts only, never contact data.
        $market  = $this->db->table('markets')->where('id', $locked['market_id'])->get()->getRowArray();
        $catalog = new GrowthCatalog($this->db);
        $issued  = $catalog->issueOffer([
            'purpose'          => 'exclusive_lead',
            'buyer_user_id'    => $userId,
            'provider_id'      => $providerId,
            'consumer_lead_id' => $leadId,
            'amount_cents'     => $price,
            'legal_version_id' => $acceptanceVersionId,
            'expires_at'       => date('Y-m-d H:i:s', time() + $this->holdMinutes() * 60),
            'approved_by'      => $userId,
        ], [
            'label'        => 'Exclusive lead — ' . (string) ($market['service_name'] ?? 'service') . ' in ' . (string) ($market['geo_name'] ?? 'market'),
            'service_key'  => (string) $locked['service_key'],
            'market_id'    => (int) $locked['market_id'],
            'prior_status' => (string) $locked['status'],
            'summary'      => [
                'city'       => (string) ($locked['city'] ?? ''),
                'state_code' => (string) ($locked['state_code'] ?? ''),
                'urgency'    => (string) ($locked['urgency'] ?? ''),
            ],
        ]);

        $offer  = $this->db->table('growth_offers')->where('id', $issued['offer_id'])->get()->getRowArray();
        $orders = new GrowthOrderService($this->db);
        $order  = $orders->createOrder($offer, $acceptanceId, $userId);

        $holdUntil = date('Y-m-d H:i:s', time() + $this->holdMinutes() * 60);
        $this->db->table('consumer_leads')->where('id', $leadId)->update([
            'status'               => 'reserved',
            'reserved_provider_id' => $providerId,
            'reserved_order_id'    => $order['id'],
            'reserved_until'       => $holdUntil,
            'updated_at'           => $now,
        ]);

        $this->leadEvent($leadId, 'reserve', [
            'actor_user_id' => $userId,
            'provider_id'   => $providerId,
            'order_id'      => (int) $order['id'],
            'reason_code'   => 'hold_' . $this->holdMinutes() . 'm',
        ]);

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new \RuntimeException('reservation_failed');
        }

        return ['offer' => $offer, 'order' => $order, 'token' => $issued['token']];
    }

    /** Roll back the open transaction and throw a safe refusal. */
    private function refuse(string $code): never
    {
        $this->db->transComplete();
        throw new \RuntimeException($code);
    }

    // -------------------------------------------------------- fulfillment --

    /**
     * Verified-payment fulfillment. Runs inside the webhook transaction.
     * Revalidates everything — mismatch parks the order in review and no
     * contact is ever disclosed.
     */
    public function fulfillPaidOrder(array $order, array $offer): void
    {
        $leadId = (int) ($offer['consumer_lead_id'] ?? 0);
        $lead   = $this->db->query('SELECT * FROM consumer_leads WHERE id = ? FOR UPDATE', [$leadId])->getRowArray();

        $fail = null;
        if (! $lead) {
            $fail = 'lead_missing';
        } elseif ((int) ($lead['reserved_order_id'] ?? 0) !== (int) $order['id']) {
            $fail = 'reservation_mismatch';
        } elseif (! empty($lead['withdrawn_at'])) {
            $fail = 'consent_withdrawn';
        } elseif (empty($lead['contact_ciphertext'])) {
            $fail = 'contact_unavailable';
        } elseif (strtotime((string) $lead['expires_at']) <= time()) {
            $fail = 'lead_expired_before_payment';
        } elseif ($lead['status'] !== 'reserved') {
            $fail = 'unexpected_lead_state';
        }

        if ($fail !== null) {
            $this->db->table('growth_orders')->where('id', $order['id'])->update([
                'status'        => 'review',
                'review_reason' => 'lead_revalidation_failed:' . $fail,
                'updated_at'    => $this->now(),
            ]);
            if ($lead) {
                $this->leadEvent($leadId, 'reconcile', [
                    'order_id'    => (int) $order['id'],
                    'provider_id' => (int) ($offer['provider_id'] ?? 0) ?: null,
                    'reason_code' => 'paid_revalidation_' . $fail,
                ]);
            }
            return;
        }

        $providerId = (int) ($offer['provider_id'] ?? 0);
        $now        = $this->now();

        // Exactly-once disclosure — guarded by the status transition and the
        // UNIQUE sold_order_id constraint.
        $this->db->table('consumer_leads')
            ->where('id', $leadId)
            ->where('status', 'reserved')
            ->update([
                'status'               => 'sold',
                'assigned_provider_id' => $providerId,
                'sold_order_id'        => $order['id'],
                'disclosed_at'         => $now,
                'reserved_until'       => null,
                'updated_at'           => $now,
            ]);
        if ((int) $this->db->affectedRows() !== 1) {
            throw new \RuntimeException('lead_disclosure_race');
        }

        $this->db->table('growth_orders')->where('id', $order['id'])->update([
            'status'       => 'fulfilled',
            'fulfilled_at' => $now,
            'updated_at'   => $now,
        ]);

        $this->leadEvent($leadId, 'sell', [
            'order_id'    => (int) $order['id'],
            'provider_id' => $providerId,
        ]);
        $this->leadEvent($leadId, 'disclose', [
            'order_id'    => (int) $order['id'],
            'provider_id' => $providerId,
        ]);

        // Funnel: a sold lead closes the measurement loop for the asset
        // that captured it.
        if (GrowthFlags::enabled('growth.cro') && ! empty($lead['asset_id'])) {
            try {
                $target = $this->db->table('seo_targets')->where('asset_id', (int) $lead['asset_id'])->get()->getRowArray();
                if ($target) {
                    (new FunnelService($this->db))->track(
                        (int) $target['id'], 'purchased_lead',
                        (string) ($lead['landing_path'] ?? '/'),
                        ! empty($lead['source_lease_id']) ? 'overlay' : 'neutral',
                        ! empty($lead['source_lease_id']) ? (int) $lead['source_lease_id'] : null,
                        str_repeat('0', 64)
                    );
                }
            } catch (\Throwable $e) {
                log_message('warning', 'funnel purchased_lead track failed: ' . $e->getMessage());
            }
        }
    }

    /**
     * Refund handling. Core invariant: a DISCLOSED lead is never relisted —
     * exclusivity is spent once the buyer saw the contact.
     */
    public function handleRefund(array $order, array $offer): void
    {
        $leadId = (int) ($offer['consumer_lead_id'] ?? 0);
        if ($leadId <= 0) {
            return;
        }
        $lead = $this->db->table('consumer_leads')->where('id', $leadId)->get()->getRowArray();
        if (! $lead) {
            return;
        }

        if (! empty($lead['disclosed_at'])) {
            $this->leadEvent($leadId, 'dispute', [
                'order_id'    => (int) $order['id'],
                'provider_id' => (int) ($lead['assigned_provider_id'] ?? 0) ?: null,
                'reason_code' => 'refund_after_disclosure_no_relist',
            ]);
            return;
        }

        if ($lead['status'] === 'reserved' && (int) ($lead['reserved_order_id'] ?? 0) === (int) $order['id']) {
            $this->db->transStart();
            $this->db->query('SELECT id FROM consumer_leads WHERE id = ? FOR UPDATE', [$leadId]);
            $this->releaseLockedLead($leadId, $order, 'refunded_before_disclosure');
            $this->db->transComplete();
        }
    }

    // ------------------------------------------------------------ release --

    /** Expire unpaid reservations — called by growth:lead-lifecycle. */
    public function releaseExpired(): int
    {
        $rows = $this->db->table('consumer_leads')
            ->where('status', 'reserved')
            ->where('reserved_until <=', $this->now())
            ->get()->getResultArray();

        $released = 0;
        foreach ($rows as $lead) {
            $order = ! empty($lead['reserved_order_id'])
                ? $this->db->table('growth_orders')->where('id', $lead['reserved_order_id'])->get()->getRowArray()
                : null;
            // Paid orders must never release — revalidation/review owns those.
            if ($order && in_array($order['status'], ['paid', 'fulfilled'], true)) {
                continue;
            }
            $this->db->transStart();
            $locked = $this->db->query('SELECT id, status, reserved_until FROM consumer_leads WHERE id = ? FOR UPDATE', [$lead['id']])->getRowArray();
            if ($locked && $locked['status'] === 'reserved' && strtotime((string) $locked['reserved_until']) <= time()) {
                $this->releaseLockedLead((int) $lead['id'], $order, 'hold_expired');
                $released++;
            }
            $this->db->transComplete();
        }
        return $released;
    }

    /** Shared release write — caller must hold the lead row lock. */
    private function releaseLockedLead(int $leadId, ?array $order, string $reason): void
    {
        $prior = 'available';
        if ($order) {
            $offer = $this->db->table('growth_offers')->where('id', $order['offer_id'])->get()->getRowArray();
            $snap  = $offer ? json_decode((string) $offer['snapshot'], true) : null;
            $cand  = (string) ($snap['facts']['prior_status'] ?? 'available');
            $prior = in_array($cand, ['qualified', 'available'], true) ? $cand : 'available';
        }

        $lead = $this->db->table('consumer_leads')->where('id', $leadId)->get()->getRowArray();
        if (! $lead) {
            return;
        }

        // Never resurrect withdrawn/expired leads into the marketplace —
        // they fall back to their terminal lifecycle instead.
        $restorable = empty($lead['withdrawn_at']) && strtotime((string) $lead['expires_at']) > time();
        $restored   = $restorable ? $prior : $lead['status'];

        $this->db->table('consumer_leads')->where('id', $leadId)->update([
            'status'               => $restored === 'reserved' ? 'expired' : $restored,
            'reserved_provider_id' => null,
            'reserved_order_id'    => null,
            'reserved_until'       => null,
            'updated_at'           => $this->now(),
        ]);

        if ($order) {
            $this->db->table('growth_orders')
                ->where('id', $order['id'])
                ->whereIn('status', ['pending', 'processing'])
                ->update(['status' => 'cancelled', 'updated_at' => $this->now()]);
        }

        $this->leadEvent($leadId, 'release', [
            'order_id'    => $order ? (int) $order['id'] : null,
            'provider_id' => (int) ($lead['reserved_provider_id'] ?? 0) ?: null,
            'reason_code' => $reason,
        ]);
    }

    // --------------------------------------------------------- disclosure --

    /**
     * Provider-facing purchased contact access. Only the assigned provider's
     * own user may read, only after fulfillment, and every read is audited.
     *
     * @return array{name:string,email:string,phone:string}|null
     */
    public function contactForBuyer(int $leadId, int $userId): ?array
    {
        $lead = $this->db->table('consumer_leads')->where('id', $leadId)->get()->getRowArray();
        if (! $lead || empty($lead['disclosed_at']) || empty($lead['contact_ciphertext'])) {
            return null;
        }
        $registry  = new ProviderRegistry($this->db);
        $profile   = $registry->findByUser($userId);
        if (! $profile || (int) ($lead['assigned_provider_id'] ?? 0) !== (int) $profile['id']) {
            return null;
        }

        $contact = (new ConsumerLeadService($this->db))->decryptContact((string) $lead['contact_ciphertext']);
        if ($contact === null) {
            return null;
        }

        $this->leadEvent($leadId, 'view', [
            'actor_user_id' => $userId,
            'provider_id'   => (int) $profile['id'],
            'order_id'      => (int) ($lead['sold_order_id'] ?? 0) ?: null,
        ]);

        return $contact;
    }

    // ------------------------------------------------------------- events --

    /**
     * Append-only lead event with deterministic idempotency key.
     *
     * INSERT IGNORE is deliberate: a caught duplicate-key exception still
     * sets transStatus=false on the connection and would poison whatever
     * transaction wraps this call (reservation, paid fulfillment, refund
     * release). IGNORE dedupes cleanly inside or outside a transaction.
     */
    private function leadEvent(int $leadId, string $type, array $extra = []): void
    {
        $key = hash('sha256', implode('|', [
            $leadId,
            $type,
            (string) ($extra['order_id'] ?? ''),
            (string) ($extra['reason_code'] ?? ''),
            (string) ($extra['provider_id'] ?? ''),
        ]));
        $this->db->query(
            'INSERT IGNORE INTO consumer_lead_events
                (lead_id, actor_user_id, provider_id, order_id, event_type, event_key, reason_code, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $leadId,
                $extra['actor_user_id'] ?? null,
                $extra['provider_id'] ?? null,
                $extra['order_id'] ?? null,
                $type,
                $key,
                $extra['reason_code'] ?? null,
                $this->now(),
            ]
        );
    }
}
