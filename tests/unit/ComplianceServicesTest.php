<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Compliance module service contracts — the evidence-chain invariants
 * the whole module rests on:
 *
 *   - publish() is append-only: duplicate versions rejected, bodies hashed
 *   - pendingAcceptances compares against the latest MATERIAL version,
 *     not the latest version (typo publishes must not re-gate anyone)
 *   - recordAcceptances dedupes per subject+version (retries, double-clicks)
 *   - linkToUser carries pre-account evidence onto the provisioned account
 *   - recordUploadRights writes exactly one event per subject
 *   - Suppressions normalize values, dedupe, and filter recipient lists
 *
 * Runs against the dev MySQL config (same harness as StaffDraftLifecycleTest)
 * because the compliance schema is migration-managed — SQLite :memory:
 * would need the full migration chain replayed.
 */
class ComplianceServicesTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $cleanup = [];

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx = \Config\Database::connect();

        if (! $this->dbx->tableExists('legal_documents')) {
            $this->markTestSkipped('compliance tables not migrated in dev DB');
        }
    }

    protected function tearDown(): void
    {
        // Remove every row the fixture created, newest tables first.
        foreach ($this->cleanup as [$table, $key, $value]) {
            try {
                $this->dbx->table($table)->where($key, $value)->delete();
            } catch (\Throwable) {
            }
        }
        $cfg = config('Database');
        $cfg->tests = $this->testsCfg;
        $this->flushDbCache();
        parent::tearDown();
    }

    private function flushDbCache(): void
    {
        $ref = new \ReflectionProperty(\Config\Database::class, 'instances');
        $ref->setAccessible(true);
        $ref->setValue(null, []);
    }

    /** Scratch document — isolated from the seeded slugs. */
    private function makeDoc(string $slug): int
    {
        $this->dbx->table('legal_documents')->where('slug', $slug)->delete();
        $this->dbx->table('legal_documents')->insert([
            'slug' => $slug, 'title' => 'Test Doc', 'product' => 'kfdigitals',
            'path' => '/test-' . $slug, 'is_active' => 1, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->dbx->insertID();
        $this->cleanup[] = ['legal_documents', 'id', $id];
        return $id;
    }

    private function deleteVersionRows(int $docId): void
    {
        $this->dbx->table('legal_document_versions')->where('document_id', $docId)->delete();
    }

    // ---------------------------------------------------------- publish --

    public function testPublishIsAppendOnlyAndHashes(): void
    {
        $slug = 'test-publish-' . mt_rand(1000, 9999);
        $docId = $this->makeDoc($slug);
        $docs = new \App\Compliance\Services\LegalDocuments($this->dbx);

        $v1 = $docs->publish($slug, '1.0', '<p>first body</p>', true);
        $this->assertGreaterThan(0, $v1);

        $row = $this->dbx->table('legal_document_versions')->where('id', $v1)->get()->getRowArray();
        $this->assertSame(hash('sha256', '<p>first body</p>'), $row['sha256']);
        $this->assertSame('1', (string) $row['is_material']);

        // Duplicate version string must be rejected — evidence chain integrity.
        $this->expectException(\InvalidArgumentException::class);
        try {
            $docs->publish($slug, '1.0', '<p>different body same version</p>', true);
        } finally {
            $this->deleteVersionRows($docId);
        }
    }

    public function testPublishRejectsEmptyBody(): void
    {
        $slug = 'test-empty-' . mt_rand(1000, 9999);
        $docId = $this->makeDoc($slug);
        $docs = new \App\Compliance\Services\LegalDocuments($this->dbx);
        $this->expectException(\InvalidArgumentException::class);
        try {
            $docs->publish($slug, '1.0', '   ');
        } finally {
            $this->deleteVersionRows($docId);
        }
    }

    public function testCurrentVersionIsLatestPublished(): void
    {
        $slug = 'test-current-' . mt_rand(1000, 9999);
        $docId = $this->makeDoc($slug);
        $docs = new \App\Compliance\Services\LegalDocuments($this->dbx);
        $docs->publish($slug, '1.0', '<p>v1</p>', true);
        usleep(1100000); // published_at second resolution — ensure ordering
        $docs->publish($slug, '1.1', '<p>v2</p>', false);

        $cur = $docs->currentVersion($slug);
        $this->assertSame('1.1', $cur['version']);
        $this->deleteVersionRows($docId);
    }

    // ----------------------------------------------- material re-gating --

    public function testNonMaterialPublishDoesNotReGate(): void
    {
        $slug = 'test-material-' . mt_rand(1000, 9999);
        $docId = $this->makeDoc($slug);
        $docs = new \App\Compliance\Services\LegalDocuments($this->dbx);
        $rec  = new \App\Compliance\Services\ConsentRecorder($this->dbx);
        $email = 'mat-' . mt_rand(10000, 99999) . '@example.com';

        // v1 material published and accepted.
        $docs->publish($slug, '1.0', '<p>v1</p>', true);
        $v1 = $docs->currentVersion($slug);
        $rec->recordAcceptances([$slug => $v1], ['lead_email' => $email], ['ip' => '1.2.3.4'], 'test text', 'checkout');
        $this->cleanup[] = ['user_legal_acceptances', 'lead_email', $email];

        // v1.1 NON-material typo publish — subject must NOT be pending.
        usleep(1100000);
        $docs->publish($slug, '1.1', '<p>v1 typo fix</p>', false);

        // Drive the check directly against the material-aware logic:
        // accepted v1 (material) → latest material is still v1 → not pending.
        $material = $this->dbx->table('legal_document_versions')
            ->where('document_id', $docId)->where('is_material', 1)
            ->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();
        $this->assertSame('1.0', $material['version']);
        $this->assertTrue($docs->hasAcceptedSince($docId, (int) $material['id'], null, $email));

        // v2 MATERIAL publish — now the acceptance is stale.
        usleep(1100000);
        $docs->publish($slug, '2.0', '<p>v2 new rights</p>', true);
        $material2 = $this->dbx->table('legal_document_versions')
            ->where('document_id', $docId)->where('is_material', 1)
            ->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();
        $this->assertSame('2.0', $material2['version']);
        $this->assertFalse($docs->hasAcceptedSince($docId, (int) $material2['id'], null, $email));

        // Accepting v2 clears the pending state.
        $v2 = $docs->currentVersion($slug);
        $rec->recordAcceptances([$slug => $v2], ['lead_email' => $email], ['ip' => '1.2.3.4'], 'test text', 'reaccept');
        $this->assertTrue($docs->hasAcceptedSince($docId, (int) $material2['id'], null, $email));

        $this->deleteVersionRows($docId);
    }

    // --------------------------------------------------------- recorder --

    public function testAcceptancesDedupePerSubjectVersion(): void
    {
        $slug = 'test-dedupe-' . mt_rand(1000, 9999);
        $docId = $this->makeDoc($slug);
        $docs = new \App\Compliance\Services\LegalDocuments($this->dbx);
        $rec  = new \App\Compliance\Services\ConsentRecorder($this->dbx);
        $email = 'dd-' . mt_rand(10000, 99999) . '@example.com';
        $this->cleanup[] = ['user_legal_acceptances', 'lead_email', $email];

        $docs->publish($slug, '1.0', '<p>v1</p>', true);
        $v1 = $docs->currentVersion($slug);

        // Double-submit — only one row may exist.
        $rec->recordAcceptances([$slug => $v1], ['lead_email' => $email], ['ip' => '1.1.1.1'], 'text', 'checkout');
        $rec->recordAcceptances([$slug => $v1], ['lead_email' => $email], ['ip' => '1.1.1.1'], 'text', 'checkout');

        $count = $this->dbx->table('user_legal_acceptances')
            ->where('lead_email', $email)->where('version_id', (int) $v1['id'])
            ->countAllResults();
        $this->assertSame(1, $count);
        $this->deleteVersionRows($docId);
    }

    public function testLinkToUserCarriesEvidence(): void
    {
        $slug = 'test-link-' . mt_rand(1000, 9999);
        $docId = $this->makeDoc($slug);
        $docs = new \App\Compliance\Services\LegalDocuments($this->dbx);
        $rec  = new \App\Compliance\Services\ConsentRecorder($this->dbx);
        $email = 'link-' . mt_rand(10000, 99999) . '@example.com';
        $userId = 999000 + mt_rand(0, 999); // synthetic — no users row needed, evidence is by id
        $this->cleanup[] = ['user_legal_acceptances', 'lead_email', $email];

        $docs->publish($slug, '1.0', '<p>v1</p>', true);
        $v1 = $docs->currentVersion($slug);
        $rec->recordAcceptances([$slug => $v1], ['lead_email' => $email], [], 'text', 'checkout');

        $rec->linkToUser($userId, $email);
        $row = $this->dbx->table('user_legal_acceptances')
            ->where('lead_email', $email)->get()->getRowArray();
        $this->assertSame($userId, (int) $row['user_id']);
        $this->deleteVersionRows($docId);
    }

    public function testUploadRightsRecordedOnce(): void
    {
        $rec = new \App\Compliance\Services\ConsentRecorder($this->dbx);
        $email = 'up-' . mt_rand(10000, 99999) . '@example.com';
        $this->cleanup[] = ['consent_events', 'subject_email', $email];

        $rec->recordUploadRights(['email' => $email], 'notice text', ['ip' => '1.1.1.1']);
        $rec->recordUploadRights(['email' => $email], 'notice text', ['ip' => '1.1.1.1']);
        $rec->recordUploadRights(['email' => $email], 'notice text', ['ip' => '1.1.1.1']);

        $count = $this->dbx->table('consent_events')
            ->where('subject_email', $email)->where('purpose', 'upload_rights')
            ->countAllResults();
        $this->assertSame(1, $count);
    }

    // ------------------------------------------------------ suppressions --

    public function testSuppressionNormalizeDedupeFilter(): void
    {
        if (! $this->dbx->tableExists('communication_suppressions')) {
            $this->markTestSkipped('suppressions table missing');
        }
        $sup = new \App\Compliance\Services\Suppressions($this->dbx);
        $raw = 'SUPP-' . mt_rand(10000, 99999) . '@Example.com';
        $norm = strtolower(trim($raw));
        $this->cleanup[] = ['communication_suppressions', 'value_sha256', hash('sha256', $norm)];

        $this->assertTrue($sup->add($raw, 'email', 'test', 'phpunit'));
        // Duplicate add — unique key must make it a no-op, not an error.
        $sup->add($raw, 'email', 'test', 'phpunit');
        $count = $this->dbx->table('communication_suppressions')
            ->where('value_sha256', hash('sha256', $norm))->where('channel', 'email')
            ->countAllResults();
        $this->assertSame(1, $count);

        $this->assertTrue($sup->isSuppressed(strtolower($raw), 'email'));
        $this->assertTrue($sup->isSuppressed(strtoupper($raw), 'email')); // case-insensitive
        $this->assertFalse($sup->isSuppressed('other-' . $norm, 'email'));

        $rows = [
            ['email' => $norm, 'id' => 1],
            ['email' => 'fine-' . mt_rand(1000, 9999) . '@example.com', 'id' => 2],
        ];
        $kept = $sup->filter($rows, 'email', 'email');
        $this->assertCount(1, $kept);
        $this->assertSame(2, (int) array_values($kept)[0]['id']);
    }
}
