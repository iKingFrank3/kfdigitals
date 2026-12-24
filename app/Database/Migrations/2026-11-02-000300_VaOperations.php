<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * VA operations (Phase 1): per-user capability grants, CRM interaction
 * log, sales→build production queue, and a staff audit trail.
 *
 *   staff_capabilities  — (user_id, capability) grants checked per request
 *   lead_interactions   — call/email/note/meeting rows on a lead
 *   production_tasks    — auto-created by the paid webhook (dedupe via
 *                         unique (user_id, draft_id))
 *   staff_audit         — actor/action/target/meta log for staff actions
 *
 * Also: leads.owner_va_id + lead_source, site_drafts.created_by_staff_id,
 * and a seed granting every existing VA the Phase-1 capability set
 * (except leads.assign) so nothing regresses on deploy.
 * Every step is tableExists/fieldExists-guarded.
 */
class VaOperations extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------- staff_capabilities
        if (! $this->db->tableExists('staff_capabilities')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'user_id'    => ['type' => 'INT', 'constraint' => 11],
                'capability' => ['type' => 'VARCHAR', 'constraint' => 40],
                'granted_by' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['user_id', 'capability'], 'staff_cap_unique');
            $this->forge->createTable('staff_capabilities', true);
        }

        // ------------------------------------------------- lead_interactions
        if (! $this->db->tableExists('lead_interactions')) {
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'lead_id'            => ['type' => 'INT', 'constraint' => 11],
                'va_id'              => ['type' => 'INT', 'constraint' => 11],
                'kind'               => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'note'],
                'body'               => ['type' => 'TEXT', 'null' => true],
                'next_followup_date' => ['type' => 'DATE', 'null' => true],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('lead_id');
            $this->forge->createTable('lead_interactions', true);
        }

        // ------------------------------------------------- production_tasks
        if (! $this->db->tableExists('production_tasks')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'user_id'        => ['type' => 'INT', 'constraint' => 11],
                'site_id'        => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'draft_id'       => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'va_id'          => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'title'          => ['type' => 'VARCHAR', 'constraint' => 255],
                'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
                'notes'          => ['type' => 'TEXT', 'null' => true],
                'missing_assets' => ['type' => 'TEXT', 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
                'completed_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['va_id', 'status']);
            $this->forge->addUniqueKey(['user_id', 'draft_id'], 'prod_task_unique');
            $this->forge->createTable('production_tasks', true);
        }

        // ------------------------------------------------------- staff_audit
        if (! $this->db->tableExists('staff_audit')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'actor_id'    => ['type' => 'INT', 'constraint' => 11],
                'action'      => ['type' => 'VARCHAR', 'constraint' => 60],
                'target_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'target_id'   => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'meta'        => ['type' => 'TEXT', 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['target_type', 'target_id']);
            $this->forge->createTable('staff_audit', true);
        }

        // ------------------------------------------------------- leads cols
        if ($this->db->tableExists('leads')) {
            $existing = array_column($this->db->getFieldData('leads'), 'name');
            $toAdd    = [];
            if (! in_array('owner_va_id', $existing, true)) {
                $toAdd['owner_va_id'] = ['type' => 'INT', 'constraint' => 11, 'null' => true, 'after' => 'lead_status'];
            }
            if (! in_array('lead_source', $existing, true)) {
                $toAdd['lead_source'] = ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'after' => 'owner_va_id'];
            }
            if ($toAdd !== []) {
                $this->forge->addColumn('leads', $toAdd);
                if (isset($toAdd['owner_va_id'])) {
                    try {
                        $this->db->query('CREATE INDEX idx_owner_va ON leads (owner_va_id)');
                    } catch (\Throwable $e) {
                        log_message('info', 'idx_owner_va not created :: ' . $e->getMessage());
                    }
                }
            }
        }

        // ------------------------------------------------- site_drafts col
        if ($this->db->tableExists('site_drafts')) {
            $existing = array_column($this->db->getFieldData('site_drafts'), 'name');
            if (! in_array('created_by_staff_id', $existing, true)) {
                $this->forge->addColumn('site_drafts', [
                    'created_by_staff_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'after' => 'lead_id'],
                ]);
            }
        }

        // ------------------------------------------------------ seed VA caps
        // Existing VAs get the full Phase-1 set except leads.assign so the
        // deploy changes nothing they could already reach. Admins need no
        // rows — they pass every check implicitly.
        if ($this->db->tableExists('staff_capabilities') && $this->db->tableExists('users')) {
            $vas  = $this->db->table('users')->select('id')->where('role', 'va')->get()->getResultArray();
            $caps = \App\Config\StaffCapabilities::defaultVaSet();
            foreach ($vas as $va) {
                foreach ($caps as $cap) {
                    $this->db->table('staff_capabilities')->ignore(true)->insert([
                        'user_id'    => (int) $va['id'],
                        'capability' => $cap,
                        'granted_by' => null,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('staff_audit', true);
        $this->forge->dropTable('production_tasks', true);
        $this->forge->dropTable('lead_interactions', true);
        $this->forge->dropTable('staff_capabilities', true);
        if ($this->db->tableExists('leads')) {
            foreach (['owner_va_id', 'lead_source'] as $col) {
                if ($this->db->fieldExists($col, 'leads')) {
                    $this->forge->dropColumn('leads', $col);
                }
            }
        }
        if ($this->db->tableExists('site_drafts') && $this->db->fieldExists('created_by_staff_id', 'site_drafts')) {
            $this->forge->dropColumn('site_drafts', 'created_by_staff_id');
        }
    }
}
