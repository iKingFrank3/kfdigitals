<?php

namespace App\Services;

/**
 * Pricing — one source of truth for everything money on the funnel.
 * Consumed by: gallery, template page, builder plan picker, /quote
 * endpoint, CheckoutController (line items), emails.
 *
 * Model (template-system rebuild):
 *   - templates: one-time price (standard $199/$499, premium $299/$599)
 *   - plans: monthly or yearly (2 months free), billed until cancelled
 *   - services: one-time done-for-you add-ons priced by template type
 *   - $0 renders as "Free" (template) or "Included" (plan/service in plan)
 *
 * Money is always handled in integer cents. Legacy callers get
 * back-compat shims (hostingPlans/hostingPrice/addons/addon below).
 */
class PricingService
{
    protected $db;

    /** @var array<string,array>|null slug → plan row (features decoded) */
    private ?array $plans = null;

    /** @var array|null active addons/services rows (kind column decoded) */
    private ?array $addons = null;

    public function __construct($db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    // ------------------------------------------------------------- reads --

    /** Price in cents for a template id or slug. 0 when unknown/inactive. */
    public function templatePrice(int|string $template): int
    {
        $b = $this->db->table('template_prices tp')
            ->select('tp.price_cents')
            ->join('templates t', 't.id = tp.template_id')
            ->where('tp.is_active', 1)
            ->where('t.is_active', 1);

        is_int($template)
            ? $b->where('tp.template_id', $template)
            : $b->where('t.slug', $template);

        $row = $b->get()->getRowArray();
        return (int) ($row['price_cents'] ?? 0);
    }

    // ------------------------------------------------------------- plans --

    /** All active plans keyed by slug (features JSON decoded). */
    public function plans(): array
    {
        if ($this->plans === null) {
            $rows = $this->db->table('hosting_plans')
                ->where('is_active', 1)
                ->orderBy('sort_order')
                ->get()->getResultArray();
            foreach ($rows as &$r) {
                $r['features'] = json_decode($r['features'] ?? '[]', true) ?: [];
            }
            $this->plans = array_column($rows, null, 'slug');
        }
        return $this->plans;
    }

    /** One plan row by slug (new or legacy alias) or null. */
    public function plan(string $slug): ?array
    {
        $plans = $this->plans();
        return $plans[strtolower($slug)] ?? $plans[SiteFeatures::planSlug($slug)] ?? null;
    }

    /** Plan price in cents for a billing cycle ('monthly'|'yearly'). */
    public function planPrice(string $slug, string $cycle = 'monthly'): int
    {
        $plan = $this->plan($slug);
        if (! $plan) {
            return 0;
        }
        return $cycle === 'yearly'
            ? (int) ($plan['yearly_price_cents'] ?? 0)
            : (int) $plan['price_cents'];
    }

    /** Legacy alias for plans(). */
    public function hostingPlans(): array
    {
        return $this->plans();
    }

    /** Legacy alias for plan(). */
    public function hostingPlan(string $slug): ?array
    {
        return $this->plan($slug);
    }

    /** Legacy alias — monthly price only. */
    public function hostingPrice(string $slug): int
    {
        return $this->planPrice($slug);
    }

    // ---------------------------------------------------------- services --

    /**
     * Active services/add-ons keyed by slug. Post-migration rows carry
     * kind='service' + price_cents_landing/full; pre-migration rows have
     * neither and fall back to the legacy `price` decimal column.
     */
    public function addons(): array
    {
        if ($this->addons === null) {
            $this->addons = array_column(
                $this->db->table('addons')
                    ->where('is_active', 1)
                    ->orderBy('sort_order')
                    ->get()->getResultArray(),
                null,
                'slug'
            );
        }
        return $this->addons;
    }

    /** One service/add-on row by slug or null. */
    public function addon(string $slug): ?array
    {
        return $this->addons()[$slug] ?? null;
    }

    /**
     * Purchasable one-time services (kind='service' post-migration;
     * pre-migration = all one-time rows), priced for a template type.
     * @return array[] rows with normalized 'price_cents'
     */
    public function services(string $templateType = 'landing'): array
    {
        $out = [];
        foreach ($this->addons() as $r) {
            if (isset($r['kind']) && $r['kind'] !== 'service') {
                continue;
            }
            if (($r['billing_cycle'] ?? 'monthly') !== 'one-time') {
                continue;
            }
            $typeCol = $templateType === 'full' ? 'price_cents_full' : 'price_cents_landing';
            $r['price_cents'] = isset($r[$typeCol]) && $r[$typeCol] !== null
                ? (int) $r[$typeCol]
                : (int) round(((float) $r['price']) * 100);
            $out[] = $r;
        }
        return $out;
    }

    /** One service row by slug (priced for $templateType) or null. */
    public function service(string $slug, string $templateType = 'landing'): ?array
    {
        foreach ($this->services($templateType) as $s) {
            if ($s['slug'] === $slug) {
                return $s;
            }
        }
        return null;
    }

    // ------------------------------------------------- checkout building --

    /**
     * Build the complete, itemized order for a draft.
     *
     * New signature (plan/cycle/services + template type); legacy positional
     * calls (templateId, tier, addonSlugs) still work — $cycle accepts an
     * addon-slug array for BC.
     *
     * @param int          $templateId
     * @param string       $planSlug     starter|business|pro (legacy aliases ok)
     * @param string|array $cycle        'monthly'|'yearly' (or legacy addon slugs)
     * @param string[]     $serviceSlugs one-time service slugs
     * @param string       $templateType 'landing'|'full' — service price column
     * @return array{one_time: array, recurring: array, one_time_cents: int,
     *               recurring_cents: int, due_today_cents: int,
     *               interval: string, currency: string}
     */
    public function buildOrder(
        int $templateId,
        string $planSlug = 'starter',
        string|array $cycle = 'monthly',
        array $serviceSlugs = [],
        string $templateType = 'landing',
        string $webAddress = ''
    ): array {
        // BC: buildOrder($id, 'pro', ['chatbot']) — 3rd arg was addon slugs.
        if (is_array($cycle)) {
            $serviceSlugs = $serviceSlugs !== [] ? $serviceSlugs : $cycle;
            $cycle = 'monthly';
        }

        $oneTime   = [];
        $recurring = [];

        $tpl      = $this->db->table('templates')->where('id', $templateId)->get()->getRowArray();
        $tplCents = $this->templatePrice($templateId);
        if (! $tpl || $tplCents <= 0) {
            throw new \InvalidArgumentException("No priced template for id {$templateId}");
        }
        $oneTime[] = [
            'type'  => 'template',
            'label' => ($tpl['name'] ?? 'Website template') . ' (' . str_replace('-', ' ', $tpl['template_type'] ?? '') . ')',
            'slug'  => $tpl['slug'] ?? null,
            'cents' => $tplCents,
        ];

        $planSlug2 = '';
        $plan = $this->plan($planSlug);
        if ($plan) {
            $planSlug2 = (string) $plan['slug'];
            $addrCopy  = self::prettyAddress($plan, $webAddress);
            $cents = $this->planPrice($planSlug, $cycle);
            $recurring[] = [
                'type'     => 'plan',
                'label'    => $plan['name'] . ' plan — ' . $addrCopy,
                'slug'     => $plan['slug'],
                'cents'    => $cents,
                'interval' => $cycle === 'yearly' ? 'year' : 'month',
            ];
        }

        foreach ($serviceSlugs as $slug) {
            $svc = $this->service($slug, $templateType) ?? $this->addon($slug);
            if (! $svc) {
                continue;
            }
            $cents = (int) ($svc['price_cents'] ?? round(((float) $svc['price']) * 100));
            $item  = [
                'type'  => 'service',
                'label' => $svc['name'],
                'slug'  => $slug,
                'cents' => $cents,
            ];
            // Domain+email setup is a Pro benefit — don't bill it twice.
            if ($slug === 'dfy-domain' && $planSlug2 === 'pro') {
                $item['cents'] = 0;
                $item['note']  = 'Included with Pro';
            }
            if (($svc['billing_cycle'] ?? 'one-time') === 'one-time') {
                $oneTime[] = $item;
            } else {
                $recurring[] = $item;
            }
        }

        $oneTimeCents = array_sum(array_column($oneTime, 'cents'));
        $recurCents   = array_sum(array_column($recurring, 'cents'));

        return [
            'one_time'        => $oneTime,
            'recurring'       => $recurring,
            'one_time_cents'  => $oneTimeCents,
            'recurring_cents' => $recurCents,
            'due_today_cents' => $oneTimeCents + $recurCents,
            'interval'        => $cycle === 'yearly' ? 'year' : 'month',
            'currency'        => 'usd',
        ];
    }

    /**
     * Estimate range shown pre-checkout ("pricing breakdown, ranges only").
     * min = cheapest active template + starter plan; max = most expensive + pro.
     */
    public function publicRanges(): array
    {
        $min = $this->db->table('template_prices')->selectMin('price_cents')->where('is_active', 1)->get()->getRowArray();
        $max = $this->db->table('template_prices')->selectMax('price_cents')->where('is_active', 1)->get()->getRowArray();

        $plans = $this->plans();
        $hostMin = $plans ? min(array_column($plans, 'price_cents')) : 0;
        $hostMax = $plans ? max(array_column($plans, 'price_cents')) : 0;

        return [
            'template_min_cents' => (int) ($min['price_cents'] ?? 0),
            'template_max_cents' => (int) ($max['price_cents'] ?? 0),
            'hosting_min_cents'  => (int) $hostMin,
            'hosting_max_cents'  => (int) $hostMax,
        ];
    }

    // ------------------------------------------------------------ helpers --

    /**
     * Render the customer's web address in one canonical format.
     *  - path ('your link')      → kfdigitals.com/{addr}
     *  - subdomain               → {addr}.kfdigitals.com
     *  - custom domain (contains a dot, or plan type 'domain') → {addr}
     * Empty address falls back to the plan's friendly noun.
     */
    public static function prettyAddress(array $plan, string $addr): string
    {
        $addr = trim($addr);
        if ($addr !== '') {
            if (str_contains($addr, '.') || ($plan['address_type'] ?? '') === 'domain') {
                return $addr;
            }
            return ($plan['address_type'] ?? '') === 'subdomain'
                ? $addr . '.kfdigitals.com'
                : 'kfdigitals.com/' . $addr;
        }
        return [
            'path'      => 'your link',
            'subdomain' => 'your subdomain',
            'domain'    => 'your domain',
        ][$plan['address_type'] ?? ''] ?? 'your address';
    }

    /** $0 → "Free" by default; 'included' → "Included"; '' → "$0". */
    public static function dollars(int $cents, string $mode = 'free'): string
    {
        if ($cents <= 0) {
            return match ($mode) {
                'included' => 'Included',
                ''         => '$0',
                default    => 'Free',
            };
        }
        return '$' . number_format($cents / 100, $cents % 100 === 0 ? 0 : 2);
    }

    /** Plan price label for cards: "Free", "$29/mo" or "$290/yr". */
    public function planLabel(string $slug, string $cycle = 'monthly'): string
    {
        $cents = $this->planPrice($slug, $cycle);
        if ($cents <= 0) {
            return 'Free';
        }
        return self::dollars($cents, '') . ($cycle === 'yearly' ? '/yr' : '/mo');
    }

    // -------------------------------------------------- custom design --
    // "Request a custom design" (/custom): one-off dev-project pricing.
    // ~1.5×/2× standard template ($499 full) — enough to cover real design
    // work without enterprise pricing. Deposit ≈ 25-30%, balance billed
    // by ops on delivery. Constants (not services-table rows) so the
    // account DFY list is untouched.

    private const CUSTOM_PRICES  = ['landing' => 74900, 'full' => 124900];
    private const CUSTOM_DEPOSIT = ['landing' => 19900, 'full' => 39900];

    /** Full custom-design price for a scope ('landing'|'full'), cents. */
    public static function customPrice(string $scope): int
    {
        return self::CUSTOM_PRICES[$scope === 'full' ? 'full' : 'landing'];
    }

    /** Deposit charged to start a custom build, cents. */
    public static function customDeposit(string $scope): int
    {
        return self::CUSTOM_DEPOSIT[$scope === 'full' ? 'full' : 'landing'];
    }
}
