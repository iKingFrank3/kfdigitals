<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 3 — registers the internal `market-neutral` template used by
 * KF-operated market assets.
 *
 * Deliberately inserted with is_active = 0: the customer funnel gallery
 * and template pickers filter on is_active = 1, so this row can never be
 * sold or selected by a self-service customer. Market assets reference
 * the row directly by id through the staff publisher workflow, which
 * does not consult is_active.
 *
 * Idempotent: re-running converges on exactly one row with slug
 * 'market-neutral'.
 */
class MarketNeutralTemplate extends Migration
{
    public function up()
    {
        $exists = $this->db->table('templates')->where('slug', 'market-neutral')->countAllResults();
        if ($exists) {
            return;
        }

        $industry = $this->db->table('industries')->where('slug', 'starter')->get()->getRowArray();
        $now = gmdate('Y-m-d H:i:s');

        $this->db->table('templates')->insert([
            'industry_id'    => (int) ($industry['id'] ?? 8),
            'name'           => 'Market Neutral (Internal)',
            'slug'           => 'market-neutral',
            'template_type'  => 'landing-page',
            'description'    => 'Internal KF-operated market asset template — never offered in the customer funnel.',
            'thumbnail_url'  => '',
            'base_content'   => '{}',
            'default_colors' => '{}',
            'is_active'      => 0,
            'is_featured'    => 0,
            'sort_order'     => 999,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
    }

    public function down()
    {
        // Additive-only contract: the row is inert (is_active=0) and market
        // assets may reference it — never delete rows out from under FKs.
    }
}
