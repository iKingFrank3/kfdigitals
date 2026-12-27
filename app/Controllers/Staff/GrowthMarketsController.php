<?php

namespace App\Controllers\Staff;

use App\Services\Growth\EvidenceService;
use App\Services\Growth\KeywordIntelligence;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\MarketScoring;
use App\Services\Growth\ResearchRunner;

/**
 * /staff/growth/markets — the market research surface: searchable/filterable
 * market list, market detail with evidence capture, lifecycle transitions,
 * on-demand research runs, and the evidence-backed review/approval workflow.
 *
 * Capability split per contract:
 *   markets.view     read everything
 *   markets.research register candidates, capture evidence, request runs,
 *                    move markets into research/review
 *   markets.review   approve / hold / reject — gated on observed evidence
 *                    (unmet need + feasible economics, never proxies alone)
 */
class GrowthMarketsController extends StaffBase
{
    private function registry(): MarketRegistry
    {
        return new MarketRegistry($this->db);
    }

    /**
     * Researcher scoping guard: non-admin staff may only WRITE on markets
     * assigned to them. Returns a redirect response when blocked, null when
     * the action may proceed. Assignment revocation is immediate — the check
     * reads the table fresh on every write.
     */
    private function scopeBlocked(int $marketId)
    {
        $scope = new \App\Services\Growth\ResearchScope($this->db);
        if (! $scope->canWork($marketId, (int) ($this->staff['id'] ?? 0), $this->isAdmin())) {
            return redirect()->to('/staff/growth/markets/' . $marketId . '?msg=' . urlencode('Not assigned to this market — ask an admin for assignment'));
        }
        return null;
    }

    private function scoring(): MarketScoring
    {
        return new MarketScoring($this->db, new EvidenceService($this->db));
    }

    private function runner(): ResearchRunner
    {
        return new ResearchRunner(
            $this->db,
            $this->registry(),
            $this->scoring(),
            new KeywordIntelligence($this->db)
        );
    }

    // ------------------------------------------------------------- list ---

    public function index()
    {
        $filters = array_filter([
            'service'  => trim((string) $this->request->getGet('service')),
            'geo_type' => trim((string) $this->request->getGet('geo_type')),
            'state'    => trim((string) $this->request->getGet('state')),
            'status'   => trim((string) $this->request->getGet('status')),
            'q'        => trim((string) $this->request->getGet('q')),
        ], static fn ($v) => $v !== '');

        $sort  = (string) $this->request->getGet('sort') ?: 'created';
        $dir   = strtolower((string) $this->request->getGet('dir')) === 'asc' ? 'asc' : 'desc';
        $page  = max(1, (int) $this->request->getGet('page'));
        $per   = 50;

        $registry = $this->registry();
        $total    = $registry->countSearch($filters);
        $pages    = max(1, (int) ceil($total / $per));
        $page     = min($page, $pages);
        $markets  = $registry->search($filters, $sort, $dir, $per, ($page - 1) * $per);

        return $this->staffView('growth/markets', [
            'markets' => $markets,
            'filters' => $filters,
            'sort'    => $sort,
            'dir'     => $dir,
            'page'    => $page,
            'pages'   => $pages,
            'total'   => $total,
            'msg'     => (string) $this->request->getGet('msg'),
        ], 'growth-markets', 'Market research | KF Digitals');
    }

    // ----------------------------------------------------------- detail ---

