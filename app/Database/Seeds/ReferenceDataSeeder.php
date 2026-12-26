<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeds reference/lookup data (industries, services, pricing plans, add-ons,
 * and the 16 template registry rows with empty base_content).
 * Idempotent via ON DUPLICATE KEY UPDATE. Run: php spark db:seed ReferenceDataSeeder
 */
class ReferenceDataSeeder extends Seeder
{
    public function run()
    {
        $file = APPPATH . 'Database/schema/reference_data.sql';
        if (!is_file($file)) {
            throw new \RuntimeException('Reference data file missing: ' . $file);
        }

        // Ordering guard: this seed targets tables created by post-baseline
        // migrations (e.g. promos). Running it before `migrate --all` used to
        // die mid-file with a cryptic missing-table error; fail upfront with
        // the correct command sequence instead.
        foreach (['industries', 'services', 'addons', 'templates', 'promos'] as $required) {
            if (! $this->db->tableExists($required)) {
                throw new \RuntimeException(
                    "ReferenceDataSeeder requires the `{$required}` table. Run `php spark migrate --all` first, then re-seed."
                );
            }
        }

        // Comment-aware preprocessing: full-line comments previously merged
        // into statement chunks and the whole chunk was skipped, so most
        // reference data never seeded on a fresh install.
        foreach (\App\Database\SqlReplay::statements(file_get_contents($file)) as $stmt) {
            $this->db->query($stmt);
        }
    }
}
