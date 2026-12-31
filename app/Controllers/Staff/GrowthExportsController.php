<?php

namespace App\Controllers\Staff;

use App\Services\Growth\JobQueue;
use App\Services\Growth\StaticExportService;

/**
 * Staff export queue — website_exports builds across all customers.
 * Requeue resets a failed/expired row to queued and re-enqueues the
 * export.generate job (dedupe key export:{id} makes it idempotent).
 */
class GrowthExportsController extends StaffBase
{
    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $q = $this->db->table('website_exports e')
            ->select('e.*, u.email, u.username, ut.domain, ut.slug AS subdomain, s.public_id AS order_public_id')
            ->join('users u', 'u.id = e.user_id', 'left')
            ->join('user_templates ut', "e.source_type = 'user_template' AND ut.id = e.source_id", 'left')
            ->join('growth_orders s', 's.id = e.order_id', 'left')
            ->orderBy("e.status = 'failed' DESC, e.status = 'building' DESC, e.status = 'queued' DESC, e.id DESC", '', false)
            ->limit(150);
        if (in_array($status, ['queued', 'building', 'ready', 'failed', 'expired'], true)) {
            $q->where('e.status', $status);
        }
        $rows  = $q->get()->getResultArray();
        $count = [];
        foreach ($this->db->table('website_exports')->select('status, COUNT(*) c')->groupBy('status')->get()->getResultArray() as $r) {
            $count[$r['status']] = (int) $r['c'];
        }
        return $this->response->setBody($this->staffView('growth/exports', [
            'rows'   => $rows,
            'count'  => $count,
            'status' => $status,
        ], 'growth-exports', 'Exports | KF Staff'));
    }

    /** POST — requeue a failed/expired export (same row, same version). */
    public function requeue(int $id)
    {
        $row = $this->db->table('website_exports')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->to('/staff/growth/exports')->with('error', 'Export not found.');
        }
        if (! in_array($row['status'], ['failed', 'expired'], true)) {
            return redirect()->to('/staff/growth/exports')->with('error', "Export #{$id} is {$row['status']} — only failed/expired exports can be requeued.");
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('website_exports')->where('id', $id)->update([
            'status'     => 'queued',
            'expires_at' => null,
            'updated_at' => $now,
        ]);
        (new JobQueue($this->db))->enqueue(
            StaticExportService::JOB_TYPE,
            ['export_id' => $id],
            'export:' . $id
        );
        return redirect()->to('/staff/growth/exports')->with('notice', "Export #{$id} requeued.");
    }
}
