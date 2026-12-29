> **ACTIVE MAINTAINED VERSION** — updated at each owner gate per refinement R5. The byte-for-byte original is preserved at `docs/growth/contract/v1/TASKS.md` (md5 verified). Amendments approved after v1 are listed in the **Active Amendments** section appended at the end of this document; where amendments conflict with v1 text, the amendment governs.

# KF Digitals — Demand-Driven Website & Market Asset Platform
## Implementation roadmap | Devin SWE 2.1

**Instructions:** Execute ARCHITECTURE.md and SCHEMA.md in conjunction with this checklist, on a feature branch of the existing repository. Baseline main commit `460b27b67460435fc3c216c69b69755e38a8d814`; reconcile drift before changes. Do not reinitialize the repo, replace CI4, create a second account system, change the production DB blindly, or remove the self-service path. Implement in small reviewable commits. No phase is complete until its acceptance gate passes. Update this checklist with commit/test evidence and blockers. All flags default OFF; do not publish/release or create a paid live order without owner approval. Test only synthetic data, test-mode Stripe and authorized integrations.

## Phase 0 — Baseline and release safety

- [ ] Read existing README, .devin/workflows, deploy-staging.sh, app/Config/Routes.php, models/controllers/services cited in ARCHITECTURE.md, docs/funnel-release-runbook.md, docs/muse-va-runbook.md, docs/customer-portal.md and docs/SAAS_COMPLIANCE.md.
- [ ] Record current commit, exact PHP/DB versions, current schema/migrations, current route list/host routing, existing templates, username validations, account role grants, plan types, Stripe product mapping and webhook behavior. Confirm migration target and FK types including users, user_templates, templates, industries, leads, site_drafts, legal acceptance and consent tables. Flag differences; no silent coercion.
- [ ] Establish sanitized staging DB, test keys, actual hostnames/TLS, staging email capture, worker permissions. Snapshot production schema/records with secure access; verify restore on isolated environment and record RPO/RTO. Check owner-reported no active clients against live aggregate counts; protect dormant and active accounts/paid orders equally. Never send production customer or Stripe secrets to AI.
- [ ] Establish baseline: composer install, npm ci, npm run build:css, PHP lint, php spark migrate:status, vendor/bin/phpunit --no-coverage, php spark readiness:check, Playwright desktop/mobile. Record known broken tests separately; fix critical regressions before proceeding, do not delete or weaken assertions.
- [ ] Resolve prior credential rotation items recorded in repo runbook (confirm owner has rotated), review deployment and secret exposure; sanitize configuration, not committed secrets.
- [ ] Review webhook retry issue in older repo runbook against current CheckoutController (current code deletes claim when processing throws; still test crash/partial fulfillment paths). Preserve that legacy behavior, add the exact growth processing columns in SCHEMA.md integrated with existing stripe_events, not a second webhook endpoint; prove recovery without duplicate billing/user/sites. Capture a durable paid-before-fulfillment record and replay fulfillment safely. On rollback, route growth event types safely or keep narrow compatibility handler active; never let legacy provisioning interpret a growth order as a draft checkout.
- [ ] Add Growth config/environment examples, default-disabled independent flags: growth_marketing, growth_research, growth_asset_hosts, growth_providers, growth_lead_intake, growth_lead_sales, growth_leases, growth_checkout, growth_seo_read, growth_seo_publish, growth_seo_auto_publish. Add per-target opt-in and per-integration env/budget flags; no secrets in examples. Define fail-closed behavior for paid active leases (neutral fallback or truthful maintenance, not wrong tenant); flag off new purchases separately from honoring existing paid rights. Preserve old funnel flags.

**Gate:** baseline flows tested, known risks recorded, isolated staging available, no changed production data. Owner approves implementation assumptions listed at end.

## Phase 1 — Additive database, authorization and durable jobs

