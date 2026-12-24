<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Email marketing: campaign log (one row per blast) + per-recipient send
 * record. Audience = leads.marketing_consent=1 AND unsubscribed_at IS NULL.
 * Forward-only, idempotent.
 */
class EmailCampaigns extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('email_campaigns')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'subject'       => ['type' => 'VARCHAR', 'constraint' => 255],
                'body'          => ['type' => 'TEXT'],
                'audience_size' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'sent'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'failed'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('email_campaigns', true);
        }

        if (! $this->db->tableExists('email_sends')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'campaign_id' => ['type' => 'INT', 'constraint' => 11],
                'email'       => ['type' => 'VARCHAR', 'constraint' => 255],
                'ok'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'error'       => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('campaign_id');
            $this->forge->createTable('email_sends', true);
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('email_sends', true);
        $this->forge->dropTable('email_campaigns', true);
    }
}
