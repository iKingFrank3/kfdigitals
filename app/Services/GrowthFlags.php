<?php

namespace App\Services;

use Config\Database;

/**
 * Growth platform feature flags.
 *
 * Flags live in `growth_feature_flags` (seeded OFF by migration
 * 2026-12-26-000003). Every growth surface checks this service before
 * activating behavior; flags must never auto-enable. Reads are cached
 * per-request; writes go through the staff grant/audit workflow (later phase).
 *
 * Kill-switch semantics: disabling a flag must never strand paid rights —
 * enforcement surfaces handle the disabled state explicitly per contract.
 */
class GrowthFlags
{
    /** @var array<string,bool>|null per-request cache */
    private static ?array $cache = null;

    /** Canonical flag keys seeded by the migration. */
    public const KEYS = [
        'growth.research',
        'growth.assets',
        'growth.providers',
        'growth.consumer_leads',
        'growth.commerce',
        'growth.leasing',
        'growth.seo',
        'growth.cro',
        'growth.expansion',
        'growth.monetization',
        'growth.work_queue',
        'growth.budgets',
    ];

    /**
     * Whether a growth flag is enabled. Unknown or missing keys are OFF.
     * Never throws on schema mismatch — a missing flags table means the
     * growth platform is not migrated yet, i.e. everything is OFF.
     */
    public static function enabled(string $key): bool
    {
        $flags = self::all();
        return $flags[$key] ?? false;
    }

    /** @return array<string,bool> map of known flag states */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $states = array_fill_keys(self::KEYS, false);

        try {
            $db = Database::connect();
            if (! $db->tableExists('growth_feature_flags')) {
                self::$cache = $states;
                return self::$cache;
            }
            foreach ($db->table('growth_feature_flags')->get()->getResultArray() as $row) {
                if (array_key_exists($row['flag_key'], $states)) {
                    $states[$row['flag_key']] = (int) $row['enabled'] === 1;
                }
            }
        } catch (\Throwable $e) {
            // Fail closed: any storage error means flags stay OFF.
            log_message('error', 'GrowthFlags read failed, treating all flags OFF: ' . $e->getMessage());
        }

        self::$cache = $states;
        return self::$cache;
    }

    /** Test hook: flush the per-request cache. */
    public static function resetCache(): void
    {
        self::$cache = null;
    }
}
