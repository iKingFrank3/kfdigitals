<?php

namespace App\Controllers\Account;

use App\Services\PricingService;
use App\Services\SiteFeatures;

/**
 * /account/plan — plan & billing management.
 *
 *   plan/cycle change   existing Stripe sub → price swap (prorated);
 *                       no sub → Checkout Session in subscription mode
 *   billing-portal      Stripe Billing Portal (cards, invoices, cancel)
 *   services/checkout   one-time DFY service purchase
 *   upgrade-full        landing site → its full-site sibling template
 *
 * Portal purchases tag Checkout Session metadata with account_user_id +
 * kind — the webhook in CheckoutController applies them idempotently.
 */
class BillingController extends AccountBase
{
    /** GET /account/plan */
    public function index()
    {
        $pricing = new PricingService($this->db);
        $plan    = $this->features['plan'] ?? 'starter';
        $cycle   = (string) ($this->site['billing_cycle'] ?? 'monthly');

        $tplType = ($this->site['template_type'] ?? '') === 'full-site' ? 'full' : 'landing';
        $bought  = array_column($this->purchasedServices ?: [], 'slug');
        // purchased_services may hold bare slug strings (provisioned) or
        // {slug,…} objects (portal checkout) — normalize to slug list.
        $bought = array_map(static fn ($s) => is_array($s) ? (string) ($s['slug'] ?? '') : (string) $s, $bought);

        $fullTpl = $this->fullTemplate();

        // Pending cancellation? cancelled_at set + still 'active' means the
        // subscription ends at expires_at but access continues until then.
        $cancelUntil = null;
        if (! empty($this->user['stripe_subscription_id'])) {
            try {
                $subRow = $this->db->table('user_subscriptions')
                    ->where('user_id', (int) $this->user['id'])->where('status', 'active')
                    ->where('cancelled_at IS NOT NULL', null, false)
                    ->orderBy('id', 'DESC')->get(1)->getRowArray();
                if ($subRow) {
                    $cancelUntil = ! empty($subRow['expires_at'])
                        ? date('F j, Y', strtotime((string) $subRow['expires_at']))
                        : 'the end of your paid period';
                }
            } catch (\Throwable) {
            }
        }

        return $this->response->setBody($this->accountView('plan', [
            'plan'      => $plan,
            'cycle'     => $cycle,
            'plans'     => $pricing->plans(),
            'planRows'  => (new SiteFeatures($this->db))->plans(),
            'services'  => $pricing->services($tplType),
            'bought'    => $bought,
            'hasSub'    => ! empty($this->user['stripe_subscription_id']),
            'hasCard'   => ! empty($this->user['stripe_customer_id']),
            'fullTpl'   => $fullTpl,
            'fullPrice' => $fullTpl ? $pricing->templatePrice((int) $fullTpl['id']) : 0,
            'isLanding' => $tplType === 'landing',
            'purchases' => $this->purchases(),
            'cancelUntil' => $cancelUntil,
            'hosting'   => $this->db->tableExists('hosting_entitlements')
                ? (new \App\Services\Growth\DomainService($this->db))->activeHosting((int) $this->user['id'])
                : [],
        ], 'plan', 'Plan & Billing | KF Digitals'));
    }

    /** POST /account/plan/hosting/cancel — {entitlement_id}. T2.6: cancels
     *  hosting only — website ownership + export rights are untouched. */
    public function cancelHosting()
    {
        $id = (int) $this->request->getPost('entitlement_id');
        if ($id < 1) {
            return $this->bad('Missing entitlement', 422);
        }
        $r = (new \App\Services\Growth\DomainService($this->db))
            ->cancelHosting((int) $this->user['id'], $id);
        if (! $r['ok']) {
            return $this->bad($r['error'] === 'not_found' ? 'Entitlement not found' : 'Already ended', 404);
        }
        return $this->ok(['message' => 'Hosting cancelled — your website purchase and export rights are unaffected']);
    }

