<?php

namespace App\Controllers\Staff;

use App\Services\Growth\ProviderRegistry;
use App\Services\Growth\ResearchScope;

/**
 * Staff provider verification queue + directory linking (P4).
 *
 * Capabilities: providers.view (read) / providers.verify (verification acts).
 * Scoping rule per contract gate ("staff cannot self-grant or inspect
 * unrelated markets"): admins see everything; non-admin staff with the
 * verify capability act on providers whose coverage intersects markets
 * they are assigned to in market_staff_assignments. Verification of a
 * profile with NO coverage rows is admin-only — there is no market scope
 * to validate against yet.
 */
class GrowthProvidersController extends StaffBase
{
    private function registry(): ProviderRegistry
    {
        return new ProviderRegistry($this->db);
    }

    private function scope(): ResearchScope
    {
        return new ResearchScope($this->db);
    }

    /** GET /staff/growth/providers — verification queue + searchable directory. */
    public function index()
    {
        $queue = $this->registry()->verificationQueue();
        $scope = $this->scope();
        $admin = $this->isAdmin();

        foreach ($queue as &$row) {
            $row['coverage_markets'] = array_map('intval', array_column(
                $this->db->table('provider_markets')->select('market_id')
                    ->where('provider_id', (int) $row['id'])->get()->getResultArray(),
                'market_id'
            ));
            $row['in_scope'] = $this->inScope($row, $admin);
        }
        unset($row);

        return $this->staffView('growth/providers', [
            'title' => 'Provider verification | Growth',
            'queue' => $queue,
            'stats' => [
                'pending'   => $this->db->table('provider_profiles')->where('status', 'pending')->countAllResults(),
                'approved'  => $this->db->table('provider_profiles')->where('status', 'approved')->countAllResults(),
                'suspended' => $this->db->table('provider_profiles')->where('status', 'suspended')->countAllResults(),
            ],
        ], 'growth-providers');
    }

    /** GET /staff/growth/providers/{id} — review detail. */
    public function show(int $id)
    {
        $profile = $this->registry()->find($id);
        if (! $profile) {
            return redirect()->to('/staff/growth/providers?msg=' . urlencode('Provider not found'));
        }
        $user = $this->db->table('users')->where('id', (int) $profile['user_id'])
            ->get()->getRowArray();

        $coverage = $this->registry()->coverageRows($id);
        foreach ($coverage as &$row) {
            $row['coverage_decoded'] = json_decode((string) $row['coverage'], true) ?: [];
            $row['capacity_fresh']   = $this->registry()->isCapacityFresh($row);
        }
        unset($row);

        $businesses = $this->db->table('market_businesses mb')
            ->select('mb.*, m.service_name, m.geo_name')
            ->join('markets m', 'm.id = mb.market_id', 'left')
            ->where('mb.provider_id', $id)
            ->get()->getResultArray();

        // Unlinked supplier candidates in the provider's coverage markets —
        // the CRM bridge for directory linking.
        $marketIds    = array_map('intval', array_column($coverage, 'market_id'));
        $prospects    = [];
        foreach ($marketIds as $mid) {
            foreach ($this->registry()->unlinkedSuppliers($mid) as $b) {
                $b['market_id'] = $mid;
                $prospects[] = $b;
            }
        }

        return $this->staffView('growth/provider', [
            'title'       => 'Provider #' . $id . ' | Growth',
            'profile'     => $profile,
            'account'     => $user ?: [],
            'coverage'    => $coverage,
            'credentials' => $this->registry()->credentials($id),
            'businesses'  => $businesses,
            'prospects'   => $prospects,
            'inScope'     => $this->inScope(['coverage_markets' => $marketIds], $this->isAdmin()),
            'msg'         => (string) $this->request->getGet('msg'),
        ], 'growth-providers');
    }

    /** POST /staff/growth/providers/{id}/verify — approve or reject. */
    public function verify(int $id)
    {
        if ($deny = $this->requireVerifyScope($id)) {
            return $deny;
        }
        $approve = (string) $this->request->getPost('decision') === 'approve';
        $notes   = trim((string) $this->request->getPost('notes')) ?: null;

        $result = $this->registry()->verifyProfile($id, (int) $_SESSION['user']['id'], $approve, $notes);
        if (! $result['ok']) {
            $msg = $result['error'] === 'self_approval_forbidden'
                ? 'You cannot verify your own provider profile'
                : 'Verification failed';
            return redirect()->to('/staff/growth/providers/' . $id . '?msg=' . urlencode($msg));
        }
        return redirect()->to('/staff/growth/providers/' . $id . '?msg=' . urlencode(
            $approve ? 'Provider approved' : 'Provider rejected'
        ));
    }

