<?php

namespace App\Controllers\Staff;

/** /staff/services — DFY brief queue: view intake forms, advance status. */
class ServicesController extends StaffBase
{
    public function index()
    {
        $rows = $this->db->table('service_purchases sp')
            ->select('sp.*, u.username, u.email, u.first_name, u.last_name')
            ->join('users u', 'u.id = sp.user_id', 'left')
            ->orderBy("sp.status = 'requested' DESC, sp.status = 'in_progress' DESC, sp.id DESC")
            ->limit(100)->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['intake']      = json_decode($r['intake_json'] ?? 'null', true) ?: null;
            $r['fulfillment'] = json_decode($r['fulfillment_json'] ?? 'null', true) ?: [];
            $r['rk']          = 'sp';
        }
        unset($r);

        // Free (unpaid) /custom design requests — same queue, pseudo-rows.
        // Paid ones already appear above via service_purchases.
        if ($this->db->tableExists('custom_requests')) {
            $free = $this->db->table('custom_requests')
                ->where('paid_cents', 0)
                ->orderBy("status = 'new' DESC, id DESC")
                ->limit(50)->get()->getResultArray();
            foreach ($free as $c) {
                $rows[] = [
                    'id'          => (int) $c['id'],
                    'rk'          => 'cr',
                    'kind'        => 'custom_request',
                    'slug'        => 'custom-' . $c['scope'] . ' (' . ucfirst((string) $c['scope']) . ')',
                    'amount_cents'=> (int) $c['price_cents'], // quoted price — unpaid
                    'status'      => (string) $c['status'],
                    'created_at'  => $c['created_at'],
                    'intake_at'   => $c['created_at'],
                    'user_id'     => $c['user_id'],
                    'username'    => null,
                    'email'       => $c['email'],
                    'first_name'  => $c['name'],
                    'last_name'   => '',
                    'intake'      => [
                        'fields' => array_filter([
                            'business' => $c['business'],
                            'industry' => $c['industry'],
                            'links'    => $c['links'],
                        ]),
                        'notes'  => $c['details'],
                    ],
                ];
            }
            // Newest unpaid requests first, purchases keep their ordering after.
            usort($rows, static fn ($a, $b) => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));
        }
        return $this->response->setBody($this->staffView('services', [
            'purchases' => $rows,
        ], 'services', 'DFY Briefs | KF Staff'));
    }

    /** POST {id, status, rk} — sp: requested → in_progress → done;
     *  cr (free custom request): new → contacted → in_progress → delivered. */
    public function status()
    {
        $id     = (int) $this->request->getPost('id');
        $status = (string) $this->request->getPost('status');
        if ($this->request->getPost('rk') === 'cr') {
            if (! in_array($status, ['new', 'contacted', 'in_progress', 'delivered', 'canceled'], true)) {
                return $this->bad('Invalid status', 422);
            }
            $this->db->table('custom_requests')->where('id', $id)
                ->update(['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);
            return $this->ok(['message' => 'Status → ' . $status]);
        }
        if (! in_array($status, ['purchased', 'requested', 'in_progress', 'done'], true)) {
            return $this->bad('Invalid status', 422);
        }

        // dfy-seo gate: the checklist IS the product — 'done' requires
        // every deliverable ticked, and triggers the handout email.
        $row = $this->db->table('service_purchases')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->bad('Purchase not found', 404);
        }
        $isSeo = ($row['slug'] ?? '') === 'dfy-seo';
        if ($isSeo && $status === 'done') {
            $f = json_decode($row['fulfillment_json'] ?? 'null', true) ?: [];
            if (! \App\Services\DfySeo::complete($f)) {
                return $this->bad('SEO checklist incomplete — tick every deliverable first', 422);
            }
        }
        $this->db->table('service_purchases')->where('id', $id)->update(['status' => $status]);
        if ($isSeo && $status === 'done') {
            $this->sendSeoHandout($row);
        }
        return $this->ok(['message' => 'Status → ' . $status]);
    }

    /** POST {id, item, checked} — toggle one dfy-seo deliverable. */
    public function fulfillment()
    {
        $id   = (int) $this->request->getPost('id');
        $item = preg_replace('/[^a-z0-9_]/', '', (string) $this->request->getPost('item'));
        if (! array_key_exists($item, \App\Services\DfySeo::ITEMS)) {
            return $this->bad('Unknown checklist item', 422);
        }
        $row = $this->db->table('service_purchases')
            ->where('id', $id)->where('slug', 'dfy-seo')->get()->getRowArray();
        if (! $row) {
            return $this->bad('Purchase not found', 404);
        }
        $f = json_decode($row['fulfillment_json'] ?? 'null', true) ?: [];
        if ((string) $this->request->getPost('checked') === '1') {
            $f[$item] = 1;
        } else {
            unset($f[$item]);
        }
        $this->db->table('service_purchases')->where('id', $id)
            ->update(['fulfillment_json' => json_encode($f)]);
        return $this->ok(['complete' => \App\Services\DfySeo::complete($f)]);
    }

    /** Review-routine handout — emailed when a dfy-seo job is marked done. */
    private function sendSeoHandout(array $purchase): void
    {
        try {
            $customer = $this->db->table('users')->select('id, email, first_name')
                ->where('id', (int) $purchase['user_id'])->get()->getRowArray();
            if (! $customer || empty($customer['email'])) {
                return;
            }
            $biz = '';
            $site = $this->db->table('user_templates')->select('content')
                ->where('user_id', (int) $purchase['user_id'])
                ->orderBy('id', 'ASC')->get(1)->getRowArray();
            if ($site) {
                $c   = json_decode((string) ($site['content'] ?? ''), true) ?: [];
                $biz = trim((string) ($c['brand']['name'] ?? ''));
            }
            service('email')->setTo($customer['email'])
                ->setSubject('Your SEO setup is complete — what happens next')
                ->setMessage(nl2br(esc(\App\Services\DfySeo::handout($biz))))
                ->setMailType('html')
                ->send();
        } catch (\Throwable $e) {
            log_message('error', 'dfy-seo handout email failed :: ' . $e->getMessage());
        }
    }
}
