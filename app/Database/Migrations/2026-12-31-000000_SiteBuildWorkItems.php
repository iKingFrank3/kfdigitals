<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Staff consolidation: site-build work moves from the retired
 * production_tasks queue into growth_work_items — the type enum gains
 * 'site_build' so WebsitePackageFulfillment/CheckoutController can
 * enqueue builds on the shared staff queue.
 */
class SiteBuildWorkItems extends Migration
{
    private const ENUM = "'market_validation','evidence_verification','sourcing_followup','provider_recruitment','lead_matching','highticket_sales','rental_management','renewal','seo_recommendation','cro_recommendation','copy_sale','site_build'";

    public function up()
    {
        $col = $this->db->query("SHOW COLUMNS FROM growth_work_items LIKE 'type'")->getRowArray();
        if ($col && strpos((string) $col['Type'], 'site_build') === false) {
            $this->db->query('ALTER TABLE growth_work_items
                MODIFY COLUMN type ENUM(' . self::ENUM . ") NOT NULL");
        }
    }

    public function down()
    {
        // Rows written as site_build must drain first — otherwise the
        // narrower enum silently coerces them to ''.
        $this->db->query("DELETE FROM growth_work_items WHERE type = 'site_build'");
        $this->db->query("ALTER TABLE growth_work_items
            MODIFY COLUMN type ENUM('market_validation','evidence_verification','sourcing_followup','provider_recruitment','lead_matching','highticket_sales','rental_management','renewal','seo_recommendation','cro_recommendation','copy_sale') NOT NULL");
    }
}
