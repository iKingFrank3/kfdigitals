> **ACTIVE MAINTAINED VERSION** — updated at each owner gate per refinement R5. The byte-for-byte original is preserved at `docs/growth/contract/v1/ARCHITECTURE.md` (md5 verified). Amendments approved after v1 are listed in the **Active Amendments** section appended at the end of this document; where amendments conflict with v1 text, the amendment governs.

# KF Digitals — Demand-Driven Website & Market Asset Platform
## Technical architecture | Devin SWE 2.1 | approved transformation

**Baseline:** https://github.com/iKingFrank3/kfdigitals, main, commit `460b27b67460435fc3c216c69b69755e38a8d814` (static source inspection, not a production database/test audit). Companion documents: SCHEMA.md and TASKS.md. These three documents are the implementation contract. Reconcile any later repository changes before applying migrations; never overwrite an unrelated change.

## 1. Architectural boundaries

Retain the existing single CI4 application, database, authentication, template engine, staff capabilities, deployed websites, billing, compliance and operational infrastructure. Revamp the public marketing experience and authenticated navigation; don't fork into HopSkipLeads, spin up a separate marketplace, or rebuild working infrastructure. No active clients were reported by the owner; verify that in production without exposing data and still preserve every existing route, record, subscription, published site and user. All new functionality is additive and independently feature-flagged.

Three distinct website lanes:

| Lane | Identity/ownership | Rendering | Monetization |
|---|---|---|---|
| KF market asset | Permanent KF-controlled subdomain (e.g. `yumarvrental.kfdigitals.com`) | Neutral market site; optionally temporarily branded for one lessee, or temporary redirect | Exclusive lead sales; 3/6/12-month paid rental; sell a copy of the website |
| High-ticket customer site | Existing `user_templates`, belonging to customer | Standard template renderer/editor, independently published on their own address/domain | Configurable setup package or quote, hosting and optional managed SEO |
| Self-service | Existing `user_templates` | Existing template gallery, draft, checkout, editor, publish flow | Existing template/hosting/add-on catalog |

A market asset is NOT a customer account or a customer-owned website. Do not mint a fictional user to publish it. The asset address, neutral content, keyword history and market research stay with KF; a purchase means the buyer receives an independent licensed/customized copy, with their own branding and access in /account. A renter can buy a copy during or after the term; this does not extend the lease or confer the KF subdomain. Never imply that buying a copy transfers backlinks, rankings, traffic, customer records, or the source asset. No standalone independent domain acquisition/market asset resale in initial release; existing customer custom-domain support remains. Future true asset disposition is separate, explicit scope.

## 2. Stack and deployment

- PHP ^8.2, CodeIgniter ^4.7 (composer.lock v4.7.5), existing mysqli/MySQL-compatible MariaDB/InnoDB, utf8mb4. Confirm production server version and supported CHECK/JSON semantics before writing migrations.
- Existing CI4 server-rendered PHP, JavaScript, Tailwind (existing built template stylesheet and build scripts), no mandatory SPA/Node runtime.
- Stripe PHP SDK ^22, PHPMailer ^7.1, existing session auth, CSRF/rate/role gates, no new payment processor. USD integer cents in new commerce rows; authoritative Stripe webhook reconciliation.
- ChemiCloud cPanel/Apache existing docroot, wildcard DNS + valid TLS for market subdomains; verify wildcard certificate installation/renewal and host allowlists on staging. Route only provisioned host labels. Existing custom domain and path modes remain.
- CI4 Spark commands invoked from cPanel cron, SQL durable queue + bounded execution and retry/backoff; optional dedicated Ubuntu worker later only through an authenticated narrow job endpoint or equivalent controlled runner, not direct public access to DB or secrets. No Kubernetes/Redis requirement.
- Google Search Console (domain property for KF subdomains; delegated owner-approved URL-prefix/domain property for clients); Google Ads Keyword Planning (or DataForSEO keyword volume/CPC adapter), DataForSEO geographically/device-targeted organic SERP checks, GA4 Data API, PageSpeed Insights, Google Places compliant provider discovery, configurable OpenAI/Anthropic structured-output adapter. Sources/credentials optional until configured; missing data is UNKNOWN, not zero demand. Do not scrape Google SERPs directly or bypass rate limits. Ad spend is not automated in release 1.
- Store secret refs/encrypted OAuth tokens outside logs/public output. Public views receive no API keys beyond explicitly browser-safe restricted keys. Verify developer token, quotas, scopes, data usage terms and account authorizations before enabling each integration. Connector costs capped; budget exceedance pauses rather than silently spends.
- Test: existing PHPUnit ^10.5, Playwright, readiness:check, npm run build:css, existing deployment runbook. Add integration fixtures and concurrency tests against real MySQL/MariaDB; mock external APIs by default, never test against live payment accounts.

