<?php

namespace App\Controllers;

use App\Services\Growth\GrowthCatalog;
use App\Services\GrowthFlags;
use App\Services\Growth\GrowthOrderService;
use App\Services\Growth\LeadPurchaseService;
use App\Services\Growth\ProviderRegistry;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Growth commerce checkout surface.
 *
 * Hard rules (docs/growth/TASKS.md Phase 6):
 *  - Everything is growth.commerce-flag gated and fails closed.
 *  - The browser success URL is NEVER evidence of payment — only the
 *    verified webhook moves an order to paid/fulfilled. Success pages say
 *    "processing" truthfully.
 *  - Hosted offer pages are noindex and show the immutable snapshot — the
 *    buyer sees exactly what the ledger will record.
 *  - Stripe test keys only until owner commercial/legal approval.
 */
class GrowthCheckoutController extends BaseController
{
    private function db()
    {
        return \Config\Database::connect();
    }

    private function flagsOff(): ResponseInterface
    {
        return $this->response->setStatusCode(404)->setBody('Not found');
    }

    // ------------------------------------------------ hosted offer pages --

    /** GET /growth/offer/{token} — immutable offer presentation, noindex. */
    public function offer(string $token)
    {
        if (! GrowthFlags::enabled('growth.commerce')) {
            return $this->flagsOff();
        }
        $offer = (new GrowthCatalog($this->db()))->resolveOffer($token);
        if (! $offer) {
            return $this->response->setStatusCode(404)->setBody('Offer not found');
        }

        $snapshot = json_decode((string) $offer['snapshot'], true) ?: [];
        $order    = $this->db()->table('growth_orders')->where('offer_id', $offer['id'])->get()->getRowArray();

        $this->response->setHeader('X-Robots-Tag', 'noindex, nofollow');

        return view('growth/offer', [
            'offer'    => $offer,
            'snapshot' => $snapshot,
            'facts'    => (array) ($snapshot['facts'] ?? []),
            'order'    => $order,
            'token'    => $token,
            'amount'   => number_format(((int) $offer['amount_cents']) / 100, 2),
        ]);
    }

