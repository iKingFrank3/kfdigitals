<?php

namespace App\Services;

use CodeIgniter\Database\ConnectionInterface;

/**
 * Booking slots for customer sites (StyleSeat replacement).
 *
 * services()  — the bookable menu: dashboard-configured [{name, minutes}]
 *               first, else the site's own services.items titles.
 * slots()     — open start-times for a date, from booking_settings
 *               days/hours/step/timezone minus pending|confirmed rows.
 * book()      — validates, re-checks the overlap inside a transaction
 *               (row lock on booking_settings serializes concurrent
 *               visitors), inserts, emails owner + visitor.
 */
class BookingService
{
    public const SLOT_STATUSES = ['pending', 'confirmed'];
    public const DEFAULT_TZ    = 'America/Chicago';
    public const DEFAULT_STEP  = 30;
    public const DEFAULT_LEAD  = 60;
    public const DEFAULT_DAYS  = 60;
    public const DEFAULT_MINS  = 60;

    public function __construct(private ?ConnectionInterface $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    // ------------------------------------------------------------ settings --

    /** Decoded booking_settings row for a user (defaults for everything). */
    public function settings(int $userId): array
    {
        $row = [];
        try {
            $row = $this->db->table('booking_settings')->where('user_id', $userId)->get()->getRowArray() ?: [];
        } catch (\Throwable) {
        }
        $tz = (string) ($row['timezone'] ?? self::DEFAULT_TZ);
        return [
            'services' => $this->parseServices($row['services_json'] ?? '[]'),
            'days'     => json_decode($row['available_days_json'] ?? '[]', true) ?: ['mon', 'tue', 'wed', 'thu', 'fri'],
            'hours'    => json_decode($row['available_hours_json'] ?? '{}', true) ?: ['from' => '09:00', 'to' => '17:00'],
            'timezone' => in_array($tz, timezone_identifiers_list(), true) ? $tz : self::DEFAULT_TZ,
            'step'     => max(5, min(240, (int) ($row['slot_step_min'] ?? self::DEFAULT_STEP) ?: self::DEFAULT_STEP)),
            'lead'     => max(0, (int) ($row['lead_time_min'] ?? self::DEFAULT_LEAD)),
            'max_days' => max(1, min(365, (int) ($row['max_days_ahead'] ?? self::DEFAULT_DAYS) ?: self::DEFAULT_DAYS)),
            'notify'   => (string) ($row['notify_email'] ?? ''),
            'enabled'  => (bool) ($row['is_enabled'] ?? true),
        ];
    }

    /**
     * Bookable services for a site. Dashboard services_json wins; otherwise
     * the site's own services.items titles at the default duration.
     * services_json accepts legacy plain strings or {name, minutes} rows.
     */
    public function services(int $userId, ?array $content = null): array
    {
        $settings = $this->settings($userId);
        if ($settings['services'] !== []) {
            return $settings['services'];
        }
        $out = [];
        foreach ((array) ($content['services']['items'] ?? []) as $it) {
            if (! is_array($it)) {
                continue;
            }
            $t = trim((string) ($it['title'] ?? ''));
            if ($t !== '') {
                $out[] = ['name' => $t, 'minutes' => self::DEFAULT_MINS];
            }
        }
        return $out;
    }

    /** services_json → [{name, minutes}]. Strings upgrade to 60 min. */
    public function parseServices(string $json): array
    {
        $raw = json_decode($json, true);
        if (! is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $s) {
            if (is_string($s) && trim($s) !== '') {
                $out[] = ['name' => trim($s), 'minutes' => self::DEFAULT_MINS];
            } elseif (is_array($s) && trim((string) ($s['name'] ?? '')) !== '') {
                $mins = (int) ($s['minutes'] ?? self::DEFAULT_MINS);
                $out[] = ['name' => trim((string) $s['name']), 'minutes' => max(15, min(480, $mins ?: self::DEFAULT_MINS))];
            }
        }
        return array_slice($out, 0, 40);
    }

    // --------------------------------------------------------------- slots --

    /**
     * Open start-times for a booking of $minutes on $date (Y-m-d).
     * Returns ['HH:MM', …] in the client's timezone.
     */
    public function slots(int $userId, string $date, int $minutes, ?int $excludeId = null): array
    {
        $settings = $this->settings($userId);
        if (! $settings['enabled'] || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return [];
        }
        $tz = new \DateTimeZone($settings['timezone']);
        try {
            $day = new \DateTimeImmutable($date . ' 00:00:00', $tz);
        } catch (\Throwable) {
            return [];
        }
        $dowMap = ['mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6, 'sun' => 7];
        if (! in_array((int) $day->format('N'), array_map(fn ($d) => $dowMap[$d] ?? 0, $settings['days']), true)) {
            return [];
        }

        $now    = new \DateTimeImmutable('now', $tz);
        $earliest = $now->modify('+' . $settings['lead'] . ' minutes');
        $latest = $now->setTime(0, 0)->modify('+' . $settings['max_days'] . ' days');
        if ($day > $latest) {
            return [];
        }

        [$openH, $openM]   = array_map('intval', explode(':', (string) ($settings['hours']['from'] ?? '09:00')) + [0, 0]);
        [$closeH, $closeM] = array_map('intval', explode(':', (string) ($settings['hours']['to'] ?? '17:00')) + [0, 0]);
        $open  = $day->setTime($openH, $openM);
        $close = $day->setTime($closeH, $closeM);
        if ($close <= $open) {
            return [];
        }

        $busy = $this->busy($userId, $open, $close, $excludeId);
        $step = $settings['step'];
        $out  = [];
        for ($t = $open; $t->modify('+' . $minutes . ' minutes') <= $close; $t = $t->modify('+' . $step . ' minutes')) {
            $end = $t->modify('+' . $minutes . ' minutes');
            if ($t < $earliest) {
                continue;
            }
            $blocked = false;
            foreach ($busy as [$bStart, $bEnd]) {
                if ($t < $bEnd && $end > $bStart) {
                    $blocked = true;
                    break;
                }
            }
            if (! $blocked) {
                $out[] = $t->format('H:i');
            }
        }
        return $out;
    }

    /**
     * Upcoming booked windows for a range — pending AND confirmed both
     * hold the slot (cancelled/rescheduled-free rows are skipped).
     * @return array<int, array{0:\DateTimeImmutable,1:\DateTimeImmutable}>
     */
    private function busy(int $userId, \DateTimeImmutable $from, \DateTimeImmutable $to, ?int $excludeId = null): array
    {
        $q = $this->db->table('booking_requests')
            ->select('start_at, end_at')
            ->where('user_id', $userId)
            ->where('start_at IS NOT NULL')
            ->where('start_at <', $to->format('Y-m-d H:i:s'))
            ->where('end_at >',   $from->format('Y-m-d H:i:s'))
            ->whereIn('status', self::SLOT_STATUSES);
        if ($excludeId !== null) {
            $q->where('id !=', $excludeId);
        }
        $rows = $q->get()->getResultArray();
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                new \DateTimeImmutable((string) $r['start_at'], new \DateTimeZone($this->settings($userId)['timezone'])),
                new \DateTimeImmutable((string) $r['end_at'],   new \DateTimeZone($this->settings($userId)['timezone'])),
            ];
        }
        return $out;
    }

