<?php

namespace App\Controllers\Staff;

/** /staff/team — admin-only staff/VA management. */
class TeamController extends StaffBase
{
    public function index()
    {
        $team = $this->db->table('users')
            ->select('id, username, email, role, first_name, last_name, is_active, last_login, created_at')
            ->whereIn('role', ['admin', 'va'])
            ->orderBy('role', 'ASC')->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $customers = $this->db->table('users')
            ->select('id, username, email')
            ->where('role', 'user')->where('is_active', 1)
            ->orderBy('email', 'ASC')->limit(300)->get()->getResultArray();

        $assigns = $this->db->table('va_user_assignments a')
            ->select('a.id, a.va_id, a.user_id, v.email AS va_email, u.email AS user_email')
            ->join('users v', 'v.id = a.va_id', 'left')
            ->join('users u', 'u.id = a.user_id', 'left')
            ->get()->getResultArray();

        // Per-VA capability grants for the admin grant/revoke UI.
        $caps = [];
        if ($this->db->tableExists('staff_capabilities')) {
            foreach ($this->db->table('staff_capabilities')
                ->select('user_id, capability')->get()->getResultArray() as $r) {
                $caps[(int) $r['user_id']][] = $r['capability'];
            }
        }

        // Onboarding status per VA for the Academy sign-off column.
        $academy = new \App\Services\AcademyService($this->db);
        $onboarding = [];
        foreach ($team as $s) {
            if (($s['role'] ?? '') === 'va') {
                $ob = $academy->row((int) $s['id']);
                $onboarding[(int) $s['id']] = [
                    'status'  => $ob['status'] ?? 'not_started',
                    'percent' => $academy->progress((int) $s['id'])['percent'] ?? 0,
                ];
            }
        }

        return $this->response->setBody($this->staffView('team', [
            'team'       => $team,
            'customers'  => $customers,
            'assigns'    => $assigns,
            'caps'       => $caps,
            'registry'   => \App\Config\StaffCapabilities::all(),
            'onboarding' => $onboarding,
        ], 'team', 'Team | KF Staff'));
    }

