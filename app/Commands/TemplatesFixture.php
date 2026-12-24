<?php

namespace App\Commands;

use App\Models\DraftModel;
use App\Templates\Manifest;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Seed review drafts for engine templates.
 *
 *   php spark templates:fixture              # all manifest templates
 *   php spark templates:fixture comfort-pro  # one template
 *
 * Creates a preset-filled draft per template and prints builder + preview
 * URLs — used for staging review and as e2e entry points.
 */
class TemplatesFixture extends BaseCommand
{
    protected $group       = 'Templates';
    protected $name        = 'templates:fixture';
    protected $description = 'Create preset-filled drafts for engine templates and print their URLs.';
    protected $usage       = 'templates:fixture [slug]';
    protected $arguments   = ['slug' => 'Template/manifest slug (default: all manifest slugs)'];

    public function run(array $params)
    {
        $db   = \Config\Database::connect();
        $base = rtrim((string) env('app.baseURL'), '/');

        $slugs = $params[0] ?? null ? [preg_replace('/[^a-z0-9-]/', '', (string) $params[0])] : Manifest::slugs();
        $made  = 0;

        foreach ($slugs as $slug) {
            if (! Manifest::exists($slug)) {
                CLI::error("{$slug}: no manifest — skipped");
                continue;
            }
            $tpl = $db->table('templates')->where('slug', $slug)->where('is_active', 1)->get()->getRowArray();
            if (! $tpl) {
                CLI::error("{$slug}: no active templates row — skipped");
                continue;
            }

            $draft = (new DraftModel())->createDraft((int) $tpl['id'], ['utm_source' => 'fixture'], Manifest::preset($slug));
            $made++;

            CLI::write("{$slug} (template #{$tpl['id']})", 'yellow');
            CLI::write("  builder : {$base}/create/{$draft['code']}");
            CLI::write("  preview : {$base}/create/{$draft['code']}/preview-content");
        }

        CLI::write($made ? "Created {$made} fixture draft(s)." : 'No drafts created.', $made ? 'green' : 'red');
    }
}
