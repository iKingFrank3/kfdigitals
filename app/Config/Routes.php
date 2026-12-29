<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * KF Digitals — ONE host, one app: kfdigitals.com
 *
 *   /                              SaaS marketing home (template gallery)
 *   /templates/{slug}              live template preview → Start Customizing
 *   /create/{code}                 progressive website builder (data capture)
 *   /checkout/{code}               itemized checkout
 *   /{username}                    published customer site (free tier)
 *   {username}.kfdigitals.com      published customer site (pro tier)
 *
 * IMPORTANT: the /{username} catch-all must stay LAST. Everything above it is
 * effectively reserved — usernames that collide (login, create, api, …) can
 * never be registered because their routes win first.
 */

// ============================================================ subdomain ====
// Pro-tier customer sites: {username}.kfdigitals.com → SiteController.
// HTTP_HOST may carry a port on dev servers (localhost:8080) — strip it.
$host = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
$isDevHost = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
$baseHost = parse_url(env('app.baseURL') ?: 'https://kfdigitals.com', PHP_URL_HOST) ?: 'kfdigitals.com';
$isCustomerSubdomain = str_ends_with($host, '.' . $baseHost)
    && !in_array(strtok($host, '.'), ['www', 'new', 'newsales', 'staging', 'api', 'app', 'sales', 'mail', 'cpanel'], true);

if ($isCustomerSubdomain) {
    $routes->match(['GET', 'POST'], 'api/blog/(:segment)', 'SalesApi::blog/$1');
    $routes->match(['GET', 'POST'], 'api/blog',            'SalesApi::blog');
    $routes->match(['GET', 'POST'], 'api/shop/(:segment)', 'SalesApi::shop/$1');
    $routes->match(['GET', 'POST'], 'api/shop',            'SalesApi::shop');
    $routes->get( 'api/booking/slots',                   'BookingApi::slots');
    $routes->post('api/booking',                         'BookingApi::book');
    // Consumer demand intake on market-asset hosts — the controller itself
    // resolves the asset from the host claim and 404s everywhere else.
    $routes->post('lead-intake',                         'MarketLeadController::intake');
    // First-party funnel beacon — whitelisted stages only, host-resolved.
    $routes->post('funnel-event',                        'MarketSiteController::funnelEvent');
    // host_claims decides what a first label means: market-asset labels
    // render the KF asset host; customer/unknown labels delegate verbatim
    // to the legacy subdomain site path inside the dispatcher.
    $routes->match(['GET', 'POST'], '(:any)',              'MarketSiteController::subdomainDispatch/$1');
    $routes->get('/',                                      'MarketSiteController::subdomainDispatch');
    return;
}

// ========================================================= custom domain ====
// Premium tier: client's own domain parked as a cPanel addon domain pointing
// at this app's docroot. Any host NOT under our root domain is treated as a
// potential customer domain and resolved via user_templates.domain.
$rootDomain = env('infra.rootDomain') ?: 'kfdigitals.com';
$isCustomDomain = ! $isDevHost && $host !== '' && $host !== $rootDomain && $host !== 'www.' . $rootDomain
    && ! str_ends_with($host, '.' . $rootDomain);

if ($isCustomDomain) {
    $routes->match(['GET', 'POST'], 'api/blog/(:segment)', 'SalesApi::blog/$1');
    $routes->match(['GET', 'POST'], 'api/blog',            'SalesApi::blog');
    $routes->match(['GET', 'POST'], 'api/shop/(:segment)', 'SalesApi::shop/$1');
    $routes->match(['GET', 'POST'], 'api/shop',            'SalesApi::shop');
    $routes->get( 'api/booking/slots',                   'BookingApi::slots');
    $routes->post('api/booking',                         'BookingApi::book');
    $routes->match(['GET', 'POST'], '(:any)',              'SiteController::domainSite/$1');
    $routes->get('/',                                      'SiteController::domainSite');
    return;
}

// ================================================================ funnel ===
// Template gallery + live preview
$routes->get('templates',                    'FunnelController::gallery');
$routes->get('templates/(:segment)/frame',   'FunnelController::templateFrame/$1');
$routes->get('templates/(:segment)',         'FunnelController::template/$1');
// Start Customizing → mint draft → /create/{code}
$routes->post('create',                      'FunnelController::start');
$routes->get('create',                       'FunnelController::gallery');
// Progressive builder
$routes->get('create/(:segment)',            'FunnelController::build/$1');
$routes->post('create/(:segment)/step',      'FunnelController::saveStep/$1');
$routes->post('create/(:segment)/save',      'FunnelController::saveEmail/$1');
$routes->post('create/(:segment)/address',   'FunnelController::saveAddress/$1');
$routes->post('create/(:segment)/quote',     'FunnelController::quote/$1');
$routes->post('create/(:segment)/upload',    'FunnelController::upload/$1');
$routes->post('track',                       'FunnelController::track');
$routes->post('create/(:segment)/render',    'FunnelController::renderInner/$1');
$routes->get('create/(:segment)/preview',    'FunnelController::preview/$1');
$routes->get('create/(:segment)/preview-content', 'FunnelController::previewFrame/$1');
// Resume via magic link
$routes->get('create/(:segment)/resume/(:segment)', 'FunnelController::resume/$1/$2');
// Username availability check
$routes->get('create/(:segment)/check/(:segment)', 'FunnelController::checkUsername/$1/$2');

