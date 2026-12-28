<?php

namespace App\Controllers\Account;

use App\Services\Growth\ProviderRegistry;
use App\Services\GrowthFlags;

/**
 * /account/provider — provider onboarding, coverage + capacity settings,
 * credentials, and marketplace entry. Entirely additive: a customer with
 * no provider profile never sees any of this and retains every existing
 * website-builder feature unchanged.
 *
 * Feature-flag gated (growth.providers) and fail-closed: the marketplace
 * surfaces stay empty-state until Phase 5/6 entitlements exist.
 */
class ProviderController extends AccountBase
{
    private function registry(): ProviderRegistry
    {
        return new ProviderRegistry($this->db);
    }

    /** Gate: growth.providers flag must be on. Returns null when allowed. */
    private function requireProviders()
    {
        if (GrowthFlags::enabled('growth.providers')) {
            return null;
        }
        if ($this->request->getMethod() === 'post') {
            return $this->bad('Provider marketplace is not available', 403);
        }
        return $this->response->setStatusCode(403)->setBody(
            $this->accountView('provider/unavailable', [], 'provider', 'Provider marketplace | KF Digitals')
        );
    }

    /** GET /account/provider — dashboard: onboarding state or profile overview. */
    public function index()
    {
        if ($deny = $this->requireProviders()) {
            return $deny;
        }
        $registry = $this->registry();
        $profile  = $registry->findByUser((int) $this->user['id']);

        if (! $profile) {
            return $this->response->setBody($this->accountView('provider/onboard', [
                'profile' => null,
            ], 'provider', 'Become a provider | KF Digitals'));
        }

        $coverage = $registry->coverageRows((int) $profile['id']);
        foreach ($coverage as &$row) {
            $row['coverage_decoded']  = json_decode((string) $row['coverage'], true) ?: [];
            $row['capacity_fresh']    = $registry->isCapacityFresh($row);
            $row['eligible']          = $registry->isEligible((int) $profile['id'], (int) $row['market_id']);
        }
        unset($row);

        return $this->response->setBody($this->accountView('provider/home', [
            'profile'     => $profile,
            'coverage'    => $coverage,
            'credentials' => $registry->credentials((int) $profile['id']),
            'markets'     => $this->joinableMarkets((int) $profile['id']),
        ], 'provider', 'Provider dashboard | KF Digitals'));
    }

    /** POST /account/provider/onboard — create the provider profile. */
    public function onboard()
    {
        if ($deny = $this->requireProviders()) {
            return $deny;
        }
        $result = $this->registry()->createProfile((int) $this->user['id'], [
            'business_name' => (string) $this->request->getPost('business_name'),
            'website_url'   => (string) $this->request->getPost('website_url'),
            'public_phone'  => (string) $this->request->getPost('public_phone'),
            'public_email'  => (string) $this->request->getPost('public_email'),
        ]);
        if ($result['error'] !== null) {
            return $this->bad('Business name is required');
        }
        return $this->ok([
            'message' => $result['created']
                ? 'Provider profile created — our team will review it before you can receive leads.'
                : 'Provider profile already exists',
        ]);
    }

    /** POST /account/provider/profile — update editable profile fields. */
    public function saveProfile()
    {
        if ($deny = $this->requireProviders()) {
            return $deny;
        }
        $profile = $this->ownProfile();
        if (! $profile) {
            return $this->bad('No provider profile', 404);
        }
        $this->registry()->updateProfile((int) $profile['id'], [
            'business_name' => $this->request->getPost('business_name'),
            'website_url'   => $this->request->getPost('website_url'),
            'public_phone'  => $this->request->getPost('public_phone'),
            'public_email'  => $this->request->getPost('public_email'),
        ]);
        return $this->ok(['message' => 'Profile updated']);
    }

