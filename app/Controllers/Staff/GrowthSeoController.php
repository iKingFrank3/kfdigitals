<?php

namespace App\Controllers\Staff;

use App\Services\Growth\SeoAuditService;
use App\Services\Growth\SeoExperimentService;
use App\Services\Growth\SeoRecommendationService;
use App\Services\Growth\SeoService;

/**
 * Staff SEO operations (Phase 8).
 *
 * Every mutating action is POST-only and capability-gated. The dashboard
 * shows real rows or explicit 'not_connected'/'unknown' labels — never
 * fabricated metrics. Recommendation apply/rollback go through the CAS
 * pipeline; experiment decisions are human, never automated.
 */
class GrowthSeoController extends StaffBase
{
    private function db()
    {
        return \Config\Database::connect();
    }

    private function seo(): SeoService
    {
        return new SeoService($this->db());
    }

    private function recs(): SeoRecommendationService
    {
        return new SeoRecommendationService($this->db());
    }

    /** GET /staff/growth/seo — target registry. */
    public function index()
    {
        return $this->staffView('growth/seo_targets', [
            'title'   => 'SEO targets | Growth',
            'targets' => $this->seo()->listTargets(),
        ], 'growth-seo');
    }

    /** GET /staff/growth/seo/{id} — dashboard for one target. */
    public function show(int $id)
    {
        $data = $this->seo()->dashboard($id);
        if ($data === null) {
            return redirect()->to('/staff/growth/seo')->with('error', 'Target not found');
        }
        $target = $data['target'];
        if (! empty($target['asset_id'])) {
            $data['asset'] = $this->db()->table('market_assets')->where('id', (int) $target['asset_id'])->get()->getRowArray();
        } elseif (! empty($target['site_id'])) {
            $data['site'] = $this->db()->table('user_templates')->where('id', (int) $target['site_id'])->get()->getRowArray();
        }
        $data['versions'] = $this->db()->table('seo_page_versions')
            ->where('target_id', $id)->orderBy('revision', 'DESC')->limit(15)->get()->getResultArray();
        $data['keyword_options'] = $this->db()->table('seo_keyword_targets kt')
            ->select('kt.id, mk.keyword')->join('market_keywords mk', 'mk.id = kt.keyword_id', 'left')
            ->where('kt.target_id', $id)->where('kt.active', 1)->get()->getResultArray();
        return $this->staffView('growth/seo_target', [
            'title' => 'SEO target #' . $id . ' | Growth',
        ] + $data, 'growth-seo');
    }

    /** POST /staff/growth/seo/{id}/audit — run a baseline audit. */
    public function runAudit(int $id)
    {
        $r = (new SeoAuditService($this->db()))->runBaseline($id, 'manual');
        return redirect()->to('/staff/growth/seo/' . $id)->with(
            $r['ok'] ? 'notice' : 'error',
            $r['ok'] ? 'Audit complete (' . ($r['status'] ?? 'complete') . ')' : 'Audit failed: ' . $r['error']
        );
    }

    /** POST /staff/growth/seo/{id}/propose — new recommendation. */
    public function propose(int $id)
    {
        $set = [];
        foreach (['seo.title', 'seo.description', 'hero.headline', 'hero.subheadline', 'about.heading', 'about.body', 'cta.heading', 'cta.text', 'contact.text'] as $p) {
            $v = trim((string) $this->request->getPost(str_replace('.', '_', $p)));
            if ($v !== '') {
                $set[$p] = $v;
            }
        }
        $keywordRefs = array_values(array_filter(array_map('intval', (array) $this->request->getPost('keyword_refs'))));
        $evidence    = array_values(array_filter(array_map('trim', explode(',', (string) $this->request->getPost('evidence_refs')))));
        $kind        = (string) $this->request->getPost('kind') === 'cro' ? 'cro' : 'seo';

        $r = $this->recs()->propose(
            $id,
            ['set' => $set],
            (string) $this->request->getPost('rationale'),
            $evidence,
            $keywordRefs,
            $kind,
            null,
            (int) ($this->staff['id'] ?? 0) ?: null
        );
        return redirect()->to('/staff/growth/seo/' . $id)->with(
            $r['ok'] ? 'notice' : 'error',
            $r['ok'] ? 'Recommendation #' . $r['id'] . ' proposed (risk: ' . $r['risk'] . ')' : 'Proposal refused: ' . $r['error']
        );
    }

