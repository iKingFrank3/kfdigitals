<?php

namespace App\Services\Growth;

/**
 * P8.9 (T2/S2.3/A2.2) — dynamic PHP/MySQL website export.
 *
 * Produces a standalone single-customer distribution from a maintained,
 * versioned skeleton (app/ExportTemplates/php-site/v1): pages are stored
 * as DATA in `site_pages` seed rows (rendered markup — never executable
 * customer content), the contact form is backed by a fixed reviewed
 * handler, and a password-gated read-only inbox is included.
 *
 * Trust boundary (T2.4): the archive contains the versioned skeleton,
 * rendered public markup, sanitized seed data and docs — never the CI4
 * application, shared schema, staff tooling, billing, credentials, other
 * tenants' data, or consumer lead records.
 */
class DynamicExportService extends StaticExportService
{
    /** Versioned skeleton directory — bump the folder for breaking changes. */
    public const TEMPLATE_DIR = APPPATH . 'ExportTemplates/php-site/v1';
    public const TEMPLATE_VERSION = 'php-site/v1';

    protected function supportsKind(string $kind): bool
    {
        return $kind === 'php';
    }

    /**
     * Build the dynamic archive: seed.sql page data + skeleton tree.
     * @return array{0: array<string,string>, 1: array}
     */
    protected function renderSite(array $site): array
    {
        [$pageHtml, $assets, $manifest, $pages] = $this->renderPages($site, 'pretty');
        $report = $this->compatReport($manifest, $site);

        // Pages → seed rows. Rendered HTML is data: single-quoted through
        // the driver's escaper, never concatenated unescaped.
        $seed = "-- Standalone website export — content seed (generated)\n"
            . "-- Import AFTER install/schema.sql.\n\n";
        foreach ($pageHtml as $path => $html) {
            $slug = trim($path, '/');
            $slug = ($slug === '' ? 'index' : str_replace('/', '-', $slug));
            $html = $this->wireContactForm($html);
            $seed .= 'INSERT INTO site_pages (slug, html, created_at) VALUES ('
                . $this->db->escape($slug) . ', '
                . $this->db->escape($html) . ', '
                . $this->db->escape(gmdate('Y-m-d H:i:s')) . ");\n";
        }

        $files = [];
        foreach ($this->skeletonFiles() as $src => $dest) {
            $files[$dest] = 'fs://' . $src;
        }
        foreach ($assets as $name => $payload) {
            $files['public/' . $name] = $payload;
        }
        $files['install/seed.sql']       = $seed;
        $files['public/robots.txt']      = "User-agent: *\nAllow: /\nDisallow: /admin.php\n";
        $files['public/sitemap.xml']     = $this->sitemap($pages, (string) ($site['domain'] ?? ''));
        $files['README.md']              = $this->readme($site, $report, $pages);
        $files['compat-report.json']     = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        return [$files, $report];
    }

    /** Every file shipped from the versioned skeleton. */
    private function skeletonFiles(): array
    {
        $dir = self::TEMPLATE_DIR;
        return [
            $dir . '/public/index.php'     => 'public/index.php',
            $dir . '/public/contact.php'   => 'public/contact.php',
            $dir . '/public/admin.php'     => 'public/admin.php',
            $dir . '/public/.htaccess'     => 'public/.htaccess',
            $dir . '/config.example.php'   => 'config.example.php',
            $dir . '/install/schema.sql'   => 'install/schema.sql',
        ];
    }

    /**
     * Point the exported quote form at the standalone handler — the
     * platform's delegated submit script is already stripped by the
     * static_export render opt.
     */
    private function wireContactForm(string $html): string
    {
        return (string) preg_replace(
            '#<form class="t-form" data-t-quote>#',
            '<form class="t-form" method="post" action="/contact.php">',
            $html
        );
    }

    /** Dynamic-package feature inventory. */
    protected function compatReport(array $manifest, array $site): array
    {
        $report = [
            'generated_at' => gmdate('c'),
            'template'     => self::TEMPLATE_VERSION,
            'features'     => [],
            'notes'        => [],
        ];
        $add = static function (string $k, bool $ported, string $why) use (&$report): void {
            $report['features'][] = ['feature' => $k, 'ported' => $ported, 'detail' => $why];
        };

        $add('pages_content', true, 'All pages render into site_pages rows — served by the bundled PHP front controller, editable via SQL or a fresh export.');
        $add('contact_forms', true, 'The quote form posts to the bundled contact.php — messages persist in contact_messages and can email the site owner.');
        $add('messages_inbox', true, 'Password-gated read-only inbox at /admin.php (set admin_password_hash in config.php).');
        $add('content_editing', false, 'There is no bundled editor — update site_pages directly or request a fresh export.');
        $add('booking', false, 'Online booking needs the KF scheduling backend — not included.');
        $add('chat', false, 'The chat assistant needs the KF backend — not included.');
        $add('lead_inbox', false, 'The KF lead inbox is platform functionality — the bundled inbox covers contact-form messages only.');
        if (! empty($manifest['features']['shop']) && $manifest['features']['shop'] !== 'unavailable') {
            $add('shop', false, 'Shop/cart needs the KF commerce backend — not included.');
        }
        $add('google_maps', true, 'Maps embeds load from Google as usual — needs internet access.');
        $add('analytics_ga4', true, 'If a GA4 ID was configured it stays in the markup and keeps reporting.');
        $report['notes'][] = 'Requires PHP 8.0+ and MySQL 5.7+/MariaDB 10.3+ — see README.md.';
        $report['notes'][] = 'Maintenance after deployment is the site owner\'s responsibility.';
        return $report;
    }

    /** Fill the skeleton README placeholders. */
    protected function readme(array $site, array $report, array $pages): string
    {
        $skel = self::TEMPLATE_DIR . '/README.md';
        $tpl  = is_file($skel) ? (string) file_get_contents($skel) : "# Website export\n";
        return strtr($tpl, [
            '%%SITE_NAME%%'         => (string) ($site['domain'] ?? $site['slug'] ?? 'website'),
            '%%GENERATED_AT%%'      => gmdate('Y-m-d H:i'),
            '%%TEMPLATE_VERSION%%'  => self::TEMPLATE_VERSION,
            '%%PAGE_COUNT%%'        => (string) count($pages),
        ]);
    }
}