    /**
     * POST /growth/offer/{token}/accept — clickwrap acceptance, order
     * creation and Stripe session mint. Redirects to Stripe.
     */
    public function accept(string $token)
    {
        if (! GrowthFlags::enabled('growth.commerce')) {
            return $this->flagsOff();
        }
        $catalog = new GrowthCatalog($this->db());
        $offer   = $catalog->resolveOffer($token);
        if (! $offer || $offer['status'] !== 'issued') {
            return $this->response->setStatusCode(410)->setBody('Offer is no longer available');
        }
        if (! $catalog->verifySnapshot($offer)) {
            log_message('error', 'growth offer snapshot tamper :: offer ' . $offer['id']);
            return $this->response->setStatusCode(500)->setBody('Offer integrity error — contact support');
        }
        if (! (bool) $this->request->getPost('terms_accept')) {
            return redirect()->back()->with('error', 'Please accept the terms to continue.');
        }

        // Offers checkout-enabled: website_package, exclusive_lead (P6),
        // asset_lease, site_copy (P7), managed_seo subscriptions (P8).
        // managed_seo is bound to the logged-in buyer like exclusive offers
        // — the subscription entitles the buyer's own site.
        if (! in_array($offer['purpose'], ['website_package', 'exclusive_lead', 'asset_lease', 'site_copy', 'managed_seo',
                                          'domain_registration', 'domain_transfer', 'domain_connect', 'hosting_package'], true)) {
            return $this->response->setStatusCode(422)->setBody('This offer type is not yet purchasable');
        }

        // Exclusive-lead and asset-lease offers are bound to a specific
        // provider account — a stranger holding the link must not be able
        // to pay them. Website packages/copies stay open (links forwarded).
        if (in_array($offer['purpose'], ['exclusive_lead', 'asset_lease', 'managed_seo',
                                        'domain_registration', 'domain_transfer', 'domain_connect', 'hosting_package'], true)) {
            $boundUser = (int) ($offer['buyer_user_id'] ?? 0);
            if ($boundUser > 0 && $boundUser !== (int) ($_SESSION['user']['id'] ?? 0)) {
                return $this->response->setStatusCode(403)->setBody('This offer is bound to a specific buyer account');
            }
        }

        $legal   = new \App\Compliance\Services\LegalDocuments();
        $version = $legal->currentVersion('terms');
        if (! $version) {
            return $this->response->setStatusCode(500)->setBody('Terms unavailable — contact support');
        }

        $userId  = (int) ($_SESSION['user']['id'] ?? 0) ?: null;
        $email   = trim((string) $this->request->getPost('email'));
        $buyerId = $userId ?? (int) ($offer['buyer_user_id'] ?? 0) ?: null;

        // Acceptance evidence before any charge.
        $this->db()->table('user_legal_acceptances')->insert([
            'user_id'      => $buyerId,
            'lead_email'   => $email !== '' ? strtolower($email) : null,
            'version_id'   => (int) $version['id'],
            'touchpoint'   => 'growth_offer_accept',
            'method'       => 'checkbox',
            'consent_text' => 'Accepted the KF Digitals terms for growth order offer #' . $offer['id'] . ' (' . $offer['purpose'] . ', $' . number_format(((int) $offer['amount_cents']) / 100, 2) . ').',
            'ip_address'   => (string) $this->request->getIPAddress(),
            'user_agent'   => mb_substr((string) $this->request->getUserAgent(), 0, 400),
            'accepted_at'  => date('Y-m-d H:i:s'),
        ]);
        $acceptanceId = (int) $this->db()->insertID();

        // Bind the acceptance snapshot version to the offer if it was issued
        // against a placeholder — the acceptance is what the order cites.
        $orders = new GrowthOrderService($this->db());
        $order  = $orders->createOrder($offer, $acceptanceId, $buyerId);
        if (($order['status'] ?? 'pending') !== 'pending') {
            // A cancelled/review/refunded order must never take a new payment.
            return $this->response->setStatusCode(409)->setBody('This order can no longer be paid');
        }

        if ($buyerId && empty($order['buyer_user_id'])) {
            $this->db()->table('growth_orders')->where('id', $order['id'])->update(['buyer_user_id' => $buyerId]);
            $order['buyer_user_id'] = $buyerId;
        }

        require_once ROOTPATH . 'vendor/autoload.php';
        \Stripe\Stripe::setApiKey(env('STRIPE_SECRET_KEY') ?: env('STRIPE_SECRET') ?: '');

        try {
            $session = $orders->createCheckoutSession($order, $offer, $email);
        } catch (\Throwable $e) {
            log_message('error', 'growth session mint failed :: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Payment initialization failed — please try again.');
        }

        return redirect()->to($session['url']);
    }

    /**
     * GET /growth/order/success — the browser returning from Stripe. This is
     * NOT proof of payment: show the order's actual webhook-derived state.
     */
    public function success()
    {
        if (! GrowthFlags::enabled('growth.commerce')) {
            return $this->flagsOff();
        }
        $sessionId = (string) $this->request->getGet('session_id');
        $order     = $sessionId !== ''
            ? $this->db()->table('growth_orders')->where('stripe_checkout_session_id', $sessionId)->get()->getRowArray()
            : null;

        $this->response->setHeader('X-Robots-Tag', 'noindex, nofollow');
        return view('growth/order_status', [
            'order'   => $order,
            'state'   => $order ? (string) $order['status'] : 'unknown',
            'heading' => 'Payment processing',
        ]);
    }

    /** GET /growth/order/cancelled — buyer abandoned Stripe checkout. */
    public function cancelled()
    {
        if (! GrowthFlags::enabled('growth.commerce')) {
            return $this->flagsOff();
        }
        $this->response->setHeader('X-Robots-Tag', 'noindex, nofollow');
        return view('growth/order_status', [
            'order'   => null,
            'state'   => 'cancelled',
            'heading' => 'Checkout cancelled',
        ]);
    }

    // ------------------------------------------------ provider purchases --

