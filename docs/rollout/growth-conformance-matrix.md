# Growth Platform — Conformance Matrix

*Every contract MUST, owner-improvement row, and refinement row with status. Updated each phase. Legend: ✅ verified · 🔨 in progress · ⬜ pending · ⚠️ deviation (see growth-assumptions.md) · 🔒 owner gate.*

## A. Contract v1 core MUSTs (ARCHITECTURE/SCHEMA/TASKS)

| # | Requirement | Phase | Status |
|---|---|---|---|
| C1 | One existing CI4 app extended; no parallel platform | all | ✅ baseline verified |
| C2 | Three lanes isolated: KF market assets / customer high-ticket / self-service builder | 3–7 | ✅ market assets serve only via wildcard dispatch on their own hosts (lease overlay/redirect are serving modes, never ownership); high-ticket provisions independent user_templates/sites; builder lane untouched — cross-lane leakage proven in P7 tests |
| C3 | Additive-only schema; no destructive rollback of paid data | all | ✅ P0 audit confirms additive path viable |
| C4 | Evidence timestamped, source-backed, confidence-aware, geo-accurate, seasonally contextual, explicit unknowns | 2+ | ✅ research_evidence carries source+run+timestamps+confidence; adapter failures record honest partial runs, never fabricated zero-demand (P2.2b tests) |
| C5 | No fake data/reviews/GBP/demand/rankings/testimonials; unknown stays unknown | all | ✅ rule adopted; enforcement tests P2+ |
| C6 | Mock/fixture evidence excluded from real-market publication decisions | 2 | ✅ fixture/synthetic rows excluded from approval floor (P2.8 commit) |
| C7 | host_claims collision-safe registry; backfill bounded/resumable | 1–3 | ✅ bounded backfill migration (P1.7); concurrent claim = exactly one winner, reserved names protected, rented labels refuse release (P3/P7 tests) |
| C8 | Wildcard dispatch; unapproved asset never public; noindex previews | 3 | 🔨 code shipped: subdomainDispatch serves only published assets, 404 unknown/reserved hosts, noindex previews; owner DNS/TLS wildcard provisioning pending |
| C9 | Consumer-lead consent + disclosure recording; field-level encryption of contact envelope; retention purge | 5 | ✅ encrypted contact envelope, consent_event binding, withdrawal suppresses disclosure, scoped staff inbox, retention purge (P5 tests) |
| C10 | Exclusive lead sale first; locking; immutable assignment once disclosed | 6 | ✅ FOR UPDATE reservation, one in-flight order/lead, never relist after disclosure — GrowthCommerceTest 23t green |
| C11 | Stripe idempotent webhooks keyed by event id; durable paid-before-fulfillment recovery incl. replay | 1/6 | ✅ typed growth dispatcher inside existing webhook; claim/retry/dead-letter + replay-tested |
| C12 | Money integer cents/micros; immutable snapshots; append-only ledger | all | ✅ rule adopted |
| C13 | Jobs/outbox: bounded lease, exp-backoff+jitter, dead-letter, no cron overlap, atomic budget reserve | 1–2 | ✅ JobQueue/Outbox/ApiBudget on durable rows; lock_token+bounded locked_until, exp-backoff, dead-letter, reconcile sweep; true-concurrency tests on real MariaDB (P1.8/1.9) |
| C14 | SEO versions immutable; CAS publish; rollback; experiments ≥28 days; no causal overclaiming | 8 | ✅ immutable seo_page_versions (UNIQUE target+revision, rollback = new revision never rewrite); CAS on base revision + live content hash; prohibited patches auto-rejected; experiments CHECK minimum_days>=28, inconclusive under impression floor, human-only decisions (GrowthSeoTest 16t green) |
| C15 | No new automatic renewals except opted-in monthly SEO | 6/8 | ✅ leases have no renewal path at all — renewal = new staff quote (GrowthLeases.php); managed_seo is the only subscription-mode checkout (stripe_subscription_id + invoice.paid/subscription.deleted entitlement tracking); autopublish needs explicit recorded opt-in |
| C16 | Pre-migration: snapshot + tested restore + staging dry-run + backward-compatible rollout | 1 | ✅ P1.5/1.6 rehearsal record committed (d66518e); additive migrations verified against MariaDB 10.11 |
| C17 | Existing clients/billing/builder/auth never regress | all | ✅ baseline tests green guard |
| C18 | No secrets in repo/docs/AI output; rotation of exposed creds | all | ⚠️ rotation checklist pending owner action |
| C19 | UTC storage in new tables; local display | all | ✅ rule adopted |
| C20 | Readiness checks extended: DNS/TLS/DB/disk/cron/queue/integrations/Stripe/legal | 10 | 🔨 growth:ops covers jobs/outbox/webhooks/orders/leads/capacity/leases/SEO/SLA; existing readiness:check covers schema/webhooks/compliance (Grade A); DNS/TLS/cron lag checks pending infra |

