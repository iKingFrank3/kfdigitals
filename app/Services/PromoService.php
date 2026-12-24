<?php

namespace App\Services;

/**
 * Draft promos. Stored on site_drafts.promo and applied server-side
 * inside the itemized order — all money math stays on the server.
 *
 * Two promo shapes resolve through apply():
 *
 *  LEGACY KINDS (PROMOS const) — attached by VAs on old drafts. Kept
 *  working forever so in-flight preview links don't lose their discount:
 *    pct10_onetime       10% off every one-time charge (template +
 *                        one-time services). Recurring hosting untouched.
 *    hosting_month_free  30-day subscription trial — first hosting
 *                        period free, one-time items still due today.
 *
 *  CUSTOMER CODES (promos table) — staff-minted codes the customer
 *  types at checkout. kind/value drive the same math:
 *    percent_onetime  value=% off one-time items only
 *    fixed_onetime    value=cents off one-time subtotal
 *    trial_days       value=days subscription trial
 *
 * Discounts never touch recurring hosting lines — the recurring lever
 * is trial_days only.
 */
class PromoService
{
    public const PROMOS = [
        'pct10_onetime'      => '10% off your website',
        'hosting_month_free' => '1st month of hosting free',
    ];

    /** Per-request cache of validated promo rows (code → row|null). */
    private static array $rowCache = [];

    // ------------------------------------------------------------
    // Validation + labels
    // ------------------------------------------------------------

    /** Legacy kind OR live customer code. */
    public static function isValid(?string $promo): bool
    {
        if ($promo === null || $promo === '') {
            return false;
        }
        return isset(self::PROMOS[$promo]) || self::lookup($promo) !== null;
    }

    /** Human label for a kind or code; '' when nothing resolves. */
    public static function label(?string $promo): string
    {
        if ($promo === null || $promo === '') {
            return '';
        }
        if (isset(self::PROMOS[$promo])) {
            return self::PROMOS[$promo];
        }
        $row = self::findByCode($promo);
        return $row !== null ? (string) $row['label'] : '';
    }

    // ------------------------------------------------------------
    // Code lookup (promos table)
    // ------------------------------------------------------------

    /**
     * Promo row by code — no gating (expired/capped rows still resolve
     * so redemption tracking + labels keep working for in-flight orders).
     * Case-insensitive; codes are stored uppercase.
     */
    public static function findByCode(?string $code): ?array
    {
        $code = self::normalize($code);
        if ($code === '') {
            return null;
        }
        try {
            $row = \Config\Database::connect()->table('promos')
                ->where('code', $code)->get()->getRowArray();
        } catch (\Throwable) {
            return null; // no table yet (pre-migration env, unit tests)
        }
        return $row ?: null;
    }

    /**
     * Gated lookup — only returns rows a customer may redeem right now:
     * active, inside the start/expire window, under the use cap.
     */
    public static function lookup(?string $code): ?array
    {
        $code = self::normalize($code);
        if ($code === '') {
            return null;
        }
        if (array_key_exists($code, self::$rowCache)) {
            return self::$rowCache[$code];
        }

        $row = self::findByCode($code);
        if (! $row || (int) $row['is_active'] !== 1) {
            return self::$rowCache[$code] = null;
        }
        $now = date('Y-m-d H:i:s');
        if (! empty($row['starts_at']) && $row['starts_at'] > $now) {
            return self::$rowCache[$code] = null;
        }
        if (! empty($row['expires_at']) && $row['expires_at'] < $now) {
            return self::$rowCache[$code] = null;
        }
        if ($row['max_uses'] !== null && (int) $row['uses_count'] >= (int) $row['max_uses']) {
            return self::$rowCache[$code] = null;
        }
        return self::$rowCache[$code] = $row;
    }

    /** Tests + long-running processes drop the per-request row cache. */
    public static function clearCache(): void
    {
        self::$rowCache = [];
    }

    /**
     * What apply() will actually do for a draft's stored promo value —
     * a normalized descriptor used by createSession re-validation:
     *   ['type' => 'legacy'|'code', 'kind' => ..., 'value' => int, 'row' => ?array]
     * or null when nothing redeemable resolves.
     */
    public static function resolve(?string $promo): ?array
    {
        if ($promo === null || $promo === '') {
            return null;
        }
        if (isset(self::PROMOS[$promo])) {
            return ['type' => 'legacy', 'kind' => $promo, 'value' => 0, 'row' => null];
        }
        $row = self::lookup($promo);
        if ($row === null) {
            return null;
        }
        return [
            'type'  => 'code',
            'kind'  => (string) $row['kind'],
            'value' => (int) $row['value'],
            'row'   => $row,
        ];
    }