    public function show(int $id)
    {
        $market = $this->registry()->find($id);
        if (! $market) {
            return redirect()->to('/staff/growth/markets?msg=' . urlencode('Market not found'));
        }

        $evidenceSvc = new EvidenceService($this->db);
        $scoring     = $this->scoring();

        $scoreRow = $this->db->table('market_scores')
            ->where('market_id', $id)->orderBy('id', 'desc')->limit(1)
            ->get()->getRowArray();
        $rationale = $scoreRow ? json_decode((string) $scoreRow['rationale'], true) : null;

        $compositeRow = $this->db->table('market_composite_scores')
            ->where('market_id', $id)->orderBy('id', 'desc')->limit(1)
            ->get()->getRowArray();
        $compositeInputs = $compositeRow ? json_decode((string) $compositeRow['inputs_json'], true) : null;

        $keywords = $this->db->table('market_keywords')
            ->where('market_id', $id)
            ->orderBy('opportunity_score', 'desc') // NULLs sink last in MariaDB DESC — unknowns never outrank scored rows
            ->limit(100)->get()->getResultArray();

        $runs = $this->db->table('research_runs')
            ->where('market_id', $id)->orderBy('id', 'desc')->limit(20)
            ->get()->getResultArray();

        $verdict = $scoring->canApprove($id);

        $scope     = new \App\Services\Growth\ResearchScope($this->db);
        $assignees = $scope->assigneesForMarket($id);
        $staffList = [];
        if ($this->isAdmin()) {
            $staffList = $this->db->table('users')->select('id, username, role')
                ->whereIn('role', ['admin', 'va'])->where('is_active', 1)
                ->orderBy('username', 'asc')->limit(200)->get()->getResultArray();
        }

        return $this->staffView('growth/market', [
            'market'    => $market,
            'evidence'  => $evidenceSvc->forMarket($id),
            'score'     => $scoreRow,
            'rationale' => $rationale,
            'composite' => $compositeRow,
            'compositeInputs' => $compositeInputs,
            'keywords'  => $keywords,
            'runs'      => $runs,
            'verdict'   => $verdict,
            'assignees' => $assignees,
            'staffList' => $staffList,
            'assignedToMe' => $scope->isAssigned($id, (int) ($this->staff['id'] ?? 0)),
            'criteria'  => EvidenceService::CRITERIA,
            'sources'   => EvidenceService::SOURCES,
            'states'    => EvidenceService::STATES,
            'msg'       => (string) $this->request->getGet('msg'),
        ], 'growth-markets', esc((string) $market['service_name']) . ' — ' . esc((string) $market['geo_name']) . ' | KF Digitals');
    }

    // ---------------------------------------------------------- actions ---

    /** Register a market candidate manually. */
    public function create()
    {
        $service = trim((string) $this->request->getPost('service'));
        $geoType = (string) $this->request->getPost('geo_type');
        $geo     = [
            'city'   => trim((string) $this->request->getPost('city')),
            'state'  => trim((string) $this->request->getPost('state')),
            'county' => trim((string) $this->request->getPost('county')),
            'zip'    => trim((string) $this->request->getPost('zip')),
            'metro'  => trim((string) $this->request->getPost('metro')),
            'cbsa'   => trim((string) $this->request->getPost('cbsa')),
        ];

        $row = $this->registry()->register($service, $geoType, array_filter($geo));
        if (! $row) {
            return redirect()->to('/staff/growth/markets?msg=' . urlencode('Invalid market — check service name and geo fields'));
        }
        $this->audit('growth.market_register', 'market', (int) $row['id'], ['service' => $service, 'geo_type' => $geoType]);
        return redirect()->to('/staff/growth/markets/' . (int) $row['id'] . '?msg=' . urlencode('Market registered'));
    }

