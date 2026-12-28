<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 8: managed_seo is a monthly Stripe subscription, so the order
 * must retain the subscription id (not just session/payment-intent) for
 * invoice.paid renewals and customer.subscription.deleted entitlement
 * revocation. Additive, guarded, re-runnable.
 */
class GrowthSeoSubscription extends Migration
{
    public function up()
    {
        $cols = array_map('strtolower', $this->db->getFieldNames('growth_orders'));
        if (! in_array('stripe_subscription_id', $cols, true)) {
            $this->db->query("ALTER TABLE growth_orders
                ADD COLUMN stripe_subscription_id VARCHAR(255) NULL AFTER stripe_customer_id,
                ADD UNIQUE KEY uq_growth_orders_subscription (stripe_subscription_id)");
        }
    }

    public function down()
    {
        $cols = array_map('strtolower', $this->db->getFieldNames('growth_orders'));
        if (in_array('stripe_subscription_id', $cols, true)) {
            $this->db->query("ALTER TABLE growth_orders
                DROP INDEX uq_growth_orders_subscription,
                DROP COLUMN stripe_subscription_id");
        }
    }
}
