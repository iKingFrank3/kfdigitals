<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Scaffold a new template line.
 *
 *   php spark templates:make counsel --industry=legal --name="Counsel"
 *   php spark templates:make counsel --from=comfort-pro
 *
 * Creates Themes/{slug}/ (landing) and Themes/{slug}-full/ (full site) —
 * either copied from --from or from a minimal valid skeleton that already
 * passes Schema::validateManifest. Refuses to overwrite existing dirs.
 *
 * The heavy lifting lives in scaffold() so unit tests can drive it without
 * CLI plumbing.
 */
class TemplatesMake extends BaseCommand
{
    protected $group       = 'Templates';
    protected $name        = 'templates:make';
    protected $description = 'Scaffold a template line (Themes/{slug} + Themes/{slug}-full).';
    protected $usage       = 'templates:make <slug> [--industry=legal] [--name="Counsel"] [--from=comfort-pro]';
    protected $arguments   = ['slug' => 'New template slug — must become the theme dir name and the templates.slug DB value.'];
    protected $options     = [
        '--industry' => 'Industry slug for shared.php (default: business).',
        '--name'     => 'Display name for the manifests (default: humanized slug).',
        '--from'     => 'Existing slug to copy both dirs from instead of the skeleton.',
    ];

    private const THEMES_DIR = APPPATH . 'Templates/Themes/';

