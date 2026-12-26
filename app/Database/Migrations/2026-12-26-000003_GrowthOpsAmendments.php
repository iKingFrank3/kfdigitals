<?php

namespace App\Database\Migrations;

use App\Database\SqlReplay;
use CodeIgniter\Database\Migration;

/**
 * Growth platform: durable execution, budgets, attributed expenses (v1 section 7)
 * plus the active amendment tables S1.1-S1.9, the SEO/CRO `kind` discriminator
 * columns (S1.10), and seeded default-OFF feature flags.
 */
class GrowthOpsAmendments extends Migration
{
    /** Canonical growth feature flags — all OFF by default. */
    private const FLAG_KEYS = [
        'growth.research',
        'growth.assets',
        'growth.providers',
        'growth.consumer_leads',
        'growth.commerce',
        'growth.leasing',
        'growth.seo',
        'growth.cro',
        'growth.expansion',
        'growth.monetization',
        'growth.work_queue',
        'growth.budgets',
    ];

    public function up()
    {
        foreach (['ops.sql', 'amendments.sql'] as $name) {
            $file = APPPATH . 'Database/schema/growth/' . $name;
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
        }

        $this->db->dataCache = [];

        $this->addKindColumns();
        $this->seedFlags();
    }

    /**
     * S1.10: additive `kind` discriminator on seo_recommendations/seo_experiments.
     * Guarded per-column so re-runs are no-ops.
     */
    private function addKindColumns(): void
    {
        foreach (['seo_recommendations', 'seo_experiments'] as $table) {
            $existing = array_map('strtolower', $this->db->getFieldNames($table));
            if (! in_array('kind', $existing, true)) {
                $this->db->query("ALTER TABLE {$table} ADD COLUMN kind ENUM('seo','cro') NOT NULL DEFAULT 'seo'");
            }
        }
    }

    private function seedFlags(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        foreach (self::FLAG_KEYS as $key) {
            $exists = $this->db->table('growth_feature_flags')->where('flag_key', $key)->countAllResults();
            if (! $exists) {
                $this->db->table('growth_feature_flags')->insert([
                    'flag_key'   => $key,
                    'enabled'    => 0,
                    'updated_by' => null,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down()
    {
        // Additive-only contract: rollback = disable flags + revert code.
    }
}
