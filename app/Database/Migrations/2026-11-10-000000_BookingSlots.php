<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Real booking slots — turns the site-wide booking modal from a
 * request form into a schedule picker (StyleSeat replacement).
 *
 *   booking_requests:  start_at/end_at/duration_min/site_id carry the
 *                      booked slot; visitor_email goes nullable so
 *                      phone-only bookings still save.
 *   booking_settings:  timezone + slot grid knobs (step, lead time,
 *                      max days ahead). services_json starts carrying
 *                      [{name, minutes}] (readers accept plain strings).
 *
 * All idempotent — same getFieldData guard used by VaOperations et al.
 */
class BookingSlots extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('booking_requests')) {
            return;
        }

        // ------------------------------------------------ booking_requests --
        $cols = array_column($this->db->getFieldData('booking_requests'), 'name');
        $add  = [];
        if (! in_array('start_at', $cols, true)) {
            $add['start_at'] = ['type' => 'DATETIME', 'null' => true, 'after' => 'preferred_date'];
        }
        if (! in_array('end_at', $cols, true)) {
            $add['end_at'] = ['type' => 'DATETIME', 'null' => true, 'after' => 'start_at'];
        }
        if (! in_array('duration_min', $cols, true)) {
            $add['duration_min'] = ['type' => 'SMALLINT', 'constraint' => 5, 'null' => true, 'after' => 'end_at'];
        }
        if (! in_array('site_id', $cols, true)) {
            $add['site_id'] = ['type' => 'INT', 'constraint' => 11, 'null' => true, 'after' => 'user_id'];
        }
        if ($add !== []) {
            $this->forge->addColumn('booking_requests', $add);
        }

        // Phone is the salon's real channel — email is optional now.
        $fields = [];
        foreach ($this->db->getFieldData('booking_requests') as $f) {
            if ($f->name === 'visitor_email' && ! $f->nullable) {
                $fields['visitor_email'] = ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true];
            }
        }
        if ($fields !== []) {
            $this->forge->modifyColumn('booking_requests', $fields);
        }

        // Fast "what's already booked on this day" lookups.
        $indexes = array_column($this->db->getIndexData('booking_requests'), 'name');
        if (! in_array('idx_user_start', $indexes, true)) {
            $this->db->query('CREATE INDEX idx_user_start ON booking_requests (user_id, start_at)');
        }

        // ------------------------------------------------ booking_settings --
        $cols = array_column($this->db->getFieldData('booking_settings'), 'name');
        $add  = [];
        if (! in_array('timezone', $cols, true)) {
            $add['timezone'] = ['type' => 'VARCHAR', 'constraint' => 64, 'default' => 'America/Chicago', 'after' => 'notify_email'];
        }
        if (! in_array('slot_step_min', $cols, true)) {
            $add['slot_step_min'] = ['type' => 'SMALLINT', 'constraint' => 5, 'default' => 30, 'after' => 'timezone'];
        }
        if (! in_array('lead_time_min', $cols, true)) {
            $add['lead_time_min'] = ['type' => 'SMALLINT', 'constraint' => 5, 'default' => 60, 'after' => 'slot_step_min'];
        }
        if (! in_array('max_days_ahead', $cols, true)) {
            $add['max_days_ahead'] = ['type' => 'SMALLINT', 'constraint' => 5, 'default' => 60, 'after' => 'lead_time_min'];
        }
        if ($add !== []) {
            $this->forge->addColumn('booking_settings', $add);
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('booking_requests')) {
            foreach (['start_at', 'end_at', 'duration_min', 'site_id'] as $col) {
                if ($this->db->fieldExists($col, 'booking_requests')) {
                    $this->forge->dropColumn('booking_requests', $col);
                }
            }
            $indexes = array_column($this->db->getIndexData('booking_requests'), 'name');
            if (in_array('idx_user_start', $indexes, true)) {
                $this->db->query('DROP INDEX idx_user_start ON booking_requests');
            }
        }
        if ($this->db->tableExists('booking_settings')) {
            foreach (['timezone', 'slot_step_min', 'lead_time_min', 'max_days_ahead'] as $col) {
                if ($this->db->fieldExists($col, 'booking_settings')) {
                    $this->forge->dropColumn('booking_settings', $col);
                }
            }
        }
    }
}