## 3. Actual repository integration map

| Existing path | Retain / change |
|---|---|
| app/Config/Routes.php | Host-specific routing currently returns early for recognized subdomains and custom domains. Add explicit asset host dispatch and routes before catch-all; preserve root reserved paths and /{username} LAST. |
| app/Controllers/FunnelController.php, CheckoutController.php, CustomController.php, ClientPortalController.php | Keep draft, resume, preview, custom requests, deposits, checkout, passwordless provisioning. Integrate growth offers through explicit typed branch and immutable checkout snapshots; no duplicate customer creation. |
| app/Models/DraftModel.php; app/Services/PricingService.php; StripeCheckout.php | Keep existing self-service pricing/checkout contract. Add commercial catalog/order service for growth packages, lease and lead purchases. |
| app/Controllers/SiteController.php | Existing resolver uses username/user_templates with first-site fallback; refactor to resolved-site context; never run asset through fake user or customer booking handler. Preserve legacy rendering and customer URLs. |
| app/Templates/{Manifest,Schema,BuilderSteps}.php, Themes/, Sections/; app/Services/TemplateRenderer.php | Reuse sanitization, stripDemo and manifest renderer. Add a generic service-market manifest and optional dynamic editorial page registry; do not create arbitrary unsanitized HTML or mutate manifests per tenant. |
| app/Services/SiteEditorService.php; Account/SiteEditorController.php; Staff/SitesController.php | Customer editor retains draft_content vs published content. Extract shared sanitization/renderer helpers and adapter for market asset draft/lease overlay. Existing staff submitReview -> customer Publish behavior for normal sites remains. Reuse copy/provision pipeline. |
| app/Services/{SeoChecker,DfySeo,SitemapBuilder}.php | Existing static SEO check, one-time fulfillment and sitemap. Add site-type-aware checks and live evidence; GBP is N/A for KF owned/lead gen, not a failing requirement. GSC verification meta tag alone is not evidence of actual verified access. |
| app/Controllers/Staff/{Leads,Prospects,Production,Team,Today,Scorecard,Academy}Controller.php | Extend existing CRM, agent assignment, preview, checkout, tasks, training and audit. Do not replace prospect leads with consumer inquiries. |
| app/Controllers/Account/{AccountBase,Leads,Bookings,Analytics,Billing,Sites,Domains}Controller.php | Retain routes, update UX, add provider/marketplace/SEO panels. Current account lead inbox uses booking_requests by user ID; new market leads must NOT leak into it. Address per-site attribution for growth sites; historical booking behavior remains. |
| app/Compliance/, app/Database/Migrations/2026-12-02-000000_ComplianceFoundation.php | Reuse legal document versions, clickwrap, consent_events, billing_authorizations, suppressions, privacy_requests, reports, notifications. Add products/consent purposes and never remove existing compliance. |
| app/Legacy/main/assets/php/google_places.php | Review existing Places adapter before reuse; move compliant authenticated access into server-side interface. Never expose raw keys. |
| docs/muse-va-runbook.md, docs/va-operations.md, docs/funnel-release-runbook.md, tests/unit, tests/e2e | Update operational handbooks and extend regression gates; do not discard prior tests. |

## 4. Proposed folder structure (additive)

All controllers thin; services own transactions/invariants; models/repositories own queries. Names below are planned interfaces, not existing files. Existing CI4 auto-load conventions remain.

