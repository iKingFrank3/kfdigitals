<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Paid-order fulfillment for domain + hosting purposes (T2).
 * Domain work is manual — fulfillment creates the registry row and the
 * staff fulfillment task; the order is 'fulfilled' once the request is
 * queued because the commercial event is "your request is in the system
 * and being worked", not "the registrar accepted it".
 *
 * domain_registration orders bundle 3 months of comp hosting
 * (owner-approved T2 bundle).
 */
class DomainFulfillment
{
    private const COMP_MONTHS = 3;

    public function __construct(private readonly BaseConnection $db)
    {
    }

    public function fulfillPaidOrder(array $order, array $offer): void
    {
        $snap    = json_decode((string) ($offer['snapshot'] ?? '{}'), true) ?: [];
        $facts   = (array) ($snap['facts'] ?? []);
        $userId  = (int) ($order['buyer_user_id'] ?? 0);
        if ($userId < 1) {
            throw new \RuntimeException('domain orders require a bound user');
        }

        $purpose = (string) $offer['purpose'];
        $svc     = new DomainService($this->db);
        $now     = gmdate('Y-m-d H:i:s');

        if ($purpose === 'hosting_package') {
            $svc->grantHosting($userId, (string) ($facts['package'] ?? 'standard'), (int) $order['id'],
                isset($facts['site_id']) ? (int) $facts['site_id'] : null);
            $this->markFulfilled($order, $now);
            return;
        }

        $host = strtolower(trim((string) ($facts['domain'] ?? '')));
        $kind = match ($purpose) {
            'domain_registration' => 'register',
            'domain_transfer'     => 'transfer',
            'domain_connect'      => 'connect',
            default               => null,
        };
        if ($kind === null || $host === '') {
            throw new \RuntimeException('domain offer missing host/kind facts for order ' . $order['id']);
        }

        $r = $svc->requestDomain($host, $kind, $userId, (int) $order['id'], [
            'offer_id' => (int) $offer['id'],
            'order_id' => (int) $order['id'],
        ]);
        if (! empty($r['error'])) {
            throw new \RuntimeException('domain request rejected: ' . $r['error'] . ' for order ' . $order['id']);
        }

        if ($purpose === 'domain_registration') {
            // Bundle: 3 months comp hosting with every domain purchase.
            $svc->grantHosting($userId, 'domain_bundle_comp', (int) $order['id'],
                null, gmdate('Y-m-d H:i:s', strtotime('+3 months')));
        }

        $this->markFulfilled($order, $now);
    }

    private function markFulfilled(array $order, string $now): void
    {
        $this->db->table('growth_orders')->where('id', $order['id'])->update([
            'status' => 'fulfilled', 'fulfilled_at' => $now, 'updated_at' => $now,
        ]);
    }
}