    /** POST /account/provider/coverage — declare coverage in a market. */
    public function saveCoverage()
    {
        if ($deny = $this->requireProviders()) {
            return $deny;
        }
        $profile = $this->ownProfile();
        if (! $profile) {
            return $this->bad('No provider profile', 404);
        }
        // Suspended/rejected/retired providers may not expand coverage.
        if ($profile['status'] !== 'approved' && $profile['status'] !== 'pending') {
            return $this->bad('Coverage cannot be edited while your profile is ' . $profile['status'], 403);
        }
        $marketId = (int) $this->request->getPost('market_id');
        $zipsRaw  = (string) $this->request->getPost('zips');
        $zips     = array_values(array_filter(array_map('trim', preg_split('/[,\s]+/', $zipsRaw) ?: [])));
        $maxDaily = $this->request->getPost('max_leads_daily');
        $maxDaily = ($maxDaily === null || $maxDaily === '') ? null : (int) $maxDaily;

        $result = $this->registry()->upsertCoverage((int) $profile['id'], $marketId, [
            'zips'         => $zips,
            'radius_miles' => $this->request->getPost('radius_miles') !== null && $this->request->getPost('radius_miles') !== ''
                ? (int) $this->request->getPost('radius_miles') : null,
            'notes'        => (string) $this->request->getPost('notes'),
        ], $maxDaily);

        if ($result['error'] !== null) {
            return $this->bad(match ($result['error']) {
                'market_not_found' => 'Unknown market',
                'too_many_zips'    => 'Too many ZIP codes (max 200)',
                default            => 'Could not save coverage',
            });
        }
        return $this->ok(['message' => 'Coverage saved — staff review is required before leads can reach you']);
    }

    /** POST /account/provider/coverage/confirm — capacity heartbeat. */
    public function confirmCapacity()
    {
        if ($deny = $this->requireProviders()) {
            return $deny;
        }
        $profile = $this->ownProfile();
        if (! $profile) {
            return $this->bad('No provider profile', 404);
        }
        $marketId  = (int) $this->request->getPost('market_id');
        $available = (string) $this->request->getPost('available') === '1';
        if (! $this->registry()->confirmCapacity((int) $profile['id'], $marketId, $available)) {
            return $this->bad('Coverage row not found', 404);
        }
        return $this->ok(['message' => $available
            ? 'Capacity confirmed for ' . ProviderRegistry::CAPACITY_TTL_DAYS . ' days'
            : 'Marked unavailable — no leads will be routed to you in this market']);
    }

    /** POST /account/provider/credentials — submit a credential for review. */
    public function submitCredential()
    {
        if ($deny = $this->requireProviders()) {
            return $deny;
        }
        $profile = $this->ownProfile();
        if (! $profile) {
            return $this->bad('No provider profile', 404);
        }
        $type     = (string) $this->request->getPost('credential_type');
        $marketId = (int) $this->request->getPost('market_id') ?: null;
        $result   = $this->registry()->submitCredential((int) $profile['id'], $marketId, $type, [
            'issuer'          => (string) $this->request->getPost('issuer'),
            'private_file_ref' => (string) $this->request->getPost('proof_ref'),
            'proof_hash'      => (string) $this->request->getPost('proof_hash'),
            'expires_at'      => (string) $this->request->getPost('expires_at') ?: null,
        ]);
        if ($result['error'] !== null) {
            return $this->bad('Invalid credential type');
        }
        return $this->ok(['message' => 'Credential submitted for review']);
    }

