<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/**
 * Backfill host_claims for existing customer sites and reserved labels.
 *
 * Contract requirement (SCHEMA.md section 8): "backfill hosts and initial
 * versions in bounded, resumable batches." Idempotent by design — the
 * host_label primary key makes re-runs safe; interrupted runs resume by
 * simply re-running the command (already-claimed labels are skipped).
 *
 *   php spark growth:backfill-hosts              # full run, batch 200
 *   php spark growth:backfill-hosts --batch=50   # smaller batches
 *   php spark growth:backfill-hosts --dry-run    # count only, no writes
 */
class GrowthBackfillHosts extends BaseCommand
{
    protected $group       = 'Growth';
    protected $name        = 'growth:backfill-hosts';
    protected $description = 'Backfill host_claims from existing customer sites (bounded, resumable, idempotent).';

    /**
     * Reserved DNS labels that must never be allocated to customers or
     * market assets. Infrastructure, protocol and app-surface names.
     */
    private const RESERVED_LABELS = [
        'www', 'api', 'app', 'mail', 'smtp', 'imap', 'pop', 'webmail', 'ftp',
        'cpanel', 'ns1', 'ns2', 'admin', 'staff', 'support', 'billing',
        'portal', 'login', 'create', 'checkout', 'user', 'users', 'static',
        'assets', 'cdn', 'dev', 'staging', 'test', 'new', 'sales', 'newsales',
        'blog', 'store', 'shop', 'help', 'docs', 'status', 'oauth', 'auth',
    ];

    public function run(array $params)
    {
        $db      = Database::connect();
        $dryRun  = in_array('--dry-run', $params, true);
        $batch   = 200;
        foreach ($params as $p) {
            if (str_starts_with((string) $p, '--batch=')) {
                $batch = max(1, (int) substr((string) $p, 8));
            }
        }

        if (! $db->tableExists('host_claims')) {
            CLI::error('host_claims table missing — run migrations first.');
            return;
        }

        $now = gmdate('Y-m-d H:i:s');

        // ---- Reserved labels (idempotent) --------------------------------
        $reservedInserted = 0;
        foreach (self::RESERVED_LABELS as $label) {
            $exists = $db->table('host_claims')->where('host_label', $label)->countAllResults();
            if ($exists) {
                continue;
            }
            $reservedInserted++;
            if (! $dryRun) {
                $db->table('host_claims')->insert([
                    'host_label'      => $label,
                    'claim_type'      => 'reserved',
                    'user_id'         => null,
                    'market_asset_id' => null,
                    'created_at'      => $now,
                ]);
            }
        }
        CLI::write("reserved labels: {$reservedInserted} new" . ($dryRun ? ' (dry-run)' : ''), 'green');

        // ---- Customer site slugs in bounded batches ----------------------
        $total = (int) $db->table('user_templates')->countAllResults();
        CLI::write("customer sites: {$total} rows to scan in batches of {$batch}");

        $inserted = 0;
        $skipped  = 0;
        $invalid  = 0;
        $lastId   = 0;

        while (true) {
            $rows = $db->table('user_templates')
                ->select('id, user_id, slug')
                ->where('id >', $lastId)
                ->orderBy('id', 'ASC')
                ->limit($batch)
                ->get()
                ->getResultArray();

            if ($rows === []) {
                break;
            }

            foreach ($rows as $row) {
                $lastId = (int) $row['id'];
                $label  = $this->normalizeLabel((string) ($row['slug'] ?? ''));

                if ($label === null) {
                    $invalid++;
                    continue;
                }

                $exists = $db->table('host_claims')->where('host_label', $label)->countAllResults();
                if ($exists) {
                    $skipped++;
                    continue;
                }

                $inserted++;
                if (! $dryRun) {
                    $db->table('host_claims')->insert([
                        'host_label'      => $label,
                        'claim_type'      => 'customer',
                        'user_id'         => (int) $row['user_id'],
                        'market_asset_id' => null,
                        'created_at'      => $now,
                    ]);
                }
            }

            CLI::write("  batch through id {$lastId}: +{$inserted} claims, {$skipped} existing, {$invalid} invalid");
        }

        CLI::write("done: {$inserted} customer claims inserted, {$skipped} already claimed, {$invalid} invalid slugs skipped" . ($dryRun ? ' (dry-run — no writes)' : ''), 'green');
    }

    /**
     * Normalize a slug into an ASCII DNS label per contract: exact normalized
     * ASCII DNS labels, max 63 chars, lowercase alphanumerics and hyphens,
     * no leading/trailing hyphen. Returns null when not representable.
     */
    private function normalizeLabel(string $slug): ?string
    {
        $label = strtolower(trim($slug));
        // Convert underscores/spaces to hyphens, strip other characters.
        $label = preg_replace('/[_\s]+/', '-', $label) ?? '';
        $label = preg_replace('/[^a-z0-9-]/', '', $label) ?? '';
        $label = trim($label, '-');

        if ($label === '' || strlen($label) > 63) {
            return null;
        }
        if (! preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/', $label)) {
            return null;
        }
        return $label;
    }
}
