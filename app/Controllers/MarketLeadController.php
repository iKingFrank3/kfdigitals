<?php

namespace App\Controllers;

use App\Services\Growth\ConsumerLeadService;
use App\Services\Growth\HostRegistry;
use App\Services\GrowthFlags;

/**
 * Public consumer-lead endpoints (P5):
 *
 *   POST /lead-intake          — market-asset intake form submission
 *   GET  /market-leads/withdraw/{publicId}/{token}   — withdrawal confirmation
 *   POST /market-leads/withdraw/{publicId}/{token}   — execute withdrawal
 *
 * Security posture:
 *  - the intake endpoint resolves the asset from the HOST CLAIM, never
 *    from client-supplied identifiers — a request to the marketing root
 *    or a customer host has no asset and 404s
 *  - intake only exists on publicly-visible (published + flagged) assets;
 *    posting to a draft/paused asset is a 404, same as the page itself
 *  - honeypot field silently discards bot submissions with a fake success
 *    (no row, no event, no signal that the trap fired)
 *  - per-IP throttle via CI4 throttler, same pattern as BookingApi
 *  - contact data never appears in logs, responses, or redirects — the
 *    success response carries only the lead's public_id and withdrawal URL
 *  - withdrawal is token-validated HMAC, idempotent, and purges contact
 *    irrevocably — GET never mutates, POST executes
 */
class MarketLeadController extends BaseController
{
    /** Intake submissions per IP per window. */
    private const RATE_CAP    = 6;
    private const RATE_WINDOW = 3600; // 1 hour

    private function leads(): ConsumerLeadService
    {
        return new ConsumerLeadService($this->db ?? \Config\Database::connect());
    }

    // ------------------------------------------------------------ intake --

    /** POST /lead-intake — asset-host form submission. */
    public function intake()
    {
        $this->db = \Config\Database::connect();

        // Host-claim resolution — the ONLY source of asset identity.
        $root  = env('infra.rootDomain') ?: 'kfdigitals.com';
        $label = HostRegistry::labelFromHost((string) ($_SERVER['HTTP_HOST'] ?? ''), $root);
        $asset = null;
        if ($label !== null) {
            $claim = (new HostRegistry())->resolveWithAsset($label);
            if ($claim && $claim['claim_type'] === 'market_asset' && ! empty($claim['asset'])) {
                $asset = $claim['asset'];
            }
        }
        $visible = $asset !== null
            && ($asset['status'] ?? '') === 'published'
            && GrowthFlags::enabled('growth.assets')
            && GrowthFlags::enabled('growth.consumer_leads');

        if (! $visible) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Not found']);
        }

        // Honeypot — bots fill the invisible 'website' field. Fake success,
        // zero writes: no row, no event, no signal the trap fired.
        if (trim((string) $this->request->getPost('website')) !== '') {
            return $this->response->setJSON(['success' => true, 'message' => 'Request received']);
        }

        // Per-IP throttle.
        $key = 'marketlead_' . $this->request->getIPAddress();
        if (service('throttler')->check($key, self::RATE_CAP, self::RATE_WINDOW) === false) {
            return $this->response->setStatusCode(429)->setJSON([
                'success' => false,
                'message' => 'Too many requests — please try again later',
            ]);
        }

        // Lease context resolves server-side from the asset — a client can
        // never claim a branded or redirect context by POSTing one.
        $lease = null;
        if (GrowthFlags::enabled('growth.leasing')) {
            $lease = (new \App\Services\Growth\LeaseService($this->db))->currentForAsset((int) $asset['id']);
        }
        if ($lease !== null && $lease['mode'] === 'redirect') {
            // Redirect-mode hosts expose no intake surface.
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Not found']);
        }

        $result = $this->leads()->intake($asset, '/' . ltrim((string) $this->request->getPost('landing_path'), '/'), [
            'service_key'     => (string) $this->request->getPost('service_key'),
            'city'            => (string) $this->request->getPost('city'),
            'state_code'      => (string) $this->request->getPost('state_code'),
            'postal_code'     => (string) $this->request->getPost('postal_code'),
            'urgency'         => (string) $this->request->getPost('urgency'),
            'public_scope'    => (string) $this->request->getPost('public_scope'),
            'name'            => (string) $this->request->getPost('name'),
            'email'           => (string) $this->request->getPost('email'),
            'phone'           => (string) $this->request->getPost('phone'),
            'service_address' => (string) $this->request->getPost('service_address'),
            'private_scope'   => (string) $this->request->getPost('private_scope'),
            'consent'         => (string) $this->request->getPost('consent'),
            'utm'             => [
                'source'   => (string) $this->request->getPost('utm_source'),
                'medium'   => (string) $this->request->getPost('utm_medium'),
                'campaign' => (string) $this->request->getPost('utm_campaign'),
            ],
        ], [
            'ip'         => (string) $this->request->getIPAddress(),
            'user_agent' => (string) $this->request->getUserAgent(),
        ], $lease);

