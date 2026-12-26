<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * Regression guards for the P1.7 additive growth migrations.
 * Verifies contract tables exist with critical columns, constraints,
 * amendment discriminators, seeded default-off flags, and the
 * stripe_events growth-processing columns.
 *
 * Runs against the default dev database (already migrated); does not
 * mutate any data.
 */
class GrowthMigrationTest extends CIUnitTestCase
{
    private $dbconn;

    /** Saved 'tests' group config — restored in tearDown. */
    private array $testsCfg = [];

    protected function setUp(): void
    {
        parent::setUp();
        // Under ENVIRONMENT=testing the default group resolves to 'tests'
        // (SQLite :memory:, no schema). Repoint at the dev database —
        // the migration target under test — same as other DB tests.
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbconn = Database::connect();
    }

    protected function tearDown(): void
    {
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

    public function testAllContractTablesExist(): void
    {
        $expected = [
            // research + provider intelligence (v1 §3)
            'markets', 'market_staff_assignments', 'research_schedules', 'research_runs',
            'research_evidence', 'market_scores', 'market_score_evidence', 'market_keywords',
            'keyword_observations', 'provider_profiles', 'market_businesses',
            'market_business_evidence', 'provider_markets', 'provider_credentials',
            // assets, hosts, commerce (v1 §4)
            'market_assets', 'host_claims', 'growth_catalog', 'growth_offers', 'growth_orders',
            'asset_leases', 'growth_payments', 'growth_subscriptions',
            // consumer leads (v1 §5)
            'consumer_leads', 'consumer_lead_events', 'lead_disputes',
            // seo system (v1 §6)
            'seo_targets', 'seo_connections', 'seo_page_versions', 'seo_keyword_targets',
            'seo_rank_observations', 'seo_daily_metrics', 'seo_audits',
            'seo_recommendations', 'seo_experiments',
            // durable execution (v1 §7)
            'growth_jobs', 'growth_api_budgets', 'growth_api_usage',
            'growth_cost_entries', 'growth_outbox',
            // amendments S1.1-S1.9 + flags glue
            'market_composite_scores', 'asset_performance_daily', 'asset_lifecycle_events',
            'monetization_recommendations', 'business_milestones', 'growth_operating_budgets',
            'growth_budget_events', 'growth_work_items', 'growth_funnel_events',
            'market_expansion_suggestions', 'growth_feature_flags',
        ];

        foreach ($expected as $table) {
            $this->assertTrue($this->dbconn->tableExists($table), "missing contract table: {$table}");
        }
    }

    public function testStripeEventsGrowthColumnsExist(): void
    {
        $fields = array_map('strtolower', $this->dbconn->getFieldNames('stripe_events'));
        foreach (['growth_order_id', 'growth_object_id', 'growth_processing_state', 'growth_attempts',
                  'growth_lock_token', 'growth_locked_until', 'growth_next_attempt_at',
                  'growth_processed_at', 'growth_error_code'] as $col) {
            $this->assertContains($col, $fields, "stripe_events missing {$col}");
        }
    }

    public function testStripeEventsLegacyDefault(): void
    {
        $row = $this->dbconn->query(
            "SELECT COLUMN_DEFAULT FROM information_schema.columns
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stripe_events' AND COLUMN_NAME = 'growth_processing_state'"
        )->getRowArray();
        $d = (string)($row['COLUMN_DEFAULT'] ?? ''); $this->assertSame('legacy', str_replace(chr(39), '', $d));
    }

    public function testKindDiscriminatorColumnsExist(): void
    {
        foreach (['seo_recommendations', 'seo_experiments'] as $table) {
            $fields = array_map('strtolower', $this->dbconn->getFieldNames($table));
            $this->assertContains('kind', $fields, "{$table} missing kind discriminator");
        }
    }

    public function testFlagsSeededOff(): void
    {
        $rows = $this->dbconn->table('growth_feature_flags')->get()->getResultArray();
        $this->assertNotEmpty($rows, 'no feature flags seeded');
        foreach ($rows as $row) {
            $this->assertSame('0', (string) $row['enabled'], "flag {$row['flag_key']} must seed OFF");
        }
        $keys = array_column($rows, 'flag_key');
        foreach (['growth.research', 'growth.commerce', 'growth.leasing', 'growth.seo'] as $required) {
            $this->assertContains($required, $keys);
        }
    }

    public function testForeignKeyEnforcementOnGrowthTables(): void
    {
        // A market_scores row referencing a nonexistent market must be rejected.
        // DBDebug on → query() throws; DBDebug off → query() returns false.
        $rejected = false;
        try {
            $result = $this->dbconn->query(
                "INSERT INTO market_scores (market_id, algorithm_version, lower_score, upper_score, evidence_coverage, rationale, created_at)
                 VALUES (99999999, 'probe', 0, 100, 0.5, '{}', UTC_TIMESTAMP())"
            );
            $rejected = ($result === false);
        } catch (\Throwable $e) {
            $rejected = true;
        }
        // Belt-and-braces: confirm no row actually landed.
        $count = $this->dbconn->table('market_scores')->where('algorithm_version', 'probe')->countAllResults();
        $this->assertTrue($rejected, 'FK constraint on market_scores.market_id not enforced');
        $this->assertSame(0, $count, 'orphaned probe row inserted despite FK');
    }

    public function testHostClaimsShape(): void
    {
        $fields = array_map('strtolower', $this->dbconn->getFieldNames('host_claims'));
        foreach (['host_label', 'claim_type', 'user_id', 'market_asset_id', 'created_at'] as $col) {
            $this->assertContains($col, $fields);
        }
        // PK is the host label itself.
        $keys = $this->dbconn->getIndexData('host_claims');
        $pkFound = false;
        foreach ($keys as $index) {
            if (($index->type ?? '') === 'PRIMARY' && in_array('host_label', (array) ($index->fields ?? []), true)) {
                $pkFound = true;
            }
        }
        $this->assertTrue($pkFound, 'host_claims primary key must be host_label');
    }

    public function testGrowthJobsAndOutboxShape(): void
    {
        $jobFields = array_map('strtolower', $this->dbconn->getFieldNames('growth_jobs'));
        foreach (['idempotency_key', 'job_type', 'payload', 'status', 'attempts', 'lock_token', 'locked_until'] as $col) {
            $this->assertContains($col, $jobFields, "growth_jobs missing {$col}");
        }
        $outboxFields = array_map('strtolower', $this->dbconn->getFieldNames('growth_outbox'));
        foreach (['event_key', 'event_type', 'aggregate_type', 'aggregate_id', 'payload', 'status', 'next_attempt_at'] as $col) {
            $this->assertContains($col, $outboxFields, "growth_outbox missing {$col}");
        }
    }
}