    /** Manual evidence capture — first-party/manual first per contract. */
    public function addEvidence(int $id)
    {
        $market = $this->registry()->find($id);
        if (! $market) {
            return redirect()->to('/staff/growth/markets?msg=' . urlencode('Market not found'));
        }
        if ($blocked = $this->scopeBlocked($id)) {
            return $blocked;
        }

        $svc = new EvidenceService($this->db);
        $res = $svc->record($id, [
            'criterion'      => (string) $this->request->getPost('criterion'),
            'source_type'    => (string) $this->request->getPost('source_type'),
            'source_name'    => trim((string) $this->request->getPost('source_name')),
            'source_url'     => trim((string) $this->request->getPost('source_url')),
            'metric_key'     => trim((string) $this->request->getPost('metric_key')),
            'metric_value'   => $this->request->getPost('metric_value') !== '' ? $this->request->getPost('metric_value') : null,
            'unit'           => trim((string) $this->request->getPost('unit')),
            'observed_at'    => trim((string) $this->request->getPost('observed_at')),
            'result_state'   => (string) $this->request->getPost('result_state'),
            'confidence'     => $this->request->getPost('confidence') !== '' ? $this->request->getPost('confidence') : null,
            'notes'          => trim((string) $this->request->getPost('notes')),
            'source_geo_key' => (string) ($market['geo_key'] ?? ''),
            'recorded_by'    => (int) ($this->staff['id'] ?? 0) ?: null,
        ]);

        $msg = $res
            ? ($res['created'] ? 'Evidence recorded' : 'Already recorded — converged on existing observation')
            : 'Evidence rejected — check criterion/source/state, observed date, and that observed rows carry a value or notes';
        if ($res) {
            $this->audit('growth.evidence_record', 'market', $id, ['evidence_id' => $res['id'], 'created' => $res['created']]);
        }
        return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode($msg));
    }

    /** Lifecycle moves available to researchers: research → review pipeline. */
    public function transition(int $id)
    {
        $to     = (string) $this->request->getPost('to');
        $reason = trim((string) $this->request->getPost('reason'));

        if ($blocked = $this->scopeBlocked($id)) {
            return $blocked;
        }

        // Researchers may never approve/hold/reject — that's markets.review.
        if (in_array($to, ['approved', 'held', 'rejected'], true) && ! $this->can('markets.review')) {
            return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('Review outcomes require the markets.review capability'));
        }

        $ok = $this->registry()->transition($id, $to, (int) ($this->staff['id'] ?? 0) ?: null, $reason !== '' ? $reason : null);
        if ($ok) {
            $this->audit('growth.market_transition', 'market', $id, ['to' => $to, 'reason' => $reason]);
            if ($to === 'review') {
                // Validation work lands in the queue — converges if re-entered.
                (new \App\Services\Growth\WorkQueue($this->db))->createForMarketReview($id, (int) ($this->staff['id'] ?? 0) ?: null);
            }
        }
        $msg = $ok ? 'Status updated to ' . $to : 'Transition not allowed from current status';
        return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode($msg));
    }

    /** Evidence-backed review: approve/hold/reject with mandatory rationale. */
    public function review(int $id)
    {
        $decision = (string) $this->request->getPost('decision');
        $rationaleText = trim((string) $this->request->getPost('rationale'));

        if (! in_array($decision, ['approved', 'held', 'rejected'], true)) {
            return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('Invalid decision'));
        }
        if ($rationaleText === '') {
            return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('Reviewer rationale is required'));
        }

        if ($decision === 'approved') {
            $verdict = $this->scoring()->canApprove($id);
            if (! $verdict['ok']) {
                return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('Approval blocked: ' . implode('; ', $verdict['blockers'])));
            }
            // Pin the approving score — the reviewer approves THIS evidence set.
            $scoreRow = $this->db->table('market_scores')
                ->where('market_id', $id)->orderBy('id', 'desc')->limit(1)->get()->getRowArray();
            if ($scoreRow) {
                $this->scoring()->markApproved($id, (int) $scoreRow['id']);
            }
        }

        $ok = $this->registry()->transition($id, $decision, (int) ($this->staff['id'] ?? 0) ?: null, $rationaleText);
        if ($ok) {
            $this->audit('growth.market_review', 'market', $id, ['decision' => $decision, 'rationale' => $rationaleText]);
        }
        $msg = $ok ? 'Decision recorded: ' . $decision : 'Decision not allowed from current status';
        return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode($msg));
    }

    /** On-demand research run — converges with scheduled runs per the gate. */
    public function requestRun(int $id)
    {
        if ($blocked = $this->scopeBlocked($id)) {
            return $blocked;
        }
        $dryRun = (string) $this->request->getPost('dry_run') === '1';

        if ($dryRun) {
            // Preview only: no job enqueued (a worker would execute it as a
            // REAL run), synchronous dry execution, and the scaffolding run
            // row is deleted afterwards — net zero writes, exactly per contract.
            $res = $this->runner()->requestRun($id, [], (int) ($this->staff['id'] ?? 0) ?: null, 'manual', false);
            if ($res) {
                $this->runner()->execute($res['id'], true);
                $this->db->table('research_runs')->where('id', $res['id'])->delete();
            }
            $this->audit('growth.run_request', 'market', $id, ['dry_run' => true]);
            return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('Dry run complete — nothing written'));
        }

        $res = $this->runner()->requestRun($id, [], (int) ($this->staff['id'] ?? 0) ?: null);
        if (! $res) {
            return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('Could not queue run'));
        }
        $this->audit('growth.run_request', 'market', $id, ['run_id' => $res['id'], 'overlap' => $res['overlap'], 'dry_run' => false]);
        $msg = $res['overlap'] ? 'A run is already active for this market — converged' : 'Research run queued';
        return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode($msg));
    }

    // -------------------------------------------------------- assignment ---

    /** Admin-only: scope a researcher to this market. Idempotent + audited. */
    public function assignResearcher(int $id)
    {
        $staffId = (int) $this->request->getPost('user_id');
        if ($staffId < 1) {
            return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('Select a staff member'));
        }
        $scope = new \App\Services\Growth\ResearchScope($this->db);
        $ok    = $scope->assign($id, $staffId, (int) ($this->staff['id'] ?? 0));
        if ($ok) {
            $this->audit('growth.researcher_assign', 'market', $id, ['user_id' => $staffId]);
        }
        $msg = $ok ? 'Researcher assigned' : 'Assignment failed — unknown market or user';
        return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode($msg));
    }

    /** Admin-only: revoke a researcher assignment. Immediate effect. */
    public function unassignResearcher(int $id)
    {
        $staffId = (int) $this->request->getPost('user_id');
        (new \App\Services\Growth\ResearchScope($this->db))->unassign($id, $staffId);
        $this->audit('growth.researcher_unassign', 'market', $id, ['user_id' => $staffId]);
        return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('Assignment revoked'));
    }

    // ------------------------------------------------------------- brief ---

    /**
     * The internal opportunity brief — the full internal picture assembled
     * for decision-making. Distinct from the sanitized share report: this
     * includes reviewer rationale, confidence internals and run history.
     */
    public function brief(int $id)
    {
        $market = $this->registry()->find($id);
        if (! $market) {
            return redirect()->to('/staff/growth/markets?msg=' . urlencode('Market not found'));
        }

        $evidenceSvc = new EvidenceService($this->db);
        $scoreRow = $this->db->table('market_scores')
            ->where('market_id', $id)->orderBy('id', 'desc')->limit(1)
            ->get()->getRowArray();

        $keywords = $this->db->table('market_keywords')
            ->where('market_id', $id)->orderBy('opportunity_score', 'desc')->limit(50)
            ->get()->getResultArray();

        $events = $this->db->tableExists('market_pipeline_events')
            ? $this->db->table('market_pipeline_events')->where('market_id', $id)
                ->orderBy('occurred_at', 'asc')->get()->getResultArray()
            : [];

        $providerCount = (int) $this->db->table('market_businesses')
            ->where('market_id', $id)->whereIn('role_type', ['supplier', 'both'])->where('active_state', 'active')
            ->countAllResults();

        $prospects = $this->db->fieldExists('market_id', 'leads')
            ? $this->db->table('leads')->where('market_id', $id)
                ->orderBy('id', 'desc')->limit(50)->get()->getResultArray()
            : [];

        return $this->staffView('growth/brief', [
            'market'        => $market,
            'score'         => $scoreRow,
            'rationale'     => $scoreRow ? json_decode((string) $scoreRow['rationale'], true) : null,
            'evidence'      => $evidenceSvc->forMarket($id),
            'keywords'      => $keywords,
            'events'        => $events,
            'providerCount' => $providerCount,
            'verdict'       => $this->scoring()->canApprove($id),
            'prospects'     => $prospects,
            'msg'           => (string) $this->request->getGet('msg'),
        ], 'growth-markets', 'Brief: ' . esc((string) ($market['service_name'] ?? '')) . ' | KF Digitals');
    }

    /** Mint a signed, expiring share link — a manual, audited staff act. */
    public function share(int $id)
    {
        $market = $this->registry()->find($id);
        if (! $market) {
            return redirect()->to('/staff/growth/markets?msg=' . urlencode('Market not found'));
        }
        $token = (new \App\Services\Growth\ShareReport($this->db))->mintToken($id);
        $this->audit('growth.share_mint', 'market', $id);
        $url = site_url('share/market/' . $token);
        return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('Share link (7 days): ' . $url));
    }

    // -------------------------------------------------------------- CRM ---

    /**
     * Link a CRM prospect to this market — the market→pipeline connection
     * (P2.6). Either attaches an existing lead or creates a new shell from
     * the market's geography. Idempotent: re-linking converges, and a new
     * prospect with the same name+city+market converges on the existing row.
     * Lead states stay distinct from market states per the architecture.
     */
    public function linkProspect(int $id)
    {
        $market = $this->registry()->find($id);
        if (! $market) {
            return redirect()->to('/staff/growth/markets?msg=' . urlencode('Market not found'));
        }
        if (! $this->db->fieldExists('market_id', 'leads')) {
            return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('CRM link unavailable — migration pending'));
        }

        $leadId = (int) $this->request->getPost('lead_id');
        $name   = trim((string) $this->request->getPost('business_name'));

        if ($leadId > 0) {
            $lead = $this->db->table('leads')->where('id', $leadId)->get()->getRowArray();
            if (! $lead) {
                return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('Lead not found'));
            }
            if ((int) ($lead['market_id'] ?? 0) === $id) {
                return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('Already linked to this market'));
            }
            $this->db->table('leads')->where('id', $leadId)->update(['market_id' => $id]);
            $this->audit('growth.crm_link', 'market', $id, ['lead_id' => $leadId, 'mode' => 'attach']);
            return redirect()->to('/staff/growth/markets/' . $id . '/brief?msg=' . urlencode('Prospect linked to market'));
        }

        if ($name === '') {
            return redirect()->to('/staff/growth/markets/' . $id . '/brief?msg=' . urlencode('Provide a lead id or a business name'));
        }

        $existing = $this->db->table('leads')
            ->where('market_id', $id)->where('business_name', $name)
            ->where('city', (string) ($market['city'] ?? ''))
            ->get()->getRowArray();
        if ($existing) {
            return redirect()->to('/staff/growth/markets/' . $id . '/brief?msg=' . urlencode('Prospect already exists for this market — converged'));
        }

        $this->db->table('leads')->insert([
            'business_name' => $name,
            'city'          => $market['city'] ?? null,
            'state'         => $market['state_code'] ?? null,
            'industry'      => $market['service_name'] ?? null,
            'market_id'     => $id,
            'lead_status'   => 'new',
            'created_by'    => (int) ($this->staff['id'] ?? 0) ?: null,
            'notes'         => 'Sourced from market research: ' . ($market['service_name'] ?? '') . ' — ' . ($market['geo_name'] ?? ''),
        ]);
        $newId = (int) $this->db->insertID();
        $this->audit('growth.crm_link', 'market', $id, ['lead_id' => $newId, 'mode' => 'create']);
        return redirect()->to('/staff/growth/markets/' . $id . '/brief?msg=' . urlencode('CRM prospect created and linked'));
    }

    // ---------------------------------------------------------- pipeline ---

    /** Conversion funnel + stalls + review-outcome visibility. */
    public function pipeline()
    {
        $report = new \App\Services\Growth\PipelineReport($this->db);
        $funnel = $report->funnel();

        $medians = [];
        foreach (\App\Services\Growth\PipelineReport::STAGES as $stage) {
            $medians[$stage] = $report->medianDaysInStage($stage);
        }

        return $this->staffView('growth/pipeline', [
            'funnel'   => $funnel,
            'medians'  => $medians,
            'stalled'  => $report->stalled(),
            'outcomes' => $report->reviewOutcomes(),
        ], 'growth-markets', 'Pipeline conversion | KF Digitals');
    }
}
