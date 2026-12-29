<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * P8.7 (T2/S2.3/A2.2) — static website export builder.
 *
 * Turns a purchased user_template into a portable static site: one HTML
 * file per manifest page, the shared site.css, copied /uploads media,
 * robots.txt, sitemap.xml, a deployment README and a feature
 * compatibility report listing everything that needs a backend.
 *
 * Trust boundary (A2.2): the archive contains rendered public markup only —
 * never the app, staff tooling, billing, credentials, research, other
 * tenants' data, or consumer lead records. Backend-bound features
 * (booking, chat, shop, lead inbox, form capture) are rendered OFF and
 * recorded in the compat report rather than exported half-working.
 */
class StaticExportService
{
    public const JOB_TYPE = 'export.generate';
    public const TTL_DAYS = 7;

    /** Feature map for export renders — every backend-bound feature OFF. */
    private const EXPORT_FEATURES = [
        'blog' => true, 'shop' => false, 'booking' => false, 'chat' => false,
        'lead_alerts' => false, 'reviews_widget' => false,
        'business_email' => false, 'priority_support' => false,
        'lead_inbox' => false, 'badge' => false, 'plan' => 'export',
    ];

    public function __construct(protected readonly BaseConnection $db)
    {
    }

    /** Kinds this builder produces — subclasses override. */
    protected function supportsKind(string $kind): bool
    {
        return $kind === 'static';
    }

    /** Register as a growth:work job handler. */
    public function registerHandler(JobWorker $worker): void
    {
        $svc = $this;
        $worker->register(self::JOB_TYPE, static function (array $payload) use ($svc): void {
            $id = (int) ($payload['export_id'] ?? 0);
            if ($id <= 0) {
                throw new \RuntimeException('missing export_id');
            }
            $r = $svc->build($id);
            if (! empty($r['error']) && $r['error'] !== 'export_missing') {
                throw new \RuntimeException($r['error']);
            }
        });
    }

