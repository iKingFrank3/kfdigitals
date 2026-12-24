<?php

namespace App\Compliance\Controllers;

use App\Controllers\BaseController;

/**
 * Privacy self-service.
 *
 *   GET  /privacy/preferences     cookie + marketing preferences (public —
 *                                 works for anonymous visitors via email)
 *   POST /privacy/preferences     save preferences, append consent events
 *   GET|POST /privacy/request     access / correction / deletion request
 *                                 intake with email verification
 *   GET  /privacy/request/verify  one-click verification link
 *
 * Requests enter as pending_verification; the verify link moves them to
 * 'open' for the staff queue. 30-day completion clock starts at verify.
 */
class PrivacyController extends BaseController
{
    // ------------------------------------------------------------ prefs --

    public function preferences()
    {
        $done = false;
        $error = '';
        $email = strtolower(trim((string) ($this->request->getPost('email') ?? $this->request->getGet('email') ?? '')));

        if (strtolower($this->request->getMethod()) === 'post') {
            $analytics = (bool) $this->request->getPost('analytics');
            $marketing = (bool) $this->request->getPost('marketing');
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Enter the email address your preferences apply to.';
            } else {
                try {
                    $rec = new \App\Compliance\Services\ConsentRecorder();
                    $ctx = ['ip' => (string) $this->request->getIPAddress(), 'user_agent' => (string) $this->request->getUserAgent()];
                    $rec->event('analytics_cookies', $analytics, ['email' => $email], 'privacy_preferences', null, $ctx);
                    $rec->event('marketing_email', $marketing, ['email' => $email], 'privacy_preferences', null, $ctx);

                    // Marketing withdrawal ALSO suppresses centrally —
                    // one action, every sender honors it.
                    if (! $marketing) {
                        (new \App\Compliance\Services\Suppressions())->add($email, 'email', 'preference_off', 'privacy_preferences');
                        if (\Config\Database::connect()->tableExists('leads')) {
                            \Config\Database::connect()->table('leads')->where('email', $email)
                                ->update(['unsubscribed_at' => date('Y-m-d H:i:s')]);
                        }
                    } else {
                        // Opting back IN lifts the suppression (same channel).
                        $this->liftSuppression($email);
                    }
                    // Mirror analytics choice into a cookie the front end can read.
                    $this->response->setCookie([
                        'name' => 'kf_analytics', 'value' => $analytics ? '1' : '0',
                        'expire' => 86400 * 365, 'path' => '/', 'httponly' => false, 'samesite' => 'Lax',
                    ]);
                    $done = true;
                } catch (\Throwable $e) {
                    log_message('error', 'privacy preferences failed :: ' . $e->getMessage());
                    $error = 'Could not save — please try again.';
                }
            }
        }

