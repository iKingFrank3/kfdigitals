<?php

namespace App\Controllers;

use App\Models\DraftModel;
use App\Services\PricingService;
use App\Services\PromoService;
use App\Templates\Manifest;

/**
 * /my-site — client portal for VA-built sites.
 *
 * A VA mints an access code + 6-digit passcode on a site_draft
 * (staff prospects → "Get access"); the client logs in here and lands
 * on a dashboard: live preview, plan/cycle picker, add-ons, promo-aware
 * pricing, edit-in-builder, and checkout. No account needed — the
 * session just remembers the draft id.
 */
class ClientPortalController extends BaseController
{
    private DraftModel $drafts;
    private $db;

    public function __construct()
    {
        $this->drafts = new DraftModel();
        $this->db     = \Config\Database::connect();
    }

    /** GET /my-site — login form; straight to the dashboard when authed. */
    public function index()
    {
        if ($this->clientDraft()) {
            return redirect()->to('/my-site/dashboard');
        }
        return $this->response->setBody(view('funnel/client_login', [
            'csrfToken' => csrf_token(),
            'csrfHash'  => csrf_hash(),
        ]));
    }

    /** POST /my-site/login {access_code, passcode} — throttled, generic errors. */
    public function login()
    {
        if (! service('throttler')->check('my-site-' . $this->request->getIPAddress(), 5, MINUTE)) {
            return $this->bad('Too many attempts — wait a minute', 429);
        }

        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $this->request->getPost('access_code')));
        $pass = trim((string) $this->request->getPost('passcode'));

        $draft = $code !== ''
            ? $this->db->table('site_drafts')->where('access_code', $code)->get()->getRowArray()
            : null;
        $ok = $draft
            && ! empty($draft['access_pass_hash'])
            && password_verify($pass, $draft['access_pass_hash'])
            && $this->drafts->isLive($draft);

        if (! $ok) {
            return $this->bad('Access code or passcode is incorrect', 403);
        }

        \App\Filters\AccountAuth::bootSession();
        $_SESSION['client_draft_id'] = (int) $draft['id'];
        $this->db->table('funnel_events')->insert([
            'draft_id'   => (int) $draft['id'],
            'lead_id'    => $draft['lead_id'] ?? null,
            'event'      => 'client_portal_login',
            'session_id' => \App\Services\SessionTag::id(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['success' => true, 'redirect' => '/my-site/dashboard']);
    }

    /** GET /my-site/dashboard — preview + plan/add-on picker + live quote. */
    public function dashboard()
    {
        $draft = $this->clientDraft();
        if (! $draft) {
            return redirect()->to('/my-site');
        }

        $tpl = $this->db->table('templates')->where('id', $draft['template_id'])->get()->getRowArray();
        if (! $tpl || ! Manifest::exists((string) $tpl['slug'])) {
            // Legacy template — the old builder is the only editor.
            return redirect()->to('/create/' . $draft['code']);
        }

        $pricing = new PricingService();
        $tplType = ($tpl['template_type'] ?? '') === 'full-site' ? 'full' : 'landing';

        return $this->response->setBody(view('funnel/client_dashboard', [
            'draft'     => $draft,
            'tpl'       => $tpl,
            'biz'       => $draft['content']['brand']['name']
                ?? $draft['content']['branding']['business_name']
                ?? $draft['content']['meta']['business_name'] ?? 'Your Website',
            'plans'     => $pricing->plans(),
            'services'  => $pricing->services($tplType),
            'planLabel' => fn (string $s, string $c = 'monthly') => $pricing->planLabel($s, $c),
            'promoLabel' => PromoService::label($draft['promo'] ?? null),
            'csrfToken' => csrf_token(),
            'csrfHash'  => csrf_hash(),
        ]));
    }

    /** POST /my-site/logout. */
    public function logout()
    {
        \App\Filters\AccountAuth::bootSession();
        unset($_SESSION['client_draft_id']);
        return redirect()->to('/my-site');
    }

    // ---------------------------------------------------------- helpers --

    /** The session's draft, refreshed + still live — or null. */
    private function clientDraft(): ?array
    {
        \App\Filters\AccountAuth::bootSession();
        $id = (int) ($_SESSION['client_draft_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        $draft = $this->drafts->find($id);
        if (! $draft || ! $this->drafts->isLive($draft)) {
            return null;
        }
        $draft['content']  = json_decode($draft['content'] ?: '{}', true) ?: [];
        $draft['addons']   = json_decode($draft['addons'] ?? '[]', true) ?: [];
        $draft['services'] = json_decode($draft['services'] ?? '[]', true) ?: [];
        return $draft;
    }

    private function bad(string $msg, int $status = 400)
    {
        return $this->response->setStatusCode($status)
            ->setJSON(['success' => false, 'message' => $msg]);
    }
}