    /** POST /account/plan/quote — prices for a prospective selection. */
    public function quote()
    {
        $pricing = new PricingService($this->db);
        $plan    = strtolower((string) $this->request->getPost('plan'));
        $cycle   = $this->request->getPost('billing_cycle') === 'yearly' ? 'yearly' : 'monthly';
        $services = (array) $this->request->getPost('services');
        if (! $pricing->plan($plan)) {
            return $this->bad('Unknown plan', 422);
        }
        $lines   = [];
        $planCents = $pricing->planPrice($plan, $cycle);
        $lines[] = ['label' => ($pricing->plan($plan)['name'] ?? ucfirst($plan)) . ' plan', 'cents' => $planCents];

        $svcCents = 0;
        foreach ($services as $slug) {
            $s = $pricing->service((string) $slug, ($this->site['template_type'] ?? '') === 'full-site' ? 'full' : 'landing');
            if ($s) {
                $svcCents += (int) $s['price_cents'];
                $lines[] = ['label' => $s['name'], 'cents' => (int) $s['price_cents']];
            }
        }
        return $this->ok([
            'lines'      => array_map(fn ($l) => $l + ['price' => PricingService::dollars($l['cents'])], $lines),
            'plan_cents' => $planCents,
            'one_time_cents' => $svcCents,
            'total_cents'    => $planCents + $svcCents,
            'total'          => PricingService::dollars($planCents + $svcCents),
        ]);
    }

