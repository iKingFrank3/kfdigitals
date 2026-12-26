<?php

namespace Tests\Unit;

use App\Services\Growth\GeoNormalizer;
use App\Services\Growth\MarketRegistry;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P2.1 — market identity convergence, geo normalization, search/filter,
 * and the lifecycle transition graph. Real MariaDB.
 */
class GrowthMarketRegistryTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $marketIds = [];
    private int $fixtureUserId = 0;
    private string $runKey;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx       = Database::connect();
        $this->runKey    = 'mktest-' . bin2hex(random_bytes(4));
        $this->dbx->table('users')->insert(['username' => $this->runKey, 'email' => $this->runKey . '@fixture.local']);
        $this->fixtureUserId = (int) $this->dbx->insertID();
        $this->marketIds = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->marketIds as $id) {
            $this->dbx->table('markets')->where('id', $id)->delete();
        }
        if ($this->fixtureUserId > 0) {
            $this->dbx->table('users')->where('id', $this->fixtureUserId)->delete();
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

    private function register(string $service, string $type, array $geo): ?array
    {
        $registry = new MarketRegistry($this->dbx);
        $row      = $registry->register($service, $type, $geo);
        if ($row) {
            $this->marketIds[] = (int) $row['id'];
        }
        return $row;
    }

    // ---------------------------------------------------- geo normalize --

    public function testCityNormalizationIsCanonical(): void
    {
        $geo = GeoNormalizer::normalize('city', ['city' => '  Austin  ', 'state' => 'TX']);
        $this->assertSame('austin,tx', $geo['key']);
        $this->assertSame('Austin, TX', $geo['name']);

        // Case/whitespace drift converges to the same identity.
        $drifted = GeoNormalizer::normalize('city', ['city' => 'AUSTIN', 'state' => 'tx']);
        $this->assertSame($geo['key'], $drifted['key']);
    }

    public function testZipPadsAndStrips(): void
    {
        $geo = GeoNormalizer::normalize('zip', ['zip' => '78701-1234', 'state' => 'tx']);
        $this->assertSame('78701', $geo['key']);
        $this->assertSame('78701', $geo['postal']);
        $this->assertNull(GeoNormalizer::normalize('zip', ['zip' => 'abc']));
    }

    public function testCountySuffixNormalized(): void
    {
        $a = GeoNormalizer::normalize('county', ['county' => 'Travis', 'state' => 'TX']);
        $b = GeoNormalizer::normalize('county', ['county' => 'Travis County', 'state' => 'tx']);
        $this->assertSame($a['key'], $b['key']);
        $this->assertSame('travis county,tx', $a['key']);
    }

    public function testRadiusRoundingConvergesFloatNoise(): void
    {
        $a = GeoNormalizer::normalize('radius', ['lat' => 30.26721, 'lng' => -97.74314, 'miles' => 25]);
        $b = GeoNormalizer::normalize('radius', ['lat' => 30.2672, 'lng' => -97.7431, 'miles' => 25.0]);
        $this->assertSame($a['key'], $b['key'], 'radius keys must converge within 3dp precision');
        $this->assertSame('r:30.267,-97.743,25.0', $a['key']);
        $this->assertNull(GeoNormalizer::normalize('radius', ['lat' => 95, 'lng' => 0, 'miles' => 5]), 'out-of-range lat rejected');
    }

    public function testInvalidGeoReturnsNull(): void
    {
        $this->assertNull(GeoNormalizer::normalize('city', ['city' => '!!!', 'state' => 'TX']));
        $this->assertNull(GeoNormalizer::normalize('city', ['city' => 'Austin', 'state' => 'Texas']), 'full state names rejected — code required');
        $this->assertNull(GeoNormalizer::normalize('bogus', ['city' => 'Austin', 'state' => 'TX']));
    }

    // ------------------------------------------------------- registration --

    public function testRepeatedRegistrationConvergesOnOneRow(): void
    {
        $first  = $this->register('Plumbing ' . $this->runKey, 'city', ['city' => 'Austin', 'state' => 'TX']);
        $second = $this->register('plumbing ' . $this->runKey, 'city', ['city' => '  austin ', 'state' => 'tx']);

        $this->assertNotNull($first);
        $this->assertSame((int) $first['id'], (int) $second['id'], 'rediscovery must converge — one durable row');
        $this->assertSame('discovered', $second['status'], 'rediscovery must never reset lifecycle');
    }

    public function testServiceKeyDerivedStably(): void
    {
        $this->assertSame('water-heater-repair', MarketRegistry::serviceKey('Water Heater Repair!'));
        $this->assertSame('hvac', MarketRegistry::serviceKey('  HVAC  '));
    }

    public function testDistinctServicesSameGeoAreSeparateMarkets(): void
    {
        $a = $this->register('Plumbing ' . $this->runKey, 'city', ['city' => 'Georgetown', 'state' => 'TX']);
        $b = $this->register('HVAC ' . $this->runKey, 'city', ['city' => 'Georgetown', 'state' => 'TX']);
        $this->assertNotSame((int) $a['id'], (int) $b['id']);
    }

    // ------------------------------------------------------------ search --

    public function testSearchFiltersByGeoServiceStateAndText(): void
    {
        $this->register('Plumbing ' . $this->runKey, 'city', ['city' => 'Round Rock', 'state' => 'TX']);
        $this->register('HVAC ' . $this->runKey, 'city', ['city' => 'Round Rock', 'state' => 'TX']);

        $registry = new MarketRegistry($this->dbx);

        $byService = $registry->search(['service' => 'plumbing ' . $this->runKey, 'state' => 'TX']);
        $this->assertCount(1, $byService);
        $this->assertStringContainsString('round-rock', (string) $byService[0]['geo_key']);

        $byText = $registry->search(['q' => 'Round Rock', 'state' => 'TX']);
        $keys   = array_column($byText, 'service_key');
        $this->assertContains('plumbing-' . strtolower($this->runKey), $keys);
        $this->assertContains('hvac-' . strtolower($this->runKey), $keys);

        $none = $registry->search(['service' => 'plumbing ' . $this->runKey, 'state' => 'CA']);
        $this->assertCount(0, $none, 'state filter must actually constrain');
    }

    // --------------------------------------------------------- lifecycle --

    public function testTransitionGraphEnforced(): void
    {
        $row      = $this->register('Electrical ' . $this->runKey, 'city', ['city' => 'Leander', 'state' => 'TX']);
        $registry = new MarketRegistry($this->dbx);
        $id       = (int) $row['id'];

        // discovered cannot jump straight to approved — evidence review required.
        $this->assertFalse($registry->canTransition('discovered', 'approved'));
        $this->assertFalse($registry->transition($id, 'approved'));

        // The legal path: discovered → researching → review → approved.
        $this->assertTrue($registry->transition($id, 'researching'));
        $this->assertTrue($registry->transition($id, 'review'));
        $this->assertTrue($registry->transition($id, 'approved', $this->fixtureUserId, 'evidence verified'));

        $final = $registry->find($id);
        $this->assertSame('approved', $final['status']);
        $this->assertSame('evidence verified', $final['review_reason']);
        $this->assertNotNull($final['reviewed_at']);

        // Terminal states don't reopen silently.
        $this->assertFalse($registry->canTransition('retired', 'active'));
    }

    public function testRejectedCanReenterResearchButApprovedCannotRejectDirectly(): void
    {
        $registry = new MarketRegistry($this->dbx);
        $this->assertTrue($registry->canTransition('rejected', 'researching'), 'rejected markets may be re-researched with new evidence');
        $this->assertFalse($registry->canTransition('approved', 'rejected'), 'approved cannot revert to rejected — use held/retired');
    }
}