    // ------------------------------------------------------------
    // Order mutation
    // ------------------------------------------------------------

    /**
     * Apply a promo to a buildOrder() result. Accepts a legacy kind or a
     * customer code; unknown/no promo → unchanged. Adds a negative
     * `discount` summary item and 'promo'/'trial_days' keys.
     */
    public static function apply(array $order, ?string $promo): array
    {
        $order['promo']      = null;
        $order['trial_days'] = 0;
        if ($promo === null || $promo === '') {
            return $order;
        }

        $resolved = self::resolve($promo);
        if ($resolved === null) {
            return $order;
        }

        $order['promo'] = $promo;
        return self::applyKind(
            $order,
            $resolved['kind'],
            $resolved['type'] === 'code' ? (int) $resolved['value'] : 0
        );
    }

    /**
     * Apply a promos-table row directly — skips resolution. Used by
     * callers that already hold the row and by unit tests (no DB).
     */
    public static function applyForCode(array $order, array $row): array
    {
        $order['promo']      = (string) ($row['code'] ?? '');
        $order['trial_days'] = 0;
        return self::applyKind(
            $order,
            (string) ($row['kind'] ?? ''),
            (int) ($row['value'] ?? 0)
        );
    }

    /** Shared dispatcher — legacy kinds carry fixed values internally. */
    private static function applyKind(array $order, string $kind, int $value): array
    {
        switch ($kind) {
            // 10% off every one-time charge (legacy kind — fixed value).
            case 'pct10_onetime':
                return self::percentOff($order, 10);

            // Free first month of hosting (legacy kind — fixed 30 days).
            case 'hosting_month_free':
                return self::trialDays($order, 30);

            // Customer codes — value comes from the promos row.
            case 'percent_onetime':
                return self::percentOff($order, $value);

            case 'fixed_onetime':
                return self::fixedOff($order, $value);

            case 'trial_days':
                return self::trialDays($order, $value);
        }

        $order['promo'] = null; // unknown kind — no-op
        return $order;
    }

    // ---------------------------------------------------- internals ----

    /** N% off every one-time line; a negative discount row summarizes. */
    private static function percentOff(array $order, int $pct): array
    {
        if ($pct <= 0) {
            $order['promo'] = null;
            return $order;
        }
        $saved = 0;
        foreach ($order['one_time'] as &$item) {
            $disc          = (int) round($item['cents'] * $pct / 100);
            $item['cents'] -= $disc;
            $saved         += $disc;
        }
        unset($item);
        if ($saved > 0) {
            $order['one_time'][] = [
                'type' => 'discount', 'label' => "Discount — {$pct}% off (promo)",
                'slug' => null, 'cents' => -$saved,
            ];
        }
        $order['one_time_cents']  -= $saved;
        $order['due_today_cents'] -= $saved;
        return $order;
    }

    /** Fixed cents off the one-time subtotal — capped so it can't go negative. */
    private static function fixedOff(array $order, int $cents): array
    {
        $saved = min($cents, max(0, (int) $order['one_time_cents']));
        if ($saved > 0) {
            $order['one_time'][] = [
                'type' => 'discount', 'label' => 'Discount (promo)',
                'slug' => null, 'cents' => -$saved,
            ];
        }
        $order['one_time_cents']  -= $saved;
        $order['due_today_cents'] -= $saved;
        return $order;
    }

    /** Recurring amount defers to a Stripe trial — one-time items due today. */
    private static function trialDays(array $order, int $days): array
    {
        if ($days <= 0) {
            $order['promo'] = null;
            return $order;
        }
        $order['trial_days']      = $days;
        $order['due_today_cents'] = $order['one_time_cents'];
        $order['recurring'][]     = [
            'type' => 'discount', 'label' => "Promo — first {$days} days of hosting free",
            'slug' => null, 'cents' => 0, 'interval' => $order['interval'] ?? 'month',
        ];
        return $order;
    }

    /** Uppercase, trimmed, whitespace-stripped — codes normalize one way. */
    private static function normalize(?string $code): string
    {
        return strtoupper(trim((string) $code));
    }

    /**
     * KF-XXXXXXXXXX — 10 mixed alphanumerics (~62^10 space, excludes
     * confusables). Uniqueness is enforced by the promos.code index.
     */
    public static function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
        $suffix   = '';
        for ($i = 0; $i < 10; $i++) {
            $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return 'KF-' . $suffix;
    }
}
