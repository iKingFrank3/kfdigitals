<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * VA-issued client access for site_drafts:
 *  - access_code        short public ID ("KF-7H3K") for /my-site login
 *  - access_pass_hash   hashed 6-digit passcode
 *  - promo              VA-attached promo ('pct10_onetime'|'hosting_month_free')
 *  - promo_by_staff_id  who attached it (audit convenience)
 *  - access_sent_at     when credentials were issued
 * Additive, forward-only (no down()).
 */
class SiteDraftAccess extends Migration
{
    public function up()
    {
        $this->forge->addColumn('site_drafts', [
            'access_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 12,
                'null'       => true,
                'unique'     => true,
                'after'      => 'code',
            ],
            'access_pass_hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'access_code',
            ],
            'promo' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'after'      => 'access_pass_hash',
            ],
            'promo_by_staff_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'promo',
            ],
            'access_sent_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'promo_by_staff_id',
            ],
        ]);
    }

    public function down()
    {
        // Forward-only.
    }
}
