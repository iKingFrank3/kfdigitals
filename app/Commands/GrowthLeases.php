<?php

namespace App\Commands;

use App\Services\Growth\LeaseService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark growth:leases — lease lifecycle sweeps (P7).
 *
 *   activate   — pending_activation leases whose term has started AND
 *                whose order is paid → active (publishes overlay draft).
 *   expire     — active/suspended leases past their exclusive end →
 *                expired. Note: serving NEVER depends on this sweep —
 *                the request-time resolver stops honoring a lease the
 *                instant its term bound passes, even with cron dead.
 *                This pass only writes the durable terminal state.
 *   cancel     — reserved leases whose 72h hold lapsed unpaid → cancelled.
 *   remind     — renewal reminders at 14 and 3 days via outbox + work queue.
 *                Renewals are always NEW quotes — nothing auto-renews.
 *
 * Usage:
 *   php spark growth:leases            # dry run — counts only
 *   php spark growth:leases --commit   # apply all four passes
 */
class GrowthLeases extends BaseCommand
{
    protected $group       = 'Growth';
    protected $name        = 'growth:leases';
    protected $description = 'Activate, expire, and cancel asset leases; emit renewal reminders.';

    public function run(array $params)
    {
        $commit = in_array('--commit', $params, true);
        $db     = \Config\Database::connect();
        $now    = gmdate('Y-m-d H:i:s');

        CLI::write('Asset lease lifecycle — ' . $now . ' UTC', 'yellow');

        $due = [
            'activatable' => $db->table('asset_leases')
                ->where('status', 'pending_activation')->where('starts_at <=', $now)->countAllResults(),
            'expirable'   => $db->table('asset_leases')
                ->whereIn('status', ['active', 'suspended'])->where('ends_at <=', $now)->countAllResults(),
            'stale_reserved' => $db->table('asset_leases')
                ->where('status', 'reserved')->where('reserved_until <=', $now)->countAllResults(),
        ];
        CLI::write('  activatable   : ' . $due['activatable']);
        CLI::write('  expirable     : ' . $due['expirable']);
        CLI::write('  stale reserved: ' . $due['stale_reserved']);

        if (! $commit) {
            CLI::write('Dry run — re-run with --commit to apply.', 'light_gray');
            return;
        }

        $svc = new LeaseService($db);
        CLI::write('  activated          : ' . $svc->activateDue(), 'green');
        CLI::write('  expired            : ' . $svc->expireDue(), 'green');
        CLI::write('  cancelled (unpaid) : ' . $svc->cancelStaleReservations(), 'green');
        CLI::write('  renewal reminders  : ' . $svc->renewalReminders(), 'green');
    }
}
