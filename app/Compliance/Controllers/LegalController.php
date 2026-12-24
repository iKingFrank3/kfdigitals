<?php

namespace App\Compliance\Controllers;

use App\Controllers\BaseController;
use App\Compliance\Services\LegalDocuments;

/**
 * Public legal pages — DB-backed, versioned, immutable history.
 *
 *   /terms, /privacy, /cookie-policy, /refund-policy, /subscription-terms,
 *   /acceptable-use, /accessibility, /copyright
 *
 * Every page renders the CURRENT published version and shows its version
 * number + effective date; ?v={version} renders a specific archived
 * version read-only. Legacy /cookies and *.html URLs 301 to the new slugs.
 */
class LegalController extends BaseController
{
    private LegalDocuments $docs;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->docs = new LegalDocuments();
    }

    /** GET /{doc} — current published version of a legal document. */
    public function page(string $slug)
    {
        $config = new \App\Compliance\Config\Compliance();
        if (! isset($config->documents[$slug])) {
            return redirect()->to('/terms', 301);
        }

        $doc    = $this->docs->document($slug);
        $wanted = trim((string) $this->request->getGet('v'));
        $ver    = $wanted !== '' ? $this->docs->version($slug, $wanted) : null;
        $isArchive = false;
        if (! $ver) {
            $ver = $this->docs->currentVersion($slug);
        } else {
            $isArchive = true;
        }
        if (! $doc || ! $ver) {
            return $this->response->setStatusCode(404)->setBody(
                view('compliance/legal_shell', [
                    'title' => 'Document not found | KF Digitals',
                    'docTitle' => 'Document not found',
                    'meta'  => '',
                    'body'  => '<p>This document is not yet published. Contact us at '
                        . esc($config->contactEmail) . ' with questions.</p>',
                    'links' => [],
                    'versions' => [],
                    'archive' => false,
                    'noindex' => true,
                ])
            );
        }

        return $this->response->setBody(view('compliance/legal_shell', [
            'title'    => $doc['title'] . ' | KF Digitals',
            'docTitle' => $doc['title'],
            'meta'     => 'Version ' . $ver['version'] . ' — effective '
                . date('F j, Y', strtotime((string) $ver['published_at'])),
            'body'     => (string) $ver['body_html'],
            'links'    => $this->docs->footerLinks(),
            'versions' => $this->docs->versions($slug),
            'slug'     => $slug,
            'archive'  => $isArchive,
            'noindex'  => $isArchive, // archived versions stay out of search
        ]));
    }

    /** Legacy /cookies (and *.html) → /cookie-policy. */
    public function legacyCookies()
    {
        return redirect()->to('/cookie-policy', 301);
    }
}