    // ---------------------------------------------------------------- book --

    /**
     * Attempt a booking. Returns ['ok'=>bool,'code'=>int,'message'=>string,
     * 'booking_id'=>?int]. 409 when the slot was taken between listing and
     * submit — the lock on the client's settings row serializes attempts.
     */
    public function book(int $userId, ?int $siteId, array $in): array
    {
        $settings  = $this->settings($userId);
        if (! $settings['enabled']) {
            return ['ok' => false, 'code' => 403, 'message' => 'Booking is not enabled'];
        }

        $name  = mb_substr(trim((string) ($in['name'] ?? '')), 0, 255);
        $phone = mb_substr(trim((string) ($in['phone'] ?? '')), 0, 50);
        $email = mb_substr(trim((string) ($in['email'] ?? '')), 0, 255);
        $service = mb_substr(trim((string) ($in['service'] ?? '')), 0, 100);
        $date  = (string) ($in['date'] ?? '');
        $time  = (string) ($in['time'] ?? '');
        $notes = mb_substr(trim((string) ($in['notes'] ?? '')), 0, 2000);

        if ($name === '' || $phone === '') {
            return ['ok' => false, 'code' => 422, 'message' => 'Name and phone are required'];
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'code' => 422, 'message' => 'Invalid email address'];
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! preg_match('/^\d{2}:\d{2}$/', $time)) {
            return ['ok' => false, 'code' => 422, 'message' => 'Pick a date and time'];
        }