    /**
     * POST /account/plan/change — switch plan and/or billing cycle.
     * Paid+subscribed → in-place Stripe price swap. Free/no sub →
     * Checkout Session for the new subscription (no charge for starter).
     */
    public function change()
    {
        if (! $this->site) {
            return $this->bad('No site to bill', 404);
        }
        $pricing = new PricingService($this->db);
        $plan  = strtolower((string) $this->request->getPost('plan'));
        $cycle = $this->request->getPost('billing_cycle') === 'yearly' ? 'yearly' : 'monthly';
        $planRow = $pricing->plan($plan);
        if (! $planRow || ! in_array($plan, ['starter', 'business', 'pro'], true)) {
            return $this->bad('Unknown plan', 422);
        }

        $same = $plan === ($this->features['plan'] ?? 'starter') && $cycle === ($this->site['billing_cycle'] ?? 'monthly');
        if ($same) {
            return $this->ok(['message' => 'No change']);
        }

        $this->stripe();
        $subId = (string) ($this->user['stripe_subscription_id'] ?? '');

        if ($plan === 'starter' || ($subId === '' && (int) $pricing->planPrice($plan, $cycle) <= 0)) {
            // Moving to free: end billing at period end when a sub exists,
            // else just apply. Starter has no recurring charge.
            if ($subId !== '') {
                try {
                    \Stripe\Subscription::update($subId, ['cancel_at_period_end' => true]);
                } catch (\Throwable $e) {
                    log_message('error', 'Cancel-at-period-end failed :: ' . $e->getMessage());
                    return $this->bad('Could not update subscription', 502);
                }
                // Access-until-period-end (Subscription Terms §4): the
                // customer keeps paid features they already paid for. The
                // subscription.deleted webhook performs the downgrade at
                // period end — record the pending cancellation for the UI.
                try {
                    $this->db->table('user_subscriptions')
                        ->where('user_id', (int) $this->user['id'])->where('status', 'active')
                        ->update(['cancelled_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
                } catch (\Throwable) {
                }
                return $this->ok(['applied' => 'end_of_period', 'message' => 'Plan will downgrade at the end of your billing period']);
            }
            $this->applyPlan('starter', 'monthly', null);
            return $this->ok(['applied' => 'now']);
        }

        if ($subId !== '') {
            // Paid → paid: swap the subscription item's price.
            try {
                $priceId = $this->priceFor($planRow, $cycle);
                $sub = \Stripe\Subscription::retrieve($subId);
                $itemId = $sub->items->data[0]->id ?? null;
                if (! $itemId) {
                    throw new \RuntimeException('subscription has no items');
                }
                \Stripe\Subscription::update($subId, [
                    'cancel_at_period_end' => false,
                    'proration_behavior'   => 'create_prorations',
                    'items' => [['id' => $itemId, 'price' => $priceId]],
                    'metadata' => ['plan' => $plan, 'billing_cycle' => $cycle, 'account_user_id' => (string) $this->user['id']],
                ]);
            } catch (\Throwable $e) {
                log_message('error', 'Plan swap failed :: ' . $e->getMessage());
                return $this->bad('Could not change plan — try again or use the billing portal', 502);
            }
            $this->applyPlan($plan, $cycle, $subId);
            return $this->ok(['applied' => 'now']);
        }

        // No subscription → start one via Checkout.
        $base = rtrim((string) env('app.baseURL'), '/');
        try {
            $session = \Stripe\Checkout\Session::create(
                \App\Services\StripeCheckout::params([
                'mode'     => 'subscription',
                'customer' => $this->user['stripe_customer_id'] ?: null,
                'customer_email' => empty($this->user['stripe_customer_id']) ? $this->user['email'] : null,
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => ['name' => ($planRow['name'] ?? ucfirst($plan)) . ' plan'],
                        'unit_amount'  => (int) $pricing->planPrice($plan, $cycle),
                        'recurring'    => ['interval' => $cycle === 'yearly' ? 'year' : 'month'],
                    ],
                    'quantity' => 1,
                ]],
                'success_url' => $base . '/account/plan?upgraded=1',
                'cancel_url'  => $base . '/account/plan',
                'metadata'    => [
                    'account_user_id' => (string) $this->user['id'],
                    'kind'          => 'plan',
                    'plan'          => $plan,
                    'billing_cycle' => $cycle,
                ],
            ], $base . '/account/plan?upgraded=1'));
        } catch (\Throwable $e) {
            log_message('error', 'Plan checkout failed :: ' . $e->getMessage());
            return $this->bad('Could not start checkout', 502);
        }
        return $this->ok(\App\Services\StripeCheckout::response($session));
    }

    /**
     * POST /account/plan/cancel — self-service cancellation.
     *
     * Consumer-law shape: online, immediate, no retention steps, no fees.
     * Cancellation is scheduled at period end — the customer keeps the
     * paid access they already paid for, and the subscription.deleted
     * webhook performs the final downgrade. Confirmation email fires from
     * the subscription.updated webhook (cancel_at_period_end flip).
     */
    public function cancel()
    {
        $subId = (string) ($this->user['stripe_subscription_id'] ?? '');
        if ($subId === '') {
            return $this->bad('No active subscription to cancel', 422);
        }

        $this->stripe();
        try {
            $sub = \Stripe\Subscription::update($subId, ['cancel_at_period_end' => true]);
        } catch (\Throwable $e) {
            log_message('error', 'Self-service cancel failed :: ' . $e->getMessage());
            return $this->bad('Could not cancel — try again or email contact@kfdigitals.com', 502);
        }

        // Record the pending cancellation locally so the dashboard can show
        // "cancels on {date}". cancelled_at = request time; status flips to
        // 'cancelled' only when the webhook applies it at period end.
        $periodEnd = (int) ($sub->current_period_end ?? 0);
        $now = date('Y-m-d H:i:s');
        try {
            $row = $this->db->table('user_subscriptions')
                ->where('user_id', (int) $this->user['id'])->where('status', 'active')
                ->get()->getRowArray();
            if ($row) {
                $this->db->table('user_subscriptions')->where('id', (int) $row['id'])->update([
                    'cancelled_at' => $now,
                    'expires_at'   => $periodEnd > 0 ? date('Y-m-d H:i:s', $periodEnd) : null,
                    'updated_at'   => $now,
                ]);
            } else {
                $this->db->table('user_subscriptions')->insert([
                    'user_id' => (int) $this->user['id'],
                    'status'  => 'active',
                    'stripe_subscription_id' => $subId,
                    'started_at' => $now,
                    'cancelled_at' => $now,
                    'expires_at'   => $periodEnd > 0 ? date('Y-m-d H:i:s', $periodEnd) : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'cancel state write failed :: ' . $e->getMessage());
        }

        $until = $periodEnd > 0 ? date('F j, Y', $periodEnd) : 'the end of your paid period';
        return $this->ok([
            'applied' => 'end_of_period',
            'message' => 'Subscription canceled. You keep paid access until ' . $until . ' — confirmation email is on its way.',
        ]);
    }

    /**
     * POST /account/plan/resume — undo a pending cancellation before the
     * period ends. Symmetric with cancel: one click, instant, no friction.
     */
    public function resume()
    {
        $subId = (string) ($this->user['stripe_subscription_id'] ?? '');
        if ($subId === '') {
            return $this->bad('No subscription found', 422);
        }
        $this->stripe();
        try {
            \Stripe\Subscription::update($subId, ['cancel_at_period_end' => false]);
        } catch (\Throwable $e) {
            log_message('error', 'Resume failed :: ' . $e->getMessage());
            return $this->bad('Could not resume — try again or use the billing portal', 502);
        }
        try {
            $this->db->table('user_subscriptions')
                ->where('user_id', (int) $this->user['id'])->where('status', 'active')
                ->update(['cancelled_at' => null, 'updated_at' => date('Y-m-d H:i:s')]);
        } catch (\Throwable) {
        }
        return $this->ok(['applied' => 'now', 'message' => 'Cancellation undone — your subscription renews normally.']);
    }

    /** POST /account/billing-portal → Stripe Billing Portal URL. */
    public function billingPortal()
    {
        if (empty($this->user['stripe_customer_id'])) {
            return $this->bad('No billing account yet', 422);
        }
        $this->stripe();
        $base = rtrim((string) env('app.baseURL'), '/');
        try {
            $session = \Stripe\BillingPortal\Session::create([
                'customer'   => $this->user['stripe_customer_id'],
                'return_url' => $base . '/account/plan',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Billing portal failed :: ' . $e->getMessage());
            return $this->bad('Could not open the billing portal', 502);
        }
        return $this->ok(['url' => $session->url]);
    }

    /** POST /account/services/checkout — one-time DFY service purchase. */
    public function serviceCheckout()
    {
        if (! $this->site) {
            return $this->bad('No site', 404);
        }
        $pricing = new PricingService($this->db);
        $tplType = ($this->site['template_type'] ?? '') === 'full-site' ? 'full' : 'landing';
        $owned   = array_map(static fn ($s) => is_array($s) ? (string) ($s['slug'] ?? '') : (string) $s, $this->purchasedServices ?: []);

        $items = [];
        foreach ((array) $this->request->getPost('services') as $slug) {
            $slug = (string) $slug;
            if (in_array($slug, $owned, true)) {
                continue;
            }
            $s = $pricing->service($slug, $tplType);
            if ($s && (int) $s['price_cents'] > 0) {
                $items[] = $s;
            }
        }
        if ($items === []) {
            return $this->bad('Nothing new to buy', 422);
        }

        $this->stripe();
        $base = rtrim((string) env('app.baseURL'), '/');
        try {
            $session = \Stripe\Checkout\Session::create(
                \App\Services\StripeCheckout::params([
                'mode'     => 'payment',
                'customer' => $this->user['stripe_customer_id'] ?: null,
                'customer_email' => empty($this->user['stripe_customer_id']) ? $this->user['email'] : null,
                'line_items' => array_map(static fn ($s) => [
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => ['name' => $s['name']],
                        'unit_amount'  => (int) $s['price_cents'],
                    ],
                    'quantity' => 1,
                ], $items),
                'success_url' => $base . '/account/plan?service=1',
                'cancel_url'  => $base . '/account/plan',
                'metadata'    => [
                    'account_user_id' => (string) $this->user['id'],
                    'kind'          => 'services',
                    'services'      => implode(',', array_column($items, 'slug')),
                ],
            ], $base . '/account/plan?service=1'));
        } catch (\Throwable $e) {
            log_message('error', 'Service checkout failed :: ' . $e->getMessage());
            return $this->bad('Could not start checkout', 502);
        }
        return $this->ok(\App\Services\StripeCheckout::response($session));
    }

    /** POST /account/upgrade-full/checkout — landing → full-site swap. */
    public function upgradeCheckout()
    {
        if (! $this->site) {
            return $this->bad('No site', 404);
        }
        if (($this->site['template_type'] ?? '') !== 'landing-page') {
            return $this->bad('Already on a full-site template', 422);
        }
        $full = $this->fullTemplate();
        if (! $full) {
            return $this->bad('No full-site version of this template', 422);
        }
        $price = (new PricingService($this->db))->templatePrice((int) $full['id']);
        if ($price <= 0) {
            return $this->bad('Upgrade not available', 422);
        }

        $this->stripe();
        $base = rtrim((string) env('app.baseURL'), '/');
        try {
            $session = \Stripe\Checkout\Session::create(
                \App\Services\StripeCheckout::params([
                'mode'     => 'payment',
                'customer' => $this->user['stripe_customer_id'] ?: null,
                'customer_email' => empty($this->user['stripe_customer_id']) ? $this->user['email'] : null,
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => ['name' => 'Upgrade to ' . $full['name'] . ' (full site)'],
                        'unit_amount'  => $price,
                    ],
                    'quantity' => 1,
                ]],
                'success_url' => $base . '/account/plan?upgraded_full=1',
                'cancel_url'  => $base . '/account/plan',
                'metadata'    => [
                    'account_user_id' => (string) $this->user['id'],
                    'kind'          => 'upgrade_full',
                    'template_id'   => (string) $full['id'],
                    'template_slug' => (string) $full['slug'],
                ],
            ], $base . '/account/plan?upgraded_full=1'));
        } catch (\Throwable $e) {
            log_message('error', 'Upgrade checkout failed :: ' . $e->getMessage());
            return $this->bad('Could not start checkout', 502);
        }
        return $this->ok(\App\Services\StripeCheckout::response($session));
    }

    // ------------------------------------------------------------ helpers --

    /** Full-site sibling of the current landing template, or null. */
    private function fullTemplate(): ?array
    {
        if (! $this->site || ($this->site['template_type'] ?? '') !== 'landing-page') {
            return null;
        }
        $slug = (string) ($this->site['template_slug'] ?? '');
        if ($slug === '' || str_ends_with($slug, '-full')) {
            return null;
        }
        return $this->db->table('templates')
            ->where('slug', $slug . '-full')->where('is_active', 1)
            ->get()->getRowArray();
    }

    /** This customer's service_purchases rows, newest first. */
    /**
     * POST /account/services/intake — {purchase_id, notes, fields[]}
     * The brief a customer submits after buying a DFY service; moves the
     * purchase row status to 'requested' so ops can pick it up.
     */
    public function serviceIntake()
    {
        $pid = (int) $this->request->getPost('purchase_id');
        $row = $pid
            ? $this->db->table('service_purchases')->where('id', $pid)
                ->where('user_id', (int) $this->user['id'])->get()->getRowArray()
            : null;
        if (! $row) {
            return $this->bad('Purchase not found', 404);
        }
        if (! in_array((string) $row['status'], ['purchased', ''], true)) {
            return $this->bad('Brief already submitted for this service', 422);
        }

        $fields = [];
        foreach ((array) $this->request->getPost('fields') as $k => $v) {
            $k = preg_replace('/[^a-z0-9_]/', '', (string) $k);
            $v = mb_substr(trim((string) $v), 0, 2000);
            if ($k !== '' && $v !== '') {
                $fields[$k] = $v;
            }
        }
        $notes = mb_substr(trim((string) $this->request->getPost('notes')), 0, 2000);

        $this->db->table('service_purchases')->where('id', $pid)->update([
            'status'      => 'requested',
            'intake_json' => json_encode(['fields' => $fields, 'notes' => $notes], JSON_UNESCAPED_UNICODE),
            'intake_at'   => date('Y-m-d H:i:s'),
        ]);
        return $this->ok(['message' => 'Brief received — we\'ll be in touch within 1 business day']);
    }

    private function purchases(): array
    {
        try {
            return $this->db->table('service_purchases')
                ->where('user_id', (int) $this->user['id'])
                ->orderBy('id', 'DESC')->get(50)->getResultArray();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Apply a plan change locally (users + user_templates).
     * users.hosting_tier keeps the LEGACY slug for old-code gating;
     * user_templates.plan keeps the NEW slug.
     */
    private function applyPlan(string $plan, string $cycle, ?string $subId): void
    {
        $legacy = ['starter' => 'free', 'business' => 'pro', 'pro' => 'premium'][$plan] ?? 'free';
        $this->db->table('users')->where('id', (int) $this->user['id'])->update(array_filter([
            'hosting_tier'           => $legacy,
            'stripe_subscription_id' => $subId,
        ], static fn ($v) => $v !== null));
        $this->db->table('user_templates')->where('id', (int) $this->site['id'])->update([
            'plan'          => $plan,
            'billing_cycle' => $cycle,
        ]);
    }

    /**
     * Ensure a Stripe Price exists for (plan, cycle): reuse an active
     * Price on the plan's product with matching amount/interval, else
     * create one. The product row is created lazily and stored on
     * hosting_plans.stripe_product_id.
     */
    protected function priceFor(array $planRow, string $cycle): string
    {
        $pricing = new PricingService($this->db);
        $amount  = (int) $pricing->planPrice((string) $planRow['slug'], $cycle);
        if ($amount <= 0) {
            throw new \RuntimeException('free plan has no price');
        }
        $productId = (string) ($planRow['stripe_product_id'] ?? '');
        if ($productId === '') {
            $p = \Stripe\Product::create(['name' => 'KF Digitals — ' . ($planRow['name'] ?? ucfirst((string) $planRow['slug']))]);
            $productId = $p->id;
            $this->db->table('hosting_plans')->where('id', (int) $planRow['id'])->update(['stripe_product_id' => $productId]);
        }
        $interval = $cycle === 'yearly' ? 'year' : 'month';
        foreach (\Stripe\Price::all(['product' => $productId, 'active' => true, 'limit' => 50])->data as $price) {
            if ((int) $price->unit_amount === $amount
                && ($price->recurring->interval ?? '') === $interval) {
                return $price->id;
            }
        }
        return \Stripe\Price::create([
            'product'     => $productId,
            'unit_amount' => $amount,
            'currency'    => 'usd',
            'recurring'   => ['interval' => $interval],
        ])->id;
    }

    protected function stripe(): void
    {
        require_once ROOTPATH . 'vendor/autoload.php';
        \Stripe\Stripe::setApiKey(env('STRIPE_SECRET_KEY') ?: env('STRIPE_SECRET') ?: '');
    }
}