    /**
     * POST /account/provider/leads/{id}/purchase — exclusive lead
     * reservation + Stripe session, JSON response with the redirect URL.
     * Provider must be logged in and eligible; everything rechecks server-side.
     */
    public function purchaseLead(int $leadId)
    {
        if (! GrowthFlags::enabled('growth.commerce') || ! GrowthFlags::enabled('growth.providers')) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'not_found']);
        }
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'login_required']);
        }
        if (! (bool) $this->request->getPost('terms_accept')) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'terms_required']);
        }

        $registry = new ProviderRegistry($this->db());
        $profile  = $registry->findByUser($userId);
        if (! $profile) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'no_provider_profile']);
        }

        $legal   = new \App\Compliance\Services\LegalDocuments();
        $version = $legal->currentVersion('terms');
        if (! $version) {
            return $this->response->setStatusCode(500)->setJSON(['error' => 'terms_unavailable']);
        }

        $purchase = new LeadPurchaseService($this->db());
        try {
            $result = $purchase->reserve($leadId, (int) $profile['id'], $userId, (int) $version['id'], [
                'ip'         => (string) $this->request->getIPAddress(),
                'user_agent' => (string) $this->request->getUserAgent(),
            ]);
        } catch (\RuntimeException $e) {
            $safe = [
                'lead_not_found', 'lead_not_purchasable', 'lead_withdrawn', 'lead_expired',
                'lead_already_reserved', 'provider_not_eligible', 'lead_price_not_set',
                'provider_capacity_exhausted',
            ];
            $code = $e->getMessage();
            if (! in_array($code, $safe, true)) {
                log_message('error', 'lead reserve failure :: ' . $code);
                $code = 'reservation_failed';
            }
            return $this->response->setStatusCode(409)->setJSON(['error' => $code]);
        }

        require_once ROOTPATH . 'vendor/autoload.php';
        \Stripe\Stripe::setApiKey(env('STRIPE_SECRET_KEY') ?: env('STRIPE_SECRET') ?: '');

        try {
            $orders  = new GrowthOrderService($this->db());
            $session = $orders->createCheckoutSession($result['order'], $result['offer'], (string) ($_SESSION['user']['email'] ?? ''));
        } catch (\Throwable $e) {
            log_message('error', 'lead session mint failed :: ' . $e->getMessage());
            return $this->response->setStatusCode(502)->setJSON(['error' => 'payment_unavailable']);
        }

        return $this->response->setJSON([
            'success'      => true,
            'checkout_url' => $session['url'],
            'order_id'     => (int) $result['order']['id'],
        ]);
    }

    /**
     * GET /account/provider/purchases/{orderId} — provider's own purchase
     * detail. Contact data appears here ONLY for the assigned provider of a
     * fulfilled exclusive-lead order, and every render is audited.
     */
    public function purchaseDetail(int $orderId)
    {
        if (! GrowthFlags::enabled('growth.commerce') || ! GrowthFlags::enabled('growth.providers')) {
            return $this->flagsOff();
        }
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId <= 0) {
            return redirect()->to('/login');
        }

        $orders = new GrowthOrderService($this->db());
        $detail = $orders->orderDetail($orderId);
        if (! $detail || (int) ($detail['buyer_user_id'] ?? 0) !== $userId) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        $contact = null;
        $offer   = (array) ($detail['offer'] ?? []);
        if (($offer['purpose'] ?? '') === 'exclusive_lead'
            && $detail['status'] === 'fulfilled'
            && ! empty($offer['consumer_lead_id'])
        ) {
            $contact = (new LeadPurchaseService($this->db()))->contactForBuyer((int) $offer['consumer_lead_id'], $userId);
        }

        return view('account/provider/purchase', [
            'order'   => $detail,
            'offer'   => $offer,
            'facts'   => json_decode((string) ($offer['snapshot'] ?? '{}'), true)['facts'] ?? [],
            'contact' => $contact,
            'net'     => number_format(((int) $detail['net_paid']) / 100, 2),
        ]);
    }

    /** GET /account/provider/purchases — the buyer's order list. */
    public function purchases()
    {
        if (! GrowthFlags::enabled('growth.commerce') || ! GrowthFlags::enabled('growth.providers')) {
            return $this->flagsOff();
        }
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId <= 0) {
            return redirect()->to('/login');
        }

        $rows = $this->db()->table('growth_orders o')
            ->select('o.id, o.public_id, o.status, o.expected_amount_cents, o.created_at, o.paid_at, o.fulfilled_at, f.purpose, f.snapshot')
            ->join('growth_offers f', 'f.id = o.offer_id', 'left')
            ->where('o.buyer_user_id', $userId)
            ->orderBy('o.created_at', 'DESC')
            ->limit(100)
            ->get()->getResultArray();

        return view('account/provider/purchases', ['rows' => $rows]);
    }
}
