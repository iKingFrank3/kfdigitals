<?php

namespace App\Controllers\Account;

use App\Services\Growth\ExportService;

/**
 * /account/downloads (P8.7, T2) — website ownership + export section.
 *
 * Eligibility: fulfilled website_package/site_copy orders only — leases
 * never confer export rights (A2.1). Downloads are session-gated,
 * owner-checked, time-limited (website_exports.expires_at) and audited.
 */
class DownloadsController extends AccountBase
{
    /** GET /account/downloads */
    public function index()
    {
        $svc = new ExportService($this->db);
        return $this->response->setBody($this->accountView('downloads', [
            'sources' => $this->db->tableExists('growth_orders') ? $svc->eligibleSources((int) $this->user['id']) : [],
            'exports' => $this->db->tableExists('website_exports') ? $svc->listExports((int) $this->user['id']) : [],
        ], 'downloads', 'Downloads | KF Digitals'));
    }

    /** POST /account/downloads/request — {site_id, kind?} */
    public function requestExport()
    {
        $siteId = (int) $this->request->getPost('site_id');
        $kind   = (string) $this->request->getPost('kind') ?: 'static';
        if ($siteId < 1) {
            return $this->bad('Choose a site to export', 422);
        }
        $r = (new ExportService($this->db))->requestExport((int) $this->user['id'], $siteId, $kind);
        if (! empty($r['error'])) {
            $msg = match ($r['error']) {
                'not_eligible'       => 'That site doesn\'t have export rights — outright website purchases include them; rentals don\'t',
                'kind_not_supported' => 'That export type isn\'t included with this purchase',
                default              => 'Could not start the export — try again',
            };
            return $this->bad($msg, 403);
        }
        return $this->ok(['message' => 'Export queued — it usually takes a minute', 'export_id' => (int) $r['id']]);
    }

    /** GET /account/downloads/file/{id} */
    public function file(int $id)
    {
        $r = (new ExportService($this->db))->authorizeDownload((int) $this->user['id'], $id);
        if (! empty($r['error'])) {
            $msg = match ($r['error']) {
                'expired'      => 'This download link expired — request a fresh export',
                'not_ready'    => 'Export is still building — check back shortly',
                'file_missing' => 'Export file missing — request a fresh export',
                default        => 'Export not found',
            };
            return $this->response->setStatusCode($r['error'] === 'not_found' ? 404 : 410)->setBody($msg);
        }
        return $this->response->download($r['path'], null)->setFileName($r['name']);
    }
}