- [ ] Convert SCHEMA.md exact DDL into timestamped CI4 migrations in dependency order, including late FK additions. Verify index widths, JSON validation, FK signedness, date/CHECK compatibility against actual MariaDB/MySQL server. Add data migration and report for drift rather than dropping old tables.
- [ ] Add models/repositories with explicit field allowlists, typed enums and transaction boundaries; no uncontrolled mass assignment.
- [ ] Implement new staff capability keys within current VARCHAR(40) cap and admin assignment UI; add market_staff_assignments with entity checks. User profile entitlements, not new role/auth table. Least privilege defaults; Muse access scoped and revocable. All staff writes audited.
- [ ] Implement queued job claim/retry/deadletter/lease expiry, idempotency, outbox, budget guard incl day/month request and cost cap, and worker cancellation; Spark growth:dispatch, growth:work, growth:reconcile, growth:leases. Mock external sources first. New schema migrations may run with all flags off.
- [ ] Implement encryption/key rotation wrappers, log scrub, PII-safe error responses and audit; use existing privacy requests/suppression/consent framework.
- [ ] Add readiness checks/admin status for schema, workers, cron lag, DNS/TLS, integrations, budgets, webhook, legal documents, dead jobs, clock skew; use no secrets in status.

**Gate:** clean staging install and upgrade from baseline succeed; old app runs on upgraded DB; concurrency tests for idempotency, budget, scoped staff permissions, queue retry. Down path is code + flag rollback, not dropping paid rows.

## Phase 2 — Market discovery & keyword intelligence (staff-only)

- [ ] Implement market/service taxonomy, normalized geo IDs, city/county/ZIP/radius/metro filters and source-geo accuracy, searchable sortable market list, saved filters with schedule intervals and on-demand runs.
- [ ] Implement provider/competitor discovery plus evidence adapters (Google Places subject to terms, keyword volume/CPC provider, Census/population, rank/SERP vendor, manual evidence and first-party demand). Human-entered Facebook Marketplace/community evidence supported; no unapproved scraping, automated DM, bypass, or unsupported data reuse.
- [ ] For each observation save source link/ref, actual date/period, geo, metric unit, result state/confidence. Dedupe suppliers by business identity and coverage; count active locally serving competitors, distinguish online competitors and actual capacity. Let researchers record verified waits, appointment/refusal evidence, seasonal demand and quotes; no fictional volume, supply or rating.
- [ ] Build six-criterion score: demand 25, supply shortage 25, unmet need 20, economics 15, partner feasibility 10, growth 5. Provide documented versioned normalization for each criterion; missing remains unknown, calculate lower/upper bounds and weighted coverage; prevent weak proxy score alone from approval. Show evidence date/conflicts and organic difficulty; staff review + approval with rationale. Approval requires actual evidence of unmet need and feasible economics, not simply low supplier count. Show disqualifiers (legal restrictions, seasonality, thin demand, impossible fulfillment).
- [ ] Build keyword clusters, shared keyword opportunity scoring (intent 30, volume 25, organic difficulty 20, lead value 15, provider fit 10), source dates, estimated not guaranteed search demand. Filter by service/location/intent/volume/CPC/opportunity, select keywords for assets and SEO. Import periodic refresh, not duplicated databases.
- [ ] Build market opportunity brief view with evidence links + limitations + filtered/shareable sanitized report for Muse; track research pipeline conversion and source costs, not just market count.
- [ ] Connect market business candidates to existing CRM and assignment. Researcher scopes can create/annotate proposals but cannot activate commerce/publish. Add training module on evidence-based market decisions.
- [ ] Implement safe job schedules: configurable cadence, dry-run result, queue retries, source budget controls, reschedule/cancel, no cron overlap or redundant API calls.

**Gate:** on-demand and scheduled runs converge on same idempotent records; partial/error data visible and not counted zero. Two synthetic markets with same demand but different supply/capacity produce explainable review results; one unsupported candidate rejected; a reviewer can approve only supported scores. Staff can search by geography/service. Test manual and API source dedupe. Owner reviews sample actual research with authorized APIs before asset launch.

## Phase 3 — Host registry, market assets and initial public experience

