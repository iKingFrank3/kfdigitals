<?php

namespace App\Controllers\Staff;

/**
 * /staff/compliance — admin-only compliance operations dashboard.
 *
 * Sections:
 *   - Consent evidence lookup by email/user id + CSV export
 *   - Suppression list management (add/remove)
 *   - Content reports queue (DMCA/abuse/accessibility triage)
 *   - Privacy requests queue (30-day clock, fulfillment notes)
 *
 * Every mutation writes a staff_audit row. Nothing here deletes evidence
 * — suppressions lift by deletion (they are operational state, not
 * evidence), but consent records are never touched.
 */
class ComplianceController extends StaffBase
{
    public function index()
    {
        $db = $this->db;
        $q  = strtolower(trim((string) $this->request->getGet('q')));

        $data = [
            'counts' => [
                'acceptances'  => $this->safeCount('user_legal_acceptances'),
                'billing_auth' => $this->safeCount('billing_authorizations'),
                'suppressions' => $this->safeCount('communication_suppressions'),
                'reports_new'  => $this->safeCount('content_reports', ['status' => 'new']),
                'privacy_open' => $this->safeCount('privacy_requests', ['status' => 'open'])
                               + $this->safeCount('privacy_requests', ['status' => 'in_progress']),
            ],
            'suppressions' => $this->safeQuery(
                'SELECT id, channel, source, reason, created_at, SUBSTRING(value_normalized, 1, 60) AS value_raw FROM communication_suppressions ORDER BY id DESC LIMIT 100'
            ),
            'reports' => $this->safeTable('content_reports', 'ORDER BY FIELD(status,\'new\',\'in_review\',\'resolved\',\'dismissed\'), id DESC LIMIT 50'),
            'privacyRequests' => $this->safeTable('privacy_requests', 'ORDER BY FIELD(status,\'open\',\'in_progress\',\'pending_verification\',\'completed\',\'denied\'), id DESC LIMIT 50'),
            'q' => $q, 'evidence' => null, 'evidenceSubject' => '',
        ];

        if ($q !== '') {
            $data['evidence'] = (new \App\Compliance\Services\ConsentRecorder())
                ->evidenceFor(is_numeric($q) ? (int) $q : null, is_numeric($q) ? null : $q);
            $data['evidenceSubject'] = $q;
        }

        return $this->response->setBody($this->staffView('compliance', $data, 'compliance', 'Compliance | KF Staff'));
    }

    /** GET /staff/compliance/evidence.csv?email=… — evidence export. */
    public function evidenceCsv()
    {
        $email = strtolower(trim((string) $this->request->getGet('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->bad('Valid email required', 422);
        }
        $rows = (new \App\Compliance\Services\ConsentRecorder())->evidenceFor(null, $email);
        $this->audit('compliance.evidence_export', 'email', null, ['email' => $email, 'rows' => count($rows)]);

        $out = "document,version,sha256,touchpoint,method,ip,accepted_at,consent_text\n";
        foreach ($rows as $r) {
            $out .= implode(',', array_map(static fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"', [
                $r['slug'], $r['version'], $r['sha256'], $r['touchpoint'], $r['method'],
                $r['ip_address'], $r['accepted_at'], $r['consent_text'],
            ])) . "\n";
        }
        return $this->response
            ->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="consent-evidence-' . preg_replace('/[^a-z0-9]/', '-', $email) . '.csv"')
            ->setBody($out);
    }

    /** POST /staff/compliance/suppression — add an email/phone suppression. */
    public function suppressionAdd()
    {
        $value   = trim((string) $this->request->getPost('value'));
        $channel = (string) $this->request->getPost('channel') === 'sms' ? 'sms' : 'email';
        $reason  = trim((string) $this->request->getPost('reason')) ?: 'staff_block';
        if ($value === '' || mb_strlen($value) > 190) {
            return $this->bad('Value required', 422);
        }
        (new \App\Compliance\Services\Suppressions())->add($value, $channel, $reason, 'staff_dashboard', (int) $this->staff['id']);
        $this->audit('compliance.suppression_add', $channel, null, ['value' => $value, 'reason' => $reason]);
        return $this->ok(['message' => 'Suppressed — no sends will reach ' . $value]);
    }

    /** POST /staff/compliance/suppression/lift — remove a suppression. */
    public function suppressionLift()
    {
        $id = (int) $this->request->getPost('id');
        if ($id <= 0) {
            return $this->bad('id required', 422);
        }
        $row = $this->db->table('communication_suppressions')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->bad('Not found', 404);
        }
        $this->db->table('communication_suppressions')->where('id', $id)->delete();
        $this->audit('compliance.suppression_lift', (string) $row['channel'], $id, ['value' => $row['value_raw'] ?? '']);
        return $this->ok(['message' => 'Suppression lifted']);
    }

    /** POST /staff/compliance/report — triage a content report. */
    public function reportUpdate()
    {
        $id     = (int) $this->request->getPost('id');
        $status = (string) $this->request->getPost('status');
        $notes  = trim((string) $this->request->getPost('notes'));
        if (! in_array($status, ['in_review', 'resolved', 'dismissed'], true)) {
            return $this->bad('Bad status', 422);
        }
        $this->db->table('content_reports')->where('id', $id)->update([
            'status'      => $status,
            'notes'       => $notes !== '' ? mb_substr($notes, 0, 2000) : null,
            'handled_by'  => in_array($status, ['resolved', 'dismissed'], true) ? (int) $this->staff['id'] : null,
            'resolved_at' => in_array($status, ['resolved', 'dismissed'], true) ? date('Y-m-d H:i:s') : null,
        ]);
        $this->audit('compliance.report_' . $status, 'content_report', $id);
        return $this->ok(['message' => 'Report ' . $status]);
    }

    /** POST /staff/compliance/privacy — advance a privacy request. */
    public function privacyUpdate()
    {
        $id     = (int) $this->request->getPost('id');
        $status = (string) $this->request->getPost('status');
        $notes  = trim((string) $this->request->getPost('notes'));
        if (! in_array($status, ['in_progress', 'completed', 'denied'], true)) {
            return $this->bad('Bad status', 422);
        }
        $this->db->table('privacy_requests')->where('id', $id)->update([
            'status'       => $status,
            'outcome'      => $notes !== '' ? mb_substr($notes, 0, 2000) : null,
            'handled_by'   => (int) $this->staff['id'],
            'completed_at' => in_array($status, ['completed', 'denied'], true) ? date('Y-m-d H:i:s') : null,
        ]);
        $this->audit('compliance.privacy_' . $status, 'privacy_request', $id);
        return $this->ok(['message' => 'Request ' . $status]);
    }

    // ---------------------------------------------------------- helpers --

    private function safeCount(string $table, array $where = []): int
    {
        try {
            if (! $this->db->tableExists($table)) {
                return 0;
            }
            $q = $this->db->table($table);
            foreach ($where as $k => $v) {
                $q->where($k, $v);
            }
            return (int) $q->countAllResults();
        } catch (\Throwable) {
            return 0;
        }
    }

    private function safeQuery(string $sql): array
    {
        try {
            return $this->db->query($sql)->getResultArray();
        } catch (\Throwable) {
            return [];
        }
    }

    private function safeTable(string $table, string $tail): array
    {
        try {
            if (! $this->db->tableExists($table)) {
                return [];
            }
            return $this->db->query('SELECT * FROM ' . $table . ' ' . $tail)->getResultArray();
        } catch (\Throwable) {
            return [];
        }
    }
}
