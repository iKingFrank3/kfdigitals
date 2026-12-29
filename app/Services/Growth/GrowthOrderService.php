<?php

namespace App\Services\Growth;

use CodeIgniter\Database\ConnectionInterface;

/**
 * Growth order lifecycle + Stripe integration.
 *
 * Contract rules (docs/growth/SCHEMA.md §4):
 *  - Uses the EXISTING stripe_events inbox with additive growth columns —
 *    no second webhook endpoint, no raw payload or card data anywhere.
 *  - Growth claims are durable: failures move to 'retry' with a next-attempt
 *    time and are replayed by growth:reconcile. Claims are never deleted —
 *    deleting is the legacy rollback behavior and applies to legacy events
 *    only.
 *  - Never mark an event 'done' until the durable paid-state and fulfillment
 *    writes have committed in the same transaction.
 *  - Payment ledger rows are keyed to actual Stripe object ids + action so
 *    duplicate deliveries collapse instead of double-counting. Payments
 *    positive, refunds/dispute debits negative.
 *  - Order status derives from verified Stripe data; the browser success URL
 *    is never evidence of payment.
 */
class GrowthOrderService
{
    private ConnectionInterface $db;

    /** Lock lifetime for one processing attempt (seconds). */
    private const LOCK_TTL = 120;

    /** Backoff schedule for retry attempts (seconds), indexed by attempt. */
    private const BACKOFF = [60, 300, 900, 3600, 21600];

