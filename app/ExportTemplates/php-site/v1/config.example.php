<?php

/**
 * Standalone website export — configuration template (v1).
 *
 * Copy this file to `config.php` (one directory above public/, or next to
 * index.php if your host forces a single docroot) and fill in the values.
 */

return [
    // MySQL / MariaDB connection for THIS site only.
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'YOUR_DATABASE_NAME',
    'db_user' => 'YOUR_DATABASE_USER',
    'db_pass' => 'YOUR_DATABASE_PASSWORD',

    // Public origin, e.g. 'https://yourbusiness.com' — used by contact.php
    // for the back-link and by mail headers.
    'site_url' => 'https://YOUR-DOMAIN.example',

    // Where contact form notifications are emailed (leave empty to rely on
    // the admin inbox only).
    'contact_to' => 'you@yourbusiness.com',
    'mail_from'  => 'no-reply@YOUR-DOMAIN.example',

    // Admin inbox password — generate a hash once:
    //   php -r "echo password_hash('choose-a-password', PASSWORD_DEFAULT), PHP_EOL;"
    // and paste the output here. Then sign in at /admin.php.
    'admin_password_hash' => '',
];
