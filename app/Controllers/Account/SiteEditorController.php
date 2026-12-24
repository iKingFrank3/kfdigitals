<?php

namespace App\Controllers\Account;

use App\Services\SiteEditorService;
use App\Services\UploadService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * /account/site — multi-page site editor.
 *
 * Draft/publish model: the working copy lives in
 * user_templates.draft_content; user_templates.content stays the
 * published document until Publish copies draft → content.
 * Layout overrides (per-page section order/hidden) travel inside the
 * content doc at ['layout']['pages'][pageSlug].
 *
 * The sanitize/render/save mechanics live in SiteEditorService, shared
 * with the scoped staff editor — this controller only resolves which
 * site the session user owns.
 */
class SiteEditorController extends AccountBase
{
    private SiteEditorService $editor;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->editor = new SiteEditorService($this->db);
    }

    /** GET /account/site — the editor. */
    public function index()
    {
        if (! $this->site) {
            return redirect()->to('/templates');
        }
        if ($this->manifest === null) {
            // Legacy-template site: content lives in the old key-value
            // shape, which this editor can't edit — link to a rebuild.
            return $this->response->setBody($this->accountView('site_legacy', [
                'site' => $this->site,
            ], 'site', 'Site Builder | KF Digitals'));
        }

        $content = $this->editor->workingContent($this->site);
        $pages   = $this->editor->editablePages($this->manifest);
        $layout  = $this->editor->workingLayout($content, $this->manifest);

        return $this->response->setBody($this->accountView('site_editor', [
            'content'  => $content,
            'pages'    => $pages,
            'layout'   => $layout,
            'dirty'    => ! empty($this->site['draft_content']),
            'palettes' => $this->manifest['palettes'] ?? [],
            'palette'  => $content['brand']['palette'] ?? '',
            'frameUrl' => '/account/site/frame',
            'liveUrl'  => $this->liveUrl(),
        ], 'site', 'Site Builder | KF Digitals'));
    }

    /** GET /account/site/frame — iframe render target (preview). */
    public function frame()
    {
        if (! $this->site || $this->manifest === null) {
            return $this->response->setStatusCode(404)->setBody('<h1>No site to preview</h1>');
        }
        $page = (string) $this->request->getGet('page');
        try {
            $body = $this->editor->renderFrame($this->site, $page);
        } catch (\Throwable $e) {
            log_message('error', 'Account frame render failed :: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setBody('<h1>Preview error</h1>');
        }
        return $this->response->setHeader('Cache-Control', 'no-cache')->setBody($body);
    }

    /** POST /account/site/save — persist the whole doc into draft_content. */
    public function save()
    {
        $err = $this->requireEngine();
        if ($err !== null) {
            return $err;
        }
        $doc = json_decode((string) $this->request->getPost('content'), true);
        if (! is_array($doc)) {
            return $this->bad('Invalid content', 422);
        }
        $this->editor->saveDraft((int) $this->site['id'], $this->editor->sanitizeDoc($doc, $this->manifest));
        return $this->ok();
    }

    /** POST /account/site/render — parts for the in-place preview swap. */
    public function render()
    {
        $err = $this->requireEngine();
        if ($err !== null) {
            return $err;
        }
        $doc = json_decode((string) $this->request->getPost('content'), true);
        if (! is_array($doc)) {
            return $this->bad('Invalid content', 422);
        }
        $clean = $this->editor->sanitizeDoc($doc, $this->manifest);
        $page  = (string) $this->request->getPost('page');

        try {
            $parts = $this->editor->renderParts($this->site, $clean, $page);
        } catch (\Throwable $e) {
            log_message('error', 'Account render failed :: ' . $e->getMessage());
            return $this->bad('Render failed', 500);
        }
        return $this->ok([
            'html'   => $parts['main'],
            'nav'    => $parts['nav'],
            'footer' => $parts['footer'],
            'style'  => $parts['style'],
        ]);
    }

    /**
     * POST /account/site/layout — structure-only save: order/hidden for
     * one page. Kept separate so reorder drags save instantly without
     * posting the whole content doc.
     */
    public function saveLayout()
    {
        $err = $this->requireEngine();
        if ($err !== null) {
            return $err;
        }
        $page   = (string) $this->request->getPost('page');
        $order  = json_decode((string) $this->request->getPost('order'), true);
        $hidden = json_decode((string) $this->request->getPost('hidden'), true);
        if ($page === '') {
            return $this->bad('Page required', 422);
        }
        $this->editor->saveLayout($this->site, $this->manifest, $page, $order, $hidden);
        return $this->ok();
    }

    /** POST /account/site/publish — draft → live. */
    public function publish()
    {
        $err = $this->requireEngine();
        if ($err !== null) {
            return $err;
        }
        $this->editor->publish($this->site, $this->manifest);
        return $this->ok(['live' => $this->liveUrl()]);
    }

    /** POST /account/site/discard — throw away the draft working copy. */
    public function discard()
    {
        $err = $this->requireEngine();
        if ($err !== null) {
            return $err;
        }
        $this->editor->discard($this->site);
        return $this->ok();
    }

    /**
     * POST /account/site/seo-check — re-run the SEO-basics checklist
     * against the editor's current (unsaved-is-fine) content.
     */
    public function seoCheck()
    {
        $err = $this->requireEngine();
        if ($err !== null) {
            return $err;
        }
        $doc = json_decode((string) $this->request->getPost('content'), true);
        if (! is_array($doc)) {
            return $this->bad('Invalid content', 422);
        }
        $clean = $this->editor->sanitizeDoc($doc, $this->manifest);
        return $this->ok(['check' => \App\Services\SeoChecker::check($clean)]);
    }

    /** POST /account/site/upload — image upload for editor fields. */
    public function upload()
    {
        $err = $this->requireEngine();
        if ($err !== null) {
            return $err;
        }
        try {
            $url = (new UploadService())->storeDraftImage(
                $this->request->getFile('image'),
                'a' . (int) $this->user['id']
            );
        } catch (\Throwable $e) {
            return $this->bad($e->getMessage(), 422);
        }
        $this->recordUploadRights();
        return $this->ok(['url' => $url]);
    }

    // ------------------------------------------------------------ helpers --

    /** Engine-site guard for all POST endpoints. */
    private function requireEngine()
    {
        if (! $this->site || $this->manifest === null) {
            return $this->bad('No editable site', 404);
        }
        return null;
    }
}
