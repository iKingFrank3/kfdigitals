<?php

namespace Tests\Unit;

use App\Services\Readiness\ReadinessAudit;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Enterprise-readiness gate (static/config/DB checks).
 *
 * Every check in ReadinessAudit runs here:
 *   - blocker fail  → test failure (hard gate)
 *   - warning fail  → markTestIncomplete (visible, never fails)
 *   - skipped       → markTestSkipped (profile doesn't apply)
 *
 * Run the production profile locally:
 *   READINESS_PROFILE=production vendor/bin/phpunit tests/unit/EnterpriseReadinessTest.php
 *
 * @internal
 */
final class EnterpriseReadinessTest extends CIUnitTestCase
{
    private static array $results = [];

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        $profile = getenv('READINESS_PROFILE') ?: null;
        self::$results = (new ReadinessAudit($profile))->all();
    }

    public static function checkProvider(): array
    {
        $out = [];
        foreach (self::$results as $r) {
            $out[$r['id']] = [$r];
        }
        // Provider may be called before setUpBeforeClass on some versions.
        if ($out === []) {
            $audit = new ReadinessAudit(getenv('READINESS_PROFILE') ?: null);
            foreach ($audit->all() as $r) {
                $out[$r['id']] = [$r];
            }
        }
        return $out;
    }

    /**
     * @dataProvider checkProvider
     */
    public function testReadinessCheck(array $r): void
    {
        if ($r['skipped']) {
            $this->markTestSkipped($r['detail']);
        }
        if ($r['severity'] === 'warning' && ! $r['pass']) {
            $this->markTestIncomplete("WARNING {$r['id']}: {$r['detail']}");
        }
        $this->assertTrue(
            $r['pass'],
            "BLOCKER {$r['id']} failed — {$r['detail']}"
        );
    }

    public function testAuditCoversExpectedCategories(): void
    {
        $cats = array_values(array_unique(array_column(self::$results, 'category')));
        sort($cats);
        $this->assertContains('Secrets', $cats);
        $this->assertContains('Security', $cats);
        $this->assertContains('Environment', $cats);
        $this->assertContains('Ops', $cats);
    }
}
