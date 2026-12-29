<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/**
 * Read-only daily ops health check for the growth platform — the
 * "observe failures daily" surface from the Phase 10 contract.
 * Prints one line per check; exits 1 when any check warns so cron can
 * alert the on-call owner.
 *
 *   php spark growth:ops
 */
class GrowthOps extends BaseCommand
{
    protected $group       = 'Growth';
    protected $name        = 'growth:ops';
    protected $description = 'Daily growth ops health check (read-only). Exit 1 on any warning.';

    private int $warnings = 0;

    public function run(array $params)
    {
        $db  = Database::connect();
        $now = gmdate('Y-m-d H:i:s');

        // ---- durable execution surfaces ------------------------------------
        $this->check('jobs.dead',
            $db->table('growth_jobs')->where('status', 'dead')->countAllResults(),
            'dead jobs need investigation + requeue');
        $this->check('jobs.lag',
            $db->table('growth_jobs')->where('status', 'queued')
                ->where('available_at <', gmdate('Y-m-d H:i:s', time() - 3600))->countAllResults(),
            'queued jobs older than 1h — worker stalled?');
        $this->check('outbox.dead',
            $db->table('growth_outbox')->where('status', 'dead')->countAllResults(),
            'dead outbox events — notifications may be lost');
        $this->check('webhooks.stuck',
            $db->table('stripe_events')->whereIn('growth_processing_state', ['received', 'retry'])
                ->where('created_at <', gmdate('Y-m-d H:i:s', time() - 3600))->countAllResults(),
            'webhook events stuck >1h — run growth:reconcile');
        $this->check('webhooks.dead',
            $db->table('stripe_events')->where('growth_processing_state', 'dead')->countAllResults(),
            'dead webhook events — reconcile against Stripe');

        // ---- commerce -------------------------------------------------------
        $this->check('orders.unfulfilled',
            $db->table('growth_orders')->where('status', 'paid')
                ->where('paid_at <', gmdate('Y-m-d H:i:s', time() - 86400))->countAllResults(),
            'orders paid >24h without fulfillment');

        // ---- leads ----------------------------------------------------------
        $this->check('leads.stale_reservation',
            $db->table('consumer_leads')->where('status', 'reserved')
                ->where('expires_at <', $now)->countAllResults(),
            'reserved leads past hold expiry — run the hold sweep');

        // ---- capacity -------------------------------------------------------
        $this->check('capacity.stale',
            $db->table('provider_markets')->where('status', 'approved')
                ->where('capacity_valid_until IS NOT NULL', null, false)
                ->where('capacity_valid_until <', $now)->countAllResults(),
            'provider capacity confirmations expired — matching pauses until reconfirmed');

        if ($db->tableExists('website_exports')) {
            $this->check('exports stuck building > 1h', (int) $db->table('website_exports')
                ->where('status', 'building')
                ->where('updated_at <', gmdate('Y-m-d H:i:s', time() - 3600))->countAllResults(),
                'export.generate jobs may be dying — check growth:work logs');
            $this->check('queued exports older than 24h', (int) $db->table('website_exports')
                ->where('status', 'queued')
                ->where('created_at <', gmdate('Y-m-d H:i:s', time() - 86400))->countAllResults(),
                'export.generate jobs not being consumed — is growth:work on cron?');
        }

        // ---- leases ----------------------------------------------------------
        $this->check('leases.overdue_expiry',
            $db->table('asset_leases')->where('status', 'active')
                ->where('ends_at <', $now)->countAllResults(),
            'active leases past term end — run growth:leases (request-time expiry still protects serving)');
        $this->check('leases.stale_reservation',
            $db->table('asset_leases')->where('status', 'reserved')
                ->where('reserved_until <', $now)->countAllResults(),
            'unpaid lease reservations past reservation window');

        // ---- SEO ---------------------------------------------------------------
        $this->check('seo.connections',
            $db->table('seo_connections')->where('status', 'error')->countAllResults(),
            'SEO connections in error state — reauthorization needed');

        // ---- work queue --------------------------------------------------------
        $this->check('work.sla_breach',
            $db->table('growth_work_items')
                ->whereIn('status', ['open', 'claimed', 'in_progress', 'blocked'])
                ->where('sla_due_at IS NOT NULL', null, false)
                ->where('sla_due_at <', $now)->countAllResults(),
            'active work items past SLA');

        CLI::newLine();
        if ($this->warnings === 0) {
            CLI::write('growth:ops — all checks clear', 'green');
            return;
        }
        CLI::write("growth:ops — {$this->warnings} warning(s)", 'red');
        exit(1);
    }

    private function check(string $name, int $count, string $hint): void
    {
        if ($count === 0) {
            CLI::write(str_pad('  OK   ', 8) . str_pad($name, 28) . '0', 'green');
            return;
        }
        $this->warnings++;
        CLI::write(str_pad('  WARN ', 8) . str_pad($name, 28) . $count . ' — ' . $hint, 'yellow');
    }
}
