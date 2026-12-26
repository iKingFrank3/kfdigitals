<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Forward fixes — schema gaps the ported code expects but the live
 * database never had. Every change is guarded by a column/table
 * existence check so it can run safely on staging and production.
 *
 * 1. checkout_logs table        (create_checkout_session.php / create_lead_and_checkout.php)
 * 2. paid_signups extra columns (webhook_handler.php / pages/signup.php)
 * 3. booking_settings.consultation_types_json (router.php booking-settings actions + templates)
 */
class ForwardFixes extends Migration
{
    public function up()
    {
        $db = $this->db;

        // ---------------------------------------------------------- 1 ------
        if (!$db->tableExists('checkout_logs')) {
            $db->simpleQuery("
                CREATE TABLE `checkout_logs` (
                  `id` int(11) NOT NULL AUTO_INCREMENT,
                  `template_id` varchar(50) DEFAULT NULL,
                  `care_plan_id` varchar(50) DEFAULT NULL,
                  `prospect_id` int(11) DEFAULT NULL,
                  `stripe_session_id` varchar(255) DEFAULT NULL,
                  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                  PRIMARY KEY (`id`),
                  KEY `idx_prospect` (`prospect_id`),
                  KEY `idx_session` (`stripe_session_id`(64))
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // ---------------------------------------------------------- 2 ------
        // Columns referenced by sales/api/webhook_handler.php INSERT and
        // sales/pages/signup.php SELECT/UPDATE that are missing on live.
        $paidSignupColumns = [
            'business_name'     => 'VARCHAR(255) DEFAULT NULL',
            'template_type'     => 'VARCHAR(50) DEFAULT NULL',
            'care_plan'         => 'VARCHAR(50) DEFAULT NULL',
            'amount_paid'       => 'DECIMAL(10,2) DEFAULT NULL',
            'stripe_session_id' => 'VARCHAR(255) DEFAULT NULL',
            'expires_at'        => 'DATETIME DEFAULT NULL',
            'is_used'           => 'TINYINT(1) NOT NULL DEFAULT 0',
            'used_at'           => 'DATETIME DEFAULT NULL',
            'phone'             => 'VARCHAR(50) DEFAULT NULL',
            'address'           => 'VARCHAR(500) DEFAULT NULL',
            'website'           => 'VARCHAR(255) DEFAULT NULL',
        ];

        $existing = array_column(
            $db->query("SHOW COLUMNS FROM `paid_signups`")->getResultArray(),
            'Field'
        );
        foreach ($paidSignupColumns as $name => $def) {
            if (!in_array($name, $existing, true)) {
                $db->simpleQuery("ALTER TABLE `paid_signups` ADD COLUMN `{$name}` {$def}");
            }
        }

        // ---------------------------------------------------------- 3 ------
        $cols = array_column(
            $db->query("SHOW COLUMNS FROM `booking_settings`")->getResultArray(),
            'Field'
        );
        if (!in_array('consultation_types_json', $cols, true)) {
            $db->simpleQuery("ALTER TABLE `booking_settings` ADD COLUMN `consultation_types_json` LONGTEXT DEFAULT NULL");
        }

        // checkout_logs above is created through a raw query, which bypasses
        // the Forge's table-list cache maintenance. Reset the connection cache
        // so later migrations' tableExists() guards see real schema state
        // (CI4 caches table names per connection; the runner shares one
        // connection across the whole migration chain).
        $db->dataCache = [];
    }

    public function down()
    {
        $db = $this->db;
        foreach (['business_name', 'template_type', 'care_plan', 'amount_paid', 'stripe_session_id',
                  'expires_at', 'is_used', 'used_at', 'phone', 'address', 'website'] as $col) {
            $db->simpleQuery("ALTER TABLE `paid_signups` DROP COLUMN IF EXISTS `{$col}`");
        }
        $db->simpleQuery("ALTER TABLE `booking_settings` DROP COLUMN IF EXISTS `consultation_types_json`");
        $db->simpleQuery('DROP TABLE IF EXISTS `checkout_logs`');
    }
}
