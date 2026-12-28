<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark growth:lead-lifecycle — consumer lead expiry and PII purge.
 *
 * Two janitorial passes over consumer_leads (P5):
 *
 *   expire  — new/pending_provider/qualified/available leads whose
 *             expires_at has passed become status='expired'. Their
 *             contact ciphertext is destroyed at the same moment:
 *             an expired lead is never contactable again.
 *
 *   purge   — any lead whose pii_purge_at has passed has its contact
 *             ciphertext and dedupe fingerprint destroyed, regardless
 *             of status. This is the retention ceiling: even an active
 *             lead cannot carry PII past its purge date.
 *
 * Both passes are idempotent and audited — each writes lifecycle events
 * with actor 'system'. Run daily from cron:
 *
 *   23 4 * * * php spark growth:lead-lifecycle --commit
 *
 * Usage:
 *   php spark growth:lead-lifecycle            # dry run — counts only
 *   php spark growth:lead-lifecycle --commit   # apply expiry + purge
 */
class GrowthLeadLifecycle extends BaseCommand
{
    protected $group       = 'Growth';
    protected $name        = 'growth:lead-lifecycle';
    protected $description = 'Expire due consumer leads and purge PII past its retention ceiling.';

    public function run(array $params)
    {
        $commit = in_array('--commit', $params, true);
        $db     = \Config\Database::connect();
        $now    = date('Y-m-d H:i:s');

        $expirable = $db->table('consumer_leads')
            ->whereIn('status', ['new', 'pending_provider', 'qualified', 'available'])
            ->where('expires_at <=', $now)
            ->countAllResults();

        $purgable = $db->table('consumer_leads')
            ->where('purged_at', null)
            ->where('pii_purge_at <=', $now)
            ->groupStart()
                ->where('contact_ciphertext IS NOT NULL', null, false)
                ->orWhere('contact_fingerprint IS NOT NULL', null, false)
            ->groupEnd()
            ->countAllResults();

        CLI::write('Consumer lead lifecycle — ' . $now . ' UTC', 'yellow');
        CLI::write('  expirable leads : ' . $expirable);
        CLI::write('  PII-purge due   : ' . $purgable);

        if (! $commit) {
            CLI::write('Dry run — re-run with --commit to apply.', 'light_gray');
            return;
        }

        $svc      = new \App\Services\Growth\ConsumerLeadService($db);
        $expired  = $svc->expireDue();
        $purged   = $svc->purgeDue();
        $released = (new \App\Services\Growth\LeadPurchaseService($db))->releaseExpired();

        CLI::write('  expired         : ' . $expired, 'green');
        CLI::write('  purged          : ' . $purged, 'green');
        CLI::write('  holds released  : ' . $released, 'green');
        CLI::write('Done.', 'yellow');
    }
}
