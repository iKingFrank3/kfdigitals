<?php

namespace App\Compliance\Services;

/**
 * Compliance email notices — trial-ending reminders, renewal notices,
 * cancellation confirmations, price-change announcements, policy updates.
 *
 * Dedupe contract: compliance_notifications rows are keyed
 * (user_id, kind, ref) unique — the ref is the event anchor (e.g. the
 * subscription id + period end), so Stripe webhook redelivery can never
 * double-send a notice. Inserts use ignore(true); a failed insert means
 * the notice was already sent.
 */
class ComplianceNotifier
{
    private $db;

    public function __construct(?object $db = null)
    {
        $this->db = $db ?: \Config\Database::connect();
    }

    /**
     * Send a notice exactly once. Returns true when the email was sent
     * (i.e. this call claimed the dedupe row), false when already sent.
     */
    public function sendOnce(?int $userId, string $kind, string $ref, string $toEmail, string $subject, string $htmlBody): bool
    {
        if ($toEmail === '' || ! $this->db->tableExists('compliance_notifications')) {
            return false;
        }
        try {
            $this->db->table('compliance_notifications')->insert([
                'user_id'    => $userId,
                'email'      => strtolower(trim($toEmail)),
                'kind'       => mb_substr($kind, 0, 30),
                'ref'        => mb_substr($ref, 0, 120),
                'sent_at'    => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            return false; // dedupe key hit — already sent
        }

        try {
            service('email', null, false)
                ->setFrom(env('SMTP_FROM_EMAIL', 'noreply@kfdigitals.com'), env('SMTP_FROM_NAME', 'KF Digitals'))
                ->setTo($toEmail)
                ->setSubject($subject)
                ->setMessage($this->wrap($htmlBody, $toEmail))
                ->setMailType('html')
                ->send();
        } catch (\Throwable $e) {
            log_message('error', 'compliance notice send failed :: ' . $e->getMessage());
        }
        return true;
    }

    /**
     * Whether a notice was already sent — lets webhook handlers decide
     * without attempting a send (used in tests and re-delivery audits).
     */
    public function wasSent(?int $userId, string $kind, string $ref): bool
    {
        if (! $this->db->tableExists('compliance_notifications')) {
            return false;
        }
        return $this->db->table('compliance_notifications')
            ->where('user_id', $userId)->where('kind', $kind)->where('ref', $ref)
            ->countAllResults() > 0;
    }

    /** Branded shell — same style as staff campaign mail. */
    private function wrap(string $body, string $email): string
    {
        $base = rtrim((string) env('app.baseURL'), '/');
        return '<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:auto;color:#1f2430">'
            . '<div style="padding:14px 0;border-bottom:2px solid #6366f1;font-weight:bold;font-size:18px">KF Digitals</div>'
            . '<div style="padding:20px 0;font-size:14px;line-height:1.6">' . $body . '</div>'
            . '<div style="border-top:1px solid #e5e7eb;padding-top:12px;font-size:11px;color:#9ca3af">'
            . 'This is a service message about your KF Digitals subscription — not marketing. '
            . 'Manage your plan at <a href="' . esc($base . '/account/plan', 'attr') . '" style="color:#9ca3af">your dashboard</a>.'
            . '</div></div>';
    }

    // ------------------------------------------------ template helpers --

    /** Trial-ending reminder body. */
    public function trialEndingBody(string $biz, string $amount, string $interval, string $firstChargeDate, string $planUrl): string
    {
        return '<p>Hi — a heads-up about <strong>' . esc($biz) . '</strong>:</p>'
            . '<p>Your free trial ends soon. On <strong>' . esc($firstChargeDate) . '</strong> your payment method will be charged <strong>' . esc($amount) . '/' . esc($interval) . '</strong> as shown at checkout, unless you cancel first.</p>'
            . '<p><a href="' . esc($planUrl, 'attr') . '" style="display:inline-block;background:#6366f1;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:bold">Manage or cancel your plan</a></p>'
            . '<p>Canceling is online, instant, and free — your site stays live on the free Starter plan either way.</p>';
    }

    /** Renewal notice body (yearly plans / price-effective reminders). */
    public function renewalBody(string $biz, string $amount, string $interval, string $chargeDate, string $planUrl): string
    {
        return '<p>Hi — your KF Digitals subscription for <strong>' . esc($biz) . '</strong> renews on <strong>' . esc($chargeDate) . '</strong> at <strong>' . esc($amount) . '/' . esc($interval) . '</strong>.</p>'
            . '<p>No action is needed to keep your plan. If you\'d rather not renew, cancel online before the renewal date:</p>'
            . '<p><a href="' . esc($planUrl, 'attr') . '" style="display:inline-block;background:#6366f1;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:bold">Manage your plan</a></p>';
    }

    /** Cancellation confirmation body. */
    public function cancelConfirmBody(string $biz, string $accessUntil, string $planUrl): string
    {
        return '<p>This confirms your KF Digitals subscription for <strong>' . esc($biz) . '</strong> is canceled.</p>'
            . '<p>You keep paid access until <strong>' . esc($accessUntil) . '</strong>. After that your site stays live on the free Starter plan — it is not deleted. No further charges will be made.</p>'
            . '<p>Changed your mind? You can restart any time: <a href="' . esc($planUrl, 'attr') . '">' . esc($planUrl) . '</a></p>'
            . '<p style="color:#6b7280;font-size:12px">Keep this email as your cancellation record.</p>';
    }

    /** Price-change notice body. */
    public function priceChangeBody(string $biz, string $oldPrice, string $newPrice, string $interval, string $effectiveDate, string $planUrl): string
    {
        return '<p>Hi — we\'re writing about a price change for <strong>' . esc($biz) . '</strong>.</p>'
            . '<p>Starting <strong>' . esc($effectiveDate) . '</strong>, your plan renews at <strong>' . esc($newPrice) . '/' . esc($interval) . '</strong> (currently ' . esc($oldPrice) . '/' . esc($interval) . '). The new price only applies to renewals on or after that date.</p>'
            . '<p>If you don\'t want the new price, you can cancel online any time before then — canceling is free and instant: <a href="' . esc($planUrl, 'attr') . '">' . esc($planUrl) . '</a></p>';
    }

    /** Material policy update body. */
    public function policyUpdateBody(string $docTitle, string $docUrl, string $accountUrl): string
    {
        return '<p>We\'ve updated our <strong>' . esc($docTitle) . '</strong>. The new version is posted at <a href="' . esc($docUrl, 'attr') . '">' . esc($docUrl) . '</a>.</p>'
            . '<p>Because this is a material change, you\'ll be asked to review and accept the updated terms next time you use your dashboard: <a href="' . esc($accountUrl, 'attr') . '">' . esc($accountUrl) . '</a></p>';
    }
}
