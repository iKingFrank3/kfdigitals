<?php

namespace App\Controllers\Staff;

use App\Services\Growth\GrowthCatalog;
use App\Services\Growth\GrowthOrderService;

/**
 * Staff growth commerce operations: orders/reconciliation and high-ticket
 * quote issuance.
 *
 * Rules (docs/growth/TASKS.md Phase 6):
 *  - Revenue reports show real ledger data grouped by purpose/source with
 *    test-mode labeling; never card data.
 *  - Quotes are immutable offers bound to a CRM prospect and (for website
 *    packages) a source draft; staff never edit an issued offer — they
 *    revoke and re-issue.
 */
class GrowthOrdersController extends StaffBase
{
    private function db()
    {
        return \Config\Database::connect();
    }

    /** GET /staff/growth/orders — order list with net-ledger state. */
    public function index()
    {
        $status = trim((string) $this->request->getGet('status'));
        $db     = $this->db();

        $q = $db->table('growth_orders o')
            ->select('o.*, f.purpose, f.snapshot, u.email AS buyer_email')
            ->join('growth_offers f', 'f.id = o.offer_id', 'left')
            ->join('users u', 'u.id = o.buyer_user_id', 'left')
            ->orderBy('o.created_at', 'DESC')
            ->limit(200);
        if ($status !== '') {
            $q->where('o.status', $status);
        }
        $rows = $q->get()->getResultArray();

        // Net per order from the ledger — the only truthful money state.
        $orders = new GrowthOrderService($db);
        foreach ($rows as &$r) {
            $r['net_paid'] = $orders->netPaid((int) $r['id']);
        }
        unset($r);

        // Revenue aggregates grouped by purpose — real data, test-mode label.
        $stats = $db->table('growth_payments p')
            ->select('f.purpose, SUM(p.amount_cents) AS net_cents, COUNT(DISTINCT p.order_id) AS orders')
            ->join('growth_orders o', 'o.id = p.order_id', 'inner')
            ->join('growth_offers f', 'f.id = o.offer_id', 'inner')
            ->groupBy('f.purpose')
            ->get()->getResultArray();

        return $this->staffView('growth/orders', [
            'title'  => 'Growth orders | Growth',
            'rows'   => $rows,
            'stats'  => $stats,
            'status' => $status,
        ], 'growth-orders');
    }

    /** GET /staff/growth/orders/{id} — order detail + ledger + replay state. */
    public function show(int $id)
    {
        $detail = (new GrowthOrderService($this->db()))->orderDetail($id);
        if (! $detail) {
            return redirect()->to('/staff/growth/orders')->with('error', 'Order not found.');
        }

        $events = $this->db()->table('stripe_events')
            ->where('growth_order_id', $id)
            ->orderBy('created_at', 'DESC')
            ->limit(20)
            ->get()->getResultArray();

        $leadEvents = [];
        $offer      = (array) ($detail['offer'] ?? []);
        if (($offer['purpose'] ?? '') === 'exclusive_lead' && ! empty($offer['consumer_lead_id'])) {
            $leadEvents = $this->db()->table('consumer_lead_events')
                ->where('lead_id', $offer['consumer_lead_id'])
                ->orderBy('created_at', 'DESC')
                ->limit(30)
                ->get()->getResultArray();
        }

        return $this->staffView('growth/order', [
            'title'      => 'Order ' . $detail['public_id'] . ' | Growth',
            'order'      => $detail,
            'events'     => $events,
            'leadEvents' => $leadEvents,
            'facts'      => json_decode((string) ($offer['snapshot'] ?? '{}'), true)['facts'] ?? [],
        ], 'growth-orders');
    }

    /**
     * POST /staff/growth/quotes — issue a high-ticket website package offer
     * bound to a CRM prospect and draft. Returns the hosted offer link.
     */
    public function issueQuote()
    {
        $prospectId = (int) $this->request->getPost('prospect_lead_id');
        $draftId    = (int) $this->request->getPost('draft_id');
        $amount     = (int) $this->request->getPost('amount_cents');
        $catalogId  = (int) $this->request->getPost('catalog_id') ?: null;
        $scope      = trim((string) $this->request->getPost('scope'));

        if ($prospectId <= 0 || $draftId <= 0 || $amount < 0 || $scope === '') {
            return redirect()->back()->with('error', 'Prospect, draft, amount and written scope are all required.');
        }

        $db    = $this->db();
        $lead  = $db->table('leads')->where('id', $prospectId)->get()->getRowArray();
        $draft = $db->table('site_drafts')->where('id', $draftId)->get()->getRowArray();
        if (! $lead || ! $draft) {
            return redirect()->back()->with('error', 'Prospect or draft not found.');
        }

        $legal   = new \App\Compliance\Services\LegalDocuments();
        $version = $legal->currentVersion('terms');
        if (! $version) {
            return redirect()->back()->with('error', 'No published terms version — cannot issue offers.');
        }

        $staffId = (int) ($_SESSION['user']['id'] ?? 0);
        $catalog = new GrowthCatalog($db);
        $biz     = (string) ($lead['business_name'] ?? $lead['name'] ?? 'prospect');
        $issued  = $catalog->issueOffer([
            'purpose'          => 'website_package',
            'catalog_id'       => $catalogId,
            'prospect_lead_id' => $prospectId,
            'draft_id'         => $draftId,
            'amount_cents'     => $amount,
            'legal_version_id' => (int) $version['id'],
            'expires_at'       => date('Y-m-d H:i:s', time() + 14 * 86400),
            'approved_by'      => $staffId,
        ], [
            'label'       => 'Growth website package — ' . $biz,
            'scope'       => $scope,
            'buyer_email' => (string) ($lead['email'] ?? ''),
            'prospect'    => $biz,
        ]);

        $this->audit('growth.quote_issued', 'lead', $prospectId, [
            'token' => $issued['token'], 'draft_id' => $draftId, 'amount_cents' => $amount,
        ]);

        $base = rtrim((string) env('app.baseURL'), '/');
        $link = $base . '/growth/offer/' . $issued['token'];

        return redirect()->back()->with('success', 'Offer issued — send this link to the prospect: ' . $link);
    }
}
