<?php

namespace App\Controllers\Staff;

/** /staff/domains — domain_requests queue: view, run the worker, mark done/failed. */
class DomainsController extends StaffBase
{
    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $b = $this->db->table('domain_requests dr')
            ->select('dr.*, u.username, u.email')
            ->join('users u', 'u.id = dr.user_id', 'left')
            ->orderBy("dr.status = 'pending' DESC, dr.id DESC");
        if (in_array($status, ['pending', 'done', 'failed'], true)) {
            $b->where('dr.status', $status);
        }
        return $this->response->setBody($this->staffView('domains', [
            'requests' => $b->limit(100)->get()->getResultArray(),
            'status'   => $status,
        ], 'domains', 'Domain Requests | KF Staff'));
    }

    /** POST {id, result: done|failed, detail?} — manual resolution. */
    public function resolve()
    {
        $id     = (int) $this->request->getPost('id');
        $result = (string) $this->request->getPost('result');
        if (! in_array($result, ['done', 'failed'], true)) {
            return $this->bad('result must be done or failed', 422);
        }
        $detail = mb_substr(trim((string) $this->request->getPost('detail')), 0, 500);
        $this->db->table('domain_requests')->where('id', $id)->update([
            'status'       => $result,
            'detail'       => $detail !== '' ? $detail : 'resolved by staff #' . $this->staff['id'],
            'attempted_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->ok(['message' => 'Marked ' . $result]);
    }

    /** POST — kick the queue worker inline so staff sees immediate results. */
    public function run()
    {
        try {
            ob_start();
            command('domains:process');
            $out = trim((string) ob_get_clean());
            return $this->ok(['message' => $out !== '' ? $out : 'Queue drained']);
        } catch (\Throwable $e) {
            return $this->bad('Worker failed: ' . $e->getMessage(), 500);
        }
    }
}
