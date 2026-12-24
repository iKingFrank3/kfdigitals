<?php

namespace App\Controllers\Staff;

/** /staff/funnel — port of legacy admin/funnel.php: leads by stage,
 *  active drafts, premium-domain drafts. */
class FunnelController extends StaffBase
{
    public function index()
    {
        $stages = [];
        foreach ($this->db->query(
            "SELECT funnel_stage, COUNT(*) c FROM leads
             WHERE funnel_stage IS NOT NULL GROUP BY funnel_stage"
        )->getResultArray() as $r) {
            $stages[$r['funnel_stage']] = (int) $r['c'];
        }

        $leads = $this->db->table('leads')
            ->select('id, business_name, email, phone, funnel_stage, source, marketing_consent, last_seen_at, created_at')
            ->where('funnel_stage IS NOT NULL')
            ->orderBy('last_seen_at', 'DESC')->limit(100)->get()->getResultArray();

        $drafts = $this->db->table('site_drafts sd')
            ->select('sd.*, t.name AS template_name')
            ->join('templates t', 't.id = sd.template_id', 'left')
            ->orderBy('sd.updated_at', 'DESC')->limit(50)->get()->getResultArray();

        $domains = $this->db->table('site_drafts sd')
            ->select('sd.code, sd.web_address, sd.email, sd.status, sd.updated_at, l.business_name')
            ->join('leads l', 'l.id = sd.lead_id', 'left')
            ->where('sd.hosting_tier', 'premium')
            ->orderBy("sd.status = 'paid' DESC, sd.updated_at DESC")
            ->get()->getResultArray();

        return $this->response->setBody($this->staffView('funnel', [
            'stages'  => $stages,
            'leads'   => $leads,
            'drafts'  => $drafts,
            'domains' => $domains,
        ], 'funnel', 'Funnel | KF Staff'));
    }
}