- [ ] Implement host normalization/claim registry and collision audit/backfill for all current usernames (incl dormant), system/infrastructure subdomains, host/path reservations. Identify existing conflicting root routes and labels before adding reserved routes. Preserve existing customer custom domains and /username behavior; transaction-safe registration and username update.
- [ ] Staging wildcard DNS/TLS + allowlisted trusted proxy configuration; prove unknown hosts 404, root host/staff/account cannot leak through market host, no trust of uncontrolled forwarded headers, canonical URL derived from registered host.
- [ ] Introduce MarketAssetPublisher with per-market template selection and draft/publish/preview/revisions; existing TemplateRenderer, manifest schema and sanitized blocks. Build market neutral template, safe service/geo content pages, conditional availability form; don't force a specific niche design. Publish only with market approval and staff capability, verified factual content and correct service area. No fake contact provider, business address, badges, reviews, map pin or GBP.
- [ ] Build staff portfolio/assets view: market, hostname, state, approval, source template, keyword inventory, neutral content draft, secure preview, mode, future lease status, metrics unavailable state. Isolate content from customer user_templates.
- [ ] Host routes: /, allowed editorial pages, robots.txt, sitemap.xml, private preview noindex, neutral fallback, /api/market-leads/request remains off until Phase 5; no open redirects, stale tenant cache or unchecked host injection.
- [ ] Add snapshot/CAS helpers for immutable content versions and manual rollback; initialize seo_targets and initial versions for assets. Build neutral service page with actionable, truthful local content and no phantom leads.

**Gate:** collision + concurrent claim tests, legacy route and customer site regression, separate asset render, mobile/a11y, preview noindex, canonical/sitemap correct; unapproved asset never publicly visible. Staff publish audit. Verify approved pages stay usable without Google Business Profile.

## Phase 4 — Provider supply and account onboarding

- [ ] Use /account login/register and existing user id. Create provider profile, market coverage with ZIP/radius, explicit service capacity, verification status, business/credentials, terms, contact and permission. Admin verification queue with staff scopes; provider approval cannot set self approved.
- [ ] Build provider directory/CRM linking from discovered market_businesses to real verified user account; Muse can search provider prospects by location/service, manually add authorized sources, reach out via existing approved CRM channels and record opt-outs; no bulk platform bypass. Verify identity, real service footprint, credential requirements based on service, freshness/expiry of capacity.
- [ ] Add capacity eligibility and provider matching (coverage/service/availability/capacity remaining/verified credentials), lead price and max daily quantity, stale/suspended provider handling. No leads disclosed to pending/suspended/unavailable providers.
- [ ] Build provider sections in existing account: onboarding, eligibility, coverage and capacity settings, marketplace empty states, orders/rentals entry points exposed only by entitlement. Account customer with no provider profile retains every existing website-builder feature.
- [ ] Update privacy/terms UI and existing compliance system for referral matching and provider obligations; staff legal review (owner obtains advice), no new forms/copy representing KF as service provider or falsely promising work.

**Gate:** existing user upgrades profile without duplicate auth; invalid/expired credential blocked; coverage and capacity determine eligibility; staff cannot self-grant or inspect unrelated markets; public source profiles do not include private credentials. Negative tests for direct URLs, API and ID swapping.

## Phase 5 — Consumer demand capture and operational validation (no paid lead sales yet)

- [ ] Market asset intake form with service, city/ZIP, urgency and consent, honeypot/rate and verification as appropriate; encrypted contact, consent snapshot/log, dedupe, no exact location in public marketplace. Distinguish true available service from honest interest/waitlist when nobody verified.
- [ ] Add intake source asset, immutable source lease/mode, landing path and bounded UTM attribution; record server-side request events without passing contact data to Google/AI. Add consumer follow-up/withdrawal path and privacy deletion queue.
- [ ] Create scoped staff consumer lead inbox (separate from sales CRM and existing booking_requests), qualify, expiry/invalid reason, check matching providers, capacity-match alerts, dedupe and verification. Lead states follow ARCHITECTURE.md and SCHEMA.md; audit all contact views.
- [ ] Implement waitlist rules: capture interest with consent, find at least one eligible available provider before any commercial outreach to consumer or disclosure; receipt/verification only before provider match, expire within configurable short SLA and honor withdrawal. Communicate referral and no promise of availability.
- [ ] Build provider marketplace anonymous lead previews filtered by service/coverage/freshness/verification and only neutral qualified available lead state; hide sale action until Stripe Phase 6. Branded leads named-recipient only; do not put in open marketplace.
- [ ] Add demand validation dashboard: actual qualified unique requests, eligible providers, qualified/provider capacity gap, source costs, reasons for invalid, waitlist age, no paid lead revenue until actual payment. Establish pilot service-level, minimum evidence and lead validity policy (owner-approved).

**Gate:** synthetic available and no-provider journeys; withdrawal/duplication states; no unauthorized consumer contact access. Pilot permits low-volume neutral intake with real consent only after owner reviews site and policies. Pause acquisition when fulfillment unavailable beyond SLA. No simulated lead numbers in live portal.

