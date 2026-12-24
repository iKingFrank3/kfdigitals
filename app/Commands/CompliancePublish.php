<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Publish a new immutable version of a legal document.
 *
 *   php spark compliance:publish terms 1.1 --material
 *   php spark compliance:publish privacy 1.1
 *
 * The body is re-rendered from the policy source file
 * (app/Compliance/Views/policies/{slug}.php) through the placeholder
 * interpolation — edit the file first, then publish. Material publishes
 * re-gate accounts through the reacceptance interstitial on next login;
 * non-material publishes update the public page without re-gating.
 *
 * Versions are append-only. The command refuses duplicate version strings
 * and identical bodies (publishing the same text under a new number
 * corrupts the evidence chain).
 */
class CompliancePublish extends BaseCommand
{
    protected $group       = 'Compliance';
    protected $name        = 'compliance:publish';
    protected $description = 'Publish a new immutable version of a legal document';
    protected $usage       = 'compliance:publish <slug> <version> [--material]';

    public function run(array $params)
    {
        $slug     = (string) ($params[0] ?? '');
        $version  = (string) ($params[1] ?? '');
        $material = in_array('--material', $params, true) || (bool) CLI::getOption('material');

        if ($slug === '' || $version === '') {
            CLI::error('Usage: php spark compliance:publish <slug> <version> [--material]');
            return;
        }

        $cfg  = new \App\Compliance\Config\Compliance();
        if (! isset($cfg->documents[$slug])) {
            CLI::error('Unknown document "' . $slug . '". Known: ' . implode(', ', array_keys($cfg->documents)));
            return;
        }

        $file = ROOTPATH . 'app/Compliance/Views/policies/' . $slug . '.php';
        if (! is_file($file)) {
            CLI::error('Policy source missing: ' . $file);
            return;
        }

        $docs = new \App\Compliance\Services\LegalDocuments();
        $doc  = $docs->document($slug);
        if (! $doc) {
            CLI::error('Document not seeded — run migrations first.');
            return;
        }

        $body = (string) (include $file);
        $body = $cfg->interpolate($body);

        // Duplicate-version and no-op-publish guards.
        if ($docs->version($slug, $version) !== null) {
            CLI::error("Version {$version} already exists for {$slug} — versions are immutable. Bump the number.");
            return;
        }
        $current = $docs->currentVersion($slug);
        if ($current && hash('sha256', $body) === ($current['sha256'] ?? '')) {
            CLI::error('Body identical to current v' . $current['version'] . ' — nothing to publish. Edit the policy file first.');
            return;
        }

        // Material publishes gate real people — confirm interactively
        // unless a non-interactive shell is running the command.
        if ($material) {
            CLI::write('MATERIAL change — accounts that accepted older versions will be gated at next portal login until they re-accept.', 'yellow');
            $accounts = 0;
            try {
                $accounts = (int) \Config\Database::connect()->table('user_legal_acceptances a')
                    ->join('legal_document_versions v', 'v.id = a.version_id')
                    ->where('v.document_id', (int) $doc['id'])
                    ->countAllResults();
            } catch (\Throwable) {
            }
            CLI::write('Existing acceptance rows for this document: ' . $accounts);
            if (CLI::prompt('Type the version number to confirm', null, 'required') !== $version) {
                CLI::error('Aborted — confirmation did not match.');
                return;
            }
        }

        try {
            $id = $docs->publish($slug, $version, $body, $material);
        } catch (\Throwable $e) {
            CLI::error('Publish failed: ' . $e->getMessage());
            return;
        }

        CLI::write(sprintf(
            'Published %s v%s (version_id=%d, sha256=%s%s)',
            $slug, $version, $id, substr(hash('sha256', $body), 0, 12) . '…',
            $material ? ' MATERIAL' : ''
        ), 'green');
        CLI::write('Live at ' . rtrim((string) env('app.baseURL'), '/') . '/' . $slug);
    }
}
