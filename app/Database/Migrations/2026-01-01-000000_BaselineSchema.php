<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Baseline schema — recreates the live `kfdigita_hankhome` database structure
 * (41 tables). All statements are CREATE TABLE IF NOT EXISTS, so running this
 * against the existing production/staging database is a safe no-op; running it
 * on a fresh database reproduces the full schema.
 */
class BaselineSchema extends Migration
{
    public function up()
    {
        $file = APPPATH . 'Database/schema/schema.sql';
        if (!is_file($file)) {
            throw new \RuntimeException('Baseline schema file missing: ' . $file);
        }

        $sql = file_get_contents($file);

        // Split on ';' at line end — statements are simple DDL, no procedures.
        foreach (preg_split('/;\s*\R/', $sql) as $stmt) {
            $stmt = trim($stmt);
            // Skip dump pragmas/comments/empties.
            if ($stmt === '' || str_starts_with($stmt, '/*') || str_starts_with($stmt, '--')) {
                continue;
            }
            $this->db->simpleQuery($stmt);
        }
    }

    public function down()
    {
        // Intentionally a no-op: dropping 41 production tables is never done
        // automatically. Restore from backup if a rollback is ever needed.
    }
}
