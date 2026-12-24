<?php

namespace App\Controllers\Account;

/** /account/support — customer ticket list + open-a-ticket form. */
class SupportController extends AccountBase
{
    private const CATEGORIES = ['general', 'technical', 'billing', 'bug_report', 'feature_request'];
    private const PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    public function index()
    {
        return $this->response->setBody($this->accountView('support', [
            'tickets'    => $this->myTickets(),
            'categories' => self::CATEGORIES,
            'priorities' => self::PRIORITIES,
        ], 'support', 'Support | KF Digitals'));
    }

    /** POST — create a support ticket. */
    public function store()
    {
        $subject = mb_substr(trim((string) $this->request->getPost('subject')), 0, 255);
        $message = mb_substr(trim((string) $this->request->getPost('message')), 0, 5000);
        $cat     = (string) $this->request->getPost('category');
        $pri     = (string) $this->request->getPost('priority');
        if ($subject === '' || $message === '') {
            return $this->bad('Subject and message required', 422);
        }

        // Same email+subject within 5 min = accidental double-submit.
        $dup = $this->db->table('support_tickets')
            ->where('customer_email', $this->user['email'])
            ->where('subject', $subject)
            ->where('created_at >', date('Y-m-d H:i:s', strtotime('-5 minutes')))
            ->countAllResults();
        if ($dup) {
            return $this->ok(['message' => 'Ticket already received']);
        }

        $u = $this->user;
        $this->db->table('support_tickets')->insert([
            'ticket_number'  => 'KF-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8)),
            'customer_name'  => mb_substr(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: (string) $u['username'], 0, 150),
            'customer_email' => $u['email'],
            'customer_phone' => $u['phone'] ?? null,
            'subject'        => $subject,
            'category'       => in_array($cat, self::CATEGORIES, true) ? $cat : 'general',
            'priority'       => in_array($pri, self::PRIORITIES, true) ? $pri : 'medium',
            'status'         => 'open',
            'description'    => $message,
        ]);
        return $this->ok(['message' => 'Ticket opened — we\'ll reply by email soon']);
    }

    private function myTickets(): array
    {
        return $this->db->table('support_tickets')
            ->select('id, ticket_number, subject, category, priority, status, created_at')
            ->where('customer_email', $this->user['email'])
            ->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
    }
}
