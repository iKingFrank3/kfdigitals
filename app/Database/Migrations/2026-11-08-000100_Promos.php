<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Customer-entered promo codes.
 *
 *  promos             staff-managed codes customers type at checkout
 *                     (code → kind + value; active window; optional use cap)
 *  promo_redemptions  one row per paid checkout that used a code —
 *                     keyed by stripe_session_id so webhook retries are
 *                     exactly-once
 *
 * site_drafts.promo is NOT touched: it keeps holding "the promo on this
 * draft" — now a customer-entered code instead of a VA-attached kind.
 * Legacy kinds ('pct10_onetime'|'hosting_month_free') still resolve via
 * PromoService::PROMOS so existing drafts keep working.
 *
 * Seeded codes are random and unguessable — predictable codes invite
 * brute-forcing the checkout field. Mint more via `php spark promo:make`.
 * Additive, forward-only (no down()).
 */
class Promos extends Migration
{
    public function up()
    {
        // site_drafts.promo was sized for VA kinds (≤20 chars) — customer
        // codes can be longer, so widen it to match promos.code.
        if ($this->db->fieldExists('promo', 'site_drafts')) {
            $this->forge->modifyColumn('site_drafts', [
                'promo' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                    'null'       => true,
                ],
            ]);
        }

        // -------------------------------------------------------------
        // promos
        // -------------------------------------------------------------
        if (! $this->db->tableExists('promos')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'code' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                ],
                // percent_onetime | fixed_onetime | trial_days
                'kind' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                ],
                // percent int, cents int, or trial days int
                'value' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'label' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                ],
                'is_active' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                ],
                'starts_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'expires_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'max_uses' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true, // NULL = unlimited
                ],
                'uses_count' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('code');
            $this->forge->createTable('promos', true);
        }

        // -------------------------------------------------------------
        // promo_redemptions — paid-use audit (never blocks provisioning)
        // -------------------------------------------------------------
        if (! $this->db->tableExists('promo_redemptions')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'promo_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'draft_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'stripe_session_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                ],
                'discount_cents' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('stripe_session_id');
            $this->forge->createTable('promo_redemptions', true);
        }

        // -------------------------------------------------------------
        // Seed launch codes — random so they can't be guessed. Covers the
        // two legacy behaviors: 10% off one-time charges, 30-day hosting
        // trial. One per environment is enough; mint more via promo:make.
        // -------------------------------------------------------------
        if ($this->db->table('promos')->countAllResults() === 0) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('promos')->insertBatch([
                [
                    'code'       => \App\Services\PromoService::newCode(),
                    'kind'       => 'percent_onetime',
                    'value'      => 10,
                    'label'      => '10% off your website',
                    'is_active'  => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code'       => \App\Services\PromoService::newCode(),
                    'kind'       => 'trial_days',
                    'value'      => 30,
                    'label'      => '1st month of hosting free',
                    'is_active'  => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    public function down()
    {
        // Forward-only.
    }
}