    /** POST /staff/growth/seo/recs/{id}/approve|reject|apply|rollback */
    public function recApprove(int $id)   { return $this->recAction($id, 'approve'); }
    public function recReject(int $id)    { return $this->recAction($id, 'reject'); }
    public function recApply(int $id)     { return $this->recAction($id, 'apply'); }
    public function recRollback(int $id)  { return $this->recAction($id, 'rollback'); }

    private function recAction(int $id, string $action)
    {
        $rec  = $this->recs()->find($id);
        $back = redirect()->to('/staff/growth/seo/' . (int) ($rec['target_id'] ?? 0));
        if (! $rec) {
            return redirect()->to('/staff/growth/seo')->with('error', 'Recommendation not found');
        }
        $staffId = (int) ($this->staff['id'] ?? 0);
        $r = match ($action) {
            'approve'  => $this->recs()->approve($id, $staffId),
            'reject'   => $this->recs()->reject($id, $staffId),
            'apply'    => $this->recs()->apply($id, $staffId),
            'rollback' => $this->recs()->rollback($id, $staffId),
            default    => ['ok' => false, 'error' => 'unknown_action'],
        };
        return $back->with($r['ok'] ? 'notice' : 'error',
            $r['ok'] ? 'Recommendation ' . $action . ' — done' : 'Cannot ' . $action . ': ' . $r['error']);
    }

    /** POST /staff/growth/seo/{id}/connection — register/verify a source. */
    public function connection(int $id)
    {
        $integration = (string) $this->request->getPost('integration');
        $r = $this->seo()->upsertConnection(
            $id,
            $integration,
            trim((string) $this->request->getPost('property_ref')) ?: null,
            null,
            (int) ($this->staff['id'] ?? 0) ?: null
        );
        return redirect()->to('/staff/growth/seo/' . $id)->with(
            $r['ok'] ? 'notice' : 'error',
            $r['ok'] ? 'Connection registered (pending verification)' : 'Failed: ' . $r['error']
        );
    }

    /** POST /staff/growth/seo/{id}/automation — explicit autopublish opt-in. */
    public function automation(int $id)
    {
        $enable = (string) $this->request->getPost('enable') === '1';
        if ($enable) {
            $r = $this->seo()->acceptAutomation($id, (int) ($this->staff['id'] ?? 0));
        } else {
            $this->seo()->disableAutomation($id);
            $r = ['ok' => true, 'error' => null];
        }
        return redirect()->to('/staff/growth/seo/' . $id)->with(
            $r['ok'] ? 'notice' : 'error',
            $r['ok'] ? 'Autopublish ' . ($enable ? 'opted in (low-risk only)' : 'disabled') : 'Failed: ' . $r['error']
        );
    }

    /** POST /staff/growth/seo/experiments/{id}/decide */
    public function experimentDecide(int $id)
    {
        $exp  = $this->db()->table('seo_experiments')->where('id', $id)->get()->getRowArray();
        $back = redirect()->to('/staff/growth/seo/' . (int) ($exp['target_id'] ?? 0));
        if (! $exp) {
            return redirect()->to('/staff/growth/seo')->with('error', 'Experiment not found');
        }
        $r = (new SeoExperimentService($this->db()))->evaluate(
            $id,
            (int) ($this->staff['id'] ?? 0),
            (string) $this->request->getPost('decision'),
            (string) $this->request->getPost('reason')
        );
        return $back->with($r['ok'] ? 'notice' : 'error',
            $r['ok'] ? 'Experiment ' . ($r['outcome'] ?? 'recorded') : 'Cannot evaluate: ' . $r['error']);
    }
}