## Phase 6 — Reliable commerce, high-ticket packages and exclusive lead sales

- [ ] Implement configurable inactive growth catalog and typed offers (website_package, site_copy, asset_lease, exclusive_lead, managed_seo). Seed hypothetical inactive package prices/terms from architecture; owner enables actual SKUs/pricing and written scope. Offer snapshot immutable and expiry, safe token, versioned legal acceptance and amount in cents. Preserve existing PricingService and checkout.
- [ ] Add GrowthCheckoutController using existing Stripe Checkout and webhook event signature validation, typed order metadata, idempotency, currency/amount/product/ownership matching, verified status and errors. Dedicated handling within existing webhook, not duplicated event claiming. Atomic order state, ledger/outbox and fulfillment; payment retries/sessions, duplicate and out-of-order events, reconciliation. No payment on browser success URL alone.
- [ ] Add staff growth quote workflow from existing CRM prospect/draft, preview noindex, exact package scope and hosted offer link, verified account binding. Paid website package uses extracted existing provisioning, creates independent user_templates and unique production task, existing passwordless setup and editor. Reuse existing checkout/provision services rather than new orphan accounts; retain existing legacy deposits.
- [ ] Implement exclusive per-lead purchase: transaction locks lead + provider capacity, price snapshot, reservation with configurable expiry, one order/in-flight lead, Stripe test-mode flow; revalidate capacity/freshness/consent/match on verified paid event. Only one provider gets access, record disclosure/view; refuse mismatched/late payment, refund or hold for review safely. After disclosure never relist even on refund. Expiry job releases unfulfilled hold with audit. Capture buyer history and restricted contact access.
- [ ] Build provider lead purchase details page, order status, disputes, refund-review workflow, reconciliation, billing receipts. Use original entitlements: no automatic marketplace subscriptions, pay-per-booking or territory billing in MVP.
- [ ] Test refund partial/full, duplicate, late payment, races between two buyers or admin invalidation, cancellation, webhook timeouts, after-payment worker failure; make paid events replayable even if first fulfillment fails. Respect chargeback and consent withdrawal; no data leak through notification.
- [ ] Add admin orders/reconciliation and net paid/refund reports, revenue grouped by package/lead and source, test-mode labels; no card data.

**Gate:** Stripe test keys only until commercial/legal approval; end-to-end high-ticket buyer receives own site and one production task; one lead purchased by one provider across simultaneous sessions, no duplicate users/orders/entitlements; late payment does not disclose contact. Legacy checkout, custom deposit and hosting renewals still work. Staff can recover webhook safely.

## Phase 7 — Fixed-term asset leasing, branding, redirect and template-copy purchases

- [ ] Add lease quoting/reservation under asset row lock, 3/6/12 calendar months with explicit UTC start/exclusive end + contract timezone, nonoverlap, price config, no implicit auto-renew, exact mode/contract terms/brand/process/lead inclusion/expiry. Temporary redirect only to verified HTTPS domain controlled by approved provider; branded mode recommended for organic continuity.
- [ ] Build staff lease management: reserve, verify, approve, activate after authoritative paid event and term start, preview branded overlay, monitor destination/availability, suspend/end/expire, review refund and renew via new quote. Flag pending future terms separately. Paid rights and term dates reflected in account. Provider can edit/request own branding only during active term, no neutral write rights.
- [ ] Implement request-time resolver for paid/current valid lease and authorized provider + mode. Neutral fallback at term boundary even when cron fails; revoke editor and external tracking; invalidate CDN/cache/screenshots/analytics references and no stale contact, pixels, redirect or prior overlay.
- [ ] Implement branded lease sanitized overlay, clear named provider and scope, no fake GBP, no fabricated reviews. Intake carries named-provider consent and routes exclusively to lessee within valid contracted coverage. If unavailable, waitlist/pause, do not silently disclose to successor.
- [ ] Implement 302 GET/HEAD verified redirect, root safe mapping only unless explicitly approved, destination ownership proof + expiry/health check, block HTTP/unsafe/scheme/host abuse, no raw query/PII forwarding. Canonical policy and robots ensure consistent handling for humans/bots, no promise retained rankings. No local request form while redirect mode active. Track only first-party redirect visits; external conversion only with authorization.
- [ ] Implement site_copy offers pinned to source revision/template and eligible buyer; validate licenses + strip identity/tracking/prior contacts/external links/source domain/lead data. On paid webhook create independent customer draft/site with own editor/domain. Source asset and prior search history untouched. The purchase neither ends nor extends the lease unless separately contracted and recorded.
- [ ] Add /account/rentals, renewal/request copy, term countdown, permitted branded edit, lead allocation, contract receipts; past tenant no edit access, retains authorized previously allocated contacts subject to retention and purchased independent site. New tenant never sees old leads, analytics credentials or content.
- [ ] Add expiry/renewal reminders via outbox, growth:leases reconciliation, safe no-overlap race testing and override review; no automated renewal payment. Retire assets separately and never release rented label to unrelated customer.

