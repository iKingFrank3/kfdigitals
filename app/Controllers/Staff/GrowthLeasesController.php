<?php

namespace App\Controllers\Staff;

use App\Services\Growth\GrowthCatalog;
use App\Services\Growth\LeaseService;

/**
 * Staff lease + site-copy operations (Phase 7).
 *
 * Rules (docs/growth/TASKS.md Phase 7):
 *  - Leases are staff-quoted fixed terms (3/6/12 months), never auto-renew.
 *  - Overlay content is provider-authored but staff-published; redirect
 *    targets are staff-verified against the provider's own domain.
 *  - Copy quotes are immutable offers pinned to a source revision; the
 *    sale never transfers the asset, host, research, leads, or analytics.
 *  - A suspended/expired lease resolves to neutral immediately at the
 *    request layer — staff actions only write the durable state.
 */
class GrowthLeasesController extends StaffBase
{
    private function db()
    {
        return \Config\Database::connect();
    }

    private function leases(): LeaseService
    {
        return new LeaseService($this->db());
    }

    /** GET /staff/growth/leases — lease registry + quote form data. */
    public function index()
    {
        $db   = $this->db();
        $rows = $db->table('asset_leases l')
            ->select('l.*, a.name AS asset_name, hc.host_label AS hostname_label, p.business_name, m.service_name, m.city, m.state_code, o.status AS order_status')
            ->join('market_assets a', 'a.id = l.asset_id', 'left')
            ->join('host_claims hc', 'hc.market_asset_id = a.id', 'left')
            ->join('provider_profiles p', 'p.id = l.provider_id', 'left')
            ->join('markets m', 'm.id = a.market_id', 'left')
            ->join('growth_orders o', 'o.id = l.order_id', 'left')
            ->orderBy('l.created_at', 'DESC')
            ->limit(200)
            ->get()->getResultArray();

        $assets = $db->table('market_assets a')
            ->select('a.id, a.name, hc.host_label AS hostname_label, a.status, m.service_name, m.city, m.state_code')
            ->join('host_claims hc', 'hc.market_asset_id = a.id', 'left')
            ->join('markets m', 'm.id = a.market_id', 'left')
            ->whereIn('a.status', ['published', 'paused'])
            ->orderBy('a.id', 'DESC')
            ->limit(300)
            ->get()->getResultArray();

        $providers = $db->table('provider_profiles')
            ->select('id, business_name, status')
            ->where('status', 'approved')
            ->orderBy('business_name', 'ASC')
            ->limit(300)
            ->get()->getResultArray();

        return $this->staffView('growth/leases', [
            'title'     => 'Asset leases | Growth',
            'rows'      => $rows,
            'assets'    => $assets,
            'providers' => $providers,
        ], 'growth-leases');
    }

    /** GET /staff/growth/leases/{id} — lease detail + controls. */
    public function show(int $id)
    {
        $db    = $this->db();
        $lease = $db->table('asset_leases l')
            ->select('l.*, a.name AS asset_name, hc.host_label AS hostname_label, a.status AS asset_status, p.business_name, p.website_url, m.service_name, m.city, m.state_code')
            ->join('market_assets a', 'a.id = l.asset_id', 'left')
            ->join('host_claims hc', 'hc.market_asset_id = a.id', 'left')
            ->join('provider_profiles p', 'p.id = l.provider_id', 'left')
            ->join('markets m', 'm.id = a.market_id', 'left')
            ->where('l.id', $id)
            ->get()->getRowArray();
        if (! $lease) {
            return redirect()->to('/staff/growth/leases')->with('error', 'Lease not found.');
        }

        $order  = ! empty($lease['order_id'])
            ? $db->table('growth_orders')->where('id', $lease['order_id'])->get()->getRowArray()
            : null;
        $events = $db->tableExists('asset_lifecycle_events')
            ? $db->table('asset_lifecycle_events')->where('asset_id', $lease['asset_id'])
                ->orderBy('occurred_at', 'DESC')->limit(30)->get()->getResultArray()
            : [];

        return $this->staffView('growth/lease', [
            'title'  => 'Lease #' . $id . ' | Growth',
            'lease'  => $lease,
            'order'  => $order,
            'events' => $events,
        ], 'growth-leases');
    }

    /** POST /staff/growth/leases/quote — quote + reserve a lease. */
    public function issueQuote()
    {
        $staffId = (int) ($this->staff['id'] ?? 0);
        $legal   = new \App\Compliance\Services\LegalDocuments();
        $version = $legal->currentVersion('terms');
        if (! $version) {
            return redirect()->back()->with('error', 'No published terms version — cannot issue offers.');
        }

        $result = $this->leases()->quote([
            'asset_id'         => (int) $this->request->getPost('asset_id'),
            'provider_id'      => (int) $this->request->getPost('provider_id'),
            'mode'             => (string) $this->request->getPost('mode'),
            'term_months'      => (int) $this->request->getPost('term_months'),
            'amount_cents'     => (int) $this->request->getPost('amount_cents'),
            'starts_at'        => (string) $this->request->getPost('starts_at'),
            'timezone'         => (string) ($this->request->getPost('timezone') ?: 'UTC'),
            'lead_inclusion'   => (string) ($this->request->getPost('lead_inclusion') ?: 'included'),
            'redirect_url'     => (string) $this->request->getPost('redirect_url'),
            'legal_version_id' => (int) $version['id'],
            'staff_id'         => $staffId,
        ]);

        if ($result['error'] !== null) {
            return redirect()->back()->with('error', match ($result['error']) {
                'lease_overlap'    => 'This asset already has an overlapping lease — the quote was refused.',
                'invalid_term'     => 'Term must be 3, 6, or 12 months.',
                'invalid_mode'     => 'Mode must be branded or redirect.',
                'redirect_leads_none' => 'Redirect leases cannot include lead routing.',
                'provider_not_approved' => 'Provider must be verified/approved first.',
                'invalid_starts_at' => 'Start date is invalid — use YYYY-MM-DD HH:MM:SS UTC.',
                'asset_retired'    => 'Retired assets cannot be leased.',
                default            => 'Could not create the lease quote: ' . $result['error'],
            });
        }

        $link = rtrim((string) env('app.baseURL'), '/') . '/growth/offer/' . $result['token'];
        return redirect()->to('/staff/growth/leases')
            ->with('success', 'Lease quoted and reserved — send the provider this checkout link: ' . $link);
    }

