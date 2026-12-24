<?php

namespace App\Controllers\Staff;

/**
 * /staff/production — the sales→build handoff queue.
 *
 * Tasks are auto-created by the paid webhook (CheckoutController
 * provision, deduped on unique (user_id, draft_id)) and auto-assigned
 * to the lead's owner VA. VAs see only their own queue; admins see
 * everything plus an unassigned lane and can reassign.
 */
class ProductionController extends StaffBase
{
    public const STATUSES = ['pending', 'in_progress', 'awaiting_customer', 'ready_for_review', 'completed'];

    /** Ball-in-court label per status — who the task waits on. */
    public const WAITING_ON = [
        'pending'          => 'va',
        'in_progress'      => 'va',
        'awaiting_customer'=> 'customer',
        'ready_for_review' => 'customer',
        'completed'        => '—',
    ];

    public function index()
    {
        if ($err = $this->requireCap('production.view_assigned')) {
            return $err;
        }
        $status = (string) $this->request->getGet('status');

        $b = $this->db->table('production_tasks p')
            ->select('p.*, u.email AS customer_email, u.username AS customer_username,
                      v.email AS va_email, ut.slug AS site_slug, t.name AS template_name')
            ->join('users u', 'u.id = p.user_id', 'left')
            ->join('users v', 'v.id = p.va_id', 'left')
            ->join('user_templates ut', 'ut.id = p.site_id', 'left')
            ->join('templates t', 't.id = ut.template_id', 'left')
            ->orderBy("p.status = 'completed' ASC, p.updated_at DESC, p.id DESC");

        if (! $this->isAdmin()) {
            $b->where('p.va_id', (int) $this->staff['id']);
        }
        if (in_array($status, self::STATUSES, true)) {
            $b->where('p.status', $status);
        }
        $tasks = $b->limit(200)->get()->getResultArray();

        $vas = $this->isAdmin()
            ? $this->db->table('users')->select('id, email')->where('role', 'va')->where('is_active', 1)->get()->getResultArray()
            : [];

        $counts = [];
        $cb = $this->db->table('production_tasks')->select('status, COUNT(*) c')->groupBy('status');
        if (! $this->isAdmin()) {
            $cb->where('va_id', (int) $this->staff['id']);
        }
        foreach ($cb->get()->getResultArray() as $r) {
            $counts[$r['status']] = (int) $r['c'];
        }

        return $this->response->setBody($this->staffView('production', [
            'tasks'     => $tasks,
            'vas'       => $vas,
            'counts'    => $counts,
            'status'    => $status,
            'statuses'  => self::STATUSES,
            'waitingOn' => self::WAITING_ON,
            'isAdmin'   => $this->isAdmin(),
        ], 'production', 'Production | KF Staff'));
    }

    /** POST {id, status} — move a task (own tasks only for VAs). */
    public function status()
    {
        if ($err = $this->requireCap('production.manage_assigned')) {
            return $err;
        }
        $task = $this->ownTask();
        if (! is_array($task)) {
            return $task;
        }
        $status = (string) $this->request->getPost('status');
        if (! in_array($status, self::STATUSES, true)) {
            return $this->bad('Invalid status', 422);
        }
        $patch = ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')];
        if ($status === 'completed') {
            $patch['completed_at'] = date('Y-m-d H:i:s');
        }
        $this->db->table('production_tasks')->where('id', (int) $task['id'])->update($patch);
        $this->audit('production.status', 'production_task', (int) $task['id'], ['status' => $status]);
        return $this->ok(['message' => 'Task → ' . str_replace('_', ' ', $status)]);
    }

    /** POST {id, body} — append to task notes. */
    public function note()
    {
        if ($err = $this->requireCap('production.manage_assigned')) {
            return $err;
        }
        $task = $this->ownTask();
        if (! is_array($task)) {
            return $task;
        }
        $body = trim((string) $this->request->getPost('body'));
        if ($body === '') {
            return $this->bad('Note required', 422);
        }
        $stamp = '[' . date('Y-m-d H:i') . ' ' . ($this->staff['email'] ?? 'staff') . '] ';
        $notes = trim((string) ($task['notes'] ?? ''));
        $notes = $notes === '' ? $stamp . $body : $notes . "\n" . $stamp . $body;
        $this->db->table('production_tasks')->where('id', (int) $task['id'])->update([
            'notes'      => mb_substr($notes, 0, 8000),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->ok(['message' => 'Note added']);
    }

    /** POST {id, missing_assets} — what the customer still owes. */
    public function missing()
    {
        if ($err = $this->requireCap('production.manage_assigned')) {
            return $err;
        }
        $task = $this->ownTask();
        if (! is_array($task)) {
            return $task;
        }
        $this->db->table('production_tasks')->where('id', (int) $task['id'])->update([
            'missing_assets' => mb_substr(trim((string) $this->request->getPost('missing_assets')), 0, 4000) ?: null,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        return $this->ok(['message' => 'Missing assets updated']);
    }

    /** POST {id, va_id} — admin reassigns a task (staff:admin route). */
    public function assign()
    {
        if (! $this->isAdmin()) {
            return $this->bad('Admin only', 403);
        }
        $id   = (int) $this->request->getPost('id');
        $vaId = (int) $this->request->getPost('va_id');
        if ($vaId > 0 && ! $this->db->table('users')->where('id', $vaId)->where('role', 'va')->countAllResults()) {
            return $this->bad('Not a VA account', 422);
        }
        $this->db->table('production_tasks')->where('id', $id)->update([
            'va_id'      => $vaId > 0 ? $vaId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        // Keep the customer assignment in step — edit rights follow the task.
        $task = $this->db->table('production_tasks')->where('id', $id)->get()->getRowArray();
        if ($task && $vaId > 0 && $this->db->tableExists('va_user_assignments')) {
            $this->db->table('va_user_assignments')->ignore(true)->insert([
                'va_id'       => $vaId,
                'user_id'     => (int) $task['user_id'],
                'assigned_by' => (int) $this->staff['id'],
            ]);
        }
        $this->audit('production.assign', 'production_task', $id, ['va_id' => $vaId]);
        return $this->ok(['message' => 'Reassigned']);
    }

    // ------------------------------------------------------------ helpers --

    /** Fetch a task the caller may touch (VA: own rows only). */
    private function ownTask()
    {
        $id   = (int) $this->request->getPost('id');
        $task = $id > 0
            ? $this->db->table('production_tasks')->where('id', $id)->get()->getRowArray()
            : null;
        if (! $task) {
            return $this->bad('Task not found', 404);
        }
        if (! $this->isAdmin() && (int) $task['va_id'] !== (int) $this->staff['id']) {
            return $this->bad('Task is assigned to another VA', 403);
        }
        return $task;
    }
}
