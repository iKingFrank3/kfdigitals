<?php

namespace App\Controllers\Staff;

use App\Services\UnsubscribeToken;

/** /staff/email — admin-only: audience, test send, campaign blast + log. */
class EmailController extends StaffBase
{
    public function index()
    {
        $audience = $this->audience();
        return $this->response->setBody($this->staffView('email', [
            'audience'  => $audience,
            'unsubbed'  => (int) $this->db->table('leads')->where('unsubscribed_at IS NOT NULL', null, false)->countAllResults(),
            'campaigns' => $this->db->table('email_campaigns')->orderBy('id', 'DESC')->limit(20)->get()->getResultArray(),
        ], 'email', 'Email marketing | KF Staff'));
    }

    /** POST — send a test email to the logged-in admin. Verifies SMTP live. */
    public function test()
    {
        $to = $this->staff['email'] ?? null;
        if (! $to) {
            return $this->bad('Your account has no email', 422);
        }
        $ok = $this->sendOne($to, 'KF test email', $this->wrap('This is a test send from the KF staff portal — SMTP is working.'));
        if (! $ok['ok']) {
            return $this->bad('Send failed: ' . $ok['err'], 502);
        }
        return $this->ok(['message' => "Test email sent to {$to}"]);
    }

    /** POST {subject, body} — blast the consented audience. */
    public function send()
    {
        $subject = mb_substr(trim((string) $this->request->getPost('subject')), 0, 255);
        $body    = trim((string) $this->request->getPost('body'));
        if ($subject === '' || $body === '') {
            return $this->bad('Subject and body required', 422);
        }
        $audience = $this->audience();
        if (empty($audience)) {
            return $this->bad('Audience is empty', 422);
        }

        $cid = (int) $this->db->table('email_campaigns')->insert([
            'subject'       => $subject,
            'body'          => $body,
            'audience_size' => count($audience),
            'created_by'    => (int) $this->staff['id'],
            'created_at'    => date('Y-m-d H:i:s'),
        ], true);

        $sent = 0;
        $fail = 0;
        foreach ($audience as $a) {
            $html = $this->wrap(nl2br(esc($body)), (string) $a['email']);
            $r    = $this->sendOne((string) $a['email'], $subject, $html);
            $r['ok'] ? $sent++ : $fail++;
            $this->db->table('email_sends')->insert([
                'campaign_id' => $cid,
                'email'       => $a['email'],
                'ok'          => $r['ok'] ? 1 : 0,
                'error'       => $r['err'],
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        }
        $this->db->table('email_campaigns')->where('id', $cid)->update(['sent' => $sent, 'failed' => $fail]);
        log_message('warning', "staff email campaign#{$cid}: {$sent} sent, {$fail} failed by admin#{$this->staff['id']}");
        return $this->ok(['message' => "Campaign sent — {$sent} delivered, {$fail} failed"]);
    }

    private function audience(): array
    {
        $rows = $this->db->table('leads')
            ->select('id, email, business_name, funnel_stage, created_at')
            ->where('marketing_consent', 1)
            ->where("(unsubscribed_at IS NULL)", null, false)
            ->orderBy('id', 'DESC')->get()->getResultArray();
        // Central suppression filter — covers unsubscribes, preference
        // withdrawals, bounces, and staff blocks regardless of how the
        // legacy lead flag is set. Failure here must FAIL CLOSED for a
        // marketing blast: better to send nothing than mail suppressed
        // recipients.
        try {
            return (new \App\Compliance\Services\Suppressions())->filter($rows, 'email', 'email');
        } catch (\Throwable $e) {
            log_message('critical', 'suppression filter failed — marketing audience emptied :: ' . $e->getMessage());
            return [];
        }
    }

    /** Branded HTML shell + per-recipient signed unsubscribe footer. */
    private function wrap(string $body, ?string $email = null): string
    {
        $unsub = $email ? (new UnsubscribeToken())->link($email) : '#';
        return '<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:auto;color:#1f2430">'
            . '<div style="padding:14px 0;border-bottom:2px solid #6366f1;font-weight:bold;font-size:18px">KF Digitals</div>'
            . '<div style="padding:20px 0;font-size:14px;line-height:1.6">' . $body . '</div>'
            . '<div style="border-top:1px solid #e5e7eb;padding-top:12px;font-size:11px;color:#9ca3af">'
            . 'You\'re receiving this because you signed up at kfdigitals.com. '
            . '<a href="' . esc($unsub) . '" style="color:#9ca3af">Unsubscribe</a></div></div>';
    }

    /** One-shot send via CI4 Email (SMTP). Returns {ok, err}. */
    private function sendOne(string $to, string $subject, string $html): array
    {
        // service('email') is shared — a fresh instance per recipient stops
        // setTo() accumulating the whole campaign list onto every message.
        $email = service('email', null, false);
        $email->setFrom(env('SMTP_FROM_EMAIL', 'noreply@kfdigitals.com'), env('SMTP_FROM_NAME', 'KF Digitals'));
        // RFC 8058 one-click unsubscribe headers — required by Gmail/Yahoo
        // bulk-sender rules and what powers the native Unsubscribe button.
        // Same signed URL as the body footer; POST accepted at the endpoint.
        $unsub = (new UnsubscribeToken())->link($to);
        $email->setHeader('List-Unsubscribe', '<' . $unsub . '>')
            ->setHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
        $ok = $email->setTo($to)->setSubject($subject)->setMessage($html)->setMailType('html')->send();
        if (! $ok) {
            $err = $email->printDebugger(['headers', 'subject']);
            return ['ok' => false, 'err' => mb_substr(strip_tags($err), 0, 490)];
        }
        return ['ok' => true, 'err' => null];
    }
}
