<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark compliance:price-change — 30-day advance price-increase notices.
 *
 * When plan prices change, existing subscribers must be told BEFORE the
 * new price hits their renewal (ARL shape; Subscription Terms §7 promises
 * 30 days). This command emails every active subscriber on the affected
 * plan+cycle with old/new price and effective date.
 *
 * It does NOT change any Stripe prices — that is a deliberate ops action.
 * This is the notification step; update Stripe/hosting_plans separately
 * and pick an effective date at least 30 days after sending.
 *
 * Usage:
 *   php spark compliance:price-change --plan business --cycle monthly \
 *       --old 12 --new 15 --effective 2027-02-01             # dry run
 *   …same flags… --commit                                    # send
 */
class CompliancePriceChange extends BaseCommand
{
    protected $group       = 'Compliance';
    protected $name        = 'compliance:price-change';
    protected $description = 'Notify subscribers of a prospective price change (30+ days before effect).';

    public function run(array $params)
    {
        $commit    = in_array('--commit', $params, true);
        $plan      = (string) (CLI::getOption('plan') ?? '');
        $cycle     = (string) (CLI::getOption('cycle') ?? 'monthly');
        $oldPrice  = (string) (CLI::getOption('old') ?? '');
        $newPrice  = (string) (CLI::getOption('new') ?? '');
        $effective = (string) (CLI::getOption('effective') ?? '');

        if ($plan === '' || $oldPrice === '' || $newPrice === '' || $effective === '') {
            CLI::error('Required: --plan {slug} --cycle {monthly|yearly} --old {price} --new {price} --effective {Y-m-d}');
            return;
        }
        $days = (strtotime($effective) - time()) / 86400;
        if ($days < 30) {
            CLI::error('Effective date is ' . round($days) . ' days out — must be at least 30. Pick a later date.');
            return;
        }

        $db = \Config\Database::connect();
        // Active subscribers on this plan/cycle: user_templates carries the
        // current plan slugs; join users for the email.
        $rows = $db->table('user_templates t')
            ->select('u.id, u.email, t.content')
            ->join('users u', 'u.id = t.user_id')
            ->where('t.plan', $plan)
            ->where('t.billing_cycle', $cycle)
            ->where('u.stripe_subscription_id IS NOT NULL', null, false)
            ->where('u.is_active', 1)
            ->groupBy('u.id')
            ->get()->getResultArray();

        CLI::write(count($rows) . ' active ' . $plan . '/' . $cycle . ' subscribers to notify'
            . ' ($' . $oldPrice . ' → $' . $newPrice . ' effective ' . $effective . ')');

        $notices = new \App\Compliance\Services\ComplianceNotifier();
        $base    = rtrim((string) env('app.baseURL'), '/');
        $effDate = date('F j, Y', strtotime($effective));
        $interval = $cycle === 'yearly' ? 'year' : 'month';
        $ref     = 'price:' . $plan . ':' . $cycle . ':' . $effective;
        $sent = $skipped = 0;

        foreach ($rows as $r) {
            if (empty($r['email'])) {
                continue;
            }
            CLI::write('  → ' . $r['email']);
            if (! $commit) {
                $sent++;
                continue;
            }
            $content = json_decode((string) ($r['content'] ?? ''), true) ?: [];
            $biz = (string) ($content['brand']['name'] ?? $content['branding']['business_name'] ?? 'your website');
            $ok = $notices->sendOnce(
                (int) $r['id'], 'price_change', $ref,
                (string) $r['email'],
                'Upcoming price change for your KF Digitals plan',
                $notices->priceChangeBody($biz, '$' . $oldPrice, '$' . $newPrice, $interval, $effDate, $base . '/account/plan')
            );
            $ok ? $sent++ : $skipped++;
        }

        CLI::write(($commit ? 'Sent/claimed: ' : 'Would notify: ') . $sent
            . ' · already-sent: ' . $skipped
            . ($commit ? '' : '  (dry run — pass --commit to send)'));
    }
}