    public function run(array $params)
    {
        $slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($params[0] ?? '')));
        if ($slug === '') {
            CLI::error('Usage: ' . $this->usage);
            return;
        }

        $opts = [
            'industry' => preg_replace('/[^a-z0-9-]/', '', strtolower((string) (CLI::getOption('industry') ?? 'business'))),
            'name'     => trim((string) (CLI::getOption('name') ?? '')),
            'from'     => preg_replace('/[^a-z0-9-]/', '', strtolower((string) (CLI::getOption('from') ?? ''))),
        ];

        try {
            $created = self::scaffold($slug, $opts);
        } catch (\RuntimeException $e) {
            CLI::error($e->getMessage());
            return;
        }

        foreach ($created as $dir) {
            CLI::write('created  ' . $dir, 'green');
        }

        CLI::newLine();
        CLI::write('Next steps (see docs/template-authoring-guide.md §C):', 'yellow');
        CLI::write('  1. Pick section variants in the two manifest.php files.');
        CLI::write('  2. Design palettes/fonts in shared.php (7 hex slots per palette).');
        CLI::write('  3. Write preset.php copy — real text, passes Schema::sanitize.');
        CLI::write("  4. Migration: templates rows slug '{$slug}' + '{$slug}-full' + template_prices.");
        CLI::write('  5. php -l everything → phpunit → npm run build:css.');
        CLI::write("  6. php spark templates:fixture {$slug} to get review URLs.");
    }

    /**
     * Create the two theme dirs for a line. Returns the dirs created.
     *
     * @param array{industry?:string,name?:string,from?:string} $opts
     * @throws \RuntimeException when a target dir already exists.
     */
    public static function scaffold(string $slug, array $opts = []): array
    {
        $slug     = preg_replace('/[^a-z0-9-]/', '', strtolower($slug));
        $industry = ($opts['industry'] ?? '') !== '' ? $opts['industry'] : 'business';
        $name     = ($opts['name'] ?? '') !== '' ? $opts['name'] : ucwords(str_replace('-', ' ', $slug));
        $from     = $opts['from'] ?? '';

        if ($slug === '' || str_ends_with($slug, '-full')) {
            throw new \RuntimeException("Bad slug '{$slug}' (lowercase a-z0-9-, no '-full' suffix).");
        }
        $landingDir = self::THEMES_DIR . $slug;
        $fullDir    = self::THEMES_DIR . $slug . '-full';
        foreach ([$landingDir, $fullDir] as $dir) {
            if (is_dir($dir)) {
                throw new \RuntimeException("Refusing to overwrite existing dir: {$dir}");
            }
        }

        $created = [];
        foreach ([$landingDir => false, $fullDir => true] as $dir => $isFull) {
            $src = $from !== '' ? self::THEMES_DIR . $from . ($isFull ? '-full' : '') : null;
            if ($src !== null && is_dir($src)) {
                self::copyDir($src, $dir);
                self::retitle($dir, $name, $industry, $opts);
            } else {
                mkdir($dir, 0755, true);
                file_put_contents($dir . '/manifest.php', self::skeletonManifest($name, $isFull));
                file_put_contents($dir . '/preset.php', $isFull
                    ? self::skeletonFullPreset($slug)
                    : self::skeletonLandingPreset($name));
                file_put_contents($dir . '/shared.php', self::skeletonShared($industry));
            }
            $created[] = $dir;
        }
        return $created;
    }

    private static function copyDir(string $src, string $dst): void
    {
        mkdir($dst, 0755, true);
        foreach (glob($src . '/*.php') ?: [] as $file) {
            copy($file, $dst . '/' . basename($file));
        }
    }

    /** Rewrite 'name'/'industry' in copied files only when the caller asked. */
    private static function retitle(string $dir, string $name, string $industry, array $opts): void
    {
        if (($opts['name'] ?? '') !== '') {
            foreach (glob($dir . '/manifest.php') ?: [] as $f) {
                file_put_contents($f, preg_replace(
                    "/('name'\s*=>\s*)'[^']*'/", "\$1" . var_export($name, true), (string) file_get_contents($f)
                ));
            }
        }
        if (($opts['industry'] ?? '') !== '' && is_file($dir . '/shared.php')) {
            $f = $dir . '/shared.php';
            file_put_contents($f, preg_replace(
                "/('industry'\s*=>\s*)'[^']*'/", "\$1" . var_export($industry, true), (string) file_get_contents($f)
            ));
        }
    }

    // --------------------------------------------------------- skeletons --

    private static function skeletonShared(string $industry): string
    {
        return <<<PHP
        <?php
        /** Shared theme data — industry, palettes, fonts, style.
         *  Merged under manifest.php by Manifest::load. */
        return [
            'industry' => '{$industry}',
            'fonts'    => [
                'heading' => 'Inter, system-ui, sans-serif',
                'body'    => 'Inter, system-ui, sans-serif',
                'import'  => 'https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap',
            ],
            'style'    => ['nav' => 'solid', 'radius' => '0.75rem', 'tone' => 'bold'],
            'palettes' => [
                'signature' => [
                    'label' => 'Signature', 'bg' => '#ffffff', 'ink' => '#111827',
                    'primary' => '#2563eb', 'on_primary' => '#ffffff',
                    'accent' => '#2563eb', 'surface' => '#f3f4f6', 'muted' => '#4b5563',
                ],
            ],
        ];

        PHP;
    }

    private static function skeletonManifest(string $name, bool $isFull): string
    {
        $sections = <<<'PHP'
            'sections' => [
                'hero'     => ['variant' => 'centered'],
                'services' => ['variant' => 'cards'],
                'about'    => ['variant' => 'split'],
                'cta'      => ['variant' => 'band'],
                'contact'  => ['variant' => 'split'],
                'seo'      => ['variant' => 'default'],
            ],
        PHP;
        $pages = <<<'PHP'
            'pages' => [
                '' => ['title' => 'Home', 'sections' => [
                    'hero', 'services', 'about', 'cta', 'contact',
                ]],
            ],
            'features' => ['blog' => 'unavailable', 'shop' => 'unavailable'],
        PHP;

        if ($isFull) {
            $sections = <<<'PHP'
                'sections' => [
                    'hero'     => ['variant' => 'centered'],
                    'services' => ['variant' => 'cards'],
                    'about'    => ['variant' => 'split'],
                    'faq'      => ['variant' => 'list'],
                    'cta'      => ['variant' => 'band'],
                    'contact'  => ['variant' => 'split'],
                    'blog'     => ['variant' => 'grid'],
                    'seo'      => ['variant' => 'default'],
                ],
            PHP;
            $pages = <<<'PHP'
                'pages' => [
                    ''                   => ['title' => 'Home', 'banner' => false, 'sections' => [
                        'hero', 'services', 'about', 'cta',
                    ]],
                    'services'           => ['title' => 'Services', 'sections' => ['services', 'cta']],
                    'services/{service}' => ['title' => 'Service', 'nav' => false, 'sections' => [
                        ['section' => 'services', 'variant' => 'detail'], 'cta',
                    ]],
                    'about'              => ['title' => 'About', 'sections' => ['about', 'faq', 'cta']],
                    'contact'            => ['title' => 'Contact', 'sections' => ['contact', 'faq']],
                    'blog'               => ['title' => 'Blog', 'sections' => ['blog']],
                ],
                'features' => ['blog' => 'included', 'shop' => 'unavailable'],
            PHP;
        }

        $type = $isFull ? 'full' : 'landing';
        return <<<PHP
        <?php
        /** {$name} — {$type} manifest. See docs/template-authoring-guide.md. */
        return [
            'name' => '{$name}',
            'type' => '{$type}',
            'tier' => 'standard',
        {$sections}
        {$pages}
        ];

        PHP;
    }

    private static function skeletonLandingPreset(string $name): string
    {
        return <<<PHP
        <?php
        /** {$name} — preset content (content v2). Replace with real
         *  industry copy; must pass Schema::sanitize with zero errors. */
        return [
            'brand' => [
                'name' => '{$name}', 'tagline' => '', 'palette' => 'signature',
                'phone' => '', 'email' => '', 'city' => '', 'hours' => '',
            ],
            'hero' => [
                'kicker' => '', 'headline' => 'A headline that says what you do',
                'subheadline' => '', 'image' => '',
                'primary_cta'   => ['label' => 'Get in touch', 'url' => '#contact'],
                'secondary_cta' => ['label' => '', 'url' => ''],
            ],
            'services' => [
                'heading' => 'What we do',
                'items'   => [
                    ['icon' => 'check', 'title' => 'Service one', 'text' => 'Describe it in a sentence or two.'],
                ],
            ],
            'about'   => ['heading' => 'About us', 'body' => '', 'image' => ''],
            'cta'     => [
                'heading' => 'Ready when you are', 'subheading' => '',
                'primary_cta'   => ['label' => 'Contact us', 'url' => '#contact'],
                'secondary_cta' => ['label' => '', 'url' => ''],
            ],
            'contact' => ['heading' => 'Get in touch', 'form_heading' => 'Send us a message'],
            'seo'     => ['title' => '', 'description' => ''],
        ];

        PHP;
    }

    private static function skeletonFullPreset(string $slug): string
    {
        return <<<PHP
        <?php
        /** Full-site preset — reuses the landing preset plus the sections
         *  the extra pages use (faq, blog heading). */
        \$landing = require __DIR__ . '/../{$slug}/preset.php';

        \$landing['faq']  = ['heading' => 'Common questions', 'items' => [
            ['q' => 'How do we start?', 'a' => 'Reach out — we reply within one business day.'],
        ]];
        \$landing['blog'] = ['heading' => 'From the blog'];

        return \$landing;

        PHP;
    }
}
