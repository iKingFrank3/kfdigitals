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

        foreach (preg_split('/;\s*\R/', file_get_contents($file)) as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '' || str_starts_with($stmt, '--')) {
                continue;
            }
            $this->db->simpleQuery($stmt);
        }
    }
}
