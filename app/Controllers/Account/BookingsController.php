<?php

namespace App\Controllers\Account;

use App\Services\BookingService;

/**
 * /account/bookings — the client's appointment book.
 *
 * Scheduled bookings (start_at set, pending|confirmed) group by day with
 * confirm/cancel/reschedule actions — reschedule lists the client's own
 * open slots via BookingService. Rows without start_at are legacy form
 * submissions and stay in a plain request list. Settings covers services
 * (+durations), availability days/hours, timezone, slot interval, lead
 * time and booking window.
 */
class BookingsController extends AccountBase
{
    private const STATUSES = ['pending', 'confirmed', 'cancelled'];
    private const TIMEZONES = [
        'America/New_York'    => 'Eastern',
        'America/Chicago'     => 'Central',
        'America/Denver'      => 'Mountain',
        'America/Phoenix'     => 'Arizona',
        'America/Los_Angeles' => 'Pacific',
        'America/Anchorage'   => 'Alaska',
        'Pacific/Honolulu'    => 'Hawaii',
    ];

    /** GET /account/bookings */
    public function index()
    {
        if (($err = $this->requireFeature('booking')) !== null) {
            return $err;
        }
        return $this->response->setBody($this->accountView('bookings', [
            'upcoming'  => $this->upcoming(),
            'requests'  => $this->requests(),
            'settings'  => $this->settings(),
            'statuses'  => self::STATUSES,
            'timezones' => self::TIMEZONES,
        ], 'bookings', 'Bookings | KF Digitals'));
    }

    /** GET /account/bookings/slots?date=&minutes=&exclude= — reschedule picker feed. */
    public function slots()
    {
        if (($err = $this->requireFeature('booking')) !== null) {
            return $err;
        }
        $date    = (string) $this->request->getGet('date');
        $minutes = max(15, min(480, (int) $this->request->getGet('minutes') ?: BookingService::DEFAULT_MINS));
        $exclude = (int) $this->request->getGet('exclude') ?: null;
        return $this->ok(['slots' => (new BookingService())->slots(
            (int) $this->user['id'], $date, $minutes, $exclude
        )]);
    }

    /** POST /account/bookings/status — {id, status} */
    public function setStatus()
    {
        if (($err = $this->requireFeature('booking')) !== null) {
            return $err;
        }
        $id     = (int) $this->request->getPost('id');
        $status = (string) $this->request->getPost('status');
        if (! in_array($status, self::STATUSES, true)) {
            return $this->bad('Invalid status', 422);
        }
        if (! $this->own($id)) {
            return $this->bad('Not found', 404);
        }
        $this->db->table('booking_requests')->where('id', $id)->update(['status' => $status]);
        return $this->ok();
    }

    /** POST /account/bookings/reschedule — {id, date, time} */
    public function reschedule()
    {
        if (($err = $this->requireFeature('booking')) !== null) {
            return $err;
        }
        $id  = (int) $this->request->getPost('id');
        $row = $this->own($id);
        if (! $row) {
            return $this->bad('Not found', 404);
        }
        $date = (string) $this->request->getPost('date');
        $time = (string) $this->request->getPost('time');
        $svc  = new BookingService();
        $settings = $svc->settings((int) $this->user['id']);
        $minutes  = (int) ($row['duration_min'] ?? BookingService::DEFAULT_MINS) ?: BookingService::DEFAULT_MINS;
        if (! in_array($time, $svc->slots((int) $this->user['id'], $date, $minutes, $id), true)) {
            return $this->bad('That time is not available', 409);
        }
        $tz    = new \DateTimeZone($settings['timezone']);
        $start = new \DateTimeImmutable($date . ' ' . $time . ':00', $tz);
        $this->db->table('booking_requests')->where('id', $id)->update([
            'preferred_date' => $date,
            'preferred_time' => $time,
            'start_at'       => $start->format('Y-m-d H:i:s'),
            'end_at'         => $start->modify('+' . $minutes . ' minutes')->format('Y-m-d H:i:s'),
            'status'         => 'confirmed', // owner moved it — treat as confirmed
        ]);
        return $this->ok(['message' => 'Rescheduled']);
    }

