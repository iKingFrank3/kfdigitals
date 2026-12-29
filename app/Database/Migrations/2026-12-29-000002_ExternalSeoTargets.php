<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 8.8 (T2): managed SEO for externally-hosted sites.
 *
 * seo_targets gains external_url — the target is measured/advised but
 * never published (apply refuses; automation can't be enabled). CHECK
 * becomes exactly-one-of-three: asset OR site OR external_url.
 */
class ExternalSeoTargets extends Migration
{
    public function up()
    {
        $cols = array_column(
            $this->db->query("SHOW COLUMNS FROM seo_targets")->getResultArray() ?: [],
            'Field'
        );
        if (! in_array('external_url', $cols, true)) {
            $this->db->query("ALTER TABLE seo_targets
                ADD COLUMN external_url VARCHAR(255) NULL AFTER site_id,
                ADD UNIQUE KEY uq_seo_targets_external (external_url)");
        }

        // Replace the binary CHECK with the three-way exactly-one rule.
        // MariaDB exposes CHECK constraints in CHECK_CONSTRAINTS.
        $checks = array_column(
            $this->db->query("SELECT CONSTRAINT_NAME FROM information_schema.CHECK_CONSTRAINTS
                WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'seo_targets'")->getResultArray() ?: [],
            'CONSTRAINT_NAME'
        );
        foreach ($checks as $name) {
            $this->db->query("ALTER TABLE seo_targets DROP CONSTRAINT `" . $name . "`");
        }
        $this->db->query("ALTER TABLE seo_targets ADD CONSTRAINT chk_seo_targets_one_source
            CHECK ((asset_id IS NOT NULL) + (site_id IS NOT NULL) + (external_url IS NOT NULL) = 1)");
    }

    public function down()
    {
        // Additive-only policy.
    }
}
