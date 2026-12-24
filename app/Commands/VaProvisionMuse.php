<?php

namespace App\Commands;

use App\Config\StaffCapabilities;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * spark va:provision-muse — create the Muse AI-VA staff account.
 *
 * What it does (per the rollout plan):
 *   - users row: role='va', is_active=1, generated 24-char password
 *   - va_onboarding left at 'not_started' — Muse runs the Academy itself
 *     and only unlocks working tools after admin signoff
 *   - pre-seeds staff_capabilities so everything is ready the moment
 *     onboarding completes
 *   - writes a staff_audit row (actor_id=0, CLI actor)
 *
 * SAFETY
 *   - DRY-RUN IS THE DEFAULT. Pass --commit to write anything.
 *   - Intended for a one-shot run on production (via SSH or a deployment
 *     step); running it locally seeds the local DB only.
 *   - The generated password prints ONCE to the terminal and is never
 *     stored, logged, or emailed. If the operator's secure delivery
 *     channel isn't available, don't run --commit.
 *
 * Usage:
 *   php spark va:provision-muse                       # dry run
 *   php spark va:provision-muse --commit              # create
 *   php spark va:provision-muse --commit --email x@y.com --username muse
 */
class VaProvisionMuse extends BaseCommand
{
    protected $group       = 'Staff';
    protected $name        = 'va:provision-muse';
    protected $description = 'Provision the Muse AI-VA account (dry-run default, idempotent)';
    protected $usage       = 'va:provision-muse [--commit] [--email e] [--username u]';
    protected $options     = [
        '--commit'   => 'Actually create the account (default is dry-run)',
        '--email'    => 'Muse login email (default: muse@kfdigitals.com)',
        '--username' => 'Muse username   (default: muse)',
    ];

    /** Capability grant set for Muse — every entry must exist in the registry. */
    private const CAPS = [
        'leads.manage',
        'leads.interactions',
        'leads.assign',
        'sites.create_preview',
        'sites.edit_assigned',
        'checkout.create_link',
    ];

    public function run(array $params)
    {
        $db       = db_connect();
        $commit   = CLI::getOption('commit') !== null || array_key_exists('commit', $params);
        $email    = trim((string) (CLI::getOption('email') ?? ($params['email'] ?? 'muse@kfdigitals.com')));
        $username = trim((string) (CLI::getOption('username') ?? ($params['username'] ?? 'muse')));

        // Every planned grant must be a real capability — fail loudly
        // rather than silently skipping a typo.
        $badCaps = array_values(array_diff(self::CAPS, array_keys(StaffCapabilities::all())));
        if ($badCaps) {
            CLI::error('Unknown capabilities in grant set: ' . implode(', ', $badCaps));
            return;
        }

        $existing = $db->table('users')
            ->select('id, username, email, role, is_active')
            ->where('email', $email)
            ->get()->getRowArray();

        if ($existing) {
            CLI::write(sprintf(
                'A user already exists for %s (id #%d, role=%s, active=%s) — nothing to do.',
                $email, $existing['id'], $existing['role'] ?? '?', (int) ($existing['is_active'] ?? 0)
            ), 'yellow');
            return;
        }

        $plan = [
            'users row'        => "role=va, is_active=1, username={$username}, email={$email}",
            'va_onboarding'    => 'status=not_started (Muse completes the Academy itself)',
            'capabilities'     => implode(', ', self::CAPS),
            'staff_audit'      => 'va.muse_provisioned row',
        ];

        if (! $commit) {
            CLI::write('DRY RUN — would create:', 'cyan');
            foreach ($plan as $k => $v) {
                CLI::write("  {$k}: {$v}", 'white');
            }
            CLI::write('Re-run with --commit to create.', 'yellow');
            return;
        }

        // ---- create -----------------------------------------------------
        $password   = bin2hex(random_bytes(12)); // 24 chars
        $passwordDb = password_hash($password, PASSWORD_DEFAULT);

        // Only write columns that exist — prod/staging user schemas differ
        // (e.g. prod lacks users.created_at) and a phantom column would
        // fail the whole transaction.
        $userRow = [
            'username'      => $username,
            'email'         => $email,
            'password_hash' => $passwordDb,
            'role'          => 'va',
            'is_active'     => 1,
            'first_name'    => 'Muse',
            'last_name'     => 'AI',
            'created_at'    => date('Y-m-d H:i:s'),
        ];
        $userCols = $db->getFieldNames('users');
        $userRow  = array_intersect_key($userRow, array_flip($userCols));

        $db->transStart();
        $db->table('users')->insert($userRow);
        $userId = (int) $db->insertID();
        if ($userId === 0) {
            $db->transRollback();
            CLI::error('users insert returned no id');
            return;
        }

        if ($db->tableExists('va_onboarding')) {
            $row = array_intersect_key([
                'user_id'    => $userId,
                'status'     => 'not_started',
                'created_at' => date('Y-m-d H:i:s'),
            ], array_flip($db->getFieldNames('va_onboarding')));
            $db->table('va_onboarding')->ignore(true)->insert($row);
        }
        if ($db->tableExists('staff_capabilities')) {
            $capCols = array_flip($db->getFieldNames('staff_capabilities'));
            foreach (self::CAPS as $cap) {
                $db->table('staff_capabilities')->ignore(true)->insert(
                    array_intersect_key([
                        'user_id'    => $userId,
                        'capability' => $cap,
                    ], $capCols)
                );
            }
        }
        if ($db->tableExists('staff_audit')) {
            $db->table('staff_audit')->insert(
                array_intersect_key([
                    'actor_id'    => 0,
                    'action'      => 'va.muse_provisioned',
                    'target_type' => 'user',
                    'target_id'   => $userId,
                    'meta'        => json_encode(['email' => $email, 'caps' => self::CAPS]),
                    'created_at'  => date('Y-m-d H:i:s'),
                ], array_flip($db->getFieldNames('staff_audit')))
            );
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            CLI::error('Provision transaction failed — nothing committed.');
            return;
        }

        CLI::write("Muse VA account created (user_id #{$userId}).", 'green');
        CLI::write("Login email:    {$email}", 'white');
        CLI::write("Onboarding:     not_started (Academy gate is live until an admin signs off)", 'white');
        CLI::write("Capabilities:   " . implode(', ', self::CAPS), 'white');
        CLI::newLine();
        // The password is shown once — deliver it through the approved
        // secure channel. It is not logged or stored anywhere readable.
        CLI::write('ONE-TIME PASSWORD (deliver via secure channel, then rotate):', 'yellow');
        CLI::write($password, 'green');
    }
}
