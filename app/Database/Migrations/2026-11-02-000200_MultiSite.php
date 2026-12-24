<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Multi-site support: drop the UNIQUE index on user_templates.user_id so
 * a customer can own multiple sites. The (user_id, slug) unique stays —
 * each site keeps a distinct slug. Idempotent, forward-only.
 */
class MultiSite extends Migration
{
    public function up()
    {
        $exists = $this->db->query(
            "SHOW INDEX FROM user_templates WHERE Key_name = 'user_template'"
        )->getResultArray();
        if ($exists !== []) {
            $this->forge->dropKey('user_templates', 'user_template');
        }

        // Per-site subscription — additional sites get their own
        // subscription; users.stripe_subscription_id keeps the primary.
        $cols = $this->db->getFieldNames('user_templates');
        if (! in_array('stripe_subscription_id', $cols, true)) {
            $this->forge->addColumn('user_templates', [
                'stripe_subscription_id' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'billing_cycle'],
            ]);
        }
    }

    public function down()
    {
        // Forward-only policy.
    }
}