// ============================================================== checkout ===
// Literal paths first — `checkout/(:segment)` would otherwise capture
// success/cancel/status and render the 410 "draft expired" page.
$routes->get('checkout/success',             'CheckoutController::success');
$routes->get('checkout/cancel',              'CheckoutController::cancel');
$routes->get('checkout/status/(:segment)',   'CheckoutController::status/$1');
$routes->get('checkout/(:segment)',          'CheckoutController::show/$1');
$routes->post('checkout/(:segment)/session', 'CheckoutController::createSession/$1');
$routes->post('checkout/(:segment)/promo',   'CheckoutController::promo/$1');
// Custom design requests — free brief or embedded deposit/full payment
$routes->get('custom',                       'CustomController::index');
$routes->post('custom/request',              'CustomController::request');
$routes->get('custom/thanks',                'CustomController::thanks');
// Client portal — VA-built site access (access code + passcode)
$routes->get('my-site',                      'ClientPortalController::index');
$routes->post('my-site/login',               'ClientPortalController::login');
$routes->get('my-site/dashboard',            'ClientPortalController::dashboard');
$routes->post('my-site/logout',              'ClientPortalController::logout');
// One-click email opt-out (signed link from nudge/footer emails).
// POST is the RFC 8058 one-click form — mail clients POST the same
// signed URL with body "List-Unsubscribe=One-Click"; the signature
// stays in the query string, so the handler is method-agnostic.
$routes->match(['get', 'post'], 'unsubscribe', 'FunnelController::unsubscribe');

// Consumer lead withdrawal — root domain only; survives asset lifecycle.
$routes->get( 'market-leads/withdraw/(:segment)/(:segment)', 'MarketLeadController::withdrawConfirm/$1/$2');
$routes->post('market-leads/withdraw/(:segment)/(:segment)', 'MarketLeadController::withdrawExecute/$1/$2');

// Growth commerce — hosted offers + order status (growth.commerce flag-gated,
// noindex, browser success is never proof of payment).
$routes->get( 'growth/offer/(:segment)',        'GrowthCheckoutController::offer/$1');
$routes->post('growth/offer/(:segment)/accept', 'GrowthCheckoutController::accept/$1');
$routes->get( 'growth/order/success',           'GrowthCheckoutController::success');
$routes->get( 'growth/order/cancelled',         'GrowthCheckoutController::cancelled');
// Sanitized shareable market reports — HMAC-signed, expiring, read-only, noindex.
$routes->get('share/market/(:segment)', 'ShareController::market/$1');
// Single-use set-password link from the post-payment welcome email
$routes->match(['get', 'post'], 'set-password/(:segment)', 'CheckoutController::setPassword/$1');
// Liveness/readiness probe for load balancers + uptime monitors
$routes->get('health',                         'HealthController::index');

// ================================================================== main ===
// Public static pages
$routes->get('/',                            'FunnelController::home');
$routes->get('growth',                       'FunnelController::growth');
$routes->get('services',                     'FunnelController::services');
$routes->get('website-builder',              'FunnelController::websiteBuilder');
// Legal — versioned compliance documents (DB-backed, acceptance-linked).
$routes->get('terms',                        '\App\Compliance\Controllers\LegalController::page/terms');
$routes->get('privacy',                      '\App\Compliance\Controllers\LegalController::page/privacy');
$routes->get('subscription-terms',           '\App\Compliance\Controllers\LegalController::page/subscription-terms');
$routes->get('refund-policy',                '\App\Compliance\Controllers\LegalController::page/refund-policy');
$routes->get('acceptable-use',               '\App\Compliance\Controllers\LegalController::page/acceptable-use');
$routes->get('cookie-policy',                '\App\Compliance\Controllers\LegalController::page/cookie-policy');
$routes->get('accessibility',                '\App\Compliance\Controllers\LegalController::page/accessibility');
$routes->get('copyright',                    '\App\Compliance\Controllers\LegalController::page/copyright');
// Privacy self-service + content reporting (public, honeypot-guarded).
$routes->match(['get', 'post'], 'privacy/preferences', '\App\Compliance\Controllers\PrivacyController::preferences');
$routes->match(['get', 'post'], 'privacy/request',     '\App\Compliance\Controllers\PrivacyController::request');
$routes->get('privacy/request/verify',                 '\App\Compliance\Controllers\PrivacyController::verify');
$routes->match(['get', 'post'], 'report',              '\App\Compliance\Controllers\ReportController::index');
// Legacy legal URLs — never 404 a link that exists in old email or Google.
$routes->get('cookies(\.html)?',             '\App\Compliance\Controllers\LegalController::legacyCookies');
$routes->get('(terms|privacy)\.html',        static function (string $slug) { return redirect()->to('/' . $slug, 301); });
$routes->get('help(\.html)?',                'PageController::page/help');
$routes->get('error/(403|404|500)',          'PageController::error/$1');
$routes->get('google5a107fa07c9c98ad.html',  'PageController::googleVerify');
// Root SEO files — must precede the (:any) customer-site catch-all below.
// robots.txt is served dynamically (not as a static public/ file) so the
// Sitemap line can carry the correct host on staging and production.
$routes->get('sitemap.xml',                  'PageController::sitemap');
$routes->get('robots.txt',                   'PageController::robots');