```text
app/
  Config/
    Routes.php                # route order / host dispatch
    Filters.php
    Growth.php                # feature toggles, budgets, routing, confidence
  Controllers/
    PageController.php        # existing marketing/SEO
    FunnelController.php      # self-service continues
    MarketSiteController.php  # only KF asset host routes
    GrowthCheckoutController.php
    Staff/
      MarketsController.php   # research filters, review and scoring
      ResearchController.php  # runs, evidence, schedules, job statuses
      AssetsController.php    # asset creation, draft, preview, publish, lease
      ProvidersController.php # onboarding and credentials / capacity
      ConsumerLeadsController.php
      GrowthOrdersController.php
      GrowthSeoController.php
    Account/
      ProviderController.php
      MarketplaceController.php
      RentalsController.php
      GrowthSeoController.php
      GrowthOrdersController.php
  Models/Growth/              # typed models for SCHEMA.md tables
  Services/
    Growth/
      Research/{MarketDiscovery,ResearchScoring,KeywordIntelligence,EvidenceValidator,ResearchScheduler}.php
      Sources/{SearchConsole,KeywordPlanner,DataForSeo,Places,GA4,PageSpeed,AiContent}.php
      Sites/{HostRegistry,ResolvedSite,MarketAssetPublisher,AssetLeaseService,SiteCopyService}.php
      Providers/{ProviderMatcher,ProviderEligibility}.php
      Leads/{ConsumerLeadIntake,Qualification,ExclusiveLeadService}.php
      Commerce/{GrowthCatalog,OfferService,GrowthOrderService,PaymentReconciler}.php
      Seo/{SeoTargetService,SeoMetricsImporter,RecommendationEngine,SeoPublisher,ExperimentEvaluator}.php
      Jobs/{JobQueue,BudgetGuard,OutboxService}.php
      Security/{SecretVault,ContentValidator,RedirectValidator}.php
  Commands/Growth/            # spark growth:dispatch, growth:work, growth:reconcile, growth:leases
  Views/
    funnel/                   # redesigned homepage; preserve self-service gallery and links
    staff/growth/              # markets, research, portfolio, providers, consumer leads, commerce, SEO
    account/growth/            # providers, market leads, leases, owned sites, SEO, orders
    market/                   # quote/interest form, availability, terms, fallback
  Templates/                  # new market manifest, shared components and safe dynamic page rendering
  Database/Migrations/        # forward-only new migrations after actual latest timestamp
  Database/Seeds/              # inactive default catalog / configuration seeds
public/assets/                # responsive accessible marketing and portal UI assets
tests/unit/Growth/
tests/feature/Growth/
tests/e2e/growth-*.spec.js
docs/                         # runbooks / operational controls / deployment playbook
```

Use existing staff layout, account layout, design tokens where appropriate, then improve hierarchy and mobile UX. Do not present demo metrics as live. Staff nav: Overview, Market Intelligence, Digital Assets, Providers, Consumer Leads, Sales CRM, Production, Growth SEO, Orders, Team/Academy, Settings/Health. Account nav: My Websites, Site Editor, My Leads (own website), Lead Marketplace (approved provider only), Rentals, SEO (entitled sites), Billing, Support. Keep existing features accessible by entitlement. Root marketing explicitly distinguishes service offerings (research-driven website design/management, digital marketing, self-service). Keep /templates, /create, /checkout, /custom and existing URLs. Reserve new path slugs in username validator, pay attention to prior usernames before adding paths. Do not expose staff-only data to root marketing.

## 5. Market research and shared keyword engine

**Input:** staff filters (industry/service, city/county/state/ZIP/radius, population, season, search floor, competition, maximum CPC, budget) OR scheduled saved filter runs. Start US service-based industries; no restricted/unsafe categories. Geographic IDs normalize to stable Census/geo IDs where available; county search data is not city-level search precision; store source, period, unit, geography and confidence separately.

**Data flow:**
1. Staff submits filters -> auth/capability -> ResearchScheduler -> durable research run/jobs (same path cron uses); assign human validation.
2. Fetch keyword ideas and historical volumes, CPC, data date, provider search (Places plus manually supplied/publicly permitted directories, Facebook Marketplace/community posts where permitted). Store citations/evidence and distinct businesses serving the area, not just those located inside the city. Do not bypass platform restrictions, scrape private groups or automatically DM; manual verified input with URL/date/notes is supported.
3. Query organic SERPs geo/device, map-pack listings if source permits, independent organic competitors and position. Separate active supplier count, review count, service capacity, actual appointment waits and organic ranking difficulty. Deduplicate aliases/URLs/place IDs; record no-result vs API failure.
4. Compute transparent versioned 100-point score: actual monthly demand 25, limited active supply 25, unmet demand evidence 20, economic potential 15, partner feasibility 10, population growth 5. Include distinct organic competition in opportunity brief and feasibility decision; do not treat low review count as capacity. Score bounds with missing criteria and evidence quality; unknown stays NULL; no auto-launch based on proxy score. Recommended thresholds 85+ priority, 70–84 eligible for review, 60–69 research, below 60 hold; staff can approve only with evidence and explicit justification, not alter source facts. Record historical score revisions, source contradictions, freshness.
5. Researcher validates sources, demand vs capacity and ROI; staff approves market. Research pass alone does not grant publishing, lead collection or budget permissions.
6. Same keyword inventory feeds website brief, page mapping, provider service-fit and future localized SEO. Keyword opportunity rating (intent 30, volume 25, organic difficulty 20, lead value 15, provider fit 10), keep paid CPC separate. Do not sum overlapping keywords as unique people; exact query revenue cannot always be joined to GSC because queries are aggregated/privacy-filtered. Use landing-page attribution or modeled estimates explicitly marked.

