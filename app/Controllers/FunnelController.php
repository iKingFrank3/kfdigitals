<?php

namespace App\Controllers;

use App\Models\DraftModel;
use App\Services\PricingService;

/**
 * Self-service sales funnel.
 *
 *  /templates            gallery of live previews
 *  /templates/{slug}     one template preview + "Start Customizing"
 *  POST /create          mints a draft → /create/{code}
 *  /create/{code}        the progressive builder (split-screen live preview)
 *  /create/{code}/step   autosave a builder step
 *  /create/{code}/save   email gate → lead + magic link + 30-day draft
 *  /create/{code}/resume/{token}
 *  /create/{code}/address  web-address tier + username/domain picker
 *  /create/{code}/preview-content  iframe render target
 *  /create/{code}/check/{username} availability probe
 *
 * Data capture contract (per the funnel plan): every step POSTs its fields
 * and they merge into the draft's content JSON; the email gate creates the
 * lead; funnel_events logs the journey for remarketing.
 */
class FunnelController extends BaseController
{
    private const TEMPLATES_DIR = ROOTPATH . 'app/Legacy/sales/templates/';

    private DraftModel $drafts;
    private $db;

    public function __construct()
    {
        $this->drafts = new DraftModel();
        $this->db     = \Config\Database::connect();
    }

    // ------------------------------------------------------------- views --

    /** / — SaaS marketing home: hero, template gallery, pricing explainer. */
    public function home()
    {
        $templates = $this->db->table('templates t')
            ->select('t.id, t.slug, t.name, t.template_type, i.name AS industry_name, i.slug AS industry_slug')
            ->join('industries i', 'i.id = t.industry_id')
            ->where('t.is_active', 1)
            ->orderBy('i.name, t.template_type')
            ->get()->getResultArray();

        return $this->view('funnel/home', [
            'templates' => $templates,
            'ranges'    => (new PricingService())->publicRanges(),
        ]);
    }

    /** /growth — research-backed growth program explainer. */
    public function growth()
    {
        return $this->view('funnel/growth');
    }

    /** /services — full service catalog, quote-based where applicable. */
    public function services()
    {
        return $this->view('funnel/services');
    }

    /** /website-builder — self-service funnel explainer. */
    public function websiteBuilder()
    {
        return $this->view('funnel/website_builder');
    }


    /** /templates — gallery built from the templates table. */
    public function gallery()
    {
        $templates = $this->db->table('templates t')
            ->select('t.id, t.slug, t.name, t.template_type, t.description, i.name AS industry_name, i.slug AS industry_slug, tp.price_cents')
            ->join('industries i', 'i.id = t.industry_id')
            ->join('template_prices tp', 'tp.template_id = t.id AND tp.is_active = 1', 'left', false)
            ->where('t.is_active', 1)
            ->orderBy('i.name, t.template_type')
            ->get()->getResultArray();

        return $this->view('funnel/gallery', [
            'templates' => $templates,
            'ranges'    => (new PricingService())->publicRanges(),
        ]);
    }

    /** /templates/{slug} — live preview + Start Customizing CTA. */
    public function template(string $slug)
    {
        $tpl = $this->findTemplate($slug);
        if (! $tpl) {
            return redirect()->to('/templates');
        }
        $this->event(null, 'template_preview_opened', null, ['template' => $tpl['slug']]);
        return $this->view('funnel/template', [
            'tpl'    => $tpl,
            'price'  => PricingService::dollars((new PricingService())->templatePrice($tpl['slug'])),
            'ranges' => (new PricingService())->publicRanges(),
        ]);
    }

    /** POST /create — mint draft, log event, redirect to builder. */
    public function start()
    {
        if (! $this->throttle('draft-create', 10)) {
            return $this->response->setStatusCode(429)->setBody('Too many requests — please try again in a minute.');
        }
        $slug = preg_replace('/[^a-z0-9-]/', '', (string) $this->request->getPost('template'));
        $tpl  = $this->findTemplate($slug);
        if (! $tpl) {
            return redirect()->to('/templates');
        }

        $utm = array_filter([
            'utm_source'   => $this->request->getPost('utm_source'),
            'utm_medium'   => $this->request->getPost('utm_medium'),
            'utm_campaign' => $this->request->getPost('utm_campaign'),
        ]);

        $preset = \App\Templates\Manifest::exists((string) $tpl['slug'])
            ? \App\Templates\Manifest::preset((string) $tpl['slug'])
            : [];

        $draft = $this->drafts->createDraft((int) $tpl['id'], $utm, $preset);
        $this->event($draft['id'], 'draft_created', 1);

        return redirect()->to('/create/' . $draft['code']);
    }

