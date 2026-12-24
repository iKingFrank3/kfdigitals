<?php

namespace App\Controllers;

/**
 * Main-site legacy API controller.
 *
 * All dashboard JS calls `/assets/php/router.php?action=<name>` or `/api/<name>`.
 * The ported 90-action switch router lives at app/Legacy/main/assets/php/router.php
 * and is included verbatim — it handles auth, CSRF, and JSON responses itself
 * and exits on completion.
 */
class ApiController extends BaseController
{
    private const PHP_DIR = ROOTPATH . 'app/Legacy/main/assets/php/';

    /** Action-dispatched API (router.php). */
    public function dispatch(?string $action = null)
    {
        // /api/<action> maps onto the legacy ?action= parameter.
        if ($action && empty($_GET['action'])) {
            $_GET['action'] = $action;
        }
        $this->run(self::PHP_DIR . 'router.php');
    }

    /**
     * Contact form endpoint (Help page sales form + chat).
     * Native CI4 port of legacy contact_submit.php — the buffered legacy
     * include was returning an empty 200 body (silent death inside
     * config.php), which the client reads as 'Network error'.
     */
    public function contact()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->response->setStatusCode(405)->setJSON([
                'success' => false, 'message' => 'Invalid request method',
            ]);
        }

        $name    = mb_substr(trim((string) $this->request->getPost('name')), 0, 255);
        $company = mb_substr(trim((string) $this->request->getPost('company')), 0, 255);
        $email   = mb_substr(trim((string) $this->request->getPost('email')), 0, 255);
        $phone   = mb_substr(trim((string) $this->request->getPost('phone')), 0, 20);
        $message = mb_substr(trim((string) $this->request->getPost('message')), 0, 5000);
        $source  = mb_substr(trim((string) $this->request->getPost('source')) ?: 'help_sales', 0, 50);

        // Honeypot: filled by bots, pretend success.
        if ((string) $this->request->getPost('website_hp') !== '') {
            return $this->response->setJSON(['success' => true, 'message' => 'Message sent!']);
        }
        if ($name === '' && $message === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false, 'message' => 'Please provide your name and message.',
            ]);
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false, 'message' => 'Please provide a valid email address.',
            ]);
        }

        $db  = \Config\Database::connect();
        $ip  = $this->request->getIPAddress() ?: '0.0.0.0';
        $now = date('Y-m-d H:i:s');

        // Same throttles as the legacy handler: 3/email/5min, 10/IP/hour.
        if ($email !== '' && $db->table('contact_submissions')
                ->where('email', $email)
                ->where('created_at >', date('Y-m-d H:i:s', strtotime('-5 minutes')))
                ->countAllResults() >= 3) {
            return $this->response->setStatusCode(429)->setJSON([
                'success' => false, 'message' => 'Too many submissions. Please wait a few minutes.',
            ]);
        }
        if ($db->table('contact_submissions')
                ->where('ip_address', $ip)
                ->where('created_at >', date('Y-m-d H:i:s', strtotime('-1 hour')))
                ->countAllResults() >= 10) {
            return $this->response->setStatusCode(429)->setJSON([
                'success' => false, 'message' => 'Too many submissions from your network. Please try again later.',
            ]);
        }

        $db->table('contact_submissions')->insert([
            'name'       => $name,
            'company'    => $company,
            'email'      => $email,
            'phone'      => $phone,
            'message'    => $message,
            'source'     => $source,
            'ip_address' => $ip,
            'created_at' => $now,
        ]);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Message sent! We\'ll get back to you within 24 hours.',
        ]);
    }

    /** Image upload endpoint used by the template editor. */
    public function upload()
    {
        $this->run(self::PHP_DIR . 'upload.php');
    }

    /** Billing / subscription checkout (main site). */
    public function stripeCheckout()
    {
        $this->run(self::PHP_DIR . 'stripe_checkout.php');
    }

    /** Stripe Connect status/onboarding endpoint. */
    public function stripeConnect()
    {
        $this->run(self::PHP_DIR . 'stripe_connect_handler.php');
    }

    /** Stripe Connect OAuth callback. */
    public function stripeOauthCallback()
    {
        $this->run(self::PHP_DIR . 'stripe_oauth_callback.php');
    }

    /** Stripe webhook (delegates to the sales-side handler). */
    public function stripeWebhook()
    {
        $this->run(ROOTPATH . 'app/Legacy/sales/api/webhook_handler.php');
    }

    /**
     * Include a legacy endpoint file. Legacy endpoints output JSON and exit;
     * if one returns cleanly, send back whatever it echoed.
     */
    private function run(string $file)
    {
        if (!is_file($file)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Endpoint not found',
            ]);
        }
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            log_message('error', 'Legacy endpoint failed ' . $file . ' :: ' . $e->getMessage());
            ob_clean();
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Server error',
            ]);
        }
        $body = ob_get_clean();
        return $this->response->setBody($body);
    }
}
