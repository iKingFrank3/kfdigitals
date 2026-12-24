<?php

namespace App\Controllers\Staff;

/** /staff/inbox — support_tickets + contact_submissions queues.
 *
 *  Phase 2: VAs see rows assigned to them OR unassigned (claimable);
 *  moving an unassigned row's status auto-claims it. Assigning to
 *  another staff user is admin-only. */
class InboxController extends StaffBase
{
    private const TICKET_STATUSES  = ['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'];
    private const CONTACT_STATUSES = ['new', 'contacted', 'in_progress', 'completed', 'cancelled'];

    /** type => [table, status list] */
    private const QUEUES = [
        'ticket'  => ['support_tickets', self::TICKET_STATUSES],
        'contact' => ['contact_submissions', self::CONTACT_STATUSES],
    ];

    public function index()
    {
        $scope = (string) $this->request->getGet('scope');
        $me    = (int) ($this->staff['id'] ?? 0);
        $admin = $this->isAdmin();
        $hasContactAssignee = $this->db->fieldExists('assigned_to', 'contact_submissions');

        $tickets = $this->db->table('support_tickets t')
            ->select('t.*, ua.username AS assignee_name')
            ->join('users ua', 'ua.id = t.assigned_to', 'left');
        $contacts = $this->db->table('contact_submissions c')
            ->select($hasContactAssignee ? 'c.*, ua.username AS assignee_name' : 'c.*');
        if ($hasContactAssignee) {
            $contacts->join('users ua', 'ua.id = c.assigned_to', 'left');
        }

        if (! $admin) {
            // VA queue = mine + unassigned.
            $tickets->groupStart()->where('t.assigned_to', $me)->orWhere('t.assigned_to IS NULL')->groupEnd();
            if ($hasContactAssignee) {
                $contacts->groupStart()->where('c.assigned_to', $me)->orWhere('c.assigned_to IS NULL')->groupEnd();
            }
        } elseif ($scope === 'mine') {
            $tickets->where('t.assigned_to', $me);
            if ($hasContactAssignee) {
                $contacts->where('c.assigned_to', $me);
            }
        } elseif ($scope === 'unassigned') {
            $tickets->where('t.assigned_to IS NULL');
            if ($hasContactAssignee) {
                $contacts->where('c.assigned_to IS NULL');
            }
        }

        return $this->response->setBody($this->staffView('inbox', [
            'tickets'  => $tickets
                ->orderBy("t.status = 'open' DESC, FIELD(t.priority,'urgent','high','medium','low'), t.id DESC")
                ->limit(100)->get()->getResultArray(),
            'contacts' => $contacts
                ->orderBy("c.status = 'new' DESC, c.id DESC")
                ->limit(100)->get()->getResultArray(),
            'staffers' => $admin ? $this->db->table('users')->select('id, username, first_name, last_name')
                ->whereIn('role', ['admin', 'va'])->where('is_active', 1)
                ->orderBy('username')->get()->getResultArray() : [],
            'scope'    => $scope,
            'isAdmin'  => $admin,
            'me'       => $me,
            'hasContactAssignee' => $hasContactAssignee,
        ], 'inbox', 'Inbox | KF Staff'));
    }

    /**
     * GET /staff/inbox/item/{type}/{id} — full row detail for the
     * click-to-open modal. The list view truncates/omits bodies entirely,
     * so this is the only way to read a complete message. Visibility
     * mirrors the queue: admins see everything, VAs only rows assigned to
     * them or still unassigned.
     */
    public function item(string $type = '', int $id = 0)
    {
        [$table] = self::QUEUES[$type] ?? [null];
        if ($table === null) {
            return $this->bad('type must be ticket or contact', 422);
        }
        $row = $this->db->table($table)->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->bad('Not found', 404);
        }
        if (! $this->isAdmin()) {
            $owner = $row['assigned_to'] ?? null;
            if ($owner !== null && (int) $owner !== 0 && (int) $owner !== (int) $this->staff['id']) {
                return $this->bad('Assigned to another staff member', 403);
            }
        }

