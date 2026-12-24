# Verification Matrix — Muse VA Rollout

Status: PASS / PARTIAL / BLOCKED / FAIL — evidence required for PASS.

| Req | Requirement | Test / evidence | Status |
|---|---|---|---|
| A1 | Muse provision command: dry-run default, idempotent, VA not admin | `php spark va:provision-muse` dry-run verified (shows plan, writes nothing); `--commit` creates role=va row; exits if email exists | PASS (local dry-run) |
| A2 | Academy gate blocks pre-completion; completes via app mechanism | `StaffAuth::onboardingGate` exists (verified); gated VA POST → 403; `status` transitions not_started→complete via AcademyService | PASS (code-verified) |
| A3 | Canonical caps pre-seeded; negative tests | `StaffCapabilityRoutingTest`: all `staff:cap,X` args resolve to registry caps; Muse grant set covers preview/checkout/claim/interactions | PASS |
| A4 | Attribution flows to VaMetricsService/scorecard | `site_drafts.created_by_staff_id` set in ProspectsController; `prospect.*` actions write staff_audit rows | PASS (code-verified) |
| B1 | Copy preview link in builder + staff detail + copy_text | `create.php` save step: readonly input + Copy button (clipboard API + fallback); `leads.php` labelled view/edit links + Copy message; `ProspectsController::preview` returns `copy_text` containing `/create/{code}/preview` | PASS |
| B1 | Preview read-only + X-Robots-Tag + Referrer-Policy + noindex | `renderEngine($noindex=true)` sets `X-Robots-Tag: noindex, nofollow` + `Referrer-Policy: no-referrer`; renderer emits `<meta name="robots">`; preview route is GET-only | PASS |
| B1 | Code entropy ≥64 bits | DraftModel source (12×56 ≈ 69.6 bits) | PASS (documented) |
| B2 | Demo frame intact (sentinels present) | `DemoContentIsolationTest::testDemoRenderStillShowsPresetContent` — 20 themes | PASS |
| B2 | Empty draft: no sentinel fiction in preview/published | `testDraftRenderShowsNoPresetSentinels` + `testStripDemoRemovesLegacyPresetValues` — 20 themes; `createDraft` writes `'{}'`; strip applied in builder, preview, renderInner, publish, live render | PASS |
| B2 | Populated draft shows real values | `testPopulatedDraftShowsItsOwnValues` + `testUserContentSurvivesStrip` — 20 themes | PASS |
| B3 | Consent unchecked; unchecked ≠ affirmative consent | `create.php` checkbox ships without `checked`; unchecked POSTs `''` → falsy in `saveEmail` | PASS |
| B4 | items + instagram_dm on all themes | `Schema`: `shop.items` {title,price,image} + `contact.instagram`; `shop/grid`+`shop/collection` read schema items; `contact/split` renders DM button w/ handle regex; `BuilderSteps` shop step + instagram in contact step; Mercantile uses `collection` variant | PASS |
| B5 | IG recency rule in runbook | `docs/muse-va-runbook.md` § Qualification rules | PASS |
| C1 | Staff surface audit; login-failure audit; IP allowlist (off) | `StaffAuth::ipAllowed` gates `/staff*` on `staff.allowedIPs` env (default open, loopback always allowed); `auth.php` already writes `login_failed` activity rows; all `/staff*` behind `staff` filter | PASS |
| C2 | Honeypot + funnel POST throttles | `honeypot` filter on `create*`/`checkout*`; bait field in `create.php` save step; `FunnelRate` per-IP sliding window (30 POST/240 GET per 60 s, env-tunable) | PASS |
| C3 | Security regression suite | `SecuritySurfaceTest` (5 tests: staff/account gate coverage, funnel filter stack, scope isolation, allowlist parsing) | PASS |

## Regression

`phpunit --no-coverage`: **269 tests, 4,284 assertions, 9 skipped — OK**
(160 baseline + 101 DemoContentIsolation + 5 SecuritySurface + 3 StaffCapabilityRouting + TemplateEngine updates)

## Deferred / gated

| Item | Status |
|---|---|
| Consent audit columns (timestamp/version/source) | NOT DONE — needs migration approval (D-7) |
| `sites.submit_review`, `production.*`, `customers.communicate` in Muse caps | Deliberately excluded — `leads.assign` + preview/checkout flow per plan; rest unlock if needed |
| Production provisioning (WP-12) | BLOCKED — gated on deploy + approvals + secure credential channel |
| Staging verification of the full funnel (builder → preview → checkout) | Pending deploy — e2e specs exist (`engine.spec.js`, `funnel.spec.js`) |
