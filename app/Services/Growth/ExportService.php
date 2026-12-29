<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * P8.7 (T2/A2.2) — export eligibility + lifecycle.
 *
 * Rights rule: a fulfilled `website_package` or `site_copy` order grants
 * perpetual export rights to the site it provisioned
 * (growth_orders.fulfilled_site_id). Hosting cancellation never removes
 * the right; leases NEVER confer it.
 */
class ExportService
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    /**
     * Sites the user may export: fulfilled purchase orders → sites.
     * @return array<int, array{site_id:int,name:string,domain:string,order_id:int,purpose:string}>
     */
    public function eligibleSources(int $userId): array
    {
        return $this->db->table('growth_orders o')
            ->select('o.id AS order_id, go.purpose, ut.id AS site_id, ut.slug AS name, ut.domain')
            ->join('growth_offers go', 'go.id = o.offer_id')
            ->join('user_templates ut', 'ut.id = o.fulfilled_site_id')
            ->where('o.buyer_user_id', $userId)
            ->where('o.status', 'fulfilled')
            ->whereIn('go.purpose', ['website_package', 'site_copy'])
            ->where('o.fulfilled_site_id IS NOT NULL', null, false)
            ->get()->getResultArray() ?: [];
    }

    /** Does this user hold export rights to this site? */
    public function canExport(int $userId, int $siteId): ?array
    {
        foreach ($this->eligibleSources($userId) as $r) {
            if ((int) $r['site_id'] === $siteId) {
                return $r;
            }
        }
        return null;
    }

    /**
     * Kinds each purchase purpose may export (A2.2/T2.4): the standalone
     * PHP/MySQL distribution ships only with outright website purchases —
     * site_copy stays static-only.
     */
    private const KINDS_BY_PURPOSE = [
        'website_package' => ['static', 'php'],
        'site_copy'       => ['static'],
    ];

    /** Export kinds the user may request for a site ('' = ineligible). */
    public function kindsFor(int $userId, int $siteId): array
    {
        $src = $this->canExport($userId, $siteId);
        if ($src === null) {
            return [];
        }
        return self::KINDS_BY_PURPOSE[(string) $src['purpose']] ?? ['static'];
    }

    /**
     * Queue an export for an eligible site. Idempotent per (site, kind) —
     * one queued/building export of each kind per site at a time.
     * @return array{id?:int,error?:string}
     */
    public function requestExport(int $userId, int $siteId, string $kind = 'static'): array
    {
        $src = $this->canExport($userId, $siteId);
        if ($src === null) {
            return ['error' => 'not_eligible'];
        }
        if (! in_array($kind, $this->kindsFor($userId, $siteId), true)) {
            return ['error' => 'kind_not_supported'];
        }

        $active = $this->db->table('website_exports')
            ->where('user_id', $userId)
            ->where('source_type', 'user_template')->where('source_id', $siteId)
            ->where('kind', $kind)
            ->whereIn('status', ['queued', 'building'])
            ->get()->getRowArray();
        if ($active) {
            return ['id' => (int) $active['id']]; // already in flight
        }

        $version = (int) ($this->db->table('website_exports')
            ->selectMax('version', 'v')
            ->where('source_type', 'user_template')->where('source_id', $siteId)
            ->where('kind', $kind)
            ->get()->getRowArray()['v'] ?? 0) + 1;

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('website_exports')->insert([
            'user_id'     => $userId,
            'source_type' => 'user_template',
            'source_id'   => $siteId,
            'kind'        => $kind,
            'order_id'    => (int) $src['order_id'],
            'status'      => 'queued',
            'version'     => $version,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        $id = (int) $this->db->insertID();

        (new JobQueue($this->db))->enqueue(
            StaticExportService::JOB_TYPE,
            ['export_id' => $id],
            'export:' . $id
        );
        $this->audit($userId, 'export_queued', $id, ['site_id' => $siteId, 'kind' => $kind, 'version' => $version]);
        return ['id' => $id];
    }

    /** Export rows for the account list. */
    public function listExports(int $userId): array
    {
        return $this->db->table('website_exports')
            ->where('user_id', $userId)
            ->orderBy('id', 'DESC')->get()->getResultArray() ?: [];
    }

    /**
     * Authorize + resolve a download. Session-owned only: the export row
     * must belong to the caller, be ready, and be unexpired.
     * @return array{path?:string,name?:string,error?:string}
     */
    public function authorizeDownload(int $userId, int $exportId): array
    {
        $row = $this->db->table('website_exports')->where('id', $exportId)->get()->getRowArray();
        if (! $row || (int) $row['user_id'] !== $userId) {
            return ['error' => 'not_found'];
        }
        if ($row['status'] !== 'ready') {
            return ['error' => $row['status'] === 'expired' ? 'expired' : 'not_ready'];
        }
        if (! empty($row['expires_at']) && strtotime((string) $row['expires_at'] . ' UTC') <= time()) {
            $this->db->table('website_exports')->where('id', $exportId)
                ->update(['status' => 'expired', 'updated_at' => gmdate('Y-m-d H:i:s')]);
            return ['error' => 'expired'];
        }
        $path = (string) ($row['storage_path'] ?? '');
        if ($path === '' || ! is_file($path)) {
            return ['error' => 'file_missing'];
        }

        $this->db->table('website_exports')->where('id', $exportId)
            ->update(['downloaded_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s')]);
        $this->audit($userId, 'export_downloaded', $exportId, ['sha256' => (string) $row['sha256']]);

        return ['path' => $path, 'name' => 'website-export-' . $exportId . '-v' . $row['version'] . '.zip'];
    }

    /** Converge rows past their download window (called by growth:ops sweep). */
    public function expireStale(): int
    {
        $affected = $this->db->table('website_exports')
            ->where('status', 'ready')
            ->where('expires_at IS NOT NULL', null, false)
            ->where('expires_at <=', gmdate('Y-m-d H:i:s'))
            ->update(['status' => 'expired', 'updated_at' => gmdate('Y-m-d H:i:s')]);
        return (int) $affected;
    }

    private function audit(int $actorId, string $action, int $exportId, array $meta = []): void
    {
        try {
            if (! $this->db->tableExists('staff_audit')) {
                return;
            }
            $this->db->table('staff_audit')->insert([
                'actor_id'    => $actorId,
                'action'      => $action,
                'target_type' => 'website_export',
                'target_id'   => $exportId,
                'meta'        => json_encode($meta, JSON_UNESCAPED_SLASHES),
                'created_at'  => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'export audit failed :: ' . $e->getMessage());
        }
    }
}
