<?php

namespace Tests\Unit;

use App\Controllers\Staff\GrowthMarketsController;
use App\Services\Growth\EvidenceService;
use App\Services\Growth\MarketRegistry;
use App\Services\Growth\MarketScoring;
use App\Services\Growth\ShareReport;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;

/**
 * P2.5 — sanitized share reports, internal brief, and pipeline UI.
 * The sanitization tests are the security core: internal data must never
 * leak into the shareable payload — not notes, URLs, identities, rationale,
 * confidence internals, or anything off the allowlist.
 */
class GrowthShareReportTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    private $dbx;
    private array $testsCfg = [];
    private array $marketIds = [];
    private array $userIds = [];
    private string $key;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx = \Config\Database::connect();
        $this->key = 'share-' . bin2hex(random_bytes(4));
        $this->marketIds = [];
        $this->userIds = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->marketIds as $id) {
            $this->dbx->table('markets')->where('id', $id)->update(['approved_score_id' => null]);
            $this->dbx->table('market_score_evidence')->whereIn('score_id', array_column(
                $this->dbx->table('market_scores')->select('id')->where('market_id', $id)->get()->getResultArray(), 'id'
            ) ?: [0])->delete();
            $this->dbx->table('market_scores')->where('market_id', $id)->delete();
            $this->dbx->table('research_evidence')->where('market_id', $id)->delete();
            $this->dbx->table('market_keywords')->where('market_id', $id)->delete();
            $this->dbx->table('markets')->where('id', $id)->delete(); // pipeline events cascade
        }
        foreach ($this->userIds as $id) {
            $this->dbx->table('users')->where('id', $id)->delete();
        }
        $_SESSION = [];
        config('Database')->tests = $this->testsCfg;
        $this->flushDbCache();
        parent::tearDown();
    }

    private function flushDbCache(): void
    {
        $ref = new \ReflectionProperty(\Config\Database::class, 'instances');
        $ref->setAccessible(true);
        $ref->setValue(null, []);
    }

    private function makeStaff(): int
    {
        $this->dbx->table('users')->insert([
            'username'      => $this->key . '-admin',
            'email'         => $this->key . '@fixture.local',
            'password_hash' => password_hash('x', PASSWORD_DEFAULT),
            'role'          => 'admin',
            'is_active'     => 1,
        ]);
        $id = (int) $this->dbx->insertID();
        $this->userIds[] = $id;
        return $id;
    }

    private function makeMarket(): array
    {
        $row = (new MarketRegistry($this->dbx))->register('Plumbing ' . $this->key, 'city', ['city' => 'Austin', 'state' => 'TX']);
        $this->marketIds[] = (int) $row['id'];
        return $row;
    }

    private function seedEvidenceAndScore(int $mid, array $market): void
    {
        $evidence = new EvidenceService($this->dbx);
        $evidence->record($mid, [
            'criterion' => 'unmet_need', 'source_type' => 'provider_interview', 'source_name' => 'SECRET-PROVIDER-NAME',
            'metric_key' => 'complaint_theme', 'observed_at' => '2026-12-20', 'result_state' => 'observed',
            'confidence' => '0.9', 'notes' => 'INTERNAL-NOTE-MARKER', 'source_url' => 'https://internal.example.com/SECRET-URL',
            'source_geo_key' => (string) $market['geo_key'],
        ]);
        $evidence->record($mid, [
            'criterion' => 'economics', 'source_type' => 'manual', 'source_name' => 'Quotes',
            'metric_key' => 'average_ticket_usd', 'metric_value' => '450', 'unit' => 'usd',
            'observed_at' => '2026-12-20', 'result_state' => 'observed', 'source_geo_key' => (string) $market['geo_key'],
        ]);
        (new MarketScoring($this->dbx, $evidence))->score($mid);
    }

    // ---------------------------------------------------------------- tokens

    public function testTokenRoundTripTamperAndExpiry(): void
    {
        $report = new ShareReport($this->dbx);
        $token  = $report->mintToken(42);

        $this->assertSame(42, $report->verify($token), 'valid token verifies');
        $this->assertNull($report->verify(''), 'empty rejected');
        $this->assertNull($report->verify('garbage'), 'malformed rejected');
        $this->assertNull($report->verify('42.9999999999.deadbeef'), 'wrong signature rejected');

        // Tampered id — signature no longer matches.
        [$id, $exp, $sig] = explode('.', $token);
        $this->assertNull($report->verify('43.' . $exp . '.' . $sig), 'tampered id rejected');
        $this->assertNull($report->verify($id . '.' . $exp . '.' . strrev($sig)), 'tampered signature rejected');

        // Expired token.
        $expiredBody = '42.' . (time() - 60);
        $key = (string) (env('encryption.key') ?: (config('Encryption')->key ?? '') ?: 'kfd-share-' . (string) env('app.baseURL'));
        $expiredToken = $expiredBody . '.' . hash_hmac('sha256', $expiredBody, $key);
        $this->assertNull($report->verify($expiredToken), 'expired token rejected even with valid signature');
    }

    // ---------------------------------------------------------- sanitization

    public function testSanitizedPayloadContainsShareableData(): void
    {
        $market = $this->makeMarket();
        $mid    = (int) $market['id'];
        $this->seedEvidenceAndScore($mid, $market);

        $payload = (new ShareReport($this->dbx))->sanitizedPayload($mid);
        $this->assertNotNull($payload);
        $this->assertSame('Plumbing ' . $this->key, $payload['service']);
        $this->assertArrayHasKey('score', $payload);
        $this->assertNotEmpty($payload['evidence']);
        $this->assertSame('observed', $payload['evidence'][0]['result_state'] ?? $payload['evidence'][1]['result_state'] ?? null);
    }

    public function testSanitizedPayloadLeaksNothingInternal(): void
    {
        $market = $this->makeMarket();
        $mid    = (int) $market['id'];
        $this->seedEvidenceAndScore($mid, $market);

        $payload = (new ShareReport($this->dbx))->sanitizedPayload($mid);
        $json    = json_encode($payload);

        // The exact sentinel values planted in the fixtures must be absent.
        $this->assertStringNotContainsString('SECRET-PROVIDER-NAME', $json, 'internal source names leak');
        $this->assertStringNotContainsString('INTERNAL-NOTE-MARKER', $json, 'internal notes leak');
        $this->assertStringNotContainsString('SECRET-URL', $json, 'internal URLs leak');
        $this->assertStringNotContainsString('internal.example.com', $json);

        // Structural allowlist — no internal-only keys anywhere.
        foreach (['notes', 'source_url', 'source_name', 'confidence', 'reviewed_by', 'review_reason',
                  'recorded_by', 'approved_score_id', 'staff', 'budget', 'run_key', 'created_by'] as $forbidden) {
            $this->assertStringNotContainsString('"' . $forbidden . '"', $json, 'forbidden key present: ' . $forbidden);
        }

        // Evidence rows carry only the allowlisted keys.
        foreach ($payload['evidence'] as $ev) {
            $this->assertSame(
                ['observed_at', 'criterion', 'metric_key', 'metric_value', 'unit', 'source_type', 'result_state'],
                array_keys($ev),
                'evidence rows must carry exactly the allowlisted keys'
            );
        }
    }

    public function testPublicShareViewRendersOnlySanitizedData(): void
    {
        $market = $this->makeMarket();
        $mid    = (int) $market['id'];
        $this->seedEvidenceAndScore($mid, $market);

        $payload = (new ShareReport($this->dbx))->sanitizedPayload($mid);
        $html    = view('share/market', ['r' => $payload]);

        $this->assertStringContainsString('Plumbing ' . $this->key, $html);
        $this->assertStringContainsString('noindex', $html, 'share pages must not be indexed');
        $this->assertStringNotContainsString('SECRET-PROVIDER-NAME', $html);
        $this->assertStringNotContainsString('INTERNAL-NOTE-MARKER', $html);
        $this->assertStringNotContainsString('SECRET-URL', $html);
        $this->assertStringContainsString('estimates', $html, 'estimate disclaimer present');
    }

    // ------------------------------------------------------------- brief ---

    private function ctrl(int $staffId): GrowthMarketsController
    {
        $ctrl = new GrowthMarketsController();
        $ref  = new \ReflectionClass($ctrl);
        foreach ([
            'request'   => $this->request,
            'response'  => $this->response,
            'logger'    => service('logger'),
            'db'        => $this->dbx,
            'staff'     => ['id' => $staffId],
            'staffRole' => 'admin',
        ] as $prop => $val) {
            if (! $ref->hasProperty($prop)) {
                continue;
            }
            $p = $ref->getProperty($prop);
            $p->setAccessible(true);
            $p->setValue($ctrl, $val);
        }
        return $ctrl;
    }

    public function testInternalBriefRendersFullPicture(): void
    {
        $staff  = $this->makeStaff();
        $market = $this->makeMarket();
        $mid    = (int) $market['id'];
        $this->seedEvidenceAndScore($mid, $market);

        $html = $this->ctrl($staff)->brief($mid);
        $this->assertStringContainsString('Opportunity brief', $html);
        $this->assertStringContainsString('Assessment summary', $html);
        $this->assertStringContainsString('Pipeline history', $html, 'internal brief includes pipeline events');
        $this->assertStringContainsString('conf', $html, 'internal brief includes confidence internals (internal-only)');
    }

    public function testPipelineReportRendersFunnelAndOutcomes(): void
    {
        $staff  = $this->makeStaff();
        $market = $this->makeMarket();
        $mid    = (int) $market['id'];
        $registry = new MarketRegistry($this->dbx);
        $registry->transition($mid, 'researching');

        $html = $this->ctrl($staff)->pipeline();
        $this->assertStringContainsString('Pipeline conversion', $html);
        $this->assertStringContainsString('Funnel', $html);
        $this->assertStringContainsString('Review outcomes', $html);
        $this->assertStringContainsString('Stalled markets', $html);
    }
}