## B. Owner improvement rows (11 areas)

| # | Requirement | Phase | Status |
|---|---|---|---|
| O1 | Three independent evidence-backed scores + configurable 40/30/30 composite, inputs snapshotted | 2 | ✅ SEO/monetization/composite scoring with snapshotted inputs + versioned weights (P2.8, 24 tests) |
| O2 | Per-asset revenue/expense/leads/conversions/profitability lifecycle | 1 schema, 6+ data | 🔨 schema S1.2/1.3 committed to docs |
| O3 | Prioritized Muse Growth Work Queue in staff portal/CRM/assignments/audit/production workflows | 2+ | ✅ WorkQueue service + /staff/growth/work UI (T1.4), converging items, priority+SLA, audit transitions; types extended through P8 (seo/cro/copy_sale/renewal) |
| O4 | Complete high-ticket journey incl. hosted checkout, provisioning, production, editing, hosting, managed SEO | 6 | 🔨 quote→offer→hosted checkout→provisioning+production task implemented; live E2E + owner gate pending |
| O5 | Exclusive leads; 3/6/12 rentals; verified 302 redirects; independent copy purchases; strict KF/customer separation | 6/7 | ✅ exclusive leads (P6); branded+redirect leases w/ request-time expiry, cross-tenant A/B leakage proven (GrowthLeasingTest 20t green); sanitized independent copy drafts; rented host labels refuse release. Deviations: redirect ownership proof = verified profile-domain match (no DNS/file check); provider copy-request button deferred (staff-issued only) |
| O6 | Continuous SEO measurement + controlled improvements + no unsupported causal claims | 8 | 🔨 targets on publish + managed sites; keyword targets from research market_keywords only; rank obs distinguish not_found/unknown/error; dimension-hash metric dedupe + finalized immutability; baseline audits w/ honest unknown states; propose→approve→CAS-apply→rollback pipeline (staff + customer approval for sites); ≥28d experiments w/ inconclusive floor + human decisions; staff /staff/growth/seo dashboard; growth:seo sweep. Remaining: verified external connections (GSC/GA4/rank/PageSpeed adapters return honest unconfigured today) + owner-authorized real target |
| O7 | Monetization recommendations never auto-applied to contracts/prices | 8.5 | ✅ MonetizationAdvisor review-only — no apply path exists (structural test); regeneration supersedes, stale proposals expire (P8.5) |
| O8 | Public/staff/customer UI-UX redesign preserving existing accounts/subscriptions/editing/builder/legacy | 9 | 🔨 public surface repositioned: B2B-primary home + /growth + /services + /website-builder, shared accessible mobile nav across all marketing pages, sitemap updated, legacy routes preserved, no unpublished purchasables; staff nav already pipeline-ordered; account nav entitlement-gated; growth-ops Academy module added; remaining gate: owner staging sign-off + Playwright/a11y sweep |
| O9 | SSD-only test DB; 64-error root cause; fresh-install + upgrade validation; durable webhooks; flags on/off staging tests; hosted checkout first; accurate encryption terminology; prod compat checks; credential rotation; production protections preserved | 0–1 | 🔨 SSD ✅, root cause ✅, fresh-install defects found+fix queued, rest in P1 sequence; P10 evidence: full suite 717t/22768a green on MariaDB 10.11, readiness:check Grade A (19 pass/0 fail/8 skipped), migrate:status all applied, growth:ops daily health-check command added (12 checks, exit 1 on warn — caught 4 orphaned jobs on first run); deferred to owner/infra: staging isolation, backups/RPO-RTO, cron/SMTP/TLS/DNS, credential rotation, live Stripe, pilot |
| O10 | Business-validation milestones govern commercial expansion, never block technical work | 1 schema, 9 dash | ✅ business_milestones live: computable metrics evaluate from real rows, human verify() opens gates, expansion acceptance refused without verified 'expansion_ready' gate (GrowthExpansionTest 6t green); staff dashboard at /staff/growth/expansion |
| O11 | Rollout docs + conformance matrix + assumptions/deviations maintained | all | 🔨 this document set |