    /** GET /account/provider/marketplace — lead preview shell (P5 fills data). */
    public function marketplace()
    {
        if ($deny = $this->requireProviders()) {
            return $deny;
        }
        $profile = $this->ownProfile();
        if (! $profile) {
            return $this->response->setStatusCode(404)->setBody(
                $this->accountView('provider/onboard', ['profile' => null], 'provider', 'Become a provider | KF Digitals')
            );
        }
        // Anonymous previews per eligible coverage market — never any
        // contact data; row shape is fixed by previewsForProvider.
        $leads    = [];
        $commerce = GrowthFlags::enabled('growth.commerce');
        if (GrowthFlags::enabled('growth.consumer_leads')) {
            $svc = new \App\Services\Growth\ConsumerLeadService($this->db);
            foreach ($this->registry()->coverageRows((int) $profile['id']) as $cov) {
                if (($cov['status'] ?? '') !== 'approved') {
                    continue;
                }
                foreach ($svc->previewsForProvider((int) $profile['id'], (int) $cov['market_id']) as $r) {
                    $r['market_label'] = trim(
                        (string) ($cov['service_name'] ?? '') . ' — ' . (string) ($cov['geo_name'] ?? ''),
                        ' —'
                    );
                    // Per-market exclusive price from the provider's own
                    // coverage row — null means staff has not priced this
                    // market yet and purchase must stay unavailable.
                    $price = (int) ($cov['lead_price_cents'] ?? 0);
                    $r['price_cents'] = $price > 0 ? $price : null;
                    $leads[] = $r;
                }
            }
        }
        usort($leads, static fn ($a, $b) => strcmp((string) $b['created_at'], (string) $a['created_at']));
        return $this->response->setBody($this->accountView('provider/marketplace', [
            'profile'  => $profile,
            'leads'    => $leads,
            'commerce' => $commerce,
        ], 'provider', 'Lead marketplace | KF Digitals'));
    }

    /** GET /account/provider/rentals — the provider's asset leases (P7). */
    public function rentals()
    {
        if ($deny = $this->requireProviders()) {
            return $deny;
        }
        $profile = $this->ownProfile();
        if (! $profile) {
            return $this->response->setStatusCode(404)->setBody(
                $this->accountView('provider/onboard', ['profile' => null], 'provider', 'Become a provider | KF Digitals')
            );
        }
        $rows = (new \App\Services\Growth\LeaseService($this->db))->providerLeases((int) $profile['id']);
        return $this->response->setBody($this->accountView('provider/rentals', [
            'profile' => $profile,
            'rows'    => $rows,
            'leasing' => GrowthFlags::enabled('growth.leasing'),
        ], 'provider', 'Your rentals | KF Digitals'));
    }

    /** POST /account/provider/rentals/{id}/overlay — save branded overlay draft. */
    public function saveLeaseOverlay(int $leaseId)
    {
        if ($deny = $this->requireProviders()) {
            return $deny;
        }
        $profile = $this->ownProfile();
        if (! $profile) {
            return $this->bad('No provider profile', 404);
        }
        $err = (new \App\Services\Growth\LeaseService($this->db))->saveOverlayDraft($leaseId, (int) $this->user['id'], [
            'tagline'       => (string) $this->request->getPost('tagline'),
            'public_phone'  => (string) $this->request->getPost('public_phone'),
            'public_email'  => (string) $this->request->getPost('public_email'),
            'service_area'  => (string) $this->request->getPost('service_area'),
            'accent_color'  => (string) $this->request->getPost('accent_color'),
        ]);
        if ($err !== null) {
            return $this->bad(match ($err) {
                'lease_not_found' => 'Rental not found',
                'not_your_lease'  => 'This rental belongs to a different provider',
                'not_branded_lease' => 'Branding is only available on branded rentals',
                'lease_not_active' => 'Branding can only be edited while the rental is active',
                default => 'Could not save branding',
            }, $err === 'lease_not_found' || $err === 'not_your_lease' ? 404 : 422);
        }
        return $this->ok(['message' => 'Branding saved — our team reviews it before it goes live']);
    }

    // ------------------------------------------------------------ helpers --

    private function ownProfile(): ?array
    {
        return $this->registry()->findByUser((int) $this->user['id']);
    }

    /** Approved markets the provider has not yet declared coverage in. */
    private function joinableMarkets(int $providerId): array
    {
        return $this->db->table('markets m')
            ->select('m.id, m.service_name, m.geo_name, m.city, m.state_code')
            ->where('m.status', 'approved')
            ->whereNotIn('m.id', static function ($qb) use ($providerId) {
                $qb->select('market_id')->from('provider_markets')->where('provider_id', $providerId);
            })
            ->orderBy('m.service_name', 'ASC')
            ->limit(200)
            ->get()->getResultArray();
    }
}
