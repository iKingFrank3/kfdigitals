<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Market pipeline events — the conversion-tracking record for P2.5.
 *
 * Every market lifecycle transition writes one row (recorded upstream in
 * MarketRegistry::transition, the single mutation point). Conversion
 * funnels, time-in-stage and stall detection are derived from these rows —
 * never from mutable current-status snapshots.
 *
 * ON DELETE CASCADE exists only for test fixture hygiene; production never
 * deletes markets (terminal status is 'retired').
 */
class GrowthMarketPipeline extends Migration
{
    public function up()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS=0');
        try {
            $this->db->query("CREATE TABLE IF NOT EXISTS market_pipeline_events (
              id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              market_id BIGINT UNSIGNED NOT NULL,
              from_status VARCHAR(20) NULL,
              to_status VARCHAR(20) NOT NULL,
              actor_id INT NULL,
              reason VARCHAR(500) NULL,
              occurred_at DATETIME NOT NULL,
              FOREIGN KEY (market_id) REFERENCES markets(id) ON DELETE CASCADE,
              INDEX (market_id, occurred_at),
              INDEX (to_status, occurred_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } finally {
            $this->db->query('SET FOREIGN_KEY_CHECKS=1');
        }
        $this->db->resetDataCache();
    }

    public function down()
    {
        // Additive-only rollback discipline: preserve data.
    }
}