        $fields = $type === 'ticket'
            ? ['id', 'ticket_number', 'customer_name', 'customer_email', 'customer_phone', 'subject',
               'category', 'priority', 'status', 'description', 'admin_notes', 'resolution',
               'assigned_to', 'created_at', 'updated_at', 'resolved_at']
            : ['id', 'name', 'company', 'email', 'phone', 'services', 'timeline', 'message',
               'source', 'ip_address', 'status', 'assigned_to', 'priority', 'notes',
               'created_at', 'updated_at'];

        $item = [];
        foreach ($fields as $f) {
            $item[$f] = $row[$f] ?? null;
        }
        return $this->ok(['item' => $item, 'type' => $type]);
    }

    /** POST {type: ticket|contact, id, status} — unassigned rows auto-claim. */
    public function status()
    {
        $type   = (string) $this->request->getPost('type');
        $id     = (int) $this->request->getPost('id');
        $status = (string) $this->request->getPost('status');
        [$table, $statuses] = self::QUEUES[$type] ?? [null, null];
        if ($table === null) {
            return $this->bad('type must be ticket or contact', 422);
        }
        if (! in_array($status, $statuses, true)) {
            return $this->bad('Invalid ' . $type . ' status', 422);
        }
        if ($type === 'contact' && ! $this->db->fieldExists('assigned_to', 'contact_submissions')) {
            return $this->bad('Contact assignment not available', 422);
        }

        $row = $this->db->table($table)->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->bad('Not found', 404);
        }

        $update = ['status' => $status];
        if (! $this->isAdmin()) {
            $owner = $row['assigned_to'] ?? null;
            if ($owner === null || (int) $owner === 0) {
                // Claim it — a VA touching an unassigned item takes it.
                $update['assigned_to'] = (int) $this->staff['id'];
            } elseif ((int) $owner !== (int) $this->staff['id']) {
                return $this->bad('Assigned to another staff member', 403);
            }
        }

        $this->db->table($table)->where('id', $id)->update($update);
        $this->audit('inbox.status', $type, $id, ['status' => $status] +
            (isset($update['assigned_to']) ? ['claimed' => true] : []));
        return $this->ok(['message' => ucfirst($type) . ' → ' . $status]);
    }

    /** POST {type: ticket|contact, id, assignee} — self-claim or admin assign. */
    public function assign()
    {
        $type     = (string) $this->request->getPost('type');
        $id       = (int) $this->request->getPost('id');
        $assignee = (int) $this->request->getPost('assignee');
        [$table]  = self::QUEUES[$type] ?? [null];
        if ($table === null) {
            return $this->bad('type must be ticket or contact', 422);
        }
        if ($type === 'contact' && ! $this->db->fieldExists('assigned_to', 'contact_submissions')) {
            return $this->bad('Contact assignment not available', 422);
        }

        $row = $this->db->table($table)->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return $this->bad('Not found', 404);
        }

        $me = (int) ($this->staff['id'] ?? 0);
        if (! $this->isAdmin()) {
            // VA may only claim to self, and only unassigned rows.
            if ($assignee !== $me) {
                return $this->bad('You can only claim items for yourself', 403);
            }
            $owner = $row['assigned_to'] ?? null;
            if ($owner !== null && (int) $owner !== 0 && (int) $owner !== $me) {
                return $this->bad('Already assigned', 403);
            }
        } elseif ($assignee > 0) {
            // Admin assigning — target must be an active staff user.
            $ok = $this->db->table('users')->where('id', $assignee)
                ->whereIn('role', ['admin', 'va'])->where('is_active', 1)
                ->countAllResults() > 0;
            if (! $ok) {
                return $this->bad('Assignee is not an active staff user', 422);
            }
        }

        $this->db->table($table)->where('id', $id)
            ->update(['assigned_to' => $assignee > 0 ? $assignee : null]);
        $this->audit('inbox.assign', $type, $id, ['assignee' => $assignee]);
        return $this->ok(['message' => 'Assignment updated']);
    }
}