    /** /create/{code} — the builder shell.
     *  Variant B (express, 3 stages) sits behind ?v=express or the
     *  FEATURE_EXPRESS env flag; legacy 7-step remains variant A. */
    public function build(string $code)
    {
        $draft = $this->findDraft($code);
        if (! $draft) {
            return $this->expired();
        }
        if ($this->request->getGet('src') === 'nudge') {
            $this->event($draft['id'], 'nudge_clicked', null, [], $draft['lead_id']);
        }

        $pricing = new PricingService();
        $tpl     = $this->db->table('templates t')
            ->select('t.*, i.name AS industry_name')
            ->join('industries i', 'i.id = t.industry_id')
            ->where('t.id', $draft['template_id'])->get()->getRowArray();

        // New template engine: schema-driven guided builder.
        if ($tpl && \App\Templates\Manifest::exists((string) $tpl['slug'])) {
            $manifest = \App\Templates\Manifest::load((string) $tpl['slug']);
            // Legacy drafts carried the fictional preset in content — strip
            // it before the form/JS content var so it can't render or be
            // silently re-saved as the buyer's own data.
            $draft['content'] = \App\Templates\Schema::stripDemo(
                $draft['content'], \App\Templates\Manifest::preset((string) $tpl['slug'])
            );
            return $this->view('funnel/create', [
                'draft'    => $draft,
                'tpl'      => $tpl,
                'manifest' => $manifest,
                'steps'    => \App\Templates\BuilderSteps::for($manifest),
                'plans'    => $pricing->plans(),
                'services' => $pricing->services($tpl['template_type'] === 'full-site' ? 'full' : 'landing'),
                'baseUrl'  => rtrim(env('app.baseURL'), '/'),
            ]);
        }

        // Variant assignment: explicit ?v= wins and is remembered on a cookie;
        // otherwise the FEATURE_EXPRESS flag, otherwise legacy (variant A).
        $v       = (string) $this->request->getGet('v');
        $variant = $v === 'express' || $v === 'legacy' ? $v
            : ($this->request->getCookie('kf_variant') ?: (env('FEATURE_EXPRESS') ? 'express' : 'legacy'));
        if ($v === 'express' || $v === 'legacy') {
            $this->response->setCookie('kf_variant', $variant, 90 * DAY);
        }

        return $this->view($variant === 'express' ? 'funnel/express' : 'funnel/build', [
            'draft'    => $draft,
            'tpl'      => $tpl,
            'plans'    => $pricing->hostingPlans(),
            'addons'   => $pricing->addons(),
            'baseUrl'  => rtrim(env('app.baseURL'), '/'),
            'caps'     => \Config\TemplateCapabilities::for((string) $tpl['slug'], (string) $tpl['template_type']),
        ]);
    }

    /** /templates/{slug}/frame — raw template render for the preview iframe. */
    public function templateFrame(string $slug)
    {
        $tpl = $this->findTemplate($slug);
        if (! $tpl) {
            return $this->response->setStatusCode(404)->setBody('<h1>Template missing</h1>');
        }
        if (\App\Templates\Manifest::exists((string) $tpl['slug'])) {
            return $this->renderEngine(
                (string) $tpl['slug'],
                \App\Templates\Manifest::preset((string) $tpl['slug']),
                (string) $this->request->getGet('page'),
                true // demo frame — fictional preset content is the point here
            );
        }
        return $this->renderTemplate($tpl['slug'], $tpl['template_type'], []);
    }

    // ------------------------------------------------------- step saves ----

    /** POST /create/{code}/step — merge step fields into content JSON. */
    public function saveStep(string $code)
    {
        $draft = $this->findDraft($code);
        if (! $draft) {
            return $this->fail('Draft expired', 410);
        }

        $step = (int) $this->request->getPost('step');

        // Engine drafts POST the whole content v2 document; replace rather
        // than merge so repeater deletes actually delete.
        if ($this->isEngineDraft($draft)) {
            $raw  = (string) $this->request->getPost('content');
            $doc  = json_decode($raw, true);
            if (! is_array($doc)) {
                return $this->fail('Invalid content', 422);
            }
            [$clean] = \App\Templates\Schema::sanitize($doc);
            $this->drafts->update((int) $draft['id'], [
                'content' => json_encode($clean),
                'step'    => max($step, (int) $draft['step']),
            ]);
            $this->event($draft['id'], 'step_' . $step . '_saved', $step);
            return $this->response->setJSON(['success' => true]);
        }

        $patch = $this->stepToContent($step, $this->request->getPost());
        $this->drafts->applyStep((int) $draft['id'], $patch, $step);
        $this->event($draft['id'], 'step_' . $step . '_saved', $step);

        return $this->response->setJSON(['success' => true]);
    }

    /**
     * POST /create/{code}/save — the email gate.
     * Creates/updates the lead, stamps funnel_stage, emails a magic link.
     */
    public function saveEmail(string $code)
    {
        if (! $this->throttle('email-gate-' . $code, 5)) {
            return $this->fail('Too many attempts — wait a minute', 429);
        }
        $draft = $this->findDraft($code);
        if (! $draft) {
            return $this->fail('Draft expired', 410);
        }

        $email   = strtolower(trim((string) $this->request->getPost('email')));
        $consent = (bool) $this->request->getPost('consent');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->fail('A valid email is required', 422);
        }

        // Clickwrap: self-serve savers must affirmatively accept Terms +
        // Privacy. Staff-driven drafts are exempt HERE because the VA —
        // not the customer — operates the builder; the customer's own
        // acceptance is captured at checkout, which only they complete.
        $staffSession = ! empty($_SESSION['staff_role']) && ! empty($_SESSION['user']['id']);
        $staffMinted  = ! empty($draft['created_by_staff_id']);
        $staffDriven  = $staffMinted && $staffSession;
        $termsAccept  = (bool) $this->request->getPost('terms_accept');
        if (! $staffDriven && ! $termsAccept) {
            return $this->fail('Please agree to the Terms of Service to save your site.', 422);
        }

        $leadId = $this->upsertLead($draft, $email, $consent);
        $token  = $this->drafts->saveWithEmail((int) $draft['id'], $email, $leadId);
        $this->event($draft['id'], 'email_captured', 4, ['consent' => $consent], $leadId);
        $this->setStage($leadId, 'saved');

