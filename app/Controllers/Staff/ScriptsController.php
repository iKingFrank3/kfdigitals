<?php

namespace App\Controllers\Staff;

use App\Academy\Scripts;

/**
 * /staff/scripts — the Part IV message library. Placeholders render as
 * fill-in fields; ?lead= pre-fills name/business from the CRM so the
 * lead-drawer "Scripts" button lands ready to copy.
 */
class ScriptsController extends StaffBase
{
    /** GET /staff/scripts?lead=&name=&business= */
    public function index()
    {
        $leadId  = (int) $this->request->getGet('lead');
        $prefill = [
            'name'     => trim((string) $this->request->getGet('name')),
            'business' => trim((string) $this->request->getGet('business')),
        ];
        if ($leadId > 0) {
            $lead = $this->db->table('leads')->where('id', $leadId)->get()->getRowArray();
            if ($lead && $this->leadOwned($lead)) {
                $prefill['business'] = $prefill['business'] !== ''
                    ? $prefill['business'] : (string) ($lead['business_name'] ?? '');
            }
        }
        return $this->response->setBody($this->staffView('scripts', [
            'groups'  => Scripts::all(),
            'prefill' => $prefill,
        ], 'scripts', 'Scripts | KF Staff'));
    }
}
