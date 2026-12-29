<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 8.6 (T2/S2): domain ownership + exports + hosting entitlements.
 * Additive, guarded, re-runnable.
 */
class GrowthDomainsExports extends Migration
{
    public function up()
    {
        // Commercial domain/hosting purposes on the offer enum.
        $col = $this->db->query("SHOW COLUMNS FROM growth_offers LIKE 'purpose'")->getRowArray();
        if ($col && ! str_contains((string) $col['Type'], 'domain_registration')) {
            $this->db->query("ALTER TABLE growth_offers MODIFY purpose
                ENUM('website_package','site_copy','asset_lease','exclusive_lead','managed_seo',
                     'domain_registration','domain_transfer','domain_connect','hosting_package') NOT NULL");
        }

        if (! $this->db->tableExists('growth_domains')) {
            $this->db->query("CREATE TABLE growth_domains (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                host VARCHAR(253) NOT NULL UNIQUE,
                owner_type ENUM('customer','kf_transferable','kf_retained') NOT NULL,
                user_id INT NULL,
                registrant ENUM('customer','kf') NOT NULL DEFAULT 'customer',
                delegated_mgmt TINYINT(1) NOT NULL DEFAULT 0,
                registrar_ref VARCHAR(120) NULL,
                status ENUM('pending','active','transfer_pending','transferred','expired','released') NOT NULL DEFAULT 'pending',
                renewal_due_at DATE NULL,
                order_id BIGINT UNSIGNED NULL,
                notes VARCHAR(500) NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id),
                FOREIGN KEY (order_id) REFERENCES growth_orders(id),
                INDEX (user_id),
                INDEX (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (! $this->db->tableExists('domain_fulfillment_tasks')) {
            $this->db->query("CREATE TABLE domain_fulfillment_tasks (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                domain_id BIGINT UNSIGNED NOT NULL,
                kind ENUM('register','transfer','connect','assist','renew','release') NOT NULL,
                status ENUM('open','in_progress','done','blocked','cancelled') NOT NULL DEFAULT 'open',
                assigned_to INT NULL,
                payload_json LONGTEXT NULL,
                resolution_json LONGTEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                FOREIGN KEY (domain_id) REFERENCES growth_domains(id),
                FOREIGN KEY (assigned_to) REFERENCES users(id),
                INDEX (status, kind)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (! $this->db->tableExists('website_exports')) {
            $this->db->query("CREATE TABLE website_exports (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                source_type ENUM('user_template','site_copy') NOT NULL,
                source_id BIGINT UNSIGNED NOT NULL,
                kind ENUM('static','php') NOT NULL DEFAULT 'static',
                order_id BIGINT UNSIGNED NULL,
                compat_report_json LONGTEXT NULL,
                status ENUM('queued','building','ready','failed','expired') NOT NULL DEFAULT 'queued',
                storage_path VARCHAR(500) NULL,
                sha256 CHAR(64) NULL,
                size_bytes BIGINT UNSIGNED NULL,
                version INT NOT NULL DEFAULT 1,
                expires_at DATETIME NULL,
                downloaded_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id),
                FOREIGN KEY (order_id) REFERENCES growth_orders(id),
                INDEX (user_id, status),
                INDEX (source_type, source_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (! $this->db->tableExists('hosting_entitlements')) {
            $this->db->query("CREATE TABLE hosting_entitlements (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                site_id BIGINT UNSIGNED NULL,
                package VARCHAR(60) NOT NULL,
                order_id BIGINT UNSIGNED NULL,
                comp_until DATETIME NULL,
                status ENUM('active','cancelled','expired') NOT NULL DEFAULT 'active',
                cancelled_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id),
                FOREIGN KEY (order_id) REFERENCES growth_orders(id),
                INDEX (user_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function down()
    {
        // Additive-only policy: never drop paid-rights data on rollback.
    }
}
