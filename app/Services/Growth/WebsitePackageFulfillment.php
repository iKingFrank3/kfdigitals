<?php

namespace App\Services\Growth;

use CodeIgniter\Database\BaseConnection;

/**
 * High-ticket growth website package fulfillment.
 *
 * Contract rules (docs/growth/TASKS.md Phase 6):
 *  - Reuses the existing provisioning machinery — no orphan accounts, no
 *    second provisioning path. The buyer keeps the standard passwordless
 *    setup and editor.
 *  - Creates an INDEPENDENT user_templates site plus exactly one production
 *    task. Stripe retries collapse on the same rows, never duplicate.
 *  - Offers carry the draft/prospect binding frozen at quote time; the
 *    published content is the buyer's own (stripDemo applied, never the
 *    fictional preset).
 */
class WebsitePackageFulfillment
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    /**
     * Fulfill a paid website_package order. Runs inside the webhook
     * transaction — partial work rolls back with it and the event replays.
     */
    public function fulfill(array $order, array $offer): void
    {
        if (! empty($order['fulfilled_site_id'])) {
            $this->db->table('growth_orders')->where('id', $order['id'])->update([
                'status'       => 'fulfilled',
                'fulfilled_at' => $this->now(),
                'updated_at'   => $this->now(),
            ]);
            return; // replay after fulfillment crash — nothing to redo
        }

        $snapshot = json_decode((string) $offer['snapshot'], true) ?: [];
        $facts    = (array) ($snapshot['facts'] ?? []);
        $draftId  = (int) ($offer['draft_id'] ?? 0);
        if ($draftId <= 0) {
            // No source draft means no truthful content to build from —
            // park for staff rather than publishing fiction.
            $this->parkReview((int) $order['id'], 'no_source_draft');
            return;
        }

        $draft = $this->db->table('site_drafts')->where('id', $draftId)->get()->getRowArray();
        if (! $draft) {
            $this->parkReview((int) $order['id'], 'source_draft_missing');
            return;
        }

        // ---- buyer account -------------------------------------------------
        $userId = (int) ($order['buyer_user_id'] ?? 0);
        if ($userId <= 0) {
            $email  = (string) ($facts['buyer_email'] ?? $draft['email'] ?? '');
            $userId = $email !== ''
                ? (int) ($this->db->table('users')->select('id')->where('email', $email)->get()->getRow('id') ?? 0)
                : 0;
        }
        if ($userId <= 0) {
            // Contract: unknown buyers bind through the verified onboarding
            // flow, not silently at payment time. Staff complete binding.
            $this->parkReview((int) $order['id'], 'buyer_not_bound');
            return;
        }
        $user = $this->db->table('users')->where('id', $userId)->get()->getRowArray();
        if (! $user) {
            $this->parkReview((int) $order['id'], 'buyer_missing');
            return;
        }

        // ---- site content: buyer's own draft, demo-subtracted --------------
        $content = json_decode((string) ($draft['content'] ?: '{}'), true) ?: [];
        unset($content['_pw']);
        $tplSlugRow = $this->db->table('templates')->select('slug')->where('id', $draft['template_id'])->get()->getRowArray();
        if ($tplSlugRow && \App\Templates\Manifest::exists((string) $tplSlugRow['slug'])) {
            $content = \App\Templates\Schema::stripDemo(
                $content,
                \App\Templates\Manifest::preset((string) $tplSlugRow['slug'])
            );
        }

        $biz      = (string) ($content['brand']['name'] ?? $content['branding']['business_name'] ?? 'customer');
        $username = $this->uniqueUsername((string) ($draft['web_address'] ?: $biz), $userId);

        // ---- independent site ----------------------------------------------
        $this->db->table('user_templates')->insert([
            'user_id'      => $userId,
            'template_id'  => (int) $draft['template_id'],
            'slug'         => $username,
            'content'      => json_encode($content),
            'status'       => 'published',
            'domain'       => null, // growth packages start on editor/preview; DNS is a production task
            'published_at' => $this->now(),
        ]);
        $siteId = (int) $this->db->insertID();

        // ---- exactly one production task ------------------------------------
        // Check-then-insert: a caught duplicate exception would set
        // transStatus=false and poison the surrounding webhook transaction.
        if ($this->db->tableExists('production_tasks')
            && $this->db->table('production_tasks')
                ->where('user_id', $userId)->where('draft_id', $draftId)
                ->countAllResults() === 0
        ) {
            $this->db->table('production_tasks')->insert([
                'user_id'    => $userId,
                'site_id'    => $siteId,
                'draft_id'   => $draftId,
                'va_id'      => null,
                'title'      => 'Growth website build — ' . mb_substr($biz, 0, 180) . ' (order ' . $order['public_id'] . ')',
                'status'     => 'pending',
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ]);
        }

        // ---- prospect linkage -----------------------------------------------
        if (! empty($offer['prospect_lead_id'])) {
            $this->db->table('leads')->where('id', $offer['prospect_lead_id'])->update([
                'lead_status'  => 'won',
                'funnel_stage' => 'won',
                'username'     => $username,
            ]);
        }

        // ---- order terminal state -------------------------------------------
        // fulfilled_site_id is UNIQUE — a racing duplicate fulfillment fails
        // here and rolls the whole transaction back instead of double-building.
        $this->db->table('growth_orders')->where('id', $order['id'])->update([
            'status'            => 'fulfilled',
            'fulfilled_site_id' => $siteId,
            'fulfilled_at'      => $this->now(),
            'updated_at'        => $this->now(),
        ]);
    }

    private function parkReview(int $orderId, string $reason): void
    {
        $this->db->table('growth_orders')->where('id', $orderId)->update([
            'status'        => 'review',
            'review_reason' => mb_substr('website_package:' . $reason, 0, 255),
            'updated_at'    => $this->now(),
        ]);
    }

    /** Same collision-loop as legacy provisioning. */
    private function uniqueUsername(string $seed, int $userId): string
    {
        $base = strtolower(preg_replace('/[^a-z0-9]+/', '-', strtolower($seed)) ?: 'customer');
        $base = trim($base, '-') !== '' ? trim($base, '-') : 'customer';
        $candidate = $base;
        $i = 2;
        while (true) {
            $row = $this->db->table('users')->select('id')->where('username', $candidate)->get()->getRowArray();
            if (! $row || (int) $row['id'] === $userId) {
                return $candidate;
            }
            $candidate = $base . '-' . $i;
            $i++;
        }
    }
}
