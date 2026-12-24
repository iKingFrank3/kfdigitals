<?php

namespace App\Controllers\Staff;

/**
 * /staff/leads — the sales pipeline: filter, transition, add, log
 * interactions, mint preview/checkout links (via ProspectsController).
 *
 * Ownership: a VA may touch leads they own (owner_va_id = me) or
 * unowned claimable leads. Admins see everything and can reassign
 * ownership (owner endpoint, staff:admin).
 * 'won' is never reachable from the UI — only a verified payment sets
 * it (CheckoutController::provision).
 */
class LeadsController extends StaffBase
{
    /** Pipeline statuses — union of legacy values + the audit pipeline. */
    public const STATUSES = [
        'new', 'contacted', 'responded', 'qualified', 'preview_sent',
        'proposal_sent', 'checkout_sent', 'negotiation', 'needs_template',
        'won', 'lost', 'not_interested',
    ];

    /** Statuses a staff member may pick manually (won = payment only). */
    public const CHOOSABLE = [
        'new', 'contacted', 'responded', 'qualified', 'preview_sent',
        'proposal_sent', 'checkout_sent', 'negotiation', 'needs_template',
        'lost', 'not_interested',
    ];

    public function index()
    {
        $status   = (string) $this->request->getGet('status');
        $q        = trim((string) $this->request->getGet('q'));
        $priority = (string) $this->request->getGet('priority');
        $mine     = (string) $this->request->getGet('mine') === '1';
        $page     = max(1, (int) $this->request->getGet('page'));
        $per      = 50;

        $b = $this->db->table('leads')
            ->select('id, business_name, email, phone, city, state, industry,
                      lead_status, contact_priority, lead_score, username,
                      last_contact_date, next_followup_date, created_at')
            ->orderBy("lead_status IN ('won','lost','not_interested') ASC,
                       FIELD(contact_priority,'high','medium','low'), next_followup_date ASC, id DESC");
        if ($this->db->fieldExists('owner_va_id', 'leads')) {
            $b->select('owner_va_id');
        }
        if (in_array($status, self::STATUSES, true)) {
            $b->where('lead_status', $status);
        }
        if (in_array($priority, ['high', 'medium', 'low'], true)) {
            $b->where('contact_priority', $priority);
        }
        if ($mine && ! $this->isAdmin()) {
            $b->where('owner_va_id', (int) ($this->staff['id'] ?? 0));
        }
        if ($q !== '') {
            $b->groupStart()
                ->like('business_name', $q)->orLike('email', $q)->orLike('phone', $q)
              ->groupEnd();
        }
        $total = $b->countAllResults(false);
        $leads = $b->limit($per, ($page - 1) * $per)->get()->getResultArray();

        // Per-lead interaction counts for the page's rows.
        $counts = [];
        if ($leads && $this->db->tableExists('lead_interactions')) {
            foreach ($this->db->table('lead_interactions')
                ->select('lead_id, COUNT(*) c')->whereIn('lead_id', array_column($leads, 'id'))
                ->groupBy('lead_id')->get()->getResultArray() as $r) {
                $counts[(int) $r['lead_id']] = (int) $r['c'];
            }
        }

        $statusCounts = [];
        foreach ($this->db->query("SELECT lead_status s, COUNT(*) c FROM leads GROUP BY lead_status")->getResultArray() as $r) {
            $statusCounts[$r['s']] = (int) $r['c'];
        }

        return $this->response->setBody($this->staffView('leads', [
            'leads'        => $leads,
            'statuses'     => self::STATUSES,
            'choosable'    => self::CHOOSABLE,
            'counts'       => $statusCounts,
            'interactions' => $counts,
            'templates'    => $this->db->table('templates t')
                ->select('t.id, t.name, t.slug, t.template_type, i.name AS industry_name')
                ->join('industries i', 'i.id = t.industry_id', 'left')
                ->where('t.is_active', 1)->orderBy('i.name, t.template_type')
                ->get()->getResultArray(),
            'status'       => $status,
            'priority'     => $priority,
            'mine'         => $mine,
            'q'            => $q,
            'page'         => $page,
            'pages'        => (int) max(1, ceil($total / $per)),
            'total'        => $total,
        ], 'leads', 'Leads | KF Staff'));
    }

    /** POST {id, status} — transition lead_status (ownership-gated). */
    public function status()
    {
        if ($err = $this->requireCap('leads.manage')) {
            return $err;
        }
        $id     = (int) $this->request->getPost('id');
        $status = (string) $this->request->getPost('status');
        // 'won' only ever comes from a verified payment — never the UI.
        if (! in_array($status, self::CHOOSABLE, true)) {
            return $this->bad('Invalid status', 422);
        }
        $lead = $this->db->table('leads')->where('id', $id)->get()->getRowArray();
        if (! $lead) {
            return $this->bad('Lead not found', 404);
        }
        if (! $this->leadOwned($lead)) {
            return $this->bad('Lead is owned by another VA', 403);
        }

        $this->db->table('leads')->where('id', $id)->update([
            'lead_status'       => $status,
            'last_contact_date' => date('Y-m-d H:i:s'),
        ]);

        // Structured Phase-2 reporting data: document the send-stage
        // transitions as interactions automatically.
        if (in_array($status, ['preview_sent', 'proposal_sent', 'checkout_sent'], true)
            && $this->db->tableExists('lead_interactions')) {
            $this->db->table('lead_interactions')->insert([
                'lead_id'    => $id,
                'va_id'      => (int) $this->staff['id'],
                'kind'       => 'note',
                'body'       => 'Status → ' . str_replace('_', ' ', $status),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        $this->audit('lead.status', 'lead', $id, ['status' => $status]);
        return $this->ok(['message' => 'Lead → ' . $status]);
    }

    /** POST {id, owner_va_id} — admin reassigns lead ownership. */
    public function owner()
    {
        // staff:admin on the route; belt-and-braces check for direct calls.
        if (! $this->isAdmin()) {
            return $this->bad('Admin only', 403);
        }
        $id   = (int) $this->request->getPost('id');
        $vaId = (int) $this->request->getPost('owner_va_id');
        if (! $this->db->fieldExists('owner_va_id', 'leads')) {
            return $this->bad('Lead ownership not enabled', 422);
        }
        if ($vaId > 0 && ! $this->db->table('users')->where('id', $vaId)->where('role', 'va')->countAllResults()) {
            return $this->bad('Not a VA account', 422);
        }
        $this->db->table('leads')->where('id', $id)
            ->update(['owner_va_id' => $vaId > 0 ? $vaId : null]);
        $this->audit('lead.owner', 'lead', $id, ['owner_va_id' => $vaId]);
        return $this->ok(['message' => $vaId > 0 ? 'Owner assigned' : 'Owner cleared']);
    }

    /** POST {lead_id} — VA self-claims an unowned lead (leads.assign). */
    public function claim()
    {
        if (! $this->db->fieldExists('owner_va_id', 'leads')) {
            return $this->bad('Lead ownership not enabled', 422);
        }
        $id   = (int) $this->request->getPost('lead_id');
        $lead = $this->db->table('leads')->where('id', $id)->get()->getRowArray();
        if (! $lead) {
            return $this->bad('Lead not found', 404);
        }
        if ($this->isAdmin()) {
            return $this->bad('Admins reassign via leads/owner', 422);
        }
        $owner = $lead['owner_va_id'] ?? null;
        if ($owner !== null && (int) $owner !== 0 && (int) $owner !== (int) $this->staff['id']) {
            return $this->bad('Lead is owned by another VA', 403);
        }
        $me = (int) $this->staff['id'];
        if ((int) $owner === $me) {
            return $this->ok(['message' => 'Already yours']);
        }
        $this->db->table('leads')->where('id', $id)->update(['owner_va_id' => $me]);
        $this->audit('lead.claim', 'lead', $id, ['owner_va_id' => $me]);
        return $this->ok(['message' => 'Lead claimed']);
    }

    /** POST {lead_id, kind, body, next_followup} — log an interaction. */
    public function interactions()
    {
        if ($err = $this->requireCap('leads.interactions')) {
            return $err;
        }
        $leadId = (int) $this->request->getPost('lead_id');
        $kind   = (string) $this->request->getPost('kind');
        if (! in_array($kind, ['call', 'email', 'note', 'meeting'], true)) {
            return $this->bad('Invalid kind', 422);
        }
        $lead = $this->db->table('leads')->where('id', $leadId)->get()->getRowArray();
        if (! $lead) {
            return $this->bad('Lead not found', 404);
        }
        if (! $this->leadOwned($lead)) {
            return $this->bad('Lead is owned by another VA', 403);
        }

        $followup = trim((string) $this->request->getPost('next_followup'));
        $this->db->table('lead_interactions')->insert([
            'lead_id'            => $leadId,
            'va_id'              => (int) $this->staff['id'],
            'kind'               => $kind,
            'body'               => mb_substr(trim((string) $this->request->getPost('body')), 0, 4000) ?: null,
            'next_followup_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $followup) ? $followup : null,
            'created_at'         => date('Y-m-d H:i:s'),
        ]);
        // The follow-up lives on the lead row too so the list surfaces it.
        $patch = ['last_contact_date' => date('Y-m-d H:i:s')];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $followup)) {
            $patch['next_followup_date'] = $followup;
        }
        $this->db->table('leads')->where('id', $leadId)->update($patch);
        $this->audit('lead.interaction', 'lead', $leadId, ['kind' => $kind]);
        return $this->ok(['message' => 'Logged']);
    }

    /** GET /staff/leads/{id}/detail — slide-over payload for the list UI. */
    public function detail(int $id)
    {
        $lead = $this->db->table('leads')->where('id', $id)->get()->getRowArray();
        if (! $lead) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Not found']);
        }
        if (! $this->leadOwned($lead)) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Lead is owned by another VA']);
        }
        $rows = $this->db->tableExists('lead_interactions')
            ? $this->db->table('lead_interactions i')
                ->select('i.*, u.email AS va_email')
                ->join('users u', 'u.id = i.va_id', 'left')
                ->where('i.lead_id', $id)->orderBy('i.id', 'DESC')->limit(50)
                ->get()->getResultArray()
            : [];
        $drafts = $this->db->table('site_drafts')
            ->select('id, code, status, promo, access_code, created_at')
            ->where('lead_id', $id)->orderBy('id', 'DESC')->limit(10)
            ->get()->getResultArray();

        return $this->response->setJSON([
            'success'      => true,
            'lead'         => $lead,
            'interactions' => $rows,
            'drafts'       => $drafts,
        ]);
    }

    /** POST {id, ...fields} — edit an existing lead's details. */
    public function update()
    {
        if ($err = $this->requireCap('leads.manage')) {
            return $err;
        }
        $id   = (int) $this->request->getPost('id');
        $lead = $this->db->table('leads')->where('id', $id)->get()->getRowArray();
        if (! $lead) {
            return $this->bad('Lead not found', 404);
        }
        if (! $this->leadOwned($lead)) {
            return $this->bad('Lead is owned by another VA', 403);
        }

        // Whitelisted editable fields (field => max length), same set
        // the add form accepts plus priority below.
        $limits = [
            'business_name' => 255, 'email' => 255, 'phone' => 30,
            'city' => 100, 'state' => 50, 'industry' => 100, 'notes' => 2000,
        ];
        $patch = $changes = [];
        foreach ($limits as $field => $max) {
            $raw = $this->request->getPost($field);
            if ($raw === null) {
                continue; // field not part of this update
            }
            $val = mb_substr(trim((string) $raw), 0, $max);
            if ($field === 'business_name' && $val === '') {
                return $this->bad('Business name required', 422);
            }
            $new = $val === '' ? null : $val;
            $old = $lead[$field] ?? null;
            if ($new !== $old) {
                $patch[$field] = $new;
                $changes[] = $field . ' "' . ($old ?? '—') . '" → "' . ($new ?? '—') . '"';
            }
        }
        $pri = $this->request->getPost('contact_priority');
        if ($pri !== null) {
            if (! in_array($pri, ['high', 'medium', 'low'], true)) {
                return $this->bad('Invalid priority', 422);
            }
            if ($pri !== ($lead['contact_priority'] ?? null)) {
                $patch['contact_priority'] = $pri;
                $changes[] = 'priority "' . ($lead['contact_priority'] ?? '—') . '" → "' . $pri . '"';
            }
        }
        $tpl = $this->request->getPost('template_id');
        if ($tpl !== null && $this->db->fieldExists('template_id', 'leads')) {
            $newTpl = (int) $tpl ?: null; // 0/'' clears the choice
            if ($newTpl !== null) {
                $tplRow = $this->db->table('templates')->select('name')
                    ->where('id', $newTpl)->where('is_active', 1)->get()->getRowArray();
                if (! $tplRow) {
                    return $this->bad('Unknown template', 422);
                }
            }
            if ($newTpl !== (isset($lead['template_id']) ? (int) $lead['template_id'] ?: null : null)) {
                $patch['template_id'] = $newTpl;
                $oldName = '—';
                if (! empty($lead['template_id'])) {
                    $old = $this->db->table('templates')->select('name')
                        ->where('id', (int) $lead['template_id'])->get()->getRowArray();
                    $oldName = $old['name'] ?? '#' . $lead['template_id'];
                }
                $newName = $newTpl !== null ? ($tplRow['name'] ?? '#' . $newTpl) : '—';
                $changes[] = 'template "' . $oldName . '" → "' . $newName . '"';
            }
        }

        if (! $patch) {
            return $this->ok(['message' => 'No changes']);
        }
        $this->db->table('leads')->where('id', $id)->update($patch);

        // The diff lands in History — the same audit trail a manual
        // correction note would create, but automatic and exact.
        if ($this->db->tableExists('lead_interactions')) {
            $this->db->table('lead_interactions')->insert([
                'lead_id'    => $id,
                'va_id'      => (int) $this->staff['id'],
                'kind'       => 'note',
                'body'       => 'Edited: ' . implode('; ', $changes),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        $this->audit('lead.update', 'lead', $id, ['fields' => array_keys($patch)]);
        return $this->ok(['message' => 'Lead updated']);
    }

    /** POST — manual lead entry (va-created leads claim ownership). */
    public function add()
    {
        if ($err = $this->requireCap('leads.manage')) {
            return $err;
        }
        $name = trim((string) $this->request->getPost('business_name'));
        if ($name === '') {
            return $this->bad('Business name required', 422);
        }
        $priority = (string) $this->request->getPost('contact_priority');
        $row = [
            'business_name'    => mb_substr($name, 0, 255),
            'email'            => mb_substr(trim((string) $this->request->getPost('email')), 0, 255) ?: null,
            'phone'            => mb_substr(trim((string) $this->request->getPost('phone')), 0, 30) ?: null,
            'city'             => mb_substr(trim((string) $this->request->getPost('city')), 0, 100) ?: null,
            'state'            => mb_substr(trim((string) $this->request->getPost('state')), 0, 50) ?: null,
            'industry'         => mb_substr(trim((string) $this->request->getPost('industry')), 0, 100) ?: null,
            'lead_status'      => 'new',
            'contact_priority' => in_array($priority, ['high', 'medium', 'low'], true) ? $priority : 'medium',
            'notes'            => mb_substr(trim((string) $this->request->getPost('notes')), 0, 2000) ?: null,
        ];
        if ($this->db->fieldExists('owner_va_id', 'leads') && ! $this->isAdmin()) {
            $row['owner_va_id'] = (int) $this->staff['id'];
        }
        if ($this->db->fieldExists('lead_source', 'leads')) {
            $row['lead_source'] = 'staff';
        }
        $this->db->table('leads')->insert($row);
        $newId = (int) $this->db->insertID();
        $this->audit('lead.add', 'lead', $newId, ['name' => $row['business_name']]);
        return $this->ok(['message' => 'Lead added', 'id' => $newId]);
    }
}
