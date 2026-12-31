<?php

namespace App\Controllers\Staff;

use App\Services\Growth\DomainService;

/**
 * Staff hosting entitlements — hosting_package rows incl. the 3-month
 * comp period bundled with domain registrations (P8.6/P8.8, T2).
 * Cancellation preserves export rights by design.
 */
class GrowthHostingController extends StaffBase
{
    public function index()
    {
        $rows = $this->db->table('hosting_entitlements h')
            ->select('h.*, u.email, u.username, ut.domain, ut.slug AS subdomain, o.public_id AS order_public_id')
            ->join('users u', 'u.id = h.user_id', 'left')
            ->join('user_templates ut', 'ut.id = h.site_id', 'left')
            ->join('growth_orders o', 'o.id = h.order_id', 'left')
            ->orderBy("h.status = 'active' DESC, h.comp_until IS NULL ASC, h.comp_until ASC, h.id DESC", '', false)
            ->limit(150)->get()->getResultArray();
        return $this->response->setBody($this->staffView('growth/hosting', [
            'rows' => $rows,
            'now'  => gmdate('Y-m-d H:i:s'),
        ], 'growth-hosting', 'Hosting | KF Staff'));
    }

    /** POST — cancel an entitlement (export rights unaffected). */
    public function cancel(int $id)
    {
        $row = $this->db->table('hosting_entitlements')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            session()->setFlashdata('error', 'Entitlement not found.');
        } else {
            $r = (new DomainService($this->db))->cancelHosting((int) $row['user_id'], $id);
            session()->setFlashdata(($r['ok'] ?? false) ? 'notice' : 'error', $r['error'] ?? 'Hosting entitlement cancelled — export rights preserved.');
        }
        return redirect()->to('/staff/growth/hosting');
    }
}
