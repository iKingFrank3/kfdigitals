<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Customer-portal overhaul — additive columns only.
 *
 *   user_templates.draft_content   working copy edited in the portal
 *                                  (content stays the published doc until
 *                                  the customer hits Publish)
 *   hosting_plans.stripe_product_id  product id for subscription plan
 *                                  changes via inline price_data
 *   booking_requests.lead_status   inbox status for the Leads tool
 *   booking_requests.lead_notes    per-lead notes
 */
class CustomerPortal extends Migration
{
    public function up()
    {
        $uCols = $this->db->getFieldNames('user_templates');
        $uAdd  = [];
        if (! in_array('draft_content', $uCols, true)) {
            $uAdd['draft_content'] = ['type' => 'LONGTEXT', 'null' => true, 'after' => 'content'];
        }
        if ($uAdd !== []) {
            $this->forge->addColumn('user_templates', $uAdd);
        }

        $pCols = $this->db->getFieldNames('hosting_plans');
        if (! in_array('stripe_product_id', $pCols, true)) {
            $this->forge->addColumn('hosting_plans', [
                'stripe_product_id' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            ]);
        }

        $bCols = $this->db->getFieldNames('booking_requests');
        $bAdd  = [];
        if (! in_array('lead_status', $bCols, true)) {
            $bAdd['lead_status'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'new', 'after' => 'admin_notes'];
        }
        if (! in_array('lead_notes', $bCols, true)) {
            $bAdd['lead_notes'] = ['type' => 'TEXT', 'null' => true, 'after' => 'lead_status'];
        }
        if ($bAdd !== []) {
            $this->forge->addColumn('booking_requests', $bAdd);
        }

        // Purchase ledger for portal checkouts (DFY services, landing→full
        // upgrades). stripe_session_id unique = idempotent webhook apply.
        if (! $this->db->tableExists('service_purchases')) {
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'user_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'kind'               => ['type' => 'VARCHAR', 'constraint' => 30],  // service | upgrade_full
                'slug'               => ['type' => 'VARCHAR', 'constraint' => 100], // service slug or target template slug
                'amount_cents'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'stripe_session_id'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'status'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'completed'],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('user_id');
            $this->forge->addKey('stripe_session_id', false, true);
            $this->forge->createTable('service_purchases', true);
        }
    }

    public function down()
    {
        // Forward-only policy: no drops.
    }
}
