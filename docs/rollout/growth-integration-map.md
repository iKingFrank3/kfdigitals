# Growth Platform — Integration Map

*Phase 0/1 deliverable. How the growth platform integrates with the existing CI4 application. Every reuse decision verified against code and operational docs. Active contract authority: `docs/growth/{ARCHITECTURE,SCHEMA,TASKS}.md`.*

## 1. Environment topology (P1.4 isolation completed 2026-12-25)

| Environment | Reality today | Notes |
|---|---|---|
| Local dev | PHP 8.5.4, CI4 4.7.5, SSD-backed **MariaDB 10.11.20** at 127.0.0.1:3308 (datadir on SSD volume, user kfd_dev), DBs kfd_dev + kfd_growth_test; fresh install + full suite verified green (417 tests). Old MySQL instance on 3307 retired, env backup kept locally | Exact production engine match — P1.5 done |
| Staging `new.kfdigitals.com` (+ wildcard `*.new.kfdigitals.com`) | **Isolated** — app at `~/new.kfdigitals.com`, own `.env` (baseURL `https://new.kfdigitals.com/`), own database copy `kfdigita_hankhome_staging` (74 tables, full copy of live data as of 2026-12-25); **no cron jobs** point at it, so no automatic outbound email/nudges | Deploys via `./deploy-staging.sh` affect only staging. Residual risk: copy contains real customer PII — manual sends from staging admin could still reach real customers; treat staging data as sensitive |
| Production `kfdigitals.com` | **Isolated** — app copy at `~/prod-app` (exact copy of the pre-split application), `~/public_html` symlink → `~/prod-app/public`, live database `kfdigita_hankhome_stg` (misleading name — it IS the production DB; renaming is a future owner-gated decision), 3 production cron workloads (`funnel:nudge`, `domains:process`, `compliance:renewal-scan`) run from `~/prod-app/spark` | **No production deploy script exists** — deploying to production is a deliberate manual act pending owner-gated process; growth flags OFF throughout |

P1.4 verification evidence: both `/health` endpoints report `db: up` post-split; production `/`, `/login`, `/templates`, `/health` all 200; wildcard vhost reaches the app. Rollback artifacts preserved on server: `~/new.kfdigitals.com/.env.bak-isolation-20261225`, `~/crontab.bak-isolation-20261225`.

**Operational gotcha discovered during P1.4**: LiteSpeed traverses docroots as `nobody` via group ownership (`drwxr-x--- kfdigita:nobody` on the original app dir). `cp -a` cannot preserve the `nobody` group for a non-root user, so a copied app tree must `chmod 711` its top-level directory and `public/` — otherwise every web request 500s while CLI works fine.

Server access: SSH key auth via `.env.deploy` (gitignored). Production queries: read-only aggregates only; secrets never leave the server (server-side parsing, never echoed).

## 2. Existing systems reused (verified)

