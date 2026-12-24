<?php

namespace Tests\Unit;

use App\Services\UnsubscribeToken;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * M1 gate-fix tests — webhook dedupe, unsubscribe signing, draft
 * claim atomicity, nudge candidates covering checkout stage.
 * Runs against the dev MySQL DB (same as PricingServiceTest).
 */
class FunnelSafetyTest extends CIUnitTestCase
{
    private $conn;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conn = \Config\Database::connect('default', false);
    }

    // ------------------------------------------------- unsubscribe token --

    public function testUnsubscribeTokenRoundTrips(): void
    {
        $t  = new UnsubscribeToken();
        $em = 'Lead@Example.com';

        $link = $t->link($em);
        parse_str((string) parse_url($link, PHP_URL_QUERY), $q);

        $this->assertSame('lead@example.com', $q['e'], 'email is normalized');
        $this->assertNotEmpty($q['s']);
        $this->assertTrue($t->verify($q['e'], $q['s']));
        $this->assertTrue($t->verify('LEAD@EXAMPLE.COM', $q['s']), 'verify normalizes too');
    }

    public function testUnsubscribeTokenRejectsTampering(): void
    {
        $t = new UnsubscribeToken();
        $q = [];
        parse_str((string) parse_url($t->link('a@b.com'), PHP_URL_QUERY), $q);

        $this->assertFalse($t->verify('other@b.com', $q['s']), 'same sig must not verify another email');
        $this->assertFalse($t->verify('a@b.com', 'deadbeef'));
        $this->assertFalse($t->verify('', ''));
    }

    // ------------------------------------------------- stripe dedupe ------

    public function testStripeEventDedupeIsAtomic(): void
    {
        $eid = 'evt_test_' . bin2hex(random_bytes(6));
        $ins = fn () => $this->conn->table('stripe_events')->insert([
            'event_id' => $eid, 'type' => 'checkout.session.completed',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->assertTrue($ins(), 'first claim succeeds');
        $this->expectException(\Throwable::class);
        try {
            $ins();
        } finally {
            $this->conn->table('stripe_events')->where('event_id', $eid)->delete();
        }
    }

    // ------------------------------------------------- draft claim --------

    public function testDraftPaidClaimIsAtomic(): void
    {
        // Only one of two competing UPDATEs can transition a draft to paid.
        $tplId = (int) ($this->conn->table('templates')->select('id')->limit(1)->get()->getRow('id') ?? 0);
        $this->assertGreaterThan(0, $tplId, 'need a template fixture');

        $this->conn->table('site_drafts')->insert([
            'code' => 'claimtest' . substr(bin2hex(random_bytes(4)), 0, 5),
            'template_id' => $tplId, 'content' => '{}', 'step' => 1,
            'status' => 'checkout', 'expires_at' => date('Y-m-d H:i:s', strtotime('+1 day')),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->conn->insertID();

        $claim = fn () => $this->conn->table('site_drafts')
            ->where('id', $id)->whereNotIn('status', ['paid', 'expired', 'abandoned'])
            ->set('status', 'paid')->update();

        $this->assertTrue($claim());
        $this->assertSame(1, $this->conn->affectedRows(), 'first claim wins');
        $this->assertTrue($claim(), 'second UPDATE still runs…');
        $this->assertSame(0, $this->conn->affectedRows(), '…but claims nothing');

        $this->conn->table('site_drafts')->where('id', $id)->delete();
    }

    // ------------------------------------------------- nudge candidates ---

    public function testNudgeCandidatesIncludeCheckoutStage(): void
    {
        $drafts = new \App\Models\DraftModel($this->conn);
        $tplId  = (int) ($this->conn->table('templates')->select('id')->limit(1)->get()->getRow('id') ?? 0);
        $this->assertGreaterThan(0, $tplId);

        $now = date('Y-m-d H:i:s');
        $old = date('Y-m-d H:i:s', strtotime('-2 hours'));
        $this->conn->table('site_drafts')->insert([
            'code' => 'nudgectest' . substr(bin2hex(random_bytes(4)), 0, 4),
            'template_id' => $tplId, 'content' => '{}', 'step' => 7,
            'status' => 'checkout', 'email' => 'nudge@test.dev',
            'expires_at' => date('Y-m-d H:i:s', strtotime('+1 day')),
            'created_at' => $now, 'updated_at' => $old,
        ]);
        $id = (int) $this->conn->insertID();

        // Our draft's updated_at is -2h → query the [-3h, -1h] window.
        $cands = $drafts->nudgeCandidates(
            date('Y-m-d H:i:s', strtotime('-3 hours')),
            date('Y-m-d H:i:s', strtotime('-1 hour'))
        );
        $this->assertContains((string) $id, array_map('strval', array_column($cands, 'id')),
            'a checkout-stage draft must be nudgeable');

        $this->conn->table('site_drafts')->where('id', $id)->delete();
    }

    // ------------------------------------------------- lead opt-out -------

    public function testLeadsUnsubscribedColumnExists(): void
    {
        $fields = array_column($this->conn->getFieldData('leads'), 'name');
        $this->assertContains('unsubscribed_at', $fields);
        $this->assertContains('marketing_consent', $fields);
    }
}
