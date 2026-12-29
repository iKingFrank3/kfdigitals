<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Commercial domain ops (T2): connect / register / transfer / assist.
 * Registrar work is manual — requests land in domain_fulfillment_tasks
 * for staff; registrar APIs automate those rows later.
 *
 * Ownership rules enforced here:
 *  - kfdigitals.com and every market-asset host are kf_retained and can
 *    never become kf_transferable or transfer out.
 *  - Only a domain row already marked kf_transferable may be sold.
 *  - Customer is the preferred registrant; delegated_mgmt records the
 *    KF management grant.
 */
class DomainService
{
    /** Suffixes that can never be sold or transferred. */
    private const RETAINED_SUFFIXES = ['kfdigitals.com'];

    public function __construct(private readonly BaseConnection $db)
    {
    }

    /** True when a host is structurally non-transferable. */
    public function isRetainedHost(string $host): bool
    {
        $host = strtolower(trim($host));
        foreach (self::RETAINED_SUFFIXES as $suf) {
            if ($host === $suf || str_ends_with($host, '.' . $suf)) {
                return true;
            }
        }
        if ($this->db->tableExists('host_claims')) {
            $label = explode('.', $host)[0] ?? '';
            $claim = $this->db->table('host_claims')->where('host_label', $label)->get()->getRowArray();
            if ($claim && ($claim['claim_type'] ?? '') === 'market_asset') {
                return true;
            }
        }
        return false;
    }

    public function domainRow(int $id): ?array
    {
        return $this->db->table('growth_domains')->where('id', $id)->get()->getRowArray() ?: null;
    }

    public function domainByHost(string $host): ?array
    {
        return $this->db->table('growth_domains')->where('host', strtolower(trim($host)))->get()->getRowArray() ?: null;
    }

    public function customerDomains(int $userId): array
    {
        return $this->db->table('growth_domains')->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')->get()->getResultArray();
    }

