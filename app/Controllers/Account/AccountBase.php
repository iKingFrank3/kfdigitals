<?php

namespace App\Controllers\Account;

use App\Controllers\BaseController;
use App\Filters\AccountAuth;
use App\Services\SiteFeatures;
use App\Templates\Manifest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Shared plumbing for every /account controller.
 *
 * Resolves the logged-in customer (fresh row, not the session copy),
 * their published/draft site (user_templates + template), the template
 * manifest when it's a new-engine site, and the plan-gated feature map
 * from SiteFeatures. Views render inside account/layout.
 */
abstract class AccountBase extends BaseController
{
    protected $db;

    /** Fresh users row for the logged-in customer. */
    protected array $user = [];

    /**
     * user_templates row joined with templates (adds template_slug,
     * template_name, template_type, industry_name). Null = no site yet.
     */
    protected ?array $site = null;

    /** Template manifest for new-engine sites, else null. */
    protected ?array $manifest = null;

    /** SiteFeatures::for() result — plan + manifest gated flags. */
    protected array $features = [];

    /** Decoded purchased_services list. */
    protected array $purchasedServices = [];

    /** Decoded opt_ins list. */
    protected array $optIns = [];

    /** All of this user's site rows (id, template name, slug, status)
     *  — drives the multi-site switcher. */
    protected array $sites = [];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        // Belt & braces: the 'account' filter normally boots the session,
        // but keep controllers usable if that changes.
        AccountAuth::bootSession();

        $this->db = \Config\Database::connect();
        $uid      = (int) ($_SESSION['user']['id'] ?? 0);
        $this->user = $this->db->table('users')->where('id', $uid)->get()->getRowArray() ?: [];

