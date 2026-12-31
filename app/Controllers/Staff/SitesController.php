<?php

namespace App\Controllers\Staff;

use App\Services\SiteEditorService;
use App\Services\UploadService;

/**
 * /staff/sites — scoped site editing for VAs.
 *
 * Replaces impersonation for site work: instead of swapping the whole
 * session user (which inherits billing, password, every account route),
 * a scoped `$_SESSION['staff_edit'] = {va_id, user_id, site_id, at}`
 * grants a narrow editor surface — render, save draft_content, layout,
 * upload, submit-for-review. There is deliberately NO publish/discard
 * route: VA saves only ever reach draft_content; the customer presses
 * Publish from their own portal.
 */
class SitesController extends StaffBase
{
    private SiteEditorService $editor;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->editor = new SiteEditorService($this->db);
    }

    // ------------------------------------------------------------ entry --

    /**
     * POST {user_id, site_id} — open a scoped edit session. Requires
     * sites.edit_assigned (route filter) AND an assignment row tying the
     * VA to that customer (admins pass via assignedTo()).
     */
    public function enter()
    {
        $userId = (int) $this->request->getPost('user_id');
        $siteId = (int) $this->request->getPost('site_id');

        $va = $this->vaAssignment($userId);
        if ($va === null) {
            return $this->bad('Customer is not assigned to you', 403);
        }
        if (! (int) ($va['can_edit_templates'] ?? 0)) {
            $this->audit('site_edit.denied_flag', 'site', $siteId, ['user_id' => $userId]);
            return $this->bad('Editing not enabled for this assignment', 403);
        }
        $site = $this->db->table('user_templates')
            ->where('id', $siteId)->where('user_id', $userId)
            ->get()->getRowArray();
        if (! $site) {
            return $this->bad('Site not found for this customer', 404);
        }

        $_SESSION['staff_edit'] = [
            'va_id'   => (int) $this->staff['id'],
            'user_id' => $userId,
            'site_id' => $siteId,
            'at'      => time(),
        ];
        $this->audit('site_edit.enter', 'site', $siteId, ['user_id' => $userId]);
        return $this->ok(['redirect' => '/staff/sites/edit']);
    }

    /** POST — close the scoped session (any staff member, own session). */
    public function exit()
    {
        $edit = $_SESSION['staff_edit'] ?? null;
        unset($_SESSION['staff_edit']);
        if ($edit) {
            $this->audit('site_edit.exit', 'site', (int) ($edit['site_id'] ?? 0));
        }
        return $this->ok(['redirect' => '/staff']);
    }

    // ------------------------------------------------------------ editor --

    /** GET /staff/sites/edit — the scoped editor (same view as account). */
    public function edit()
    {
        $ctx = $this->editContext();
        if ($ctx instanceof \CodeIgniter\HTTP\ResponseInterface || $ctx instanceof \CodeIgniter\HTTP\RedirectResponse) {
            return $ctx;
        }
        ['site' => $site, 'manifest' => $manifest] = $ctx;
        if ($manifest === null) {
            return $this->response->setBody($this->staffView('sites_legacy', [
                'site' => $site,
            ], 'customers', 'Site Builder | KF Staff'));
        }

        $content = $this->editor->workingContent($site);
        return $this->response->setBody($this->staffView('sites_editor', [
            'site'     => $site,
            'customer' => $this->db->table('users')->where('id', (int) $site['user_id'])->get()->getRowArray() ?: [],
            'content'  => $content,
            'pages'    => $this->editor->editablePages($manifest),
            'layout'   => $this->editor->workingLayout($content, $manifest),
            'dirty'    => ! empty($site['draft_content']),
            'palettes' => $manifest['palettes'] ?? [],
            'palette'  => $content['brand']['palette'] ?? '',
            'frameUrl' => '/staff/sites/frame',
            'endpoints' => [
                'save'          => '/staff/sites/save',
                'render'        => '/staff/sites/render',
                'layout'        => '/staff/sites/layout',
                'upload'        => '/staff/sites/upload',
                'publish'       => null, // no publish for staff — by design
                'discard'       => null,
                'submit_review' => $this->can('sites.submit_review') ? '/staff/sites/submit-review' : null,
                'exit'          => '/staff/sites/exit',
                'seo_check'     => '/staff/sites/seo-check',
            ],
            'backUrl' => '/staff',
        ], 'customers', 'Site Builder | KF Staff'));
    }

    /** GET /staff/sites/frame — iframe render target (preview). */
    public function frame()
    {
        $ctx = $this->editContext();
        if (! is_array($ctx) || $ctx['manifest'] === null) {
            return $this->response->setStatusCode(404)->setBody('<h1>No site to preview</h1>');
        }
        try {
            $body = $this->editor->renderFrame($ctx['site'], (string) $this->request->getGet('page'));
        } catch (\Throwable $e) {
            log_message('error', 'Staff frame render failed :: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setBody('<h1>Preview error</h1>');
        }
        return $this->response->setHeader('Cache-Control', 'no-cache')->setBody($body);
    }

    /** POST /staff/sites/save — draft_content only, never content. */
    public function save()
    {
        $ctx = $this->guardPost();
        if (! is_array($ctx)) {
            return $ctx;
        }
        $doc = json_decode((string) $this->request->getPost('content'), true);
        if (! is_array($doc)) {
            return $this->bad('Invalid content', 422);
        }
        $this->editor->saveDraft((int) $ctx['site']['id'], $this->editor->sanitizeDoc($doc, $ctx['manifest']));
        return $this->ok();
    }

    /** POST /staff/sites/render — parts for the in-place preview swap. */
    public function render()
    {
        $ctx = $this->guardPost();
        if (! is_array($ctx)) {
            return $ctx;
        }
        $doc = json_decode((string) $this->request->getPost('content'), true);
        if (! is_array($doc)) {
            return $this->bad('Invalid content', 422);
        }
        $clean = $this->editor->sanitizeDoc($doc, $ctx['manifest']);
        try {
            $parts = $this->editor->renderParts($ctx['site'], $clean, (string) $this->request->getPost('page'));
        } catch (\Throwable $e) {
            log_message('error', 'Staff render failed :: ' . $e->getMessage());
            return $this->bad('Render failed', 500);
        }
        return $this->ok([
            'html'   => $parts['main'],
            'nav'    => $parts['nav'],
            'footer' => $parts['footer'],
            'style'  => $parts['style'],
        ]);
    }

    /** POST /staff/sites/seo-check — re-run the SEO-basics checklist. */
    public function seoCheck()
    {
        $ctx = $this->guardPost();
        if (! is_array($ctx)) {
            return $ctx;
        }
        $doc = json_decode((string) $this->request->getPost('content'), true);
        if (! is_array($doc)) {
            return $this->bad('Invalid content', 422);
        }
        $clean = $this->editor->sanitizeDoc($doc, $ctx['manifest']);
        return $this->ok(['check' => \App\Services\SeoChecker::check($clean)]);
    }

    /** POST /staff/sites/layout — per-page order/hidden overrides. */
    public function saveLayout()
    {
        $ctx = $this->guardPost();
        if (! is_array($ctx)) {
            return $ctx;
        }
        $page = (string) $this->request->getPost('page');
        if ($page === '') {
            return $this->bad('Page required', 422);
        }
        $this->editor->saveLayout(
            $ctx['site'], $ctx['manifest'], $page,
            json_decode((string) $this->request->getPost('order'), true),
            json_decode((string) $this->request->getPost('hidden'), true)
        );
        return $this->ok();
    }

    /**
     * POST /staff/sites/upload — image upload. Files land under the
     * customer's own a{user_id} namespace so paths match what their
     * portal editor would produce.
     */
    public function upload()
    {
        $ctx = $this->guardPost();
        if (! is_array($ctx)) {
            return $ctx;
        }
        try {
            $url = (new UploadService())->storeDraftImage(
                $this->request->getFile('image'),
                'a' . (int) $ctx['site']['user_id']
            );
        } catch (\Throwable $e) {
            return $this->bad($e->getMessage(), 422);
        }
        return $this->ok(['url' => $url]);
    }

    /**
     * POST /staff/sites/submit-review — mark the site's site-build work
     * item done and email the customer to review + publish.
     */
    public function submitReview()
    {
        $ctx = $this->guardPost();
        if (! is_array($ctx)) {
            return $ctx;
        }
        if ($err = $this->requireCap('sites.submit_review')) {
            return $err;
        }
        $site = $ctx['site'];

        // Flip the open site-build work item for this site (if any). A
        // system-driven completion: any active state resolves to done —
        // the staff member who delivered the build owns the resolution.
        $task = ! $this->db->tableExists('growth_work_items') ? null
            : $this->db->table('growth_work_items')
            ->where('type', 'site_build')->where('entity_type', 'site')
            ->where('entity_id', (int) $site['id'])
            ->whereIn('status', ['open', 'claimed', 'in_progress', 'blocked'])
            ->orderBy('id', 'DESC')->get(1)->getRowArray();
        if ($task) {
            $this->db->table('growth_work_items')->where('id', (int) $task['id'])->update([
                'status'          => 'done',
                'resolution_json' => json_encode([
                    'note'        => 'Site submitted for customer review',
                    'resolved_by' => (int) ($this->staff['id'] ?? 0),
                    'resolved_at' => gmdate('Y-m-d H:i:s'),
                ]),
                'updated_at'      => gmdate('Y-m-d H:i:s'),
            ]);
        }

        $customer = $this->db->table('users')->select('id, email, first_name')
            ->where('id', (int) $site['user_id'])->get()->getRowArray();
        if ($customer && ! empty($customer['email'])) {
            try {
                $name = trim((string) ($customer['first_name'] ?? '')) ?: 'there';
                service('email')->setTo($customer['email'])
                    ->setSubject('Your website is ready to review')
                    ->setMessage(
                        '<p>Hi ' . esc($name) . ',</p>'
                        . '<p>Your website updates are ready to review. Log in to your portal to take a look and press <b>Publish</b> when you\'re happy:</p>'
                        . '<p><a href="' . rtrim((string) env('app.baseURL'), '/') . '/account/site">Review &amp; publish your site</a></p>'
                    )
                    ->setMailType('html')
                    ->send();
            } catch (\Throwable $e) {
                log_message('error', 'submit-review email failed :: ' . $e->getMessage());
            }
        }

        $this->audit('site_edit.submit_review', 'site', (int) $site['id'], [
            'task_id' => $task['id'] ?? null, 'user_id' => (int) $site['user_id'],
        ]);
        return $this->ok(['message' => 'Submitted — customer notified to review & publish']);
    }

    // ------------------------------------------------------------ helpers --

    /**
     * Resolve the scoped edit session to {site, manifest} or return a
     * redirect/error response. Session expires after EDIT_TTL.
     *
     * @return array{site: ?array, manifest: ?array}|\CodeIgniter\HTTP\ResponseInterface|\CodeIgniter\HTTP\RedirectResponse
     */
    private function editContext()
    {
        $edit = $_SESSION['staff_edit'] ?? null;
        if (! is_array($edit) || empty($edit['site_id'])) {
            return redirect()->to('/staff');
        }
        if ((int) ($edit['at'] ?? 0) < time() - self::EDIT_TTL) {
            unset($_SESSION['staff_edit']);
            return redirect()->to('/staff');
        }
        // Scope check on every request — a revoked assignment or
        // capability closes the session immediately.
        if (! $this->can('sites.edit_assigned') || ! $this->assignedTo((int) $edit['user_id'])) {
            unset($_SESSION['staff_edit']);
            return redirect()->to('/staff');
        }
        $ctx = $this->editor->siteWithManifest((int) $edit['site_id']);
        if (! $ctx['site'] || (int) $ctx['site']['user_id'] !== (int) $edit['user_id']) {
            unset($_SESSION['staff_edit']);
            return redirect()->to('/staff');
        }
        return $ctx;
    }

    /**
     * POST guard — same checks as editContext() but answers JSON.
     *
     * @return array{site: array, manifest: array}|\CodeIgniter\HTTP\ResponseInterface
     */
    private function guardPost()
    {
        $edit = $_SESSION['staff_edit'] ?? null;
        if (! is_array($edit) || empty($edit['site_id'])
            || (int) ($edit['at'] ?? 0) < time() - self::EDIT_TTL) {
            unset($_SESSION['staff_edit']);
            return $this->bad('No active editing session', 403);
        }
        if (! $this->can('sites.edit_assigned') || ! $this->assignedTo((int) $edit['user_id'])) {
            unset($_SESSION['staff_edit']);
            return $this->bad('Editing scope revoked', 403);
        }
        $ctx = $this->editor->siteWithManifest((int) $edit['site_id']);
        if (! $ctx['site'] || (int) $ctx['site']['user_id'] !== (int) $edit['user_id']) {
            unset($_SESSION['staff_edit']);
            return $this->bad('Site not found', 404);
        }
        if ($ctx['manifest'] === null) {
            return $this->bad('No editable site', 404);
        }
        return $ctx;
    }
}
