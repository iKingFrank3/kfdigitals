<?php

namespace App\Commands;

use App\Services\Growth\JobQueue;
use App\Services\Growth\Outbox;
use App\Services\Growth\WebhookDispatcher;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Recovery sweep: requeues work whose lease expired mid-processing across
 * all three durable-execution surfaces (jobs, outbox, webhook events).
 * This is the crash-recovery path — handlers must be idempotent because
 * recovered items re-execute. Run on cron alongside the workers.
 *
 *   php spark growth:reconcile
 */
class GrowthReconcile extends BaseCommand
{
    protected $group       = 'Growth';
    protected $name        = 'growth:reconcile';
    protected $description = 'Recover stale-locked growth jobs, outbox events and webhook events.';

    public function run(array $params)
    {
        $jobs     = (new JobQueue())->recoverStale();
        $outbox   = (new Outbox())->recoverStale();
        $webhooks = (new WebhookDispatcher())->recoverStale();

        CLI::write("recovered: jobs={$jobs} outbox={$outbox} webhooks={$webhooks}", 'green');

        $jq = (new JobQueue())->counts();
        $oq = (new Outbox())->counts();
        $wq = (new WebhookDispatcher())->counts();

        CLI::write(sprintf(
            'state: jobs[queued=%d running=%d dead=%d] outbox[pending=%d retry=%d dead=%d] webhooks[received=%d retry=%d dead=%d]',
            $jq['queued'],
            $jq['running'],
            $jq['dead'],
            $oq['pending'],
            $oq['retry'],
            $oq['dead'],
            $wq['received'],
            $wq['retry'],
            $wq['dead']
        ));

        $this->reconcileCommerce();
        $this->reconcileExports();
    }

    /**
     * Phase 6 commerce recovery. Two passes, both driven by AUTHORITATIVE
     * Stripe state (raw webhook payloads are never stored by design):
     *
     *   replay — stripe_events rows in 'retry' whose backoff elapsed are
     *            re-fetched from the Stripe API by event id and reprocessed
     *            through the same idempotent path as live delivery.
     *
     *   sweep  — growth orders still 'pending' with a checkout session older
     *            than 30 minutes are checked directly against Stripe. A
     *            completed+paid session is processed under a deterministic
     *            synthetic claim key so repeated sweeps collapse.
     */
    private function reconcileExports(): void
    {
        $db = \Config\Database::connect();
        if (! $db->tableExists('website_exports')) {
            return;
        }
        $expired = (new \App\Services\Growth\ExportService($db))->expireStale();
        if ($expired > 0) {
            CLI::write('exports: ' . $expired . ' download link(s) expired', 'yellow');
        }
    }

    private function reconcileCommerce(): void
    {
        $db     = \Config\Database::connect();
        $orders = new \App\Services\Growth\GrowthOrderService($db);

        $due = $orders->dueForRetry();
        if ($due === [] && ! $this->hasStalePending($db)) {
            CLI::write('commerce: nothing due', 'light_gray');
            return;
        }

        $key = env('STRIPE_SECRET_KEY') ?: env('STRIPE_SECRET') ?: '';
        if ($key === '') {
            CLI::write('commerce: STRIPE key missing — skipping replay/sweep', 'red');
            return;
        }
        require_once ROOTPATH . 'vendor/autoload.php';
        \Stripe\Stripe::setApiKey($key);

        // ---- pass 1: replay due retry events -------------------------------
        $replayed = 0;
        foreach ($due as $row) {
            try {
                $eventId = (string) $row['event_id'];
                if (str_starts_with($eventId, 'sweep:')) {
                    // Synthetic sweep claims are not real Stripe events —
                    // rebuild them from the authoritative session instead of
                    // asking the events API for an id that cannot exist.
                    $session = \Stripe\Checkout\Session::retrieve(substr($eventId, 6));
                    $event   = json_decode(json_encode([
                        'id'   => $eventId,
                        'type' => 'checkout.session.completed',
                        'data' => ['object' => $session],
                    ]));
                } else {
                    $event = \Stripe\Event::retrieve($eventId);
                }
                $orders->process($event);
                $replayed++;
            } catch (\Throwable $e) {
                CLI::write('  replay failed for ' . $row['event_id'] . ': ' . $e->getMessage(), 'red');
            }
        }

        // ---- pass 2: sweep stale pending orders ----------------------------
        $swept = 0;
        $stale = $db->table('growth_orders')
            ->where('status', 'pending')
            ->where('stripe_checkout_session_id IS NOT NULL', null, false)
            ->where('created_at <=', date('Y-m-d H:i:s', time() - 1800))
            ->limit(20)
            ->get()->getResultArray();

        foreach ($stale as $order) {
            try {
                $session = \Stripe\Checkout\Session::retrieve((string) $order['stripe_checkout_session_id']);
                if (($session->payment_status ?? '') !== 'paid') {
                    if (($session->status ?? '') === 'expired') {
                        // Buyer never paid and the session is dead — the
                        // order can never complete. Cancel it so lead holds
                        // release through normal expiry.
                        $db->table('growth_orders')->where('id', $order['id'])->where('status', 'pending')
                            ->update(['status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')]);
                    }
                    continue;
                }
                // Synthesize the completion event under a deterministic key —
                // replaying the sweep collapses on the same claim row instead
                // of double-processing.
                $synthetic = json_decode(json_encode([
                    'id'   => 'sweep:' . $session->id,
                    'type' => 'checkout.session.completed',
                    'data' => ['object' => $session],
                ]));
                $orders->process($synthetic);
                $swept++;
            } catch (\Throwable $e) {
                CLI::write('  sweep failed for order ' . $order['id'] . ': ' . $e->getMessage(), 'red');
            }
        }

        CLI::write("commerce: replayed={$replayed} swept={$swept}", 'green');
    }

    private function hasStalePending($db): bool
    {
        return $db->table('growth_orders')
            ->where('status', 'pending')
            ->where('stripe_checkout_session_id IS NOT NULL', null, false)
            ->where('created_at <=', date('Y-m-d H:i:s', time() - 1800))
            ->countAllResults() > 0;
    }
}
