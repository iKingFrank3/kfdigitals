<?php

namespace App\Controllers\Staff;

/** /staff/customers — customer lookup, detail, admin impersonation + plan override. */
class CustomersController extends StaffBase
{
    public function index()
    {
        $q = trim((string) $this->request->getGet('q'));
        $b = $this->db->table('users u')
            ->select('u.id, u.email, u.username, u.first_name, u.last_name, u.hosting_tier, u.created_at,
                      COUNT(DISTINCT ut.id) AS sites, MAX(ut.status) AS status')
            ->join('user_templates ut', 'ut.user_id = u.id', 'left')
            ->where('u.role', 'user')
            ->groupBy('u.id')->orderBy('u.id', 'DESC');
        if (! $this->isAdmin()) {
            // VAs see assigned customers only.
            $b->join('va_user_assignments vua',
                     'vua.user_id = u.id AND vua.va_id = ' . (int) ($this->staff['id'] ?? 0),
                     'inner');
        }
        if ($q !== '') {
            $b->groupStart()
                ->like('u.email', $q)->orLike('u.username', $q)
                ->orLike('u.first_name', $q)->orLike('u.last_name', $q)
              ->groupEnd();
        }
        return $this->response->setBody($this->staffView('customers', [
            'customers' => $b->limit(100)->get()->getResultArray(),
            'q'         => $q,
        ], 'customers', 'Customers | KF Staff'));
    }

    public function show(int $id)
    {
        $user = $this->db->table('users')->where('id', $id)->where('role', 'user')
            ->get()->getRowArray();
        if (! $user) {
            return redirect()->to('/staff/customers');
        }
        $va = $this->vaAssignment($id);
        if ($va === null) {
            return redirect()->to('/staff/customers');
        }
        return $this->response->setBody($this->staffView('customer', [
            'vaFlags'   => $va,
            'customer'  => $user,
            'sites'     => $this->db->table('user_templates ut')
                ->select('ut.*, t.name AS template_name')->join('templates t', 't.id = ut.template_id', 'left')
                ->where('ut.user_id', $id)->orderBy('ut.id', 'ASC')->get()->getResultArray(),
            'purchases' => $this->db->table('service_purchases')
                ->where('user_id', $id)->orderBy('id', 'DESC')->limit(20)->get()->getResultArray(),
            'leadCount' => $this->db->table('leads')->where('username', (string) $user['username'])->countAllResults(),
            'domains'   => $this->db->table('growth_domains')
                ->where('user_id', $id)->orderBy('id', 'DESC')->limit(10)->get()->getResultArray(),
            'orders'    => $this->db->table('growth_orders o')
                ->select('o.id, o.public_id, o.status, o.expected_amount_cents, o.paid_at, f.purpose')
                ->join('growth_offers f', 'f.id = o.offer_id', 'left')
                ->where('o.buyer_user_id', $id)->orderBy('o.id', 'DESC')->limit(10)->get()->getResultArray(),
            'plans'     => $this->db->table('hosting_plans')->where('is_active', 1)->get()->getResultArray(),
            'isAdmin'   => $this->isAdmin(),
        ], 'customers', 'Customer #' . $id . ' | KF Staff'));
    }

    /** Admin only (staff:admin route). Store the staff id, swap session user. */
    public function impersonate()
    {
        $id   = (int) $this->request->getPost('user_id');
        $user = $this->db->table('users')->where('id', $id)->where('role', 'user')
            ->get()->getRowArray();
        if (! $user) {
            return $this->bad('Customer not found', 404);
        }
        $_SESSION['impersonator_id'] = (int) $this->staff['id'];
        $_SESSION['user']            = $user;
        unset($_SESSION['active_site_id']);
        log_message('warning', "staff impersonate: admin#{$this->staff['id']} → user#{$id}");
        return $this->ok(['redirect' => '/account']);
    }

    /** Lives on /account (the impersonated session) — restores the staff user. */
    public function stopImpersonating()
    {
        $staffId = (int) ($_SESSION['impersonator_id'] ?? 0);
        if ($staffId > 0) {
            $staff = \Config\Database::connect()->table('users')
                ->where('id', $staffId)->get()->getRowArray();
            if ($staff) {
                $_SESSION['user'] = $staff;
            }
            unset($_SESSION['impersonator_id'], $_SESSION['active_site_id'], $_SESSION['staff_edit']);
        }
        return redirect()->to('/staff/customers');
    }

    /** Admin only (staff:admin route). */
    public function setPlan()
    {
        $siteId = (int) $this->request->getPost('site_id');
        $plan   = strtolower(trim((string) $this->request->getPost('plan')));
        if (! $this->db->table('hosting_plans')->where('slug', $plan)->where('is_active', 1)->countAllResults()) {
            return $this->bad('Unknown plan', 422);
        }
        $legacy = ['starter' => 'free', 'business' => 'pro', 'pro' => 'premium'][$plan] ?? 'free';
        $site   = $this->db->table('user_templates')->where('id', $siteId)->get()->getRowArray();
        if (! $site) {
            return $this->bad('Site not found', 404);
        }
        $this->db->table('user_templates')->where('id', $siteId)
            ->update(['plan' => $plan]);
        $this->db->table('users')->where('id', (int) $site['user_id'])
            ->update(['hosting_tier' => $legacy]);
        log_message('warning', "staff set-plan: admin#{$this->staff['id']} set site#{$siteId} → {$plan}");
        return $this->ok(['message' => "Plan set to {$plan}"]);
    }
}
