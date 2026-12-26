<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * CRM ↔ market linkage (P2.6) — additive market_id on the legacy leads
 * table. Research-approved markets flow into CRM prospects; the link row
 * lets conversion be tracked end-to-end (market → prospect → sale) while
 * the architecture requires lead states stay distinct from CRM rows.
 *
 * Additive and nullable: existing leads are untouched, no backfill needed,
 * and rollback preserves data by contract discipline.
 */
class GrowthCrmMarketLink extends Migration
{
    public function up()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS=0');
        try {
            if (! $this->db->fieldExists('market_id', 'leads')) {
                $this->db->query('ALTER TABLE leads ADD COLUMN market_id BIGINT UNSIGNED NULL AFTER parent_business_id, ADD INDEX idx_leads_market (market_id)');
            }
            // FK added separately — repeatable even if the column pre-existed.
            $fk = $this->db->query("SELECT COUNT(*) AS c FROM information_schema.TABLE_CONSTRAINTS
                WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'leads' AND CONSTRAINT_NAME = 'fk_leads_market'")->getRowArray();
            if ((int) ($fk['c'] ?? 0) === 0 && $this->db->tableExists('markets')) {
                $this->db->query('ALTER TABLE leads ADD CONSTRAINT fk_leads_market FOREIGN KEY (market_id) REFERENCES markets(id)');
            }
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
