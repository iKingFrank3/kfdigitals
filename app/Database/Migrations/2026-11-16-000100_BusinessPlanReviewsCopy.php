<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * QA #17: the Business plan card said "reviews widget coming soon" while
 * the builder already offers a Reviews step — the copy contradicted the
 * product. Reviews on the rendered site are a template section (no plan
 * gate), so the reviews callout is dropped from the description entirely.
 */
class BusinessPlanReviewsCopy extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('hosting_plans')) {
            return;
        }
        $this->db->table('hosting_plans')->where('slug', 'business')
            ->update(['description' => 'you.kfdigitals.com — email lead alerts, booking, shop & blog']);
    }

    public function down()
    {
        if (! $this->db->tableExists('hosting_plans')) {
            return;
        }
        $this->db->table('hosting_plans')->where('slug', 'business')
            ->update(['description' => 'you.kfdigitals.com — email lead alerts, booking, shop & blog · reviews widget coming soon']);
    }
}
