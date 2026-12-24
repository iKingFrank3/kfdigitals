<?php

namespace App\Controllers\Staff;

use App\Academy\Targets;
use App\Services\VaMetricsService;

/**
 * /staff/reports/daily — admin view of VA daily reports: by VA/date,
 * "missing today" flags, mark reviewed + admin note.
 */
class DailyReportsController extends StaffBase
{
    private VaMetricsService $metrics;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->metrics = new VaMetricsService($this->db);
    }

    /** GET /staff/reports/daily?date=&va= */
    public function index()
    {
        $raw  = (string) $this->request->getGet('date');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) ? $raw : date('Y-m-d');
        $vaId = (int) $this->request->getGet('va');

        $b = $this->db->tableExists('va_daily_reports')
            ? $this->db->table('va_daily_reports r')
                ->select('r.*, u.email, u.username, u.first_name, u.last_name')
                ->join('users u', 'u.id = r.user_id', 'left')
                ->where('r.report_date', $date)
                ->orderBy('u.email')
            : null;
        if ($b && $vaId > 0) {
            $b->where('r.user_id', $vaId);
        }
        $reports = $b ? $b->get()->getResultArray() : [];

        return $this->response->setBody($this->staffView('daily_reports', [
            'reports' => $reports,
            'missing' => $this->metrics->missingReports($date),
            'fields'  => Targets::reportFields(),
            'date'    => $date,
            'vaId'    => $vaId,
            'vas'     => $this->db->table('users')
                ->select('id, email, username')->where('role', 'va')
                ->orderBy('email')->get()->getResultArray(),
        ], 'reports', 'Daily reports | KF Staff'));
    }

    /** POST {id, admin_note, reviewed} — mark reviewed / save admin note. */
    public function review()
    {
        $id = (int) $this->request->getPost('id');
        if (! $this->db->tableExists('va_daily_reports')) {
            return $this->bad('Reports table not migrated', 422);
        }
        $row = $this->db->table('va_daily_reports')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->bad('Report not found', 404);
        }
        $reviewed = (int) $this->request->getPost('reviewed');
        $patch    = [
            'admin_note'  => mb_substr(trim((string) $this->request->getPost('admin_note')), 0, 4000),
            'reviewed_by' => $reviewed ? (int) $this->staff['id'] : null,
            'reviewed_at' => $reviewed ? date('Y-m-d H:i:s') : null,
        ];
        $this->db->table('va_daily_reports')->where('id', $id)->update($patch);
        $this->audit('va.report_review', 'va_daily_reports', $id,
            ['reviewed' => $reviewed, 'va' => (int) $row['user_id']]);
        return $this->ok(['message' => $reviewed ? 'Marked reviewed' : 'Note saved']);
    }
}
