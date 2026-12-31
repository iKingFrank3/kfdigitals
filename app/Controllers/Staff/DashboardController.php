<?php

namespace App\Controllers\Staff;

/** /staff — growth-platform overview: revenue, live products, fulfillment pipeline. */
class DashboardController extends StaffBase
{
    public function index()
    {
        $db  = $this->db;
        $now = gmdate('Y-m-d H:i:s');

        // ---- revenue ------------------------------------------------------
        $monthStart = gmdate('Y-m-01 00:00:00');
        $rev = $db->table('growth_orders')
            ->selectSum('expected_amount_cents', 'mtd')
            ->whereIn('status', ['paid', 'fulfilled', 'partially_refunded'])
            ->where('paid_at >=', $monthStart)
            ->get()->getRowArray();
        $revAll = $db->table('growth_orders')
            ->selectSum('expected_amount_cents', 'total')
            ->whereIn('status', ['paid', 'fulfilled', 'partially_refunded'])
            ->get()->getRowArray();

        // ---- live products -------------------------------------------------
        $counts = [
            'orders_mtd'      => $db->table('growth_orders')->whereIn('status', ['paid', 'fulfilled'])->where('paid_at >=', $monthStart)->countAllResults(),
            'seo_subs'        => $db->table('growth_subscriptions')->whereIn('status', ['active', 'trialing', 'past_due'])->countAllResults(),
            'leases'          => $db->table('asset_leases')->where('status', 'active')->countAllResults(),
            'leases_expiring' => $db->table('asset_leases')->where('status', 'active')->where('ends_at <=', gmdate('Y-m-d H:i:s', strtotime('+30 days')))->countAllResults(),
            'hosting'         => $db->table('hosting_entitlements')->where('status', 'active')->countAllResults(),
            'comp_expiring'   => $db->table('hosting_entitlements')->where('status', 'active')->where('comp_until IS NOT NULL', null, false)->where('comp_until <=', gmdate('Y-m-d H:i:s', strtotime('+30 days')))->countAllResults(),
            'domains_active'  => $db->table('growth_domains')->where('status', 'active')->countAllResults(),
            'new_leads'       => $db->table('leads')->where('lead_status', 'new')->countAllResults(),
            'customers'       => $db->table('users')->where('role', 'user')->countAllResults(),
        ];

        // ---- fulfillment pipeline ------------------------------------------
        $pipeline = [
            'domain_tasks'  => $db->table('domain_fulfillment_tasks')->whereIn('status', ['pending', 'in_progress'])->countAllResults(),
            'exports_open'  => $db->table('website_exports')->whereIn('status', ['queued', 'building'])->countAllResults(),
            'exports_failed' => $db->table('website_exports')->where('status', 'failed')->countAllResults(),
            'dns_pending'   => $db->table('domain_requests')->where('status', 'pending')->countAllResults(),
            'orders_review' => $db->table('growth_orders')->where('status', 'review')->countAllResults(),
            'open_briefs'   => $db->table('service_purchases')->whereIn('status', ['requested', 'in_progress'])->countAllResults(),
        ];
        if ($db->tableExists('growth_work_items')) {
            $pipeline['work_items'] = $db->table('growth_work_items')->whereNotIn('status', ['done', 'cancelled'])->countAllResults();
        }

        // ---- recent orders -------------------------------------------------
        $recent = $db->table('growth_orders o')
            ->select('o.id, o.public_id, o.status, o.expected_amount_cents, o.currency, o.paid_at, o.created_at, f.purpose, u.email')
            ->join('growth_offers f', 'f.id = o.offer_id', 'left')
            ->join('users u', 'u.id = o.buyer_user_id', 'left')
            ->orderBy('o.id', 'DESC')->limit(10)->get()->getResultArray();

        // ---- admin triage --------------------------------------------------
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

        return $this->response->setBody($this->staffView('dashboard', [
            'counts'   => $counts,
            'pipeline' => $pipeline,
            'mrr_mtd'  => (int) ($rev['mtd'] ?? 0),
            'rev_all'  => (int) ($revAll['total'] ?? 0),
            'recent'   => $recent,
        ], 'dashboard', 'Staff Dashboard | KF Digitals'));
    }
}
