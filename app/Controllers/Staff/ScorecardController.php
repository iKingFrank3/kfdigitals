<?php

namespace App\Controllers\Staff;

use App\Academy\Targets;
use App\Services\VaMetricsService;

/**
 * /staff/scorecard — §37 weekly scorecard: targets vs actuals.
 * VAs see their own week; admins get a VA selector plus the Friday
 * review note (§39 prompts) per VA per week.
 */
class ScorecardController extends StaffBase
{
    private VaMetricsService $metrics;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->metrics = new VaMetricsService($this->db);
    }

    /** GET /staff/scorecard?week=YYYY-MM-DD&va=N */
    public function index()
    {
        // Week param → its Monday; default = current week.
        $raw   = (string) $this->request->getGet('week');
        $base  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) ? $raw : date('Y-m-d');
        $monday = date('Y-m-d', strtotime('monday this week', strtotime($base)));

        $vaId = $this->isAdmin()
            ? ((int) $this->request->getGet('va') ?: (int) $this->staff['id'])
            : (int) $this->staff['id'];

        $review = null;
        if ($this->isAdmin() && $this->db->tableExists('va_weekly_reviews')) {
            $review = $this->db->table('va_weekly_reviews')
                ->where('user_id', $vaId)->where('week_start', $monday)
                ->get()->getRowArray();
        }

        return $this->response->setBody($this->staffView('scorecard', [
            'card'      => $this->metrics->scorecard($vaId, $monday),
            'targets'   => Targets::weeklyTargets(),
            'formulas'  => Targets::scorecardFormulas(),
            'prompts'   => Targets::fridayPrompts(),
            'vaId'      => $vaId,
            'vas'       => $this->isAdmin() ? $this->db->table('users')
                ->select('id, username, email, first_name, last_name')
                ->where('role', 'va')->where('is_active', 1)
                ->orderBy('username')->get()->getResultArray() : [],
            'isAdmin'   => $this->isAdmin(),
            'review'    => $review,
            'prevWeek'  => date('Y-m-d', strtotime($monday . ' -7 days')),
            'nextWeek'  => date('Y-m-d', strtotime($monday . ' +7 days')),
            'isCurrent' => $monday === date('Y-m-d', strtotime('monday this week')),
        ], 'scorecard', 'Scorecard | KF Staff'));
    }

    /** POST {user_id, week_start, notes} — admin Friday review note. */
    public function review()
    {
        if (! $this->isAdmin()) {
            return $this->bad('Admin only', 403);
        }
        $vaId = (int) $this->request->getPost('user_id');
        $week = (string) $this->request->getPost('week_start');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $week)) {
            return $this->bad('Invalid week', 422);
        }
        if (! $this->db->table('users')->where('id', $vaId)->where('role', 'va')->countAllResults()) {
            return $this->bad('Not a VA account', 422);
        }
        if (! $this->db->tableExists('va_weekly_reviews')) {
            return $this->bad('Reviews table not migrated', 422);
        }
        $notes = mb_substr(trim((string) $this->request->getPost('notes')), 0, 4000);
        $existing = $this->db->table('va_weekly_reviews')
            ->where('user_id', $vaId)->where('week_start', $week)->get()->getRowArray();
        if ($existing) {
            $this->db->table('va_weekly_reviews')->where('id', (int) $existing['id'])
                ->update(['notes' => $notes, 'created_by' => (int) $this->staff['id']]);
        } else {
            $this->db->table('va_weekly_reviews')->insert([
                'user_id'    => $vaId,
                'week_start' => $week,
                'notes'      => $notes,
                'created_by' => (int) $this->staff['id'],
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        $this->audit('va.weekly_review', 'user', $vaId, ['week' => $week]);
        return $this->ok(['message' => 'Review saved']);
    }
}