    /** POST /staff/growth/providers/{id}/status — suspend/retire/reset-to-pending. */
    public function setStatus(int $id)
    {
        if ($deny = $this->requireVerifyScope($id)) {
            return $deny;
        }
        $status = (string) $this->request->getPost('status');
        if (! $this->registry()->setProfileStatus($id, $status, (int) $_SESSION['user']['id'])) {
            return redirect()->to('/staff/growth/providers/' . $id . '?msg=' . urlencode('Invalid status'));
        }
        return redirect()->to('/staff/growth/providers/' . $id . '?msg=' . urlencode('Status updated: ' . $status));
    }

    /** POST /staff/growth/providers/coverage/{id}/review — approve/reject coverage. */
    public function reviewCoverage(int $coverageId)
    {
        $row = $this->db->table('provider_markets')->where('id', $coverageId)->get()->getRowArray();
        if (! $row) {
            return redirect()->to('/staff/growth/providers?msg=' . urlencode('Coverage row not found'));
        }
        if ($deny = $this->requireVerifyScope((int) $row['provider_id'])) {
            return $deny;
        }
        $approve = (string) $this->request->getPost('decision') === 'approve';
        $this->registry()->reviewCoverage($coverageId, (int) $_SESSION['user']['id'], $approve);
        return redirect()->to('/staff/growth/providers/' . (int) $row['provider_id'] . '?msg=' . urlencode(
            $approve ? 'Coverage approved' : 'Coverage rejected'
        ));
    }

    /** POST /staff/growth/providers/credentials/{id}/review — verify/reject/expire. */
    public function reviewCredential(int $credentialId)
    {
        $cred = $this->db->table('provider_credentials')->where('id', $credentialId)->get()->getRowArray();
        if (! $cred) {
            return redirect()->to('/staff/growth/providers?msg=' . urlencode('Credential not found'));
        }
        if ($deny = $this->requireVerifyScope((int) $cred['provider_id'])) {
            return $deny;
        }
        $status = (string) $this->request->getPost('decision');
        if (! $this->registry()->reviewCredential($credentialId, (int) $_SESSION['user']['id'], $status)) {
            return redirect()->to('/staff/growth/providers/' . (int) $cred['provider_id'] . '?msg=' . urlencode('Invalid decision'));
        }
        return redirect()->to('/staff/growth/providers/' . (int) $cred['provider_id'] . '?msg=' . urlencode('Credential ' . $status));
    }

    /** POST /staff/growth/providers/{id}/link-business — CRM bridge. */
    public function linkBusiness(int $id)
    {
        if ($deny = $this->requireVerifyScope($id)) {
            return $deny;
        }
        $businessId = (int) $this->request->getPost('business_id');
        $result     = $this->registry()->linkBusiness($businessId, $id);
        $msg = $result['ok']
            ? 'Business linked to provider'
            : match ($result['error']) {
                'already_linked'      => 'That business is already linked to a different provider',
                'business_not_found'  => 'Business not found',
                default               => 'Link failed',
            };
        return redirect()->to('/staff/growth/providers/' . $id . '?msg=' . urlencode($msg));
    }

    // ------------------------------------------------------------ helpers --

    /**
     * Scope check for verification acts: admins always; non-admin staff
     * need at least one coverage market assigned to them. Providers with
     * no coverage rows are admin-only (nothing to scope against).
     * Returns null when allowed, redirect response when denied.
     */
    private function requireVerifyScope(int $providerId)
    {
        if ($this->isAdmin()) {
            return null;
        }
        $marketIds = array_map('intval', array_column(
            $this->db->table('provider_markets')->select('market_id')
                ->where('provider_id', $providerId)->get()->getResultArray(),
            'market_id'
        ));
        if ($this->inScope(['coverage_markets' => $marketIds], false)) {
            return null;
        }
        return redirect()->to('/staff/growth/providers?msg=' . urlencode(
            'Outside your market scope — ask an admin to assign the market first'
        ));
    }

    private function inScope(array $row, bool $admin): bool
    {
        if ($admin) {
            return true;
        }
        $staffId = (int) ($_SESSION['user']['id'] ?? 0);
        $scope   = $this->scope();
        foreach ((array) ($row['coverage_markets'] ?? []) as $mid) {
            if ($scope->isAssigned((int) $mid, $staffId)) {
                return true;
            }
        }
        return false;
    }
}
