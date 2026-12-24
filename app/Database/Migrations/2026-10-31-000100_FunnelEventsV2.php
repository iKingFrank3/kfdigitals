<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * M5 measurement: tag funnel events with the visitor's stable session
 * cookie and their builder variant (legacy|express) so the funnel
 * report can reconcile journeys end-to-end and split A/B results.
 *
 * Forward-only: no down().
 */
class FunnelEventsV2 extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('session_id', 'funnel_events')) {
            $this->forge->addColumn('funnel_events', [
                'session_id' => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true, 'after' => 'lead_id'],
                'variant'    => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true, 'after' => 'session_id'],
            ]);
        }
    }

    public function down()
    {
        // Forward-only.
    }
}
