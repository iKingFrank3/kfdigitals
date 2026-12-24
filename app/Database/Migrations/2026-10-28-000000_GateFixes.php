<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Gate-fix migration:
 *  - stripe_events:       durable dedupe of Stripe webhook deliveries
 *                         (unique event_id — a duplicate delivery cannot
 *                         claim the same event twice).
 *  - leads.unsubscribed_at: one-click opt-out honored by funnel nudges.
 */
class GateFixes extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('stripe_events')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'event_id'   => ['type' => 'VARCHAR', 'constraint' => 100],
                'type'       => ['type' => 'VARCHAR', 'constraint' => 100],
                'created_at' => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('event_id');
            $this->forge->createTable('stripe_events', true);
        }

        $existing = array_column($this->db->getFieldData('leads'), 'name');
        if (! in_array('unsubscribed_at', $existing, true)) {
            $this->forge->addColumn('leads', [
                'unsubscribed_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'last_seen_at'],
            ]);
        }
    }

    public function down()
    {
        // Forward-only — dropping processed-event records would allow
        // duplicate provisioning on replay.
    }
}