        // Resolve duration from the chosen service (unknown name → default).
        $services = $this->services($userId, $in['_content'] ?? null);
        $minutes  = self::DEFAULT_MINS;
        $matched  = false;
        foreach ($services as $s) {
            if (strcasecmp($s['name'], $service) === 0) {
                $minutes = $s['minutes'];
                $matched = true;
                break;
            }
        }
        if ($service !== '' && $services !== [] && ! $matched) {
            return ['ok' => false, 'code' => 422, 'message' => 'Unknown service'];
        }

        $tz    = new \DateTimeZone($settings['timezone']);
        $start = new \DateTimeImmutable($date . ' ' . $time . ':00', $tz);
        $end   = $start->modify('+' . $minutes . ' minutes');

        // Serialize concurrent bookings for this client: lock the settings
        // row (auto-created when missing) then re-check the slot.
        $this->db->transStart();
        $lockRow = $this->db->query(
            'SELECT id FROM booking_settings WHERE user_id = ? FOR UPDATE',
            [$userId]
        )->getRowArray();
        if (! $lockRow) {
            $this->db->table('booking_settings')->insert([
                'user_id' => $userId,
                'form_title' => 'Book an appointment',
            ]);
            $this->db->query(
                'SELECT id FROM booking_settings WHERE user_id = ? FOR UPDATE',
                [$userId]
            )->getRowArray();
        }

        $open = $this->slots($userId, $date, $minutes);
        if (! in_array($time, $open, true)) {
            $this->db->transComplete();
            return ['ok' => false, 'code' => 409, 'message' => 'That time was just taken — pick another'];
        }

        $this->db->table('booking_requests')->insert([
            'user_id'        => $userId,
            'site_id'        => $siteId,
            'visitor_name'   => $name,
            'visitor_email'  => $email !== '' ? $email : null,
            'visitor_phone'  => $phone,
            'service_type'   => $service !== '' ? $service : null,
            'preferred_date' => $date,
            'preferred_time' => $time,
            'start_at'       => $start->format('Y-m-d H:i:s'),
            'end_at'         => $end->format('Y-m-d H:i:s'),
            'duration_min'   => $minutes,
            'notes'          => $notes !== '' ? $notes : null,
            'status'         => 'pending',
            'lead_status'    => 'new',
        ]);
        $bookingId = (int) $this->db->insertID();
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['ok' => false, 'code' => 500, 'message' => 'Could not save booking'];
        }

        $this->notify($userId, $settings, [
            'id' => $bookingId, 'name' => $name, 'phone' => $phone, 'email' => $email,
            'service' => $service, 'date' => $date, 'time' => $time,
            'minutes' => $minutes, 'notes' => $notes,
        ]);
        return ['ok' => true, 'code' => 200, 'message' => 'Booking request received', 'booking_id' => $bookingId];
    }

    // --------------------------------------------------------------- email --

    /** Owner alert (notify_email → account email) + optional visitor confirm. */
    private function notify(int $userId, array $settings, array $b): void
    {
        try {
            $user = $this->db->table('users')->select('email, first_name')
                ->where('id', $userId)->get()->getRowArray() ?: [];
            $to = $settings['notify'] !== '' ? $settings['notify'] : (string) ($user['email'] ?? '');
            $when = $b['date'] . ' at ' . $b['time'] . ' (' . $b['minutes'] . ' min)';
            if (filter_var($to, FILTER_VALIDATE_EMAIL)) {
                $body = view('emails/booking_owner', ['b' => $b, 'when' => $when]);
                service('email')->setTo($to)
                    ->setSubject('New booking request — ' . $b['name'])
                    ->setMessage($body)->setMailType('html')->send();
            }
            if (filter_var($b['email'], FILTER_VALIDATE_EMAIL)) {
                $body = view('emails/booking_visitor', ['b' => $b, 'when' => $when]);
                service('email')->setTo($b['email'])
                    ->setSubject('We received your booking request')
                    ->setMessage($body)->setMailType('html')->send();
            }
        } catch (\Throwable $e) {
            log_message('error', 'Booking notify failed :: ' . $e->getMessage());
        }
    }
}
