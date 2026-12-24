<?php

namespace App\Commands;

use App\Services\AcademyService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark va:reset-onboarding — send every VA back through the Academy.
 *
 * For each user with role='va' this:
 *   - wipes va_lesson_progress + va_quiz_attempts and sets
 *     va_onboarding back to not_started (AcademyService::reset)
 *   - deletes ALL staff_capabilities rows, so working tools stay
 *     locked until an admin signs the VA off again
 *
 * Usage:
 *   php spark va:reset-onboarding            # reset every VA
 *   php spark va:reset-onboarding --id 7     # one VA only
 *   php spark va:reset-onboarding --dry-run  # show what would happen
 *
 * Daily reports / checklist runs are real ops history and are kept.
 */
class VaResetOnboarding extends BaseCommand
{
    protected $group       = 'Staff';
    protected $name        = 'va:reset-onboarding';
    protected $description = 'Reset VA onboarding to not_started and revoke capabilities';
    protected $usage       = 'va:reset-onboarding [--id N] [--dry-run]';
    protected $options     = [
        '--id'      => 'Reset a single VA user id',
        '--dry-run' => 'List affected VAs without changing anything',
    ];

    public function run(array $params)
    {
        $db     = db_connect();
        $dryRun = CLI::getOption('dry-run') !== null || array_key_exists('dry-run', $params);
        $onlyId = CLI::getOption('id') ?? ($params['id'] ?? null);

        $q = $db->table('users')->select('id, email, username')
            ->where('role', 'va')->orderBy('id', 'ASC');
        if ($onlyId !== null) {
            $q->where('id', (int) $onlyId);
        }
        $vas = $q->get()->getResultArray();

        if (! $vas) {
            CLI::write('No matching VA accounts.', 'yellow');
            return;
        }

        $academy = new AcademyService($db);
        CLI::write(sprintf('%d VA account(s)%s:', count($vas), $dryRun ? ' (dry run)' : ''), 'cyan');

        foreach ($vas as $va) {
            $id    = (int) $va['id'];
            $label = sprintf('  #%d %s (@%s)', $id, $va['email'], $va['username']);

            $caps = $db->tableExists('staff_capabilities')
                ? $db->table('staff_capabilities')->where('user_id', $id)->countAllResults()
                : 0;
            $status = $academy->status($id) ?? 'not_started';

            if ($dryRun) {
                CLI::write("{$label} — status={$status}, {$caps} capability grant(s) would be revoked", 'white');
                continue;
            }

            $academy->reset($id);
            if ($db->tableExists('staff_capabilities')) {
                $db->table('staff_capabilities')->where('user_id', $id)->delete();
            }
            if ($db->tableExists('staff_audit')) {
                // actor_id is NOT NULL; 0 = system/CLI actor (no staff session).
                $db->table('staff_audit')->insert([
                    'actor_id'    => 0,
                    'action'      => 'va.onboarding_reset',
                    'target_type' => 'user',
                    'target_id'   => $id,
                ]);
            }
            CLI::write("{$label} — reset, {$caps} capability grant(s) revoked", 'green');
        }

        CLI::write($dryRun ? 'Dry run — nothing changed.' : 'Done.', 'cyan');
    }
}
