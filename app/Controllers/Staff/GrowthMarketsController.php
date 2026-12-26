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

        $keywords = $this->db->table('market_keywords')
            ->where('market_id', $id)
            ->orderBy('opportunity_score', 'desc') // NULLs sink last in MariaDB DESC — unknowns never outrank scored rows
            ->limit(100)->get()->getResultArray();

        $runs = $this->db->table('research_runs')
            ->where('market_id', $id)->orderBy('id', 'desc')->limit(20)
            ->get()->getResultArray();

        $verdict = $scoring->canApprove($id);

        return $this->staffView('growth/market', [
            'market'    => $market,
            'evidence'  => $evidenceSvc->forMarket($id),
            'score'     => $scoreRow,
            'rationale' => $rationale,
            'keywords'  => $keywords,
            'runs'      => $runs,
            'verdict'   => $verdict,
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
        $dryRun = (string) $this->request->getPost('dry_run') === '1';
        $res    = $this->runner()->requestRun($id, [], (int) ($this->staff['id'] ?? 0) ?: null);
        if (! $res) {
            return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('Could not queue run'));
        }
        $this->audit('growth.run_request', 'market', $id, ['run_id' => $res['id'], 'overlap' => $res['overlap'], 'dry_run' => $dryRun]);

        if ($dryRun) {
            $this->runner()->execute($res['id'], true);
            return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode('Dry run complete — nothing written'));
        }
        $msg = $res['overlap'] ? 'A run is already active for this market — converged' : 'Research run queued';
        return redirect()->to('/staff/growth/markets/' . $id . '?msg=' . urlencode($msg));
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

        return $this->staffView('growth/brief', [
            'market'        => $market,
            'score'         => $scoreRow,
            'rationale'     => $scoreRow ? json_decode((string) $scoreRow['rationale'], true) : null,
            'evidence'      => $evidenceSvc->forMarket($id),
            'keywords'      => $keywords,
            'events'        => $events,
            'providerCount' => $providerCount,
            'verdict'       => $this->scoring()->canApprove($id),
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
