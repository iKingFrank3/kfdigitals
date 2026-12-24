<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Nothing bills at the old recurring add-on prices — the legacy feature
 * add-ons (chatbot $29/mo, ecommerce $19/mo, admin-booking $15/mo, etc.)
 * are all is_active=0 but still carry price/billing_cycle that a stray
 * query or VA could quote. Zero them out so the catalog can never
 * resurrect a retired price. Idempotent, forward-only (retired prices
 * are not restored on rollback — there is nothing accurate to restore).
 */
class RetiredAddonPriceCleanup extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('addons')) {
            return;
        }
        $this->db->table('addons')->where('is_active', 0)->update([
            'price'         => 0,
            'billing_cycle' => 'one-time',
        ]);
    }

    public function down()
    {
        // Retired rows must not regain prices — intentionally empty.
    }
}