// Friendly redirects — common guesses shouldn't 404. These must be GET
// routes: addRedirect() registers under '*', and the (:any) customer-site
// catch-all below is a verb route that beats '*' on every real request.
$routes->get('pricing(\.php)?',        static fn () => redirect()->to('/#pricing'));
$routes->get('features(\.php)?',       static fn () => redirect()->to('/#features'));
$routes->get('dashboard',              static fn () => redirect()->to('/account'));
$routes->match(['GET', 'POST'], 'forgot-password(\.php)?',  'PageController::forgotPassword');

// Auth / account pages (legacy PHP views)
$routes->match(['GET', 'POST'], 'login(\.php)?',            'PageController::legacy/login');
$routes->match(['GET', 'POST'], 'logout',                   'PageController::logout');
$routes->match(['GET', 'POST'], 'templates-gallery(\.php)?', 'PageController::legacy/templates-gallery');
$routes->match(['GET', 'POST'], 'unauthorized',             'PageController::unauthorized');

// Role dashboards — legacy admin/va pages retired; staff portal supersedes them.
$routes->match(['GET', 'POST'], 'admin/funnel(\.php)?',     'PageController::staffRedirect/funnel');
$routes->match(['GET', 'POST'], 'admin/(:any)',             'PageController::staffRedirect');
$routes->match(['GET', 'POST'], 'va/dashboard(\.php)?',     'PageController::staffRedirect');

