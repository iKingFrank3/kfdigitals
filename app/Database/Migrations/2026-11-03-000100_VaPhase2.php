<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * VA operations (Phase 2): enforce the previously-declared capabilities.
 *
 *   contact_submissions.assigned_to — staff owner for the contact queue
 *                                     (support_tickets.assigned_to already
 *                                     exists and is reused as-is).
 *
 * Seed: existing VAs are granted customers.view, inbox.manage and
 * funnel.view so the deploy changes nothing they could already reach
 * (same precedent as the Phase-1 seed). reports.view is a NEW surface —
 * no seed; admins grant it explicitly.
 * Every step is tableExists/fieldExists-guarded.
 */
class VaPhase2 extends Migration
{
    public function up(): void
    {
        // ----------------------------------- contact_submissions.assigned_to
        if ($this->db->tableExists('contact_submissions')
            && ! $this->db->fieldExists('assigned_to', 'contact_submissions')) {
            $this->forge->addColumn('contact_submissions', [
                'assigned_to' => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'after' => 'status'],
            ]);
            try {
                $this->db->query('CREATE INDEX idx_contact_assigned ON contact_submissions (assigned_to)');
            } catch (\Throwable $e) {
                log_message('info', 'idx_contact_assigned not created :: ' . $e->getMessage());
            }
        }

        // ------------------------------------------------------ seed VA caps
        // Existing VAs get the three Phase-2 caps they effectively already had
        // (the pages were open to all staff in Phase 1). reports.view is a new
        // surface — nothing regresses by leaving it ungranted.
        if ($this->db->tableExists('staff_capabilities') && $this->db->tableExists('users')) {
            $vas  = $this->db->table('users')->select('id')->where('role', 'va')->get()->getResultArray();
            foreach (['customers.view', 'inbox.manage', 'funnel.view'] as $cap) {
                foreach ($vas as $va) {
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
        if ($this->db->tableExists('contact_submissions')
            && $this->db->fieldExists('assigned_to', 'contact_submissions')) {
            $this->forge->dropColumn('contact_submissions', 'assigned_to');
        }
        if ($this->db->tableExists('staff_capabilities')) {
            $this->db->table('staff_capabilities')
                ->whereIn('capability', ['customers.view', 'inbox.manage', 'funnel.view'])
                ->delete();
        }
    }
}