**Gate:** use a test-only example like yumarvrental.kfdigitals.com leased to Provider A for three months, branded and redirect in separate test cases; purchase site copy to provider's independent domain; advance clock to expiry without cron, assert neutral host + no prior brand or redirect; then lease same KF hostname to Provider B, prove no data leakage and Provider A's purchased copy still works. Concurrent overlap/duplicate quotes fail safely. Redirect/domain validation and host cookie scope pass. Prior SEO ranking observation preserved but not represented as transferable.

## Phase 8 — Live SEO measurement, shared keyword optimization and controlled improvements

- [ ] Add SEO target for each approved market asset and each opted-in managed customer site (shared user_templates identity); permission and monthly managed SEO Stripe subscription flows, entitlement tied to authoritative recurring state, cancellation independent of core website. Self-service can still use existing SeoChecker. Customer authorization and billing disclosures before subscription; ensure no duplicate active plan.
- [ ] Connect authorized Search Console property (KF domain property incl subdomains; delegated explicit client property), GA4, geo-targeted SERP vendor, PageSpeed. Check scopes and token validity, handle quota/missing data, no false claims of connected GSC based on meta tag. Never create fabricated Google Business Profiles. If provider eligible and authorizes GBP access, track separately; no verification workaround.
- [ ] Implement baseline SEO audit: index/sitemap/canonical/robots/mobile/core performance, rank by market geo/device, GSC query/page metrics, click/impression/avg position, competitor observations, internal links, local intent/keyword mapping. Distinguish rank not found from API failure, no GSC city rank claim. Schedule prioritized rank tracking every 2–3 days, weekly low priority, daily GSC/GA4 finalized metrics and weekly audits under quota.
- [ ] Reuse market_keywords and keyword_observations directly for contextual content recommendations; current site/scope page mapping, geo intent, content gaps; don't republish nearly duplicate city pages or stuff keywords. Build authorized site-specific useful editorial pages via manifest blocks, sitemap, canonical and content validation.
- [ ] Implement proposal pipeline using structured AI output or manual edit: evidence refs, keyword targets, baseline hash, permitted patch, risk, rationale. No fake facts/reviews/address, no guarantees, no autonomous brand or cross-tenant content. Protect against prompt injection in fetched pages. No API PII, no direct use of arbitrary URLs/unsafe fetch.
- [ ] Approval UI staff + customer permission for required changes, compare before/after, reject stale base version or unsaved draft; preview and safe atomic publish with immutable revision and rollback, scope lock including lease. Default all publishing manual. Allow low-risk auto-publish only after explicit opt-in and owner enable, limited verified non-substantive changes to allowed metadata/alt text and cap. New pages, substantive copy, provider/redirect/legal/CTA/routing changes, canonical, experiments never autopublish.
- [ ] Experiment log baseline frozen before change, targeted pages/queries, min 28 finalized days and configured sample floor, seasonal/context annotations, retain/revise/revert; exclude redirect/lease-change incomparable periods. Show low volume = inconclusive. Stop repeated rewrites and preserve human draft.
- [ ] SEO dashboard: per target keyword rank trend, GSC impressions/clicks/CTR, audit errors, approved changes and experiments, qualified leads, actual revenue/refunds/cost, qualified lead rate and accepted leads. Label estimates, partial/mixed attribution, API failures and stale data. Track separately organic visits vs redirect-only visits; never imply exact query-level sale attribution if unavailable.
- [ ] Test manual + scheduled reports, revoked authorization, exhausted quota, stale/conflicting edit, invalid patch, tenant boundaries, rollback scope, expired lease, CTR math and source/grain dedupe. Disable writes when redirect-only or paused.

