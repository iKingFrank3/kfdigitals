<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * leads.template_id — the VA's planned template for a lead.
 *
 * The leads-drawer template dropdown previously only fed the
 * "Create preview" POST, so a planned template (e.g. "Opal for the
 * Monday batch") could not be recorded. This column persists the
 * choice; LeadsController::update diffs it into lead_interactions.
 */
class LeadTemplateChoice extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('leads')) {
            return;
        }
        $existing = array_column($this->db->getFieldData('leads'), 'name');
        if (! in_array('template_id', $existing, true)) {
            $this->forge->addColumn('leads', [
                'template_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'after' => 'industry'],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('leads') && $this->db->fieldExists('template_id', 'leads')) {
            $this->forge->dropColumn('leads', 'template_id');
        }
    }
}
