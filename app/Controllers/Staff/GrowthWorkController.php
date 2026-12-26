<?php

namespace App\Controllers\Staff;

use App\Services\Growth\WorkQueue;

/**
 * /staff/growth/work — the growth work queue (T1.4): validation,
 * verification and follow-up items staff claim and resolve.
 *
 * workitems.view reads the queue; workitems.manage claims/moves/resolves.
 * Ownership rules live in the service: non-privileged staff can only move
 * items they hold; admins bypass ownership but never the status machine.
 */
class GrowthWorkController extends StaffBase
{
    private function queue(): WorkQueue
    {
        return new WorkQueue($this->db);
    }

    public function index()
    {
        $filters = array_filter([
            'status'     => (string) $this->request->getGet('status'),
            'type'       => (string) $this->request->getGet('type'),
            'mine'       => (string) $this->request->getGet('mine') === '1' ? (int) ($this->staff['id'] ?? 0) : null,
            'unassigned' => (string) $this->request->getGet('unassigned') === '1' ? 1 : null,
        ], static fn ($v) => $v !== null && $v !== '');

        $q     = $this->queue();
        $page  = max(1, (int) $this->request->getGet('page'));
        $per   = 50;
        $total = $q->count($filters);
        $pages = max(1, (int) ceil($total / $per));
        $page  = min($page, $pages);
        $items = $q->listItems($filters, $per, ($page - 1) * $per);

        // Resolve display names for assignees in one query.
        $assigneeIds = array_values(array_unique(array_filter(array_map(
            static fn ($r) => (int) ($r['assigned_to'] ?? 0), $items
        ))));
        $names = [];
        if ($assigneeIds !== []) {
            foreach ($this->db->table('users')->select('id, username')->whereIn('id', $assigneeIds)->get()->getResultArray() as $u) {
                $names[(int) $u['id']] = $u['username'];
            }
        }

        return $this->staffView('growth/work', [
            'items'   => $items,
            'names'   => $names,
            'filters' => $filters,
            'types'   => WorkQueue::TYPES,
            'page'    => $page,
            'pages'   => $pages,
            'total'   => $total,
            'msg'     => (string) $this->request->getGet('msg'),
        ], 'growth-work', 'Growth work queue | KF Digitals');
    }

    public function claim(int $id)
    {
        $ok = $this->queue()->claim($id, (int) ($this->staff['id'] ?? 0));
        if ($ok) {
            $this->audit('growth.work_claim', 'work_item', $id);
        }
        $msg = $ok ? 'Item claimed' : 'Could not claim — already held, assigned elsewhere, or no longer open';
        return redirect()->to('/staff/growth/work?msg=' . urlencode($msg));
    }

    public function transition(int $id)
    {
        $to   = (string) $this->request->getPost('to');
        $note = trim((string) $this->request->getPost('note'));

        $allowed = ['in_progress', 'open', 'blocked', 'done', 'cancelled'];
        if (! in_array($to, $allowed, true)) {
            return redirect()->to('/staff/growth/work?msg=' . urlencode('Invalid transition'));
        }
        if (in_array($to, ['blocked', 'cancelled'], true) && $note === '') {
            return redirect()->to('/staff/growth/work?msg=' . urlencode('A reason is required when blocking or cancelling — never silent'));
        }

        $ok = $this->queue()->transition(
            $id,
            $to,
            (int) ($this->staff['id'] ?? 0),
            $this->isAdmin(),
            $note !== '' ? $note : null
        );
        if ($ok) {
            $this->audit('growth.work_transition', 'work_item', $id, ['to' => $to]);
        }
        $msg = $ok ? 'Item updated: ' . $to : 'Transition not allowed — check ownership and current status';
        return redirect()->to('/staff/growth/work?msg=' . urlencode($msg));
    }
}
