<?php

namespace App\Controllers\Account;

/**
 * /account/leads — lead inbox.
 * Rows come from booking_requests (the customer-site form capture).
 * lead_status: new | contacted | won | lost. lead_notes: owner notes.
 */
class LeadsController extends AccountBase
{
    private const STATUSES = ['new', 'contacted', 'won', 'lost'];

    /** GET /account/leads */
    public function index()
    {
        $rows = $this->leads();
        return $this->response->setBody($this->accountView('leads', [
            'leads'    => $rows,
            'statuses' => self::STATUSES,
            'counts'   => $this->counts(),
        ], 'leads', 'Leads | KF Digitals'));
    }

    /** POST /account/leads/status — {id, status} */
    public function setStatus()
    {
        $id     = (int) $this->request->getPost('id');
        $status = (string) $this->request->getPost('status');
        if (! in_array($status, self::STATUSES, true)) {
            return $this->bad('Invalid status', 422);
        }
        $lead = $this->ownLead($id);
        if (! $lead) {
            return $this->bad('Not found', 404);
        }
        $this->db->table('booking_requests')->where('id', $id)->update(['lead_status' => $status]);
        return $this->ok();
    }

    /** POST /account/leads/notes — {id, notes} */
    public function saveNote()
    {
        $id    = (int) $this->request->getPost('id');
        $notes = mb_substr(trim((string) $this->request->getPost('notes')), 0, 2000);
        $lead  = $this->ownLead($id);
        if (! $lead) {
            return $this->bad('Not found', 404);
        }
        $this->db->table('booking_requests')->where('id', $id)->update(['lead_notes' => $notes]);
        return $this->ok();
    }

    // ------------------------------------------------------------ helpers --

    private function leads(): array
    {
        try {
            return $this->db->table('booking_requests')
                ->where('user_id', (int) $this->user['id'])
                ->orderBy('created_at', 'DESC')->get(200)->getResultArray();
        } catch (\Throwable) {
            return [];
        }
    }

    private function counts(): array
    {
        $out = array_fill_keys(self::STATUSES, 0);
        foreach ($this->leads() as $l) {
            $s = (string) ($l['lead_status'] ?? 'new');
            $out[$s] = ($out[$s] ?? 0) + 1;
        }
        return $out;
    }

    private function ownLead(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $row = $this->db->table('booking_requests')->where('id', $id)->get()->getRowArray();
        return $row && (int) $row['user_id'] === (int) $this->user['id'] ? $row : null;
    }
}
