<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * DraftModel::setSelection() passed the posted plan through
 * SiteFeatures::planSlug(), so every buyer who picked the new Pro plan
 * had their draft saved as plan='business' (legacy 'pro' aliases to
 * 'business') — and was quoted/charged Business pricing at checkout.
 *
 * Those drafts are identifiable: saveEngineSelection writes hosting_tier
 * from the NEW slug ('pro' → 'premium'), so a row with
 * plan='business' + hosting_tier='premium' means the buyer chose Pro.
 * Flip just those rows back to 'pro'. Paid rows are left untouched — a
 * completed Business payment is honored as purchased.
 */
class RestoreMisstoredProPlan extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('site_drafts')) {
            return;
        }
        $this->db->table('site_drafts')
            ->where('plan', 'business')
            ->where('hosting_tier', 'premium')
            ->whereNotIn('status', ['paid', 'live'])
            ->update(['plan' => 'pro']);
    }

    public function down()
    {
        $this->db->table('site_drafts')
            ->where('plan', 'pro')
            ->where('hosting_tier', 'premium')
            ->whereNotIn('status', ['paid', 'live'])
            ->update(['plan' => 'business']);
    }
}