    /** POST /staff/growth/leases/{id}/verify-redirect */
    public function verifyRedirect(int $id)
    {
        $err = $this->leases()->verifyRedirect($id, (string) $this->request->getPost('redirect_url'), (int) ($this->staff['id'] ?? 0));
        return redirect()->back()->with($err === null ? 'success' : 'error', $err === null
            ? 'Redirect target verified — valid for ' . 30 . ' days.'
            : 'Verification failed: ' . $err);
    }

    /** POST /staff/growth/leases/{id}/publish-overlay */
    public function publishOverlay(int $id)
    {
        $err = $this->leases()->publishOverlay($id, (int) ($this->staff['id'] ?? 0));
        return redirect()->back()->with($err === null ? 'success' : 'error', $err === null
            ? 'Branding overlay published.'
            : 'Could not publish: ' . $err);
    }

    /** POST /staff/growth/leases/{id}/suspend */
    public function suspend(int $id)
    {
        $reason = trim((string) $this->request->getPost('reason'));
        $ok = $this->leases()->suspend($id, (int) ($this->staff['id'] ?? 0), $reason !== '' ? $reason : 'staff_suspension');
        return redirect()->back()->with($ok ? 'success' : 'error', $ok
            ? 'Lease suspended — the asset serves neutral immediately.'
            : 'Only an active lease can be suspended.');
    }

    /** POST /staff/growth/leases/{id}/end */
    public function end(int $id)
    {
        $reason = trim((string) $this->request->getPost('reason'));
        $ok = $this->leases()->endEarly($id, (int) ($this->staff['id'] ?? 0), $reason !== '' ? $reason : 'ended_early');
        return redirect()->back()->with($ok ? 'success' : 'error', $ok
            ? 'Lease ended — the asset returns to neutral.'
            : 'Lease is already in a terminal state.');
    }

    /**
     * POST /staff/growth/copy-quotes — issue an independent site-copy offer
     * pinned to a specific published page revision of an asset.
     */
    public function issueCopy()
    {
        $db       = $this->db();
        $assetId  = (int) $this->request->getPost('asset_id');
        $revId    = (int) $this->request->getPost('source_revision_id');
        $amount   = (int) $this->request->getPost('amount_cents');
        $email    = strtolower(trim((string) $this->request->getPost('buyer_email')));
        $staffId  = (int) ($this->staff['id'] ?? 0);

        $asset = $db->table('market_assets')->where('id', $assetId)->get()->getRowArray();
        if (! $asset) {
            return redirect()->back()->with('error', 'Asset not found.');
        }
        if ($revId > 0) {
            $rev = $db->table('seo_page_versions')->where('id', $revId)->where('asset_id', $assetId)->get()->getRowArray();
            if (! $rev) {
                return redirect()->back()->with('error', 'Source revision does not belong to that asset.');
            }
        } else {
            $revId = null;
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'A buyer email is required — the copy binds to their account.');
        }
        $buyer = $db->table('users')->select('id')->where('email', $email)->get()->getRowArray();
        if (! $buyer) {
            return redirect()->back()->with('error', 'No customer account exists for that email — the buyer must have an account first.');
        }

        $legal   = new \App\Compliance\Services\LegalDocuments();
        $version = $legal->currentVersion('terms');
        if (! $version) {
            return redirect()->back()->with('error', 'No published terms version — cannot issue offers.');
        }

        $issued = (new GrowthCatalog($db))->issueOffer([
            'purpose'            => 'site_copy',
            'asset_id'           => $assetId,
            'source_revision_id' => $revId,
            'buyer_user_id'      => (int) $buyer['id'],
            'amount_cents'       => $amount,
            'legal_version_id'   => (int) $version['id'],
            'expires_at'         => gmdate('Y-m-d H:i:s', time() + 14 * 86400),
            'approved_by'        => $staffId,
        ], [
            'label'       => 'Site copy — ' . (string) ($asset['name'] ?? 'asset'),
            'buyer_email' => $email,
            'asset'       => (string) ($asset['name'] ?? ''),
        ]);

        $link = rtrim((string) env('app.baseURL'), '/') . '/growth/offer/' . $issued['token'];
        return redirect()->back()->with('success', 'Copy offer issued — send this link to the buyer: ' . $link);
    }
}