        // Current state for prefill.
        $current = ['analytics' => null, 'marketing' => null];
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                $rec = new \App\Compliance\Services\ConsentRecorder();
                $a = $rec->current('analytics_cookies', null, $email);
                $m = $rec->current('marketing_email', null, $email);
                $current['analytics'] = $a['granted'] ?? null;
                $current['marketing'] = $m['granted'] ?? null;
            } catch (\Throwable) {
            }
        }

        return $this->response->setBody(view('compliance/privacy_preferences', [
            'done' => $done, 'error' => $error, 'email' => $email, 'current' => $current,
        ]));
    }

    /** Remove an email suppression row (resubscribe path). */
    private function liftSuppression(string $email): void
    {
        try {
            \Config\Database::connect()->table('communication_suppressions')
                ->where('channel', 'email')->where('value_sha256', hash('sha256', strtolower(trim($email))))
                ->delete();
            \Config\Database::connect()->table('leads')->where('email', strtolower(trim($email)))
                ->update(['unsubscribed_at' => null]);
        } catch (\Throwable) {
        }
    }

    // ---------------------------------------------------------- request --

    public function request()
    {
        if (strtolower($this->request->getMethod()) === 'post') {
            return $this->submitRequest();
        }
        return $this->response->setBody(view('compliance/privacy_request', [
            'done' => false, 'error' => '', 'old' => [],
        ]));
    }

    private function submitRequest()
    {
        // Honeypot.
        if ((string) $this->request->getPost('website') !== '') {
            return $this->response->setBody(view('compliance/privacy_request', [
                'done' => true, 'error' => '', 'old' => [],
            ]));
        }

        $type    = (string) $this->request->getPost('type');
        $email   = strtolower(trim((string) $this->request->getPost('email')));
        $details = trim((string) $this->request->getPost('details'));
        $old     = compact('type', 'email', 'details');

        if (! in_array($type, ['access', 'correction', 'deletion'], true)) {
            return $this->renderRequest('Choose a request type.', $old);
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->renderRequest('A valid email is required — verification links go there.', $old);
        }

        try {
            $token = bin2hex(random_bytes(24));
            \Config\Database::connect()->table('privacy_requests')->insert([
                'email'             => mb_substr($email, 0, 190),
                'type'              => $type,
                'status'            => 'pending_verification',
                'details'           => $details !== '' ? $details : null,
                'verify_token_hash' => hash('sha256', $token),
                'verify_expires'    => date('Y-m-d H:i:s', strtotime('+48 hours')),
                'created_at'        => date('Y-m-d H:i:s'),
            ]);

            // Verification email — same envelope as transactional mail.
            $base = rtrim((string) env('app.baseURL'), '/');
            $link = $base . '/privacy/request/verify?t=' . $token;
            service('email', null, false)
                ->setFrom(env('SMTP_FROM_EMAIL', 'noreply@kfdigitals.com'), env('SMTP_FROM_NAME', 'KF Digitals'))
                ->setTo($email)
                ->setSubject('Confirm your privacy request — KF Digitals')
                ->setMessage('<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:auto;color:#1f2430">'
                    . '<div style="padding:14px 0;border-bottom:2px solid #6366f1;font-weight:bold;font-size:18px">KF Digitals</div>'
                    . '<div style="padding:20px 0;font-size:14px;line-height:1.6">'
                    . '<p>You (or someone using your address) submitted a privacy <strong>' . esc($type) . '</strong> request. Confirm it was you:</p>'
                    . '<p><a href="' . esc($link, 'attr') . '" style="display:inline-block;background:#6366f1;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:bold">Confirm my request</a></p>'
                    . '<p>The link expires in 48 hours. If you did not make this request, ignore this email — nothing happens.</p>'
                    . '</div></div>')
                ->setMailType('html')
                ->send();
        } catch (\Throwable $e) {
            log_message('error', 'privacy request failed :: ' . $e->getMessage());
            return $this->renderRequest('Something went wrong — please email contact@kfdigitals.com directly.', $old);
        }

        return $this->response->setBody(view('compliance/privacy_request', [
            'done' => true, 'error' => '', 'old' => [],
        ]));
    }

    /** GET /privacy/request/verify?t=… — one-click verification. */
    public function verify()
    {
        $token = (string) $this->request->getGet('t');
        $ok = false;
        if ($token !== '') {
            try {
                $row = \Config\Database::connect()->table('privacy_requests')
                    ->where('verify_token_hash', hash('sha256', $token))
                    ->where('status', 'pending_verification')
                    ->where('verify_expires >=', date('Y-m-d H:i:s'))
                    ->get()->getRowArray();
                if ($row) {
                    \Config\Database::connect()->table('privacy_requests')
                        ->where('id', (int) $row['id'])
                        ->update([
                            'status'      => 'open',
                            'verified_at' => date('Y-m-d H:i:s'),
                            'verify_token_hash' => null, // single-use
                        ]);
                    $ok = true;
                }
            } catch (\Throwable $e) {
                log_message('error', 'privacy verify failed :: ' . $e->getMessage());
            }
        }
        return $this->response->setBody(view('compliance/privacy_verify', ['ok' => $ok]));
    }

    private function renderRequest(string $error, array $old)
    {
        return $this->response->setBody(view('compliance/privacy_request', [
            'done' => false, 'error' => $error, 'old' => $old,
        ]));
    }
}
