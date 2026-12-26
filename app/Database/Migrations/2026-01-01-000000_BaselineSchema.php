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

        // The dump lists tables alphabetically, so FK-referencing tables (e.g.
        // activity_log → users) can precede their parents. Disable FK checks
        // for the replay — standard mysqldump restore practice — and restore
        // them afterwards. Comment stripping happens before splitting:
        // interleaved full-line comments otherwise merge into statement chunks
        // and get skipped, silently dropping tables.
        $statements = \App\Database\SqlReplay::statements(file_get_contents($file));

        $this->db->simpleQuery('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($statements as $stmt) {
                // query() (not simpleQuery) so failures throw instead of
                // silently returning false — a partial baseline is never OK.
                $this->db->query($stmt);
            }
        } finally {
            $this->db->simpleQuery('SET FOREIGN_KEY_CHECKS=1');
        }

        // The replay above creates 41 tables through raw queries, which bypass
        // the Forge's cache maintenance. CI4 caches the table list per
        // connection (dataCache['table_names']) and tableExists() defaults to
        // that cache; the runner shares one connection across all migrations,
        // so a cache populated before/during this replay would make every later
        // table-guarded migration step silently skip. Reset it so the next
        // tableExists() re-reads reality.
        $this->db->dataCache = [];

        // Lookup rows that were part of the production snapshot this migration
        // reproduces. Downstream template migrations insert rows with hard FK
        // references to industries.id, but the post-migration ReferenceDataSeeder
        // cannot run before migrations complete (it targets late-created tables
        // such as promos) — so without these rows a fresh install deadlocks.
        // INSERT IGNORE: a no-op wherever the rows already exist (production,
        // staging, any previously seeded database).
        $this->db->query(
            'INSERT IGNORE INTO `industries` (`id`, `slug`, `name`) VALUES
            (1, \'lawyers\', \'Legal Services\'),
            (2, \'beauty\', \'Beauty & Wellness\'),
            (3, \'hvac\', \'HVAC & Home Services\'),
            (4, \'healthcare\', \'Healthcare\'),
            (5, \'real-estate\', \'Real Estate\'),
            (6, \'restaurants\', \'Restaurants\'),
            (7, \'autoshop\', \'Auto Shop\'),
            (8, \'starter\', \'Starter Business\'),
            (9, \'ecommerce\', \'E-Commerce & Retail\'),
            (10, \'photography\', \'Photography\')'
        );
    }

    public function down()
    {
        // Intentionally a no-op: dropping 41 production tables is never done
        // automatically. Restore from backup if a rollback is ever needed.
    }
}
