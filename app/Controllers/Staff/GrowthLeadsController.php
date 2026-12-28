<?php

namespace App\Controllers\Staff;

use App\Services\Growth\ConsumerLeadService;
use App\Services\Growth\ResearchScope;

/**
 * Staff consumer-lead inbox (P5) — scoped, separate from the sales CRM and
 * customer booking_requests. Contact reveals are individually audited;
 * listings never contain contact data.
 *
 * Capabilities: leads.view (read) / leads.manage (qualify/invalidate/reveal).
 * Scoping: admins see all markets; non-admin staff act only inside markets
 * assigned to them in market_staff_assignments — same discipline as the
 * research and provider surfaces.
 */
class GrowthLeadsController extends StaffBase
{
    private function leads(): ConsumerLeadService
    {
        return new ConsumerLeadService($this->db);
    }

    /** GET /staff/growth/leads — contact-free inbox listing. */
    public function index()
    {
        $filters = [
            'status'    => (string) $this->request->getGet('status'),
            'market_id' => (int) $this->request->getGet('market_id') ?: null,
        ];
        $rows = $this->leads()->inbox(array_filter($filters));

        // Scope badge per row — non-admin staff see rows read-only, but
        // manage actions are blocked out of scope.
        $scope = new ResearchScope($this->db);
        $admin = $this->isAdmin();
        foreach ($rows as &$row) {
            $row['in_scope'] = $admin || $scope->isAssigned((int) $row['market_id'], (int) $_SESSION['user']['id']);
        }
        unset($row);

        return $this->staffView('growth/leads', [
            'title'   => 'Consumer leads | Growth',
            'rows'    => $rows,
            'filters' => $filters,
            'markets' => $this->db->table('markets')->select('id, service_name, geo_name')
                ->whereIn('status', ['approved', 'pilot'])->orderBy('service_name', 'ASC')->limit(300)
                ->get()->getResultArray(),
            'msg'     => (string) $this->request->getGet('msg'),
        ], 'growth-leads');
    }

    /** GET /staff/growth/leads/{id} — detail + lifecycle timeline. */
    public function show(int $id)
    {
        $lead = $this->leads()->find($id);
        if (! $lead) {
            return redirect()->to('/staff/growth/leads?msg=' . urlencode('Lead not found'));
        }
        unset($lead['contact_ciphertext'], $lead['contact_fingerprint'], $lead['dedupe_window_key']);

        $market  = $this->db->table('markets')->where('id', (int) $lead['market_id'])->get()->getRowArray();
        $scope   = new ResearchScope($this->db);
        $events  = $this->leads()->events($id);
        $consent = $this->db->table('consent_events')->where('id', (int) $lead['consent_event_id'])
            ->get()->getRowArray();

        return $this->staffView('growth/lead', [
            'title'   => 'Lead ' . substr((string) $lead['public_id'], 0, 8) . ' | Growth',
            'lead'    => $lead,
            'market'  => $market ?: [],
            'events'  => $events,
            'consent' => $consent ?: [],
            'inScope' => $this->isAdmin() || $scope->isAssigned((int) $lead['market_id'], (int) $_SESSION['user']['id']),
            'msg'     => (string) $this->request->getGet('msg'),
        ], 'growth-leads');
    }

    /** POST /staff/growth/leads/{id}/qualify. */
    public function qualify(int $id)
    {
        if ($deny = $this->requireScope($id)) {
            return $deny;
        }
        $code = trim((string) $this->request->getPost('code')) ?: 'staff_verified';
        $r    = $this->leads()->qualify($id, (int) $_SESSION['user']['id'], $code);
        return redirect()->to('/staff/growth/leads/' . $id . '?msg=' . urlencode(
            $r['ok'] ? 'Lead qualified' : 'Cannot qualify: ' . $r['error']
        ));
    }

    /** POST /staff/growth/leads/{id}/invalidate. */
    public function invalidate(int $id)
    {
        if ($deny = $this->requireScope($id)) {
            return $deny;
        }
        $reason = trim((string) $this->request->getPost('reason'));
        $r      = $this->leads()->invalidate($id, (int) $_SESSION['user']['id'], $reason);
        return redirect()->to('/staff/growth/leads/' . $id . '?msg=' . urlencode(
            $r['ok'] ? 'Lead invalidated' : ($r['error'] === 'reason_required' ? 'A reason is required' : 'Cannot invalidate: ' . $r['error'])
        ));
    }

    /**
     * POST /staff/growth/leads/{id}/reveal — audited contact reveal.
     * JSON-only; every successful call writes a view event. This is the
     * ONLY staff path to plaintext contact data.
     */
    public function reveal(int $id)
    {
        if ($deny = $this->requireScope($id)) {
            return $deny;
        }
        $plain = $this->leads()->revealContact($id, (int) $_SESSION['user']['id']);
        if ($plain === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'No disclosable contact — the lead may be withdrawn, expired or purged',
            ]);
        }
        return $this->response->setJSON(['success' => true, 'contact' => $plain]);
    }

    /** GET /staff/growth/demand — demand validation dashboard. */
    public function demand()
    {
        $marketId = (int) $this->request->getGet('market_id') ?: null;
        $stats    = $this->leads()->demandStats($marketId);

        $perMarket = $this->db->table('consumer_leads cl')
            ->select('cl.market_id, m.service_name, m.geo_name, COUNT(*) AS total')
            ->join('markets m', 'm.id = cl.market_id', 'left')
            ->groupBy('cl.market_id')
            ->orderBy('total', 'DESC')
            ->limit(50)
            ->get()->getResultArray();

        return $this->staffView('growth/demand', [
            'title'     => 'Demand validation | Growth',
            'stats'     => $stats,
            'perMarket' => $perMarket,
            'marketId'  => $marketId,
        ], 'growth-leads');
    }

    // ------------------------------------------------------------ helpers --

    /** Scope guard for manage actions. Null when allowed. */
    private function requireScope(int $leadId)
    {
        if ($this->isAdmin()) {
            return null;
        }
        $lead = $this->leads()->find($leadId);
        if (! $lead) {
            return redirect()->to('/staff/growth/leads?msg=' . urlencode('Lead not found'));
        }
        $scope = new ResearchScope($this->db);
        if ($scope->isAssigned((int) $lead['market_id'], (int) $_SESSION['user']['id'])) {
            return null;
        }
        return redirect()->to('/staff/growth/leads?msg=' . urlencode(
            'Outside your market scope — ask an admin to assign the market first'
        ));
    }
}