        $this->loadSite();
        $this->loadFeatures();
    }

    private function loadSite(): void
    {
        if (empty($this->user['id'])) {
            return;
        }
        $this->sites = $this->db->table('user_templates ut')
            ->select('ut.id, ut.slug, ut.status, t.name AS template_name')
            ->join('templates t', 't.id = ut.template_id')
            ->where('ut.user_id', (int) $this->user['id'])
            ->orderBy('ut.id', 'ASC')->get()->getResultArray();

        $q = $this->db->table('user_templates ut')
            ->select('ut.*, t.slug AS template_slug, t.name AS template_name, t.template_type, i.name AS industry_name')
            ->join('templates t', 't.id = ut.template_id')
            ->join('industries i', 'i.id = t.industry_id', 'left')
            ->where('ut.user_id', (int) $this->user['id']);
        // Multi-site: the sidebar switcher stores the active id in the
        // session; fall back to the primary (first) site.
        $active = (int) ($_SESSION['active_site_id'] ?? 0);
        if ($active > 0) {
            $q->where('ut.id', $active);
        }
        $row = $q->orderBy('ut.id', 'ASC')->get(1)->getRowArray();
        if (! $row && $active > 0) {
            unset($_SESSION['active_site_id']);
            $row = $this->db->table('user_templates ut')
                ->select('ut.*, t.slug AS template_slug, t.name AS template_name, t.template_type, i.name AS industry_name')
                ->join('templates t', 't.id = ut.template_id')
                ->join('industries i', 'i.id = t.industry_id', 'left')
                ->where('ut.user_id', (int) $this->user['id'])
                ->orderBy('ut.id', 'ASC')->get(1)->getRowArray();
        }

        if (! $row) {
            return;
        }
        $this->site = $row;

        $this->optIns            = json_decode($row['opt_ins'] ?? '[]', true) ?: [];
        $this->purchasedServices = json_decode($row['purchased_services'] ?? '[]', true) ?: [];

        $slug = (string) ($row['template_slug'] ?? '');
        if ($slug !== '' && Manifest::exists($slug)) {
            try {
                $this->manifest = Manifest::load($slug);
            } catch (\Throwable $e) {
                log_message('error', 'Account: manifest load failed for ' . $slug . ' :: ' . $e->getMessage());
            }
        }
    }

    private function loadFeatures(): void
    {
        // `plan` holds new slugs (starter/business/pro); fall back to the
        // legacy users.hosting_tier which needs planSlug() normalization.
        $plan = (string) ($this->site['plan'] ?? '');
        if ($plan === '' && ! empty($this->user['hosting_tier'])) {
            $plan = SiteFeatures::planSlug((string) $this->user['hosting_tier']);
        }
        $this->features = (new SiteFeatures($this->db))->for($plan, $this->manifest, $this->optIns);
    }

    /** Live URL for the site at its current plan/address, or ''. */
    protected function liveUrl(): string
    {
        if (! $this->site) {
            return '';
        }
        $plan = $this->features['plan'] ?? 'starter';
        $addr = (new SiteFeatures($this->db))->plan($plan)['address_type'] ?? 'path';
        $base = rtrim((string) env('app.baseURL'), '/');
        $host = parse_url($base, PHP_URL_HOST) ?: 'kfdigitals.com';
        $scheme = str_starts_with($base, 'https') ? 'https' : 'http';

        // Secondary sites answer at {slug}.kfdigitals.com or a custom
        // domain — /username always resolves the primary site.
        $primary = (int) ($this->sites[0]['id'] ?? 0) === (int) $this->site['id'];
        if (! $primary) {
            return ! empty($this->site['domain'])
                ? 'https://' . preg_replace('#^https?://#i', '', (string) $this->site['domain'])
                : "{$scheme}://" . $this->site['slug'] . '.' . $host;
        }

        return match ($addr) {
            'subdomain' => "{$scheme}://" . ($this->user['username'] ?? '') . '.' . $host,
            'domain'    => ! empty($this->site['domain'])
                ? 'https://' . preg_replace('#^https?://#i', '', (string) $this->site['domain'])
                : '',
            default     => $base . '/' . ($this->user['username'] ?? ''),
        };
    }

    /**
     * Render an account view inside the shared layout.
     *
     * @return string
     */
    protected function accountView(string $view, array $data = [], string $active = '', ?string $title = null): string
    {
        $data += [
            'user'     => $this->user,
            'site'     => $this->site,
            'sites'    => $this->sites,
            'manifest' => $this->manifest,
            'features' => $this->features,
        ];
        return view('account/layout', [
            'title'    => $title ?? 'My Account | KF Digitals',
            'active'   => $active,
            'user'     => $this->user,
            'site'     => $this->site,
            'sites'    => $this->sites,
            'manifest' => $this->manifest,
            'features' => $this->features,
            'liveUrl'  => $this->liveUrl(),
            'body'     => view('account/' . $view, $data),
        ]);
    }

    /**
     * Gate for feature-flagged tools. Returns null when the feature is on;
     * otherwise a 403 JSON for POSTs or the upsell page for GETs.
     */
    protected function requireFeature(string $feature)
    {
        if (! empty($this->features[$feature])) {
            return null;
        }
        $wantJson = $this->request->isAJAX() || $this->request->getMethod() === 'post';
        if ($wantJson) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => "Your plan doesn't include {$feature}",
            ]);
        }
        return $this->response->setStatusCode(403)->setBody(
            $this->accountView('upsell', ['feature' => $feature], 'plan', 'Upgrade required | KF Digitals')
        );
    }

    /** In-layout "build your site first" page for no-site accounts. */
    protected function noSiteView(string $active, ?string $title = null): string
    {
        return view('account/layout', [
            'title'    => $title ?? 'My Account | KF Digitals',
            'active'   => $active,
            'user'     => $this->user,
            'site'     => $this->site,
            'sites'    => $this->sites,
            'manifest' => $this->manifest,
            'features' => $this->features,
            'liveUrl'  => '',
            'body'     => view('account/no_site'),
        ]);
    }

    /**
     * Upload-rights consent evidence — call from every media-upload
     * endpoint. Records once per user; failures log but never block
     * a legitimate upload.
     */
    protected function recordUploadRights(): void
    {
        try {
            (new \App\Compliance\Services\ConsentRecorder())->recordUploadRights(
                ['user_id' => (int) $this->user['id'], 'email' => (string) ($this->user['email'] ?? '')],
                \App\Compliance\Services\Clickwrap::uploadRights(),
                ['ip' => (string) $this->request->getIPAddress(), 'user_agent' => (string) $this->request->getUserAgent()]
            );
        } catch (\Throwable $e) {
            log_message('error', 'upload-rights record failed :: ' . $e->getMessage());
        }
    }

    /** JSON shorthand. */
    protected function ok(array $data = [])
    {
        return $this->response->setJSON(['success' => true] + $data);
    }

    /** JSON error shorthand. */
    protected function bad(string $message, int $status = 400)
    {
        return $this->response->setStatusCode($status)->setJSON(['success' => false, 'message' => $message]);
    }
}
