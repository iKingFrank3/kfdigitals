<?php

namespace App\Services;

/**
 * VA daily-ops metrics.
 *
 *  dailyPrefill()  — auto-counted fields for the §36 daily report.
 *                    Everything the schema can honestly measure is
 *                    prefilled; the VA confirms/edits and fills the rest.
 *  scorecard()     — §37 weekly formulas against live CRM data.
 *  queues()        — the Today page's live work queues.
 *
 * Counting rules (documented honestly where proxies are used):
 *  - "unique contacted"   = DISTINCT lead_id in lead_interactions by this VA
 *  - "unique responding"  = owned leads at/after 'responded' status
 *  - previews             = staff_audit 'prospect.preview' rows
 *  - client access        = staff_audit 'prospect.access' rows
 *  - checkout links       = staff_audit 'prospect.checkout_link' rows
 *  - wins/sales           = site_drafts moved to 'paid' on this VA's leads
 *  - revenue              = not derivable → NULL (VA reports it manually)
 *
 * Every query tolerates the Phase-1 tables missing.
 */
class VaMetricsService
{
    /** Pipeline stages at or past "responded". */
    public const RESPONDED_STAGES = [
        'responded', 'qualified', 'preview_sent', 'proposal_sent',
        'checkout_sent', 'negotiation', 'won',
    ];

    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: \Config\Database::connect();
    }

    // --------------------------------------------------- daily prefill ----

    /**
     * Auto-counted §36 fields for one VA on one date (Y-m-d).
     * Manual fields are absent — the view merges defaults.
     */
    public function dailyPrefill(int $vaId, string $date): array
    {
        $day    = $this->db->escapeString($date);
        $out    = [];
        $prefix = "va_id = {$vaId} AND created_at >= '{$day} 00:00:00' AND created_at <= '{$day} 23:59:59'";

        // lead_interactions by kind
        if ($this->db->tableExists('lead_interactions')) {
            $kinds = [];
            foreach ($this->db->query(
                "SELECT kind, COUNT(*) c FROM lead_interactions WHERE {$prefix} GROUP BY kind"
            )->getResultArray() as $r) {
                $kinds[$r['kind']] = (int) $r['c'];
            }
            $out['emails']    = $kinds['email'] ?? 0;
            // "DMs" aren't a first-class kind — calls/meetings/notes map to
            // logged conversations; the VA keeps the true DM count manually.
            $out['dms']       = ($kinds['note'] ?? 0);
            $out['followups'] = (int) ($this->db->query(
                "SELECT COUNT(*) c FROM lead_interactions
                 WHERE va_id = {$vaId} AND next_followup_date IS NOT NULL
                   AND created_at >= '{$day} 00:00:00' AND created_at <= '{$day} 23:59:59'"
            )->getRow('c') ?? 0);
        }

        // leads added today (owned by this VA)
        if ($this->db->fieldExists('owner_va_id', 'leads')) {
            $out['leads_added'] = $this->db->table('leads')
                ->where('owner_va_id', $vaId)
                ->where('created_at >=', $date . ' 00:00:00')
                ->where('created_at <=', $date . ' 23:59:59')
                ->countAllResults();
        }

        // staff_audit actions — legacy prospect.* rows kept for history;
        // growth.quote_issued is the post-consolidation offer metric.
        if ($this->db->tableExists('staff_audit')) {
            $auditDay = "actor_id = {$vaId} AND created_at >= '{$day} 00:00:00' AND created_at <= '{$day} 23:59:59'";
            foreach (['prospect.preview' => 'previews_delivered',
                      'prospect.access'   => 'client_access',
                      'prospect.checkout_link' => 'checkout_links',
                      'growth.quote_issued'    => 'quotes_issued'] as $action => $key) {
                $out[$key] = $this->db->table('staff_audit')
                    ->where($auditDay, null, false)->where('action', $action)
                    ->countAllResults();
            }
        }

        // wins: drafts paid today on leads this VA owns
        if ($this->db->tableExists('site_drafts')) {
            $join = $this->db->fieldExists('owner_va_id', 'leads')
                ? "JOIN leads l ON l.id = d.lead_id AND l.owner_va_id = {$vaId}"
                : "JOIN leads l ON l.id = d.lead_id";
            $out['sales'] = (int) ($this->db->query(
                "SELECT COUNT(*) c FROM site_drafts d {$join}
                 WHERE d.status = 'paid'
                   AND d.updated_at >= '{$day} 00:00:00' AND d.updated_at <= '{$day} 23:59:59'"
            )->getRow('c') ?? 0);
        }

        // site builds — growth_work_items since the staff consolidation
        // (assigned_to ↔ va_id; done.updated_at ↔ completed_at; blocked ↔
        // awaiting_customer "waiting" state).
        if ($this->db->tableExists('growth_work_items')) {
            $out['prod_started'] = $this->db->table('growth_work_items')
                ->where('type', 'site_build')->where('assigned_to', $vaId)
                ->where('created_at >=', $date . ' 00:00:00')
                ->where('created_at <=', $date . ' 23:59:59')
                ->countAllResults();
            $out['prod_completed'] = $this->db->table('growth_work_items')
                ->where('type', 'site_build')->where('assigned_to', $vaId)
                ->where('status', 'done')
                ->where('updated_at >=', $date . ' 00:00:00')
                ->where('updated_at <=', $date . ' 23:59:59')
                ->countAllResults();
            $out['prod_waiting'] = $this->db->table('growth_work_items')
                ->where('type', 'site_build')->where('assigned_to', $vaId)
                ->where('status', 'blocked')
                ->countAllResults();
        }

        return $out;
    }

    // -------------------------------------------------------- scorecard ----

    /**
     * §37 weekly scorecard for one VA. $weekStart is a Y-m-d Monday.
     * Returns actuals + formulas; rates are null when the denominator
     * is zero (division-safe, mirrors "report honestly").
     */
    public function scorecard(int $vaId, string $weekStart): array
    {
        $start = date('Y-m-d', strtotime($weekStart));
        $end   = date('Y-m-d', strtotime($start . ' +6 days'));
        $from  = $start . ' 00:00:00';
        $to    = $end   . ' 23:59:59';

        $a = [
            'unique_contacted'   => 0,
            'unique_responding'  => 0,
            'qualified_convos'   => 0,
            'previews_sent'      => 0,
            'checkout_links'     => 0,
            'quotes_issued'      => 0,
            'paid_customers'     => 0,
            'researched'         => 0,
            'first_contacts'     => 0,
            'published_sites'    => 0,
            'va_hours'           => 0.0,
            'revenue_cents'      => null, // reported via daily reports
        ];

        // unique contacted + first contacts (interactions by lead)
        if ($this->db->tableExists('lead_interactions')) {
            $a['unique_contacted'] = (int) ($this->db->query(
                "SELECT COUNT(DISTINCT lead_id) c FROM lead_interactions
                 WHERE va_id = {$vaId} AND created_at BETWEEN '{$from}' AND '{$to}'"
            )->getRow('c') ?? 0);
            // "first contacts" = leads whose FIRST interaction by anyone
            // happened this week by this VA.
            $a['first_contacts'] = (int) ($this->db->query(
                "SELECT COUNT(*) c FROM (
                    SELECT lead_id, MIN(created_at) first_at, MIN(va_id) first_va
                    FROM lead_interactions GROUP BY lead_id
                 ) x WHERE x.first_va = {$vaId}
                   AND x.first_at BETWEEN '{$from}' AND '{$to}'"
            )->getRow('c') ?? 0);
        }

        // leads this VA owns that reached each stage (current snapshot —
        // stages only move forward, so it approximates "reached this week")
        $own = $this->db->fieldExists('owner_va_id', 'leads') ? " AND owner_va_id = {$vaId}" : '';
        $a['unique_responding'] = (int) ($this->db->query(
            "SELECT COUNT(*) c FROM leads
             WHERE lead_status IN ('" . implode("','", self::RESPONDED_STAGES) . "'){$own}"
        )->getRow('c') ?? 0);
        $a['qualified_convos'] = (int) ($this->db->query(
            "SELECT COUNT(*) c FROM leads
             WHERE lead_status IN ('qualified','preview_sent','proposal_sent','checkout_sent','negotiation','won'){$own}"
        )->getRow('c') ?? 0);
        $a['researched'] = (int) ($this->db->query(
            "SELECT COUNT(*) c FROM leads WHERE created_at BETWEEN '{$from}' AND '{$to}'{$own}"
        )->getRow('c') ?? 0);
        $a['paid_customers'] = (int) ($this->db->query(
            "SELECT COUNT(*) c FROM leads WHERE lead_status = 'won'{$own}"
        )->getRow('c') ?? 0);

        // audit actions in week — legacy prospect.* kept for history;
        // growth.quote_issued is the post-consolidation offer metric.
        if ($this->db->tableExists('staff_audit')) {
            $where = "actor_id = {$vaId} AND created_at BETWEEN '{$from}' AND '{$to}'";
            foreach (['prospect.preview' => 'previews_sent',
                      'prospect.checkout_link' => 'checkout_links',
                      'growth.quote_issued'    => 'quotes_issued'] as $action => $key) {
                $a[$key] = $this->db->table('staff_audit')
                    ->where($where, null, false)->where('action', $action)
                    ->countAllResults();
            }
        }

        // published sites built by this VA (site-build work items → user_templates)
        if ($this->db->tableExists('growth_work_items') && $this->db->tableExists('user_templates')) {
            $a['published_sites'] = (int) ($this->db->query(
                "SELECT COUNT(DISTINCT ut.id) c FROM user_templates ut
                 JOIN growth_work_items wi ON wi.entity_type = 'site' AND wi.entity_id = ut.id
                 WHERE wi.type = 'site_build' AND wi.assigned_to = {$vaId} AND ut.status = 'published'"
            )->getRow('c') ?? 0);
        }

        // VA hours + reported revenue from daily reports this week
        if ($this->db->tableExists('va_daily_reports')) {
            $rows = $this->db->table('va_daily_reports')
                ->select('hours, metrics')->where('user_id', $vaId)
                ->where('report_date >=', $start)->where('report_date <=', $end)
                ->get()->getResultArray();
            $rev = 0;
            foreach ($rows as $r) {
                $a['va_hours'] += (float) ($r['hours'] ?? 0);
                $m = json_decode((string) $r['metrics'], true) ?: [];
                $rev += (float) ($m['revenue'] ?? 0);
            }
            $a['revenue_cents'] = $rev > 0 ? (int) round($rev * 100) : null;
        }

        $rate = static function ($num, $den): ?float {
            return $den > 0 ? round(($num / $den) * 100, 1) : null;
        };
        $rates = [
            'response_rate'      => $rate($a['unique_responding'], $a['unique_contacted']),
            'positive_rate'      => null, // positive replies live in daily reports — see below
            'preview_acceptance' => $rate($a['previews_sent'], $a['qualified_convos']),
            'preview_to_paid'    => $rate($a['paid_customers'], $a['previews_sent']),
            'prospect_to_paid'   => $rate($a['paid_customers'], $a['unique_contacted']),
            'revenue_per_hour'   => $a['va_hours'] > 0 && $a['revenue_cents'] !== null
                ? round(($a['revenue_cents'] / 100) / $a['va_hours'], 2) : null,
            'site_activation'    => $rate($a['published_sites'], $a['paid_customers']),
        ];

        // positive replies summed from reported metrics (VA-declared)
        if ($this->db->tableExists('va_daily_reports')) {
            $pos = 0;
            foreach ($this->db->table('va_daily_reports')->select('metrics')
                ->where('user_id', $vaId)
                ->where('report_date >=', $start)->where('report_date <=', $end)
                ->get()->getResultArray() as $r) {
                $m = json_decode((string) $r['metrics'], true) ?: [];
                $pos += (int) ($m['replies_positive'] ?? 0);
            }
            $rates['positive_rate'] = $rate($pos, $a['unique_contacted']);
        }

        return [
            'week_start' => $start,
            'week_end'   => $end,
            'actuals'    => $a,
            'rates'      => $rates,
            'small_sample' => $a['unique_contacted'] < 10,
        ];
    }

    // ------------------------------------------------------------ queues ----

    /**
     * Live work queues for the Today page. Returns associative arrays:
     * followups (due/overdue), warm (responded/qualified, no won/lost),
     * pending (preview/proposal/checkout sent), tasks (open production).
     */
    public function queues(int $vaId): array
    {
        $today = date('Y-m-d');
        $own   = $this->db->fieldExists('owner_va_id', 'leads')
            ? ' AND (owner_va_id = ' . $vaId . ' OR owner_va_id IS NULL OR owner_va_id = 0)' : '';

        $out = ['followups' => [], 'warm' => [], 'pending' => [], 'work_items' => 0];

        $out['followups'] = $this->db->query(
            "SELECT id, business_name, lead_status, next_followup_date FROM leads
             WHERE next_followup_date IS NOT NULL AND next_followup_date <= '{$today}'
               AND lead_status NOT IN ('won','lost','not_interested'){$own}
             ORDER BY next_followup_date ASC LIMIT 20"
        )->getResultArray();

        $out['warm'] = $this->db->query(
            "SELECT id, business_name, lead_status, last_contact_date FROM leads
             WHERE lead_status IN ('responded','qualified'){$own}
             ORDER BY last_contact_date DESC LIMIT 20"
        )->getResultArray();

        $out['pending'] = $this->db->query(
            "SELECT id, business_name, lead_status, last_contact_date FROM leads
             WHERE lead_status IN ('preview_sent','proposal_sent','checkout_sent','negotiation'){$own}
             ORDER BY last_contact_date ASC LIMIT 20"
        )->getResultArray();

        if ($this->db->tableExists('growth_work_items')) {
            $out['work_items'] = $this->db->table('growth_work_items')
                ->where('assigned_to', $vaId)
                ->whereIn('status', ['open', 'claimed', 'in_progress', 'blocked'])
                ->countAllResults();
        }
        return $out;
    }

    // -------------------------------------------------- reports + runs ----

    /** The va_daily_reports row for (user,date), or null. */
    public function reportFor(int $userId, string $date): ?array
    {
        if (! $this->db->tableExists('va_daily_reports')) {
            return null;
        }
        $row = $this->db->table('va_daily_reports')
            ->where('user_id', $userId)->where('report_date', $date)
            ->get()->getRowArray();
        return $row ?: null;
    }

    /** Insert-or-update a daily report. */
    public function saveReport(int $userId, string $date, array $data): void
    {
        $row = [
            'user_id'      => $userId,
            'report_date'  => $date,
            'hours'        => $data['hours']    !== null ? (float) $data['hours'] : null,
            'metrics'      => json_encode($data['metrics'] ?? []),
            'blockers'     => mb_substr((string) ($data['blockers'] ?? ''), 0, 4000) ?: null,
            'learning'     => mb_substr((string) ($data['learning'] ?? ''), 0, 4000) ?: null,
            'tomorrow'     => json_encode(array_values(array_filter((array) ($data['tomorrow'] ?? [])))),
            'submitted_at' => date('Y-m-d H:i:s'),
        ];
        if ($this->reportFor($userId, $date)) {
            $this->db->table('va_daily_reports')
                ->where('user_id', $userId)->where('report_date', $date)
                ->update($row);
        } else {
            $this->db->table('va_daily_reports')->insert($row);
        }
    }

    /** va_checklist_runs row for (user,date,kind), or null. */
    public function checklistRun(int $userId, string $date, string $kind): ?array
    {
        if (! $this->db->tableExists('va_checklist_runs')) {
            return null;
        }
        $row = $this->db->table('va_checklist_runs')
            ->where('user_id', $userId)->where('run_date', $date)->where('kind', $kind)
            ->get()->getRowArray();
        return $row ?: null;
    }

    /** Insert-or-update a checklist run. */
    public function saveChecklist(int $userId, string $date, string $kind, array $items, array $top3 = []): void
    {
        $row = [
            'user_id'    => $userId,
            'run_date'   => $date,
            'kind'       => $kind,
            'items'      => json_encode(array_values($items)),
            'top3'       => json_encode(array_values($top3)),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($this->checklistRun($userId, $date, $kind)) {
            $this->db->table('va_checklist_runs')
                ->where('user_id', $userId)->where('run_date', $date)->where('kind', $kind)
                ->update($row);
        } else {
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->db->table('va_checklist_runs')->insert($row);
        }
    }

    /** VAs with no daily report for $date (active VAs only). */
    public function missingReports(string $date): array
    {
        if (! $this->db->tableExists('va_daily_reports')) {
            return [];
        }
        return $this->db->query(
            "SELECT u.id, u.email, u.first_name, u.last_name FROM users u
             WHERE u.role = 'va' AND u.is_active = 1
               AND NOT EXISTS (
                   SELECT 1 FROM va_daily_reports r
                   WHERE r.user_id = u.id AND r.report_date = '{$this->db->escapeString($date)}'
               ) ORDER BY u.email"
        )->getResultArray();
    }
}
