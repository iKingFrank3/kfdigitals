<?php

namespace App\Controllers\Staff;

/**
 * /staff/reports — staff activity + pipeline reporting (Phase 2).
 *
 * VAs see their own stats only; admins get a per-VA selector plus the
 * team aggregate. All metrics derive from tables that already exist —
 * lead_interactions, leads.owner_va_id, production_tasks — no schema.
 */
class ReportsController extends StaffBase
{
    private const RANGES = ['7' => 7, '30' => 30, '90' => 90];

    public function index()
    {
        $days  = (string) $this->request->getGet('days');
        $days  = isset(self::RANGES[$days]) ? self::RANGES[$days] : 30;
        $vaId  = $this->isAdmin() ? (int) $this->request->getGet('va') : (int) $this->staff['id'];

        return $this->response->setBody($this->staffView('reports', [
            'd'        => $this->metrics($days, $vaId),
            'days'     => $days,
            'vaId'     => $vaId,
            'vas'      => $this->isAdmin() ? $this->db->table('users')
                ->select('id, username, first_name, last_name')
                ->where('role', 'va')->where('is_active', 1)
                ->orderBy('username')->get()->getResultArray() : [],
            'isAdmin'  => $this->isAdmin(),
        ], 'reports', 'Reports | KF Staff'));
    }

    /** GET /staff/reports/data?days=&va= — JSON for charts/embeds. */
    public function data()
    {
        $days = (string) $this->request->getGet('days');
        $days = isset(self::RANGES[$days]) ? self::RANGES[$days] : 30;
        $vaId = $this->isAdmin() ? (int) $this->request->getGet('va') : (int) $this->staff['id'];
        return $this->response->setJSON(['success' => true, 'days' => $days, 'va' => $vaId] + $this->metrics($days, $vaId));
    }

    /**
     * All metrics for one VA (or the whole team when $vaId = 0 — admin only).
     * Every query tolerates the Phase-1 tables missing (pre-migration env).
     */
    private function metrics(int $days, int $vaId): array
    {
        $since   = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        $vaWhere = $vaId > 0 ? ' AND va_id = ' . $vaId : '';
        $out     = [
            'interactions' => ['total' => 0, 'by_kind' => [], 'per_day' => []],
            'followups'    => [],
            'pipeline'     => [],
            'conversion'   => ['preview_sent' => 0, 'checkout_sent' => 0, 'won' => 0],
            'production'   => ['open' => 0, 'completed' => 0, 'avg_days' => null],
        ];

        // ---- interactions ---------------------------------------------
        if ($this->db->tableExists('lead_interactions')) {
            $kindQ = "SELECT kind, COUNT(*) c, DATE(created_at) d FROM lead_interactions
                      WHERE created_at >= '{$since}'{$vaWhere} GROUP BY kind, DATE(created_at)
                      ORDER BY d";
            $perDay = [];
            foreach ($this->db->query($kindQ)->getResultArray() as $r) {
                $out['interactions']['by_kind'][$r['kind']] = ($out['interactions']['by_kind'][$r['kind']] ?? 0) + (int) $r['c'];
                $out['interactions']['total'] += (int) $r['c'];
                $perDay[$r['d']] = ($perDay[$r['d']] ?? 0) + (int) $r['c'];
            }
            $out['interactions']['per_day'] = $perDay;
        }

        // ---- follow-ups due -------------------------------------------
        $fb = $this->db->table('leads l')
            ->select('l.id, l.business_name, l.next_followup_date, l.lead_status')
            ->where('l.next_followup_date <=', date('Y-m-d'))
            ->where('l.next_followup_date IS NOT NULL', null, false)
            ->orderBy('l.next_followup_date', 'ASC')->limit(50);
        if ($this->db->fieldExists('owner_va_id', 'leads') && $vaId > 0) {
            $fb->where('l.owner_va_id', $vaId);
        }
        $out['followups'] = $fb->get()->getResultArray();

        // ---- pipeline snapshot by status ------------------------------
        $pb = $this->db->table('leads')->select('lead_status s, COUNT(*) c')->groupBy('lead_status');
        if ($this->db->fieldExists('owner_va_id', 'leads') && $vaId > 0) {
            $pb->where('owner_va_id', $vaId);
        }
        foreach ($pb->get()->getResultArray() as $r) {
            $out['pipeline'][$r['s']] = (int) $r['c'];
        }
        $out['conversion']['preview_sent']  = $out['pipeline']['preview_sent']  ?? 0;
        $out['conversion']['checkout_sent'] = $out['pipeline']['checkout_sent'] ?? 0;
        $out['conversion']['won']           = $out['pipeline']['won']           ?? 0;

        // ---- production throughput ------------------------------------
        if ($this->db->tableExists('production_tasks')) {
            $pw = $vaId > 0 ? "va_id = {$vaId} AND " : '';
            $open = $this->db->table('production_tasks')
                ->where($pw . "status != 'completed'", null, false)->countAllResults();
            $done = $this->db->query(
                "SELECT COUNT(*) c, AVG(DATEDIFF(COALESCE(completed_at, NOW()), created_at)) avg_days
                 FROM production_tasks WHERE {$pw}status = 'completed' AND completed_at >= '{$since}'"
            )->getRowArray();
            $out['production'] = [
                'open'      => (int) $open,
                'completed' => (int) ($done['c'] ?? 0),
                'avg_days'  => $done['avg_days'] !== null ? round((float) $done['avg_days'], 1) : null,
            ];
        }

        return $out;
    }
}
