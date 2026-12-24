<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Mint a customer promo code.
 *
 *   php spark promo:make --kind=percent_onetime --value=10
 *   php spark promo:make --kind=trial_days --value=30 --expires=2026-12-31
 *   php spark promo:make --kind=fixed_onetime --value=5000 --max-uses=25
 *
 * Kinds:
 *   percent_onetime  value = % off one-time charges (template + services)
 *   fixed_onetime    value = cents off one-time charges
 *   trial_days       value = free hosting days before billing starts
 *
 * Codes are random (KF-XXXXXXXXXX) — predictable codes invite
 * brute-forcing the checkout field. Prints the code for sharing.
 */
class PromoMake extends BaseCommand
{
    protected $group       = 'Promos';
    protected $name        = 'promo:make';
    protected $description = 'Mint a random promo code customers enter at checkout.';
    protected $usage       = 'promo:make --kind=percent_onetime --value=10 [--label="..."] [--expires=YYYY-MM-DD] [--max-uses=N]';
    protected $options     = [
        '--kind'     => 'percent_onetime | fixed_onetime | trial_days (required).',
        '--value'    => 'Percent int, cents int, or trial days int (required).',
        '--label'    => 'Customer-facing label shown on the order (default: derived).',
        '--expires'  => 'Expiry date YYYY-MM-DD (default: none).',
        '--starts'   => 'Start date YYYY-MM-DD (default: now).',
        '--max-uses' => 'Redemption cap (default: unlimited).',
        '--code'     => 'Override the random code (discouraged — keep codes unguessable).',
    ];

    private const KINDS = ['percent_onetime', 'fixed_onetime', 'trial_days'];

    public function run(array $params)
    {
        $kind  = (string) (CLI::getOption('kind') ?? '');
        $value = (int) (CLI::getOption('value') ?? 0);

        if (! in_array($kind, self::KINDS, true) || $value <= 0) {
            CLI::error('Usage: ' . $this->usage);
            CLI::write('  kind must be one of: ' . implode(', ', self::KINDS) . ' — value must be a positive int', 'yellow');
            return;
        }
        if ($kind === 'percent_onetime' && $value > 100) {
            CLI::error('percent_onetime value is a percent — must be ≤ 100');
            return;
        }

        $label = trim((string) (CLI::getOption('label') ?? ''));
        if ($label === '') {
            $label = match ($kind) {
                'percent_onetime' => $value . '% off your website',
                'fixed_onetime'   => '$' . number_format($value / 100, 2) . ' off',
                default           => 'First ' . $value . ' days of hosting free',
            };
        }

        $expires = trim((string) (CLI::getOption('expires') ?? ''));
        $starts  = trim((string) (CLI::getOption('starts') ?? ''));
        $maxUses = CLI::getOption('max-uses');
        $code    = strtoupper(trim((string) (CLI::getOption('code') ?? '')));

        foreach (['expires' => $expires, 'starts' => $starts] as $k => $d) {
            if ($d !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                CLI::error("--{$k} must be YYYY-MM-DD");
                return;
            }
        }

        $db = \Config\Database::connect();
        if (! $db->tableExists('promos')) {
            CLI::error('promos table missing — run `php spark migrate` first');
            return;
        }

        // Random code with a collision retry — unique index backstops.
        if ($code === '') {
            do {
                $code     = \App\Services\PromoService::newCode();
                $exists   = $db->table('promos')->where('code', $code)->countAllResults() > 0;
            } while ($exists);
        } else {
            if (! preg_match('/^[A-Z0-9-]{4,32}$/', $code)) {
                CLI::error('--code must be 4–32 chars of A-Z, 0-9, dashes');
                return;
            }
            if ($db->table('promos')->where('code', $code)->countAllResults() > 0) {
                CLI::error("Code {$code} already exists");
                return;
            }
        }

        $now = date('Y-m-d H:i:s');
        $db->table('promos')->insert([
            'code'       => $code,
            'kind'       => $kind,
            'value'      => $value,
            'label'      => $label,
            'is_active'  => 1,
            'starts_at'  => $starts !== '' ? $starts . ' 00:00:00' : null,
            'expires_at' => $expires !== '' ? $expires . ' 23:59:59' : null,
            'max_uses'   => $maxUses !== null ? (int) $maxUses : null,
            'uses_count' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        CLI::write('');
        CLI::write('  ' . $code, 'green');
        CLI::write("  {$label} — {$kind}({$value})" .
            ($expires !== '' ? " — expires {$expires}" : '') .
            ($maxUses !== null ? " — max {$maxUses} uses" : ''), 'light_gray');
        CLI::write('');
    }
}
