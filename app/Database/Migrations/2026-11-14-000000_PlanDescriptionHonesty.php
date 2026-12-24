<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Plan-card copy honesty — hosting_plans.description feeds every plan card
 * (engine builder, legacy builders, account/plan). Mark features that are
 * granted by the plan but not yet shipped as "coming soon" so the cards
 * stay truthful (SMS alerts, reviews widget, business email, priority
 * support have no implementation yet; email alerts, booking, chat,
 * blog/shop do). Idempotent string updates, forward-only.
 */
class PlanDescriptionHonesty extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('hosting_plans')) {
            return;
        }
        $desc = [
            'starter'  => 'kfdigitals.com/you — KF badge, lead inbox',
            'business' => 'you.kfdigitals.com — email lead alerts, booking, shop & blog · reviews widget coming soon',
            'pro'      => 'We register your domain — AI chat included · business email & priority support coming soon',
        ];
        foreach ($desc as $slug => $d) {
            $this->db->table('hosting_plans')->where('slug', $slug)
                ->update(['description' => $d]);
        }
    }

    public function down()
    {
        // Descriptions are copy — no revert needed.
    }
}
