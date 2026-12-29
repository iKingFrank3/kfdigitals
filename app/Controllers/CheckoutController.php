<?php

namespace App\Controllers;

use App\Models\DraftModel;
use App\Services\PricingService;

/**
 * Itemized checkout for the funnel.
 *
 *  /checkout/{code}           order review — first place a real total appears
 *  /checkout/{code}/session   build Stripe Checkout Session (inline price_data,
 *                             subscription mode when recurring items exist)
 *  /checkout/success|cancel   return URLs
 *  /stripe/webhook            checkout.session.completed → create account,
 *                             publish site to the chosen web address, email.
 *
 * Inline price_data removes the hardcoded Stripe price IDs and the
 * deferred-subscription workaround in the legacy stripe_config/webhook.
 */
class CheckoutController extends BaseController
{
    private DraftModel $drafts;
    private PricingService $pricing;
    private $db;

    public function __construct()
    {
        $this->drafts  = new DraftModel();
        $this->pricing = new PricingService();
        $this->db      = \Config\Database::connect();
    }

    // -------------------------------------------------------------- show --

    /** /checkout/{code} — order review. */
    public function show(string $code)
    {
        $draft = $this->drafts->findByCode($code);
        if (! $draft || ! $this->drafts->isLive($draft)) {
            return $this->response->setBody(view('funnel/expired'))->setStatusCode(410);
        }
        if ($draft['status'] === 'paid') {
            return redirect()->to('/' . ($draft['web_address'] ?: ''));
        }

        try {
            $order = $this->orderFor($draft);
        } catch (\InvalidArgumentException $e) {
            log_message('error', 'Checkout order build failed :: ' . $e->getMessage());
            return $this->response->setBody(view('funnel/expired'))->setStatusCode(410);
        }

        $this->db->table('funnel_events')->insert([
            'draft_id' => $draft['id'], 'event' => 'checkout_viewed',
            'session_id' => \App\Services\SessionTag::id(),
            'variant'    => \App\Services\SessionTag::variant(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setBody(view('funnel/checkout', [
            'draft' => $draft,
            'order' => $order,
            'tpl'   => $this->db->table('templates')->where('id', $draft['template_id'])->get()->getRowArray(),
        ]));
    }

    // --------------------------------------------------- stripe session ---

    /** POST /checkout/{code}/session → {checkout_url}. */
    public function createSession(string $code)
    {
        $draft = $this->drafts->findByCode($code);
        if (! $draft || ! $this->drafts->isLive($draft)) {
            return $this->fail('Draft expired', 410);
        }

        try {
            $order = $this->orderFor($draft);
        } catch (\InvalidArgumentException $e) {
            return $this->fail('This template is no longer available', 410);
        }
        if ($order['one_time_cents'] <= 0) {
            return $this->fail('Order has nothing to charge — pick a template', 422);
        }

        require_once ROOTPATH . 'vendor/autoload.php';
        \Stripe\Stripe::setApiKey(env('STRIPE_SECRET_KEY') ?: env('STRIPE_SECRET') ?: '');

        $lineItems = [];
        foreach ($order['one_time'] as $item) {
            if (($item['cents'] ?? 0) <= 0) {
                continue; // discount summary rows aren't Stripe items
            }
            $lineItems[] = $this->priceDataItem($item, false);
        }
        foreach ($order['recurring'] as $item) {
            if ($item['cents'] <= 0) {
                continue; // free tier / promo note — nothing to bill
            }
            $lineItems[] = $this->priceDataItem($item, true);
        }

        $hasRecurring = array_sum(array_column($order['recurring'], 'cents')) > 0;
        $base = rtrim(env('app.baseURL'), '/');

        // ---- Compliance gate: affirmative consent BEFORE any charge ----
        // ROSCA/ARL: recurring charges require express informed consent.
        // The server recomputes the disclosure from the order — the client
        // checkbox is only the affirmative signal, never the evidence text.
        $termsAccept = (bool) $this->request->getPost('terms_accept');
        $billingAuth = (bool) $this->request->getPost('billing_authorize');
        if (! $termsAccept) {
            return $this->fail('Please agree to the Terms of Service to continue.', 422);
        }
        if ($hasRecurring && ! $billingAuth) {
            return $this->fail('Please authorize the recurring hosting payments to continue.', 422);
        }
        $this->recordCheckoutConsent($draft, $order, $hasRecurring);

        $params = [
                'mode'                => $hasRecurring ? 'subscription' : 'payment',
                'customer_email'      => $draft['email'] ?: null,
                'line_items'          => $lineItems,
                'success_url'         => $base . '/checkout/success?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url'          => $base . '/checkout/' . $draft['code'],
                'metadata'            => [
                    'draft_code'    => $draft['code'],
                    'draft_id'      => (string) $draft['id'],
                    'template_id'   => (string) $draft['template_id'],
                    'hosting_tier'  => $draft['hosting_tier'] ?? 'free',
                    'plan'          => $this->draftPlan($draft),
                    'billing_cycle' => $this->draftCycle($draft),
                    'web_address'   => $draft['web_address'] ?? '',
                    'addons'        => implode(',', (array) $draft['addons']),
                    'services'      => implode(',', $this->draftServices($draft)),
                    'lead_id'       => (string) ($draft['lead_id'] ?? ''),
                    'promo'         => (string) ($draft['promo'] ?? ''),
                ],
            ];
        // VA promo: free first month → Stripe trial (subscription mode only).
        if (($order['trial_days'] ?? 0) > 0 && $hasRecurring) {
            $params['subscription_data'] = ['trial_period_days' => (int) $order['trial_days']];
        }

        try {
            $session = \Stripe\Checkout\Session::create(
                \App\Services\StripeCheckout::params($params, $base . '/checkout/success?session_id={CHECKOUT_SESSION_ID}'));
        } catch (\Stripe\Exception\ApiErrorException $e) {
            log_message('error', 'Stripe session error :: ' . $e->getMessage());
            $this->db->table('funnel_events')->insert([
                'draft_id' => $draft['id'], 'event' => 'checkout_error',
                'session_id' => \App\Services\SessionTag::id(),
                'variant'    => \App\Services\SessionTag::variant(),
                'meta' => json_encode(['error' => $e->getMessage()]),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            return $this->fail('Payment error — please try again', 502);
        }

        $this->db->table('funnel_events')->insert([
            'draft_id' => $draft['id'], 'event' => 'checkout_started',
            'session_id' => \App\Services\SessionTag::id(),
            'variant'    => \App\Services\SessionTag::variant(),
            'meta' => json_encode(['session' => $session->id]), 'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Complete the evidence chain: consent row → the Stripe session it
        // authorized. Chargeback defense reads this join.
        try {
            if ($this->db->tableExists('billing_authorizations')) {
                $this->db->table('billing_authorizations')
                    ->where('draft_id', (int) $draft['id'])
                    ->where('stripe_session_id IS NULL', null, false)
                    ->update(['stripe_session_id' => mb_substr((string) $session->id, 0, 120)]);
            }
        } catch (\Throwable) {
        }

        return $this->response->setJSON(['success' => true] + \App\Services\StripeCheckout::response($session));
    }

    // ------------------------------------------------------ promo code ----

    /**
     * POST /checkout/{code}/promo — customer-entered promo code.
     * {promo: 'KF-…'} applies; empty string clears. The client sends the
     * code only — every discount is recomputed server-side on reload.
     */
    public function promo(string $code)
    {
        $draft = $this->drafts->findByCode($code);
        if (! $draft || ! $this->drafts->isLive($draft)) {
            return $this->fail('Draft expired', 410);
        }
        if ($draft['status'] === 'paid') {
            return $this->fail('Order already paid', 422);
        }

        $promo = strtoupper(trim((string) $this->request->getPost('promo')));

        // Empty input = remove the promo from this draft.
        if ($promo === '') {
            if (($draft['promo'] ?? null) !== null) {
                $this->drafts->update((int) $draft['id'], ['promo' => null]);
            }
            return $this->response->setJSON(['success' => true, 'message' => 'Promo removed']);
        }

        if (\App\Services\PromoService::lookup($promo) === null) {
            $this->db->table('funnel_events')->insert([
                'draft_id' => $draft['id'], 'event' => 'promo_rejected',
                'session_id' => \App\Services\SessionTag::id(),
                'variant'    => \App\Services\SessionTag::variant(),
                'meta' => json_encode(['code' => $promo]),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            return $this->fail('Invalid or expired promo code', 422);
        }

        // Customer-entered — promo_by_staff_id is cleared so attribution
        // stays honest (it only ever meant "a VA attached this").
        $this->drafts->update((int) $draft['id'], [
            'promo'             => $promo,
            'promo_by_staff_id' => null,
        ]);
        $this->db->table('funnel_events')->insert([
            'draft_id' => $draft['id'], 'event' => 'promo_applied',
            'session_id' => \App\Services\SessionTag::id(),
            'variant'    => \App\Services\SessionTag::variant(),
            'meta' => json_encode(['code' => $promo]),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['success' => true, 'message' => 'Promo applied']);
    }

    // ----------------------------------------------------- return urls ----

    /**
     * Resolve the buyer's OWN draft through the Stripe session metadata —
     * never a generic "latest paid draft" (that leaked other customers'
     * sites onto this page).
     */
    public function success()
    {
        $sessionId = (string) $this->request->getGet('session_id');
        $draft     = null;

        if ($sessionId !== '') {
            try {
                require_once ROOTPATH . 'vendor/autoload.php';
                \Stripe\Stripe::setApiKey(env('STRIPE_SECRET_KEY') ?: env('STRIPE_SECRET') ?: '');
                $session = \Stripe\Checkout\Session::retrieve($sessionId);
                $code    = (string) ($session->metadata->draft_code ?? '');
                if ($code !== '') {
                    $draft = $this->drafts->findByCode($code);
                }
            } catch (\Throwable $e) {
                log_message('error', 'Success-page session lookup failed :: ' . $e->getMessage());
            }
        }

        return $this->response->setBody(view('funnel/success', [
            'draft' => $draft,
            'paid'  => $draft && $draft['status'] === 'paid',
        ]));
    }

    /** GET /checkout/status/{code} — success-page poll for site readiness. */
    public function status(string $code)
    {
        $draft = $this->drafts->findByCode($code);
        if (! $draft) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false]);
        }
        $tier = $draft['hosting_tier'] ?? 'free';
        $base = rtrim(env('app.baseURL'), '/');
        $host = parse_url($base, PHP_URL_HOST) ?: 'kfdigitals.com';

        // Paid tiers resolve at the full host (handle.{base} for a pro
        // subdomain, the bare domain for premium or a Business buyer's
        // own domain) — same URL the welcome email builds.
        $fqdn = match (true) {
            DraftModel::isCustomDomain($draft) => strtolower((string) $draft['web_address']) ?: null,
            $tier === 'pro' && $draft['web_address'] !== ''
                => $draft['web_address'] . '.' . $host,
            default => null,
        };
        $url = $fqdn ? 'https://' . $fqdn
            : ($draft['web_address'] ? $base . '/' . $draft['web_address'] : null);

        // Activation ladder: provisioning → published → domain_pending →
        // live. The site is reachable at the free path as soon as it's paid;
        // paid tiers keep polling domain_requests until the vhost is done.
        $state = 'provisioning';
        if ($draft['status'] === 'paid') {
            $state = $tier === 'free' ? 'live' : 'published';
            if ($fqdn) {
                $req = $this->db->table('domain_requests')
                    ->select('status')
                    ->where('host', $fqdn)->where('action', 'create')
                    ->orderBy('id', 'desc')->limit(1)->get()->getRowArray();
                // No row → provisioned directly via uapi (live already).
                if ($req && $req['status'] !== 'done') {
                    $state = 'domain_pending';
                }
            }
        }

        return $this->response->setJSON([
            'success' => true,
            'status'  => $draft['status'],
            'state'   => $state,
            'url'     => $state === 'live' ? $url : null,
            'path_url' => $draft['web_address'] ? $base . '/' . $draft['web_address'] : null,
        ]);
    }

    public function cancel()
    {
        return redirect()->to('/templates');
    }

    // ------------------------------------------------------------ webhook --

    /**
     * POST /stripe/webhook — Stripe event endpoint.
     * checkout.session.completed → provision account + publish site.
     * Idempotent: skips drafts already marked paid.
     */
    public function webhook()
    {
        $payload = $this->request->getBody();
        $sig     = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
        $secret  = env('STRIPE_WEBHOOK_SECRET') ?: '';

        require_once ROOTPATH . 'vendor/autoload.php';

        try {
            if ($secret) {
                $event = \Stripe\Webhook::constructEvent($payload, $sig, $secret);
            } elseif (ENVIRONMENT !== 'production') {
                // Local/dev convenience only — unsigned payloads are never
                // accepted when a webhook secret is configured or in prod.
                $event = json_decode($payload);
            } else {
                throw new \RuntimeException('STRIPE_WEBHOOK_SECRET not configured');
            }
        } catch (\Throwable $e) {
            log_message('error', 'Webhook signature failed :: ' . $e->getMessage());
            return $this->response->setStatusCode(400)->setBody('bad signature');
        }

        $type = $event->type ?? '';

        // Durable dedupe — one claim per Stripe event id. A duplicate
        // delivery (Stripe retries, replays) hits the unique key and exits
        // before it can double-provision.
        $eventId = (string) ($event->id ?? '');
        if ($eventId !== '') {
            try {
                $this->db->table('stripe_events')->insert([
                    'event_id' => $eventId, 'type' => $type,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable) {
                return $this->response->setStatusCode(200)->setBody('duplicate event');
            }
        }

        try {
            // Growth commerce events are detected by order metadata / session
            // binding and processed with durable claim-retry semantics — they
            // NEVER fall through to legacy provisioning, and the legacy
            // delete-on-failure rollback below never applies to them (the
            // growth processor swallows its own failures into retry states).
            if ($eventId !== '') {
                $growth = new \App\Services\Growth\GrowthOrderService($this->db);
                if ($growth->isGrowthEvent($event)) {
                    $growth->process($event);
                    return $this->response->setStatusCode(200)->setBody('ok');
                }
            }

            if ($type === 'customer.subscription.deleted') {
                $sub = $event->data->object;
                $this->endSubscriptionByStripeId((string) ($sub->id ?? ''));
                return $this->response->setStatusCode(200)->setBody('ok');
            }

            // Plan changes made in the portal (price swap or Billing Portal):
            // sync the local plan + cycle from subscription metadata. Also
            // the cancellation-confirmation notice hook (cancel-at-period-
            // end flip is visible in previous_attributes).
            if ($type === 'customer.subscription.updated') {
                $sub = $event->data->object;
                $this->syncSubscription((string) ($sub->id ?? ''), $sub->metadata ?? null);
                $this->notifyCancellationScheduled($sub, $event->data->previous_attributes ?? null);
                return $this->response->setStatusCode(200)->setBody('ok');
            }

            // Trial-ending reminder — Stripe fires this ~3 days before the
            // first charge. Legal requirement in several states: remind
            // BEFORE charging after a free trial.
            if ($type === 'customer.subscription.trial_will_end') {
                $this->notifyTrialEnding($event->data->object);
                return $this->response->setStatusCode(200)->setBody('ok');
            }

            if ($type !== 'checkout.session.completed') {
                return $this->response->setStatusCode(200)->setBody('ignored');
            }

            $session = $event->data->object;

            // Portal checkouts (plan start, DFY services, landing→full) carry
            // account_user_id — apply them idempotently and stop here.
            $accountUser = (int) ($session->metadata->account_user_id ?? 0);
            if ($accountUser > 0) {
                $this->applyAccountPurchase($accountUser, $session);
                return $this->response->setStatusCode(200)->setBody('ok');
            }

            // /custom design requests — deposit or full payment.
            if (($session->metadata->kind ?? '') === 'custom_template') {
                $this->applyCustomRequest((int) ($session->metadata->request_id ?? 0), $session);
                return $this->response->setStatusCode(200)->setBody('ok');
            }

            $draftId = (int) ($session->metadata->draft_id ?? 0);
            $draft   = $this->drafts->find($draftId);

            if (! $draft) {
                return $this->response->setStatusCode(404)->setBody('draft not found');
            }
            if ($draft['status'] === 'paid') {
                return $this->response->setStatusCode(200)->setBody('already processed');
            }

            $this->provision($draft, $session);
            return $this->response->setStatusCode(200)->setBody('ok');
        } catch (\Throwable $e) {
            // Claim rollback — processing failed AFTER the dedupe row was
            // inserted. Delete the claim so Stripe's automatic retry can
            // reprocess the event instead of being deduped forever.
            if ($eventId !== '') {
                try {
                    $this->db->table('stripe_events')->where('event_id', $eventId)->delete();
                } catch (\Throwable) {
                    // Best effort — the failed claim still beats a duplicate provision.
                }
            }
            log_message('error', 'Webhook processing failed (claim rolled back) :: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setBody('processing failed');
        }
    }

    // --------------------------------------------------------- provision --

    /**
     * Paid: create the user account, publish the site, mark lead won,
     * attach add-ons, email welcome. Runs inside a transaction.
     */
    private function provision(array $draft, $session): void
    {
        $content = json_decode($draft['content'] ?: '{}', true) ?: [];
        // No pre-payment password — account gets a random, unknown hash and
        // the welcome email carries a single-use set-password link instead.
        $pw      = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        unset($content['_pw']); // legacy drafts may still carry the old stash
        // Legacy drafts carried the fictional template preset in content —
        // subtract it so nothing fictional gets published to user_templates.
        $tplSlugRow = $this->db->table('templates')->select('slug')->where('id', $draft['template_id'])->get()->getRowArray();
        if ($tplSlugRow && \App\Templates\Manifest::exists((string) $tplSlugRow['slug'])) {
            $content = \App\Templates\Schema::stripDemo(
                $content, \App\Templates\Manifest::preset((string) $tplSlugRow['slug'])
            );
        }
        $content['template_type'] = $this->db->table('templates')->select('template_type')->where('id', $draft['template_id'])->get()->getRow('template_type');

        $biz      = $content['brand']['name'] ?? $content['branding']['business_name'] ?? $content['meta']['business_name'] ?? 'customer';
        $username = $this->uniqueUsername($draft['web_address'] ?: $biz);
        $email    = $draft['email'] ?: ($session->customer_details->email ?? null);

        $tier = $draft['hosting_tier'] ?? 'free';
        $subId = is_string($session->subscription ?? null) ? $session->subscription : null;
        $baseHost = parse_url(env('app.baseURL'), PHP_URL_HOST) ?: 'kfdigitals.com';

        $this->db->transStart();

        // 1. User account. If the email already belongs to an account,
        //    attach the new site to it and refresh the Stripe linkage —
        //    never collide on the unique email and strand a paid checkout.
        $existing = $email
            ? $this->db->table('users')->select('id')->where('email', $email)->get()->getRowArray()
            : null;
        $setpwToken = null;
        if ($existing) {
            $userId = (int) $existing['id'];
            $this->db->table('users')->where('id', $userId)->update(array_filter([
                'hosting_tier' => $tier,
                'stripe_customer_id' => $session->customer ?? null,
                'stripe_subscription_id' => $subId,
            ], static fn ($v) => $v !== null));
        } else {
            $setpwToken = bin2hex(random_bytes(24)); // emailed, single-use
            $this->db->table('users')->insert([
                'username'     => $username,
                'email'        => $email,
                'password_hash' => $pw,
                'role'         => 'user',
                'first_name'   => $content['branding']['owner_name'] ?? $content['brand']['name'] ?? $biz,
                'phone'        => $content['brand']['phone'] ?? $content['contact']['phone'] ?? null,
                'hosting_tier' => $tier,
                'is_active'    => 1,
                'stripe_customer_id' => $session->customer ?? null,
                'stripe_subscription_id' => $subId,
                'set_password_hash'    => password_hash($setpwToken, PASSWORD_DEFAULT),
                'set_password_expires' => date('Y-m-d H:i:s', strtotime('+48 hours')),
            ]);
            $userId = (int) $this->db->insertID();
            $this->claimUsernameHost($username, $userId);
        }

        // Marketing consent is NOT implied by purchase — it stays exactly
        // as the customer set it in the builder. (Previously this forced
        // every purchaser onto the mailing list; removed for compliance.)
        // Instead: link pre-account clickwrap/billing evidence captured at
        // save + checkout onto the provisioned user so the record follows
        // the account forever.
        try {
            (new \App\Compliance\Services\ConsentRecorder())->linkToUser(
                $userId, $email, (int) $draft['id']
            );
        } catch (\Throwable $e) {
            log_message('error', 'consent link failed :: ' . $e->getMessage());
        }

        // 2. Publish the site — pro/premium get a resolvable host stored on
        //    domain so SiteController + the dashboard can find it.
        $domain = match (true) {
            DraftModel::isCustomDomain($draft)
                => strtolower(preg_replace('/^www\./', '', (string) $draft['web_address'])) ?: null,
            $tier === 'pro' => $username . '.' . $baseHost,
            default         => null,
        };
        $tplRow = [
            'user_id'      => $userId,
            'template_id'  => $draft['template_id'],
            'slug'         => $username,
            'content'      => json_encode($content),
            'status'       => 'published',
            'domain'       => $domain,
            'published_at' => date('Y-m-d H:i:s'),
        ];
        // New-model columns (added by TemplateEnginePricing migration).
        if ($this->db->fieldExists('plan', 'user_templates')) {
            $tplRow['plan']                = $this->draftPlan($draft);
            $tplRow['billing_cycle']       = $this->draftCycle($draft);
            $tplRow['opt_ins']             = json_encode(['blog', 'shop']);
            $tplRow['purchased_services']  = json_encode($this->draftServices($draft));
        }
        $this->db->table('user_templates')->insert($tplRow);
        $siteId = (int) $this->db->insertID();

        // 2b. Hosting subscription row — the dashboard + downgrade flow
        //     read user_subscriptions, so paid users must have one.
        $planSlug = $this->db->table('pricing_plans')->where('slug', 'hosting-' . $this->draftPlan($draft))->countAllResults()
            ? 'hosting-' . $this->draftPlan($draft)
            : 'hosting-' . $tier;
        $planId = $this->db->table('pricing_plans')
            ->select('id')->where('slug', $planSlug)->get()->getRow('id');
        if ($planId) {
            $this->db->table('user_subscriptions')->insert([
                'user_id'                => $userId,
                'plan_id'                => (int) $planId,
                'status'                 => 'active',
                'stripe_subscription_id' => $subId,
                'started_at'             => date('Y-m-d H:i:s'),
            ]);
        }

        // 3. Add-ons — skip entirely when none were picked (whereIn([]) returns false)
        $addonSlugs = (array) json_decode($draft['addons'] ?: '[]');
        $addonRows  = $addonSlugs
            ? $this->db->table('addons')->whereIn('slug', $addonSlugs)->get()->getResultArray()
            : [];
        foreach ($addonRows as $a) {
            $this->db->table('user_addons')->insert([
                'user_id' => $userId, 'addon_id' => $a['id'], 'status' => 'active',
                'started_at' => date('Y-m-d H:i:s'),
            ]);
        }

        // 4. Lead → won
        if ($draft['lead_id']) {
            $this->db->table('leads')->where('id', $draft['lead_id'])->update([
                'lead_status' => 'won', 'funnel_stage' => 'won',
                'username'    => $username,
            ]);
        }

        // 4b. Sales→build handoff: the lead's owner VA becomes the
        //     build VA (auto-assign on conversion) and gets a
        //     production task. Unique (user_id, draft_id) makes Stripe
        //     retries exactly-once; no owner → unassigned queue row.
        if ($this->db->tableExists('production_tasks')) {
            $ownerVa = null;
            if ($draft['lead_id'] && $this->db->fieldExists('owner_va_id', 'leads')) {
                $ownerVa = $this->db->table('leads')->select('owner_va_id')
                    ->where('id', $draft['lead_id'])->get()->getRow('owner_va_id');
                $ownerVa = $ownerVa ? (int) $ownerVa : null;
            }
            try {
                $this->db->table('production_tasks')->insert([
                    'user_id'    => $userId,
                    'site_id'    => $siteId,
                    'draft_id'   => (int) $draft['id'],
                    'va_id'      => $ownerVa,
                    'title'      => 'Build site — ' . mb_substr((string) $biz, 0, 200),
                    'status'     => 'pending',
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) {
                // Duplicate (user_id, draft_id) — a retried event. The
                // task already exists; keep provisioning idempotent.
                log_message('info', 'production task insert skipped :: ' . $e->getMessage());
            }
            if ($ownerVa && $this->db->tableExists('va_user_assignments')) {
                $this->db->table('va_user_assignments')->ignore(true)->insert([
                    'va_id'       => $ownerVa,
                    'user_id'     => $userId,
                    'assigned_by' => null,
                ]);
            }
        }

        // 5. Draft → paid
        $this->drafts->update($draft['id'], ['status' => 'paid']);

        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            log_message('critical', 'Provisioning failed for draft ' . $draft['id'] . ' — session ' . ($session->id ?? '?'));
            throw new \RuntimeException('provision failed');
        }

        // Promo redemption — one row per paid session; the unique
        // stripe_session_id makes webhook retries exactly-once. Wrapped
        // so tracking can never fail provisioning.
        $promoUsed = (string) ($session->metadata->promo ?? '');
        if ($promoUsed !== '') {
            try {
                $promoRow = \App\Services\PromoService::findByCode($promoUsed);
                if ($promoRow) {
                    $discount = 0;
                    try {
                        foreach ($this->orderFor($draft)['one_time'] as $item) {
                            if (($item['type'] ?? '') === 'discount' || ($item['cents'] ?? 0) < 0) {
                                $discount += -(int) $item['cents'];
                            }
                        }
                    } catch (\Throwable) {
                        // Order rebuild edge cases (expired template etc.) — keep 0.
                    }
                    $this->db->table('promo_redemptions')->insert([
                        'promo_id'          => (int) $promoRow['id'],
                        'draft_id'          => (int) $draft['id'],
                        'stripe_session_id' => (string) ($session->id ?? ''),
                        'discount_cents'    => $discount,
                        'created_at'        => date('Y-m-d H:i:s'),
                    ]);
                    $this->db->table('promos')
                        ->set('uses_count', 'uses_count + 1', false)
                        ->where('id', (int) $promoRow['id'])->update();
                }
            } catch (\Throwable $e) {
                // Duplicate session id (Stripe retry) or pre-migration env.
                log_message('info', 'promo redemption skipped :: ' . $e->getMessage());
            }
        }

        $this->db->table('funnel_events')->insert([
            'draft_id' => $draft['id'], 'lead_id' => $draft['lead_id'],
            'event' => 'purchase_completed',
            'session_id' => \App\Services\SessionTag::id(),
            'variant'    => \App\Services\SessionTag::variant(),
            'meta' => json_encode(['stripe_session' => $session->id ?? null]),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->db->table('funnel_events')->insert([
            'draft_id' => $draft['id'], 'lead_id' => $draft['lead_id'],
            'event' => 'site_published',
            'session_id' => \App\Services\SessionTag::id(),
            'variant'    => \App\Services\SessionTag::variant(),
            'meta' => json_encode(['username' => $username, 'tier' => $tier]),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Stand up the web address — same docroot+symlink method as
        // new.kfdigitals.com. Queues to `domains:process` when uapi/exec
        // is unavailable; never blocks or fails the checkout.
        // T2.2: a real domain (address_kind='domain') attaches on ANY plan
        // — the tier no longer gates domain provisioning, only kfdigitals
        // subdomain issuance does.
        if ($domain && ($tier !== 'free' || DraftModel::isCustomDomain($draft))) {
            try {
                (new \App\Services\DomainProvisioner($this->db))
                    ->provisionAddress($userId, DraftModel::isCustomDomain($draft) ? 'premium' : $tier, $domain);
            } catch (\Throwable $e) {
                log_message('error', 'Address provisioning failed :: ' . $e->getMessage());
            }
        }

        $this->sendWelcome($email, $biz, $username, $draft, $setpwToken);
    }

    /**
     * Stripe said the subscription is gone → end of subscription:
     * cancel the local row, drop the account to free, block the site off,
     * and queue the custom address for removal. Idempotent.
     */
    private function endSubscriptionByStripeId(string $subId): void
    {
        if ($subId === '') {
            return;
        }
        $user = $this->db->table('users')
            ->select('id, hosting_tier')->where('stripe_subscription_id', $subId)->get()->getRowArray();
        if (! $user) {
            $row = $this->db->table('user_subscriptions')
                ->select('user_id')->where('stripe_subscription_id', $subId)->get()->getRowArray();
            $user = $row
                ? $this->db->table('users')->select('id, hosting_tier')->where('id', $row['user_id'])->get()->getRowArray()
                : null;
        }
        if (! $user) {
            log_message('warning', 'subscription.deleted for unknown sub ' . $subId);
            return;
        }
        $this->downgradeUser((int) $user['id']);
    }

    /**
     * The single downgrade path — used by the Stripe webhook and the
     * dashboard cancel endpoint. Never touches a payment page:
     *   - user_subscriptions → cancelled
     *   - users → hosting_tier=free, stripe_subscription_id cleared
     *   - user_addons → cancelled (billing stopped with the subscription;
     *     rows are kept so a re-upgrade can restore them)
     *   - user_templates stay published — the site keeps serving at the
     *     free path URL /{username}; only the paid address is stripped
     *   - domain_requests → delete queued for the custom/subdomain vhost
     */
    private function downgradeUser(int $userId): void
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('user_subscriptions')
            ->where('user_id', $userId)->where('status', 'active')
            ->update(['status' => 'cancelled', 'cancelled_at' => $now, 'updated_at' => $now]);

        // Add-ons ride the same Stripe subscription — cancelling it stops
        // their billing, so they deactivate with the plan.
        $this->db->table('user_addons')
            ->where('user_id', $userId)->where('status', 'active')
            ->update(['status' => 'cancelled', 'expires_at' => $now]);

        $user = $this->db->table('users')->select('hosting_tier')->where('id', $userId)->get()->getRowArray();
        $this->db->table('users')->where('id', $userId)->update([
            'hosting_tier' => 'free', 'stripe_subscription_id' => null,
        ]);

        $tpls = $this->db->table('user_templates')
            ->select('id, domain')->where('user_id', $userId)->where('status', 'published')
            ->get()->getResultArray();
        foreach ($tpls as $t) {
            // Keep the site live at the free path URL — drop the paid
            // subdomain/custom domain instead of archiving the site.
            $this->db->table('user_templates')->where('id', $t['id'])
                ->update(['domain' => null, 'updated_at' => $now]);
            if (! empty($t['domain'])) {
                try {
                    $kind = ($user['hosting_tier'] ?? '') === 'premium' ? 'domain' : 'subdomain';
                    (new \App\Services\DomainProvisioner($this->db))
                        ->removeAddress($userId, $t['domain'], $kind);
                } catch (\Throwable $e) {
                    log_message('error', 'Domain removal queue failed :: ' . $e->getMessage());
                }
            }
        }
    }

    // -------------------------------------------------- account webhook --

    /**
     * Portal checkout completed (metadata.account_user_id). Kinds:
     *   'plan'         → attach the new subscription + set plan/cycle
     *   'services'     → record DFY service purchases, extend purchased_services
     *   'upgrade_full' → swap the site to its full-site template
     * Service/upgrade rows are keyed by stripe_session_id (unique), so
     * redelivery can't double-apply.
     */
    private function applyAccountPurchase(int $userId, $session): void
    {
        $meta = $session->metadata ?? new \stdClass();
        $kind = (string) ($meta->kind ?? '');
        $site = $this->db->table('user_templates')->where('user_id', $userId)
            ->orderBy('id', 'DESC')->get(1)->getRowArray();
        if (! $site) {
            log_message('warning', "account purchase for user {$userId} with no site");
            return;
        }

        // Keep Stripe linkage fresh on every portal purchase.
        $this->db->table('users')->where('id', $userId)->update(array_filter([
            'stripe_customer_id'     => is_string($session->customer ?? null) ? $session->customer : null,
            'stripe_subscription_id' => is_string($session->subscription ?? null) ? $session->subscription : null,
        ], static fn ($v) => $v !== null));

        switch ($kind) {
            case 'plan':
                $plan  = (string) ($meta->plan ?? 'starter');
                $cycle = (string) ($meta->billing_cycle ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';
                if (in_array($plan, ['business', 'pro'], true)) {
                    $this->applyPlanLocal($userId, (int) $site['id'], $plan, $cycle);
                }
                break;

            case 'services':
                $slugs = array_filter(array_map('trim', explode(',', (string) ($meta->services ?? ''))));
                if ($slugs === []) {
                    break;
                }
                $tplType = ($site['template_type'] ?? '') === 'full-site' ? 'full' : 'landing';
                $pricing = new PricingService($this->db);
                $owned   = json_decode($site['purchased_services'] ?? '[]', true) ?: [];
                foreach ($slugs as $slug) {
                    $s = $pricing->service($slug, $tplType);
                    $cents = $s ? (int) $s['price_cents'] : 0;
                    try {
                        $this->db->table('service_purchases')->insert([
                            'user_id' => $userId, 'kind' => 'service', 'slug' => $slug,
                            'amount_cents' => $cents,
                            'stripe_session_id' => (string) ($session->id ?? ''),
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                        $owned[] = ['slug' => $slug, 'purchased_at' => date('Y-m-d H:i:s')];
                    } catch (\Throwable) {
                        // Unique stripe_session_id — duplicate delivery.
                    }
                }
                $this->db->table('user_templates')->where('id', (int) $site['id'])
                    ->update(['purchased_services' => json_encode($owned)]);
                break;

            case 'upgrade_full':
                $tplId = (int) ($meta->template_id ?? 0);
                $tpl   = $tplId
                    ? $this->db->table('templates')->where('id', $tplId)->where('is_active', 1)->get()->getRowArray()
                    : null;
                if (! $tpl || ($tpl['template_type'] ?? '') !== 'full-site') {
                    log_message('warning', "upgrade_full for user {$userId}: bad template {$tplId}");
                    break;
                }
                try {
                    $this->db->table('service_purchases')->insert([
                        'user_id' => $userId, 'kind' => 'upgrade_full',
                        'slug' => (string) $tpl['slug'],
                        'amount_cents' => (new PricingService($this->db))->templatePrice($tplId),
                        'stripe_session_id' => (string) ($session->id ?? ''),
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                } catch (\Throwable) {
                    return; // already applied
                }
                // Swap the site's template — content is schema-compatible
                // across the landing/full pair (same line, same fields).
                $this->db->table('user_templates')->where('id', (int) $site['id'])
                    ->update(['template_id' => $tplId]);
                break;

            case 'new_site':
                $tplId = (int) ($meta->template_id ?? 0);
                $plan  = (string) ($meta->plan ?? 'starter');
                $cycle = (string) ($meta->billing_cycle ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';
                $subId = is_string($session->subscription ?? null) ? $session->subscription : null;
                if ($tplId <= 0) {
                    break;
                }
                try {
                    \App\Controllers\Account\SitesController::createSiteRowStatic(
                        $this->db, $userId, $tplId, $plan, $cycle, $subId
                    );
                } catch (\Throwable $e) {
                    log_message('error', "new_site for user {$userId}: " . $e->getMessage());
                }
                // One-time template price → subscription invoice item.
                try {
                    $cents = (new PricingService($this->db))->templatePrice($tplId);
                    $tpl   = $this->db->table('templates')->where('id', $tplId)->get()->getRowArray();
                    if ($subId && $cents > 0) {
                        \Stripe\InvoiceItem::create([
                            'customer'     => (string) $session->customer,
                            'subscription' => $subId,
                            'amount'       => $cents,
                            'currency'     => 'usd',
                            'description'  => ($tpl['name'] ?? 'Template') . ' — new site',
                        ]);
                    }
                } catch (\Throwable $e) {
                    log_message('warning', 'new_site invoice item: ' . $e->getMessage());
                }
                break;

            default:
                log_message('warning', 'account purchase with unknown kind ' . $kind);
        }
    }

    /**
     * subscription.updated → sync plan/cycle from metadata. Only sessions
     * started from the portal carry account_user_id+plan; funnel subs are
     * left alone (they're set at provisioning).
     */
    private function syncSubscription(string $subId, $meta): void
    {
        if ($subId === '' || ! is_object($meta)) {
            return;
        }
        $userId = (int) ($meta->account_user_id ?? 0);
        $plan   = (string) ($meta->plan ?? '');
        if ($userId <= 0 || ! in_array($plan, ['starter', 'business', 'pro'], true)) {
            return;
        }
        $site = $this->db->table('user_templates')->where('user_id', $userId)
            ->orderBy('id', 'DESC')->get(1)->getRowArray();
        if ($site) {
            $cycle = (string) ($meta->billing_cycle ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';
            $this->applyPlanLocal($userId, (int) $site['id'], $plan, $cycle);
        }
    }

    /** users + user_templates plan sync — the portal's single write path. */
    private function applyPlanLocal(int $userId, int $siteId, string $plan, string $cycle): void
    {
        $legacy = ['starter' => 'free', 'business' => 'pro', 'pro' => 'premium'][$plan] ?? 'free';
        $this->db->table('users')->where('id', $userId)->update(['hosting_tier' => $legacy]);
        $this->db->table('user_templates')->where('id', $siteId)->update([
            'plan' => $plan, 'billing_cycle' => $cycle,
        ]);
    }

    /**
     * GET|POST /set-password/{token} — the welcome email's single-use link.
     * Token is verified against users.set_password_hash with an expiry;
     * a successful set clears both fields so the link can't be reused.
     */
    public function setPassword(string $token = '')
    {
        $user = $this->findBySetpwToken($token);
        if (! $user) {
            return $this->response->setStatusCode(410)
                ->setBody(view('funnel/expired'));
        }

        if (strtolower($this->request->getMethod()) === 'post') {
            $pw = (string) $this->request->getPost('password');
            if (strlen($pw) < 8) {
                return $this->response->setBody(view('funnel/set_password', [
                    'token' => $token, 'error' => 'At least 8 characters',
                ]));
            }
            $this->db->table('users')->where('id', $user['id'])->update([
                'password_hash'        => password_hash($pw, PASSWORD_DEFAULT),
                'set_password_hash'    => null,
                'set_password_expires' => null,
            ]);
            return redirect()->to('/login')->with('message', 'Password set — sign in to open your dashboard');
        }

        return $this->response->setBody(view('funnel/set_password', [
            'token' => $token, 'error' => null,
        ]));
    }

    /** Token → user row when the hash matches and hasn't expired. */
    private function findBySetpwToken(string $token): ?array
    {
        if ($token === '') {
            return null;
        }
        $rows = $this->db->table('users')
            ->select('id, set_password_hash')
            ->where('set_password_hash IS NOT NULL')
            ->where('set_password_expires >', date('Y-m-d H:i:s'))
            ->get()->getResultArray();
        foreach ($rows as $r) {
            if (password_verify($token, $r['set_password_hash'])) {
                return $r;
            }
        }
        return null;
    }

    /** Resolve a unique username from a desired handle/business name. */
    private function uniqueUsername(string $seed): string
    {
        $base = preg_replace('/[^a-z0-9]+/', '', strtolower($seed)) ?: 'site';
        $base = substr($base, 0, 28);
        $name = $base; $i = 1;
        while ($this->db->table('users')->where('username', $name)->countAllResults() > 0) {
            $name = $base . $i++;
        }
        return $name;
    }

    /**
     * /custom deposit or full payment completed (metadata.kind =
     * 'custom_template'). Marks the request paid, links or creates the
     * customer account, and queues the brief in service_purchases so it
     * lands in /staff/services like every other DFY job. Idempotent:
     * bail when the request is already marked paid.
     */
    private function applyCustomRequest(int $requestId, $session): void
    {
        if ($requestId <= 0 || ! $this->db->tableExists('custom_requests')) {
            return;
        }
        $req = $this->db->table('custom_requests')->where('id', $requestId)->get()->getRowArray();
        if (! $req || $req['stripe_session_id'] !== (string) $session->id) {
            log_message('error', 'custom_template webhook: request ' . $requestId . ' not found/session mismatch');
            return;
        }
        if (in_array($req['status'], ['paid_deposit', 'paid_full'], true)) {
            return; // already processed
        }

        $email = (string) ($req['email'] ?: ($session->customer_details->email ?? ''));
        $opt   = (string) ($req['pay_option'] ?? 'deposit');
        $scope = (string) ($req['scope'] ?? 'landing');
        $paid  = (int) ($session->amount_total ?? 0);

        // Account — same pattern as provision(): unknown random password,
        // single-use set-password link in the email.
        $existing   = $email !== ''
            ? $this->db->table('users')->select('id')->where('email', $email)->get()->getRowArray()
            : null;
        $setpwToken = null;
        if ($existing) {
            $userId = (int) $existing['id'];
            if (! empty($session->customer)) {
                $this->db->table('users')->where('id', $userId)
                    ->update(['stripe_customer_id' => $session->customer]);
            }
        } else {
            $username   = $this->uniqueUsername((string) ($req['business'] ?: $req['name']));
            $setpwToken = bin2hex(random_bytes(24));
            $this->db->table('users')->insert([
                'username'     => $username,
                'email'        => $email,
                'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
                'role'         => 'user',
                'first_name'   => (string) $req['name'],
                'hosting_tier' => 'free',
                'is_active'    => 1,
                'stripe_customer_id' => $session->customer ?? null,
                'set_password_hash'    => password_hash($setpwToken, PASSWORD_DEFAULT),
                'set_password_expires' => date('Y-m-d H:i:s', strtotime('+48 hours')),
            ]);
            $userId = (int) $this->db->insertID();
            $this->claimUsernameHost($username, $userId);
        }

        // DFY queue — same shape as portal service purchases so the staff
        // brief view renders it with the intake fields inline.
        try {
            $this->db->table('service_purchases')->insert([
                'user_id'    => $userId,
                'kind'       => 'service',
                'slug'       => 'custom-' . $scope,
                'amount_cents' => $paid,
                'stripe_session_id' => (string) $session->id,
                'status'     => 'requested',
                'intake_json' => json_encode([
                    'fields' => array_filter([
                        'business' => $req['business'],
                        'industry' => $req['industry'],
                        'links'    => $req['links'],
                    ]),
                    'notes' => $req['details'],
                ], JSON_UNESCAPED_UNICODE),
                'intake_at'  => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'custom_template service_purchases insert failed :: ' . $e->getMessage());
        }

        $this->db->table('custom_requests')->where('id', $requestId)->update([
            'paid_cents' => $paid,
            'user_id'    => $userId,
            'status'     => $opt === 'full' ? 'paid_full' : 'paid_deposit',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        // Welcome/set-password mail — only a new account needs it.
        if ($setpwToken && $email !== '') {
            $base = rtrim((string) env('app.baseURL'), '/');
            try {
                service('email')->setTo($email)
                    ->setSubject('Your custom design project is underway — KF Digitals')
                    ->setMessage(view('funnel/email_welcome', [
                        'biz'   => (string) ($req['business'] ?: $req['name']),
                        'addr'  => $base . '/account',
                        'login' => $base . '/login',
                        'setpw' => $base . '/set-password/' . $setpwToken,
                    ]))
                    ->setMailType('html')->send();
            } catch (\Throwable $e) {
                log_message('error', 'custom_template welcome mail failed :: ' . $e->getMessage());
            }
        }
    }

    private function sendWelcome(?string $email, string $biz, string $username, array $draft, ?string $setpwToken = null): void
    {
        if (! $email) return;
        $base = rtrim(env('app.baseURL'), '/');
        $tier = $draft['hosting_tier'] ?? 'free';
        $addr = match (true) {
            DraftModel::isCustomDomain($draft) => 'https://' . $draft['web_address'],
            $tier === 'pro' => 'https://' . $draft['web_address'] . '.' . (parse_url($base, PHP_URL_HOST) ?: 'kfdigitals.com'),
            default         => $base . '/' . $username,
        };
        $body = view('funnel/email_welcome', [
            'biz'   => $biz,
            'addr'  => $addr,
            'login' => $base . '/login',
            'setpw' => $setpwToken ? $base . '/set-password/' . $setpwToken : null,
        ]);
        service('email')->setTo($email)->setSubject('Your website is live — ' . $biz)
            ->setMessage($body)->setMailType('html')->send();
    }

    // -------------------------------------------------------- stripe util --

    private function priceDataItem(array $item, bool $recurring): array
    {
        $priceData = [
            'currency'     => 'usd',
            'product_data' => ['name' => $item['label']],
            'unit_amount'  => $item['cents'],
        ];
        if ($recurring) {
            $priceData['recurring'] = ['interval' => ($item['interval'] ?? 'month') === 'year' ? 'year' : 'month'];
        }
        return ['price_data' => $priceData, 'quantity' => 1];
    }

    // -------------------------------------------------- draft helpers ----

    /** Order for a draft — engine drafts use plan/cycle/services columns,
     *  legacy drafts use hosting_tier + addons (BC via buildOrder's
     *  array-$cycle shim). */
    private function orderFor(array $draft): array
    {
        $tpl = $this->db->table('templates')->select('template_type')->where('id', $draft['template_id'])->get()->getRowArray();
        $tplType = (($tpl['template_type'] ?? '') === 'full-site') ? 'full' : 'landing';
        return \App\Services\PromoService::apply($this->pricing->buildOrder(
            (int) $draft['template_id'],
            $this->draftPlan($draft),
            $this->draftCycle($draft),
            array_merge($this->draftServices($draft), (array) $draft['addons']),
            $tplType,
            (string) ($draft['web_address'] ?? '')
        ), $draft['promo'] ?? null);
    }

    private function draftPlan(array $draft): string
    {
        $p = strtolower((string) ($draft['plan'] ?? ''));
        if (in_array($p, ['starter', 'business', 'pro'], true)) {
            return $p;
        }
        // Only legacy sources go through planSlug (hosting_tier 'pro' = business).
        return \App\Services\SiteFeatures::planSlug($draft['hosting_tier'] ?? 'starter');
    }

    private function draftCycle(array $draft): string
    {
        return ($draft['billing_cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';
    }

    private function draftServices(array $draft): array
    {
        $s = $draft['services'] ?? [];
        if (is_string($s)) {
            $s = json_decode($s, true) ?: [];
        }
        return (array) $s;
    }

    // --------------------------------------------- compliance notices ---

    /** User row for a Stripe subscription id (either linkage table). */
    private function subscriptionUser(string $subId): ?array
    {
        if ($subId === '') {
            return null;
        }
        $user = $this->db->table('users')
            ->select('id, email, first_name, username')
            ->where('stripe_subscription_id', $subId)->get()->getRowArray();
        if (! $user) {
            $row = $this->db->table('user_subscriptions')
                ->select('user_id')->where('stripe_subscription_id', $subId)->get()->getRowArray();
            $user = $row
                ? $this->db->table('users')->select('id, email, first_name, username')
                    ->where('id', $row['user_id'])->get()->getRowArray()
                : null;
        }
        return $user ?: null;
    }

    /** Business name for notice emails — first published template's brand. */
    private function noticeBizName(int $userId): string
    {
        $site = $this->db->table('user_templates')->select('content')
            ->where('user_id', $userId)->orderBy('id', 'DESC')->get(1)->getRowArray();
        $content = $site ? (json_decode((string) ($site['content'] ?? ''), true) ?: []) : [];
        return (string) ($content['brand']['name'] ?? $content['branding']['business_name'] ?? 'your website');
    }

    /** Amount + interval from the live subscription object. */
    private function subscriptionAmount($sub): array
    {
        try {
            $item  = $sub->items->data[0] ?? null;
            $price = $item->price ?? null;
            if ($price) {
                return [
                    number_format(((int) $price->unit_amount) / 100, ((int) $price->unit_amount) % 100 === 0 ? 0 : 2),
                    ($price->recurring->interval ?? 'month') === 'year' ? 'year' : 'month',
                ];
            }
        } catch (\Throwable) {
        }
        return ['—', 'month'];
    }

    /**
     * Trial-ending reminder — dedupe-keyed on the trial_end timestamp so
     * Stripe redelivery can't double-send.
     */
    private function notifyTrialEnding($sub): void
    {
        try {
            $subId = (string) ($sub->id ?? '');
            $user  = $this->subscriptionUser($subId);
            if (! $user || empty($user['email'])) {
                return;
            }
            $trialEnd = (int) ($sub->trial_end ?? 0);
            if ($trialEnd <= 0) {
                return;
            }
            [$amount, $interval] = $this->subscriptionAmount($sub);
            $date    = date('F j, Y', $trialEnd);
            $base    = rtrim((string) env('app.baseURL'), '/');
            $notices = new \App\Compliance\Services\ComplianceNotifier();
            $notices->sendOnce(
                (int) $user['id'], 'trial_ending', $subId . ':' . $trialEnd,
                (string) $user['email'],
                'Your free trial ends ' . $date . ' — first charge upcoming',
                $notices->trialEndingBody(
                    $this->noticeBizName((int) $user['id']),
                    '$' . $amount, $interval, $date, $base . '/account/plan'
                )
            );
        } catch (\Throwable $e) {
            log_message('error', 'trial notice failed :: ' . $e->getMessage());
        }
    }

    /**
     * Cancellation confirmation — fires when cancel_at_period_end flips on.
     * Covers every cancellation source: our dashboard, Stripe Billing
     * Portal, or staff action in Stripe. Dedupe-keyed on the period end.
     */
    private function notifyCancellationScheduled($sub, $previous): void
    {
        try {
            if (empty($sub->cancel_at_period_end)) {
                return;
            }
            // Only on the transition — if previous_attributes carries
            // cancel_at_period_end=false we KNOW it flipped; if the key is
            // absent the cancel flag didn't change in this update.
            if (! is_object($previous) || ! property_exists($previous, 'cancel_at_period_end')) {
                return;
            }
            $subId = (string) ($sub->id ?? '');
            $user  = $this->subscriptionUser($subId);
            if (! $user || empty($user['email'])) {
                return;
            }
            $periodEnd = (int) ($sub->current_period_end ?? 0);
            $until     = $periodEnd > 0 ? date('F j, Y', $periodEnd) : 'the end of your paid period';
            $base      = rtrim((string) env('app.baseURL'), '/');
            $notices   = new \App\Compliance\Services\ComplianceNotifier();
            $notices->sendOnce(
                (int) $user['id'], 'cancel_confirm', $subId . ':' . $periodEnd,
                (string) $user['email'],
                'Cancellation confirmed — your KF Digitals subscription',
                $notices->cancelConfirmBody(
                    $this->noticeBizName((int) $user['id']), $until, $base . '/account/plan'
                )
            );
        } catch (\Throwable $e) {
            log_message('error', 'cancel notice failed :: ' . $e->getMessage());
        }
    }

    /**
     * Record checkout consent evidence. Called from createSession AFTER
     * the client affirmed and BEFORE Stripe session creation. Defensive:
     * a compliance-write failure logs loudly but never blocks a legitimate
     * payment — the readiness gate + staff dashboard surface the gap.
     */
    private function recordCheckoutConsent(array $draft, array $order, bool $hasRecurring): void
    {
        try {
            $ip     = (string) $this->request->getIPAddress();
            $ua     = (string) $this->request->getUserAgent();
            $email  = strtolower(trim((string) ($draft['email'] ?? '')));
            $draftId = (int) $draft['id'];

            // 1. Terms/privacy/subscription/refund acceptances.
            $legal = new \App\Compliance\Services\LegalDocuments();
            (new \App\Compliance\Services\ConsentRecorder())->recordAcceptances(
                $legal->requiredCurrentVersions('checkout'),
                ['lead_email' => $email !== '' ? $email : null, 'draft_id' => $draftId],
                ['ip' => $ip, 'user_agent' => $ua, 'method' => 'checkbox'],
                \App\Compliance\Services\Clickwrap::text('checkout'),
                'checkout'
            );

            // 2. Recurring-payment authorization evidence.
            if ($hasRecurring && $this->db->tableExists('billing_authorizations')) {
                $trialDays    = (int) ($order['trial_days'] ?? 0);
                $firstCharge  = $trialDays > 0 ? date('Y-m-d', strtotime('+' . $trialDays . ' days')) : date('Y-m-d');
                $recCents     = (int) ($order['recurring_cents'] ?? 0);
                $recAmount    = number_format($recCents / 100, $recCents % 100 === 0 ? 0 : 2);
                $interval     = ($order['interval'] ?? 'month') === 'year' ? 'year' : 'month';
                $disclosure   = \App\Compliance\Services\Clickwrap::recurringDisclosure($recAmount, $interval, $trialDays, $firstCharge);
                $hash         = hash('sha256', $disclosure);

                // Dedupe per (draft, disclosure): re-entering checkout just
                // refreshes the timestamp on the identical authorization.
                $existing = $this->db->table('billing_authorizations')
                    ->where('draft_id', $draftId)->where('disclosure_sha256', $hash)
                    ->get()->getRowArray();
                if ($existing) {
                    $this->db->table('billing_authorizations')->where('id', (int) $existing['id'])
                        ->update([
                            'authorized_at' => date('Y-m-d H:i:s'),
                            'ip_address'    => mb_substr($ip, 0, 45) ?: null,
                            'user_agent'    => mb_substr($ua, 0, 400) ?: null,
                        ]);
                } else {
                    $this->db->table('billing_authorizations')->insert([
                        'user_id'           => null,
                        'draft_id'          => $draftId,
                        'lead_email'        => $email !== '' ? $email : null,
                        'stripe_session_id' => null,
                        'plan'              => mb_substr($this->draftPlan($draft), 0, 30),
                        'billing_cycle'     => mb_substr($this->draftCycle($draft) === 'yearly' ? 'year' : 'month', 0, 10),
                        'recurring_cents'   => $recCents,
                        'trial_days'        => $trialDays,
                        'first_charge_date' => $firstCharge,
                        'disclosure_text'   => $disclosure,
                        'disclosure_sha256' => $hash,
                        'ip_address'        => mb_substr($ip, 0, 45) ?: null,
                        'user_agent'        => mb_substr($ua, 0, 400) ?: null,
                        'authorized_at'     => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            log_message('critical', 'checkout consent evidence write failed :: ' . $e->getMessage());
        }
    }

    private function fail(string $msg, int $status = 400)
    {
        return $this->response->setStatusCode($status)->setJSON(['success' => false, 'message' => $msg]);
    }

    /**
     * Best-effort customer host claim for a newly registered username.
     * host_claims is the collision authority for first-label ownership
     * going forward; a failure here must NEVER break checkout fulfillment
     * (payment already happened) — drift is surfaced by the registry
     * collision audit instead.
     */
    private function claimUsernameHost(string $username, int $userId): void
    {
        try {
            if (! $this->db->tableExists('host_claims')) {
                return;
            }
            $label = \App\Services\Growth\HostRegistry::normalize($username);
            if ($label === null) {
                return; // path-only username (dots/underscores) — never a subdomain
            }
            (new \App\Services\Growth\HostRegistry($this->db))->claimForCustomer($label, $userId);
        } catch (\Throwable $e) {
            log_message('error', 'customer host claim failed :: ' . $e->getMessage());
        }
    }
}