**Gate:** staged API fixtures + at least one authorized real target when owner supplies credentials; SEO dashboard shows real or explicitly unknown data, recommendation derives from research keyword, baseline and approved edit are verifiable, rollback preserves source. No low-risk autopublish until manual pilot shows reliability. Test cancellation preserves website/hosting.

## Phase 9 — Complete KF Digitals brand/UX repositioning (release independently)

- [ ] Design root public experience with primary B2B demand-driven website and growth/SEO services, service-business focus and factual research-backed pitch. Secondary self-service website builder with clear CTA, gallery, pricing, existing funnel. No fake revenue, testimonials, guarantees, provider-facing data leak, or unsupported local business claim.
- [ ] Add/modernize /services, /growth, /website-builder; preserve /templates, /create/{code}, /checkout/{code}, /custom, old links and #pricing behavior, root SEO metadata/sitemap, accessible mobile navigation. Clear separate CTA: request growth website, explore builder, provider onboarding. No competing dead-end links.
- [ ] Redesign staff navigation and dashboard based on real role capabilities: Research -> Approved Markets -> Assets -> Leads/Provider Matching -> Sales CRM -> Production -> Growth SEO -> Orders. Work queues, next actions and audit state, contextual empty/error/loading states. Reuse Muse pipeline, assignments, Academy, reporting and existing CRM/production.
- [ ] Redesign /account, preserve login, password setup, websites, templates, editing, domains, billing, analytics, own booking/contact lead records, shop as entitled; add provider/rentals/marketplace and growth SEO, entitlement-based. Existing users don't need migration to new authentication or recreation.
- [ ] Update staff Academy/runbooks for research, validation, candidate search, provider conversion, growth website demos/offer, intake, leasing, ethical SEO, disputes, handoff to production. Give Muse narrow scoped permissions. Keep staff proposal/production flows and customer publish policy.
- [ ] Validate responsive desktop/mobile, keyboard, focus, screenreader labels, contrast, forms, empty states; rebuild Tailwind CSS from actual source files. Add Playwright journey covering navigation, real buttons, no missing forms or broken labels. Take staging screenshots, verify owner-approved branding and old page redirects.

**Gate:** owner signs off staging homepage and both portal experiences; all legacy routes usable, permissions server-enforced, self-service conversion flow passes full regression. No unpublished product displayed as purchasable. Can enable root marketing earlier with truthful implemented services only.

## Phase 10 — Production readiness, phased pilot and observability

- [ ] Extend readiness audit and integration/feature tests; include migration upgrade with data plus fresh DB; API tests with real engine (not only SQLite). Run source lint, unit, integration, e2e, a11y, security/tenant tests, webhook reconciliation against Stripe test-mode. No artifacts with customer data in Git.
- [ ] Run actual repo commands: composer install; npm ci; npm run build:css; vendor/bin/phpunit --no-coverage; php spark readiness:check --profile=production (on configured release server); existing Playwright readiness and funnel suites with correct base URLs/config; php spark migrate:status. Run new growth integration/e2e suites, report results and exit codes. Never label skipped integration as pass.
- [ ] Set backup/restore, documented migration order, deploy flags disabled, rollback to prior compatible code with --files; no destructive schema rollback. Check no old active rights exposed by flag changes. Set cron and leases retry, SMTP, TLS/renewal, DNS and health probes. Verify required credentials rotated and production/test modes isolated, no raw lead dumps.
- [ ] Owner approval gates before live money/data: finalized prices, contracts, terms, consent wording, retention/dispute policy, applicable service requirements; authorized API credentials and hard capped budget; exact production host routing/SSL; real provider readiness; Stripe live confirmation. Obtain advice as appropriate; do not assume a legal template is legal review.
- [ ] Deploy additive schema and code to staging, smoke; then production code with OFF flags. Enable research staff-only -> approved neutral asset pilot -> provider onboarding -> consented limited intake -> exclusive lead sales and high-ticket website checkout -> branded leasing -> verified redirect mode -> managed SEO read-only -> manual publishing -> optional narrow auto-publish. Enable redesigned marketing/account once staged and truthful.
- [ ] Launch one reviewed US service/market first (no guarantee Yuma RV rental is underserved — example only). Compare qualified demand vs active capacity, actual lead validity, provider acceptance/revenue, fulfillment, cost, and contribution margin. Expand only after real evidence; owner may pause or retire unprofitable markets. No automatic ad spend or mass city rollouts.
- [ ] Observe failures daily initially: webhook mismatches, queue lag/dead jobs, lead hold expiry, privacy requests, stale capacity, lease expiries, redirects, SEO connection, budget, stale content, existing client support. Add ops alerts and on-call owner. Readiness blockers or leak/payment defect = stop affected commerce and publish safe fallback, investigate and reconcile. Do not erase already paid rights.
- [ ] Define release acceptance evidence: migration log, tests, staging screenshots, sample anonymized market audit, test-mode Stripe receipts/order IDs, lease boundary proof, SEO before/after audit, budget controls, observed old route smoke, known limitations, rollback test. Deliver runbook and environment requirements, tracked next-phase issues, no unreviewed deployment.