    /** POST /account/bookings/settings — form title + services + availability. */
    public function saveSettings()
    {
        if (($err = $this->requireFeature('booking')) !== null) {
            return $err;
        }
        $title    = mb_substr(trim((string) $this->request->getPost('form_title')), 0, 255);
        $subtitle = mb_substr(trim((string) $this->request->getPost('form_subtitle')), 0, 500);
        // Services arrive as paired arrays: svc_name[] + svc_min[] —
        // duration drives slot length in the visitor picker.
        $names = array_map('strval', (array) $this->request->getPost('svc_name'));
        $mins  = array_map('intval', (array) $this->request->getPost('svc_min'));
        $services = [];
        foreach ($names as $i => $n) {
            $n = mb_substr(trim($n), 0, 100);
            if ($n !== '') {
                $m = $mins[$i] ?? BookingService::DEFAULT_MINS;
                $services[] = ['name' => $n, 'minutes' => max(15, min(480, $m ?: BookingService::DEFAULT_MINS))];
            }
        }
        $days = array_values(array_intersect(
            array_map('strval', (array) $this->request->getPost('days')),
            ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']
        ));
        $start = preg_match('/^\d{2}:\d{2}$/', (string) $this->request->getPost('from')) ? $this->request->getPost('from') : '09:00';
        $end   = preg_match('/^\d{2}:\d{2}$/', (string) $this->request->getPost('to')) ? $this->request->getPost('to') : '17:00';
        $notify = trim((string) $this->request->getPost('notify_email'));
        if ($notify !== '' && ! filter_var($notify, FILTER_VALIDATE_EMAIL)) {
            return $this->bad('Invalid notification email', 422);
        }
        $tz = (string) $this->request->getPost('timezone');
        if (! in_array($tz, array_merge(array_keys(self::TIMEZONES), timezone_identifiers_list()), true)) {
            $tz = BookingService::DEFAULT_TZ;
        }
        $step = max(5, min(240, (int) $this->request->getPost('slot_step_min') ?: BookingService::DEFAULT_STEP));
        $lead = max(0, (int) $this->request->getPost('lead_time_min'));
        $daysAhead = max(1, min(365, (int) $this->request->getPost('max_days_ahead') ?: BookingService::DEFAULT_DAYS));

        $row = [
            'user_id'             => (int) $this->user['id'],
            'form_title'          => $title !== '' ? $title : 'Schedule Your Consultation',
            'form_subtitle'       => $subtitle,
            'services_json'       => json_encode(array_slice($services, 0, 20)),
            'available_days_json' => json_encode($days),
            'available_hours_json'=> json_encode(['from' => $start, 'to' => $end]),
            'notify_email'        => $notify !== '' ? $notify : null,
            'is_enabled'          => $this->request->getPost('enabled') ? 1 : 0,
            'timezone'            => $tz,
            'slot_step_min'       => $step,
            'lead_time_min'       => $lead,
            'max_days_ahead'      => $daysAhead,
        ];
        $existing = $this->db->table('booking_settings')->where('user_id', (int) $this->user['id'])->get()->getRowArray();
        if ($existing) {
            unset($row['user_id']);
            $this->db->table('booking_settings')->where('user_id', (int) $this->user['id'])->update($row);
        } else {
            $this->db->table('booking_settings')->insert($row);
        }
        return $this->ok(['message' => 'Booking settings saved']);
    }

    // ------------------------------------------------------------ helpers --

    /** Owner check — returns the row when it belongs to this account. */
    private function own(int $id): ?array
    {
        $row = $this->db->table('booking_requests')->where('id', $id)->get()->getRowArray();
        return $row && (int) $row['user_id'] === (int) $this->user['id'] ? $row : null;
    }

    /** Scheduled bookings grouped by date — pending|confirmed, soonest first. */
    private function upcoming(): array
    {
        try {
            $rows = $this->db->table('booking_requests')
                ->where('user_id', (int) $this->user['id'])
                ->where('start_at IS NOT NULL')
                ->whereIn('status', ['pending', 'confirmed'])
                ->where('start_at >=', date('Y-m-d'))
                ->orderBy('start_at', 'ASC')->get(200)->getResultArray();
        } catch (\Throwable) {
            return [];
        }
        $days = [];
        foreach ($rows as $r) {
            $days[substr((string) $r['start_at'], 0, 10)][] = $r;
        }
        return $days;
    }

    /** Legacy/unscheduled requests — no booked slot. */
    private function requests(): array
    {
        try {
            return $this->db->table('booking_requests')
                ->where('user_id', (int) $this->user['id'])
                ->where('start_at IS NULL')
                ->where('preferred_date IS NOT NULL OR service_type IS NOT NULL')
                ->orderBy('created_at', 'DESC')->get(100)->getResultArray();
        } catch (\Throwable) {
            return [];
        }
    }

    private function settings(): array
    {
        $svc = new BookingService($this->db);
        $s   = $svc->settings((int) $this->user['id']);
        $row = [];
        try {
            $row = $this->db->table('booking_settings')
                ->where('user_id', (int) $this->user['id'])->get()->getRowArray() ?: [];
        } catch (\Throwable) {
        }
        return [
            'form_title'    => $row['form_title'] ?? 'Schedule Your Consultation',
            'form_subtitle' => $row['form_subtitle'] ?? '',
            'services'      => $s['services'],
            'days'          => $s['days'],
            'hours'         => $s['hours'],
            'notify_email'  => $row['notify_email'] ?? '',
            'enabled'       => $s['enabled'],
            'timezone'      => $s['timezone'],
            'step'          => $s['step'],
            'lead'          => $s['lead'],
            'max_days'      => $s['max_days'],
        ];
    }
}