    public function __construct(?ConnectionInterface $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    // ------------------------------------------------------- order setup --

    /**
     * Create the pending order bound to an accepted offer. Exactly one order
     * per offer is enforced by the UNIQUE key on growth_orders.offer_id —
     * a duplicate acceptance collapses instead of double-charging.
     *
     * @return array order row
     */
    public function createOrder(array $offer, int $acceptanceId, ?int $buyerUserId): array
    {
        $existing = $this->db->table('growth_orders')->where('offer_id', $offer['id'])->get()->getRowArray();
        if ($existing) {
            return $existing;
        }

        $now = $this->now();
        try {
            $this->db->table('growth_orders')->insert([
                'public_id'             => bin2hex(random_bytes(16)),
                'offer_id'              => $offer['id'],
                'buyer_user_id'         => $buyerUserId,
                'acceptance_id'         => $acceptanceId,
                'status'                => 'pending',
                'expected_amount_cents' => (int) $offer['amount_cents'],
                'currency'              => 'USD',
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);
        } catch (\Throwable) {
            // Concurrent acceptance — the unique key already did its job.
            $row = $this->db->table('growth_orders')->where('offer_id', $offer['id'])->get()->getRowArray();
            if ($row) {
                return $row;
            }
            throw new \RuntimeException('order creation failed');
        }

        return $this->db->table('growth_orders')->where('offer_id', $offer['id'])->get()->getRowArray();
    }

    /**
     * Create (or reuse) the Stripe Checkout session for a pending order.
     * Metadata carries growth_order_id — that is what routes the webhook to
     * growth handling instead of legacy provisioning.
     *
     * @return array{url:string,session_id:string}
     */
    public function createCheckoutSession(array $order, array $offer, string $buyerEmail): array
    {
        if (! empty($order['stripe_checkout_session_id'])) {
            // Idempotent retry — reuse the session if it is still open.
            try {
                $existing = \Stripe\Checkout\Session::retrieve($order['stripe_checkout_session_id']);
                if (($existing->status ?? '') === 'open') {
                    return ['url' => (string) $existing->url, 'session_id' => (string) $existing->id];
                }
            } catch (\Throwable) {
                // Fall through and mint a fresh session.
            }
        }

        $snapshot = json_decode((string) $offer['snapshot'], true) ?: [];
        $label    = (string) ($snapshot['facts']['label'] ?? ucfirst(str_replace('_', ' ', (string) $offer['purpose'])));
        $base     = rtrim((string) env('app.baseURL'), '/');
        $isSubscription = ($offer['purpose'] ?? '') === 'managed_seo';

        $priceData = [
            'currency'     => 'usd',
            'unit_amount'  => (int) $order['expected_amount_cents'],
            'product_data' => ['name' => 'KF Digitals — ' . $label],
        ];
        // managed_seo is a monthly subscription — the entitlement tracks
        // Stripe's recurring state, and cancellation comes through
        // customer.subscription.deleted (handled in processEvent).
        if ($isSubscription) {
            $priceData['recurring'] = ['interval' => 'month'];
        }

        $params = [
            'mode'           => $isSubscription ? 'subscription' : 'payment',
            'customer_email' => $buyerEmail !== '' ? $buyerEmail : null,
            'line_items'     => [[
                'quantity'   => 1,
                'price_data' => $priceData,
            ]],
            'success_url'    => $base . '/growth/order/success?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'     => $base . '/growth/order/cancelled',
            'metadata'       => [
                'growth_order_id' => (string) $order['id'],
                'growth_purpose'  => (string) $offer['purpose'],
            ],
        ];
        if ($isSubscription) {
            $params['subscription_data'] = [
                'metadata' => [
                    'growth_order_id' => (string) $order['id'],
                    'growth_purpose'  => (string) $offer['purpose'],
                ],
            ];
        } else {
            $params['payment_intent_data'] = [
                'metadata' => [
                    'growth_order_id' => (string) $order['id'],
                    'growth_purpose'  => (string) $offer['purpose'],
                ],
            ];
        }

        // Hosted checkout only in Phase 6 (owner decision) — embedded/link
        // modes are later, separately-flagged additions. StripeCheckout::params
        // is NOT used here: it converts to embedded ui_mode by default, which
        // returns no hosted URL and would break the redirect contract.
        $session = \Stripe\Checkout\Session::create($params);

        $this->db->table('growth_orders')->where('id', $order['id'])->update([
            'stripe_checkout_session_id' => (string) $session->id,
            'updated_at'                 => $this->now(),
        ]);

        return ['url' => (string) $session->url, 'session_id' => (string) $session->id];
    }

    // -------------------------------------------------- webhook plumbing --

    /**
     * Does this decoded Stripe event belong to growth commerce?
     * Detection order: explicit metadata on the object, then a DB match on
     * the checkout session id. Anything else stays legacy.
     */
    public function isGrowthEvent(object $event): bool
    {
        $obj = $event->data->object ?? null;
        if (! $obj) {
            return false;
        }
        $meta = $obj->metadata ?? null;
        if ($meta && (int) ($meta->growth_order_id ?? 0) > 0) {
            return true;
        }
        if (($event->type ?? '') === 'checkout.session.completed' && ! empty($obj->id)) {
            return $this->db->table('growth_orders')
                ->where('stripe_checkout_session_id', (string) $obj->id)
                ->countAllResults() > 0;
        }
        // charge.refunded / dispute events: growth metadata lives on the
        // PaymentIntent, NOT on the charge/dispute object itself — match the
        // order through its stored stripe_payment_intent_id instead.
        $pi = (string) ($obj->payment_intent ?? '');
        if ($pi !== '') {
            return $this->db->table('growth_orders')
                ->where('stripe_payment_intent_id', $pi)
                ->countAllResults() > 0;
        }
        // Subscription events (Phase 8 managed_seo): subscription objects
        // carry the id directly; invoices carry it on `subscription`.
        $type = (string) ($event->type ?? '');
        $subId = '';
        if (str_starts_with($type, 'customer.subscription.')) {
            $subId = (string) ($obj->id ?? '');
        } elseif (str_starts_with($type, 'invoice.')) {
            $subId = (string) ($obj->subscription ?? '');
        }
        if ($subId !== '') {
            return $this->db->table('growth_orders')
                ->where('stripe_subscription_id', $subId)
                ->countAllResults() > 0;
        }
        return false;
    }

    /**
     * Claim a growth event for processing. Returns the claim token when this
     * caller owns the lock, null when another worker holds it or the event is
     * terminal.
     */
    public function claim(string $eventId, string $type): ?string
    {
        $token = bin2hex(random_bytes(32));
        $now   = $this->now();
        $until = date('Y-m-d H:i:s', time() + self::LOCK_TTL);

        // The legacy dedupe insert at the top of webhook() already created
        // the row for fresh events. Ensure existence for replays of events
        // whose rows predate growth columns or were partially written.
        $row = $this->db->table('stripe_events')->where('event_id', $eventId)->get()->getRowArray();
        if (! $row) {
            try {
                $this->db->table('stripe_events')->insert([
                    'event_id'               => $eventId,
                    'type'                   => $type,
                    'growth_processing_state' => 'received',
                    'created_at'             => $now,
                ]);
            } catch (\Throwable) {
                // Lost the insert race — the winner owns processing.
                return null;
            }
        }

        // Atomic claim: transition from unclaimed states — 'legacy' rows are
        // fresh dedupe inserts that have not been growth-routed yet (the
        // webhook dedupe write predates classification). Terminal states
        // (done/dead) clear their locks so the expired-lock clause cannot
        // resurrect them.
        $this->db->table('stripe_events')
            ->where('event_id', $eventId)
            ->groupStart()
                ->whereIn('growth_processing_state', ['legacy', 'received', 'retry'])
                ->orWhere('growth_locked_until <', $now)
            ->groupEnd()
            ->update([
                'growth_processing_state' => 'processing',
                'growth_lock_token'       => $token,
                'growth_locked_until'     => $until,
                'growth_attempts'         => (int) ($row['growth_attempts'] ?? 0) + 1,
            ]);

        $check = $this->db->table('stripe_events')->where('event_id', $eventId)->get()->getRowArray();
        return ($check && $check['growth_lock_token'] === $token) ? $token : null;
    }

    /** Mark the event terminally done. Only valid while holding the claim. */
    public function markDone(string $eventId, string $claimToken, ?int $orderId = null, ?string $objectId = null): void
    {
        $this->db->table('stripe_events')
            ->where('event_id', $eventId)
            ->where('growth_lock_token', $claimToken)
            ->update([
                'growth_processing_state' => 'done',
                'growth_processed_at'     => $this->now(),
                'growth_lock_token'       => null,
                'growth_locked_until'     => null,
                'growth_error_code'       => null,
                'growth_order_id'         => $orderId,
                'growth_object_id'        => $objectId,
            ]);
    }

    /** Schedule a retry (or dead-letter after the backoff ladder). */
    public function markRetry(string $eventId, string $claimToken, string $errorCode): void
    {
        $row     = $this->db->table('stripe_events')->where('event_id', $eventId)->get()->getRowArray();
        $attempt = (int) ($row['growth_attempts'] ?? 1);
        $delay   = self::BACKOFF[min($attempt, count(self::BACKOFF)) - 1] ?? 21600;
        $dead    = $attempt >= count(self::BACKOFF) + 1;

        $this->db->table('stripe_events')
            ->where('event_id', $eventId)
            ->where('growth_lock_token', $claimToken)
            ->update([
                'growth_processing_state' => $dead ? 'dead' : 'retry',
                'growth_next_attempt_at'  => $dead ? null : date('Y-m-d H:i:s', time() + $delay),
                'growth_lock_token'       => null,
                'growth_locked_until'     => null,
                'growth_error_code'       => mb_substr($errorCode, 0, 100),
            ]);
    }

    /** Events due for replay — used by growth:reconcile. */
    public function dueForRetry(int $limit = 20): array
    {
        return $this->db->table('stripe_events')
            ->where('growth_processing_state', 'retry')
            ->where('growth_next_attempt_at <=', $this->now())
            ->orderBy('growth_next_attempt_at', 'ASC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    // ------------------------------------------------------- processing ---

    /**
     * Process one growth event end-to-end. Runs the fulfillment inside a DB
     * transaction so paid-state + fulfillment commit or roll back together;
     * the claim is only marked done after the commit succeeds.
     *
     * @return string 'done'|'retry'
     */
    public function process(object $event): string
    {
        $eventId = (string) ($event->id ?? '');
        $type    = (string) ($event->type ?? '');
        if ($eventId === '') {
            return 'done'; // nothing to dedupe against — drop
        }

        $claim = $this->claim($eventId, $type);
        if ($claim === null) {
            return 'done'; // owned elsewhere or terminal — webhook may 200
        }

        try {
            $orderId = null;
            $objectId = null;
            switch ($type) {
                case 'checkout.session.completed':
                    [$orderId, $objectId] = $this->processCheckoutCompleted($event->data->object);
                    break;
                case 'charge.refunded':
                    [$orderId, $objectId] = $this->processRefund($event->data->object);
                    break;
                case 'charge.dispute.created':
                    [$orderId, $objectId] = $this->processDisputeDebit($event->data->object);
                    break;
                case 'invoice.paid':
                    [$orderId, $objectId] = $this->processSubscriptionRenewal($event->data->object);
                    break;
                case 'customer.subscription.deleted':
                    [$orderId, $objectId] = $this->processSubscriptionEnd($event->data->object);
                    break;
                default:
                    // Known-growth but unhandled types are safe to drop: the
                    // authoritative state lives on the order and ledger.
                    $objectId = (string) ($event->data->object->id ?? '');
                    break;
            }
            $this->markDone($eventId, $claim, $orderId, $objectId);
            return 'done';
        } catch (\Throwable $e) {
            // A mid-transaction failure leaves the transaction open — roll it
            // back explicitly so the retry write below commits durably and
            // the paid/fulfillment partial work is fully undone. No-op when
            // the failure happened outside a transaction.
            $this->db->transRollback();
            log_message('error', 'growth webhook processing failed :: ' . $type . ' :: ' . $e->getMessage());
            $this->markRetry($eventId, $claim, get_class($e));
            return 'retry';
        }
    }

    /**
     * checkout.session.completed for a growth order:
     * verify amount/currency/session binding, mark paid, append the ledger
     * row and dispatch fulfillment — all in one transaction.
     *
     * @return array{0:int|null,1:string|null}
     */
    private function processCheckoutCompleted(object $session): array
    {
        $orderId = (int) ($session->metadata->growth_order_id ?? 0);
        $order   = $orderId > 0
            ? $this->db->table('growth_orders')->where('id', $orderId)->get()->getRowArray()
            : $this->db->table('growth_orders')->where('stripe_checkout_session_id', (string) $session->id)->get()->getRowArray();

        if (! $order) {
            throw new \RuntimeException('growth order not found for session ' . (string) ($session->id ?? '?'));
        }
        if (($order['stripe_checkout_session_id'] ?? '') !== (string) $session->id) {
            // A session we never issued claiming this order — fraud or mixup.
            $this->flagReview((int) $order['id'], 'session_mismatch');
            return [(int) $order['id'], (string) $session->id];
        }

        // Verification: amount + currency must match the immutable order.
        $paidTotal = (int) ($session->amount_total ?? -1);
        $currency  = strtolower((string) ($session->currency ?? ''));
        if ($paidTotal !== (int) $order['expected_amount_cents'] || $currency !== 'usd') {
            $this->flagReview((int) $order['id'], 'amount_or_currency_mismatch');
            return [(int) $order['id'], (string) $session->id];
        }
        if (($session->payment_status ?? '') !== 'paid') {
            // Session completed but unpaid (e.g. delayed methods) — nothing
            // to fulfill yet; a later event may complete it. Treat as done:
            // the order stays pending and reconcile can re-evaluate.
            return [(int) $order['id'], (string) $session->id];
        }

        $this->db->transStart();

        // Idempotent paid transition.
        if (! in_array($order['status'], ['paid', 'fulfilled'], true)) {
            $this->db->table('growth_orders')->where('id', $order['id'])->update([
                'status'                   => 'paid',
                'paid_at'                  => $this->now(),
                'stripe_payment_intent_id' => (string) ($session->payment_intent ?? '') ?: null,
                'stripe_customer_id'       => (string) ($session->customer ?? '') ?: null,
                'stripe_subscription_id'   => (string) ($session->subscription ?? '') ?: null,
                'updated_at'               => $this->now(),
            ]);
        } elseif (empty($order['stripe_subscription_id']) && ! empty($session->subscription)) {
            // Replay path: backfill the subscription id when the first
            // write predates the column.
            $this->db->table('growth_orders')->where('id', $order['id'])->update([
                'stripe_subscription_id' => (string) $session->subscription,
                'updated_at'             => $this->now(),
            ]);
        }

        $this->appendLedger(
            (int) $order['id'],
            'payment',
            (string) ($session->payment_intent ?? $session->id),
            (int) $order['expected_amount_cents'],
            'USD'
        );

        $order['status'] = 'paid';
        $this->fulfill($order);

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new \RuntimeException('growth fulfillment transaction failed');
        }

        return [(int) $order['id'], (string) $session->id];
    }

    /**
     * Idempotent ledger append. Duplicate deliveries collapse on the unique
     * (stripe_object_id, action) pair; the unique event_item_key is derived
     * deterministically so replays never mint parallel rows.
     *
     * INSERT IGNORE is deliberate: catching a duplicate-key exception still
     * sets transStatus=false on the connection, which would poison the
     * surrounding webhook transaction and force a rollback of legitimate
     * work. IGNORE dedupes without ever erroring.
     */
    public function appendLedger(int $orderId, string $action, string $stripeObjectId, int $amountCents, string $currency): bool
    {
        $now = $this->now();
        $this->db->query(
            'INSERT IGNORE INTO growth_payments
                (order_id, event_id, event_item_key, stripe_object_id, action, amount_cents, currency, occurred_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $orderId,
                mb_substr($stripeObjectId . ':' . $action, 0, 255),
                hash('sha256', $stripeObjectId . '|' . $action),
                mb_substr($stripeObjectId, 0, 255),
                $action,
                $amountCents,
                $currency,
                $now,
                $now,
            ]
        );
        return (int) $this->db->affectedRows() === 1;
    }

    /**
     * charge.refunded for a growth payment intent: negative ledger entries,
     * order status to refunded/partially_refunded. Disclosed leads are NEVER
     * relisted — the lead-purchase service handles its own refund rules.
     *
     * @return array{0:int|null,1:string|null}
     */
    private function processRefund(object $charge): array
    {
        $pi = (string) ($charge->payment_intent ?? '');
        if ($pi === '') {
            return [null, (string) ($charge->id ?? '')];
        }
        $order = $this->db->table('growth_orders')->where('stripe_payment_intent_id', $pi)->get()->getRowArray();
        if (! $order) {
            return [null, (string) ($charge->id ?? '')];
        }

        $refunds = $charge->refunds->data ?? [];
        $this->db->transStart();
        foreach ($refunds as $refund) {
            $amount = (int) ($refund->amount ?? 0);
            if ($amount > 0) {
                $this->appendLedger((int) $order['id'], 'refund', (string) $refund->id, -$amount, strtoupper((string) ($refund->currency ?? 'usd')));
            }
        }

        $net     = $this->netPaid((int) $order['id']);
        $status  = $net <= 0 ? 'refunded' : ($net < (int) $order['expected_amount_cents'] ? 'partially_refunded' : $order['status']);
        if (in_array($status, ['refunded', 'partially_refunded'], true)) {
            $this->db->table('growth_orders')->where('id', $order['id'])->update([
                'status' => $status, 'updated_at' => $this->now(),
            ]);
        }

        // Lead-specific refund rules (never relist disclosed leads).
        $offer = $this->db->table('growth_offers')->where('id', $order['offer_id'])->get()->getRowArray();
        if ($offer && $offer['purpose'] === 'exclusive_lead' && ! empty($offer['consumer_lead_id'])) {
            (new LeadPurchaseService($this->db))->handleRefund($order, $offer);
        }

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new \RuntimeException('refund processing transaction failed');
        }

        return [(int) $order['id'], (string) ($charge->id ?? '')];
    }

    /** Dispute debit: negative ledger + order flagged disputed. */
    private function processDisputeDebit(object $dispute): array
    {
        $pi = (string) ($dispute->payment_intent ?? '');
        $order = $pi !== ''
            ? $this->db->table('growth_orders')->where('stripe_payment_intent_id', $pi)->get()->getRowArray()
            : null;
        if (! $order) {
            return [null, (string) ($dispute->id ?? '')];
        }

        $amount = (int) ($dispute->amount ?? 0);
        $this->db->transStart();
        if ($amount > 0) {
            $this->appendLedger((int) $order['id'], 'dispute_debit', (string) $dispute->id, -$amount, strtoupper((string) ($dispute->currency ?? 'usd')));
        }
        $this->db->table('growth_orders')->where('id', $order['id'])->update([
            'status' => 'disputed', 'updated_at' => $this->now(),
        ]);
        $this->db->transComplete();

        return [(int) $order['id'], (string) ($dispute->id ?? '')];
    }

    /** Net paid cents across the order's ledger (payments minus refunds/debits). */
    public function netPaid(int $orderId): int
    {
        $row = $this->db->table('growth_payments')
            ->selectSum('amount_cents', 'net')
            ->where('order_id', $orderId)
            ->get()->getRowArray();
        return (int) ($row['net'] ?? 0);
    }

    private function flagReview(int $orderId, string $reason): void
    {
        $this->db->table('growth_orders')->where('id', $orderId)->update([
            'status'        => 'review',
            'review_reason' => mb_substr($reason, 0, 255),
            'updated_at'    => $this->now(),
        ]);
    }

    // ------------------------------------------------------ fulfillment ---

    /**
     * Dispatch fulfillment by offer purpose. Runs inside the caller's
     * transaction. Unknown/unimplemented purposes fail SAFE: the order is
     * paid but parked in review for staff — money is never silently accepted
     * without a fulfillment path.
     */
    private function fulfill(array $order): void
    {
        $offer = $this->db->table('growth_offers')->where('id', $order['offer_id'])->get()->getRowArray();
        if (! $offer) {
            throw new \RuntimeException('offer missing for order ' . $order['id']);
        }

        switch ($offer['purpose']) {
            case 'exclusive_lead':
                (new LeadPurchaseService($this->db))->fulfillPaidOrder($order, $offer);
                break;
            case 'website_package':
                (new WebsitePackageFulfillment($this->db))->fulfill($order, $offer);
                break;
            case 'asset_lease':
                (new LeaseService($this->db))->fulfillPaidOrder($order, $offer);
                break;
            case 'site_copy':
                (new SiteCopyService($this->db))->fulfillPaidOrder($order, $offer);
                break;
            case 'managed_seo':
                (new ManagedSeoFulfillment($this->db))->fulfillPaidOrder($order, $offer);
                break;
            case 'domain_registration':
            case 'domain_transfer':
            case 'domain_connect':
            case 'hosting_package':
                (new DomainFulfillment($this->db))->fulfillPaidOrder($order, $offer);
                break;
            default:
                // Unknown purpose on a paid order — park for staff review
                // rather than silently accepting money without fulfillment.
                $this->db->table('growth_orders')->where('id', $order['id'])->update([
                    'status'        => 'review',
                    'review_reason' => 'fulfillment_not_implemented:' . $offer['purpose'],
                    'updated_at'    => $this->now(),
                ]);
        }
    }

    /**
     * invoice.paid on a growth subscription — a managed_seo renewal.
     * Appends a ledger row for the recurring payment; the order's
     * 'fulfilled' status already carries the entitlement. The first
     * subscription invoice is also covered by checkout.session.completed —
     * the ledger's unique (stripe_object_id, action) dedupes any overlap.
     */
    private function processSubscriptionRenewal(object $invoice): array
    {
        $subId = (string) ($invoice->subscription ?? '');
        $order = $subId !== ''
            ? $this->db->table('growth_orders')->where('stripe_subscription_id', $subId)->get()->getRowArray()
            : null;
        if (! $order) {
            throw new \RuntimeException('growth order not found for subscription ' . ($subId !== '' ? $subId : '(missing)'));
        }
        if (! in_array($order['status'], ['paid', 'fulfilled'], true)) {
            $this->flagReview((int) $order['id'], 'renewal_on_unpaid_order');
            return [(int) $order['id'], (string) ($invoice->id ?? $subId)];
        }
        $amount = (int) ($invoice->amount_paid ?? 0);
        if ($amount > 0) {
            $this->appendLedger(
                (int) $order['id'],
                'payment',
                'in_' . (string) ($invoice->id ?? $subId),
                $amount,
                'USD'
            );
        }
        return [(int) $order['id'], (string) ($invoice->id ?? $subId)];
    }

    /**
     * customer.subscription.deleted — managed_seo entitlement ends. Pauses
     * the buyer's seo_target; the site, hosting, and the site's own
     * subscription are deliberately untouched.
     */
    private function processSubscriptionEnd(object $subscription): array
    {
        $subId = (string) ($subscription->id ?? '');
        $order = $subId !== ''
            ? $this->db->table('growth_orders')->where('stripe_subscription_id', $subId)->get()->getRowArray()
            : null;
        if (! $order) {
            throw new \RuntimeException('growth order not found for subscription ' . ($subId !== '' ? $subId : '(missing)'));
        }
        // Resolve the exact site this order entitled — never pause other
        // sites the same buyer may own under different orders.
        $offer   = $this->db->table('growth_offers')->where('id', (int) $order['offer_id'])->get()->getRowArray();
        $facts   = (array) ((json_decode((string) ($offer['snapshot'] ?? ''), true) ?: [])['facts'] ?? []);
        $siteId  = (int) ($facts['site_id'] ?? 0);
        $extUrl  = trim((string) ($facts['external_url'] ?? ''));
        if ($siteId > 0) {
            (new SeoService($this->db))->pauseSiteTarget($siteId);
        } elseif ($extUrl !== '') {
            (new SeoService($this->db))->pauseExternalTarget($extUrl);
        } else {
            // Snapshot lacked site_id — fall back to buyer-owned targets.
            $rows = $this->db->table('seo_targets')
                ->join('user_templates ut', 'ut.id = seo_targets.site_id', 'left')
                ->where('ut.user_id', (int) ($order['buyer_user_id'] ?? 0))
                ->select('seo_targets.site_id')
                ->get()->getResultArray();
            foreach ($rows as $row) {
                (new SeoService($this->db))->pauseSiteTarget((int) $row['site_id']);
            }
        }
        return [(int) $order['id'], $subId];
    }

    /** Order + joined offer + ledger, for staff/provider detail views. */
    public function orderDetail(int $orderId): ?array
    {
        $order = $this->db->table('growth_orders')->where('id', $orderId)->get()->getRowArray();
        if (! $order) {
            return null;
        }
        $order['offer']   = $this->db->table('growth_offers')->where('id', $order['offer_id'])->get()->getRowArray();
        $order['ledger']  = $this->db->table('growth_payments')->where('order_id', $orderId)->orderBy('occurred_at', 'ASC')->get()->getResultArray();
        $order['net_paid'] = $this->netPaid($orderId);
        return $order;
    }
}