// ============================================================== account ===
// Customer portal (new model). Legacy /user/dashboard → here.
$routes->match(['GET', 'POST'], 'user/dashboard(\.php)?', 'PageController::accountRedirect');
$routes->group('account', static function (RouteCollection $routes) {
    // Overview + settings
    $routes->get('/',                        'Account\PortalController::index');
    $routes->get('settings',                 'Account\PortalController::settings');
    $routes->post('settings/profile',        'Account\PortalController::saveProfile');
    $routes->post('settings/password',       'Account\PortalController::savePassword');

    // Site builder
    $routes->get('site',                     'Account\SiteEditorController::index');
    $routes->get('site/frame',               'Account\SiteEditorController::frame');
    $routes->post('site/save',               'Account\SiteEditorController::save');
    $routes->post('site/render',             'Account\SiteEditorController::render');
    $routes->post('site/layout',             'Account\SiteEditorController::saveLayout');
    $routes->post('site/publish',            'Account\SiteEditorController::publish');
    $routes->post('site/discard',            'Account\SiteEditorController::discard');
    $routes->post('site/upload',             'Account\SiteEditorController::upload');
    $routes->post('site/seo-check',          'Account\SiteEditorController::seoCheck');

    // Material legal-change re-acceptance interstitial (self-exempting)
    $routes->match(['get', 'post'], 'reaccept', 'Account\ReacceptController::index');

    // Plan & billing
    $routes->get('plan',                     'Account\BillingController::index');
    $routes->post('plan/quote',              'Account\BillingController::quote');
    $routes->post('plan/change',             'Account\BillingController::change');
    $routes->post('plan/cancel',             'Account\BillingController::cancel');
    $routes->post('plan/hosting/cancel',     'Account\BillingController::cancelHosting');
    $routes->post('plan/resume',             'Account\BillingController::resume');
    $routes->post('billing-portal',          'Account\BillingController::billingPortal');
    $routes->post('services/checkout',       'Account\BillingController::serviceCheckout');
    $routes->post('services/intake',         'Account\BillingController::serviceIntake');
    $routes->post('upgrade-full/checkout',   'Account\BillingController::upgradeCheckout');

    // Tools (plan-gated)
    $routes->get('leads',                    'Account\LeadsController::index');
    $routes->post('leads/status',            'Account\LeadsController::setStatus');
    $routes->post('leads/notes',             'Account\LeadsController::saveNote');

    // Provider marketplace (growth.providers flag-gated inside controller)
    $routes->get('provider',                 'Account\ProviderController::index');
    $routes->post('provider/onboard',        'Account\ProviderController::onboard');
    $routes->post('provider/profile',        'Account\ProviderController::saveProfile');
    $routes->post('provider/coverage',       'Account\ProviderController::saveCoverage');
    $routes->post('provider/coverage/confirm', 'Account\ProviderController::confirmCapacity');
    $routes->post('provider/credentials',    'Account\ProviderController::submitCredential');
    $routes->get('provider/marketplace',     'Account\ProviderController::marketplace');
    $routes->post('provider/leads/(:num)/purchase', 'GrowthCheckoutController::purchaseLead/$1');
    $routes->get('provider/purchases',              'GrowthCheckoutController::purchases');
    $routes->get('provider/purchases/(:num)',       'GrowthCheckoutController::purchaseDetail/$1');
    $routes->get('provider/rentals',                'Account\ProviderController::rentals');
    $routes->post('provider/rentals/(:num)/overlay', 'Account\ProviderController::saveLeaseOverlay/$1');
    $routes->get('support',                  'Account\SupportController::index');
    $routes->post('support/create',          'Account\SupportController::store');
    $routes->get('bookings',                 'Account\BookingsController::index');
    $routes->get('bookings/slots',           'Account\BookingsController::slots');
    $routes->post('bookings/status',         'Account\BookingsController::setStatus');
    $routes->post('bookings/reschedule',     'Account\BookingsController::reschedule');
    $routes->post('bookings/settings',       'Account\BookingsController::saveSettings');
    $routes->get('blog',                     'Account\BlogController::index');
    $routes->post('blog/save',               'Account\BlogController::save');
    $routes->post('blog/delete',             'Account\BlogController::delete');
    $routes->post('blog/settings',           'Account\BlogController::saveSettings');
    $routes->post('blog/upload',             'Account\BlogController::upload');
    $routes->get('shop',                     'Account\ShopController::index');
    $routes->post('shop/save',               'Account\ShopController::save');
    $routes->post('shop/delete',             'Account\ShopController::delete');
    $routes->post('shop/connect',            'Account\ShopController::connect');
    $routes->get('shop/callback',            'Account\ShopController::callback');
    $routes->post('shop/upload',             'Account\ShopController::upload');
    $routes->get('domains',                  'Account\DomainsController::index');
    $routes->post('domains/assist',          'Account\DomainsController::assist');
    $routes->get('downloads',                'Account\DownloadsController::index');
    $routes->post('downloads/request',       'Account\DownloadsController::requestExport');
    $routes->get('downloads/file/(:num)',    'Account\DownloadsController::file/$1');
    $routes->post('domains/subdomain',       'Account\DomainsController::subdomain');
    $routes->post('domains/custom',          'Account\DomainsController::custom');
    $routes->post('domains/remove',          'Account\DomainsController::remove');
    $routes->post('sites/switch',            'Account\SitesController::switch');
    $routes->post('sites/checkout',          'Account\SitesController::checkout');
    $routes->get('templates',                'Account\TemplatesController::index');
    $routes->post('templates/switch',        'Account\TemplatesController::switch');
    $routes->get('chat',                     'Account\ChatController::index');
    $routes->post('chat/save',               'Account\ChatController::save');
    $routes->get('analytics',                'Account\AnalyticsController::index');
    // Runs on the impersonated customer session — restores the staff user.
    $routes->post('stop-impersonating',      'Staff\CustomersController::stopImpersonating');
});