        if ($result['error'] !== null) {
            $messages = [
                'service_required'    => 'Please tell us what service you need',
                'location_required'   => 'City, state and ZIP are required',
                'invalid_urgency'     => 'Invalid timeline selection',
                'valid_email_required' => 'A valid email address is required',
                'valid_phone_required' => 'A valid phone number is required',
                'consent_required'    => 'Consent is required to match you with a provider',
                'legal_version_unavailable' => 'Service temporarily unavailable — please try again later',
                'consent_record_failed' => 'Service temporarily unavailable — please try again later',
                'intake_failed'       => 'Service temporarily unavailable — please try again later',
            ];
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => $messages[$result['error']] ?? 'Could not process your request',
            ]);
        }

        $lead = $result['lead'];
        // Funnel: a real submission lands server-side — same serving-mode
        // attribution as the page visit.
        if (! ($result['duplicate'] ?? false) && GrowthFlags::enabled('growth.cro')) {
            try {
                $target = $this->db->table('seo_targets')->where('asset_id', (int) $asset['id'])->get()->getRowArray();
                if ($target) {
                    (new \App\Services\Growth\FunnelService($this->db))->track(
                        (int) $target['id'], 'form_submit', '/',
                        $lease !== null ? 'overlay' : 'neutral',
                        $lease ? (int) $lease['id'] : null,
                        \App\Services\Growth\FunnelService::sessionKey(
                            (string) $this->request->getIPAddress(),
                            (string) $this->request->getUserAgent()
                        )
                    );
                }
            } catch (\Throwable $e) {
                log_message('warning', 'funnel form_submit track failed: ' . $e->getMessage());
            }
        }
        // Withdrawal links are ABSOLUTE on the root domain — they must keep
        // working even after the asset is paused/retired or its host changes.
        $rootDomain = env('infra.rootDomain') ?: 'kfdigitals.com';
        $withdrawUrl = 'https://' . $rootDomain . '/market-leads/withdraw/'
            . $lead['public_id'] . '/' . $this->leads()->withdrawalToken($lead['public_id']);
        // Response carries ONLY the public id + withdrawal link — never
        // anything that echoes contact data back into logs or browsers.
        return $this->response->setJSON([
            'success'  => true,
            'message'  => $result['duplicate']
                ? 'We already have your recent request for this service — no need to resubmit.'
                : 'Request received. We will match you with an available local provider.',
            'public_id' => $lead['public_id'],
            'withdraw'  => $withdrawUrl,
            'waitlist'  => ($lead['status'] ?? '') === 'pending_provider',
        ]);
    }

    // -------------------------------------------------------- withdrawal --

    /** GET /market-leads/withdraw/{publicId}/{token} — confirmation page. */
    public function withdrawConfirm(string $publicId, string $token)
    {
        $this->db = \Config\Database::connect();
        if (! hash_equals($this->leads()->withdrawalToken($publicId), $token)) {
            return $this->response->setStatusCode(404)->setBody($this->plainPage('Invalid link', 'This withdrawal link is invalid or has already been used.'));
        }
        $lead = $this->leads()->findByPublicId($publicId);
        if (! $lead) {
            return $this->response->setStatusCode(404)->setBody($this->plainPage('Not found', 'We could not find that request.'));
        }
        if ($lead['withdrawn_at'] !== null) {
            return $this->response->setBody($this->plainPage('Already withdrawn', 'This request was already withdrawn. Your contact details have been deleted.'));
        }
        $action = '/market-leads/withdraw/' . rawurlencode($publicId) . '/' . rawurlencode($token);
        $body   = '<form method="post" action="' . $action . '" style="margin-top:20px">'
            . '<button type="submit" style="background:#dc2626;color:#fff;border:0;border-radius:8px;padding:12px 24px;font-size:15px;cursor:pointer">Withdraw my request and delete my contact details</button>'
            . '</form>';
        return $this->response->setBody($this->plainPage(
            'Withdraw your service request',
            'Withdrawing removes your request from matching immediately and permanently deletes your contact details from this marketplace. This cannot be undone.' . $body
        ));
    }

    /** POST /market-leads/withdraw/{publicId}/{token} — execute. */
    public function withdrawExecute(string $publicId, string $token)
    {
        $this->db = \Config\Database::connect();
        $result = $this->leads()->withdraw($publicId, $token, [
            'ip'         => (string) $this->request->getIPAddress(),
            'user_agent' => (string) $this->request->getUserAgent(),
        ]);
        if (! $result['ok']) {
            return $this->response->setStatusCode(404)->setBody($this->plainPage('Invalid link', 'This withdrawal link is invalid or has already been used.'));
        }
        return $this->response->setBody($this->plainPage(
            'Request withdrawn',
            'Your service request has been withdrawn and your contact details permanently deleted from this marketplace.'
        ));
    }

    // ---------------------------------------------------------- helpers --

    /** Minimal standalone page — no branding pretense, no trackers. */
    private function plainPage(string $title, string $bodyHtml): string
    {
        return '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="robots" content="noindex,nofollow">'
            . '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . ' | KF Digitals</title>'
            . '<style>body{font-family:Inter,system-ui,sans-serif;background:#f8fafc;min-height:100vh;display:grid;place-items:center;color:#0f172a;margin:0}'
            . '.card{max-width:560px;padding:40px 32px;background:#fff;border:1px solid #e2e8f0;border-radius:16px;margin:24px}'
            . 'h1{font-size:1.4rem;margin:0 0 12px}p{color:#475569;line-height:1.6}</style></head>'
            . '<body><div class="card"><h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>'
            . '<p>' . $bodyHtml . '</p>'
            . '<p style="font-size:.8rem;color:#94a3b8;margin-top:24px">Operated by KF Digitals — a market availability service.</p>'
            . '</div></body></html>';
    }
}
