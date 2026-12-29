<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * managed_seo fulfillment (Phase 8).
 *
 * A paid managed-SEO order creates/activates the buyer's seo_target —
 * measurement, not content control. The buyer's site_id comes from the
 * offer snapshot; without one the order parks in review rather than
 * guessing which site is meant. Cancellation is webhook-driven
 * (customer.subscription.deleted → SeoService::pauseSiteTarget) and
 * touches ONLY the target row — site, hosting, and the site's own
 * subscription are independent by contract.
 */
class ManagedSeoFulfillment
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function fulfillPaidOrder(array $order, array $offer): void
    {
        $snapshot    = json_decode((string) ($offer['snapshot'] ?? ''), true) ?: [];
        $siteId      = (int) ($snapshot['facts']['site_id'] ?? 0);
        $externalUrl = trim((string) ($snapshot['facts']['external_url'] ?? ''));

        // P8.8: externally-hosted managed SEO — measurement + advisory
        // only; no site binding, no publish rights.
        if ($externalUrl !== '') {
            $seo = new SeoService($this->db);
            $res = $seo->enableExternalTarget($externalUrl,
                $order['buyer_user_id'] ? (int) $order['buyer_user_id'] : null);
            if (! $res['ok']) {
                throw new \RuntimeException('external seo target enable failed: ' . $res['error']);
            }
            $this->db->table('growth_orders')->where('id', (int) $order['id'])->update([
                'status'       => 'fulfilled',
                'fulfilled_at' => gmdate('Y-m-d H:i:s'),
                'updated_at'   => gmdate('Y-m-d H:i:s'),
            ]);
            return;
        }

        if ($siteId <= 0 && ! empty($order['buyer_user_id'])) {
            // Buyer with exactly one site — unambiguous.
            $sites = $this->db->table('user_templates')
                ->where('user_id', (int) $order['buyer_user_id'])
                ->whereIn('status', ['draft', 'published'])
                ->get()->getResultArray();
            if (count($sites) === 1) {
                $siteId = (int) $sites[0]['id'];
            }
        }

        if ($siteId <= 0) {
            throw new \RuntimeException('managed_seo order ' . $order['id'] . ' has no resolvable site_id');
        }

        // The buyer must own the site — never attach measurement to a
        // site the purchaser doesn't control.
        $site = $this->db->table('user_templates')->where('id', $siteId)->get()->getRowArray();
        if (! $site || (! empty($order['buyer_user_id']) && (int) $site['user_id'] !== (int) $order['buyer_user_id'])) {
            throw new \RuntimeException('managed_seo order ' . $order['id'] . ' site ownership mismatch');
        }

        $seo = new SeoService($this->db);
        $res = $seo->enableSiteTarget($siteId, $order['buyer_user_id'] ? (int) $order['buyer_user_id'] : null);
        if (! $res['ok']) {
            throw new \RuntimeException('managed_seo target enable failed: ' . $res['error']);
        }

        $this->db->table('growth_orders')->where('id', (int) $order['id'])->update([
            'status'       => 'fulfilled',
            'fulfilled_at' => gmdate('Y-m-d H:i:s'),
            'updated_at'   => gmdate('Y-m-d H:i:s'),
        ]);

        // Baseline snapshot so future recommendations have a "before" —
        // mirrors what publish() does for asset targets.
        $targetId = (int) $res['target_id'];
        $hasVersion = $this->db->table('seo_page_versions')->where('target_id', $targetId)->countAllResults() > 0;
        if (! $hasVersion) {
            $content = json_decode((string) ($site['content'] ?? ''), true);
            if (is_array($content) && $content !== []) {
                $this->db->table('seo_page_versions')->insert([
                    'target_id'    => $targetId,
                    'lease_id'     => null,
                    'scope'        => 'customer',
                    'revision'     => 1,
                    'template_id'  => (int) ($site['template_id'] ?? 0) ?: 1,
                    'content'      => (string) $site['content'],
                    'content_hash' => MarketAssetPublisher::hashContent($content),
                    'based_on_id'  => null,
                    'reason'       => 'initial',
                    'created_by'   => null,
                    'created_at'   => gmdate('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}
