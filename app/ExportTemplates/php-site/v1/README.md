# Website export — PHP/MySQL distribution

Site: %%SITE_NAME%%
Exported: %%GENERATED_AT%% UTC · template version: %%TEMPLATE_VERSION%% · pages: %%PAGE_COUNT%%

## Requirements

- PHP 8.0+ with PDO MySQL
- MySQL 5.7+ or MariaDB 10.3+
- Apache with mod_rewrite (recommended) or nginx

## Install

1. Create a database and user for this site.
2. Import the schema and content:

   ```sh
   mysql -u USER -p DATABASE < install/schema.sql
   mysql -u USER -p DATABASE < install/seed.sql
   ```

3. Copy `config.example.php` to `config.php` and fill in the database
   credentials, `site_url`, and `contact_to`. Place `config.php` one level
   ABOVE `public/` when possible; if your host requires a single docroot,
   put it next to `index.php` — the bundled `.htaccess` blocks web access.
4. Point the domain's document root at `public/`.
5. (Optional) Set `admin_password_hash` in config.php to read contact
   messages at `/admin.php`:

   ```sh
   php -r "echo password_hash('choose-a-password', PASSWORD_DEFAULT), PHP_EOL;"
   ```

## nginx

The bundled `.htaccess` handles Apache. On nginx add:

```nginx
location / {
    try_files $uri $uri/ /index.php?p=$uri;
}
```

(Alternatively, pages are always reachable as `/index.php?p=about`.)

## What works

- All exported pages served from MySQL — no KF Digitals dependency.
- The contact form stores messages in `contact_messages`, emails
  `contact_to`, and is viewable in the password-gated inbox.
- Styling, images, SEO metadata, robots.txt, sitemap.xml.

## What is not included

See `compat-report.json` for the authoritative list — booking, chat,
commerce, and the KF lead inbox are platform features and do not ship in
this archive. Content edits require updating `site_pages` or requesting a
fresh export.

Maintenance after deployment — updates, backups, security — is the site
owner's responsibility.