        // Evidence: record acceptances + optional marketing-consent event.
        if ($termsAccept && ! $staffDriven) {
            try {
                $legal = new \App\Compliance\Services\LegalDocuments();
                (new \App\Compliance\Services\ConsentRecorder())->recordAcceptances(
                    $legal->requiredCurrentVersions('save'),
                    ['lead_email' => $email, 'draft_id' => (int) $draft['id']],
                    ['ip' => (string) $this->request->getIPAddress(), 'user_agent' => (string) $this->request->getUserAgent(), 'method' => 'checkbox'],
                    \App\Compliance\Services\Clickwrap::text('save'),
                    'save'
                );
            } catch (\Throwable $e) {
                log_message('error', 'clickwrap record failed :: ' . $e->getMessage());
            }
        }
        if ($consent) {
            try {
                (new \App\Compliance\Services\ConsentRecorder())->event(
                    'marketing_email', true, ['email' => $email],
                    'builder_save', 'Send me occasional tips & offers (optional)',
                    ['ip' => (string) $this->request->getIPAddress(), 'user_agent' => (string) $this->request->getUserAgent()]
                );
            } catch (\Throwable) {
            }
        }

        // Staff-minted draft saved inside a staff session: the VA entering
        // the prospect's email completes the lead — it must NOT fire the
        // "your draft is saved, click to edit" email out of sequence.
        // (Lead + resume token still persist above; the prospect gets
        // edit access deliberately via the Access button.)
        if (! $staffDriven) {
            $this->sendMagicLink($email, $code, $token, $draft);
        }

