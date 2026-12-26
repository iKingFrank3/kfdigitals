<?php

namespace App\Database\Migrations;

use App\Database\SqlReplay;
use CodeIgniter\Database\Migration;

/**
 * Growth platform: KF-owned assets, host registry, commerce.
 * Replays docs/growth/SCHEMA.md section 4 DDL verbatim from commerce.sql,
 * then applies the additive stripe_events growth-processing columns
 * (guarded per-column for upgrade-path safety on existing databases).
 */
class GrowthAssetsCommerce extends Migration
{
    public function up()
    {
        $file = APPPATH . 'Database/schema/growth/commerce.sql';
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

        $this->addStripeEventGrowthColumns();
    }

    /**
     * Contract section 4 ALTER on stripe_events, applied additively with
     * per-column existence guards so re-runs on migrated databases are no-ops.
     * Old rows default to growth_processing_state='legacy', preserving
     * legacy dedupe behavior after code rollback.
     */
    private function addStripeEventGrowthColumns(): void
    {
        if (! $this->db->tableExists('stripe_events')) {
            throw new \RuntimeException('stripe_events missing — run base migrations first');
        }

        $existing = array_map('strtolower', $this->db->getFieldNames('stripe_events'));

        $columns = [
            'growth_order_id'         => 'BIGINT UNSIGNED NULL',
            'growth_object_id'        => 'VARCHAR(255) NULL',
            'growth_processing_state' => "ENUM('legacy','received','processing','done','retry','dead') NOT NULL DEFAULT 'legacy'",
            'growth_attempts'         => 'SMALLINT UNSIGNED NOT NULL DEFAULT 0',
            'growth_lock_token'       => 'CHAR(64) NULL',
            'growth_locked_until'     => 'DATETIME NULL',
            'growth_next_attempt_at'  => 'DATETIME NULL',
            'growth_processed_at'     => 'DATETIME NULL',
            'growth_error_code'       => 'VARCHAR(100) NULL',
        ];

        foreach ($columns as $name => $definition) {
            if (! in_array(strtolower($name), $existing, true)) {
                $this->db->query("ALTER TABLE stripe_events ADD COLUMN {$name} {$definition}");
            }
        }

        $indexes = array_map(
            static fn (array $row): string => strtolower((string) $row['Key_name']),
            $this->db->query('SHOW INDEX FROM stripe_events')->getResultArray()
        );
        if (! in_array('idx_growth_event_replay', $indexes, true)) {
            $this->db->query('ALTER TABLE stripe_events ADD INDEX idx_growth_event_replay (growth_processing_state,growth_next_attempt_at)');
        }

        $fks = array_map(
            static fn (array $row): string => strtolower((string) $row['CONSTRAINT_NAME']),
            $this->db->query(
                "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stripe_events' AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
            )->getResultArray()
        );
        if (! in_array('fk_stripe_growth_order', $fks, true)) {
            $this->db->query('ALTER TABLE stripe_events ADD CONSTRAINT fk_stripe_growth_order FOREIGN KEY (growth_order_id) REFERENCES growth_orders(id)');
        }
    }

    public function down()
    {
        // Additive-only contract: rollback = disable flags + revert code.
    }
}
