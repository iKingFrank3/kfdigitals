<?php

namespace App\Controllers\Staff;

/** /staff — ops overview: counts + pending queues. */
class DashboardController extends StaffBase
{
    public function index()
    {
        $db = $this->db;

        $counts = [
            'customers'    => $db->table('users')->where('role', 'user')->countAllResults(),
            'sites'        => $db->table('user_templates')->countAllResults(),
            'live_sites'   => $db->table('user_templates')->where('status', 'published')->countAllResults(),
            'paid_plans'   => $db->table('user_templates')->whereIn('plan', ['business', 'pro'])->countAllResults(),
            'pending_domains' => $db->table('domain_requests')->where('status', 'pending')->countAllResults(),
            'open_briefs'  => $db->table('service_purchases')->whereIn('status', ['requested', 'in_progress'])->countAllResults(),
            'new_leads'    => $db->table('leads')->where('lead_status', 'new')->countAllResults(),
        ];

        // Rough MRR: plan monthly-equivalent across active paid sites.
        // (No ut.plan = hp.slug join — collation mismatch between tables.)
        $mrr    = 0;
        $prices = [];
        foreach ($db->table('hosting_plans')->get()->getResultArray() as $p) {
            $prices[$p['slug']] = $p;
        }
        $rows = $db->table('user_templates')
            ->select('plan, billing_cycle')
            ->whereIn('plan', ['business', 'pro'])
            ->get()->getResultArray();
        foreach ($rows as $r) {
            $p    = $prices[$r['plan']] ?? [];
            $mrr += ($r['billing_cycle'] ?? 'monthly') === 'yearly'
                ? (int) round(((int) ($p['yearly_price_cents'] ?? 0)) / 12)
                : (int) ($p['price_cents'] ?? 0);
        }

        // Production queue: VAs see their open tasks; admins also see the
        // unassigned lane. Cap-gated so the card only renders for grantees.
        if ($db->tableExists('production_tasks')) {
            if ($this->can('production.view_assigned')) {
                $counts['my_tasks'] = $db->table('production_tasks')
                    ->where('va_id', (int) ($this->staff['id'] ?? 0))
                    ->whereNotIn('status', ['completed'])->countAllResults();
            }
            if ($this->isAdmin()) {
                $counts['unassigned_tasks'] = $db->table('production_tasks')
                    ->where('va_id IS NULL', null, false)
                    ->whereNotIn('status', ['completed'])->countAllResults();
            }
        }

        // Admin oversight: VAs awaiting Academy sign-off + missing today's
        // daily report — the two daily triage numbers.
        if ($this->isAdmin()) {
            if ($db->tableExists('va_onboarding')) {
                $counts['awaiting_signoff'] = $db->table('va_onboarding')
                    ->where('status', 'awaiting_signoff')->countAllResults();
            }
            if ($db->tableExists('va_daily_reports')) {
                $counts['reports_missing'] = count(
                    (new \App\Services\VaMetricsService($db))->missingReports(date('Y-m-d'))
                );
            }
        }

        $recent = $db->table('users u')
            ->select('u.id, u.email, u.username, u.first_name, u.last_name, u.created_at, COUNT(ut.id) AS sites')
            ->join('user_templates ut', 'ut.user_id = u.id', 'left')
            ->where('u.role', 'user')
            ->groupBy('u.id')->orderBy('u.id', 'DESC')->limit(8)->get()->getResultArray();

        return $this->response->setBody($this->staffView('dashboard', [
            'counts' => $counts,
            'mrr'    => $mrr,
            'recent' => $recent,
        ], 'dashboard', 'Staff Dashboard | KF Digitals'));
    }
}
