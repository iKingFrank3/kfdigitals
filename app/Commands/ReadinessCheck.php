<?php

namespace App\Commands;

use App\Services\Readiness\ReadinessAudit;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Enterprise-readiness scorecard — runs the same checks as
 * tests/unit/EnterpriseReadinessTest.php plus the production-profile
 * env checks when told to.
 *
 *   php spark readiness:check                       # local profile
 *   php spark readiness:check --profile=production  # full go-live gate
 *   php spark readiness:check --json                # machine-readable
 *
 * Exit code: 1 if any blocker fails, 0 otherwise — usable in deploy
 * scripts and CI.
 */
class ReadinessCheck extends BaseCommand
{
    protected $group       = 'Ops';
    protected $name        = 'readiness:check';
    protected $description = 'Enterprise-readiness audit: secrets, security config, env, ops checks';
    protected $usage       = 'readiness:check [--profile=production] [--json]';
    protected $options     = [
        '--profile' => 'Profile to evaluate: local | production (default: CI_ENVIRONMENT env)',
        '--json'    => 'Emit JSON instead of a scorecard',
    ];

    public function run(array $params)
    {
        $profile = $params['profile'] ?? CLI::getOption('profile');
        $json    = isset($params['json']) || CLI::getOption('json') !== null;

        $audit   = new ReadinessAudit($profile ?: null);
        $results = $audit->all();
        $profile = $audit->profile();

        $counts = ['pass' => 0, 'fail' => 0, 'warn' => 0, 'skip' => 0];
        foreach ($results as $r) {
            if ($r['skipped']) {
                $counts['skip']++;
            } elseif (! $r['pass'] && $r['severity'] === 'blocker') {
                $counts['fail']++;
            } elseif (! $r['pass']) {
                $counts['warn']++;
            } else {
                $counts['pass']++;
            }
        }

        $grade = $this->grade($counts);

        if ($json) {
            CLI::write(json_encode([
                'profile' => $profile,
                'grade'   => $grade,
                'counts'  => $counts,
                'checks'  => array_map(
                    fn ($r) => array_intersect_key($r, array_flip(['id', 'category', 'severity', 'pass', 'skipped', 'detail'])),
                    $results
                ),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
            return $counts['fail'] > 0 ? 1 : 0;
        }

        CLI::newLine();
        CLI::write("Readiness audit — profile: {$profile}", 'yellow');
        CLI::newLine();

        $lastCat = null;
        foreach ($results as $r) {
            if ($r['category'] !== $lastCat) {
                $lastCat = $r['category'];
                CLI::write($lastCat, 'cyan');
            }
            if ($r['skipped']) {
                CLI::write(sprintf('  %-28s %s', $r['id'], CLI::color('SKIP', 'light_gray') . '  ' . $r['detail']));
            } elseif ($r['pass']) {
                CLI::write(sprintf('  %-28s %s', $r['id'], CLI::color('PASS', 'green') . '  ' . $r['detail']));
            } elseif ($r['severity'] === 'blocker') {
                CLI::write(sprintf('  %-28s %s', $r['id'], CLI::color('FAIL', 'red') . '  ' . $r['detail']));
            } else {
                CLI::write(sprintf('  %-28s %s', $r['id'], CLI::color('WARN', 'yellow') . '  ' . $r['detail']));
            }
        }

        CLI::newLine();
        CLI::write(sprintf(
            'Summary: %d passed, %d blocker failures, %d warnings, %d skipped',
            $counts['pass'], $counts['fail'], $counts['warn'], $counts['skip']
        ));
        CLI::write("Grade: {$grade}", $counts['fail'] > 0 ? 'red' : ($counts['warn'] > 0 ? 'yellow' : 'green'));

        if ($counts['fail'] > 0) {
            CLI::newLine();
            CLI::write('NOT enterprise ready — fix blocker failures before switching to real users.', 'red');
            return 1;
        }
        if ($counts['warn'] > 0) {
            CLI::write('Enterprise ready with warnings — review before go-live.', 'yellow');
        } else {
            CLI::write('Enterprise ready.', 'green');
        }
        return 0;
    }

    private function grade(array $c): string
    {
        if ($c['fail'] > 0) {
            return $c['fail'] >= 4 ? 'F' : 'D';
        }
        return match (true) {
            $c['warn'] === 0  => 'A',
            $c['warn'] <= 2   => 'B',
            default           => 'C',
        };
    }
}
