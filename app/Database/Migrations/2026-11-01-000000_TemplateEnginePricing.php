<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Template-system rebuild — pricing model swap + pilot template lineup.
 *
 *  - hosting_plans  → plans: yearly_price_cents + features JSON;
 *                     rows renamed starter/business/pro per the new matrix
 *                     (legacy slugs free/pro/premium kept as aliases off).
 *  - template_prices → repriced: standard $199/$499, premium $299/$599.
 *  - addons         → services: kind + price_cents_landing/full;
 *                     feature add-ons (chatbot, booking, ecommerce, blog,
 *                     web-setup-fee, web-consultation) deactivated — features
 *                     are bundled in plans now, services are one-time only.
 *  - templates      → pilot slugs renamed to the new lineup names.
 *  - site_drafts    → plan, billing_cycle, services columns.
 *  - user_templates → plan, billing_cycle, opt_ins, purchased_services.
 *  - pricing_plans  → hosting-* rows re-slugged to the new plan slugs.
 *
 * Forward-only (no drops), all guards idempotent.
 */
class TemplateEnginePricing extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        // ------------------------------------------------ hosting_plans ----
        $cols = array_column($this->db->getFieldData('hosting_plans'), 'name');
        $add  = [];
        if (! in_array('yearly_price_cents', $cols, true)) {
            $add['yearly_price_cents'] = ['type' => 'INT', 'constraint' => 11, 'null' => true, 'after' => 'price_cents'];
        }
        if (! in_array('features', $cols, true)) {
            $add['features'] = ['type' => 'TEXT', 'null' => true, 'after' => 'has_badge'];
        }
        if ($add) {
            $this->forge->addColumn('hosting_plans', $add);
        }

        // New plan matrix (yearly = 2 months free). Old slugs are renamed
        // in place so user rows keyed by slug keep working via SiteFeatures
        // normalization (free→starter, pro→business, premium→pro).
        $plans = [
            'free' => [
                'slug' => 'starter', 'name' => 'Starter', 'price_cents' => 0,
                'yearly_price_cents' => 0, 'address_type' => 'path', 'has_badge' => 1,
                'sort_order' => 0,
                'features' => json_encode(['lead_inbox']),
                'description' => 'kfdigitals.com/you — KF badge, lead inbox',
            ],
            'pro' => [
                'slug' => 'business', 'name' => 'Business', 'price_cents' => 2900,
                'yearly_price_cents' => 29000, 'address_type' => 'subdomain', 'has_badge' => 0,
                'sort_order' => 1,
                'features' => json_encode(['lead_inbox', 'lead_alerts', 'booking', 'reviews_widget', 'blog', 'shop']),
                'description' => 'you.kfdigitals.com or your own domain — SMS+email alerts, booking, reviews widget',
            ],
            'premium' => [
                'slug' => 'pro', 'name' => 'Pro', 'price_cents' => 5900,
                'yearly_price_cents' => 59000, 'address_type' => 'domain', 'has_badge' => 0,
                'sort_order' => 2,
                'features' => json_encode(['lead_inbox', 'lead_alerts', 'booking', 'reviews_widget', 'chat', 'business_email', 'priority_support', 'blog', 'shop']),
                'description' => 'We register your domain — AI chat, business email, priority support',
            ],
        ];
        foreach ($plans as $oldSlug => $row) {
            $exists = $this->db->table('hosting_plans')->where('slug', $row['slug'])->countAllResults();
            if ($exists) {
                $this->db->table('hosting_plans')->where('slug', $row['slug'])->update($row);
            } elseif ($this->db->table('hosting_plans')->where('slug', $oldSlug)->countAllResults()) {
                $this->db->table('hosting_plans')->where('slug', $oldSlug)->update($row);
            } else {
                $this->db->table('hosting_plans')->insert($row + ['is_active' => 1, 'created_at' => $now]);
            }
        }

        // ------------------------------------------------- template_prices --
        // New matrix: standard lines $199/$499, premium lines $299/$599.
        $priceTiers = [
            // standard lines
            'hvac' => [19900, 49900],
            'hairstylist' => [19900, 49900],
            'autoshop' => [19900, 49900],
            'ecommerce' => [19900, 49900],
            'starter' => [19900, 49900],
            'lawyers' => [19900, 49900],
            // premium lines
            'hvac-luxury' => [29900, 59900],
            'lawyers-prestige' => [29900, 59900],
        ];
        $rows = $this->db->table('templates')->select('id, slug, template_type')->get()->getResultArray();
        foreach ($rows as $t) {
            $baseSlug = preg_replace('/-full$/', '', $t['slug']);
            $tier = $priceTiers[$baseSlug] ?? null;
            if ($tier === null) {
                continue;
            }
            $cents = $t['template_type'] === 'full-site' ? $tier[1] : $tier[0];
            $this->db->table('template_prices')->where('template_id', $t['id'])
                ->update(['price_cents' => $cents, 'updated_at' => $now]);
        }

        // -------------------------------------------------- pilot renames --
        // HVAC pilot templates take their new lineup names AND slugs — the
        // template engine detects manifests by templates.slug === theme dir.
        // Other industries are renamed when their manifests land (phase 3).
        $renames = [
            'hvac'             => ['comfort-pro',        'Comfort Pro',  'Bold, urgent HVAC site — 24/7 service CTAs and upfront-trust copy.'],
            'hvac-full'        => ['comfort-pro-full',   'Comfort Pro',  'Bold, urgent HVAC site — 24/7 service CTAs and upfront-trust copy.'],
            'hvac-luxury'      => ['climate-luxe',       'Climate Luxe', 'Premium HVAC — dark, refined design for high-end homes.'],
            'hvac-luxury-full' => ['climate-luxe-full',  'Climate Luxe', 'Premium HVAC — dark, refined design for high-end homes.'],
        ];
        foreach ($renames as $oldSlug => [$newSlug, $name, $desc]) {
            if ($this->db->table('templates')->where('slug', $newSlug)->countAllResults()) {
                continue; // already renamed
            }
            $this->db->table('templates')->where('slug', $oldSlug)
                ->update(['slug' => $newSlug, 'name' => $name, 'description' => $desc]);
        }

        // ------------------------------------------------- addons→services --
        $aCols = array_column($this->db->getFieldData('addons'), 'name');
        $aAdd  = [];
        if (! in_array('kind', $aCols, true)) {
            $aAdd['kind'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'service', 'after' => 'slug'];
        }
        if (! in_array('price_cents_landing', $aCols, true)) {
            $aAdd['price_cents_landing'] = ['type' => 'INT', 'constraint' => 11, 'null' => true, 'after' => 'price'];
        }
        if (! in_array('price_cents_full', $aCols, true)) {
            $aAdd['price_cents_full'] = ['type' => 'INT', 'constraint' => 11, 'null' => true, 'after' => 'price_cents_landing'];
        }
        if ($aAdd) {
            $this->forge->addColumn('addons', $aAdd);
        }

        // Feature add-ons retire — features are bundled in plans.
        $this->db->table('addons')
            ->whereIn('slug', ['chatbot', 'admin-booking', 'ecommerce', 'blog', 'web-setup-fee', 'web-consultation'])
            ->update(['is_active' => 0]);

        // Done-for-you services (one-time; the only purchasable add-ons).
        $services = [
            [
                'slug' => 'dfy-content', 'kind' => 'service', 'name' => 'Content setup & copywriting',
                'description' => 'We write and load your text, services and photos.',
                'price' => 149.00, 'price_cents_landing' => 14900, 'price_cents_full' => 24900,
                'billing_cycle' => 'one-time', 'is_active' => 1, 'sort_order' => 1,
            ],
            [
                'slug' => 'dfy-brand', 'kind' => 'service', 'name' => 'Logo & brand kit',
                'description' => 'Logo plus colors and fonts matched to your template.',
                'price' => 149.00, 'price_cents_landing' => 14900, 'price_cents_full' => 14900,
                'billing_cycle' => 'one-time', 'is_active' => 1, 'sort_order' => 2,
            ],
            [
                'slug' => 'dfy-domain', 'kind' => 'service', 'name' => 'Domain + business email setup',
                'description' => 'We register or connect your domain and set up mailboxes. Included on Pro.',
                'price' => 49.00, 'price_cents_landing' => 4900, 'price_cents_full' => 4900,
                'billing_cycle' => 'one-time', 'is_active' => 1, 'sort_order' => 3,
            ],
        ];
        foreach ($services as $s) {
            if ($this->db->table('addons')->where('slug', $s['slug'])->countAllResults()) {
                $this->db->table('addons')->where('slug', $s['slug'])->update($s);
            } else {
                $this->db->table('addons')->insert($s);
            }
        }

        // ------------------------------------------------- site_drafts -----
        $dCols = array_column($this->db->getFieldData('site_drafts'), 'name');
        $dAdd  = [];
        if (! in_array('plan', $dCols, true)) {
            $dAdd['plan'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'starter', 'after' => 'hosting_tier'];
        }
        if (! in_array('billing_cycle', $dCols, true)) {
            $dAdd['billing_cycle'] = ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'monthly', 'after' => 'plan'];
        }
        if (! in_array('services', $dCols, true)) {
            $dAdd['services'] = ['type' => 'TEXT', 'null' => true, 'after' => 'addons'];
        }
        if ($dAdd) {
            $this->forge->addColumn('site_drafts', $dAdd);
        }

        // ---------------------------------------------- user_templates -----
        $uCols = array_column($this->db->getFieldData('user_templates'), 'name');
        $uAdd  = [];
        if (! in_array('plan', $uCols, true)) {
            $uAdd['plan'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'starter'];
        }
        if (! in_array('billing_cycle', $uCols, true)) {
            $uAdd['billing_cycle'] = ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'monthly'];
        }
        if (! in_array('opt_ins', $uCols, true)) {
            $uAdd['opt_ins'] = ['type' => 'TEXT', 'null' => true];
        }
        if (! in_array('purchased_services', $uCols, true)) {
            $uAdd['purchased_services'] = ['type' => 'TEXT', 'null' => true];
        }
        if ($uAdd) {
            $this->forge->addColumn('user_templates', $uAdd);
        }

        // ------------------------------------ pricing_plans hosting slugs --
        // Internal subscription rows track the new plan slugs.
        $reSlug = ['hosting-free' => 'hosting-starter', 'hosting-pro' => 'hosting-business', 'hosting-premium' => 'hosting-pro'];
        foreach ($reSlug as $old => $new) {
            if ($this->db->table('pricing_plans')->where('slug', $new)->countAllResults()) {
                continue;
            }
            $this->db->table('pricing_plans')->where('slug', $old)->update(['slug' => $new]);
        }
        // Ensure all three exist (fresh DBs).
        $seed = [
            'hosting-starter'  => ['Starter Hosting', 0],
            'hosting-business' => ['Business Hosting', 29],
            'hosting-pro'      => ['Pro Hosting', 59],
        ];
        foreach ($seed as $slug => [$name, $price]) {
            if (! $this->db->table('pricing_plans')->where('slug', $slug)->countAllResults()) {
                $this->db->table('pricing_plans')->insert([
                    'slug' => $slug, 'name' => $name, 'price' => $price,
                    'billing_cycle' => 'monthly', 'description' => 'Hosting tier created by funnel checkout',
                    'is_active' => 0, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down()
    {
        // Forward-only policy: no drops, no auto-reversal of repricing.
    }
}
