<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark compliance:renewal-scan — yearly-plan renewal notices.
 *
 * Automatic-renewal law shape: annual subscriptions need advance renewal
 * notice (IL/other-state ARLs: 15–45 days typical). Stripe's
 * invoice.upcoming webhook fires too close to the charge for that window,
 * so this command scans active subscriptions and emails customers whose
 * YEARLY period renews within the configured window (default 30–33 days
 * out — run daily from cron).
 *
 * Dedupe: compliance_notifications (user_id, 'renewal', subId:periodEnd)
 * unique — re-running can never double-send.
 *
 * Usage:
 *   php spark compliance:renewal-scan              # dry run — list only
 *   php spark compliance:renewal-scan --commit     # send notices
 */
class ComplianceRenewalScan extends BaseCommand
{
    protected $group       = 'Compliance';
    protected $name        = 'compliance:renewal-scan';
    protected $description = 'Email advance renewal notices for yearly subscriptions renewing within ~30 days.';

    public function run(array $params)
    {
        $commit = in_array('--commit', $params, true);
        $db     = \Config\Database::connect();
        $cfg    = new \App\Compliance\Config\Compliance();
        $window = (int) ($cfg->renewalNoticeDays['year'] ?? 30);

        require_once ROOTPATH . 'vendor/autoload.php';
        \Stripe\Stripe::setApiKey(env('STRIPE_SECRET_KEY') ?: env('STRIPE_SECRET') ?: '');

        $users = $db->table('users')
            ->select('id, email, first_name, stripe_subscription_id')
            ->where('stripe_subscription_id IS NOT NULL', null, false)
            ->where('stripe_subscription_id !=', '')
            ->where('is_active', 1)
            ->get()->getResultArray();

        CLI::write('Scanning ' . count($users) . ' subscribed users (yearly, renews in ~' . $window . 'd window)…');

        $notices = new \App\Compliance\Services\ComplianceNotifier();
        $base    = rtrim((string) env('app.baseURL'), '/');
        $sent = $skipped = $errors = 0;

        foreach ($users as $u) {
            $subId = (string) $u['stripe_subscription_id'];
            try {
                $sub = \Stripe\Subscription::retrieve($subId);
            } catch (\Throwable $e) {
                $errors++;
                CLI::write('  ✗ ' . $u['email'] . ' — subscription fetch failed: ' . $e->getMessage(), 'red');
                continue;
            }
            if (($sub->status ?? '') !== 'active' || ! empty($sub->cancel_at_period_end)) {
                continue;
            }
            $price = $sub->items->data[0]->price ?? null;
            if (($price->recurring->interval ?? '') !== 'year') {
                continue; // monthly renewals don't need advance notice
            }
            $periodEnd = (int) ($sub->current_period_end ?? 0);
            $daysOut   = $periodEnd > 0 ? (int) floor(($periodEnd - time()) / 86400) : 999;

            // Window: [window-3, window] days out — daily cron catches each
            // subscription exactly once inside it; dedupe is the backstop.
            if ($daysOut < $window - 3 || $daysOut > $window) {
                continue;
            }

            $amount  = number_format(((int) ($price->unit_amount ?? 0)) / 100, ((int) ($price->unit_amount ?? 0)) % 100 === 0 ? 0 : 2);
            $date    = date('F j, Y', $periodEnd);
            $biz     = $this->bizName($db, (int) $u['id']);

            CLI::write('  → ' . $u['email'] . ' — renews ' . $date . ' (' . $daysOut . 'd out, $' . $amount . '/yr)');
            if (! $commit) {
                $sent++;
                continue;
            }
            $ok = $notices->sendOnce(
                (int) $u['id'], 'renewal', $subId . ':' . $periodEnd,
                (string) $u['email'],
                'Your KF Digitals plan renews ' . $date,
                $notices->renewalBody($biz, '$' . $amount, 'year', $date, $base . '/account/plan')
            );
            $ok ? $sent++ : $skipped++;
        }

        CLI::write(($commit ? 'Sent/claimed: ' : 'Would notify: ') . $sent
            . ' · already-sent: ' . $skipped . ' · errors: ' . $errors
            . ($commit ? '' : '  (dry run — pass --commit to send)'));
    }

    private function bizName($db, int $userId): string
    {
        $site = $db->table('user_templates')->select('content')
            ->where('user_id', $userId)->orderBy('id', 'DESC')->get(1)->getRowArray();
        $content = $site ? (json_decode((string) ($site['content'] ?? ''), true) ?: []) : [];
        return (string) ($content['brand']['name'] ?? $content['branding']['business_name'] ?? 'your website');
    }
}
