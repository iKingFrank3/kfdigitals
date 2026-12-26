# Growth Platform — Assumptions, Deviations, Rollback Notes

*Phase 0/1 deliverable. Living document — updated each phase.*

## 1. Assumptions (validate before dependent phases)

| # | Assumption | Validation path | Needed by |
|---|---|---|---|
| A1 | Owner will provision wildcard DNS + TLS (`*.kfdigitals.com` + staging equivalent) | Owner action; exact steps delivered P3 | Phase 3 |
| A2 | cPanel host supports a second isolated app instance + database for true staging | Verify server-side P1.4 | Phase 1 |
| A3 | Stripe account can issue restricted test keys for P6 development | Owner confirms in Stripe dashboard | Phase 6 |
| A4 | Lead-sale legal review (licensing/TCPA/privacy per state) will be completed before commercial activation | Owner legal gate | Phase 4/5 |
| A5 | MariaDB 10.11 homebrew formula available for local SSD instance | `brew install mariadb@10.11` P1.5 | Phase 1 |
| A6 | The running production app's effective DB credentials can be re-established/rotated without downtime | cPanel audit P1.4–1.6 | Phase 1 |
| A7 | US service businesses only for pilot markets; no licensed-trade legal entanglement in pilot selection | Owner confirms market shortlist P2 gate | Phase 2 |

## 2. Deviations from contract v1

| # | Deviation | Rationale | Risk/impact |
|---|---|---|---|
| D1 | Production row-count volumes not spot-audited in P0; deferred to P1.6 snapshot/restore rehearsal | Contract itself requires full snapshot + isolated restore before any production migration; counts arrive with higher fidelity there. Spot-check SSH attempts also hit credential drift (A6) | Low — no migration happens before rehearsal |
| D2 | New `growth_work_items` table rather than reusing `production_tasks` | `production_tasks` is customer-build-specific: unique(user_id, draft_id), fixed build statuses, auto-created in webhook transaction. Growth queue needs polymorphic entities, priority scoring, SLA, claim semantics | Low — additive; production_tasks untouched |
| D3 | Local test engine is MySQL 26.10 while production is MariaDB 10.11.20 | Environment built before engine discovery | **Corrective action P1.5**: install MariaDB 10.11 on SSD; until then treat MySQL-26-only test results as provisional for migration semantics |
| D4 | Three pre-existing fresh-install defects (baseline FK ordering; seeder comment-chunk skip; seed-before-migrate ordering) fixed inside Phase 1 scope rather than filed as separate work | They block the contract's own clean-install acceptance gate; fixes are small and test-covered | None — strictly improves baseline |
| D5 | `PricingServiceTest` fixture made idempotent per-row instead of relying on empty-DB assumptions | Production-mirrored reference data legitimately contains `web-setup-fee`; the old guard only checked `chatbot` | None — test-only change |
| D6 | CRO artifacts reuse SEO tables with `kind` discriminator rather than parallel CRO tables | Refinement R3 explicitly requires same versioning/experiment/approval/privacy/rollback machinery — duplication would violate the reuse-first mandate | Low — discriminator indexed; semantics documented in SCHEMA S1.10 |
| D7 | Composite score weights stored per-row rather than in global config only | Reproducibility: historical composites must remain explainable after weight changes | None — additive columns |

## 3. Rollback notes (per layer)

| Layer | Rollback strategy |
|---|---|
| Growth migrations | Additive-only — rollback = disable flags + revert code; tables remain but inert. Never drop tables containing paid/commercial data |
| Feature flags | Each growth surface independently flag-gated; flags OFF in production by default; honoring existing paid rights must survive flag disablement (paid-rights-honoring test required) |
| Webhook dispatcher | Dispatcher failure leaves `stripe_events` rows unclaimed/processable; legacy handler path unaffected because dispatcher is additive post-commit hook |
| Jobs/outbox | Kill switch per worker type; dead-letter preserved for replay; no data loss on worker halt |
| SEO/CRO publishing | CAS + immutable versions: rollback = republish prior version hash; never edit published snapshots |
| Code | Git branch `growth/platform`, small commits, push per phase; any commit independently revertible |
| Production deploys | Owner-approved only; pre-deploy snapshot mandatory; rollback drill documented before first growth deploy |

## 4. Security posture notes

- ~~Production and staging are the same instance~~ — RESOLVED 2026-12-25 (P1.4): production serves from an isolated `~/prod-app` copy with the live database; staging uses its own `.env` and database copy `kfdigita_hankhome_staging`; no crons point at staging. Residual risks: (a) the staging copy contains real customer PII — manual email sends from staging admin could reach real customers; treat accordingly and consider sanitization as a follow-up owner decision; (b) the live production database is misleadingly named `kfdigita_hankhome_stg` — renaming is an owner-gated future decision; (c) no production deploy script exists yet — production deploys are manual, owner-gated acts.
- Plaintext SQL backups in server home directory are unencrypted and world-readable within the account — recommend relocation + encryption as part of backup hygiene work.
- `login.md`/`Access copy.md` contents treated as exposed — rotation checklist is an owner action item tracked in the integration map §6.
- No secrets may appear in any rollout doc, test fixture, log, or AI-visible output. Server-side credential handling only.