// ==================================================== staff portal =========
$routes->group('staff', ['filter' => 'staff'], static function ($routes) {
    $routes->get('/',                        'Staff\DashboardController::index');
    $routes->get('customers',                'Staff\CustomersController::index', ['filter' => 'staff:cap,customers.view']);
    $routes->get('customers/(:num)',         'Staff\CustomersController::show/$1', ['filter' => 'staff:cap,customers.view']);
    $routes->post('customers/impersonate',   'Staff\CustomersController::impersonate', ['filter' => 'staff:admin']);
    $routes->post('customers/set-plan',      'Staff\CustomersController::setPlan', ['filter' => 'staff:admin']);
    $routes->get('team',                     'Staff\TeamController::index', ['filter' => 'staff:admin']);
    $routes->post('team/create',             'Staff\TeamController::create', ['filter' => 'staff:admin']);
    $routes->post('team/toggle',             'Staff\TeamController::toggle', ['filter' => 'staff:admin']);
    $routes->post('team/reset-password',     'Staff\TeamController::resetPassword', ['filter' => 'staff:admin']);
    $routes->post('team/assign',             'Staff\TeamController::assign', ['filter' => 'staff:admin']);
    $routes->get('leads',                    'Staff\LeadsController::index');
    $routes->get('leads/(:num)/detail',      'Staff\LeadsController::detail/$1');
    $routes->post('leads/status',            'Staff\LeadsController::status');
    $routes->post('leads/add',               'Staff\LeadsController::add');
    $routes->post('leads/update',            'Staff\LeadsController::update', ['filter' => 'staff:cap,leads.manage']);
    $routes->post('leads/interactions',      'Staff\LeadsController::interactions', ['filter' => 'staff:cap,leads.interactions']);
    $routes->post('leads/owner',             'Staff\LeadsController::owner', ['filter' => 'staff:admin']);
    $routes->post('leads/claim',             'Staff\LeadsController::claim', ['filter' => 'staff:cap,leads.assign']);
    $routes->post('prospects/preview',       'Staff\ProspectsController::preview', ['filter' => 'staff:cap,sites.create_preview']);
    $routes->post('prospects/checkout',      'Staff\ProspectsController::checkoutLink', ['filter' => 'staff:cap,checkout.create_link']);
    $routes->post('prospects/access',        'Staff\ProspectsController::access',       ['filter' => 'staff:cap,sites.create_preview']);
    $routes->get('production',               'Staff\ProductionController::index');
    $routes->post('production/status',       'Staff\ProductionController::status', ['filter' => 'staff:cap,production.manage_assigned']);
    $routes->post('production/note',         'Staff\ProductionController::note', ['filter' => 'staff:cap,production.manage_assigned']);
    $routes->post('production/missing',      'Staff\ProductionController::missing', ['filter' => 'staff:cap,production.manage_assigned']);
    $routes->post('production/assign',       'Staff\ProductionController::assign', ['filter' => 'staff:admin']);
    $routes->post('sites/enter',             'Staff\SitesController::enter', ['filter' => 'staff:cap,sites.edit_assigned']);
    $routes->get('sites/edit',               'Staff\SitesController::edit', ['filter' => 'staff:cap,sites.edit_assigned']);
    $routes->get('sites/frame',              'Staff\SitesController::frame', ['filter' => 'staff:cap,sites.edit_assigned']);
    $routes->post('sites/save',              'Staff\SitesController::save', ['filter' => 'staff:cap,sites.edit_assigned']);
    $routes->post('sites/render',            'Staff\SitesController::render', ['filter' => 'staff:cap,sites.edit_assigned']);
    $routes->post('sites/layout',            'Staff\SitesController::saveLayout', ['filter' => 'staff:cap,sites.edit_assigned']);
    $routes->post('sites/upload',            'Staff\SitesController::upload', ['filter' => 'staff:cap,sites.edit_assigned']);
    $routes->post('sites/seo-check',         'Staff\SitesController::seoCheck', ['filter' => 'staff:cap,sites.edit_assigned']);
    $routes->post('sites/exit',              'Staff\SitesController::exit');
    $routes->post('sites/submit-review',     'Staff\SitesController::submitReview', ['filter' => 'staff:cap,sites.submit_review']);
    $routes->post('team/capabilities',       'Staff\TeamController::capabilities', ['filter' => 'staff:admin']);
    $routes->get('inbox',                    'Staff\InboxController::index', ['filter' => 'staff:cap,inbox.manage']);
    $routes->get('inbox/item/(:alpha)/(:num)', 'Staff\InboxController::item/$1/$2', ['filter' => 'staff:cap,inbox.manage']);
    $routes->post('inbox/status',            'Staff\InboxController::status', ['filter' => 'staff:cap,inbox.manage']);
    $routes->post('inbox/assign',            'Staff\InboxController::assign', ['filter' => 'staff:cap,inbox.manage']);
    $routes->get('reports',                  'Staff\ReportsController::index', ['filter' => 'staff:cap,reports.view']);
    $routes->get('reports/data',             'Staff\ReportsController::data', ['filter' => 'staff:cap,reports.view']);
    $routes->get('email',                    'Staff\EmailController::index', ['filter' => 'staff:admin']);
    $routes->post('email/test',              'Staff\EmailController::test', ['filter' => 'staff:admin']);
    $routes->post('email/send',              'Staff\EmailController::send', ['filter' => 'staff:admin']);
    // Compliance ops — consent evidence, suppressions, report/privacy queues.
    $routes->get('compliance',               'Staff\ComplianceController::index', ['filter' => 'staff:admin']);
    $routes->get('compliance/evidence.csv',  'Staff\ComplianceController::evidenceCsv', ['filter' => 'staff:admin']);
    $routes->post('compliance/suppression',  'Staff\ComplianceController::suppressionAdd', ['filter' => 'staff:admin']);
    $routes->post('compliance/suppression/lift', 'Staff\ComplianceController::suppressionLift', ['filter' => 'staff:admin']);
    $routes->post('compliance/report',       'Staff\ComplianceController::reportUpdate', ['filter' => 'staff:admin']);
    $routes->post('compliance/privacy',      'Staff\ComplianceController::privacyUpdate', ['filter' => 'staff:admin']);
    $routes->get('domains',                  'Staff\DomainsController::index');
    $routes->post('domains/resolve',         'Staff\DomainsController::resolve');
    $routes->post('domains/run',             'Staff\DomainsController::run');
    $routes->get('services',                 'Staff\ServicesController::index');
    $routes->get('health',                   'Staff\HealthController::index', ['filter' => 'staff:admin']);
    $routes->post('services/status',         'Staff\ServicesController::status');
    $routes->post('services/fulfillment',    'Staff\ServicesController::fulfillment');
    $routes->get('funnel',                   'Staff\FunnelController::index', ['filter' => 'staff:cap,funnel.view']);
    // ---- Growth market research (staff-only) ----
    $routes->get('growth/markets',                    'Staff\GrowthMarketsController::index', ['filter' => 'staff:cap,markets.view']);
    $routes->post('growth/markets/create',            'Staff\GrowthMarketsController::create', ['filter' => 'staff:cap,markets.research']);
    $routes->get('growth/markets/(:num)',             'Staff\GrowthMarketsController::show/$1', ['filter' => 'staff:cap,markets.view']);
    $routes->post('growth/markets/(:num)/evidence',   'Staff\GrowthMarketsController::addEvidence/$1', ['filter' => 'staff:cap,markets.research']);
    $routes->post('growth/markets/(:num)/transition', 'Staff\GrowthMarketsController::transition/$1', ['filter' => 'staff:cap,markets.research']);
    $routes->post('growth/markets/(:num)/review',     'Staff\GrowthMarketsController::review/$1', ['filter' => 'staff:cap,markets.review']);
    $routes->post('growth/markets/(:num)/run',        'Staff\GrowthMarketsController::requestRun/$1', ['filter' => 'staff:cap,markets.research']);
    $routes->get('growth/markets/pipeline',           'Staff\GrowthMarketsController::pipeline', ['filter' => 'staff:cap,markets.view']);
    $routes->get('growth/markets/(:num)/brief',       'Staff\GrowthMarketsController::brief/$1', ['filter' => 'staff:cap,markets.view']);
    $routes->post('growth/markets/(:num)/share',      'Staff\GrowthMarketsController::share/$1', ['filter' => 'staff:cap,markets.review']);
    $routes->post('growth/markets/(:num)/prospect',   'Staff\GrowthMarketsController::linkProspect/$1', ['filter' => 'staff:cap,leads.manage']);
    $routes->post('growth/markets/(:num)/assign',     'Staff\GrowthMarketsController::assignResearcher/$1', ['filter' => 'staff:admin']);
    $routes->post('growth/markets/(:num)/unassign',   'Staff\GrowthMarketsController::unassignResearcher/$1', ['filter' => 'staff:admin']);
    $routes->get('growth/work',                       'Staff\GrowthWorkController::index', ['filter' => 'staff:cap,workitems.view']);
    $routes->post('growth/work/(:num)/claim',         'Staff\GrowthWorkController::claim/$1', ['filter' => 'staff:cap,workitems.manage']);
    $routes->post('growth/work/(:num)/transition',    'Staff\GrowthWorkController::transition/$1', ['filter' => 'staff:cap,workitems.manage']);
    // ---- Growth market assets (portfolio, publish workflow, hosts) ----
    $routes->get('growth/assets',                        'Staff\GrowthAssetsController::index', ['filter' => 'staff:cap,assets.view']);
    $routes->get('growth/assets/(:num)',                 'Staff\GrowthAssetsController::show/$1', ['filter' => 'staff:cap,assets.view']);
    $routes->post('growth/assets/create',                'Staff\GrowthAssetsController::create', ['filter' => 'staff:cap,assets.edit']);
    $routes->post('growth/assets/(:num)/draft',          'Staff\GrowthAssetsController::saveDraft/$1', ['filter' => 'staff:cap,assets.edit']);
    $routes->post('growth/assets/(:num)/publish',        'Staff\GrowthAssetsController::publish/$1', ['filter' => 'staff:cap,assets.publish']);
    $routes->post('growth/assets/(:num)/pause',          'Staff\GrowthAssetsController::pause/$1', ['filter' => 'staff:cap,assets.publish']);
    $routes->post('growth/assets/(:num)/retire',         'Staff\GrowthAssetsController::retire/$1', ['filter' => 'staff:cap,assets.publish']);
    $routes->post('growth/assets/(:num)/rollback',       'Staff\GrowthAssetsController::rollback/$1', ['filter' => 'staff:cap,assets.publish']);
    $routes->post('growth/assets/(:num)/host',           'Staff\GrowthAssetsController::assignHost/$1', ['filter' => 'staff:cap,assets.edit']);
    $routes->post('growth/assets/(:num)/host/release',   'Staff\GrowthAssetsController::releaseHost/$1', ['filter' => 'staff:cap,assets.publish']);

    // ---- Growth provider supply (verification queue, directory) ----
    $routes->get('growth/providers',                          'Staff\GrowthProvidersController::index', ['filter' => 'staff:cap,providers.view']);
    $routes->get('growth/providers/(:num)',                   'Staff\GrowthProvidersController::show/$1', ['filter' => 'staff:cap,providers.view']);
    $routes->post('growth/providers/(:num)/verify',           'Staff\GrowthProvidersController::verify/$1', ['filter' => 'staff:cap,providers.verify']);
    $routes->post('growth/providers/(:num)/status',           'Staff\GrowthProvidersController::setStatus/$1', ['filter' => 'staff:cap,providers.verify']);
    $routes->post('growth/providers/coverage/(:num)/review',  'Staff\GrowthProvidersController::reviewCoverage/$1', ['filter' => 'staff:cap,providers.verify']);
    $routes->post('growth/providers/credentials/(:num)/review', 'Staff\GrowthProvidersController::reviewCredential/$1', ['filter' => 'staff:cap,providers.verify']);
    $routes->post('growth/providers/(:num)/link-business',    'Staff\GrowthProvidersController::linkBusiness/$1', ['filter' => 'staff:cap,providers.verify']);

    // ---- Growth consumer leads (scoped inbox, audited reveals, demand) ----
    $routes->get('growth/leads',            'Staff\GrowthLeadsController::index',  ['filter' => 'staff:cap,consumer_leads.view']);
    $routes->get('growth/demand',           'Staff\GrowthLeadsController::demand', ['filter' => 'staff:cap,consumer_leads.view']);
    $routes->get('growth/leads/(:num)',     'Staff\GrowthLeadsController::show/$1', ['filter' => 'staff:cap,consumer_leads.view']);
    $routes->post('growth/leads/(:num)/qualify',    'Staff\GrowthLeadsController::qualify/$1', ['filter' => 'staff:cap,consumer_leads.qualify']);
    $routes->post('growth/leads/(:num)/invalidate', 'Staff\GrowthLeadsController::invalidate/$1', ['filter' => 'staff:cap,consumer_leads.qualify']);
    $routes->post('growth/leads/(:num)/reveal',     'Staff\GrowthLeadsController::reveal/$1', ['filter' => 'staff:cap,consumer_leads.qualify']);
    // ---- Growth commerce (orders, reconciliation, quotes) ----
    $routes->get('growth/orders',        'Staff\GrowthOrdersController::index',      ['filter' => 'staff:cap,growth_orders.view']);
    $routes->get('growth/orders/(:num)', 'Staff\GrowthOrdersController::show/$1',    ['filter' => 'staff:cap,growth_orders.view']);
    $routes->post('growth/quotes',       'Staff\GrowthOrdersController::issueQuote', ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/copy-quotes',  'Staff\GrowthLeasesController::issueCopy',  ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->get('growth/leases',                          'Staff\GrowthLeasesController::index',           ['filter' => 'staff:cap,growth_orders.view']);
    $routes->post('growth/leases/quote',                   'Staff\GrowthLeasesController::issueQuote',      ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->get('growth/leases/(:num)',                   'Staff\GrowthLeasesController::show/$1',         ['filter' => 'staff:cap,growth_orders.view']);
    $routes->post('growth/leases/(:num)/verify-redirect',  'Staff\GrowthLeasesController::verifyRedirect/$1', ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/leases/(:num)/publish-overlay',  'Staff\GrowthLeasesController::publishOverlay/$1', ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/leases/(:num)/suspend',          'Staff\GrowthLeasesController::suspend/$1',      ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/leases/(:num)/end',              'Staff\GrowthLeasesController::end/$1',          ['filter' => 'staff:cap,growth_orders.manage']);
    // ---- Growth SEO (Phase 8) ----
    $routes->get('growth/seo',                              'Staff\GrowthSeoController::index',              ['filter' => 'staff:cap,growth_orders.view']);
    $routes->get('growth/seo/(:num)',                       'Staff\GrowthSeoController::show/$1',            ['filter' => 'staff:cap,growth_orders.view']);
    $routes->post('growth/seo/(:num)/audit',                'Staff\GrowthSeoController::audit/$1',           ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/seo/(:num)/propose',              'Staff\GrowthSeoController::propose/$1',         ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/seo/(:num)/connection',           'Staff\GrowthSeoController::connection/$1',      ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/seo/(:num)/automation',           'Staff\GrowthSeoController::automation/$1',      ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/seo/recs/(:num)/approve',         'Staff\GrowthSeoController::recApprove/$1',      ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/seo/recs/(:num)/reject',          'Staff\GrowthSeoController::recReject/$1',       ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/seo/recs/(:num)/apply',           'Staff\GrowthSeoController::recApply/$1',        ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/seo/recs/(:num)/rollback',        'Staff\GrowthSeoController::recRollback/$1',     ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/seo/experiments/(:num)/decide',   'Staff\GrowthSeoController::experimentDecide/$1', ['filter' => 'staff:cap,growth_orders.manage']);
    // ---- Growth expansion + monetization (Phase 8.5) ----
    $routes->get('growth/expansion',                                'Staff\GrowthExpansionController::index',                    ['filter' => 'staff:cap,growth_orders.view']);
    $routes->post('growth/expansion/milestones/(:segment)/verify',  'Staff\GrowthExpansionController::verifyMilestone/$1',       ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/expansion/recs/(:num)/(:segment)',        'Staff\GrowthExpansionController::recReview/$1/$2',          ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/expansion/suggestions/(:num)/(:segment)', 'Staff\GrowthExpansionController::suggestionReview/$1/$2',   ['filter' => 'staff:cap,growth_orders.manage']);
    // ---- Growth domains (Phase 8.6 — T2) ----
    $routes->get('growth/domains',                              'Staff\GrowthDomainsController::index',                ['filter' => 'staff:cap,growth_orders.view']);
    $routes->post('growth/domains/tasks/(:num)/complete',       'Staff\GrowthDomainsController::complete/$1',          ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/domains/tasks/(:num)/block',          'Staff\GrowthDomainsController::block/$1',             ['filter' => 'staff:cap,growth_orders.manage']);
    $routes->post('growth/domains/transferable',                'Staff\GrowthDomainsController::listTransfer',         ['filter' => 'staff:cap,growth_orders.manage']);
    // ---- VA Academy + daily ops --------------------------------------
    // Literal routes before the (:segment) module catch-all.
    $routes->get('academy',                  'Staff\AcademyController::index');
    $routes->get('academy/admin',            'Staff\AcademyController::admin', ['filter' => 'staff:admin']);
    $routes->post('academy/signoff',         'Staff\AcademyController::signoff', ['filter' => 'staff:admin']);
    $routes->post('academy/require-onboarding', 'Staff\AcademyController::requireOnboarding', ['filter' => 'staff:admin']);
    $routes->post('academy/reset',           'Staff\AcademyController::reset', ['filter' => 'staff:admin']);
    $routes->post('academy/founder-checklist', 'Staff\AcademyController::founderChecklist', ['filter' => 'staff:admin']);
    $routes->post('academy/complete',        'Staff\AcademyController::complete');
    $routes->post('academy/quiz',            'Staff\AcademyController::quiz');
    $routes->get('academy/manifest',         'Staff\AcademyController::manifest');
    $routes->get('academy/(:segment)',       'Staff\AcademyController::module/$1');
    $routes->get('today',                    'Staff\TodayController::index');
    $routes->post('today/checklist',         'Staff\TodayController::checklist');
    $routes->post('today/report',            'Staff\TodayController::report');
    $routes->get('scorecard',                'Staff\ScorecardController::index');
    $routes->post('scorecard/review',        'Staff\ScorecardController::review', ['filter' => 'staff:admin']);
    $routes->get('scripts',                  'Staff\ScriptsController::index');
    $routes->get('reports/daily',            'Staff\DailyReportsController::index', ['filter' => 'staff:admin']);
    $routes->post('reports/daily/review',    'Staff\DailyReportsController::review', ['filter' => 'staff:admin']);
});

// ==================================================== legacy AJAX APIs =====
// Main-site API — exact paths the dashboard SPAs already call.
$routes->match(['GET', 'POST'], 'api/(:segment)',           'ApiController::dispatch/$1');
$routes->match(['GET', 'POST'], 'api',                      'ApiController::dispatch');
$routes->match(['GET', 'POST'], 'assets/php/router.php',            'ApiController::dispatch');
$routes->match(['GET', 'POST'], 'assets/php/contact_submit.php',    'ApiController::contact');
$routes->match(['GET', 'POST'], 'assets/php/upload.php',            'ApiController::upload');
$routes->match(['GET', 'POST'], 'assets/php/stripe_checkout.php',        'ApiController::stripeCheckout');
$routes->match(['GET', 'POST'], 'assets/php/stripe_connect_handler.php', 'ApiController::stripeConnect');
$routes->match(['GET', 'POST'], 'assets/php/stripe_oauth_callback.php',  'ApiController::stripeOauthCallback');

// Customer-site APIs (templates call same-origin /api/blog, /api/shop).
$routes->match(['GET', 'POST'], 'api/blog/(:segment)', 'SalesApi::blog/$1');
$routes->match(['GET', 'POST'], 'api/blog',            'SalesApi::blog');
$routes->match(['GET', 'POST'], 'api/shop/(:segment)', 'SalesApi::shop/$1');
$routes->match(['GET', 'POST'], 'api/shop',            'SalesApi::shop');
// Booking slot API — path-mode sites (kfdigitals.com/{u}) also live here.
$routes->get( 'api/booking/slots',                   'BookingApi::slots');
$routes->post('api/booking',                         'BookingApi::book');

// Stripe webhook endpoint (funnel + legacy sales events).
$routes->match(['GET', 'POST'], 'stripe/webhook',      'CheckoutController::webhook');

// ===================================================== customer sites =====
// /{username} — published site or 404. MUST remain the last route.
$routes->match(['GET', 'POST'], '(:any)', 'SiteController::site/$1');