    /**
     * POST {va_id, capabilities[]} — replace a VA's capability set.
     * Keys are validated against the registry; each grant/revoke is
     * logged + audited. Admin-only route (staff:admin).
     */
    public function capabilities()
    {
        $vaId = (int) $this->request->getPost('va_id');
        if (! $this->db->table('users')->where('id', $vaId)->where('role', 'va')->countAllResults()) {
            return $this->bad('Not a VA account', 422);
        }
        if (! $this->db->tableExists('staff_capabilities')) {
            return $this->bad('Capability tables not migrated', 422);
        }

        $want = array_filter(
            array_map('trim', explode(',', (string) $this->request->getPost('capabilities'))),
            static fn ($c) => \App\Config\StaffCapabilities::exists($c)
        );
        $have = array_column(
            $this->db->table('staff_capabilities')->select('capability')
                ->where('user_id', $vaId)->get()->getResultArray(),
            'capability'
        );

        $grant  = array_diff($want, $have);
        $revoke = array_diff($have, $want);
        foreach ($grant as $cap) {
            $this->db->table('staff_capabilities')->ignore(true)->insert([
                'user_id'    => $vaId,
                'capability' => $cap,
                'granted_by' => (int) $this->staff['id'],
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $this->audit('capability.grant', 'user', $vaId, ['cap' => $cap]);
        }
        foreach ($revoke as $cap) {
            $this->db->table('staff_capabilities')
                ->where('user_id', $vaId)->where('capability', $cap)->delete();
            $this->audit('capability.revoke', 'user', $vaId, ['cap' => $cap]);
        }
        return $this->ok(['message' => sprintf('%d granted, %d revoked', count($grant), count($revoke))]);
    }

    /** POST — create a VA account. */
    public function create()
    {
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $username = strtolower(preg_replace('#[^a-z0-9_.-]#', '', (string) $this->request->getPost('username')));
        $password = (string) $this->request->getPost('password');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->bad('Valid email required', 422);
        }
        if ($username === '' || strlen($password) < 8) {
            return $this->bad('Username required and password must be 8+ chars', 422);
        }
        if ($this->db->table('users')->groupStart()->where('email', $email)->orWhere('username', $username)->groupEnd()->countAllResults()) {
            return $this->bad('Email or username already taken', 409);
        }
        $this->db->table('users')->insert([
            'username'      => $username,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => 'va',
            'first_name'    => mb_substr(trim((string) $this->request->getPost('first_name')), 0, 100),
            'last_name'     => mb_substr(trim((string) $this->request->getPost('last_name')), 0, 100),
            'is_active'     => 1,
        ]);
        $newId = (int) $this->db->insertID();
        // New VAs enter the Academy instead of getting working tools:
        // the onboarding row puts the hard gate in force from first
        // login, and AcademyService::signOff() grants the default
        // capability set once an admin approves them.
        if ($this->db->tableExists('va_onboarding')) {
            $this->db->table('va_onboarding')->ignore(true)->insert([
                'user_id' => $newId,
                'status'  => 'not_started',
            ]);
        }
        log_message('warning', "staff team/create: admin#{$this->staff['id']} created va {$email}");
        $this->audit('team.create', 'user', $newId, ['email' => $email]);
        return $this->ok(['message' => "VA {$email} created"]);
    }

    /** POST {id} — flip is_active (never deletes). Admin can't deactivate self. */
    public function toggle()
    {
        $id = (int) $this->request->getPost('id');
        if ($id === (int) $this->staff['id']) {
            return $this->bad("Can't deactivate yourself", 422);
        }
        $u = $this->db->table('users')->where('id', $id)->whereIn('role', ['admin', 'va'])->get()->getRowArray();
        if (! $u) {
            return $this->bad('Staff user not found', 404);
        }
        $new = $u['is_active'] ? 0 : 1;
        $this->db->table('users')->where('id', $id)->update(['is_active' => $new]);
        log_message('warning', "staff team/toggle: admin#{$this->staff['id']} set user#{$id} active={$new}");
        return $this->ok(['message' => $new ? 'Activated' : 'Deactivated']);
    }

    /** POST {id, password} — admin sets a new password. */
    public function resetPassword()
    {
        $id       = (int) $this->request->getPost('id');
        $password = (string) $this->request->getPost('password');
        if (strlen($password) < 8) {
            return $this->bad('Password must be 8+ chars', 422);
        }
        if (! $this->db->table('users')->where('id', $id)->whereIn('role', ['admin', 'va'])->countAllResults()) {
            return $this->bad('Staff user not found', 404);
        }
        $this->db->table('users')->where('id', $id)
            ->update(['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        log_message('warning', "staff team/reset: admin#{$this->staff['id']} reset user#{$id}");
        return $this->ok(['message' => 'Password updated']);
    }

    /** POST {va_id, user_id, action: assign|unassign} */
    public function assign()
    {
        $vaId   = (int) $this->request->getPost('va_id');
        $userId = (int) $this->request->getPost('user_id');
        $action = (string) $this->request->getPost('action');
        if ($action === 'unassign') {
            $this->db->table('va_user_assignments')
                ->where('va_id', $vaId)->where('user_id', $userId)->delete();
            $this->audit('assignment.remove', 'user', $userId, ['va_id' => $vaId]);
            return $this->ok(['message' => 'Unassigned']);
        }
        if (! $this->db->table('users')->where('id', $vaId)->where('role', 'va')->countAllResults()) {
            return $this->bad('Not a VA account', 422);
        }
        if (! $this->db->table('users')->where('id', $userId)->where('role', 'user')->countAllResults()) {
            return $this->bad('Customer not found', 422);
        }
        $this->db->table('va_user_assignments')->ignore(true)->insert([
            'va_id'       => $vaId,
            'user_id'     => $userId,
            'assigned_by' => (int) $this->staff['id'],
        ]);
        $this->audit('assignment.add', 'user', $userId, ['va_id' => $vaId]);
        return $this->ok(['message' => 'VA assigned']);
    }
}
