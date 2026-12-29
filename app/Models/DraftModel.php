<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * site_drafts — progressive builder state behind /create/{code}.
 * The 12-char base62 code is the only public identifier (unguessable,
 * replaces the sequential prospect_id IDOR vector in legacy previews).
 */
class DraftModel extends Model
{
    protected $table         = 'site_drafts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';

    protected $allowedFields = [
        'code', 'template_id', 'content', 'step', 'lead_id', 'email',
        'save_token', 'hosting_tier', 'addons', 'web_address', 'utm',
        'status', 'expires_at',
        // template-system rebuild
        'plan', 'billing_cycle', 'services',
        // staff-minted drafts (VA preview links)
        'created_by_staff_id',
        // VA client-portal access + promo (customer-entered code at
        // checkout, or a legacy VA-attached kind on old drafts)
        'access_code', 'access_pass_hash', 'access_sent_at',
        'promo', 'promo_by_staff_id',
    ];

    // Unsaved drafts live 24h; once an email is captured, 30 days.
    private const TTL_UNSAVED = '+24 hours';
    private const TTL_SAVED   = '+30 days';

    /** Create a fresh draft for a template; returns row with generated code.
     *  Content starts EMPTY: fictional preset data belongs to the
     *  /templates demo frame, never to a buyer's draft (Schema::stripDemo
     *  normalizes rows created before this change). $preset is accepted
     *  for caller compatibility and ignored. */
    public function createDraft(int $templateId, array $utm = [], array $preset = []): array
    {
        $code = $this->generateCode();
        $this->insert([
            'code'        => $code,
            'template_id' => $templateId,
            'content'     => '{}',
            'step'        => 1,
            'status'      => 'active',
            'plan'        => 'starter',
            'utm'         => $utm ? json_encode($utm) : null,
            'expires_at'  => date('Y-m-d H:i:s', strtotime(self::TTL_UNSAVED)),
        ]);
        return $this->findByCode($code);
    }

    /** Look up by public code. Null-safe. */
    public function findByCode(string $code): ?array
    {
        $row = $this->where('code', $code)->first();
        if ($row) {
            $row['content']  = json_decode($row['content'] ?: '{}', true) ?: [];
            $row['addons']   = json_decode($row['addons'] ?: '[]', true) ?: [];
            $row['services'] = json_decode($row['services'] ?? '[]', true) ?: [];
            $row['utm']      = json_decode($row['utm'] ?: '{}', true) ?: [];
        }
        return $row;
    }

    /** Whether the draft is still usable (not expired, not already paid). */
    public function isLive(array $draft): bool
    {
        if (in_array($draft['status'], ['paid', 'expired', 'abandoned'], true)) {
            return false;
        }
        return empty($draft['expires_at']) || strtotime($draft['expires_at']) > time();
    }

    /** Merge a step's fields into content JSON and record progress. */
    public function applyStep(int $id, array $contentPatch, int $step): void
    {
        $draft   = $this->find($id);
        $content = json_decode($draft['content'] ?: '{}', true) ?: [];
        $content = array_replace_recursive($content, $contentPatch);

        $this->update($id, [
            'content' => json_encode($content),
            'step'    => max($step, (int) $draft['step']),
        ]);
    }

    /** Attach an email + lead, mint the resume token, extend expiry. */
    public function saveWithEmail(int $id, string $email, int $leadId): string
    {
        $token = bin2hex(random_bytes(24)); // 48 hex chars
        $this->update($id, [
            'email'      => $email,
            'lead_id'    => $leadId,
            'save_token' => password_hash($token, PASSWORD_DEFAULT),
            'status'     => 'saved',
            'expires_at' => date('Y-m-d H:i:s', strtotime(self::TTL_SAVED)),
        ]);
        return $token;
    }

    /** Record the buyer's plan + service selections (engine drafts).
     *  $plan is already a validated NEW slug — do NOT planSlug() it
     *  ('pro' would wrongly become 'business'). */
    public function setSelection(int $id, string $plan, string $cycle, array $serviceSlugs): void
    {
        $this->update($id, [
            'plan'          => strtolower(trim($plan)) ?: 'starter',
            'billing_cycle' => $cycle === 'yearly' ? 'yearly' : 'monthly',
            'services'      => json_encode(array_values($serviceSlugs)),
        ]);
    }

    /**
     * Whether web_address is a buyer-owned domain rather than a handle on
     * our host. Pro plan (tier 'premium') is always a custom domain;
     * Business (tier 'pro') is `handle.kfdigitals.com` UNLESS the buyer
     * chose "I have my own domain" — distinguishable by the dot.
     */
    public static function isCustomDomain(array $draft): bool
    {
        if (($draft['address_kind'] ?? null) === 'domain') {
            return true;
        }
        $tier = (string) ($draft['hosting_tier'] ?? 'free');
        if ($tier === 'premium') {
            return true;
        }
        return $tier === 'pro' && str_contains((string) ($draft['web_address'] ?? ''), '.');
    }

    /** Re-attach a draft to a (possibly new) email — co-ownership resume. */
    public function attachEmail(int $id, string $email, int $leadId): string
    {
        return $this->saveWithEmail($id, $email, $leadId);
    }

    /** Verify a resume token against the stored hash (token is only emailed). */
    public function verifyToken(array $draft, string $token): bool
    {
        return !empty($draft['save_token']) && password_verify($token, $draft['save_token']);
    }

    /** Mark drafts past expiry. Called by funnel:nudge cron. */
    public function expireStale(): int
    {
        return $this->where('expires_at <', date('Y-m-d H:i:s'))
            ->whereNotIn('status', ['paid', 'expired'])
            ->set('status', 'expired')
            ->update();
    }

    /**
     * Drafts eligible for an abandoned-cart nudge in a window.
     * Covers `saved` and `checkout` — a draft that reached the order
     * review is the highest-intent abandonment and must still be nudged.
     */
    public function nudgeCandidates(string $olderThan, string $newerThan): array
    {
        return $this->whereIn('status', ['saved', 'checkout'])
            ->where('updated_at >=', $olderThan)
            ->where('updated_at <', $newerThan)
            ->where('email IS NOT NULL')
            ->findAll();
    }

    /** 12-char unguessable code: kfdigitals.com/create/{code}. */
    private function generateCode(): string
    {
        $alphabet = '23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ'; // no 0/1/o/l/i
        do {
            $code = '';
            $bytes = random_bytes(12);
            for ($i = 0; $i < 12; $i++) {
                $code .= $alphabet[ord($bytes[$i]) % strlen($alphabet)];
            }
        } while ($this->where('code', $code)->countAllResults() > 0);
        return $code;
    }
}
