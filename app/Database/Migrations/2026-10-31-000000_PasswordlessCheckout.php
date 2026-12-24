<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Passwordless checkout (M4): buyers no longer set a password before
 * paying. The webhook creates the account with a random, unknown hash
 * and the welcome email carries a single-use set-password link —
 * stored here as a hash + expiry.
 *
 * Forward-only: no down().
 */
class PasswordlessCheckout extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('set_password_hash', 'users')) {
            $this->forge->addColumn('users', [
                'set_password_hash'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'set_password_expires' => ['type' => 'DATETIME', 'null' => true],
            ]);
        }
    }

    public function down()
    {
        // Forward-only — dropping the columns would strand in-flight links.
    }
}
