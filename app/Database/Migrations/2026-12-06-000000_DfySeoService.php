<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Done-for-you SEO service.
 *
 *  - addons row `dfy-seo`: $149 landing / $249 full-site, one-time.
 *    Copy is deliberately honest — deliverables, never ranking promises.
 *  - service_purchases.fulfillment_json: staff checklist state for DFY
 *    SEO jobs (which deliverables are actually done). The 'done' status
 *    transition is gated on it in Staff\ServicesController.
 *
 * Both steps are insert-or-update / fieldExists-guarded.
 */
class DfySeoService extends Migration
{
    public function up(): void
    {
        $row = [
            'slug'                => 'dfy-seo',
            'kind'                => 'service',
            'name'                => 'Done-for-you SEO',
            'description'         => 'We write your page titles and descriptions, fill photo alt text and service prices, set up Search Console and analytics, match your details to your Google Business Profile, and hand you a review routine. No ranking promises — the basics, done properly.',
            'price'               => 149.00,
            'price_cents_landing' => 14900,
            'price_cents_full'    => 24900,
            'billing_cycle'       => 'one-time',
            'is_active'           => 1,
            'sort_order'          => 4,
        ];
        if ($this->db->tableExists('addons')) {
            if ($this->db->table('addons')->where('slug', 'dfy-seo')->countAllResults()) {
                $this->db->table('addons')->where('slug', 'dfy-seo')->update($row);
            } else {
                $this->db->table('addons')->insert($row);
            }
        }

        if ($this->db->tableExists('service_purchases')
            && ! $this->db->fieldExists('fulfillment_json', 'service_purchases')) {
            $this->forge->addColumn('service_purchases', [
                'fulfillment_json' => ['type' => 'TEXT', 'null' => true, 'after' => 'intake_at'],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('service_purchases')
            && $this->db->fieldExists('fulfillment_json', 'service_purchases')) {
            $this->forge->dropColumn('service_purchases', 'fulfillment_json');
        }
        if ($this->db->tableExists('addons')) {
            $this->db->table('addons')->where('slug', 'dfy-seo')->delete();
        }
    }
}
