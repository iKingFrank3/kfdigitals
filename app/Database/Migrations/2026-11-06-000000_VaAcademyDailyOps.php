<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * VA Academy + daily-operations tables.
 *
 *   va_onboarding       — hard-gate state per VA. Statuses:
 *                         not_started → in_progress → awaiting_signoff → complete.
 *   va_lesson_progress  — (user_id, lesson_key) completion marks.
 *   va_quiz_attempts    — every quiz attempt, answers kept for review.
 *   va_checklist_runs   — daily opening/closing checklist state + top 3.
 *   va_daily_reports    — the end-of-shift report (§36 of the blueprint).
 *   va_weekly_reviews   — founder's Friday review note per VA per week.
 *
 * Seed: every EXISTING VA is grandfathered as complete so the gate only
 * applies to accounts created after this migration. Admins never gate.
 * Every step is tableExists-guarded and safe to re-run.
 */
class VaAcademyDailyOps extends Migration
{
    public function up(): void
    {
        // ----------------------------------------------------- va_onboarding
        if (! $this->db->tableExists('va_onboarding')) {
            $this->forge->addField([
                'user_id'       => ['type' => 'INT', 'constraint' => 11],
                'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'not_started'],
                'started_at'    => ['type' => 'DATETIME', 'null' => true],
                'submitted_at'  => ['type' => 'DATETIME', 'null' => true],
                'signed_off_by' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'signed_off_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('user_id', true);
            $this->forge->createTable('va_onboarding', true);
        }

        // ------------------------------------------------ va_lesson_progress
        if (! $this->db->tableExists('va_lesson_progress')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'user_id'      => ['type' => 'INT', 'constraint' => 11],
                'lesson_key'   => ['type' => 'VARCHAR', 'constraint' => 60],
                'completed_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['user_id', 'lesson_key'], 'va_lesson_unique');
            $this->forge->createTable('va_lesson_progress', true);
        }

        // --------------------------------------------------- va_quiz_attempts
        if (! $this->db->tableExists('va_quiz_attempts')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'user_id'    => ['type' => 'INT', 'constraint' => 11],
                'module_key' => ['type' => 'VARCHAR', 'constraint' => 40],
                'score'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'passed'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'answers'    => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['user_id', 'module_key']);
            $this->forge->createTable('va_quiz_attempts', true);
        }

        // ------------------------------------------------- va_checklist_runs
        // kind = opening|closing|founder. 'founder' reuses this table for the
        // admin-only setup checklist pinned to run_date 2000-01-01.
        if (! $this->db->tableExists('va_checklist_runs')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'user_id'    => ['type' => 'INT', 'constraint' => 11],
                'run_date'   => ['type' => 'DATE'],
                'kind'       => ['type' => 'VARCHAR', 'constraint' => 12],
                'items'      => ['type' => 'TEXT', 'null' => true],
                'top3'       => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['user_id', 'run_date', 'kind'], 'va_checklist_unique');
            $this->forge->createTable('va_checklist_runs', true);
        }

        // -------------------------------------------------- va_daily_reports
        if (! $this->db->tableExists('va_daily_reports')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'user_id'      => ['type' => 'INT', 'constraint' => 11],
                'report_date'  => ['type' => 'DATE'],
                'hours'        => ['type' => 'DECIMAL', 'constraint' => '4,1', 'null' => true],
                'metrics'      => ['type' => 'TEXT', 'null' => true],
                'blockers'     => ['type' => 'TEXT', 'null' => true],
                'learning'     => ['type' => 'TEXT', 'null' => true],
                'tomorrow'     => ['type' => 'TEXT', 'null' => true],
                'submitted_at' => ['type' => 'DATETIME', 'null' => true],
                'reviewed_by'  => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'reviewed_at'  => ['type' => 'DATETIME', 'null' => true],
                'admin_note'   => ['type' => 'TEXT', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['user_id', 'report_date'], 'va_report_unique');
            $this->forge->createTable('va_daily_reports', true);
        }

        // ------------------------------------------------- va_weekly_reviews
        if (! $this->db->tableExists('va_weekly_reviews')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'user_id'    => ['type' => 'INT', 'constraint' => 11],
                'week_start' => ['type' => 'DATE'],
                'notes'      => ['type' => 'TEXT', 'null' => true],
                'created_by' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['user_id', 'week_start'], 'va_week_unique');
            $this->forge->createTable('va_weekly_reviews', true);
        }

        // ----------------------------------------- grandfather existing VAs
        // Accounts created before this migration keep working access — only
        // VAs created afterwards go through the Academy gate.
        if ($this->db->tableExists('users')) {
            foreach ($this->db->table('users')->select('id')->where('role', 'va')->get()->getResultArray() as $va) {
                $this->db->table('va_onboarding')->ignore(true)->insert([
                    'user_id'  => (int) $va['id'],
                    'status'   => 'complete',
                    'started_at'   => date('Y-m-d H:i:s'),
                    'submitted_at' => date('Y-m-d H:i:s'),
                    'signed_off_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('va_weekly_reviews', true);
        $this->forge->dropTable('va_daily_reports', true);
        $this->forge->dropTable('va_checklist_runs', true);
        $this->forge->dropTable('va_quiz_attempts', true);
        $this->forge->dropTable('va_lesson_progress', true);
        $this->forge->dropTable('va_onboarding', true);
    }
}
