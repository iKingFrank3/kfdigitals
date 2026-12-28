<?php

namespace Tests\Unit;

use App\Services\Growth\MarketRegistry;
use App\Services\Growth\ProviderRegistry;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P4 — provider supply verification and eligibility proofs.
 *
 * Contract gates proven here:
 *  - one provider profile per user; creation converges, never duplicates
 *  - verification is never self-approval
 *  - coverage material edits void staff approval automatically
 *  - capacity claims expire and stale capacity removes eligibility
 *  - no lead-path eligibility for pending/suspended/unverified providers
 *  - licensed trades require a verified license credential
 *  - expired credentials never satisfy requirements
 *  - eligibleProviders() excludes every ineligible state
 *  - directory linking is idempotent and refuses re-attribution
 */
class GrowthProvidersTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $userIds = [];
    private array $marketIds = [];
    private array $providerIds = [];
    private array $businessIds = [];
    private string $runKey;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx    = Database::connect();
        $this->runKey = 'prov-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        foreach ($this->businessIds as $id) {
            $this->dbx->table('market_businesses')->where('id', $id)->delete();
        }
        foreach ($this->providerIds as $id) {
            $this->dbx->table('provider_credentials')->where('provider_id', $id)->delete();
            $this->dbx->table('provider_markets')->where('provider_id', $id)->delete();
            $this->dbx->table('market_businesses')->where('provider_id', $id)->update(['provider_id' => null]);
            $this->dbx->table('provider_profiles')->where('id', $id)->delete();
        }
        foreach ($this->marketIds as $id) {
            $this->dbx->table('market_pipeline_events')->where('market_id', $id)->delete();
            $this->dbx->table('markets')->where('id', $id)->delete();
        }
        foreach ($this->userIds as $id) {
            $this->dbx->table('users')->where('id', $id)->delete();
        }
        config('Database')->tests = $this->testsCfg;
        $this->flushDbCache();
        parent::tearDown();
    }

    private function flushDbCache(): void
    {
        $prop = new \ReflectionProperty(\Config\Database::class, 'instances');
        $prop->setAccessible(true);
        $prop->setValue(null, []);
    }

    // ------------------------------------------------------- fixtures --

    private function makeUser(string $suffix): int
    {
        $name = $this->runKey . '-' . $suffix;
        $this->dbx->table('users')->insert(['username' => $name, 'email' => $name . '@fixture.local']);
        $id = (int) $this->dbx->insertID();
        $this->userIds[] = $id;
        return $id;
    }

    private function makeMarket(string $serviceSuffix = 'cleaning'): array
    {
        $registry = new MarketRegistry($this->dbx);
        $service  = 'pool-' . $serviceSuffix . ' ' . $this->runKey;
        $market   = $registry->register($service, 'city', ['city' => 'Testville', 'state' => 'TX']);
        $this->assertNotNull($market);
        $this->marketIds[] = (int) $market['id'];
        $this->dbx->table('markets')->where('id', $market['id'])->update(['status' => 'approved']);
        return $market;
    }

    private function registry(): ProviderRegistry
    {
        return new ProviderRegistry($this->dbx);
    }

    /** Provider profile fixture — returns [profile, userId]. */
    private function makeProvider(string $suffix = 'p1'): array
    {
        $uid    = $this->makeUser($suffix);
        $result = $this->registry()->createProfile($uid, ['business_name' => 'Biz ' . $suffix]);
        $this->assertNotNull($result['profile'], 'provider fixture failed: ' . ($result['error'] ?? '?'));
        $this->providerIds[] = (int) $result['profile']['id'];
        return [$result['profile'], $uid];
    }

    /** Fully verified provider with approved coverage + fresh capacity + identity credential. */
    private function makeEligibleProvider(int $marketId, string $suffix = 'ep', array $credTypes = ['identity']): array
    {
        [$profile, $uid] = $this->makeProvider($suffix);
        $staff = $this->makeUser($suffix . '-staff');

        $this->registry()->verifyProfile((int) $profile['id'], $staff, true);
        $this->registry()->upsertCoverage((int) $profile['id'], $marketId, ['zips' => ['85364']], 5);
        $coverage = $this->registry()->coverageRow((int) $profile['id'], $marketId);
        $this->registry()->reviewCoverage((int) $coverage['id'], $staff, true);
        $this->registry()->confirmCapacity((int) $profile['id'], $marketId, true);

        foreach ($credTypes as $type) {
            $c = $this->registry()->submitCredential((int) $profile['id'], $marketId, $type, ['issuer' => 'Test Issuer']);
            $this->registry()->reviewCredential($c['id'], $staff, 'verified');
        }
        return [$this->registry()->find((int) $profile['id']), $uid];
    }

    // ============================================ profile creation ==

    public function testCreateProfileConvergesOnePerUser(): void
    {
        $uid = $this->makeUser('solo');
        $first  = $this->registry()->createProfile($uid, ['business_name' => 'Alpha Services']);
        $this->assertTrue($first['created']);
        $this->providerIds[] = (int) $first['profile']['id'];

        $second = $this->registry()->createProfile($uid, ['business_name' => 'Different Name']);
        $this->assertFalse($second['created'], 'second create must converge, not duplicate');
        $this->assertSame((int) $first['profile']['id'], (int) $second['profile']['id']);
        $this->assertSame('Alpha Services', $second['profile']['business_name'], 'convergence must never overwrite');
    }

    public function testNewProfileIsAlwaysPending(): void
    {
        [$profile] = $this->makeProvider('pend');
        $this->assertSame('pending', $profile['status'], 'no creation path may produce a pre-approved provider');
    }

    public function testCreateProfileRequiresBusinessName(): void
    {
        $uid = $this->makeUser('noname');
        $r = $this->registry()->createProfile($uid, ['business_name' => '   ']);
        $this->assertNull($r['profile']);
        $this->assertSame('business_name_required', $r['error']);
    }

    // ============================================ verification gates ==

    public function testSelfApprovalForbidden(): void
    {
        [$profile, $uid] = $this->makeProvider('selfappr');
        $result = $this->registry()->verifyProfile((int) $profile['id'], $uid, true);
        $this->assertFalse($result['ok']);
        $this->assertSame('self_approval_forbidden', $result['error']);
        $this->assertSame('pending', $this->registry()->find((int) $profile['id'])['status']);
    }

    public function testStaffVerificationSetsAuditTrail(): void
    {
        [$profile] = $this->makeProvider('audit');
        $staff = $this->makeUser('audit-staff');
        $r = $this->registry()->verifyProfile((int) $profile['id'], $staff, true, 'docs checked');
        $this->assertTrue($r['ok']);

        $after = $this->registry()->find((int) $profile['id']);
        $this->assertSame('approved', $after['status']);
        $this->assertSame($staff, (int) $after['verified_by']);
        $this->assertNotEmpty($after['verified_at']);
        $this->assertSame('docs checked', $after['review_notes']);
    }

    public function testSuspendedProviderNeverEligible(): void
    {
        $market = $this->makeMarket();
        [$profile] = $this->makeEligibleProvider((int) $market['id'], 'susp');
        // Distinct suffix — 'susp-staff' is already used inside makeEligibleProvider.
        $staff = $this->makeUser('susp-admin');

        $this->assertTrue($this->registry()->isEligible((int) $profile['id'], (int) $market['id']));

        $this->registry()->setProfileStatus((int) $profile['id'], 'suspended', $staff);
        $this->assertFalse($this->registry()->isEligible((int) $profile['id'], (int) $market['id']));
        $this->assertSame([], $this->registry()->eligibleProviders((int) $market['id']));
    }

    // ============================================ coverage semantics ==

    public function testMaterialCoverageEditVoidsApproval(): void
    {
        $market = $this->makeMarket();
        [$profile] = $this->makeProvider('matvoid');
        $staff = $this->makeUser('matvoid-staff');
        $pid = (int) $profile['id'];

        $this->registry()->upsertCoverage($pid, (int) $market['id'], ['zips' => ['85364']], 5);
        $cov = $this->registry()->coverageRow($pid, (int) $market['id']);
        $this->registry()->reviewCoverage((int) $cov['id'], $staff, true);
        $this->assertSame('approved', $this->registry()->coverageRow($pid, (int) $market['id'])['status']);

        // Widening ZIP coverage is material — approval must reset.
        $this->registry()->upsertCoverage($pid, (int) $market['id'], ['zips' => ['85364', '85365']], 5);
        $this->assertSame('pending', $this->registry()->coverageRow($pid, (int) $market['id'])['status']);
    }

    public function testIdenticalCoverageEditKeepsApproval(): void
    {
        $market = $this->makeMarket();
        [$profile] = $this->makeProvider('sameedit');
        $staff = $this->makeUser('sameedit-staff');
        $pid = (int) $profile['id'];

        $this->registry()->upsertCoverage($pid, (int) $market['id'], ['zips' => ['85364']], 5);
        $cov = $this->registry()->coverageRow($pid, (int) $market['id']);
        $this->registry()->reviewCoverage((int) $cov['id'], $staff, true);

        // Re-saving identical coverage is not material.
        $this->registry()->upsertCoverage($pid, (int) $market['id'], ['zips' => ['85364']], 5);
        $this->assertSame('approved', $this->registry()->coverageRow($pid, (int) $market['id'])['status']);
    }

    // ============================================ capacity freshness ==

    public function testCapacityExpiresOutOfEligibility(): void
    {
        $market = $this->makeMarket();
        [$profile] = $this->makeEligibleProvider((int) $market['id'], 'capexp');
        $pid = (int) $profile['id'];

        $this->assertTrue($this->registry()->isEligible($pid, (int) $market['id']));

        // Force the freshness window into the past — expiry is automatic.
        $this->dbx->table('provider_markets')
            ->where('provider_id', $pid)->where('market_id', $market['id'])
            ->update(['capacity_valid_until' => gmdate('Y-m-d H:i:s', time() - 60)]);

        $this->assertFalse($this->registry()->isEligible($pid, (int) $market['id']));
        $this->assertSame([], $this->registry()->eligibleProviders((int) $market['id']));
    }

    public function testUnavailableCapacityBlocksEligibility(): void
    {
        $market = $this->makeMarket();
        [$profile] = $this->makeEligibleProvider((int) $market['id'], 'capun');
        $pid = (int) $profile['id'];

        $this->registry()->confirmCapacity($pid, (int) $market['id'], false);
        $this->assertFalse($this->registry()->isEligible($pid, (int) $market['id']));
    }

    // ============================================ credentials ==

    public function testEligibilityRequiresVerifiedIdentity(): void
    {
        $market = $this->makeMarket();
        [$profile] = $this->makeProvider('noident');
        $staff = $this->makeUser('noident-staff');
        $pid = (int) $profile['id'];

        $this->registry()->verifyProfile($pid, $staff, true);
        $this->registry()->upsertCoverage($pid, (int) $market['id'], ['zips' => ['85364']], 5);
        $cov = $this->registry()->coverageRow($pid, (int) $market['id']);
        $this->registry()->reviewCoverage((int) $cov['id'], $staff, true);
        $this->registry()->confirmCapacity($pid, (int) $market['id'], true);

        // No credentials at all — never eligible.
        $this->assertFalse($this->registry()->isEligible($pid, (int) $market['id']));

        // Pending credential doesn't count either.
        $this->registry()->submitCredential($pid, (int) $market['id'], 'identity', []);
        $this->assertFalse($this->registry()->isEligible($pid, (int) $market['id']));
    }

    public function testLicensedTradeRequiresLicenseCredential(): void
    {
        // Service key contains 'hvac' — a licensed trade stem.
        $registry = new MarketRegistry($this->dbx);
        $market   = $registry->register('hvac repair ' . $this->runKey, 'city', ['city' => 'Testville', 'state' => 'TX']);
        $this->marketIds[] = (int) $market['id'];
        $this->dbx->table('markets')->where('id', $market['id'])->update(['status' => 'approved']);

        // Provider with identity only — insufficient for licensed trade.
        [$profile] = $this->makeEligibleProvider((int) $market['id'], 'liconly', ['identity']);
        $this->assertFalse(
            $this->registry()->isEligible((int) $profile['id'], (int) $market['id']),
            'licensed trade must require a verified license credential'
        );

        // Add verified license — now eligible.
        $staff = $this->makeUser('lic-staff');
        $c = $this->registry()->submitCredential((int) $profile['id'], (int) $market['id'], 'license', ['issuer' => 'ROC']);
        $this->registry()->reviewCredential($c['id'], $staff, 'verified');
        $this->assertTrue($this->registry()->isEligible((int) $profile['id'], (int) $market['id']));
    }

    public function testExpiredCredentialNeverSatisfies(): void
    {
        $market = $this->makeMarket();
        [$profile] = $this->makeProvider('expcred');
        $staff = $this->makeUser('expcred-staff');
        $pid = (int) $profile['id'];

        $this->registry()->verifyProfile($pid, $staff, true);
        $this->registry()->upsertCoverage($pid, (int) $market['id'], ['zips' => ['85364']], 5);
        $cov = $this->registry()->coverageRow($pid, (int) $market['id']);
        $this->registry()->reviewCoverage((int) $cov['id'], $staff, true);
        $this->registry()->confirmCapacity($pid, (int) $market['id'], true);

        // Verified but already-expired identity credential.
        $c = $this->registry()->submitCredential($pid, (int) $market['id'], 'identity', [
            'issuer' => 'DMV', 'expires_at' => gmdate('Y-m-d H:i:s', time() - 86400),
        ]);
        $this->registry()->reviewCredential($c['id'], $staff, 'verified');

        $this->assertFalse($this->registry()->isEligible($pid, (int) $market['id']));
    }

    // ============================================ marketplace read path ==

    public function testEligibleProvidersReturnsOnlyFullyEligible(): void
    {
        $market = $this->makeMarket();
        $mid = (int) $market['id'];

        // One fully eligible provider.
        [$good] = $this->makeEligibleProvider($mid, 'good');

        // One pending provider with coverage — must be excluded.
        [$pending] = $this->makeProvider('pendx');
        $this->registry()->upsertCoverage((int) $pending['id'], $mid, ['zips' => ['85364']], 5);

        // One approved provider with unapproved coverage — must be excluded.
        [$noCov] = $this->makeProvider('nocov');
        $staff = $this->makeUser('nocov-staff');
        $this->registry()->verifyProfile((int) $noCov['id'], $staff, true);
        $this->registry()->upsertCoverage((int) $noCov['id'], $mid, ['zips' => ['85364']], 5);
        // (coverage left pending deliberately)

        $eligible = $this->registry()->eligibleProviders($mid);
        $ids = array_map(static fn ($r) => (int) $r['provider_id'], $eligible);

        $this->assertContains((int) $good['id'], $ids);
        $this->assertNotContains((int) $pending['id'], $ids);
        $this->assertNotContains((int) $noCov['id'], $ids);
    }

    // ============================================ directory linking ==

    public function testLinkBusinessIdempotentAndRefusesReattribution(): void
    {
        $market = $this->makeMarket();
        [$p1] = $this->makeProvider('linka');
        [$p2] = $this->makeProvider('linkb');

        $this->dbx->table('market_businesses')->insert([
            'market_id'    => $market['id'],
            'business_key' => hash('sha256', $this->runKey),
            'name'         => 'Discovered Biz',
            'role_type'    => 'supplier',
            'service_fit'  => 'confirmed',
            'active_state' => 'active',
            'created_at'   => gmdate('Y-m-d H:i:s'),
            'updated_at'   => gmdate('Y-m-d H:i:s'),
        ]);
        $bizId = (int) $this->dbx->insertID();
        $this->businessIds[] = $bizId;

        $first = $this->registry()->linkBusiness($bizId, (int) $p1['id']);
        $this->assertTrue($first['ok']);

        // Same link again — converges.
        $again = $this->registry()->linkBusiness($bizId, (int) $p1['id']);
        $this->assertTrue($again['ok']);

        // Re-attribution to a different provider is refused.
        $steal = $this->registry()->linkBusiness($bizId, (int) $p2['id']);
        $this->assertFalse($steal['ok']);
        $this->assertSame('already_linked', $steal['error']);

        $row = $this->dbx->table('market_businesses')->where('id', $bizId)->get()->getRowArray();
        $this->assertSame((int) $p1['id'], (int) $row['provider_id']);
    }

    public function testUnlinkedSuppliersFiltersCorrectly(): void
    {
        $market = $this->makeMarket();
        $now = gmdate('Y-m-d H:i:s');
        $insert = function (string $name, string $role, string $fit, $providerId = null) use ($market, $now) {
            $this->dbx->table('market_businesses')->insert([
                'market_id' => $market['id'], 'business_key' => hash('sha256', $name . $this->runKey),
                'name' => $name, 'role_type' => $role, 'service_fit' => $fit,
                'active_state' => 'active', 'provider_id' => $providerId,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $id = (int) $this->dbx->insertID();
            $this->businessIds[] = $id;
            return $id;
        };
        [$linked] = $this->makeProvider('linkedp');

        $insert('Good Supplier', 'supplier', 'confirmed');
        $insert('Excluded Fit', 'supplier', 'excluded');
        $insert('Competitor Only', 'organic_competitor', 'confirmed');
        $insert('Already Linked', 'supplier', 'confirmed', (int) $linked['id']);

        $rows  = $this->registry()->unlinkedSuppliers((int) $market['id']);
        $names = array_column($rows, 'name');

        $this->assertContains('Good Supplier', $names);
        $this->assertNotContains('Excluded Fit', $names);
        $this->assertNotContains('Competitor Only', $names);
        $this->assertNotContains('Already Linked', $names);
    }
}
