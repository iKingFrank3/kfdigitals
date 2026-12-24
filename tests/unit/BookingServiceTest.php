<?php

namespace Tests\Unit;

use App\Services\BookingService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * BookingService — the slot picker behind the site modal.
 *
 * Covers service parsing (legacy strings + {name,minutes}), slot
 * generation (days/hours/step, busy overlap, lead time), and book()
 * (validation, insert, double-book 409, cancelled frees the slot).
 *
 * Repoints the 'tests' group at the dev MySQL config — same harness as
 * StaffDraftLifecycleTest — and cleans up its fixture rows in tearDown.
 */
class BookingServiceTest extends CIUnitTestCase
{
    /** @var array<string,int[]> rows created by fixtures, deleted in tearDown */
    private array $ids = ['users' => [], 'booking_requests' => [], 'booking_settings' => []];

    private $dbx;
    private array $testsCfg = [];

    protected function setUp(): void
    {
        parent::setUp();
        $cfg = config('Database');
        $this->testsCfg = $cfg->tests;
        $cfg->tests = $cfg->default;
        $this->flushDbCache();
        $this->dbx = \Config\Database::connect();
    }

    protected function tearDown(): void
    {
        foreach ($this->ids['booking_requests'] as $id) {
            $this->dbx->table('booking_requests')->where('id', $id)->delete();
        }
        foreach ($this->ids['booking_settings'] as $id) {
            $this->dbx->table('booking_settings')->where('id', $id)->delete();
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

    private function owner(): int
    {
        $this->dbx->table('users')->insert([
            'username'      => 'bk-test-' . uniqid(),
            'email'         => 'bk-' . uniqid() . '@test.local',
            'password_hash' => password_hash('x', PASSWORD_DEFAULT),
            'role'          => 'customer',
            'is_active'     => 1,
        ]);
        $id = (int) $this->dbx->insertID();
        $this->ids['users'][] = $id;
        return $id;
    }

    /** booking_settings row — open all week, 09:00–17:00, 30-min grid. */
    private function settingsFor(int $uid, array $over = []): void
    {
        $this->dbx->table('booking_settings')->insert(array_merge([
            'user_id'             => $uid,
            'form_title'          => 'Book',
            'is_enabled'          => 1,
            'services_json'       => json_encode([
                ['name' => 'Cut',   'minutes' => 45],
                ['name' => 'Color', 'minutes' => 120],
            ]),
            'available_days_json' => json_encode(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']),
            'available_hours_json'=> json_encode(['from' => '09:00', 'to' => '17:00']),
            'timezone'            => 'America/Chicago',
            'slot_step_min'       => 30,
            'lead_time_min'       => 0,
            'max_days_ahead'      => 60,
        ], $over));
        $this->ids['booking_settings'][] = (int) $this->dbx->insertID();
    }

    private function svc(): BookingService
    {
        return new BookingService($this->dbx);
    }

    /** Tomorrow — always inside max_days and (with all days open) bookable. */
    private function tomorrow(): string
    {
        return date('Y-m-d', strtotime('+1 day'));
    }

    // ---------------------------------------------------------- tests ------

    public function testServicesFromSettingsObjects()
    {
        $uid = $this->owner();
        $this->settingsFor($uid);
        $svcs = $this->svc()->services($uid);
        $this->assertCount(2, $svcs);
        $this->assertSame('Cut', $svcs[0]['name']);
        $this->assertSame(45, $svcs[0]['minutes']);
        $this->assertSame(120, $svcs[1]['minutes']);
    }

    public function testServicesLegacyStringsGetDefaultDuration()
    {
        $uid = $this->owner();
        $this->settingsFor($uid, ['services_json' => json_encode(['Braids', 'Silk Press'])]);
        $svcs = $this->svc()->services($uid);
        $this->assertSame([['name' => 'Braids', 'minutes' => 60], ['name' => 'Silk Press', 'minutes' => 60]], $svcs);
    }

    public function testServicesFallbackToSiteContent()
    {
        $uid = $this->owner(); // no settings row → content fallback
        $svcs = $this->svc()->services($uid, ['services' => ['items' => [
            ['title' => 'Facial'], ['title' => 'Massage'],
        ]]]);
        $this->assertSame([['name' => 'Facial', 'minutes' => 60], ['name' => 'Massage', 'minutes' => 60]], $svcs);
    }

    public function testSlotsProduceHalfHourGrid()
    {
        $uid = $this->owner();
        $this->settingsFor($uid);
        $slots = $this->svc()->slots($uid, $this->tomorrow(), 45);
        $this->assertNotEmpty($slots);
        $this->assertContains('09:00', $slots);
        // 45-min service on a 30-min grid: starts land on :00/:30 only and
        // must end by 17:00 → 16:00 is the last, 16:30 can't fit.
        $this->assertContains('16:00', $slots);
        $this->assertNotContains('16:15', $slots);
        $this->assertNotContains('16:30', $slots);
    }

    public function testSlotsEmptyWhenDayClosed()
    {
        $uid = $this->owner();
        $this->settingsFor($uid, ['available_days_json' => json_encode(['mon'])]);
        // Find the next Sunday — never open under a Monday-only schedule.
        $sunday = date('Y-m-d', strtotime('next Sunday'));
        $this->assertSame([], $this->svc()->slots($uid, $sunday, 60));
    }

    public function testBookHappyPath()
    {
        $uid = $this->owner();
        $this->settingsFor($uid);
        $date  = $this->tomorrow();
        $slots = $this->svc()->slots($uid, $date, 45);
        $this->assertNotEmpty($slots);

        $r = $this->svc()->book($uid, null, [
            'name' => 'Jamie Doe', 'phone' => '555-0100',
            'service' => 'Cut', 'date' => $date, 'time' => $slots[0],
        ]);
        $this->assertTrue($r['ok'], $r['message'] ?? '');

        $row = $this->dbx->table('booking_requests')->where('id', $r['booking_id'])->get()->getRowArray();
        $this->assertNotNull($row);
        $this->ids['booking_requests'][] = (int) $row['id'];
        $this->assertSame('pending', $row['status']);
        $this->assertSame(45, (int) $row['duration_min']);
        $this->assertNotNull($row['start_at']);
        $this->assertNotNull($row['end_at']);
        $this->assertNull($row['visitor_email']); // phone-only booking
    }

    public function testBookedSlotNoLongerOffered()
    {
        $uid = $this->owner();
        $this->settingsFor($uid);
        $date  = $this->tomorrow();
        $slots = $this->svc()->slots($uid, $date, 45);
        $first = $slots[0];

        $r = $this->svc()->book($uid, null, [
            'name' => 'Jamie', 'phone' => '1',
            'service' => 'Cut', 'date' => $date, 'time' => $first,
        ]);
        $this->assertTrue($r['ok']);
        $this->ids['booking_requests'][] = (int) $r['booking_id'];

        // 45-min booking from $first blocks $first and the next half-step.
        $after = $this->svc()->slots($uid, $date, 45);
        $this->assertNotContains($first, $after);
    }

    public function testDoubleBookRejected()
    {
        $uid = $this->owner();
        $this->settingsFor($uid);
        $date  = $this->tomorrow();
        $slots = $this->svc()->slots($uid, $date, 45);
        $time  = $slots[0];

        $r1 = $this->svc()->book($uid, null, [
            'name' => 'Jamie', 'phone' => '1',
            'service' => 'Cut', 'date' => $date, 'time' => $time,
        ]);
        $this->assertTrue($r1['ok']);
        $this->ids['booking_requests'][] = (int) $r1['booking_id'];

        $r2 = $this->svc()->book($uid, null, [
            'name' => 'Alex', 'phone' => '2',
            'service' => 'Cut', 'date' => $date, 'time' => $time,
        ]);
        $this->assertFalse($r2['ok']);
        $this->assertSame(409, $r2['code']);
    }

    public function testCancelledFreesSlot()
    {
        $uid = $this->owner();
        $this->settingsFor($uid);
        $date  = $this->tomorrow();
        $slots = $this->svc()->slots($uid, $date, 45);
        $time  = $slots[0];

        $r1 = $this->svc()->book($uid, null, [
            'name' => 'Jamie', 'phone' => '1',
            'service' => 'Cut', 'date' => $date, 'time' => $time,
        ]);
        $this->assertTrue($r1['ok']);
        $this->ids['booking_requests'][] = (int) $r1['booking_id'];
        $this->dbx->table('booking_requests')->where('id', $r1['booking_id'])->update(['status' => 'cancelled']);

        $r2 = $this->svc()->book($uid, null, [
            'name' => 'Alex', 'phone' => '2',
            'service' => 'Cut', 'date' => $date, 'time' => $time,
        ]);
        $this->assertTrue($r2['ok'], $r2['message'] ?? '');
        $this->ids['booking_requests'][] = (int) $r2['booking_id'];
    }

    public function testBookValidation()
    {
        $uid = $this->owner();
        $this->settingsFor($uid);
        $date = $this->tomorrow();

        $r = $this->svc()->book($uid, null, ['name' => '', 'phone' => '1', 'date' => $date, 'time' => '10:00']);
        $this->assertSame(422, $r['code']);

        $r = $this->svc()->book($uid, null, ['name' => 'X', 'phone' => '', 'date' => $date, 'time' => '10:00']);
        $this->assertSame(422, $r['code']);

        $r = $this->svc()->book($uid, null, [
            'name' => 'X', 'phone' => '1', 'email' => 'not-an-email',
            'date' => $date, 'time' => '10:00',
        ]);
        $this->assertSame(422, $r['code']);

        $r = $this->svc()->book($uid, null, [
            'name' => 'X', 'phone' => '1', 'service' => 'Not A Service',
            'date' => $date, 'time' => '10:00',
        ]);
        $this->assertSame(422, $r['code']);
    }

    public function testBookBlockedWhenDisabled()
    {
        $uid = $this->owner();
        $this->settingsFor($uid, ['is_enabled' => 0]);
        $r = $this->svc()->book($uid, null, [
            'name' => 'X', 'phone' => '1', 'date' => $this->tomorrow(), 'time' => '10:00',
        ]);
        $this->assertFalse($r['ok']);
        $this->assertSame(403, $r['code']);
    }

    public function testRescheduleExcludeAllowsSameSlot()
    {
        $uid = $this->owner();
        $this->settingsFor($uid);
        $date  = $this->tomorrow();
        $slots = $this->svc()->slots($uid, $date, 45);
        $time  = $slots[0];

        $r1 = $this->svc()->book($uid, null, [
            'name' => 'Jamie', 'phone' => '1',
            'service' => 'Cut', 'date' => $date, 'time' => $time,
        ]);
        $this->assertTrue($r1['ok']);
        $this->ids['booking_requests'][] = (int) $r1['booking_id'];

        // Excluding the booking itself, its own slot is open again —
        // what the dashboard reschedule picker relies on.
        $withExclude = $this->svc()->slots($uid, $date, 45, (int) $r1['booking_id']);
        $this->assertContains($time, $withExclude);
    }
}
