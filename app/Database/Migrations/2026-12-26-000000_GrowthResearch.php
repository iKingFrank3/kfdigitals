<?php

namespace App\Database\Migrations;

use App\Database\SqlReplay;
use CodeIgniter\Database\Migration;

/**
 * Growth platform foundation: research, opportunity and provider intelligence.
 * Replays docs/growth/SCHEMA.md section 3 DDL verbatim from research.sql.
 * Additive-only: creates new tables; down() intentionally drops nothing
 * containing commercial/evidence data — use retirement, not deletion.
 */
class GrowthResearch extends Migration
{
    public function up()
    {
        $file = APPPATH . 'Database/schema/growth/research.sql';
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

        // Raw DDL bypasses Forge cache maintenance; reset so later
        // migration tableExists() guards see the true schema state.
        $this->db->dataCache = [];
    }

    public function down()
    {
        // Additive-only contract: rollback = disable flags + revert code.
        // Tables remain but inert; never drop evidence/commercial data.
    }
}