**Gate:** existing production functionality remains available, all critical tests pass, payment and tenant isolation verified, owner authorizes each live feature flag. Launch only after evidence, not because all checkboxes are superficially marked.

## Mandatory cross-phase acceptance matrix

| Scenario | Required result |
|---|---|
| Existing legacy/self-service user (including dormant) | Same account, draft resume/preview/checkout, billing, editor, domain and /username; no forced migration. |
| Host collision and unknown host | Concurrent claim one winner; reserved names protected; 404 unknown; no session cookie cross custom-domain sites. |
| Research provider fails or missing volume | Unknown, partial run; no misleading 0 searches or auto-approved market. |
| Evidence-backed demand/supply | Score rationale, geography, period, deduped suppliers and capacity evidence; subjective six-criterion weights versioned. |
| Research/SEO keyword reuse | Same keyword_id feeds asset brief, map, localized rank and recommendation. |
| unauthorized staff/account/other provider | Denied direct URL/API/ID swap; no old renter's info in copy or exports. |
| Lead intake no providers | Truthful interest state, consent, no commercial outreach/disclosure until verified match; expire per policy. |
| Two checkout attempts on same lead | Exactly one valid reservation/paid disclosure; other denied/refund review; never resell disclosed lead. |
| Lead consent withdrawn after reservation | No disclosure; cancel/refund review, suppression and privacy events honored. |
| Fake Stripe event / wrong amount / reused receipt | Reject; no provisioning or access grant. |
| Stripe retry after fulfillment crash | Recover from durable paid state, one order/site/task/assigned lead; no duplicate money. |
| Paid high-ticket website | Existing customer onboarding, independent owned site + assigned production, correct receipt, editor usable. |
| Lease overlap/expired/suspended | No overlap; neutral fallback exactly at term end even while cron down; no old tracking/links/cache. |
| Redirect destination fails/changes | Validated HTTPS exact destination only; no PII forwarded or arbitrary open redirect; safe neutral/paused fallback. |
| Copy from leased asset | New user_templates, old hostname stays KF, no original lead/contact/analytics/previous brand leakage. |
| Subscriber cancel | End managed SEO entitlement per term; hosted website/self-service unaffected. |
| SEO stale draft or risky content | Block publish; approval and rollback; no fake reviews/GBP/keyword stuffing, no prohibited automatic edits. |
| GSC/Rank/GA4 incomplete | Correct unknown state, no double counting, no exact city GSC rank, no ranking guarantee. |
| Budget concurrency/retry | Atomic day/month cap, known or reserved unknown cost, stop new calls if budget exhausted. |
| Rollout rollback | Existing flows operational, additive tables retained, paid orders reconcile, flags independently disabled. |

## Owner decisions and safe defaults for Devin

Already selected: KF retains local market addresses; both rental styles + independent website copies; both research/scheduled and manual filters; hybrid provider discovery; US service businesses initially; initial subdomains only; managed SEO for KF and paying clients with controlled approvals; exclusive lead sale first; existing /account authentication; gather consented interest then establish an available provider before commercial contact; comprehensive UX revamp; phased production safety. No new HopSkipLeads clone.

Implementation decisions made to resolve unspecified mechanics (confirm before live): initial fixed prepaid 3/6/12 calendar-month rental, no silent renewal, only 302 verified redirects, lease includes only authorized named leads if branded, template purchase is independent copy not domain/title transfer. Website setup packages illustrative $499/$999/$1,999+, managed SEO $99–$299/month, lead price market/provider-specific and lease price admin-quoted, not price commitments. Keep high-ticket new orders prepaid, existing deposits unchanged. One asset per approved market; one provider profile per existing account; no separate provider payouts/Stripe Connect lead marketplace; no pay-per-booking/subscription lead sales until exclusive model validated. Actual qualification SLA, hold duration, pricing, source budgets and evidence threshold configurable and owner-approved before enablement. No website, ranking or lead guarantees. Legal/privacy, licensed-service requirements, Google API policy and platform permissions must be checked with applicable current rules before real customers.