    /**
     * Record a commercial domain request → registry row + manual
     * fulfillment task. Returns ['id'=>domain_id] or ['error'=>…].
     *
     * @param string $kind register|transfer|connect|assist
     */
    public function requestDomain(string $host, string $kind, ?int $userId, ?int $orderId = null, array $payload = []): array
    {
        $host = strtolower(trim($host));
        if (! in_array($kind, ['register', 'transfer', 'connect', 'assist'], true)) {
            return ['error' => 'unknown_kind'];
        }
        if (! preg_match('/^(?:[a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host)) {
            return ['error' => 'invalid_domain'];
        }
        if ($this->isRetainedHost($host)) {
            return ['error' => 'domain_retained', 'message' => 'KF-owned hosts are not for sale or transfer'];
        }
        if ($kind === 'transfer') {
            $row = $this->domainByHost($host);
            if (! $row || $row['owner_type'] !== 'kf_transferable') {
                return ['error' => 'not_transferable', 'message' => 'Only domains explicitly listed for transfer can be purchased'];
            }
        } elseif ($kind === 'connect' && $this->domainByHost($host)) {
            return ['error' => 'already_registered_here'];
        } elseif ($kind === 'register' && $this->domainByHost($host)) {
            return ['error' => 'already_registered_here'];
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transStart();
        try {
            if ($kind === 'transfer') {
                // The domain row already exists (listed via listForTransfer) —
                // link the buyer + order, don't re-insert (unique host).
                $row = $this->domainByHost($host);
                $this->db->table('growth_domains')->where('id', $row['id'])->update([
                    'user_id'    => $userId,
                    'order_id'   => $orderId,
                    'status'     => 'transfer_pending',
                    'updated_at' => $now,
                ]);
                $domainId = (int) $row['id'];
            } else {
                $this->db->table('growth_domains')->insert([
                    'host'           => $host,
                    'owner_type'     => 'customer',
                    'user_id'        => $userId,
                    'registrant'     => 'customer',
                    'delegated_mgmt' => 1,
                    'status'         => 'pending',
                    'order_id'       => $orderId,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
                $domainId = (int) $this->db->insertID();
            }
            $this->db->table('domain_fulfillment_tasks')->insert([
                'domain_id'    => $domainId,
                'kind'         => $kind,
                'status'       => 'open',
                'payload_json' => json_encode($payload),
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
            $taskId = (int) $this->db->insertID();
            if (! $this->db->transComplete()) {
                $this->db->transRollback();
                return ['error' => 'request failed'];
            }
            return ['id' => $domainId, 'task_id' => $taskId];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'DomainService::requestDomain: ' . $e->getMessage());
            return ['error' => 'request failed'];
        }
    }

    /** Register an independently-registered KF domain as transferable for sale. */
    public function listForTransfer(string $host, int $staffId): array
    {
        $host = strtolower(trim($host));
        if ($this->isRetainedHost($host)) {
            return ['error' => 'domain_retained'];
        }
        $row = $this->domainByHost($host);
        $now = gmdate('Y-m-d H:i:s');
        if ($row) {
            if ($row['owner_type'] === 'customer') {
                return ['error' => 'customer_owned'];
            }
            $this->db->table('growth_domains')->where('id', $row['id'])
                ->update(['owner_type' => 'kf_transferable', 'status' => 'active', 'updated_at' => $now]);
            return ['id' => (int) $row['id']];
        }
        $this->db->table('growth_domains')->insert([
            'host' => $host, 'owner_type' => 'kf_transferable', 'registrant' => 'kf',
            'delegated_mgmt' => 0, 'status' => 'active',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        return ['id' => (int) $this->db->insertID()];
    }

    /** Staff queue: open fulfillment tasks with domain rows. */
    public function openTasks(): array
    {
        return $this->db->table('domain_fulfillment_tasks t')
            ->select('t.*, d.host, d.user_id, d.owner_type, d.status AS domain_status')
            ->join('growth_domains d', 'd.id = t.domain_id')
            ->whereIn('t.status', ['open', 'in_progress', 'blocked'])
            ->orderBy('t.created_at', 'ASC')->get()->getResultArray();
    }

    /**
     * Complete a fulfillment task: marks the domain active (or
     * transferred for transfer tasks) — the manual staff action.
     */
    public function completeTask(int $taskId, int $staffId, array $resolution = []): array
    {
        $task = $this->db->table('domain_fulfillment_tasks')->where('id', $taskId)->get()->getRowArray();
        if (! $task) {
            return ['error' => 'task_not_found'];
        }
        if (! in_array($task['status'], ['open', 'in_progress', 'blocked'], true)) {
            return ['error' => 'task_closed'];
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->transStart();
        try {
            $this->db->table('domain_fulfillment_tasks')->where('id', $taskId)->update([
                'status'          => 'done',
                'assigned_to'     => $staffId,
                'resolution_json' => json_encode($resolution),
                'updated_at'      => $now,
            ]);
            $newStatus = $task['kind'] === 'transfer' ? 'transferred' : 'active';
            $this->db->table('growth_domains')->where('id', $task['domain_id'])->update([
                'status'         => $newStatus,
                'registrar_ref'  => $resolution['registrar_ref'] ?? null,
                'renewal_due_at' => $resolution['renewal_due_at'] ?? null,
                'updated_at'     => $now,
            ]);
            if (! $this->db->transComplete()) {
                $this->db->transRollback();
                return ['error' => 'completion failed'];
            }
            return ['ok' => true, 'domain_status' => $newStatus];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'DomainService::completeTask: ' . $e->getMessage());
            return ['error' => 'completion failed'];
        }
    }

    public function failTask(int $taskId, int $staffId, string $reason): array
    {
        $task = $this->db->table('domain_fulfillment_tasks')->where('id', $taskId)->get()->getRowArray();
        if (! $task) {
            return ['error' => 'task_not_found'];
        }
        $this->db->table('domain_fulfillment_tasks')->where('id', $taskId)->update([
            'status'          => 'blocked',
            'assigned_to'     => $staffId,
            'resolution_json' => json_encode(['reason' => mb_substr($reason, 0, 500)]),
            'updated_at'      => gmdate('Y-m-d H:i:s'),
        ]);
        return ['ok' => true];
    }

    // --------------------------------------------------- hosting grants --

    /**
     * Grant a hosting entitlement (e.g. the domain-purchase bundle).
     * comp_until is the promo end; cancellation never touches export rights.
     */
    public function grantHosting(int $userId, string $package, ?int $orderId, ?int $siteId = null, ?string $compUntil = null): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('hosting_entitlements')->insert([
            'user_id' => $userId, 'site_id' => $siteId, 'package' => $package,
            'order_id' => $orderId, 'comp_until' => $compUntil,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        return (int) $this->db->insertID();
    }

    public function activeHosting(int $userId): array
    {
        return $this->db->table('hosting_entitlements')
            ->where('user_id', $userId)->where('status', 'active')
            ->orderBy('created_at', 'DESC')->get()->getResultArray();
    }

    /**
     * Cancel a hosting entitlement. Per T2.6/A2.1 this touches ONLY the
     * entitlement row — website ownership, export rights (website_exports
     * + fulfilled orders), and the site itself are never revoked by a
     * hosting cancellation.
     * @return array{ok:bool,error:?string}
     */
    public function cancelHosting(int $userId, int $entitlementId): array
    {
        $row = $this->db->table('hosting_entitlements')
            ->where('id', $entitlementId)->where('user_id', $userId)->get()->getRowArray();
        if (! $row) {
            return ['ok' => false, 'error' => 'not_found'];
        }
        if ($row['status'] !== 'active') {
            return ['ok' => false, 'error' => 'not_active'];
        }
        $this->db->table('hosting_entitlements')->where('id', $entitlementId)->update([
            'status'       => 'cancelled',
            'cancelled_at' => gmdate('Y-m-d H:i:s'),
            'updated_at'   => gmdate('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'error' => null];
    }
}
