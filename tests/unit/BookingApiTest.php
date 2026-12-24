<?php

namespace Tests\Unit;

use App\Controllers\BookingApi;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;

/**
 * BookingApi — the public slot/book endpoints behind the site modal.
 *
 * Hosts resolve three ways in Routes.php; tests use the main-host branch
 * (HTTP_HOST=localhost → username taken from the request), which is the
 * path-mode form used by {user}.kfdigitals.com-less sites too.
 *
 * Contracts covered:
 *   - slots() 404s on an unknown site, 403s when the plan/toggle lacks
 *     booking, returns the open grid otherwise.
 *   - book() validates, inserts a pending booking_requests row, rejects
 *     a second booking on the same slot (409), and treats honeypot input
 *     as success-without-a-write.
 */
class BookingApiTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    /** @var array<string,int[]> rows created by fixtures, deleted in tearDown */
    private array $ids = ['users' => [], 'user_templates' => [], 'booking_settings' => [], 'booking_requests' => [], 'templates' => [], 'industries' => []];

    private $dbx;
    private array $testsCfg = [];
    private string $savedHost = '';

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx = \Config\Database::connect();
        $this->savedHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $_SERVER['HTTP_HOST'] = 'localhost'; // main-host branch → ?username=
    }

    protected function tearDown(): void
    {
        $_SERVER['HTTP_HOST'] = $this->savedHost;
        foreach ($this->ids['booking_requests'] as $id) {
            $this->dbx->table('booking_requests')->where('id', $id)->delete();
        }
        foreach ($this->ids['booking_settings'] as $id) {
            $this->dbx->table('booking_settings')->where('id', $id)->delete();
        }
        foreach ($this->ids['user_templates'] as $id) {
            $this->dbx->table('user_templates')->where('id', $id)->delete();
        }
        foreach ($this->ids['templates'] as $id) {
            $this->dbx->table('templates')->where('id', $id)->delete();
        }
        foreach ($this->ids['industries'] as $id) {
            $this->dbx->table('industries')->where('id', $id)->delete();
        }
        foreach ($this->ids['users'] as $id) {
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

    // ------------------------------------------------------ fixtures -------

    /** Customer user + published mainstreet site. $plan = new-model slug. */
    private function publishedSite(string $plan = 'business', string $tier = 'pro'): string
    {
        $username = 'bkapi-' . substr(uniqid(), -8);
        $this->dbx->table('users')->insert([
            'username'      => $username,
            'email'         => $username . '@test.local',
            'password_hash' => password_hash('x', PASSWORD_DEFAULT),
            'role'          => 'customer',
            'hosting_tier'  => $tier, // legacy: 'pro' = business
            'is_active'     => 1,
        ]);
        $uid = (int) $this->dbx->insertID();
        $this->ids['users'][] = $uid;

        $tpl = $this->dbx->table('templates')->where('is_active', 1)->where('slug', 'mainstreet')
            ->get()->getRowArray();
        if (! $tpl) {
            $ind = $this->dbx->table('industries')->limit(1)->get()->getRowArray();
            if (! $ind) {
                $this->dbx->table('industries')->insert(['name' => 'T', 'slug' => 't-' . uniqid()]);
                $ind = ['id' => (int) $this->dbx->insertID()];
                $this->ids['industries'][] = (int) $ind['id'];
            }
            $this->dbx->table('templates')->insert([
                'industry_id'   => (int) $ind['id'],
                'name'          => 'Mainstreet',
                'slug'          => 'mainstreet',
                'template_type' => 'landing-page',
                'base_content'  => '{}',
                'is_active'     => 1,
            ]);
            $tpl = ['id' => (int) $this->dbx->insertID()];
            $this->ids['templates'][] = (int) $tpl['id'];
        }

        $this->dbx->table('user_templates')->insert([
            'user_id'     => $uid,
            'template_id' => (int) $tpl['id'],
            'slug'        => 'home',
            'content'     => '{}',
            'status'      => 'published',
            'plan'        => $plan, // column defaults 'starter' — booking needs business+
        ]);
        $this->ids['user_templates'][] = (int) $this->dbx->insertID();
        return $username;
    }

    private function openSettings(string $username): void
    {
        $uid = (int) ($this->dbx->table('users')->select('id')->where('username', $username)
            ->get()->getRowArray()['id'] ?? 0);
        $this->dbx->table('booking_settings')->insert([
            'user_id'             => $uid,
            'form_title'          => 'Book',
            'is_enabled'          => 1,
            'services_json'       => json_encode([['name' => 'Cut', 'minutes' => 45]]),
            'available_days_json' => json_encode(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']),
            'available_hours_json'=> json_encode(['from' => '09:00', 'to' => '17:00']),
            'timezone'            => 'America/Chicago',
            'slot_step_min'       => 30,
            'lead_time_min'       => 0,
            'max_days_ahead'      => 60,
        ]);
        $this->ids['booking_settings'][] = (int) $this->dbx->insertID();
    }

    private function jsonBody($res): array
    {
        return json_decode(strip_tags((string) $res->getBody()), true) ?: [];
    }

    // --------------------------------------------------------- tests -------

    public function testSlotsReturnsOpenGrid()
    {
        $username = $this->publishedSite();
        $this->openSettings($username);
        $date = date('Y-m-d', strtotime('+1 day'));

        $this->request->setGlobal('get', [
            'username' => $username, 'service' => 'Cut', 'date' => $date,
        ]);
        $res  = $this->controller(BookingApi::class)->execute('slots');
        $body = $this->jsonBody($res);

        $this->assertTrue($body['success'] ?? false, 'slots failed: ' . (string) $res->getBody());
        $this->assertNotEmpty($body['slots']);
        $this->assertContains('09:00', $body['slots']);
        $this->assertSame([['name' => 'Cut', 'minutes' => 45]], $body['services']);
    }

    public function testSlots404OnUnknownSite()
    {
        $this->request->setGlobal('get', [
            'username' => 'no-such-user-' . uniqid(), 'date' => date('Y-m-d'),
        ]);
        $res = $this->controller(BookingApi::class)->execute('slots');
        $res->assertStatus(404);
    }

    public function testBookCreatesPendingRequest()
    {
        $username = $this->publishedSite();
        $this->openSettings($username);
        $date = date('Y-m-d', strtotime('+1 day'));

        $this->request->setGlobal('post', [
            'username' => $username, 'name' => 'Jamie Doe', 'phone' => '555-0100',
            'service' => 'Cut', 'date' => $date, 'time' => '09:00', 'kf_hp' => '',
        ]);
        $res  = $this->controller(BookingApi::class)->execute('book');
        $body = $this->jsonBody($res);
        $this->assertTrue($body['success'] ?? false, 'book failed: ' . (string) $res->getBody());

        $uid = (int) ($this->dbx->table('users')->select('id')->where('username', $username)
            ->get()->getRowArray()['id'] ?? 0);
        $row = $this->dbx->table('booking_requests')
            ->where('user_id', $uid)->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNotNull($row);
        $this->ids['booking_requests'][] = (int) $row['id'];
        $this->assertSame('pending', $row['status']);
        $this->assertSame(45, (int) $row['duration_min']);
    }

    public function testBookDoubleRejected()
    {
        $username = $this->publishedSite();
        $this->openSettings($username);
        $date = date('Y-m-d', strtotime('+1 day'));
        $post = [
            'username' => $username, 'name' => 'A', 'phone' => '1',
            'service' => 'Cut', 'date' => $date, 'time' => '09:00',
        ];

        $this->request->setGlobal('post', $post);
        $r1 = $this->controller(BookingApi::class)->execute('book');
        $this->assertTrue($this->jsonBody($r1)['success'] ?? false);

        $this->request->setGlobal('post', $post);
        $r2 = $this->controller(BookingApi::class)->execute('book');
        $r2->assertStatus(409);

        $uid = (int) ($this->dbx->table('users')->select('id')->where('username', $username)
            ->get()->getRowArray()['id'] ?? 0);
        foreach ($this->dbx->table('booking_requests')->where('user_id', $uid)->get()->getResultArray() as $row) {
            $this->ids['booking_requests'][] = (int) $row['id'];
        }
    }

    public function testHoneypotPretendsSuccessWithoutWrite()
    {
        $username = $this->publishedSite();
        $this->openSettings($username);
        $this->request->setGlobal('post', [
            'username' => $username, 'name' => 'Bot', 'phone' => '1',
            'service' => 'Cut', 'date' => date('Y-m-d', strtotime('+1 day')),
            'time' => '09:00', 'kf_hp' => 'spam',
        ]);
        $res  = $this->controller(BookingApi::class)->execute('book');
        $body = $this->jsonBody($res);
        $this->assertTrue($body['success'] ?? false);
        $this->assertArrayNotHasKey('booking_id', $body); // nothing was saved
    }

    public function testBookBlockedOnStarterTier()
    {
        $username = $this->publishedSite('starter', 'free'); // starter plan: no booking feature
        $this->openSettings($username);
        $this->request->setGlobal('post', [
            'username' => $username, 'name' => 'X', 'phone' => '1',
            'service' => 'Cut', 'date' => date('Y-m-d', strtotime('+1 day')), 'time' => '09:00',
        ]);
        $res = $this->controller(BookingApi::class)->execute('book');
        $res->assertStatus(403);
    }
}
