<?php

namespace App\Controllers;

use App\Services\PricingService;
use App\Services\StripeCheckout;

/**
 * /custom — "Request a custom design" funnel.
 *
 *   GET  /custom           brief form + payment option (free | deposit | full)
 *   POST /custom/request   store the brief; paid options open embedded
 *                          Stripe Checkout (kind='custom_template')
 *   GET  /custom/thanks    return_url after payment / free confirmation
 *
 * Free requests sit at status='new' and surface on the staff dashboard
 * open-briefs card + customer detail (service_purchases).
 * Paid requests are completed by CheckoutController::applyCustomRequest
 * (webhook): marks paid, links/creates the user, queues the DFY brief.
 */
class CustomController extends BaseController
{
    private $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /** GET /custom — request form. */
    public function index()
    {
        return $this->response->setBody(view('funnel/custom', [
            'csrfToken'  => csrf_token(),
            'csrfHash'   => csrf_hash(),
            'landPrice'  => PricingService::dollars(PricingService::customPrice('landing')),
            'fullPrice'  => PricingService::dollars(PricingService::customPrice('full')),
            'landDep'    => PricingService::dollars(PricingService::customDeposit('landing')),
            'fullDep'    => PricingService::dollars(PricingService::customDeposit('full')),
            'industries' => $this->db->table('industries')
                ->select('slug, name')->orderBy('name')->get()->getResultArray(),
            'prefillDetails' => match ((string) $this->request->getGet('interest')) {
                'growth' => 'Growth website request — tell us about your business, services, and the city you serve. We\'ll review local demand and come back with the evidence.',
                'seo'    => 'Managed SEO request — tell us about your business and website so we can quote monthly SEO management.',
                'domain' => 'Domain request — tell us the domain you want (or the one you own) and whether you\'d like us to connect it, help you buy it, or register it for you.',
                default  => '',
            },
        ]));
    }

    /**
     * POST /custom/request — validate + store the brief.
     * free    → {success, message}
     * deposit/full → Stripe session → {client_secret, publishable_key}
     *                (or checkout_url when embedded checkout is off)
     */
    public function request()
    {
        if (! $this->db->tableExists('custom_requests')) {
            return $this->fail('Not available yet', 503);
        }
        // Honeypot — real users never fill the hidden 'website' field.
        if ((string) $this->request->getPost('website') !== '') {
            return $this->ok(['message' => 'Request received — we\'ll be in touch shortly']);
        }

        $scope = $this->request->getPost('scope') === 'full' ? 'full' : 'landing';
        $opt   = (string) $this->request->getPost('pay_option');
        if (! in_array($opt, ['free', 'deposit', 'full'], true)) {
            $opt = 'free';
        }
        $name  = mb_substr(trim((string) $this->request->getPost('name')), 0, 150);
        $email = mb_substr(trim((string) $this->request->getPost('email')), 0, 255);
        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->fail('Name and a valid email are required', 422);
        }

        $id = $this->db->table('custom_requests')->insert([
            'name'        => $name,
            'email'       => $email,
            'business'    => mb_substr(trim((string) $this->request->getPost('business')), 0, 150) ?: null,
            'industry'    => mb_substr(trim((string) $this->request->getPost('industry')), 0, 100) ?: null,
            'scope'       => $scope,
            'details'     => mb_substr(trim((string) $this->request->getPost('details')), 0, 4000) ?: null,
            'links'       => mb_substr(trim((string) $this->request->getPost('links')), 0, 1000) ?: null,
            'price_cents' => PricingService::customPrice($scope),
            'pay_option'  => $opt,
            'status'      => 'new',
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ], true);
        $requestId = (int) $this->db->insertID();

        if ($opt === 'free') {
            $this->thankYou($email, $name);
            return $this->ok(['message' => 'Request received — we\'ll reply within 1 business day']);
        }

        // Paid → embedded Checkout Session. Webhook completes the request.
        $cents = $opt === 'deposit'
            ? PricingService::customDeposit($scope)
            : PricingService::customPrice($scope);
        $label = ($scope === 'full' ? 'Custom full-site design' : 'Custom landing page design')
            . ($opt === 'deposit' ? ' — deposit' : '');
        $base = rtrim((string) env('app.baseURL'), '/');

        require_once ROOTPATH . 'vendor/autoload.php';
        \Stripe\Stripe::setApiKey(env('STRIPE_SECRET_KEY') ?: env('STRIPE_SECRET') ?: '');
        try {
            $session = \Stripe\Checkout\Session::create(
                StripeCheckout::params([
                    'mode'           => 'payment',
                    'customer_email' => $email,
                    'line_items'     => [[
                        'price_data' => [
                            'currency'     => 'usd',
                            'product_data' => ['name' => $label],
                            'unit_amount'  => $cents,
                        ],
                        'quantity' => 1,
                    ]],
                    'success_url' => $base . '/custom/thanks?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url'  => $base . '/custom',
                    'metadata'    => [
                        'kind'       => 'custom_template',
                        'request_id' => (string) $requestId,
                        'scope'      => $scope,
                        'payment'    => $opt,
                    ],
                ], $base . '/custom/thanks?session_id={CHECKOUT_SESSION_ID}')
            );
            $this->db->table('custom_requests')->where('id', $requestId)
                ->update(['stripe_session_id' => (string) $session->id]);
        } catch (\Throwable $e) {
            log_message('error', 'Custom request checkout failed :: ' . $e->getMessage());
            return $this->fail('Could not start payment — your request was saved and we\'ll follow up', 502);
        }

        return $this->ok(StripeCheckout::response($session) + ['request_id' => $requestId]);
    }

    /** GET /custom/thanks — embedded-checkout return_url. */
    public function thanks()
    {
        $sessionId = (string) $this->request->getGet('session_id');
        $req = null;
        if ($sessionId !== '' && $this->db->tableExists('custom_requests')) {
            $req = $this->db->table('custom_requests')
                ->where('stripe_session_id', $sessionId)->get()->getRowArray();
        }
        return $this->response->setBody(view('funnel/custom_thanks', [
            'req' => $req,
        ]));
    }

    // ------------------------------------------------------------ helpers --

    private function thankYou(string $email, string $name): void
    {
        try {
            service('email')
                ->setTo($email)
                ->setSubject('We received your custom design request — KF Digitals')
                ->setMessage('<p>Hi ' . esc($name) . ',</p><p>Thanks for your custom design request — our team will review your brief and reply within 1 business day.</p><p>— KF Digitals</p>')
                ->setMailType('html')
                ->send();
        } catch (\Throwable $e) {
            log_message('error', 'Custom request mail failed :: ' . $e->getMessage());
        }
    }

    private function ok(array $data = [])
    {
        return $this->response->setJSON(['success' => true] + $data);
    }

    private function fail(string $message, int $status = 400)
    {
        return $this->response->setStatusCode($status)
            ->setJSON(['success' => false, 'message' => $message]);
    }
}
