<?php

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\Growth\DomainService;
use CodeIgniter\Database\BaseConnection;

/**
 * Staff domain fulfillment queue — manual register/transfer/connect/
 * assist tasks from DomainService (T2 manual-first design).
 */
class GrowthDomainsController extends BaseController
{
    private BaseConnection $db;

    private function svc(): DomainService
    {
        $this->db ??= \Config\Database::connect();
        return new DomainService($this->db);
    }

    public function index()
    {
        $this->db ??= \Config\Database::connect();
        return $this->response->setBody(view('staff/growth/domains', [
            'tasks'   => $this->svc()->openTasks(),
            'domains' => $this->db->table('growth_domains')->orderBy('created_at', 'DESC')
                ->limit(100)->get()->getResultArray(),
        ]));
    }

    /** POST — mark a fulfillment task done (registration/transfer/connect complete). */
    public function complete(int $taskId)
    {
        $r = $this->svc()->completeTask($taskId, (int) session()->get('user_id'), [
            'registrar_ref'  => trim((string) $this->request->getPost('registrar_ref')) ?: null,
            'renewal_due_at' => trim((string) $this->request->getPost('renewal_due_at')) ?: null,
            'note'           => trim((string) $this->request->getPost('note')) ?: null,
        ]);
        session()->setFlashdata($r['ok'] ?? false ? 'notice' : 'error', $r['error'] ?? 'Task completed');
        return redirect()->to('/staff/growth/domains');
    }

    /** POST — mark a task blocked (can't complete, needs attention). */
    public function block(int $taskId)
    {
        $r = $this->svc()->failTask($taskId, (int) session()->get('user_id'),
            trim((string) $this->request->getPost('reason')) ?: 'blocked');
        session()->setFlashdata($r['ok'] ?? false ? 'notice' : 'error', $r['error'] ?? 'Task blocked');
        return redirect()->to('/staff/growth/domains');
    }

    /** POST — list an independently-registered KF domain as transferable. */
    public function listTransfer()
    {
        $host = trim((string) $this->request->getPost('host'));
        $r = $this->svc()->listForTransfer($host, (int) session()->get('user_id'));
        session()->setFlashdata($r['id'] ?? false ? 'notice' : 'error', $r['error'] ?? 'Listed for transfer');
        return redirect()->to('/staff/growth/domains');
    }
}