---

# Active Amendments (post-v1, owner-approved)

*Amendment set T1 — 2026-12-25. Phase re-sequencing and gate additions per owner refinements R1–R5. v1 phase content otherwise unchanged.*

## T1.1 Phase 0 findings incorporated
Baseline verified 2026-12-25: phpunit 412 tests / 9 errors (55 of the original 64 were missing-dev-DB connection failures; 9 are a `PricingServiceTest` fixture-guard defect); lint clean (406 files); readiness Grade A. Three pre-existing fresh-install defects found (baseline migration FK ordering, ReferenceDataSeeder comment-chunk skipping, seed-before-migrate ordering) — fixed as Phase 1's first commit with regression tests.

## T1.2 Critical infrastructure findings
Production and staging are currently the **same instance** (`~/public_html` symlinks into `~/new.kfdigitals.com/public`): one codebase, one `.env`, one database. True isolated staging is a Phase 1 prerequisite. Server database engine is MariaDB 10.11.20 — migrations are verified against MariaDB semantics. Credential drift observed on `.env` DB user — rotation audit before migration rehearsal. Backups are ad-hoc plaintext dumps — verified-restore + RPO/RTO documentation required in Phase 1/10.

## T1.3 Phase 1 extended sequence
1. Rollout docs + active contract copies committed. 2. Fresh-install + fixture fixes. 3. True isolated staging environment. 4. MariaDB-matched local test instance. 5. Production snapshot + isolated restore rehearsal (yields row volumes, RPO/RTO evidence). 6. Additive growth migrations incl. all S1 schema amendments, host_claims backfill (bounded, resumable), capabilities, default-off flags, jobs/outbox/budget workers, growth webhook dispatcher with replay recovery tests. 7. Concurrency tests on real MariaDB; old-code-on-upgraded-DB regression check.

## T1.4 Phase 2 addition
Growth Work Queue foundation (`growth_work_items` + staff UI in existing layout) ships in Phase 2 — Muse operational from that point forward. Initial item types: market_validation, evidence_verification, sourcing_followup.

## T1.5 Phase 8 expansion
Phase 8 covers SEO **and** CRO: full-funnel event tracking (impressions → visits → CTA → form starts → submissions → qualified → purchased → confirmed outcomes), CRO recommendations reusing SEO machinery with `kind` discriminator, identical versioning/experiment/approval/rollback/privacy invariants.

## T1.6 New Phase 8.5
Monetization recommendations (review-only, never auto-applied) + market expansion intelligence (milestone-gated suggestions feeding the research queue only — never auto-publish/spend/activate).

## T1.7 Operating budgets acceptance
`growth_operating_budgets` acceptance: configurable limits per scope/category; threshold notifications; automatic pause of controllable automated spend verified by test; owner override audited; proof that no path auto-initiates advertising or raises budgets.

## T1.8 Business milestones acceptance
`business_milestones` dashboard reviewed at each gate; commercial-expansion gates reference milestone state; technical work never blocked by milestone state. 

## T2.1 Domain & website ownership expansion (2026-12-29, owner-approved)
Adds new phases 8.6–8.9. Domain products (connect existing / assisted purchase / new registration / approved transfer of independently-registered KF domains), independent website purchase with export rights, static-first export engine, hosting decoupled from website ownership, managed SEO for externally-hosted sites. Customer is preferred registrant; KF gets delegated management access. kfdigitals.com and all KF market-asset subdomains are never sellable/transferable. Existing customer subdomains are grandfathered; new DIY sites must connect or buy a domain to publish. Domain purchases bundle 3 months of comp hosting. Registrar work is staff-manual first; `domain_fulfillment_tasks` designed for later API automation.

## T2.2 DIY address policy change
`/create/{code}/address` no longer issues new free `*.kfdigitals.com` customer addresses. Publishing requires a connected or purchased domain; previews remain unlisted/noindex. Existing provisioned addresses keep resolving indefinitely (no forced migration). Marketing copy updated when the flow ships.
