<?php

namespace Tests\Unit;

use App\Services\Growth\ExportService;
use App\Services\Growth\GrowthCatalog;
use App\Services\Growth\GrowthOrderService;
use App\Services\Growth\StaticExportService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * P8.7 (T2) — static website export.
 *
 * Contract gates proven here:
 *  - Export rights attach to fulfilled website_package/site_copy orders —
 *    leases NEVER confer them; rights are independent of hosting.
 *  - A queued export builds a portable ZIP: per-page HTML, bundled CSS,
 *    robots.txt, sitemap.xml, README + compat report; no /api/ or
 *    KF-internal references in the exported markup.
 *  - Downloads are owner-only, status-gated and time-limited.
 *  - Audit rows record queue/build/download.
 */
class GrowthExportsTest extends CIUnitTestCase
{
    private $dbx;
    private array $testsCfg = [];
    private array $userIds = [];
    private array $siteIds = [];
    private array $draftIds = [];
    private array $offerIds = [];
    private array $orderIds = [];
    private array $exportIds = [];
    private array $jobIds = [];
    private array $acceptanceIds = [];
    private array $taskIds = [];
    private string $runKey;
    private int $staffUserId = 0;
    private int $legalVersionId = 0;
    private bool $createdPrivacyDoc = false;
    private ?int $privacyDocId = null;

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx    = Database::connect();
        $this->runKey = 'xpt-' . bin2hex(random_bytes(4));
        $this->staffUserId = $this->makeUser('staff');
        $this->ensurePrivacyDoc();
    }

    protected function tearDown(): void
    {
        foreach ($this->exportIds as $id) {
            $row = $this->dbx->table('website_exports')->where('id', $id)->get()->getRowArray();
            if ($row && ! empty($row['storage_path']) && is_file($row['storage_path'])) {
                unlink($row['storage_path']);
            }
            $this->dbx->table('website_exports')->where('id', $id)->delete();
        }
        $this->dbx->table('staff_audit')->where('target_type', 'website_export')
            ->whereIn('target_id', $this->exportIds ?: [0])->delete();
        foreach ($this->jobIds as $id) {
            $this->dbx->table('growth_jobs')->where('id', $id)->delete();
        }
        foreach ($this->taskIds as $id) {
            $this->dbx->table('domain_fulfillment_tasks')->where('id', $id)->delete();
        }
        foreach ($this->orderIds as $id) {
            $this->dbx->table('growth_domains')->where('order_id', $id)->delete();
            $this->dbx->table('hosting_entitlements')->where('order_id', $id)->delete();
            $this->dbx->table('stripe_events')->where('growth_order_id', $id)->delete();
            $this->dbx->table('growth_payments')->where('order_id', $id)->delete();
            $this->dbx->table('growth_orders')->where('id', $id)->delete();
        }
        foreach ($this->siteIds as $id) {
            $this->dbx->table('user_templates')->where('id', $id)->delete();
        }
        foreach ($this->offerIds as $id) {
            $this->dbx->table('growth_offers')->where('id', $id)->delete();
        }
        foreach ($this->draftIds as $id) {
            $this->dbx->table('site_drafts')->where('id', $id)->delete();
        }
        foreach ($this->acceptanceIds as $id) {
            $this->dbx->table('user_legal_acceptances')->where('id', $id)->delete();
        }
        if ($this->createdPrivacyDoc && $this->privacyDocId !== null) {
            $this->dbx->table('legal_document_versions')->where('document_id', $this->privacyDocId)->delete();
            $this->dbx->table('legal_documents')->where('id', $this->privacyDocId)->delete();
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

    private function ensurePrivacyDoc(): void
    {
        $doc = $this->dbx->table('legal_documents')->where('slug', 'privacy')->where('is_active', 1)->get()->getRowArray();
        if (! $doc) {
            $this->dbx->table('legal_documents')->insert([
                'slug' => 'privacy', 'title' => 'Privacy Policy', 'product' => 'kfdigitals',
                'path' => '/privacy', 'is_active' => 1, 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $this->privacyDocId = (int) $this->dbx->insertID();
            $this->createdPrivacyDoc = true;
            $this->dbx->table('legal_document_versions')->insert([
                'document_id' => $this->privacyDocId, 'version' => '1.0',
                'body_html' => '<p>test privacy</p>', 'sha256' => hash('sha256', 'test privacy'),
                'is_material' => 0, 'published_at' => gmdate('Y-m-d H:i:s'), 'published_by' => $this->staffUserId,
            ]);
            $this->legalVersionId = (int) $this->dbx->insertID();
            return;
        }
        $ver = $this->dbx->table('legal_document_versions')->where('document_id', $doc['id'])->orderBy('id', 'DESC')->get()->getRowArray();
        $this->legalVersionId = (int) $ver['id'];
    }

    private function makeUser(string $suffix): int
    {
        $name = $this->runKey . '-' . $suffix;
        $this->dbx->table('users')->insert(['username' => $name, 'email' => $name . '@fixture.local']);
        $id = (int) $this->dbx->insertID();
        $this->userIds[] = $id;
        return $id;
    }

    /** Paid website_package through the real pipeline → mints the site. */
    private function buySite(int $buyerId, string $tag): array
    {
        $tpl = $this->dbx->table('templates')->where('slug', 'comfort-pro-full')->get()->getRowArray()
            ?: $this->dbx->table('templates')->where('template_type', 'full-site')->get()->getRowArray();
        $this->assertNotNull($tpl, 'a full-site template fixture must exist');

        $code = 'x' . bin2hex(random_bytes(7));
        $this->dbx->table('site_drafts')->insert([
            'code'        => $code,
            'template_id' => (int) $tpl['id'],
            'content'     => json_encode(['brand' => [
                'name' => 'ExpCo ' . $tag, 'tagline' => 'Fixtures ' . $tag,
                'phone' => '555-0100', 'city' => 'Testville',
            ], 'services' => ['items' => [['title' => 'Repair'], ['title' => 'Install']]]]),
            'email'       => 'buyer-' . $tag . '@fixture.local',
            'web_address' => 'expco-' . $tag . '.test.com',
            'address_kind' => 'domain',
        ]);
        $draftId = (int) $this->dbx->insertID();
        $this->draftIds[] = $draftId;

        $issued = (new GrowthCatalog($this->dbx))->issueOffer([
            'purpose'          => 'website_package',
            'draft_id'         => $draftId,
            'buyer_user_id'    => $buyerId,
            'amount_cents'     => 99900,
            'legal_version_id' => $this->legalVersionId,
            'approved_by'      => $this->staffUserId,
        ], ['label' => 'Site ' . $tag, 'buyer_email' => 'buyer-' . $tag . '@fixture.local']);
        $offer = $this->dbx->table('growth_offers')->where('id', $issued['offer_id'])->get()->getRowArray();
        $this->offerIds[] = (int) $offer['id'];

        $order = $this->payOffer($offer, $buyerId);
        $this->assertSame('fulfilled', $order['status'], 'order: ' . json_encode($order));
        $this->siteIds[] = (int) $order['fulfilled_site_id'];
        return $this->dbx->table('user_templates')->where('id', $order['fulfilled_site_id'])->get()->getRowArray();
    }

    private function payOffer(array $offer, int $buyerId): array
    {
        $this->dbx->table('user_legal_acceptances')->insert([
            'user_id'      => $buyerId,
            'version_id'   => $this->legalVersionId,
            'touchpoint'   => 'growth_offer_accept',
            'method'       => 'checkbox',
            'consent_text' => 'test acceptance',
            'accepted_at'  => date('Y-m-d H:i:s'),
        ]);
        $this->acceptanceIds[] = (int) $this->dbx->insertID();

        $orders = new GrowthOrderService($this->dbx);
        $order  = $orders->createOrder($offer, $this->acceptanceIds[count($this->acceptanceIds) - 1], $buyerId);
        $this->orderIds[] = (int) $order['id'];

        $sessionId = 'cs_xpt_' . $this->runKey . '_' . $order['id'];
        $this->dbx->table('growth_orders')->where('id', $order['id'])
            ->update(['stripe_checkout_session_id' => $sessionId]);

        $event = json_decode(json_encode([
            'id'   => 'evt_xpt_' . bin2hex(random_bytes(4)),
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id'             => $sessionId,
                'payment_status' => 'paid',
                'amount_total'   => (int) $order['expected_amount_cents'],
                'currency'       => 'usd',
                'payment_intent' => 'pi_xpt_' . bin2hex(random_bytes(3)),
                'customer'       => 'cus_test',
            ]],
        ]));
        $this->assertSame('done', $orders->process($event));
        return $this->dbx->table('growth_orders')->where('id', $order['id'])->get()->getRowArray();
    }

    // ------------------------------------------------------------ tests --

    public function testPaidWebsitePackageGrantsExportEligibility(): void
    {
        $buyer = $this->makeUser('buyer');
        $site  = $this->buySite($buyer, 'a');
        $this->assertNotEmpty($site);

        $svc = new ExportService($this->dbx);
        $src = $svc->canExport($buyer, (int) $site['id']);
        $this->assertNotNull($src, 'fulfilled purchase must confer export rights');
        $this->assertSame('website_package', $src['purpose']);

        // Another user has no rights to this site.
        $this->assertNull($svc->canExport($this->makeUser('other'), (int) $site['id']));
    }

    public function testNonPurchaseOrdersNeverConferExport(): void
    {
        $buyer = $this->makeUser('renter');
        // A site the user owns through any non-purchase path gets no rights —
        // insert the site + a fulfilled LEASE order that references it.
        $tpl = $this->dbx->table('templates')->where('template_type', 'full-site')->get()->getRowArray();
        $this->dbx->table('user_templates')->insert([
            'user_id' => $buyer, 'template_id' => (int) $tpl['id'],
            'slug' => $this->runKey . '-rented', 'content' => '{}',
            'status' => 'published', 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $siteId = (int) $this->dbx->insertID();
        $this->siteIds[] = $siteId;

        $issued = (new GrowthCatalog($this->dbx))->issueOffer([
            'purpose' => 'asset_lease', 'buyer_user_id' => $buyer,
            'amount_cents' => 30000, 'legal_version_id' => $this->legalVersionId,
            'approved_by' => $this->staffUserId,
        ], ['label' => 'Lease']);
        $offerId = (int) $issued['offer_id'];
        $this->offerIds[] = $offerId;
        // Simulate a fulfilled lease order pointing at the site.
        $this->dbx->table('user_legal_acceptances')->insert([
            'user_id' => $buyer, 'version_id' => $this->legalVersionId,
            'touchpoint' => 'growth_offer_accept', 'method' => 'checkbox',
            'consent_text' => 't', 'accepted_at' => date('Y-m-d H:i:s'),
        ]);
        $this->acceptanceIds[] = (int) $this->dbx->insertID();
        $offer = $this->dbx->table('growth_offers')->where('id', $offerId)->get()->getRowArray();
        $orders = new GrowthOrderService($this->dbx);
        $order  = $orders->createOrder($offer, $this->acceptanceIds[count($this->acceptanceIds) - 1], $buyer);
        $this->orderIds[] = (int) $order['id'];
        $this->dbx->table('growth_orders')->where('id', $order['id'])
            ->update(['status' => 'fulfilled', 'fulfilled_site_id' => $siteId]);

        $svc = new ExportService($this->dbx);
        $this->assertNull($svc->canExport($buyer, $siteId), 'leases NEVER confer export rights');
        $this->assertSame('not_eligible', $svc->requestExport($buyer, $siteId)['error']);
    }

    public function testQueuedExportBuildsPortableArchive(): void
    {
        $buyer = $this->makeUser('owner');
        $site  = $this->buySite($buyer, 'b');

        $svc = new ExportService($this->dbx);
        $r   = $svc->requestExport($buyer, (int) $site['id']);
        $this->assertArrayHasKey('id', $r, json_encode($r));
        $exportId = (int) $r['id'];
        $this->exportIds[] = $exportId;

        // A job row was enqueued for the worker.
        $job = $this->dbx->table('growth_jobs')->where('job_type', StaticExportService::JOB_TYPE)
            ->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNotNull($job, 'export.generate job must be enqueued');
        $this->jobIds[] = (int) $job['id'];
        $payload = json_decode($job['payload'], true);
        $this->assertSame($exportId, (int) $payload['export_id']);

        // Duplicate request while in-flight returns the same export.
        $this->assertSame($exportId, $svc->requestExport($buyer, (int) $site['id'])['id']);

        // Build via the job handler path.
        $r2 = (new StaticExportService($this->dbx))->build($exportId);
        $this->assertTrue($r2['ok'] ?? false, 'build: ' . json_encode($r2));

        $row = $this->dbx->table('website_exports')->where('id', $exportId)->get()->getRowArray();
        $this->assertSame('ready', $row['status']);
        $this->assertNotEmpty($row['sha256']);
        $this->assertNotEmpty($row['expires_at']);
        $this->assertFileExists($row['storage_path']);
        $this->assertSame(hash_file('sha256', $row['storage_path']), $row['sha256']);

        // ---- archive contents -------------------------------------------
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($row['storage_path']));
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $this->assertContains('index.html', $names);
        $this->assertContains('assets/site.css', $names);
        $this->assertContains('robots.txt', $names);
        $this->assertContains('sitemap.xml', $names);
        $this->assertContains('EXPORT-README.md', $names);
        $this->assertContains('compat-report.json', $names);
        // Parameterized service pages became real files.
        $this->assertContains('services-repair.html', $names);
        $this->assertContains('services-install.html', $names);

        $home = $zip->getFromName('index.html');
        // Portable: no absolute internal paths, no backend endpoints, no KF references.
        $this->assertStringNotContainsString('/api/', $home);
        $this->assertStringNotContainsString('kfdigitals.com', $home);
        $this->assertStringNotContainsString('href="/', $home);
        $this->assertStringNotContainsString('src="/', $home);
        $this->assertStringContainsString('assets/site.css', $home);

        $report = json_decode($zip->getFromName('compat-report.json'), true);
        $this->assertIsArray($report);
        $notPorted = array_column(array_filter($report['features'], fn ($f) => ! $f['ported']), 'feature');
        $this->assertContains('contact_forms', $notPorted);
        $this->assertContains('booking', $notPorted);
        $this->assertContains('chat', $notPorted);
        $zip->close();
    }

    public function testDownloadAuthorization(): void
    {
        $buyer = $this->makeUser('dl');
        $site  = $this->buySite($buyer, 'c');
        $svc   = new ExportService($this->dbx);
        $r     = $svc->requestExport($buyer, (int) $site['id']);
        $exportId = (int) $r['id'];
        $this->exportIds[] = $exportId;
        $this->dbx->table('growth_jobs')->where('job_type', StaticExportService::JOB_TYPE)
            ->where('payload LIKE', '%"export_id":' . $exportId . '%')->delete();

        // Not ready yet → refused.
        $this->assertSame('not_ready', $svc->authorizeDownload($buyer, $exportId)['error']);

        (new StaticExportService($this->dbx))->build($exportId);

        // Owner downloads; other users can't.
        $ok = $svc->authorizeDownload($buyer, $exportId);
        $this->assertArrayHasKey('path', $ok, json_encode($ok));
        $this->assertSame('not_found',
            $svc->authorizeDownload($this->makeUser('stranger'), $exportId)['error']);

        // Audit trail recorded.
        $audits = $this->dbx->table('staff_audit')->where('target_type', 'website_export')
            ->where('target_id', $exportId)->get()->getResultArray();
        $actions = array_column($audits, 'action');
        $this->assertContains('export_queued', $actions);
        $this->assertContains('export_built', $actions);
        $this->assertContains('export_downloaded', $actions);

        // Expired link → refused + converged.
        $this->dbx->table('website_exports')->where('id', $exportId)
            ->update(['expires_at' => gmdate('Y-m-d H:i:s', time() - 60)]);
        $this->assertSame('expired', $svc->authorizeDownload($buyer, $exportId)['error']);
        $this->assertSame('expired',
            $this->dbx->table('website_exports')->where('id', $exportId)->get()->getRowArray()['status']);
    }

    // ---------------------------------------------------------- P8.9 -----

    /** A site_copy order grants export rights but NOT the php package. */
    private function buyCopy(int $buyerId, string $tag): int
    {
        $tpl = $this->dbx->table('templates')->where('template_type', 'full-site')->get()->getRowArray();
        $this->dbx->table('user_templates')->insert([
            'user_id' => $buyerId, 'template_id' => (int) $tpl['id'],
            'slug' => $this->runKey . '-' . $tag, 'content' => '{}',
            'status' => 'published', 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $siteId = (int) $this->dbx->insertID();
        $this->siteIds[] = $siteId;

        $issued = (new GrowthCatalog($this->dbx))->issueOffer([
            'purpose' => 'site_copy', 'buyer_user_id' => $buyerId,
            'amount_cents' => 50000, 'legal_version_id' => $this->legalVersionId,
            'approved_by' => $this->staffUserId,
        ], ['label' => 'Copy ' . $tag]);
        $offerId = (int) $issued['offer_id'];
        $this->offerIds[] = $offerId;
        $this->dbx->table('user_legal_acceptances')->insert([
            'user_id' => $buyerId, 'version_id' => $this->legalVersionId,
            'touchpoint' => 'growth_offer_accept', 'method' => 'checkbox',
            'consent_text' => 't', 'accepted_at' => date('Y-m-d H:i:s'),
        ]);
        $this->acceptanceIds[] = (int) $this->dbx->insertID();
        $offer = $this->dbx->table('growth_offers')->where('id', $offerId)->get()->getRowArray();
        $order = (new GrowthOrderService($this->dbx))
            ->createOrder($offer, $this->acceptanceIds[count($this->acceptanceIds) - 1], $buyerId);
        $this->orderIds[] = (int) $order['id'];
        $this->dbx->table('growth_orders')->where('id', $order['id'])
            ->update(['status' => 'fulfilled', 'fulfilled_site_id' => $siteId]);
        return $siteId;
    }

    public function testPhpExportRequiresWebsitePackage(): void
    {
        $buyer  = $this->makeUser('copybuyer');
        $siteId = $this->buyCopy($buyer, 'copy');

        $svc = new ExportService($this->dbx);
        $this->assertNotNull($svc->canExport($buyer, $siteId), 'site_copy confers export rights');
        $this->assertSame(['static'], $svc->kindsFor($buyer, $siteId));
        $this->assertSame('kind_not_supported',
            $svc->requestExport($buyer, $siteId, 'php')['error']);

        // Static still works for the same source.
        $r = $svc->requestExport($buyer, $siteId, 'static');
        $this->assertArrayHasKey('id', $r, json_encode($r));
        $this->exportIds[] = (int) $r['id'];
        $job = $this->dbx->table('growth_jobs')->orderBy('id', 'DESC')->get()->getRowArray();
        if ($job) {
            $this->jobIds[] = (int) $job['id'];
        }
    }

    public function testPhpExportBuildsStandaloneDistribution(): void
    {
        $buyer = $this->makeUser('phpowner');
        $site  = $this->buySite($buyer, 'php');

        $svc = new ExportService($this->dbx);
        $this->assertSame(['static', 'php'], $svc->kindsFor($buyer, (int) $site['id']));

        $r = $svc->requestExport($buyer, (int) $site['id'], 'php');
        $this->assertArrayHasKey('id', $r, json_encode($r));
        $exportId = (int) $r['id'];
        $this->exportIds[] = $exportId;
        $job = $this->dbx->table('growth_jobs')->orderBy('id', 'DESC')->get()->getRowArray();
        if ($job) {
            $this->jobIds[] = (int) $job['id'];
        }

        // Build through the SAME entry point the worker uses — the
        // export.generate handler lands on StaticExportService::build and
        // must dispatch php rows to the dynamic builder.
        $r2 = (new StaticExportService($this->dbx))->build($exportId);
        $this->assertTrue($r2['ok'] ?? false, 'php build: ' . json_encode($r2));

        $row = $this->dbx->table('website_exports')->where('id', $exportId)->get()->getRowArray();
        $this->assertSame('ready', $row['status']);
        $this->assertSame('php', $row['kind']);
        $this->assertFileExists($row['storage_path']);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($row['storage_path']));
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        // Versioned skeleton + generated data + docs.
        foreach ([
            'public/index.php', 'public/contact.php', 'public/admin.php',
            'public/.htaccess', 'public/robots.txt', 'public/sitemap.xml',
            'public/assets/site.css',
            'config.example.php', 'install/schema.sql', 'install/seed.sql',
            'README.md', 'compat-report.json',
        ] as $want) {
            $this->assertContains($want, $names, "archive missing {$want}");
        }

        // Trust boundary: the shipped code is the versioned skeleton —
        // no framework, no KF internals, no credentials.
        $index = $zip->getFromName('public/index.php');
        $this->assertStringNotContainsString('CodeIgniter', $index);
        $this->assertStringNotContainsString('App\\', $index);
        $this->assertStringNotContainsString('kfdigitals', $index);
        $config = $zip->getFromName('config.example.php');
        $this->assertStringContainsString('YOUR_DATABASE_NAME', $config); // placeholders only
        $this->assertStringNotContainsString('kfd_dev', $config);

        // Seed is data, not code: quoted INSERT rows for each real page.
        $seed = $zip->getFromName('install/seed.sql');
        $this->assertStringContainsString('INSERT INTO site_pages', $seed);
        $this->assertStringContainsString("'index'", $seed);
        $this->assertStringContainsString("'services-repair'", $seed);
        // The contact form is wired to the bundled standalone handler —
        // db->escape renders the double-quotes as \" inside the SQL literal.
        $this->assertStringContainsString('action=\\"/contact.php\\"', $seed);
        // Pretty links kept — .htaccess resolves them.
        $this->assertStringContainsString('href=\\"/', $seed);
        $this->assertStringNotContainsString('kfdigitals.com', $seed);
        $this->assertStringNotContainsString('/api/', $seed);

        $report = json_decode($zip->getFromName('compat-report.json'), true);
        $this->assertIsArray($report);
        $this->assertSame('php-site/v1', $report['template']);
        $ported = array_column(array_filter($report['features'], fn ($f) => $f['ported']), 'feature');
        $notPorted = array_column(array_filter($report['features'], fn ($f) => ! $f['ported']), 'feature');
        $this->assertContains('contact_forms', $ported);
        $this->assertContains('messages_inbox', $ported);
        $this->assertContains('booking', $notPorted);
        $this->assertContains('lead_inbox', $notPorted);
        $zip->close();
    }
}
