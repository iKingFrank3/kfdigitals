<?php

namespace App\Controllers\Staff;

use App\Services\Growth\ExpansionService;
use App\Services\Growth\MilestoneService;
use App\Services\Growth\MonetizationAdvisor;

/**
 * Staff expansion + monetization surface (Phase 8.5).
 *
 * Read model: milestones, review-only monetization recs, gated expansion
 * suggestions. Mutations are POST + capability-gated; acceptance of a
 * suggestion only creates a 'discovered' market (research intake) and is
 * blocked unless the expansion gate milestone is owner-verified.
 */
class GrowthExpansionController extends StaffBase
{
    private function db()
    {
        return \Config\Database::connect();
    }

    /** GET /staff/growth/expansion — milestones + recs + suggestions. */
    public function index()
    {
        $db = $this->db();
        return $this->staffView('growth/expansion', [
            'title'       => 'Expansion + monetization | Growth',
            'milestones'  => (new MilestoneService($db))->all(),
            'gateOpen'    => (new MilestoneService($db))->isGateOpen(ExpansionService::GATE_MILESTONE),
            'gateKey'     => ExpansionService::GATE_MILESTONE,
            'recs'        => $db->table('monetization_recommendations')->orderBy('id', 'DESC')->limit(100)->get()->getResultArray(),
            'suggestions' => $db->table('market_expansion_suggestions s')
                ->select('s.*, m.service_name AS source_service, m.geo_name AS source_geo')
                ->join('markets m', 'm.id = s.source_market_id', 'left')
                ->orderBy('s.id', 'DESC')->limit(100)->get()->getResultArray(),
        ], 'growth-expansion');
    }

    /** POST /staff/growth/expansion/milestones/{key}/verify */
    public function verifyMilestone(string $key)
    {
        $r = (new MilestoneService($this->db()))->verify(
            $key,
            (int) ($this->staff['id'] ?? 0),
            (string) $this->request->getPost('notes') ?: null
        );
        return redirect()->to('/staff/growth/expansion')->with(
            $r['ok'] ? 'notice' : 'error',
            $r['ok'] ? 'Milestone verified: ' . $key : 'Failed: ' . $r['error']
        );
    }

    /** POST /staff/growth/expansion/recs/{id}/{decision} */
    public function recReview(int $id, string $decision)
    {
        $adv = new MonetizationAdvisor($this->db());
        $r   = $decision === 'applied'
            ? $adv->markApplied($id, (int) ($this->staff['id'] ?? 0))
            : $adv->review($id, (int) ($this->staff['id'] ?? 0), $decision);
        return redirect()->to('/staff/growth/expansion')->with(
            $r['ok'] ? 'notice' : 'error',
            $r['ok'] ? 'Recommendation ' . $decision : 'Failed: ' . $r['error']
        );
    }

    /** POST /staff/growth/expansion/suggestions/{id}/{decision} */
    public function suggestionReview(int $id, string $decision)
    {
        $r = (new ExpansionService($this->db()))->review($id, (int) ($this->staff['id'] ?? 0), $decision);
        return redirect()->to('/staff/growth/expansion')->with(
            $r['ok'] ? 'notice' : 'error',
            $r['ok'] ? 'Suggestion ' . $decision . (! empty($r['market_id']) ? ' → market #' . $r['market_id'] . ' (discovered)' : '') : 'Failed: ' . $r['error']
        );
    }
}
