<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Compliance foundation — the SaaS legal-compliance module's data layer.
 *
 *   legal_documents              — document definitions (terms, privacy, …)
 *   legal_document_versions      — immutable published versions (no updates)
 *   user_legal_acceptances       — clickwrap acceptance evidence
 *   consent_events               — append-only consent grant/withdrawal log
 *   billing_authorizations       — recurring-payment authorization evidence
 *   compliance_notifications     — renewal/trial/cancel/policy notices sent
 *   privacy_requests             — access/correction/deletion workflow
 *   communication_suppressions   — central do-not-contact list
 *   content_reports              — copyright/abuse/accessibility reports
 *
 * Every step is tableExists/insert-ignore guarded. Seeding inserts v1
 * versions of the eight KF Digitals policies, interpolating entity values
 * from the Compliance config, and backfills suppressions from
 * leads.unsubscribed_at.
 */
class ComplianceFoundation extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------- legal_documents
        if (! $this->db->tableExists('legal_documents')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'slug'       => ['type' => 'VARCHAR', 'constraint' => 60],
                'title'      => ['type' => 'VARCHAR', 'constraint' => 190],
                'product'    => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'kfdigitals'],
                'path'       => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
                'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('slug', 'legal_doc_slug');
            $this->forge->createTable('legal_documents', true);
        }

        // ---------------------------------------- legal_document_versions
        if (! $this->db->tableExists('legal_document_versions')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'document_id'  => ['type' => 'INT', 'constraint' => 11],
                'version'      => ['type' => 'VARCHAR', 'constraint' => 30],
                'body_html'    => ['type' => 'MEDIUMTEXT', 'null' => true],
                'sha256'       => ['type' => 'CHAR', 'constraint' => 64],
                'is_material'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'published_at' => ['type' => 'DATETIME', 'null' => true],
                'published_by' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['document_id', 'version'], 'legal_doc_version');
            $this->forge->addKey('published_at');
            $this->forge->createTable('legal_document_versions', true);
        }

        // ---------------------------------------- user_legal_acceptances
        if (! $this->db->tableExists('user_legal_acceptances')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'user_id'      => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'lead_email'   => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
                'draft_id'     => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'version_id'   => ['type' => 'INT', 'constraint' => 11],
                'touchpoint'   => ['type' => 'VARCHAR', 'constraint' => 30],
                'method'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'checkbox'],
                'consent_text' => ['type' => 'TEXT', 'null' => true],
                'ip_address'   => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'user_agent'   => ['type' => 'VARCHAR', 'constraint' => 400, 'null' => true],
                'accepted_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['user_id', 'version_id']);
            $this->forge->addKey(['lead_email', 'version_id']);
            $this->forge->addKey('accepted_at');
            $this->forge->createTable('user_legal_acceptances', true);
        }

        // -------------------------------------------------- consent_events
        if (! $this->db->tableExists('consent_events')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'user_id'      => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'subject_email' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
                'purpose'      => ['type' => 'VARCHAR', 'constraint' => 40],
                'granted'      => ['type' => 'TINYINT', 'constraint' => 1],
                'source'       => ['type' => 'VARCHAR', 'constraint' => 40],
                'consent_text' => ['type' => 'TEXT', 'null' => true],
                'ip_address'   => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'user_agent'   => ['type' => 'VARCHAR', 'constraint' => 400, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['subject_email', 'purpose']);
            $this->forge->addKey(['user_id', 'purpose']);
            $this->forge->createTable('consent_events', true);
        }

        // ----------------------------------------- billing_authorizations
        if (! $this->db->tableExists('billing_authorizations')) {
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'user_id'            => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'draft_id'           => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'lead_email'         => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
                'stripe_session_id'  => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'plan'               => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'billing_cycle'      => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
                'recurring_cents'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'trial_days'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'first_charge_date'  => ['type' => 'DATE', 'null' => true],
                'disclosure_text'    => ['type' => 'TEXT', 'null' => true],
                'disclosure_sha256'  => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
                'ip_address'         => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'user_agent'         => ['type' => 'VARCHAR', 'constraint' => 400, 'null' => true],
                'authorized_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('user_id');
            $this->forge->addKey('draft_id');
            $this->forge->createTable('billing_authorizations', true);
        }

        // --------------------------------------- compliance_notifications
        if (! $this->db->tableExists('compliance_notifications')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'user_id'    => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'email'      => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
                'kind'       => ['type' => 'VARCHAR', 'constraint' => 30],
                'ref'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'sent_at'    => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['user_id', 'kind', 'ref'], 'compliance_notif_dedupe');
            $this->forge->createTable('compliance_notifications', true);
        }

        // ----------------------------------------------- privacy_requests
        if (! $this->db->tableExists('privacy_requests')) {
            $this->forge->addField([
                'id'                => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'email'             => ['type' => 'VARCHAR', 'constraint' => 190],
                'type'              => ['type' => 'VARCHAR', 'constraint' => 20],
                'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending_verification'],
                'details'           => ['type' => 'TEXT', 'null' => true],
                'verify_token_hash' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
                'verify_expires'    => ['type' => 'DATETIME', 'null' => true],
                'verified_at'       => ['type' => 'DATETIME', 'null' => true],
                'completed_at'      => ['type' => 'DATETIME', 'null' => true],
                'outcome'           => ['type' => 'TEXT', 'null' => true],
                'handled_by'        => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['status', 'created_at']);
            $this->forge->createTable('privacy_requests', true);
        }

        // -------------------------------------- communication_suppressions
        if (! $this->db->tableExists('communication_suppressions')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'channel'          => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'email'],
                'value_sha256'     => ['type' => 'CHAR', 'constraint' => 64],
                'value_normalized' => ['type' => 'VARCHAR', 'constraint' => 190],
                'reason'           => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'source'           => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'created_by'       => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['channel', 'value_sha256'], 'suppression_dedupe');
            $this->forge->createTable('communication_suppressions', true);
        }

        // ----------------------------------------------- content_reports
        if (! $this->db->tableExists('content_reports')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'type'            => ['type' => 'VARCHAR', 'constraint' => 20],
                'url'             => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
                'reporter_name'   => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
                'reporter_email'  => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
                'reporter_phone'  => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'reporter_address' => ['type' => 'VARCHAR', 'constraint' => 400, 'null' => true],
                'details'         => ['type' => 'TEXT', 'null' => true],
                'sworn_statement' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'new'],
                'notes'           => ['type' => 'TEXT', 'null' => true],
                'handled_by'      => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'resolved_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['status', 'created_at']);
            $this->forge->createTable('content_reports', true);
        }

        $this->seedDocuments();
        $this->backfillSuppressions();
        $this->grantComplianceCapability();
    }

    // -------------------------------------------------------------- seed --

    /** Insert document rows + v1 versions for every enabled policy. */
    private function seedDocuments(): void
    {
        $cfg = new \App\Compliance\Config\Compliance();
        $now = date('Y-m-d H:i:s');
        $dir = ROOTPATH . 'app/Compliance/Views/policies/';

        foreach ($cfg->documents as $slug => $meta) {
            $doc = $this->db->table('legal_documents')->where('slug', $slug)->get()->getRowArray();
            if (! $doc) {
                $this->db->table('legal_documents')->insert([
                    'slug' => $slug, 'title' => $meta['title'], 'product' => 'kfdigitals',
                    'path' => $meta['path'] ?? null, 'is_active' => 1, 'created_at' => $now,
                ]);
                $docId = (int) $this->db->insertID();
            } else {
                $docId = (int) $doc['id'];
            }

            // v1 seed only when the document has no versions at all.
            $hasVersions = $this->db->table('legal_document_versions')
                ->where('document_id', $docId)->countAllResults() > 0;
            if ($hasVersions) {
                continue;
            }
            $file = $dir . $slug . '.php';
            if (! is_file($file)) {
                log_message('error', 'compliance seed: missing policy body ' . $slug);
                continue;
            }
            $body = (string) (include $file);
            $body = $cfg->interpolate($body);
            $this->db->table('legal_document_versions')->insert([
                'document_id'  => $docId,
                'version'      => '1.0',
                'body_html'    => $body,
                'sha256'       => hash('sha256', $body),
                'is_material'  => 1,
                'published_at' => $now,
                'published_by' => null,
            ]);
        }
    }

    /** leads.unsubscribed_at → communication_suppressions (email). */
    private function backfillSuppressions(): void
    {
        if (! $this->db->tableExists('communication_suppressions') || ! $this->db->tableExists('leads')) {
            return;
        }
        if (! $this->db->fieldExists('unsubscribed_at', 'leads')) {
            return;
        }
        try {
            $rows = $this->db->table('leads')
                ->select('email')->where('unsubscribed_at IS NOT NULL', null, false)
                ->get()->getResultArray();
            foreach ($rows as $r) {
                $email = strtolower(trim((string) ($r['email'] ?? '')));
                if ($email === '') {
                    continue;
                }
                $this->db->table('communication_suppressions')->ignore(true)->insert([
                    'channel' => 'email', 'value_sha256' => hash('sha256', $email),
                    'value_normalized' => $email, 'reason' => 'unsubscribe',
                    'source' => 'backfill', 'created_by' => null,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable $e) {
            log_message('info', 'suppression backfill skipped :: ' . $e->getMessage());
        }
    }

    /** Declare-and-grant the compliance capability to existing VAs is NOT
     *  automatic (it is admin-default); nothing to seed for admins. VAs
     *  deliberately do not get it by default — compliance is admin-first. */
    private function grantComplianceCapability(): void
    {
        // Intentionally empty — the capability registry grants by row;
        // admins pass every check implicitly and need no rows.
    }

    public function down(): void
    {
        foreach ([
            'content_reports', 'communication_suppressions', 'privacy_requests',
            'compliance_notifications', 'billing_authorizations', 'consent_events',
            'user_legal_acceptances', 'legal_document_versions', 'legal_documents',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
