<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Hosting lifecycle foundation:
 *  - pricing_plans rows for hosting tiers (free/pro/premium) so the funnel
 *    can create real user_subscriptions rows on payment (slug prefix
 *    'hosting-' keeps them distinct from legacy care plans and hidden
 *    from legacy plan pickers via is_active = 0)
 *  - users.stripe_subscription_id — quick lookup for cancel/downgrade
 *  - domain_requests — queued infra ops (cPanel subdomain / addon-domain
 *    create+delete) drained by `spark domains:process`
 */
class HostingSubscriptions extends Migration
{
    public function up()
    {
        // ------------------------------------------------ pricing_plans ----
        $now    = date('Y-m-d H:i:s');
        $tiers  = [
            ['slug' => 'hosting-free',    'name' => 'Starter Hosting', 'price' => 0],
            ['slug' => 'hosting-pro',     'name' => 'Pro Hosting',     'price' => 19],
            ['slug' => 'hosting-premium', 'name' => 'Premium Hosting', 'price' => 49],
        ];
        foreach ($tiers as $t) {
            $exists = $this->db->table('pricing_plans')->where('slug', $t['slug'])->countAllResults();
            if ($exists === 0) {
                $this->db->table('pricing_plans')->insert([
                    'slug'          => $t['slug'],
                    'name'          => $t['name'],
                    'price'         => $t['price'],
                    'billing_cycle' => 'monthly',
                    'description'   => 'Hosting tier created by funnel checkout',
                    'is_active'     => 0, // internal plan — not shown in pickers
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }

        // --------------------------------------------------- users cols ----
        $userCols = array_column($this->db->getFieldData('users'), 'name');
        if (! in_array('stripe_subscription_id', $userCols, true)) {
            $this->forge->addColumn('users', [
                'stripe_subscription_id' => [
                    'type' => 'VARCHAR', 'constraint' => 100, 'null' => true,
                    'after' => 'stripe_customer_id',
                ],
            ]);
        }

        // ----------------------------------------------- domain_requests ---
        if (! $this->db->tableExists('domain_requests')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'user_id'    => ['type' => 'INT', 'constraint' => 11],
                'kind'       => ['type' => 'ENUM', 'constraint' => ['subdomain', 'domain'], 'default' => 'subdomain'],
                'host'       => ['type' => 'VARCHAR', 'constraint' => 255],
                'action'     => ['type' => 'ENUM', 'constraint' => ['create', 'delete'], 'default' => 'create'],
                'status'     => ['type' => 'ENUM', 'constraint' => ['pending', 'done', 'failed'], 'default' => 'pending'],
                'detail'     => ['type' => 'TEXT', 'null' => true],
                'attempted_at' => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['status', 'action']);
            $this->forge->addKey('host');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('domain_requests', true);
        }
    }

    public function down()
    {
        // Forward-only: no drops.
    }
}
