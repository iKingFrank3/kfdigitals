<?php

namespace App\Services;

use App\Templates\Manifest;

/**
 * One place that decides which site features are on.
 *
 * Feature sources (in order of authority):
 *   1. The plan's `features` JSON on hosting_plans (starter/business/pro).
 *   2. The template manifest's `features` map: each of blog/shop is
 *      'included' (always on for this template), 'optional' (on when the
 *      plan qualifies and the buyer opted in) or 'unavailable' (never).
 *
 * Legacy tier slugs are normalized so old users keep working:
 *   free → starter, pro → business, premium → pro.
 */
class SiteFeatures
{
    /** Legacy hosting_tier → new plan slug. */
    public const LEGACY_PLANS = [
        'free'    => 'starter',
        'pro'     => 'business',
        'premium' => 'pro',
    ];

    /** Feature flags a plan can grant. */
    public const FEATURES = [
        'lead_inbox', 'lead_alerts', 'booking', 'reviews_widget',
        'chat', 'business_email', 'priority_support', 'blog', 'shop',
    ];

    private $db;
    private ?array $planRows = null;

    public function __construct($db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    /**
     * Normalize a stored hosting_tier to the new plan slugs.
     * ONLY for legacy sources (users.hosting_tier, pre-migration rows) —
     * never feed a `plan` column or posted plan value through here:
     * 'pro' is a real new slug now, so it must not alias to 'business'.
     */
    public static function planSlug(?string $slug): string
    {
        $slug = strtolower((string) $slug);
        return self::LEGACY_PLANS[$slug] ?? ($slug !== '' ? $slug : 'starter');
    }

    /** Resolve input to a plan slug: existing plan wins, else legacy map. */
    private function resolveSlug(?string $slug): string
    {
        $slug = strtolower((string) $slug);
        if ($slug !== '' && isset($this->plans()[$slug])) {
            return $slug;
        }
        return self::planSlug($slug);
    }

    /**
     * Feature flags for a site.
     *
     * @param string|null $planSlug hosting_plans.slug (or legacy tier)
     * @param array|null  $manifest template manifest (null = legacy template)
     * @param array       $optIns   feature slugs the buyer switched on
     *                              (for 'optional' manifest features)
     * @return array{blog:bool,shop:bool,booking:bool,chat:bool,
     *               lead_alerts:bool,reviews_widget:bool,business_email:bool,
     *               priority_support:bool,badge:bool,plan:string}
     */
    public function for(?string $planSlug, ?array $manifest = null, array $optIns = []): array
    {
        $planSlug = $this->resolveSlug($planSlug);
        $plan     = $this->plans()[$planSlug] ?? [];
        $granted  = (array) ($plan['features'] ?? []);
        $granted  = $granted === [] ? $this->defaultFeatures($planSlug) : $granted;

        $on = static fn (string $f) => in_array($f, $granted, true);

        // Manifest-declared site features: included always wins, optional
        // needs plan qualification + buyer opt-in, unavailable never shows.
        $feat = $manifest['features'] ?? [];
        $declared = static function (string $key) use ($feat, $on, $optIns): bool {
            $mode = $feat[$key] ?? 'unavailable';
            return match ($mode) {
                'included' => true,
                'optional' => $on($key) && in_array($key, $optIns, true),
                default    => false,
            };
        };

        return [
            'blog'            => $declared('blog'),
            'shop'            => $declared('shop'),
            'booking'         => $on('booking'),
            'chat'            => $on('chat'),
            'lead_alerts'     => $on('lead_alerts'),
            'reviews_widget'  => $on('reviews_widget'),
            'business_email'  => $on('business_email'),
            'priority_support'=> $on('priority_support'),
            'lead_inbox'      => $on('lead_inbox'),
            'badge'           => (bool) ($plan['has_badge'] ?? $planSlug === 'starter'),
            'plan'            => $planSlug,
        ];
    }

    /** The hosting_plans row (features decoded) or null. */
    public function plan(string $slug): ?array
    {
        return $this->plans()[$this->resolveSlug($slug)] ?? null;
    }

    /** All active plans keyed by slug. */
    public function plans(): array
    {
        if ($this->planRows === null) {
            $rows = $this->db->table('hosting_plans')
                ->where('is_active', 1)->orderBy('sort_order')
                ->get()->getResultArray();
            foreach ($rows as &$r) {
                $r['features'] = json_decode($r['features'] ?? '[]', true) ?: [];
            }
            $this->planRows = array_column($rows, null, 'slug');
        }
        return $this->planRows;
    }

    /** Hard-coded fallback when the DB hasn't been migrated yet. */
    private function defaultFeatures(string $planSlug): array
    {
        return match ($planSlug) {
            'business' => ['lead_inbox', 'lead_alerts', 'booking', 'reviews_widget', 'blog', 'shop'],
            'pro'      => ['lead_inbox', 'lead_alerts', 'booking', 'reviews_widget', 'chat', 'business_email', 'priority_support', 'blog', 'shop'],
            default    => ['lead_inbox'],
        };
    }
}