| Existing system | Growth usage | Evidence |
|---|---|---|
| Staff capabilities (`staff_capabilities`, `StaffCapabilities` registry, `staff:cap:` filter args) | Growth capabilities added to the same registry (`markets.*`, `assets.*`, `providers.*`, `growth_orders.*`, `growth_seo.*`, `growth_catalog.manage`); revocation-per-request invariant preserved | `docs/va-operations.md` §capability model |
| `staff_audit` + `StaffBase::audit()` | All growth staff state changes audited through the same pattern | va-operations.md |
| `va_user_assignments`-style scoping | Market/asset-scoped assignments (`market_staff_assignments` per contract) follow the same ownership+assignment composition rule | va-operations.md §scoped editing |
| CRM lead lifecycle (`leads`, `lead_interactions`, owner_va_id) | Provider prospecting and high-ticket sales flow through existing statuses/interactions; growth entities stay isolated from consumer leads | va-operations.md §lead lifecycle |
| `production_tasks` | **Unchanged** — remains customer-site-build fulfillment. NOT reused for growth queue (see deviations) | va-operations.md §production queue |
| `stripe_events` claim/rollback + unique event_id | Growth webhook dispatcher plugs into the same durable table; paid-before-fulfillment recovery preserved | `readiness:check` ops.webhook_recovery PASS |
| `CheckoutController` hosted checkout | Growth commerce reuses Stripe Checkout Sessions hosted flow first | README, funnel runbook |
| Template engine (`app/Templates/*`, Themes, Sections) | Neutral market-asset rendering reuses manifest/preset/variant machinery with `demo` flag semantics | memory-verified engine architecture |
| Compliance module (9 tables, consent evidence, suppression) | Consumer-lead consent uses the same append-only consent/suppression infrastructure; no fabricated consent | `docs/SAAS_COMPLIANCE.md` |
| `growth_api_budgets`/`growth_api_usage` contract design | Extended (not duplicated) by `growth_operating_budgets` for company/market/asset operating spend | SCHEMA v1 + S1.6 |
| `seo_recommendations`/`seo_experiments` contract machinery | CRO reuses with additive `kind` column — same versioning/approval/experiment/rollback invariants | S1.10 |

## 3. New systems introduced (additive only)

| System | Tables | Phase |
|---|---|---|
| Market research + three-score intelligence | contract v1 research set + `market_composite_scores` (S1.1) | 2 |
| Growth Work Queue | `growth_work_items` (S1.7) | 2 foundation, extended per phase |
| Market assets + host registry | contract v1 `market_assets`, `host_claims` | 3 |
| Providers + consumer demand | contract v1 provider/consumer-lead sets | 4/5 |
| Growth commerce + leasing | contract v1 catalog/offers/orders/leases | 6/7 |
| Asset lifecycle measurement | `asset_performance_daily`, `asset_lifecycle_events` (S1.2/1.3) | 1 schema, 6+ data |
| Operating budgets | `growth_operating_budgets`, `growth_budget_events` (S1.6) | 1 schema, enforcement P2+ |
| SEO + CRO | contract v1 seo set + `growth_funnel_events` (S1.8) + `kind` columns (S1.10) | 8 |
| Monetization + expansion | `monetization_recommendations` (S1.4), `market_expansion_suggestions` (S1.9) | 8.5 |
| Milestones | `business_milestones` (S1.5) | 1 schema, dashboard P9 |

## 4. Data isolation boundaries

- `user_templates.content/draft_content` remains the only customer-site document store; market assets use neutral content tables; lease overlays are separate; SEO versions are immutable snapshots. No mutable duplicate content.
- Consumer leads, CRM prospect leads, and provider accounts are isolated record sets — never joined across tenants in reads exposed to providers.
- A `site_copy` purchase never includes: KF hostname, market asset linkage, research, consumer leads, analytics credentials, renter history.
- `growth_work_items.payload_json` holds opaque IDs only — no PII.

## 5. Deployment paths

- `./deploy-staging.sh` — deploys ONLY to isolated staging since P1.4 (own docroot, own .env, own database copy). Safe for iterative growth verification including flags ON.
- Production deploy: manual owner-approved act — no script exists yet (P1.4 note). First rehearsal completed 2026-12-25 — see `backup-restore-rehearsal.md`; snapshot at `~/backups/` on server.

## 6. Credential/rotation register

| Item | State | Action |
|---|---|---|
| `.env` DB user `kfdigita_huncho-mani` | Access denied via direct probe while app healthy — drift or host-scoped grant | Audit + rotate before P1 migration rehearsal |
| `login.md` / `Access copy.md` contents | Treated as exposed | Owner rotation checklist (P1) |
| Stripe keys | Test keys only until P6 owner gate | Live keys entered server-side only, never in repo/docs/AI output |
| Server plaintext SQL dumps | Unencrypted backups in home dir | Move/encrypt + verified restore procedure |
