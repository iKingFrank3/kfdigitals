<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * custom_requests — "Request a custom design" leads from /custom.
 *
 * One row per public brief (logged-out visitors welcome). Free requests
 * sit at status='new'; deposit/full payments flow through the Stripe
 * webhook (kind='custom_template') which marks paid + queues a
 * service_purchases row for the DFY ops queue.
 *
 * Additive, idempotent, forward-only.
 */
class CustomRequests extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('custom_requests')) {
            $this->forge->addField([
                'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'name'              => ['type' => 'VARCHAR', 'constraint' => 150],
                'email'             => ['type' => 'VARCHAR', 'constraint' => 255],
                'business'          => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'industry'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'scope'             => ['type' => 'VARCHAR', 'constraint' => 20],   // landing | full
                'details'           => ['type' => 'TEXT', 'null' => true],
                'links'             => ['type' => 'VARCHAR', 'constraint' => 1000, 'null' => true],
                'price_cents'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'pay_option'        => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'free'], // free|deposit|full
                'paid_cents'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'stripe_session_id' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'user_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'new'], // new|paid_deposit|paid_full|contacted|in_progress|delivered|canceled
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('email');
            $this->forge->addKey('status');
            $this->forge->addKey('stripe_session_id', false, true);
            $this->forge->createTable('custom_requests', true);
        }
    }

    public function down()
    {
        // Forward-only policy: no drops.
    }
}
