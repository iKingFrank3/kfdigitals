<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * T2.2: drafts record the address class explicitly — 'path' (legacy
 * kfdigitals.com/you usernames, grandfathered), 'subdomain' (legacy),
 * or 'domain' (customer-owned or assisted-purchase domain). Needed
 * because dotted old usernames are indistinguishable from domains
 * by format alone.
 */
class DraftAddressKind extends Migration
{
    public function up()
    {
        $cols = array_map('strtolower', $this->db->getFieldNames('site_drafts'));
        if (! in_array('address_kind', $cols, true)) {
            $this->db->query("ALTER TABLE site_drafts
                ADD COLUMN address_kind ENUM('path','subdomain','domain') NULL AFTER web_address");
        }
    }

    public function down()
    {
        $cols = array_map('strtolower', $this->db->getFieldNames('site_drafts'));
        if (in_array('address_kind', $cols, true)) {
            $this->db->query("ALTER TABLE site_drafts DROP COLUMN address_kind");
        }
    }
}