        return $this->response->setJSON(['success' => true]);
    }

    /** POST /create/{code}/address — web-address tier + chosen handle/domain. */
    public function saveAddress(string $code)
    {
        $draft = $this->findDraft($code);
        if (! $draft) {
            return $this->fail('Draft expired', 410);
        }

        // Engine drafts: plan + billing cycle + one-time services.
        if ($this->isEngineDraft($draft)) {
            return $this->saveEngineSelection($draft);
        }

        $tier    = (string) $this->request->getPost('tier');
        $address = strtolower(trim((string) $this->request->getPost('address')));
        $addons  = (array) $this->request->getPost('addons');

        // T2.2: no new kfdigitals.com customer addresses — publishing
        // requires a real domain (premium = own domain tier).
        if ($tier !== 'premium') {
            return $this->fail('Publishing requires your own domain — choose the domain plan and enter yourbusiness.com', 422);
        }
        if (! preg_match('/^[a-z0-9][a-z0-9.-]*\.[a-z]{2,}$/', $address)) {
            return $this->fail('Enter a valid domain (e.g. yourbusiness.com)', 422);
        }
        $domainSource = (string) $this->request->getPost('domain_source');
        $this->createDomainRequest($address, $domainSource === 'assist' ? 'assist' : 'connect', $draft);
        $this->drafts->update($draft['id'], ['address_kind' => 'domain']);

        $valid = array_intersect($addons, array_keys((new PricingService())->addons()));
        $this->drafts->update($draft['id'], [
            'hosting_tier' => $tier,
            'web_address'  => $address,
            'addons'       => json_encode(array_values($valid)),
            'status'       => 'checkout',
        ]);
        $this->event($draft['id'], 'address_chosen', 7, ['tier' => $tier, 'address' => $address, 'addons' => $valid]);
        if ($draft['lead_id']) {
            $this->setStage((int) $draft['lead_id'], 'checkout');
        }

        return $this->response->setJSON(['success' => true, 'checkout' => '/checkout/' . $code]);
    }

    /**
     * POST /create/{code}/quote — live itemized quote for step 7.
     * Wraps PricingService::buildOrder with the draft's template, the
     * posted tier and add-ons so the buyer sees Due today / Then monthly
     * BEFORE leaving the builder.
     */
    public function quote(string $code)
    {
        $draft = $this->findDraft($code);
        if (! $draft) {
            return $this->fail('Draft expired', 410);
        }

        $engine = $this->isEngineDraft($draft);
        $tpl    = $this->db->table('templates')->where('id', $draft['template_id'])->get()->getRowArray();
        $tplType = (($tpl['template_type'] ?? '') === 'full-site') ? 'full' : 'landing';

        if ($engine) {
            $plan    = strtolower((string) $this->request->getPost('plan')) ?: 'starter';
            $cycle   = (string) $this->request->getPost('billing_cycle');
            $cycle   = $cycle === 'yearly' ? 'yearly' : 'monthly';
            $svcs    = (array) $this->request->getPost('services');
        } else {
            $plan    = (string) $this->request->getPost('tier');
            if (! in_array($plan, ['free', 'pro', 'premium'], true)) {
                $plan = $draft['hosting_tier'] ?? 'free';
            }
            $cycle   = 'monthly';
            $svcs    = (array) $this->request->getPost('addons');
        }

        try {
            $order = \App\Services\PromoService::apply(
                (new PricingService())->buildOrder(
                    (int) $draft['template_id'], $plan, $cycle, $svcs, $tplType
                ),
                $draft['promo'] ?? null
            );
        } catch (\InvalidArgumentException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        $fmt = static fn (array $items) => array_map(
            static fn ($i) => ['label' => $i['label'], 'price' => PricingService::dollars((int) $i['cents'])],
            $items
        );

        return $this->response->setJSON([
            'success'       => true,
            'one_time'      => $fmt($order['one_time']),
            'recurring'     => $fmt($order['recurring']),
            'due_today'     => PricingService::dollars($order['one_time_cents'] + $order['recurring_cents']),
            'then_monthly'  => PricingService::dollars($order['recurring_cents']),
            'then_interval' => $order['interval'],
            'first_year'    => PricingService::dollars(
                $order['one_time_cents'] + $order['recurring_cents'] * ($order['interval'] === 'year' ? 1 : 12)
            ),
        ]);
    }

    // --------------------------------------------------------- resume -----

    /** GET /create/{code}/resume/{token} — magic link. */
    public function resume(string $code, string $token)
    {
        $draft = $this->drafts->findByCode($code);
        if (! $draft || ! $this->drafts->verifyToken($draft, $token) || ! $this->drafts->isLive($draft)) {
            return $this->expired();
        }
        $this->event($draft['id'], 'draft_resumed', null, [], $draft['lead_id']);
        if ($this->request->getGet('src') === 'nudge') {
            $this->event($draft['id'], 'nudge_clicked', null, [], $draft['lead_id']);
        }
        // Token verified: drop them back into the builder at their last step.
        return redirect()->to('/create/' . $code);
    }

    /** GET /create/{code}/check/{username} — availability probe. */
    public function checkUsername(string $code, string $username)
    {
        if (! $this->drafts->findByCode($code)) {
            return $this->fail('Draft expired', 410);
        }
        $available = $this->usernameAvailable($username);
        return $this->response->setJSON(['available' => $available]);
    }

    // ---------------------------------------------------------- preview ----

    /** GET /create/{code}/preview — standalone preview page. */
    public function preview(string $code)
    {
        return $this->previewFrame($code);
    }

    /**
     * GET /create/{code}/preview-content — iframe render target.
     * Draft content only resolves by unguessable code (no prospect_id IDOR).
     */
    public function previewFrame(string $code)
    {
        $draft = $this->drafts->findByCode($code);
        if (! $draft || ! $this->drafts->isLive($draft)) {
            return $this->response->setStatusCode(404)->setBody('<h1>Preview expired</h1>');
        }

        $tpl = $this->db->table('templates')->where('id', $draft['template_id'])->get()->getRowArray();
        if (! $tpl) {
            return $this->response->setStatusCode(404)->setBody('<h1>Template missing</h1>');
        }
        if (\App\Templates\Manifest::exists((string) $tpl['slug'])) {
            // Builder iframe (?builder=1) shows the preset as ghost defaults
            // under the customer's real content; share previews render real
            // content only. ?sample=1 (checkout) does the same merge plus a
            // "sample content" ribbon — never on share links or live sites.
            $content = $draft['content'];
            $builder = $this->request->getGet('builder') === '1';
            $sample  = $this->request->getGet('sample') === '1';
            if ($builder || $sample) {
                $content = \App\Templates\Schema::ghostMerge(
                    \App\Templates\Manifest::preset((string) $tpl['slug']),
                    $content
                );
            }
            return $this->renderEngine(
                (string) $tpl['slug'],
                $content,
                (string) $this->request->getGet('page'),
                $builder || $sample, // ghost → keep preset values
                true,  // bearer-code preview: keep it out of indexes + referrers
                $sample
            );
        }
        return $this->renderTemplate($tpl['slug'], $tpl['template_type'], $draft['content'], (array) ($draft['addons'] ?? []));
    }

    /**
     * POST /create/{code}/render — body-only re-render for the builder's
     * in-place preview swap. Client posts the whole content doc; we
     * sanitize + renderInner and hand back the HTML.
     */
    public function renderInner(string $code)
    {
        $draft = $this->findDraft($code);
        if (! $draft) {
            return $this->fail('Draft expired', 410);
        }
        $tpl = $this->db->table('templates')->where('id', $draft['template_id'])->get()->getRowArray();
        if (! $tpl || ! \App\Templates\Manifest::exists((string) $tpl['slug'])) {
            return $this->fail('Not a new-engine draft', 422);
        }
        $doc = json_decode((string) $this->request->getPost('content'), true);
        if (! is_array($doc)) {
            return $this->fail('Invalid content', 422);
        }
        [$clean] = \App\Templates\Schema::sanitize($doc);
        // Builder in-place render — ghost-merge the preset under the posted
        // doc so untouched fields still show the template's demo content.
        $clean = \App\Templates\Schema::ghostMerge(
            \App\Templates\Manifest::preset((string) $tpl['slug']), $clean);
        $page = (string) $this->request->getPost('page');

        try {
            $manifest = \App\Templates\Manifest::load((string) $tpl['slug']);
            $features = (new \App\Services\SiteFeatures($this->db))
                ->for('pro', $manifest, ['blog', 'shop']);
            $parts = (new \App\Services\TemplateRenderer())
                ->renderParts((string) $tpl['slug'], $clean, $page, ['features' => $features, 'demo' => true]);
        } catch (\Throwable $e) {
            log_message('error', 'Engine renderInner failed :: ' . $e->getMessage());
            return $this->fail('Render failed', 500);
        }
        return $this->response->setJSON([
            'success' => true,
            'html'    => $parts['main'],
            'nav'     => $parts['nav'],
            'footer'  => $parts['footer'],
            'style'   => $parts['style'],
        ]);
    }

    /**
     * Engine preview render.
     *   $demo=true  → /templates/{slug}/frame showcase (preset content +
     *                 'Example:' fillers, indexable marketing surface)
     *   $demo=false → real draft: preset-identical values are stripped so
     *                 untouched fields never display fictional data
     *   $noindex    → bearer-code draft preview: robots + referrer headers
     *   $sample     → injects the "sample content" ribbon (checkout only)
     */
    private function renderEngine(string $slug, array $content, string $page = '', bool $demo = false, bool $noindex = false, bool $sample = false)
    {
        if (! $demo) {
            $content = \App\Templates\Schema::stripDemo($content, \App\Templates\Manifest::preset($slug));
        }
        try {
            $manifest = \App\Templates\Manifest::load($slug);
            $features = (new \App\Services\SiteFeatures($this->db))
                ->for('pro', $manifest, ['blog', 'shop']);
            $body = (new \App\Services\TemplateRenderer())->render($slug, $content, 'preview', $page, [
                'features' => $features,
                'demo'     => $demo,
                'noindex'  => $noindex,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Engine preview failed :: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setBody('<h1>Preview error</h1>');
        }
        if ($sample) {
            $body = str_replace('</body>',
                '<div style="position:fixed;top:0;left:0;right:0;z-index:99999;'
                . 'background:#1e293b;color:#fbbf24;font:600 12px/1.4 system-ui,sans-serif;'
                . 'padding:8px 16px;text-align:center;box-shadow:0 1px 8px rgba(0,0,0,.4);">'
                . 'Sample content &mdash; replaced by yours</div></body>',
                $body);
        }
        $resp = $this->response->setHeader('Cache-Control', 'no-cache');
        if ($noindex) {
            $resp = $resp
                ->setHeader('X-Robots-Tag', 'noindex, nofollow')
                ->setHeader('Referrer-Policy', 'no-referrer');
        }
        return $resp->setBody($body);
    }

    /** Whether a draft's template is a new-engine (manifest) template. */
    private function isEngineDraft(array $draft): bool
    {
        static $map = [];
        $id = (int) $draft['template_id'];
        if (! array_key_exists($id, $map)) {
            $t = $this->db->table('templates')->select('slug')->where('id', $id)->get()->getRowArray();
            $map[$id] = $t && \App\Templates\Manifest::exists((string) $t['slug']);
        }
        return $map[$id];
    }

    /** Engine save: plan + billing cycle + address + services → checkout. */
    private function saveEngineSelection(array $draft)
    {
        $plan     = strtolower((string) $this->request->getPost('plan')) ?: 'starter';
        $cycle    = (string) $this->request->getPost('billing_cycle');
        $cycle    = $cycle === 'yearly' ? 'yearly' : 'monthly';
        $svcsIn   = (array) $this->request->getPost('services');
        $addrMode = (string) $this->request->getPost('address_mode');
        $persist  = (bool) $this->request->getPost('persist');
        $address  = strtolower(trim((string) $this->request->getPost('address')));

        $pricing = new PricingService();
        $planRow = $pricing->plan($plan);
        if (! $planRow || ! in_array($plan, ['starter', 'business', 'pro'], true)) {
            return $this->fail('Choose a plan', 422);
        }

        // Address rules follow the plan's address type — except Business,
        // which also accepts a buyer-owned domain (address_mode=domain).
        $addressType  = (string) ($planRow['address_type'] ?? 'path');
        $domainSource = (string) $this->request->getPost('domain_source'); // 'mine' | 'assist'
        // T2.2: no new kfdigitals.com customer addresses — every plan
        // publishes on a real domain. 'assist' = customer wants us to
        // help register the entered domain (staff fulfillment task).
        $isDomain = $addressType === 'domain'
            || in_array($addrMode, ['domain', 'assist'], true)
            || $domainSource !== '';
        $address = strtolower(preg_replace(
            $isDomain ? '/[^a-z0-9.\-]/' : '/[^a-z0-9\-]/', '', $address
        ));

        if ($isDomain) {
            if ($address !== '' && ! preg_match('/^[a-z0-9][a-z0-9.\-]*\.[a-z]{2,}$/', $address)) {
                return $this->fail('Enter a valid domain (e.g. yourbusiness.com)', 422);
            }
            if ($address === '' && ! $persist && $addressType !== 'domain') {
                return $this->fail('Enter a domain (e.g. yourbusiness.com)', 422);
            }
            if ($address !== '' && ! $persist) {
                $this->createDomainRequest($address, $domainSource === 'assist' ? 'assist' : 'connect', $draft);
            }
        } else {
            if (! $persist) {
                return $this->fail('Publishing requires your own domain — enter yourbusiness.com, or choose a plan where we register it for you', 422);
            }
        }

        $tpl    = $this->db->table('templates')->where('id', $draft['template_id'])->get()->getRowArray();
        $tplType = (($tpl['template_type'] ?? '') === 'full-site') ? 'full' : 'landing';
        $valid  = array_intersect($svcsIn, array_column($pricing->services($tplType), 'slug'));

        $this->drafts->setSelection((int) $draft['id'], $plan, $cycle, $valid);
        $legacyTier = ['starter' => 'free', 'business' => 'pro', 'pro' => 'premium'][$plan] ?? 'free';
        $this->drafts->update((int) $draft['id'], ['address_kind' => $isDomain ? 'domain' : 'path']);

        // Soft-save (persist=1): restore-on-refresh only — no checkout state.
        if ($persist) {
            $this->drafts->update((int) $draft['id'], [
                'hosting_tier' => $legacyTier,
                'web_address'  => $address !== '' ? $address : ($draft['web_address'] ?? ''),
            ]);
            return $this->response->setJSON(['success' => true]);
        }

        $this->drafts->update((int) $draft['id'], [
            'hosting_tier' => $legacyTier,
            'web_address'  => $address,
            'status'       => 'checkout',
        ]);
        $this->event($draft['id'], 'address_chosen', 7, [
            'plan' => $plan, 'cycle' => $cycle, 'address' => $address, 'services' => $valid,
        ]);
        if ($draft['lead_id']) {
            $this->setStage((int) $draft['lead_id'], 'checkout');
        }

        return $this->response->setJSON(['success' => true, 'checkout' => '/checkout/' . $draft['code']]);
    }

    /**
     * POST /create/{code}/upload — builder image uploads.
     * JPEG/PNG/WebP/GIF ≤ 5MB → resized WebP under uploads/drafts/{code}/.
     */
    public function upload(string $code)
    {
        if (! $this->throttle('upload-' . $code, 15)) {
            return $this->fail('Too many uploads — wait a minute', 429);
        }
        $draft = $this->findDraft($code);
        if (! $draft) {
            return $this->fail('Draft expired', 410);
        }

        try {
            $url = (new \App\Services\UploadService())
                ->storeDraftImage($this->request->getFile('image'), $code);
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        // Upload-rights representation — evidence the first time this
        // subject uploads. Pre-email drafts can't be bound yet; the
        // save-step clickwrap covers them contractually until then.
        if (! empty($draft['email'])) {
            try {
                (new \App\Compliance\Services\ConsentRecorder())->recordUploadRights(
                    ['email' => (string) $draft['email']],
                    \App\Compliance\Services\Clickwrap::uploadRights(),
                    ['ip' => (string) $this->request->getIPAddress(), 'user_agent' => (string) $this->request->getUserAgent()]
                );
            } catch (\Throwable $e) {
                log_message('error', 'upload-rights record failed :: ' . $e->getMessage());
            }
        }

        return $this->response->setJSON(['success' => true, 'url' => $url]);
    }

    /**
     * Shared template render: raw defaults (empty $draftContent) or the
     * normalized draft content. All features on for previews.
     */
    private function renderTemplate(string $slug, string $type, array $draftContent, ?array $draftAddons = null)
    {
        // DB slugs like 'hvac-full' share one template dir with the type
        // suffix stripped — resolve the on-disk directory first.
        $dir = $slug;
        if (! is_dir(self::TEMPLATES_DIR . $dir) && str_ends_with($slug, '-full')) {
            $dir = substr($slug, 0, -5);
        }

        $file = self::TEMPLATES_DIR . "{$dir}/{$type}.php";
        if (! is_file($file)) {
            $file = self::TEMPLATES_DIR . "{$dir}/landing-page.php";
        }
        if (! is_file($file)) {
            return $this->response->setStatusCode(404)->setBody('<h1>Template missing</h1>');
        }

        require_once ROOTPATH . 'app/Legacy/sales/assets/php/normalize_content.php';
        $page = normalize_template_content($draftContent);
        if ($draftContent !== []) {
            $page = cleanup_merged_content($page);
        }
        $page['user'] = ['id' => 0, 'username' => '', 'first_name' => '', 'last_name' => ''];
        $page['is_prospect'] = false;
        $page['_preview'] = true;

        // Legacy drafts saved hero.tagline = the user's tagline, which templates
        // render as a kicker line. Move it onto the subheadline — the line
        // templates actually display — and clear the stray kicker.
        $heroTag  = $page['hero']['tagline'] ?? null;
        $brandTag = $page['branding']['tagline'] ?? '';
        if (is_string($heroTag) && $heroTag !== '' && $heroTag === $brandTag
            && empty($page['hero']['subheadline'] ?? '')) {
            $page['hero']['subheadline'] = $heroTag;
            $page['hero']['tagline'] = '';
        }

        $content = $page;

        if ($draftAddons !== null) {
            // Builder preview — flags follow the draft's actual addon picks.
            $chatbot_active   = in_array('chatbot', $draftAddons, true);
            $ecommerce_active = in_array('ecommerce', $draftAddons, true);
            $blog_active      = in_array('blog', $draftAddons, true);
            $booking_active   = in_array('admin-booking', $draftAddons, true);
        } else {
            // Gallery preview (/templates/{slug}/frame) — no draft. Full-site
            // templates showcase every feature; landings hide shop/blog nav
            // (chatbot stays — floating widget, booking stays — inline modals).
            $full = ($type === 'full-site');
            $chatbot_active   = true;
            $ecommerce_active = $full;
            $blog_active      = $full;
            $booking_active   = true;
        }
        $booking_settings = [];

        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            log_message('error', 'Preview render failed :: ' . $e->getMessage());
            ob_clean();
            return $this->response->setStatusCode(500)->setBody('<h1>Preview error</h1>');
        }

        $body = ob_get_clean();

        // Preview renders have user_id 0, so the real blog/shop APIs return
        // nothing — inject mock content so the sections actually render.
        if ($blog_active || $ecommerce_active) {
            $body = $this->injectPreviewMocks($body, $dir, $blog_active, $ecommerce_active);
        }

        return $this->response->setHeader('Cache-Control', 'no-cache')->setBody($body);
    }

    /**
     * Insert mock posts/products right before the blog/shop JS loads, so
     * preview mounts render demo content (mirrors legacy pages/preview.php).
     */
    private function injectPreviewMocks(string $body, string $industry, bool $blog, bool $shop): string
    {
        require_once ROOTPATH . 'app/Legacy/sales/assets/php/preview_mock_data.php';

        if ($blog) {
            // Prefix titles so preview readers know the posts are examples,
            // not content they or we wrote.
            $posts = array_map(static function ($p) {
                $p['title'] = 'Example: ' . ($p['title'] ?? 'Post');
                return $p;
            }, preview_mock_blog_posts($industry));
            $mock = '<script>(function(){var bp=' . json_encode($posts)
                . ';if(window.BLOG_DATA){window.BLOG_DATA.mock_posts=bp;window.BLOG_DATA.mock_categories=[];}})();</script>';
            $body = preg_replace_callback(
                '/<script src="[^"]*assets-sales\/js\/template-blog\.js"><\/script>/',
                static fn ($m) => $mock . "\n    " . $m[0],
                $body, 1
            );
        }
        if ($shop) {
            $prods = array_map(static function ($p) {
                $p['name'] = 'Example: ' . ($p['name'] ?? 'Product');
                return $p;
            }, preview_mock_shop_products($industry));
            $mock = '<script>(function(){var sp=' . json_encode($prods)
                . ';if(window.SHOP_DATA){window.SHOP_DATA.mock_products=sp;}})();</script>';
            $body = preg_replace_callback(
                '/<script src="[^"]*assets-sales\/js\/template-shop\.js"><\/script>/',
                static fn ($m) => $mock . "\n    " . $m[0],
                $body, 1
            );
        }
        return $body;
    }

    // ----------------------------------------------------------- helpers ---

    /**
     * Map a builder step's POST fields onto the template content schema.
     * Keys match what the templates consume: branding, meta, contact, hero,
     * services.items, testimonials.items, why_choose_us.items, about.
     */
    private function stepToContent(int $step, $post): array
    {
        $t = fn($k) => is_scalar($post[$k] ?? null) ? trim((string) $post[$k]) : '';
        switch ($step) {
            case 1: // business identity
                $industry = $t('industry');
                return [
                    'branding' => ['business_name' => $t('business_name')],
                    'meta'     => ['business_name' => $t('business_name'), 'industry' => $industry],
                    'about'    => ['name' => $t('business_name')],
                ];
            case 2: // branding
                // The "tagline" field maps to hero.subheadline — the descriptive
                // line under the headline that templates actually display.
                $hero = [];
                if ($t('tagline') !== '') {
                    $hero['subheadline'] = $t('tagline');
                }
                if ($t('headline') !== '') $hero['headline'] = $t('headline');
                // Optional kicker (small label above the headline) — only posted
                // for templates that render one. '' hides the designed label.
                if (isset($post['hero_kicker'])) {
                    $hero['tagline'] = $t('hero_kicker');
                }
                return [
                    'branding' => [
                        'tagline' => $t('tagline'),
                        'primary_color' => $t('primary_color') ?: null,
                        'logo_url' => $t('logo_url') ?: null,
                    ],
                    'hero' => $hero,
                ];
            case 3: // services — items[] with title+description
                $titles = (array) ($post['svc_title'] ?? []);
                $descs  = (array) ($post['svc_desc'] ?? []);
                $items  = [];
                foreach ($titles as $i => $title) {
                    $title = trim((string) $title);
                    if ($title === '') continue;
                    $items[] = ['title' => $title, 'description' => trim((string) ($descs[$i] ?? '')), 'icon' => 'fas fa-check-circle', 'features' => []];
                }
                return ['services' => ['items' => $items]];
            case 5: // contact details
                $line2 = trim(implode(', ', array_filter([$t('city'), trim($t('state') . ' ' . $t('zip'))])));
                return [
                    'contact' => [
                        'email' => $t('email'), 'phone' => $t('phone'),
                        'address' => ['line1' => $t('address'), 'line2' => $line2],
                        // Discrete keys so the builder can repopulate the
                        // city/state/zip inputs on revisit.
                        'city' => $t('city'), 'state' => $t('state'), 'zip' => $t('zip'),
                        'hours' => $t('hours'),
                    ],
                    'branding' => ['owner_name' => $t('owner_name')],
                ];
            case 6: // testimonials + why choose us (optional)
                $names = (array) ($post['t_name'] ?? []);
                $texts = (array) ($post['t_text'] ?? []);
                $testis = [];
                foreach ($names as $i => $name) {
                    if (trim((string) $name) === '' && trim((string) ($texts[$i] ?? '')) === '') continue;
                    $testis[] = ['name' => trim((string) $name), 'text' => trim((string) ($texts[$i] ?? '')), 'rating' => 5];
                }
                $whyTitles = array_filter(array_map('trim', (array) ($post['why_item'] ?? [])));
                $why = [];
                foreach (array_slice($whyTitles, 0, 6) as $w) {
                    $why[] = ['icon' => 'fas fa-star', 'number' => '', 'label' => $w];
                }
                return [
                    'testimonials'  => ['items' => $testis],
                    'why_choose_us' => ['items' => $why],
                ];
            default:
                return [];
        }
    }

    /** Create-or-update the funnel lead; returns leads.id. */
    private function upsertLead(array $draft, string $email, bool $consent): int
    {
        $biz = $draft['content']['brand']['name']
            ?? $draft['content']['branding']['business_name']
            ?? $draft['content']['meta']['business_name'] ?? '';
        $utm = $draft['utm'] ?? [];

        $existing = $this->db->table('leads')->where('email', $email)->get()->getRowArray();
        $row = [
            'business_name'     => $biz ?: 'Unknown',
            'email'             => $email,
            'phone'             => $draft['content']['brand']['phone'] ?? $draft['content']['contact']['phone'] ?? null,
            'source'            => 'self_serve',
            'funnel_stage'      => 'saved',
            'utm_source'        => $utm['utm_source'] ?? null,
            'utm_medium'        => $utm['utm_medium'] ?? null,
            'utm_campaign'      => $utm['utm_campaign'] ?? null,
            'marketing_consent' => $consent ? 1 : 0,
            'last_seen_at'      => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            // Never downgrade consent, stage, name or provenance on re-capture:
            // 'Unknown' must not clobber a real business_name (this wiped a
            // staff-created lead when the draft doc saved empty), 'self_serve'
            // must not relabel a staff/VA-attributed lead, and an unchecked
            // box must not erase a prior opt-in.
            unset($row['funnel_stage'], $row['source']);
            if ($biz === '') {
                unset($row['business_name']);
            }
            if (! $consent) {
                unset($row['marketing_consent']);
            }
            $this->db->table('leads')->where('id', $existing['id'])->update($row);
            return (int) $existing['id'];
        }

        $this->db->table('leads')->insert(array_merge($row, ['lead_status' => 'new']));
        return (int) $this->db->insertID();
    }

    /** Stamp funnel_stage on a lead (only forward — never overwrite 'won'). */
    private function setStage(int $leadId, string $stage): void
    {
        $this->db->table('leads')
            ->where('id', $leadId)
            ->whereNotIn('funnel_stage', ['won'])
            ->update(['funnel_stage' => $stage]);
    }

    private function usernameAvailable(string $username): bool
    {
        static $reserved = [
            'login','logout','help','privacy','terms','cookies','create','checkout','templates',
            'api','admin','user','va','assets','uploads','pricing','error','stripe','templates-gallery',
            'unauthorized','pages','public','index.php','favicon.ico','robots.txt',
        ];
        if (! preg_match('/^[a-z0-9][a-z0-9_.-]{2,30}$/', $username) || in_array($username, $reserved, true)) {
            return false;
        }
        // host_claims collision check: a label claimed by a market asset or
        // reserved for infrastructure can never become a customer username —
        // {label}.kfdigitals.com must resolve to exactly one owner class.
        // Usernames with dots/underscores can't be DNS labels, so registry
        // normalization won't match them — the check is a no-op for those.
        try {
            if ($this->db->tableExists('host_claims')) {
                $label = \App\Services\Growth\HostRegistry::normalize($username);
                if ($label !== null
                    && $this->db->table('host_claims')->where('host_label', $label)->countAllResults() > 0) {
                    return false;
                }
            }
        } catch (\Throwable $e) {
            // Fail closed: if the registry can't be read, don't hand out
            // potentially colliding usernames.
            log_message('error', 'host_claims availability check failed: ' . $e->getMessage());
            return false;
        }
        return $this->db->table('users')->where('username', $username)->countAllResults() === 0
            && $this->db->table('leads')->where('username', $username)->countAllResults() === 0;
    }

    /**
     * Queue a manual domain request (assist = help me buy, connect = I
     * own it) when the growth domain tables exist. Never blocks the
     * builder flow — staff fulfillment is a courtesy, not a gate.
     */
    private function createDomainRequest(string $host, string $kind, array $draft): void
    {
        try {
            if (! $this->db->tableExists('growth_domains')) {
                return;
            }
            (new \App\Services\Growth\DomainService($this->db))->requestDomain(
                $host, $kind, null, null,
                ['draft_code' => (string) ($draft['code'] ?? ''), 'source' => 'diy_builder']
            );
        } catch (\Throwable $e) {
            log_message('error', 'createDomainRequest: ' . $e->getMessage());
        }
    }

    private function findTemplate(string $slug): ?array
    {
        return $this->db->table('templates')
            ->where('slug', $slug)->where('is_active', 1)
            ->get()->getRowArray();
    }

    private function findDraft(string $code): ?array
    {
        $draft = $this->drafts->findByCode($code);
        return ($draft && $this->drafts->isLive($draft)) ? $draft : null;
    }

    private function event(?int $draftId, string $event, ?int $step = null, array $meta = [], ?int $leadId = null): void
    {
        $this->db->table('funnel_events')->insert([
            'draft_id' => $draftId, 'lead_id' => $leadId,
            'session_id' => \App\Services\SessionTag::id(),
            'variant'    => \App\Services\SessionTag::variant(),
            'event'    => $event, 'step' => $step,
            'meta'     => $meta ? json_encode($meta) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function sendMagicLink(string $email, string $code, string $token, array $draft): void
    {
        $biz  = $draft['content']['brand']['name'] ?? $draft['content']['branding']['business_name'] ?? 'there';
        $link = rtrim(env('app.baseURL'), '/') . "/create/{$code}/resume/{$token}";
        $body = view('funnel/email_resume', ['biz' => $biz, 'link' => $link]);
        service('email')->setTo($email)->setSubject('Your website draft is saved — ' . $biz)
            ->setMessage($body)->setMailType('html')->send();
    }

    /**
     * GET /unsubscribe?e={email}&s={sig} — one-click opt-out from funnel
     * email. The link is HMAC-signed; failure shows a generic page so the
     * endpoint can't be used to enumerate lead addresses.
     */
    public function unsubscribe()
    {
        $email = strtolower(trim((string) $this->request->getGet('e')));
        $sig   = (string) $this->request->getGet('s');
        $done  = false;

        if ((new \App\Services\UnsubscribeToken())->verify($email, $sig)) {
            $this->db->table('leads')->where('email', $email)
                ->update(['unsubscribed_at' => date('Y-m-d H:i:s')]);
            // Central suppression — honored by every sender, survives the
            // legacy lead row, and feeds the compliance dashboard. The
            // consent event records the withdrawal with provenance.
            try {
                (new \App\Compliance\Services\Suppressions())->add($email, 'email', 'unsubscribed', 'unsubscribe_link');
                (new \App\Compliance\Services\ConsentRecorder())->event(
                    'marketing_email', false, ['email' => $email], 'unsubscribe', null,
                    ['ip' => (string) $this->request->getIPAddress(), 'user_agent' => (string) $this->request->getUserAgent(), 'method' => 'one_click_link']
                );
            } catch (\Throwable $e) {
                log_message('error', 'suppression write failed :: ' . $e->getMessage());
            }
            $done = true;
        }

        return $this->view('funnel/unsubscribed', ['done' => $done]);
    }

    /** Per-IP throttle: $capacity actions per minute per key. */
    private function throttle(string $key, int $capacity): bool
    {
        $t = service('throttler');
        $id = $key . '-' . ($this->request->getIPAddress() ?: 'cli');
        return $t->check($id, $capacity, MINUTE);
    }

    private function fail(string $msg, int $status = 400)
    {
        return $this->response->setStatusCode($status)->setJSON(['success' => false, 'message' => $msg]);
    }

    private function expired()
    {
        return $this->view('funnel/expired')->setStatusCode(410);
    }

    private function view(string $name, array $data = [])
    {
        return $this->response->setBody(view($name, $data));
    }
}