Market lifecycle: discovered -> researching -> review -> approved/held/rejected -> active/paused/retired. Research runs separate attempts with provenance/budget/status. Every published asset requires an approved market, substantive service-specific/local content and explicit admin publish permission. Reports must be shareable with sales prospects as factual summaries, not promised rankings/leads.

## 6. Site generation / host routing / lease

**Creation:** staff selects approved market and service; chooses existing or market template; generates sanitized draft, evidence-linked content, verified pricing (or omit), service area, neutral brand, qualified request/interest CTA. A KF asset owns a unique label in centralized host registry; all customer usernames/reserved infrastructure labels must be protected from collisions, including dormant users, concurrent registrations and existing subdomains. Backfill claims and report collisions before enabling dispatch, retain custom-domain resolver. Normalize exact lowercase ASCII DNS labels; no arbitrary Host/X-Forwarded-Host trust. Derive canonical URL only from resolved allowlisted host; no host header injection. HTTPS + unknown host 404, no default tenant.

**Serving:** Apache routes wildcard host to CI4 -> exact host claim lookup (after root/www/infrastructure reservations) -> market asset resolver -> effective active lease at UTC now + payment/authorization status -> mode:
- Neutral: immutable latest approved neutral revision, truthful KF connection/referral branding, relevant helpful content and interest/quote form.
- Branded lease: separate lease-specific sanitized overlay plus neutral research/site template, explicitly identifies actual provider, confirmed scope and KF-hosted ownership. Only permitted brand assets; real service area, no impersonation. No fake NAP, reviews, ratings or GBP. Lead routing freezes recipient at intake, not whoever rents later. Provider can request/edit branding within term; edits draft-only until staff approval.
- Redirect lease: approved exact HTTPS destination verified against provider control and consent. GET/HEAD only; no user-supplied redirect target, arbitrary forwarding or query/PII propagation. Use 302 (temporary), safe allowlisted path mapping (root by default); preserve campaign attribution only via explicit non-PII configured parameters. Never use 301 for expiring lease. Record redirect visits first-party; no claim of conversions on provider's external site unless authorized instrumentation. Serve consistent response to humans/bots; no cloaking, doorway routing, deceptive redirect or SEO guarantees. A temporary redirect can reduce/loss organic indexability and existing rankings; propose branded mode first if organic asset value matters; disable/decline redirect when destination breaks or policies fail. No optimization of external destination without separate authorization.
- Expired, unpaid, suspended or withdrawn lease: serve neutral published version or honest paused page; no access to old overlay, no old contact info, links, review widgets, pixels, forms, cache or stale redirects. Request-time validity checks (cron isn't the security gate), cache invalidation and no-store for redirects/transition-sensitive pages.

**Lease contract:** 3/6/12 calendar month term; only one non-overlapping commercial occupancy/reservation per asset. Initial version supports prepaid fixed-term lease, admin-configured total in cents, no silent auto-renew; reserve asset with expiry, signed exact dates/price, mode, exclusivity, data/brand license, lead inclusion, cancellation/refund and ownership terms; Stripe paid event + admin/date/verification gates activate. No extending a contract by redirect change. Renewal new quote/acceptance/order; reject overlap. Lease payment does not purchase template. Expiry cron and request-time check revoke edit/access, disable external tracking, update status and alert staff; old customer retains access only to their own lawfully acquired historical leads and own purchased site subject to retention. Never expose old lessee's leads/branding to successor.
 
**Template buyout/copy:** select eligible source revision/neutral or permitted branded version, bind exact source version and template in immutable quote. Verify rights for tenant media/logo vs KF licensed copy, remove former tenant info, tokens, reviews, leads, analytics IDs, embeds, outbound links, GBP references, domain and current rental state. Create customer-specific draft using normal template provisioning path; paid webhook idempotently mints/assigns independent user_templates and production task. Client customizes/publishes through /account/site. Do not move source hostname, neutral revision, market records, search history or leads. Preserve the existing customer custom-domain onboarding and redirect options only where lease mode permits.
 
## 7. Provider and consumer lead flows

Provider discovery is hybrid: research system creates market-business candidates; Muse verifies, adds source URL/date and qualification via existing sales CRM (leads/lead_interactions). Existing users register as providers in /account; staff verifies business identity, contact, services/ZIP coverage, relevant license/insurance/required credentials, acceptance, current capacity and payout/payment eligibility. Store minimum proof/expiry; private evidence and no fabricated review counts. Link provider to one account initially and multiple markets with capacity settings & lead pricing. Add assigned provider-management permissions. Outreach occurs only with approved communication channels, suppression/opt-out controls and human/agent permission; no bulk unsolicited automated calls/SMS or spam. Provider approval is distinct from customer consent. A marketplace holder can never access arbitrary prospect data.

Public interest/quote request -> validate host/asset/lead consent recorded with policy/version/text, service offered, location/ZIP, name, verified contact, urgency, bot/rate/dedup checks. A market with no confirmed available provider may accept **interest/waitlist** only: truthful copy says matching is not guaranteed, no availability or ETA promise, explicit permission to contact and share with relevant provider, short configurable retention; no fee to consumer. User requested capture then find at least one provider before outreach: queue work to find/verify providers; do not contact consumer with offers or disclose their PII until a matching approved available provider exists, except necessary automated receipt/verification explaining status. If no capacity within SLA, expire/delete or honor withdrawal; no hoarding/monetizing stale leads.

Qualify (manual verification or consented OTP/email, anti-duplicate, service/radius, urgency); staff queue status new -> pending_provider -> qualified -> available -> reserved -> sold, or invalid/expired/withdrawn. Only consented, fresh, qualified, provider-matchable leads listed. Preview anonymized geography/service/time/scope (avoid identifiable address/details); exclusive lead price in cents server-side. Provider chooses -> atomic reservation + order -> Stripe payment -> verified webhook locks lead, confirms reservation, payment and consent still valid -> allocates exclusively -> reveals contact in protected account and recorded notification. No contact on checkout return alone. Double purchase, late payment after hold expiry, invalidated consent or capacity lost: never disclose; reconcile/refund or manual review. Disclosed lead never resold even if refunded; disputes reviewed with audit and refund evidence. Keep lead states distinct from CRM prospect rows. Branded rental requests have named lessee consent and direct assignment under contract, not auctioned/sold to other providers. Redirect-only leases may generate zero intake; don't invent lead data. Later territory subscription/pay-per-booking are explicitly deferred, no placeholder checkout for unimplemented products.

## 8. High-ticket commerce and account provisioning

Muse research report -> existing CRM prospect -> create personalized preview and opportunity summary -> share existing /create/{code}/preview; keep preview noindex, no fictional data. Staff offer composed from configurable catalog ($499 / $999 / $1,999+ starting hypotheses), optional hosting, SEO, custom quote with admin-approved price and scope. Existing PricingService remains source for legacy items; new GrowthCatalog/OfferService creates immutable quoted line items, expiry and amount, not request-controlled. Existing deposit/custom flows remain unchanged; initial NEW growth packages/copies and rentals are one-time full prepaid (not deposited), managed SEO $99–$299/mo configurable separately; no discount hardcoding. Lead price admin configured per market (not globally hardcoded); provider charged per exclusive lead. Every paid item has explicit order purpose and separate entitlement, receipt and refund policy.

Use existing Stripe Checkout and /stripe/webhook signature verified/dedupe table. Add explicitly typed durable growth processing state in stripe_events (legacy events keep their existing handling); growth routing claims verified events once and can recover paid-but-unfulfilled orders via jobs/outbox even after a process crash. New order metadata opaque order ID + kind, compare actual Stripe session/payment, currency/amount or expected invoice/subscription price, buyer and current state; ignore redirects as payment proof. Atomic DB transition + outbox in single transaction, retries safe, no transactions held across network calls. Paid growth site calls existing extracted provisioning path only once; use unique order/site link and production task; create account via existing set-password, never a second identity or plaintext password. Existing hosting subscriptions remain separate from SEO subscription. Recurring SEO entitlement follows current Stripe state, cancellation/end date, explicit renewal/past-due handling and existing disclosures; no cancellation of underlying website when SEO ends. No automatic enrollment or payment without informed acceptance. Refund/chargeback revoke future entitlements according to contract, not customer ownership; no double refunds or oversells. Reconciliation dashboard and job for failed/late events. Stripe Connect shop flows stay untouched.

## 9. Continuous SEO / attribution

Scope: KF-owned assets and opted-in managed customer sites; self-service static checker only (upgrade option). Separate target identity from provider brand. Shared keyword database reused from research; select geo/device/locale; map intent clusters to existing pages or justified useful dynamic editorial pages. Existing content is a manifest-based document, not arbitrary per-page CMS; extend shared schema with safe editorial path/type/blocks (body, FAQ, evidence, title/description, headings), cap lengths and count, schema validation; keep customer/editor ability to manage permitted pages, include routes, sitemap and canonical; do not create near-duplicate city permutations.

- Initial audit: GSC property permission, canonical, indexing, sitemap, robots, HTTPS, mobile quality, PageSpeed, missing titles/links, truthful copy. Query API for GSC clicks, impressions, CTR, avg position by page/query (not city rank). Pull finalized dates; source latency/unknown. Rank tracker samples localized organic SERP (rank not found vs API error); map-pack visibility separate for eligible provider-owned profiles. No fake GBP/fake reviews/addresses; SEO checker and DFY fulfillment GBP item N/A for neutral market sites; provider owns and verifies their GBP, KF only authorized manager for genuinely provider-owned website.
- Daily metrics imports into target/page/keyword/source/date grain; server-side lead intake and order revenue join by asset/site/landing page and campaign, no raw PII to analytic or AI APIs. GA4 consent/policy; observe conversion events via server/outbox. Rank check every 2–3 days for tracked priority keywords; lower priority weekly. Research refresh monthly, seasonal trends. PageSpeed and competitor snapshots weekly/biweekly; quota budget cap.
- AI receives sanitized observations + source links + existing version + permitted service facts. Strict structured recommendation: patch only allowed fields, rationale, keyword links, evidence, impact, approval risk. Never generate local reviews, false locations, unsupported services/prices, unverifiable claims, hidden text or doorway pages; no prompt injection from fetched pages (untrusted data). Do not auto publish new pages, substantive copy, canonical, redirect, GBP, service/legal/billing claims, provider branding, lead routing, or change an active experiment. Low-risk automation limited to factual supported metadata typo correction, asset alt text only with actual verified image context, approved non-substantive edits; explicitly opt-in per site, caps, dry-run/validation, no conflict with unsaved human drafts, admin kill switch. All other edits require permission + customer approval where needed. Use current version hash compare-and-swap; never overwrite concurrent edits. Lease overlay scope and neutral scope distinct, do not optimize redirect-only or paused targets as content.
- Version snapshot before each publish, sanitize and render preview with same manifest, crawl known URLs, validate canonical/sitemap, noindex draft, link/CTA/lead route tests; atomic publish and audit, allow rollback from immutable snapshot, preserve source asset vs overlay vs client site boundaries. Restore authorized revision only, not a previous renter's branding. 
- Experiment log: baseline fixed before change, target pages/queries/version, one significant experiment per scope, compare after min 28 finalized days or appropriate minimum volume configured, season/weather/control where available. Low sample = inconclusive, not wins. Report qualified leads, sold leads, accepted provider rates, net contribution (paid revenue minus refunds, ad/API attributable costs, direct fulfillment), not vanity ranks. Don't assert causation or guarantees. Mark redirect periods/lease identity changes, exclude from comparable experiments; retain/revise/revert via decision and authorized publication, no uncontrolled daily rewrites.

## 10. Routes/API contracts

Use CI4 explicit routes, HTML GET/read, POST mutations, existing JSON response pattern; CSRF on authenticated/browser form writes, rate/honeypot for public, signed webhook exception only, staff cap and entity ownership per request, not menu visibility. All opaque IDs/tokens cryptographically random as appropriate; integer IDs are never auth. Use 404 for cross-tenant, 409 conflict/stale state, 422 validation, 429 throttled, 503 paused integration. New routes register before legacy catch-all; explicit host-specific route groups.

| Surface | Routes (planned) |
|---|---|
| Root marketing | GET /, /services, /growth, /website-builder, /pricing (preserve old redirect/anchor contract or 301 to corresponding section), /templates, /custom, /create/*, /checkout/* |
| Staff research | GET /staff/markets, /staff/markets/{id}, /staff/research; POST /staff/research/run, /schedule, /cancel, /staff/markets/{id}/review, /evidence |
| Staff asset | GET /staff/assets, /staff/assets/{id}, /preview; POST /staff/assets/create, /{id}/draft, /publish, /pause; /{id}/leases/quote, /activate, /end, /copy-offer |
| Staff provider | GET /staff/providers, /staff/providers/{id}; POST /staff/providers/{id}/verify, /coverage, /suspend; candidate conversion links back to CRM |
| Staff leads | GET /staff/consumer-leads, /{id}; POST /{id}/qualify, /invalidate, /route, /dispute (under same group) |
| Staff SEO/commerce | GET /staff/growth-seo, /targets/{id}, /staff/growth-orders; POST scoped /recommendations/{id}/approve, /reject, /publish, /rollback, /experiments/{id}/decision; /staff/growth-orders/{id}/refund-review; /staff/growth-catalog save/activate (admin) |
| Account | GET/POST /account/provider (onboarding/coverage); GET /account/marketplace, /purchases/{id}; POST /account/marketplace/{id}/reserve, /dispute; GET /account/rentals, /rentals/{id}; POST /rentals/{id}/brand, /copy-request; GET /account/growth-seo, /{target}; POST /account/growth-seo/{target}/settings, /approve; GET /account/growth-orders |
| Commerce | GET /growth/offer/{token}; POST /growth/offer/{token}/checkout; GET /growth/checkout/status/{token}; existing POST /stripe/webhook |
| Asset host | GET /, explicitly resolved approved pages, /robots.txt, /sitemap.xml; POST /api/market-leads/request (host-derived asset; no user-supplied ownership), GET safe request-confirmation; no root admin/login/legacy shop/booking endpoints on assets |
 
Use a host-aware routing service before existing customer host handling; route match knows host class and controller rechecks registry. Never expose an account session cookie to arbitrary custom-domain hosts; session scope root only, protect preview via expiring tokens. Do not use redirect lease for POST requests: return proper error.

## 11. Security, grants and operational reliability

Keep existing role enum (admin, va, user). Add capabilities (strings <= staff_capabilities.capability VARCHAR(40)): markets.view/research/review; research.manage_schedules; assets.view/edit/publish/lease; providers.view/verify; consumer_leads.view/qualify/route; growth_orders.view/manage/refund; growth_seo.view/propose/approve/publish; growth_catalog.manage. Grant only specific scopes; Muse defaults research, assigned sales/preview, proposal and provider prospect discovery; not billing, secret access, raw lead dump, budget raises, publish/lease/refund, broad account access. Staff assignments scoped by market/asset/prospect/production; admin can approve, capability revocation immediate. Provider role is profile entitlement for existing user, not a new auth role. Ownership checks for all objects; lease overlay rights checked current paid term each read/write. 
- Treat consumer PII as restricted, field encryption where appropriate, private files outside public web root, no plaintext API tokens, logs/outbox payload only opaque IDs. Access events and audit staff/consent/lead reveals; prevent export to SEO/AI. Retention configurable with documented policy, withdrawal and privacy workflow, restricted provider historic records; preserve financial records lawfully without unnecessary contact values. Data sharing expressly disclosed and recorded before disclosure; no artificial addresses/GBP, no platform bypass.
- Safe content validation (XSS escaping, allowlisted blocks/links, MIME-sniff/reencode uploads, signed private evidence access); external research URL fetch SSRF protection (HTTPS allowlist, no internal/IP redirects, DNS checks/timeouts), exact provider redirect verification/expiry. No unreviewed legal terms; use existing versioned documents, cancellation/renewal and consent records, legal review before live commerce.
- Observe API requests and reserve budget atomically per integration/day/month using jobs and usage ledger; bounded worker lease, retries exponential+jitter, dead-letter and alert; no long cron overlap. Example cadence: dispatch every 5 min; workers bounded to hosting limit; leases/holds/reconciliation every 5 min; imports daily; monitor API quotas & errors; schedule per config. Idempotency key unique per logical job/date/target; lock claim via transaction with supported DB locking; stale recovery. Use outbox after DB commits; retries dedupe. Liveness existing /health, staff readiness checks for DNS/TLS, DB, disk, cron lag, queue, integrations, Stripe, legal docs. Metrics by market, asset/mode, provider, target, not all users combined. Cost budgets hard caps, alerts, kill switches for research/growth/lead marketplace/lease routing/SEO publishing. 
- Do not execute production migrations blindly. Snapshot/backup with tested restore, preflight real schema, staging dry-run, forward additive migrations, backwards compatible code rollout, seed disabled flags and smoke first; roll back app/flags without dropping new paid data. Existing clients and billing must not regress even if no active clients reported. No deployment secrets or raw prod DB in Git. See TASKS.md and existing docs/funnel-release-runbook.md.

## 12. Data contract

SCHEMA.md contains the exact new DDL and additive changes, not a replacement for historical migration files. Explicit FK signedness: existing users, user_templates, templates, leads, site_drafts are signed INT as observed; new aggregate IDs BIGINT UNSIGNED. Verify live schema drift and resolve before constraints. Financial ledger and consent history are retained, no cascade deletes across commercial data. Existing customer content remains user_templates.content/draft_content; assets use neutral content and lease overlays; SEO versions are immutable snapshots, not another writable site document store. Keep CRM prospect records, consumer lead records and provider accounts isolated. All dates UTC in storage, display local market timezone and contract timezone/explicit dates. No false demo data. 

---

# Active Amendments (post-v1, owner-approved)

*Amendment set A1 — 2026-12-25, owner-directed revision + five refinements. Where these conflict with v1 text, the amendment governs.*

## A1.1 Scoring model extension
Market evaluation uses three independent evidence-backed scores — Market Opportunity, SEO Opportunity, Monetization Opportunity — combined into a configurable composite (initial weights 40/30/30, stored per-computation for reproducibility). The v1 six-criterion market score and keyword difficulty scoring are preserved as inputs, not replaced.

## A1.2 Asset lifecycle measurement
Every digital asset (market asset, high-ticket customer site, self-service site where attributable) has independently tracked revenue, expenses, qualified leads, conversions, profitability, and performance history (`asset_performance_daily`, `asset_lifecycle_events` — see SCHEMA amendments). Dashboards prioritize leads/conversions/profit over vanity metrics.

## A1.3 Growth Work Queue (refinement R2)
A prioritized work queue (`growth_work_items`) ships its foundation in Phase 2 inside the existing staff layout — Muse is operational throughout the implementation lifecycle. Item types extend per phase: market validation/evidence verification/sourcing (P2), provider recruitment (P4), consumer lead matching (P5), high-ticket sales tasks (P6), rental management/renewals/copy sales (P7), SEO/CRO recommendations (P8). It reuses staff capabilities, assignments, audit patterns, and CRM workflows. The complete visual redesign remains in Phase 9.

## A1.4 Operating budget controls (refinement R1)
Beyond API budgets: configurable company-wide, per-market, and per-asset operating budgets (`growth_operating_budgets` + append-only `growth_budget_events`) spanning research, AI generation, SEO monitoring, advertising, labor, and other attributable expenses. Behavior: configurable limits, threshold notifications, automatic pause of controllable automated spending at pause threshold, owner-authorized overrides with actor+reason audit. The system never auto-initiates advertising campaigns and never auto-increases budgets — increases are human decisions.

## A1.5 Conversion rate optimization (refinement R3)
Phase 8 expands to SEO + CRO. The measurable funnel per asset/site: search impressions → visits → CTA interactions → form starts → form submissions → qualified leads → purchased leads → confirmed customer outcomes (where authorized/available). CRO recommendations (headlines, CTAs, layouts, mobile usability, form friction) reuse the SEO versioning/experiment/approval/privacy/rollback machinery via an additive `kind` discriminator — no parallel system.

## A1.6 Market expansion intelligence (refinement R4)
After a market demonstrates validated commercial success (milestone-gated), an expansion analyzer proposes comparable geographic markets using industry, demand, seasonality, competition, provider availability, demographics, and observed performance. Suggestions (`market_expansion_suggestions`) enter the existing research queue as ordinary candidates through the same evidence/scoring/approval pipeline. Never auto-publishes, never initiates spending, never activates commercial operations.

## A1.7 Monetization recommendations
`MonetizationAdvisor` produces pricing/packaging/lead-monetization/rental-term recommendations for staff review. Recommendations never automatically change contracts, prices, or billing.

## A1.8 Business validation milestones
`business_milestones` tracks evidence-backed commercial validation (first approved evidence-backed market, first qualified demand, first willingness-to-pay signal, first transaction, rental viability, SEO evidence, contribution-positive asset). Milestones govern commercial expansion but never block technical development.

## A1.9 Monetization separation invariant (restated)
A purchased website copy never conveys the KF hostname, market asset, research, leads, analytics credentials, or renter history. KF-owned assets and purchased customer copies are strictly separated at the schema and workflow level.

## A1.10 High-ticket sales journey
Complete journey: research/prospecting → personalized preview → reports → quote → hosted Stripe checkout (Checkout Sessions first, embedded only if it preserves recovery) → provisioning → production → editing → hosting → optional managed SEO. Catalog-driven pricing; no discounting surface on staff link creation (existing invariant preserved).

## A1.11 Documentation authority (refinement R5)
The v1 contract set is the versioned historical baseline. This document plus active `SCHEMA.md`/`TASKS.md` are the maintained contracts, updated at each gate. Rollout documentation and deviation logs supplement — never replace — these contracts.

## A2.1 Ownership expansion rights taxonomy (2026-12-29)
Offers must distinguish: domain registration rights, website ownership/perpetual usage rights, nonexclusive reusable template rights, third-party asset licensing, hosting subscriptions, managed-SEO subscriptions, temporary rental rights, export eligibility, and post-deployment maintenance responsibilities. Website ownership and export rights survive hosting cancellation; rentals never confer export rights without a separate copy purchase. KF retains the platform, templates, infrastructure, market assets, research, and automation.

## A2.2 Export trust boundary
Static exports render the customer's own site content through the existing renderer into portable files — no backend, no credentials. Dynamic exports use maintained, versioned, tested standalone templates and never emit the SaaS app, staff/billing surfaces, other tenants' data, credentials, or consumer lead records. Exports run on the durable job queue into private storage with HMAC-signed time-limited download links.

## A2.3 Domain boundary
Commercial domain ops (register/transfer/connect/assist) are staff-fulfilled tasks over the `growth_domains` registry; `DomainProvisioner` remains the DNS attach layer. `kf_retained` and market-asset hosts are structurally non-transferable. Registrar APIs are a later adapter behind the same task queue.
