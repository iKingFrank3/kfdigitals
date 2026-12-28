<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * Independent site-copy purchases (Phase 7).
 *
 * Contract rules (docs/growth/TASKS.md Phase 7):
 *  - A copy sale NEVER transfers the hostname, the asset, the research,
 *    the leads, the analytics, or any renter data — it produces an
 *    INDEPENDENT customer site on the buyer's own account.
 *  - Content is pinned to a source revision and sanitized: identity,
 *    tracking, prior contacts, external links, source-domain references
 *    and lead data are all stripped before the copy lands.
 *  - The purchase neither ends nor extends any lease — leases and copies
 *    are orthogonal contracts.
 */
class SiteCopyService
{
    private BaseConnection $db;

    /** Content keys that must never survive into a buyer's copy. */
    private const STRIP_KEY_PATTERN = '/(email|phone|contact|address|tracking|pixel|gtag|analytics|tag_manager|facebook|meta_pixel|lease|provider|lead_|_leads|credential|token|secret|password|_pw|domain)/i';

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    private function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    /**
     * Verified-payment fulfillment for a site_copy offer. Runs inside the
     * webhook transaction. Idempotent via UNIQUE fulfilled_site_id.
     */
    public function fulfillPaidOrder(array $order, array $offer): void
    {
        if (! empty($order['fulfilled_site_id'])) {
            $this->db->table('growth_orders')->where('id', $order['id'])->update([
                'status' => 'fulfilled', 'fulfilled_at' => $this->now(), 'updated_at' => $this->now(),
            ]);
            return; // replay — nothing to redo
        }

        // ---- source content: pinned revision preferred --------------------
        $templateId = null;
        $content    = null;
        if (! empty($offer['source_revision_id'])) {
            $rev = $this->db->table('seo_page_versions')->where('id', $offer['source_revision_id'])->get()->getRowArray();
            if ($rev) {
                $templateId = (int) $rev['template_id'];
                $content    = json_decode((string) $rev['content'], true);
            }
        }
        if ($content === null && ! empty($offer['asset_id'])) {
            $asset = $this->db->table('market_assets')->where('id', $offer['asset_id'])->get()->getRowArray();
            if ($asset && ! empty($asset['neutral_content'])) {
                $templateId = (int) $asset['template_id'];
                $content    = json_decode((string) $asset['neutral_content'], true);
            }
        }
        if (! is_array($content) || $templateId === null || $templateId <= 0) {
            $this->parkReview((int) $order['id'], 'copy_source_unavailable');
            return;
        }

        // ---- buyer binding -------------------------------------------------
        $userId = (int) ($order['buyer_user_id'] ?? 0);
        if ($userId <= 0) {
            $snapshot = json_decode((string) $offer['snapshot'], true) ?: [];
            $email    = (string) ($snapshot['facts']['buyer_email'] ?? '');
            if ($email !== '') {
                $userId = (int) ($this->db->table('users')->select('id')->where('email', $email)->get()->getRow('id') ?? 0);
            }
        }
        if ($userId <= 0) {
            $this->parkReview((int) $order['id'], 'buyer_not_bound');
            return;
        }
        $user = $this->db->table('users')->where('id', $userId)->get()->getRowArray();
        if (! $user) {
            $this->parkReview((int) $order['id'], 'buyer_missing');
            return;
        }

        $clean = $this->sanitize($content);
        $slug  = $this->uniqueSlug('copy-' . $userId);

        // Draft — the buyer reviews their copy in their own editor before
        // publishing; a copy purchase never silently goes live.
        $this->db->table('user_templates')->insert([
            'user_id'      => $userId,
            'template_id'  => $templateId,
            'slug'         => $slug,
            'content'      => json_encode($clean, JSON_UNESCAPED_SLASHES),
            'status'       => 'draft',
            'domain'       => null,
            'published_at' => null,
        ]);
        $siteId = (int) $this->db->insertID();

        if (! empty($offer['asset_id'])) {
            $this->lifecycle((int) $offer['asset_id'], 'copy_sold', 'system', null, [
                'order_id' => (int) $order['id'], 'site_id' => $siteId,
            ]);
        }

        $this->db->table('growth_orders')->where('id', $order['id'])->update([
            'status'            => 'fulfilled',
            'fulfilled_site_id' => $siteId,
            'fulfilled_at'      => $this->now(),
            'updated_at'        => $this->now(),
        ]);
    }

    /**
     * Recursive copy sanitizer. Denylist on KEYS (identity/tracking/lead
     * data never crosses) + string-value scrubbing (absolute URLs, email
     * addresses, phone-shaped strings) — what remains is layout + copy.
     */
    public function sanitize($value): mixed
    {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                if (is_string($k) && preg_match(self::STRIP_KEY_PATTERN, $k)) {
                    continue;
                }
                $v = $this->sanitize($v);
                if ($v === null && ! is_array($v)) {
                    continue; // dropped scalar
                }
                $out[$k] = $v;
            }
            return $out;
        }
        if (! is_string($value)) {
            return $value;
        }
        $s = $value;
        // Absolute external URLs never transfer — a copied page must not
        // hotlink the source asset, its tracking, or third-party endpoints.
        if (preg_match('#https?://#i', $s)) {
            return null;
        }
        // Free-text email addresses / phone numbers are identity data.
        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $s)) {
            return null;
        }
        if (preg_match('/\(?\d{3}\)?[ \-.]?\d{3}[ \-.]?\d{4}/', $s)) {
            return null;
        }
        return $s;
    }

    private function uniqueSlug(string $seed): string
    {
        $base = strtolower(preg_replace('/[^a-z0-9]+/', '-', $seed)) ?: 'copy';
        $candidate = $base;
        $i = 2;
        while ($this->db->table('user_templates')->where('slug', $candidate)->countAllResults() > 0) {
            $candidate = $base . '-' . $i;
            $i++;
        }
        return mb_substr($candidate, 0, 100);
    }

    private function parkReview(int $orderId, string $reason): void
    {
        $this->db->table('growth_orders')->where('id', $orderId)->update([
            'status'        => 'review',
            'review_reason' => mb_substr('site_copy:' . $reason, 0, 255),
            'updated_at'    => $this->now(),
        ]);
    }

    private function lifecycle(int $assetId, string $event, string $actorType, ?int $actorId, array $details): void
    {
        if (! $this->db->tableExists('asset_lifecycle_events')) {
            return;
        }
        $this->db->table('asset_lifecycle_events')->insert([
            'asset_type'   => 'market_asset',
            'asset_id'     => $assetId,
            'event'        => $event,
            'actor_type'   => $actorType,
            'actor_id'     => $actorId,
            'details_json' => json_encode($details),
            'occurred_at'  => $this->now(),
        ]);
    }
}