## B2. Domain & website ownership expansion (T2, 2026-12-29)

| # | Requirement | Phase | Status |
|---|---|---|---|
| X1 | Domain products: connect / assisted purchase / new registration / approved transfer of independently-registered KF domains; customer preferred registrant + delegated KF mgmt; staff-manual first, API-ready tasks | 8.6 | ✅ `growth_domains` registry (owner_type incl. kf_transferable/kf_retained, registrant=customer, delegated_mgmt) + `domain_fulfillment_tasks` queue + DomainService; staff /staff/growth/domains (list-transferable, complete/block tasks); GrowthDomainsTest 8t/49a green |
| X2 | kfdigitals.com + all KF market-asset subdomains never sellable/transferable | 8.6 | ✅ `isRetainedHost` blocks *.kfdigitals.com AND any host_claims market_asset label — tested against a real claimed asset host |
| X3 | No new free kfdigitals.com customer addresses; DIY publish requires connected/purchased domain; grandfather existing | 8.6 | ✅ saveEngineSelection + saveAddress (legacy) enforce domain on every plan; `site_drafts.address_kind` distinguishes domain drafts from grandfathered paths; DomainProvisioner attaches domains on any tier (free-tier premium-attach path); previews stay unlisted/noindex |
| X4 | Domain purchase bundles 3 months comp hosting; hosting independent of website ownership | 8.6 | ✅ `hosting_package` + `domain_registration` offer purposes; paid domain_registration creates registry row + register task + `hosting_entitlements` comp_until=+3mo (GrowthDomainsTest); standalone hosting_package grants entitlement w/o comp |
| X5 | Independent website purchase w/ export rights (static first, dynamic later); exports survive hosting cancel; leases never confer export | 8.7/8.9 | ✅ static + dynamic shipped: eligibility = fulfilled website_package/site_copy → fulfilled_site_id (leases proven excluded); static = portable HTML/CSS/media + robots+sitemap+README+compat-report; php = DynamicExportService on versioned app/ExportTemplates/php-site/v1 skeleton (DB-served pages, working contact.php→contact_messages, password-gated admin inbox, schema+seed+config.example+README); php gated to website_package orders (site_copy static-only); owner-gated 7-day downloads at /account/downloads w/ kind selector; export.generate job dispatches by kind; skeleton validated via clean-env deploy test (real MySQL import + php -S + live page/contact/admin roundtrip); GrowthExportsTest 6t/95a green |
| X6 | Managed SEO independent of KF hosting; external = recommendations + authorized connections, no assumed modify rights | 8.8 | ✅ `seo_targets.external_url` (unique) + SeoService::enableExternalTarget/targetForExternal/pauseExternalTarget/servingModeForTarget; acceptAutomation + SeoRecommendationService::apply refuse external ('external_target') — advisory-only, no assumed modify rights; scopeFor treats external as customer-scope revisions; ManagedSeoFulfillment honors external_url fact (rev-1 baseline); subscription-end pauses external targets; hosting cancellation preserves export rights (DomainService::cancelHosting + /account/plan cancel); GrowthSeoTest 18t/196a + GrowthDomainsTest 8t/49a green |
| X7 | Export trust boundary: no SaaS app/prod DB/research/staff/billing/credentials/other tenants/leads; versioned standalone templates only | 8.7–8.9 | ✅ static emits rendered markup only (backend script tail swapped via `static_export` render opt); php export ships ONLY the versioned skeleton — page HTML travels as escaped seed DATA (db->escape), no customer content becomes code; test asserts no CodeIgniter/App\\/kfdigitals refs in shipped PHP, placeholders-only config, no kfdigitals.com or /api/ in seed |

