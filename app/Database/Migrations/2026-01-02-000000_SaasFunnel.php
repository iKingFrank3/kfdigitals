<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * SaaS funnel foundation:
 *  - site_drafts:      progressive /create/{code} builder state
 *  - funnel_events:    step/event log for remarketing + analytics
 *  - template_prices:  one-time price per template (replaces hardcoded $ tables)
 *  - hosting_plans:    free/pro/premium tiers (replaces care plans)
 *  - leads:            funnel_stage, source, UTM, marketing_consent, last_seen_at
 *  - addons:           repriced to market (chatbot 29, booking 15, store 19)
 *  - pricing_plans:    legacy care tiers deactivated (no deletes, forward-only)
 */
class SaasFunnel extends Migration
{
    public function up()
    {
        // ---------------------------------------------------------- drafts --
        if (! $this->db->tableExists('site_drafts')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'code'        => ['type' => 'VARCHAR', 'constraint' => 16],
                'template_id' => ['type' => 'INT', 'constraint' => 11],
                'content'     => ['type' => 'LONGTEXT', 'null' => true],
                'step'        => ['type' => 'TINYINT', 'constraint' => 3, 'default' => 0],
                'lead_id'     => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'email'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'save_token'  => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
                'hosting_tier'=> ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'free'],
                'addons'      => ['type' => 'TEXT', 'null' => true],
                'web_address' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'utm'         => ['type' => 'TEXT', 'null' => true],
                'status'      => ['type' => 'ENUM', 'constraint' => ['active','saved','checkout','paid','expired','abandoned'], 'default' => 'active'],
                'expires_at'  => ['type' => 'DATETIME', 'null' => true],
                'created_at'  => ['type' => 'DATETIME'],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('code');
            $this->forge->addKey('lead_id');
            $this->forge->addKey('status');
            $this->forge->addKey('expires_at');
            $this->forge->addForeignKey('template_id', 'templates', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('lead_id', 'leads', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('site_drafts', true);
        }

        // ---------------------------------------------------------- events --
        if (! $this->db->tableExists('funnel_events')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'draft_id'   => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'lead_id'    => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'event'      => ['type' => 'VARCHAR', 'constraint' => 50],
                'step'       => ['type' => 'TINYINT', 'constraint' => 3, 'null' => true],
                'meta'       => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['draft_id', 'event']);
            $this->forge->addKey('lead_id');
            $this->forge->addKey('created_at');
            $this->forge->addForeignKey('draft_id', 'site_drafts', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('funnel_events', true);
        }

        // ------------------------------------------------- template_prices --
        if (! $this->db->tableExists('template_prices')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'template_id' => ['type' => 'INT', 'constraint' => 11],
                'price_cents' => ['type' => 'INT', 'constraint' => 11],
                'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'  => ['type' => 'DATETIME'],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('template_id');
            $this->forge->addForeignKey('template_id', 'templates', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('template_prices', true);

            // Seed: tier assignment from the agreed pricing matrix (cents).
            $tiers = [
                'starter'              => [14900, 39900],
                'hvac'                 => [19900, 49900],
                'autoshop'             => [19900, 49900],
                'hairstylist'          => [19900, 49900],
                'lawyers'              => [24900, 59900],
                'ecommerce'            => [24900, 59900],
                'hvac-luxury'          => [29900, 79900],
                'lawyers-prestige'     => [29900, 79900],
            ];
            $rows = $this->db->table('templates')->select('id, slug, template_type')->get()->getResultArray();
            $now  = date('Y-m-d H:i:s');
            foreach ($rows as $t) {
                $baseSlug = preg_replace('/-full$/', '', $t['slug']);
                $tier     = $tiers[$baseSlug] ?? [19900, 49900]; // sensible default
                $cents    = $t['template_type'] === 'full-site' ? $tier[1] : $tier[0];
                $this->db->table('template_prices')->insert([
                    'template_id' => $t['id'],
                    'price_cents' => $cents,
                    'created_at'  => $now,
                ]);
            }
        }

        // -------------------------------------------------- hosting_plans --
        if (! $this->db->tableExists('hosting_plans')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'slug'          => ['type' => 'VARCHAR', 'constraint' => 50],
                'name'          => ['type' => 'VARCHAR', 'constraint' => 100],
                'price_cents'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'address_type'  => ['type' => 'ENUM', 'constraint' => ['path','subdomain','domain'], 'default' => 'path'],
                'has_badge'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'description'   => ['type' => 'TEXT', 'null' => true],
                'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'sort_order'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'created_at'    => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('slug');
            $this->forge->createTable('hosting_plans', true);

            $now = date('Y-m-d H:i:s');
            $this->db->table('hosting_plans')->insertBatch([
                ['slug' => 'free',    'name' => 'Starter',  'price_cents' => 0,    'address_type' => 'path',      'has_badge' => 1, 'sort_order' => 0,
                 'description' => 'kfdigitals.com/yourname — KF badge, basic hosting', 'created_at' => $now],
                ['slug' => 'pro',     'name' => 'Pro',      'price_cents' => 1900, 'address_type' => 'subdomain', 'has_badge' => 0, 'sort_order' => 1,
                 'description' => 'yourname.kfdigitals.com — no badge, backups, SSL', 'created_at' => $now],
                ['slug' => 'premium', 'name' => 'Premium',  'price_cents' => 4900, 'address_type' => 'domain',    'has_badge' => 0, 'sort_order' => 2,
                 'description' => 'your own domain, registered & hosted for you — white-label, priority support', 'created_at' => $now],
            ]);
        }

        // ------------------------------------------------- leads columns --
        $newCols = [
            'source'            => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'after' => 'lead_score'],
            'funnel_stage'      => ['type' => 'ENUM', 'constraint' => ['visitor','draft','saved','contact','checkout','won','abandoned'], 'null' => true, 'after' => 'source'],
            'utm_source'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'funnel_stage'],
            'utm_medium'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'utm_source'],
            'utm_campaign'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'utm_medium'],
            'marketing_consent' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'utm_campaign'],
            'last_seen_at'      => ['type' => 'DATETIME', 'null' => true, 'after' => 'marketing_consent'],
        ];
        $existing = array_column($this->db->getFieldData('leads'), 'name');
        $toAdd    = array_diff_key($newCols, array_flip($existing));
        if ($toAdd) {
            $this->forge->addColumn('leads', $toAdd);
            $this->db->query('ALTER TABLE `leads` ADD INDEX `idx_funnel_stage` (`funnel_stage`)');
        }

        // ------------------------------------------------ users tier col ---
        $userCols = array_column($this->db->getFieldData('users'), 'name');
        if (! in_array('hosting_tier', $userCols, true)) {
            $this->forge->addColumn('users', [
                'hosting_tier' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'free', 'after' => 'role'],
            ]);
        }

        // ------------------------------------------------ addons repricing --
        // Market-aligned prices; only touch the slugs we actively sell.
        $reprices = [
            'chatbot'           => 29.00,
            'admin-booking'     => 15.00,
            'ecommerce'         => 19.00,
            'web-setup-fee'     => 79.00, // "we load your content" — replaces setup+consult
        ];
        foreach ($reprices as $slug => $price) {
            $this->db->table('addons')->where('slug', $slug)->update(['price' => $price]);
        }
        // Retire the consultation add-on (superseded by setup fee) and blog stays free.
        $this->db->table('addons')->where('slug', 'web-consultation')->update(['is_active' => 0]);

        // ------------------------------------- retire legacy care plans ----
        $this->db->table('pricing_plans')
            ->whereIn('slug', ['essential', 'growth', 'pro'])
            ->update(['is_active' => 0]);
    }

    public function down()
    {
        // Forward-only policy: never drop data or reactivate retired pricing
        // automatically. Manual reversal only.
    }
}
