# KF Digitals Funnel — Grade Report

Baseline: pre-M1 funnel (legacy 7-step builder + care-plan checkout).
Now: M1–M6 on `new.kfdigitals.com`. Grades are letter grades per the
rubric in `~/.windsurf/plans/funnel-grade-and-improvement-*.md`.

## Scorecard

| Category | Before | After | Evidence |
|---|---|---|---|
| 1 · Funnel blocks (stranger → live site) | **C−** — multiple silent drop-offs could strand a real lead (email save silently failing; exit-intent-only save invisible on mobile; preview collapse bug on small screens; domain address fields write-only so a revisit wiped them) | **B+** — every step has validation + honest errors; email gate validates client- and server-side; tap-friendly inline save in express; mobile preview works; city/state/zip persist discretely; expired drafts render a dedicated 410 page instead of a blank crash | `FunnelController::saveEmail`, `stepToContent` discrete keys, `express.php` stage saves, `applyPvLayout()` |
| 2 · Trust & clarity | **D** — only "from $X" ranges; no price on cards or preview; no itemization until a Stripe redirect; premium copy implied we provided a domain; mock content indistinguishable from real | **B+** — exact one-time price on every gallery card + template preview; live itemized quote (Due today / Then monthly / First-year) at both builders + order review; plan cards state outcomes; Premium says "you supply or connect it"; mock blog/shop items prefixed `Example:`; cancellation terms on checkout + success + welcome email | `PricingService::buildOrder` server-authoritative `/quote`, `gallery.php`, `template.php`, plan outcomes, `injectPreviewMocks` Example labels |
| 3 · Onboarding quality | **C** — 7 mandatory steps, many fields optional-but-implied-required; exit-intent save; mock testimonials could publish as real claims | **B** — express variant: 3 stages (basics → preview+optional → plan&launch), industry prefilled from template, optional sections collapsed, inline email save; full editor still reachable (variant A); mock content labeled | `funnel/express.php`, `?v=express` + `FEATURE_EXPRESS` + `kf_variant` cookie |
| 4 · Checkout correctness | **D+** — password + PII required *before* Stripe; client-submitted prices not revalidated; password hash stashed in draft JSON; hardcoded Stripe price IDs in legacy path | **B+** — passwordless session (`createSession` no longer accepts a password; `_pw` stash removed); every order rebuilt server-side via `PricingService::buildOrder`; inline `price_data`; free-tier line items skipped; `checkout_error` events; durable `stripe_events` dedupe | `CheckoutController::createSession`, `provision`, `webhook` |
| 5 · Activation & retention | **C−** — generic "your site is live" success; binary live/not-live poll (wrong URL for pro tier); no password-set path for new accounts; no downgrade path — cancel could nuke the site | **B** — staged activation ladder (payment → published → address → live); single-use set-password link in welcome email (48h, hashed); dashboard activation checklist; downgrade keeps site live at free path and only strips paid address/addons; unsubscribe honors opt-outs with signed links | `status()` state ladder, `success.php`, `set-password` flow, `downgradeUser`, `UnsubscribeToken` |
| 6 · Measurement | **F** — events only `draft_created`, `step_N_saved`, `email_captured`, `address_chosen`, `checkout_started`, `purchase_completed`; no sessions, no variants, no report | **B** — full taxonomy (previews, step views, pricing viewed, plan/add-on select+remove, checkout view/start/error, publish, resume, nudge clicks); `session_id` + `variant` on every row; `POST /track` whitelisted endpoint; `spark funnel:report` with journey conversion, A/B split, Stripe reconciliation | `FunnelEventsV2` migration, `SessionTag`, `FunnelController::track`, `Commands/FunnelReport` |
| 7 · Engineering hygiene | **C** — 163 `*.php?` route mappings; inline-style duplication; no E2E coverage; hidden `_pw` in JSON; mixed single/double quoting | **B−** — 129 consolidated routes (+ new funnel routes); shared layout partial; Playwright suite (5 specs, desktop+mobile projects); `UNSUBSCRIBE_SECRET` env fallback removed→hard-fail option documented; all migrations forward-only additive | `Routes.php`, `layout.php`, `tests/e2e/`, `docs/funnel-release-runbook.md` |

## Overall

**Before: D+** — a funnel that could strand real buyers at half a dozen
points, hid prices, required a password pre-payment, and measured almost
nothing.

**After: B** — every audited gate-blocker fixed, transparent pricing end
to end, express path live behind a flag, correct checkout + activation,
and a measurable funnel.

## Known remaining gaps (not gated on this pass)

- **Webhook failure recovery** — `stripe_events` dedupe happens before
  provision; a provision failure after the claim makes Stripe retries
  no-op. Needs claim-after-process or a replay tool. (runbook §Webhook)
- **`/track` meta whitelist** — only `tier|addon|slug|error` keys
  accepted; richer meta (e.g. which service typed) intentionally not
  stored to keep PII out of `funnel_events`.
- **Playwright lifecycle specs** — purchase/downgrade specs are
  `test.skip()` pending Stripe test-mode credentials
  (`FUNNEL_LIVE_PAYMENTS=1`).
- **`build.php` `${csrfToken}` heredoc interpolation** — works (PHP
  `{$var}` inside `<<<HTML` interpolates fine) but the line trips naive
  lint; harmless.
- **Variant A/B is opt-in** — `FEATURE_EXPRESS` still needs enabling for
  random assignment; `?v=` is the manual path until then.

## Event taxonomy (canonical)

| Event | Where emitted |
|---|---|
| `draft_created` | `start()` |
| `template_preview_opened` | `template()` |
| `builder_step_viewed` | `/track` (both builders, every step) |
| `pricing_viewed` | `/track` (step-7 / stage-3) |
| `plan_selected` | `/track` (tier radio change) |
| `addon_selected` / `addon_removed` | `/track` (checkbox toggle) |
| `step_N_saved` | `saveStep()` |
| `email_captured` | `saveEmail()` (with consent flag) |
| `address_chosen` | `saveAddress()` (tier + addons) |
| `checkout_viewed` / `checkout_started` / `checkout_error` | `CheckoutController` |
| `purchase_completed` | `provision()` (meta: stripe session) |
| `site_published` | `provision()` (meta: username + tier) |
| `draft_resumed` / `nudge_clicked` | `resume()` / `build()` `?src=nudge` |
| `nudge_1h` / `nudge_24h` / `nudge_72h` | `spark funnel:nudge` (send-confirmed only) |
| `unsubscribed` | `unsubscribe()` |
