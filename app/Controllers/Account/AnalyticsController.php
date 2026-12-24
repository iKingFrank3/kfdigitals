<?php

namespace App\Controllers\Account;

/**
 * /account/analytics — site activity summary + usage-based upsells.
 * Sourced from tables we already write: booking_requests (leads/bookings),
 * store_orders, blog_posts. No separate tracking pixel yet.
 */
class AnalyticsController extends AccountBase
{
    /** GET /account/analytics */
    public function index()
    {
        if (! $this->site) {
            return $this->response->setBody($this->noSiteView('analytics', 'Analytics | KF Digitals'));
        }
        return $this->response->setBody($this->accountView('analytics', [
            'series'   => $this->leadSeries(),
            'totals'   => $this->totals(),
            'features' => $this->features,
            'plan'     => $this->features['plan'] ?? 'starter',
        ], 'analytics', 'Analytics | KF Digitals'));
    }

    // ------------------------------------------------------------ helpers --

    /** Leads per day for the last 30 days (site form captures). */
    private function leadSeries(): array
    {
        $days = [];
        for ($i = 29; $i >= 0; $i--) {
            $days[date('Y-m-d', strtotime("-{$i} days"))] = 0;
        }
        try {
            $rows = $this->db->table('booking_requests')
                ->select("DATE(created_at) AS d, COUNT(*) AS n")
                ->where('user_id', (int) $this->user['id'])
                ->where('created_at >=', date('Y-m-d', strtotime('-29 days')))
                ->groupBy('d')->get()->getResultArray();
            foreach ($rows as $r) {
                if (isset($days[$r['d']])) {
                    $days[$r['d']] = (int) $r['n'];
                }
            }
        } catch (\Throwable) {
        }
        return $days;
    }

    private function totals(): array
    {
        $uid = (int) $this->user['id'];
        $count = function (string $table, array $where = []) use ($uid) {
            try {
                return (int) $this->db->table($table)->where('user_id', $uid)->where($where)->countAllResults();
            } catch (\Throwable) {
                return 0;
            }
        };
        return [
            'leads'    => $count('booking_requests'),
            'leads_30' => $count('booking_requests', ['created_at >=' => date('Y-m-d H:i:s', strtotime('-30 days'))]),
            'pending'  => $count('booking_requests', ['status' => 'pending']),
            'posts'    => $count('blog_posts', ['status' => 'published']),
            'orders'   => $count('store_orders'),
            'revenue'  => $this->revenue(),
        ];
    }

    private function revenue(): float
    {
        try {
            $r = $this->db->table('store_orders')
                ->selectSum('total')->where('user_id', (int) $this->user['id'])
                ->whereNotIn('status', ['cancelled', 'refunded'])->get()->getRowArray();
            return (float) ($r['total'] ?? 0);
        } catch (\Throwable) {
            return 0.0;
        }
    }
}
