<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Customer portal round 2:
 *  - user_templates.chat_settings — JSON: {enabled, greeting, fallback,
 *    hours, qa:[{q,a}]} — the customer's chat widget config.
 *  - service_purchases.intake_json / intake_at — the DFY brief a customer
 *    submits after buying a done-for-you service (status column moves
 *    purchased → requested → in_progress → done).
 *
 * Additive, idempotent, forward-only.
 */
class ChatSettings extends Migration
{
    public function up()
    {
        $siteCols = $this->db->getFieldNames('user_templates');
        if (! in_array('chat_settings', $siteCols, true)) {
            $this->forge->addColumn('user_templates', [
                'chat_settings' => ['type' => 'TEXT', 'null' => true, 'after' => 'opt_ins'],
            ]);
        }

        if ($this->db->tableExists('service_purchases')) {
            $svcCols = $this->db->getFieldNames('service_purchases');
            $add = [];
            if (! in_array('intake_json', $svcCols, true)) {
                $add['intake_json'] = ['type' => 'TEXT', 'null' => true, 'after' => 'status'];
            }
            if (! in_array('intake_at', $svcCols, true)) {
                $add['intake_at'] = ['type' => 'DATETIME', 'null' => true, 'after' => 'intake_json'];
            }
            if ($add !== []) {
                $this->forge->addColumn('service_purchases', $add);
            }
        }
    }

    public function down()
    {
        // Forward-only policy: no drops.
    }
}