    /**
     * Build the archive for a queued export row.
     * @return array{ok?:bool,path?:string,error?:string}
     */
    public function build(int $exportId): array
    {
        $export = $this->db->table('website_exports')->where('id', $exportId)->get()->getRowArray();
        if (! $export) {
            return ['error' => 'export_missing'];
        }
        $kind = (string) ($export['kind'] ?? 'static');
        // Kind dispatch: the shared export.generate handler lands here
        // first — hand php rows to the dynamic builder.
        if ($kind === 'php' && ! $this instanceof DynamicExportService) {
            return (new DynamicExportService($this->db))->build($exportId);
        }
        if (! $this->supportsKind($kind)) {
            return ['error' => 'unsupported_kind'];
        }
        if ($export['status'] === 'ready' && ! empty($export['storage_path']) && is_file($export['storage_path'])) {
            return ['ok' => true, 'path' => $export['storage_path']];
        }

        $site = null;
        if ($export['source_type'] === 'user_template') {
            $site = $this->db->table('user_templates ut')
                ->select('ut.*, t.slug AS template_slug')
                ->join('templates t', 't.id = ut.template_id')
                ->where('ut.id', (int) $export['source_id'])
                ->where('ut.user_id', (int) $export['user_id'])
                ->get()->getRowArray();
        }
        if (! $site) {
            $this->db->table('website_exports')->where('id', $exportId)
                ->update(['status' => 'failed', 'updated_at' => gmdate('Y-m-d H:i:s')]);
            return ['error' => 'source_missing'];
        }

        $this->db->table('website_exports')->where('id', $exportId)
            ->update(['status' => 'building', 'updated_at' => gmdate('Y-m-d H:i:s')]);

        try {
            [$files, $report] = $this->renderSite($site);
        } catch (\Throwable $e) {
            $this->db->table('website_exports')->where('id', $exportId)
                ->update(['status' => 'failed', 'updated_at' => gmdate('Y-m-d H:i:s')]);
            log_message('error', 'static export build failed :: ' . $exportId . ' :: ' . $e->getMessage());
            return ['error' => 'build_failed:' . $e->getMessage()];
        }

        $zipPath = $this->writeZip($files, (int) $export['user_id'], $exportId);
        if ($zipPath === null) {
            $this->db->table('website_exports')->where('id', $exportId)
                ->update(['status' => 'failed', 'updated_at' => gmdate('Y-m-d H:i:s')]);
            return ['error' => 'zip_failed'];
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('website_exports')->where('id', $exportId)->update([
            'status'             => 'ready',
            'storage_path'       => $zipPath,
            'sha256'             => hash_file('sha256', $zipPath),
            'size_bytes'         => filesize($zipPath),
            'compat_report_json' => json_encode($report, JSON_UNESCAPED_SLASHES),
            'expires_at'         => gmdate('Y-m-d H:i:s', time() + self::TTL_DAYS * 86400),
            'updated_at'         => $now,
        ]);
        $this->audit((int) $export['user_id'], 'export_built', $exportId, [
            'bytes' => filesize($zipPath), 'pages' => count($files),
        ]);
        return ['ok' => true, 'path' => $zipPath];
    }

    /**
     * Render every concrete page + supporting files.
     * @return array{0: array<string,string>, 1: array}
     */
    protected function renderSite(array $site): array
    {
        [$pageHtml, $assets, $manifest, $pages] = $this->renderPages($site, 'html');
        $report = $this->compatReport($manifest, $site);
        $files  = $assets;
        foreach ($pageHtml as $path => $html) {
            $files[$this->fileName($path)] = $html;
        }

        $files['robots.txt']  = "User-agent: *\nAllow: /\n";
        $files['sitemap.xml'] = $this->sitemap($pages, (string) ($site['domain'] ?? ''));
        $files['EXPORT-README.md'] = $this->readme($site, $report, $pages);
        $files['compat-report.json'] = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        return [$files, $report];
    }

    /**
     * Render every page of a site to final markup.
     * @return array{0: array<string,string>, 1: array<string,string>,
     *               2: array, 3: array<int,string>}
     *   [path => html], [assetName => payload], manifest, [page paths]
     */
    protected function renderPages(array $site, string $linkMode = 'html'): array
    {
        $manifest = \App\Templates\Manifest::load((string) $site['template_slug']);
        $content  = json_decode((string) $site['content'], true) ?: [];
        $content  = \App\Templates\Schema::stripDemo(
            $content, \App\Templates\Manifest::preset((string) $site['template_slug'])
        );

        $renderer = new \App\Services\TemplateRenderer();
        $files    = [];
        $pages    = $this->enumeratePages($manifest, $content, (int) $site['user_id']);

        $posts = $this->publishedPosts((int) $site['user_id']);
        $out   = [];
        foreach ($pages as $path) {
            $html = $renderer->render((string) $site['template_slug'], $content, 'live', $path, [
                'base_url'    => '',
                'features'    => self::EXPORT_FEATURES,
                'page_params' => ['posts' => $posts],
                'static_export' => true,
            ]);
            $out[$path] = $this->rewrite($html, $files, $linkMode);
        }

        // Shared stylesheet — the only framework asset pages reference.
        $css = @file_get_contents(FCPATH . 'assets/templates/site.css');
        $files['assets/site.css'] = $css !== false ? $css : '/* site.css unavailable at export time */';

        return [$out, $files, $manifest, $pages];
    }

    /**
     * All concrete page paths: static slugs + parameterized slugs expanded
     * from the owner's content (services items, blog posts).
     */
    protected function enumeratePages(array $manifest, array $content, int $userId): array
    {
        $pages = [];
        foreach (($manifest['pages'] ?? []) as $slug => $def) {
            if (! str_contains((string) $slug, '{')) {
                $pages[] = (string) $slug;
                continue;
            }
            if (str_contains((string) $slug, '{service}')) {
                foreach ((array) ($content['services']['items'] ?? []) as $i => $it) {
                    $s = strtolower(trim((string) ($it['slug'] ?? $it['title'] ?? '')));
                    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?: '';
                    if ($s !== '') {
                        $pages[] = str_replace('{service}', $s, (string) $slug);
                    }
                }
            } elseif (str_contains((string) $slug, '{post}') || str_contains((string) $slug, '{slug}')) {
                foreach ($this->publishedPosts($userId) as $p) {
                    $s = strtolower(trim((string) ($p['slug'] ?? '')));
                    if ($s !== '') {
                        $pages[] = preg_replace('/\{[a-z_]+\}/', $s, (string) $slug);
                    }
                }
            }
            // Unknown param shapes are skipped — never fabricate pages.
        }
        return array_values(array_unique($pages));
    }

    protected function publishedPosts(int $userId): array
    {
        if (! $this->db->tableExists('blog_posts')) {
            return [];
        }
        return $this->db->table('blog_posts')
            ->where('user_id', $userId)->where('status', 'published')
            ->orderBy('published_at', 'DESC')->get()->getResultArray() ?: [];
    }

    /**
     * Make markup host-independent: internal '/slug' → 'slug.html' in
     * 'html' link mode (or left pretty in 'pretty' mode — the dynamic
     * export's .htaccess resolves them), framework asset + uploads
     * paths → assets/.
     * Returns the rewritten HTML; collected uploads land in $files as
     * 'fs://' payloads for the zip writer.
     */
    protected function rewrite(string $html, array &$files, string $linkMode = 'html'): string
    {
        // Framework stylesheet → bundled copy.
        $html = preg_replace(
            '#(href|src)=([\'"])/assets/templates/site\.css(\?[^\'"]*)?\2#',
            '$1$2assets/site.css$2',
            $html
        );
        // Uploaded media → copied asset.
        $html = preg_replace_callback(
            '#(href|src)=([\'"])/uploads/([^\'"]+)\2#',
            function ($m) use (&$files) {
                $rel = 'uploads/' . $m[3];
                $fs  = FCPATH . $rel;
                if (is_file($fs)) {
                    $files['assets/' . $m[3]] = 'fs://' . $fs; // real FS path
                    return $m[1] . $m[2] . 'assets/' . $m[3] . $m[2];
                }
                return $m[0];
            },
            $html
        );
        // Internal page links → local .html files (static export only —
        // the dynamic package keeps pretty '/slug' paths for mod_rewrite).
        if ($linkMode === 'html') {
            $html = preg_replace_callback(
                '#href=([\'"])/([a-z0-9\-_/]*)\1#i',
                function ($m) {
                    $path = trim($m[2], '/');
                    return 'href=' . $m[1] . $this->fileName($path) . $m[1];
                },
                $html
            );
        }
        return $html;
    }

    protected function fileName(string $path): string
    {
        $path = trim($path, '/');
        return ($path === '' ? 'index' : str_replace('/', '-', $path)) . '.html';
    }

    /** Honest inventory of what static hosting can't do. */
    protected function compatReport(array $manifest, array $site): array
    {
        $report = [
            'generated_at' => gmdate('c'),
            'features'     => [],
            'notes'        => [],
        ];
        $add = static function (string $k, bool $ported, string $why) use (&$report): void {
            $report['features'][] = ['feature' => $k, 'ported' => $ported, 'detail' => $why];
        };

        $add('pages_content', true, 'All pages, images, styling and SEO metadata render into portable static HTML.');
        $add('internal_links', true, 'Links rewritten to relative .html paths; site works from any static host or file preview.');
        $add('contact_forms', false, 'Form markup exports, but submissions need a backend. Wire to your own endpoint or a forms service — see EXPORT-README.');
        $add('booking', false, 'Online booking needs the KF scheduling backend — not included in the export.');
        $add('chat', false, 'The chat assistant needs the KF backend — not included.');
        $add('lead_inbox', false, 'Lead capture/inbox is a KF-hosted feature — not included.');
        if (! empty($manifest['features']['shop']) && $manifest['features']['shop'] !== 'unavailable') {
            $add('shop', false, 'Shop/cart needs the KF commerce backend — not included.');
        }
        $add('google_maps', true, 'Maps embeds load from Google as usual — needs internet access.');
        $add('analytics_ga4', true, 'If a GA4 ID was configured it stays in the markup and keeps reporting.');
        $report['notes'][] = 'Dynamic PHP/MySQL export is a separate package — this archive is fully static.';
        $report['notes'][] = 'Maintenance after deployment is the site owner\'s responsibility.';
        return $report;
    }

    protected function sitemap(array $pages, string $domain): string
    {
        $base = $domain !== '' ? 'https://' . $domain : 'https://replace-with-your-domain.example';
        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($pages as $p) {
            $xml .= '  <url><loc>' . rtrim($base, '/') . '/' . ltrim($p, '/') . '</loc></url>' . "\n";
        }
        return $xml . '</urlset>' . "\n";
    }

    protected function readme(array $site, array $report, array $pages): string
    {
        $needs = array_map(
            static fn ($f) => '- ' . $f['feature'] . ' — ' . $f['detail'],
            array_filter($report['features'], static fn ($f) => ! $f['ported'])
        );
        $domain = trim((string) ($site['domain'] ?? ''));
        $domainLine = $domain !== ''
            ? "This site was exported with domain `{$domain}` in sitemap.xml."
            : "sitemap.xml uses a placeholder origin — replace `replace-with-your-domain.example` with your real domain after deploying.";
        $exported  = gmdate('Y-m-d H:i');
        $pageCount = count($pages);
        $needsText = implode("\n", $needs) ?: '- none';

        return <<<MD
# Website export — deployment notes

Exported: {$exported} UTC · kind: static · pages: {$pageCount}

## Deploy
Upload every file in this archive to any static web host (Apache/Nginx
docroot, Netlify, GitHub Pages, S3+CDN). `index.html` is the home page;
internal links are relative so the site also opens locally in a browser.

{$domainLine}

## What works on its own
Content pages, images, styling, SEO meta, JSON-LD, maps embeds, GA4 (if
configured), robots.txt, sitemap.xml.

## What needs a backend or external service
{$needsText}

## Options
- Host with KF Digitals — booking, chat, lead inbox and forms work with no setup.
- Connect your domain — see /account/domains for DNS steps.
- Contact forms: point `<form>` submissions at your endpoint or a service
  like Formspree/Basin; the markup is already in place.

MD;
    }

    protected function writeZip(array $files, int $userId, int $exportId): ?string
    {
        $dir = WRITEPATH . 'exports' . DIRECTORY_SEPARATOR . $userId;
        if (! is_dir($dir) && ! mkdir($dir, 0700, true)) {
            return null;
        }
        $path = $dir . DIRECTORY_SEPARATOR . 'export-' . $exportId . '.zip';
        if (is_file($path)) {
            unlink($path);
        }
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return null;
        }
        foreach ($files as $name => $payload) {
            if (is_string($payload) && str_starts_with($payload, 'fs://')) {
                $zip->addFile(substr($payload, 5), $name); // stream from disk
            } else {
                $zip->addFromString($name, (string) $payload);
            }
        }
        $zip->close();
        return $path;
    }

    protected function audit(int $actorId, string $action, int $exportId, array $meta = []): void
    {
        try {
            if (! $this->db->tableExists('staff_audit')) {
                return;
            }
            $this->db->table('staff_audit')->insert([
                'actor_id'    => $actorId,
                'action'      => $action,
                'target_type' => 'website_export',
                'target_id'   => $exportId,
                'meta'        => json_encode($meta, JSON_UNESCAPED_SLASHES),
                'created_at'  => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'export audit failed :: ' . $e->getMessage());
        }
    }
}