## C. Refinement rows (R1–R5)

| # | Requirement | Phase | Status |
|---|---|---|---|
| R1 | Operating budgets: company/market/asset scopes; categories research/AI/SEO/ads/labor/other; limits + threshold notifications + auto-pause of controllable automated spend + owner-authorized audited overrides; NEVER auto-initiate ads; NEVER auto-raise budgets | 1 schema, enforcement 2+ | 🔨 schema S1.6 committed to docs |
| R2 | Work Queue foundation in Phase 2; Muse operational throughout; incremental type extension; visual redesign in P9 | 2+ | ✅ foundation P2 (11 types through P8.5); staff UI ships with pipeline nav |
| R3 | CRO in Phase 8: full measurable funnel; evidence-backed recommendations (headlines/CTA/layout/mobile/form friction); same versioning/experiments/approvals/privacy/rollback as SEO | 8 | 🔨 server-side funnel_events (visit/cta/form_start/form_submit/qualified/purchased) w/ daily-rotating HMAC session keys — no raw IP/UA stored; serving_mode stamped per row; seo_recommendations.kind='cro' reuses identical versioning/experiments/approvals/rollback pipeline; POST /funnel-event beacon limited to client-observable stages |
| R4 | Expansion intelligence post-validated-success; comparable-market suggestions into research queue; never auto-publish/spend/activate | 8.5 | ✅ ExpansionService: suggestions only from markets w/ real traction, covered geos skipped, milestone-gated accept creates 'discovered' markets only (no publish/spend/activate — proven); MonetizationAdvisor is review-only (no apply path exists — structural test); spark growth:expansion sweep |
| R5 | Originals preserved as versioned baseline; active contracts maintained; rollout docs supplement | 1 | ✅ v1 copies md5-verified + active versions amended |

## D. Phase 0 gate items

| # | Item | Status |
|---|---|---|
| G1 | Baseline phpunit/lint/readiness verified | ✅ 412t/20610a/9err; 406 files lint clean; Grade A |
| G2 | 64-error root cause | ✅ 55 env + 9 fixture-guard defect |
| G3 | Production compatibility findings | ✅ prod=staging same instance (CRITICAL), MariaDB 10.11.20, PHP 8.3.38, credential drift, ad-hoc backups |
| G4 | Reuse opportunities documented | ✅ integration map §2 |
| G5 | Schema additions specified | ✅ S1.1–S1.11 |
| G6 | Contracts updated | ✅ active versions + amendments |
| G7 | Risks + API cost estimates + P1 sequence presented | ✅ gate presentation 2026-12-25 |
| G8 | Owner approval to proceed | ✅ implementation mode entered 2026-12-25 |

## E. Known deviations (detail in growth-assumptions.md)

| # | Deviation | Status |
|---|---|---|
| D1 | Row-count volumes deferred to P1.6 snapshot rehearsal | ⚠️ open |
| D2 | `growth_work_items` new table instead of reusing `production_tasks` | ✅ justified in S1.11 |
| D3 | Local engine MySQL 26 vs production MariaDB 10.11 — pending P1.5 correction | ✅ dev MariaDB 10.11 on :3308 (start-dev-db.sh); all suites run against it |
| D4 | Fresh-install/seeder defects pre-existing; fixed in P1.2 rather than left | ✅ fixed in 24e6308 |
