<?php

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Filters\AccountAuth;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Shared base for /staff controllers. The 'staff' filter has already
 * verified role ∈ {admin, va} and stashed it in $_SESSION['staff_role'];
 * this just loads the staff user row + db and provides staffView().
 */
class StaffBase extends BaseController
{
    protected $db;
    protected array $staff = [];
    protected string $staffRole = 'va';

    /** Lazy-loaded staff_capabilities rows for this staff user. */
    private ?array $capabilities = null;

    /** Scoped site-edit session TTL (seconds). */
    protected const EDIT_TTL = 8 * 3600;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        AccountAuth::bootSession();
        $this->db        = \Config\Database::connect();
        $this->staffRole = (string) ($_SESSION['staff_role'] ?? 'va');
        $this->staff     = $this->db->table('users')
            ->where('id', (int) ($_SESSION['user']['id'] ?? 0))
            ->get()->getRowArray() ?: [];
    }

    protected function isAdmin(): bool
    {
        return $this->staffRole === 'admin';
    }

    // ------------------------------------------------------- capabilities --

    /**
     * Whether this staff user may perform $cap. Admins always may; a VA
     * needs a staff_capabilities row (fresh read = instant revocation).
     */
    protected function can(string $cap): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        if ($this->capabilities === null) {
            $this->capabilities = $this->db->tableExists('staff_capabilities')
                ? array_column(
                    $this->db->table('staff_capabilities')->select('capability')
                        ->where('user_id', (int) ($this->staff['id'] ?? 0))
                        ->get()->getResultArray(),
                    'capability'
                )
                : [];
        }
        return in_array($cap, $this->capabilities, true);
    }

    /** Gate a controller action on a capability; returns 403 JSON on miss. */
    protected function requireCap(string $cap)
    {
        // Gated VAs in training mode may GET the tour pages the onboarding
        // gate allows (StaffAuth allowlist). Their POSTs never reach here —
        // the filter 403s every non-Academy write — so the cap check on a
        // GET only broke the Academy tours (e.g. production.view_assigned).
        if (! empty($_SESSION['va_training'])
            && in_array(strtoupper((string) $this->request->getMethod()), ['GET', 'HEAD'], true)) {
            return null;
        }
        if ($this->can($cap)) {
            return null;
        }
        return $this->bad('Missing capability: ' . $cap, 403);
    }

    /**
     * Ownership rule — may this VA touch this lead? Admin: yes. VA:
     * leads they own (owner_va_id = me) or unowned claimable leads.
     */
    protected function leadOwned(array $lead): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        $owner = $lead['owner_va_id'] ?? null;
        return $owner === null || (int) $owner === 0
            || (int) $owner === (int) ($this->staff['id'] ?? 0);
    }

    /**
     * The va_user_assignments row for (this VA, customer $userId), or null.
     * Admins get a synthetic all-flags row — callers can treat flags as
     * granted without branching on role.
     */
    protected function vaAssignment(int $userId): ?array
    {
        if ($this->isAdmin()) {
            return ['can_edit_templates' => 1, 'can_view_analytics' => 1, 'can_manage_subscription' => 1];
        }
        if (! $this->db->tableExists('va_user_assignments')) {
            return null;
        }
        $row = $this->db->table('va_user_assignments')
            ->where('va_id', (int) ($this->staff['id'] ?? 0))
            ->where('user_id', $userId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    /** Whether customer $userId is assigned to this staff user (VA). */
    protected function assignedTo(int $userId): bool
    {
        return $this->vaAssignment($userId) !== null;
    }

    // ------------------------------------------------------------ audit ----

    /** staff_audit row + warning log for every staff state change. */
    protected function audit(string $action, string $targetType = '', ?int $targetId = null, array $meta = []): void
    {
        $actor = (int) ($this->staff['id'] ?? 0);
        log_message('warning', sprintf('staff %s: %s#%d → %s:%s %s',
            $action, $this->staffRole, $actor, $targetType, (string) $targetId, json_encode($meta)));
        if ($this->db->tableExists('staff_audit')) {
            try {
                $this->db->table('staff_audit')->insert([
                    'actor_id'    => $actor,
                    'action'      => mb_substr($action, 0, 60),
                    'target_type' => $targetType !== '' ? mb_substr($targetType, 0, 40) : null,
                    'target_id'   => $targetId,
                    'meta'        => $meta ? json_encode($meta) : null,
                    'created_at'  => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) {
                log_message('error', 'staff_audit insert failed :: ' . $e->getMessage());
            }
        }
    }

    protected function staffView(string $view, array $data = [], string $active = '', ?string $title = null): string
    {
        $data += [
            'staff' => $this->staff,
            'role'  => $this->staffRole,
            'can'   => fn (string $cap): bool => $this->can($cap),
        ];
        return view('staff/layout', [
            'title'  => $title ?? 'Staff | KF Digitals',
            'active' => $active,
            'role'   => $this->staffRole,
            'staff'  => $this->staff,
            'can'    => $data['can'],
            'body'   => view('staff/' . $view, $data),
        ]);
    }

    protected function ok(array $data = [])
    {
        return $this->response->setJSON(['success' => true] + $data);
    }

    protected function bad(string $message, int $status = 400)
    {
        return $this->response->setStatusCode($status)
            ->setJSON(['success' => false, 'message' => $message]);
    }
}
