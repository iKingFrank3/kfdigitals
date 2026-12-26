<?php

namespace App\Database\Migrations;

use App\Database\SqlReplay;
use CodeIgniter\Database\Migration;

/**
 * Growth platform: consumer leads, eligibility, exclusive claims, disputes,
 * and the shared SEO system with immutable versions.
 * Replays docs/growth/SCHEMA.md sections 5-6 DDL verbatim from leads_seo.sql.
 */
class GrowthLeadsSeo extends Migration
{
    public function up()
    {
        $file = APPPATH . 'Database/schema/growth/leads_seo.sql';
        if (! is_file($file)) {
            throw new \RuntimeException('Missing growth schema file: ' . $file);
        }

        $statements = SqlReplay::statements(file_get_contents($file));

        $this->db->simpleQuery('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($statements as $stmt) {
                $this->db->query($stmt);
            }
        } finally {
            $this->db->simpleQuery('SET FOREIGN_KEY_CHECKS=1');
        }

        $this->db->dataCache = [];
    }

    public function down()
    {
        // Additive-only contract: rollback = disable flags + revert code.
    }
}
