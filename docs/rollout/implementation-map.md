# Implementation Map — Muse VA Rollout (Phase 1 output)

## 1. Baseline

- PHP 8.5.4 (NTS), PHPUnit 10.5.66, CodeIgniter 4, MySQL (`$default` group; staging DB on cPanel host).
- Baseline test run: **160 tests, 2320 assertions, OK, 8 skipped** (pre-change).
- Repo: `/Volumes/onn. Drive/new-kfdigitals/kfdigitals-ci4` (external drive — `php -l` + verify tails after every write).

## 2. Authentication stack

- Custom legacy session (`AccountAuth::bootSession()`, `$_SESSION['user']`). No Shield.
- `users` table: `username`, `email`, `password_hash` (`password_hash`/`password_verify`), `role` (`user`/`va`/`admin`), `is_active`, `first_name`, `last_name`, `last_login`.
- Staff gate: `app/Filters/StaffAuth.php` — role re-read per request; `staff:admin` and `staff:cap,{cap}` args; capabilities live in `staff_capabilities(user_id, capability)`.
- VA onboarding gate in `StaffAuth::onboardingGate()` — VAs with `va_onboarding.status != 'complete'` are locked to Academy + read-only pages. `AcademyService::isGated()`, statuses `not_started → in_progress → awaiting_signoff → complete`; admin sign-off grants `StaffCapabilities::defaultVaSet()`.
- VA account creation: `Staff\TeamController::create` (admin-only) inserts `users` row + `va_onboarding` `not_started`.

## 3. Routes & filters (relevant)

- `POST /create` `FunnelController::start` → mints `site_drafts` (preset copied into `content`).
- `GET /create/{code}` → `build()` → `funnel/create` view (manifest templates) or legacy `build`/`express`.
- `POST /create/{code}/step|save|address|quote|upload|render` — JSON APIs, CSRF-filtered (`create*`), per-key throttles on save/upload.
- `GET /create/{code}/preview` + `/preview-content` → `previewFrame()` → `renderEngine(slug, draft.content, page)` — **mode 'preview'**.
- `GET /create/{code}/resume/{token}` — magic link, `password_verify` on `save_token`.
- `GET /templates/{slug}/frame` → `renderEngine(slug, Manifest::preset(slug))` — mode 'preview' (correct: demo).
- `GET|POST /my-site*` — client portal, throttled login, `access_code` + `access_pass_hash`.
- `POST /staff/prospects/{preview,checkout,access}` — cap `sites.create_preview` / `checkout.create_link`.
- `POST /staff/team/*` — `staff:admin`.
- Filters: `staff`, `account`, `csrf` (`create*|checkout*|account*|staff*|login*|set-password*`), `secureheaders` (applied globally per route table), Honeypot declared but NOT enabled anywhere.
- `ApiController::dispatch` — legacy AJAX surface (self-auth; not under csrf filter).

## 4. Template system

- `app/Templates/Schema.php` — content v2 contract: `brand`, `hero`, `services`, `about`, `reviews`, `stats`, `faq`, `gallery`, `team`, `cta`, `contact`, `blog`, `shop`, `seo`. `sanitize()` whitelists by `SECTIONS`; `fieldList()` flattens for builder/drift tests.
- `app/Templates/Manifest.php` — `Themes/{slug}/{manifest,shared,preset}.php`; `load()` caches, validates; `preset()` returns raw preset incl. `_examples`; `exampleReviews/Posts/Products()` read `_examples` only.
- 20 theme dirs exist: atelier(+full), climate-luxe(+full), comfort-pro(+full), counsel(+full), lexington(+full), lumen(+full), mainstreet(+full), mercantile(+full), opal(+full), torque(+full). Coverage matrix will assert via `Manifest::slugs()` count, not the hardcoded 16.
- `TemplateRenderer::render($slug,$content,$mode,$page,$opts)` — mode `'preview'|'live'`; `context()` sets `$S['preview']`; `withPreviewExtras()` injects `_examples` reviews when `mode==='preview'` && `reviews.items` empty; `shop/grid.php` injects `_examples.products` when `$S['preview']` && `params.products` empty; live hides empty sections via `sectionHasContent()`.
- `BuilderSteps::for(manifest)` → step list consumed by `funnel/create.php` (`.cb-step` views; fields via `FieldRenderer`); `VariantCapabilities::for()` caps fields/item_fields.

## 5. Content provenance — THE LEAK

- `FunnelController::start` calls `createDraft(tpl_id, utm, Manifest::preset(slug))` → **draft.content IS the preset** (brand.phone, about.body, services.items, hero copy, etc.).
- `_examples` are NOT copied for shop/blog (products come from `params`, posts similar) — but `_examples` array itself IS copied into `content` by `createDraft` (harmless-by-design key; sanitized out on engine step saves since `sanitize()` drops unknown keys).
- Engine step saves POST the entire content doc (`saveStep` → `Schema::sanitize` → overwrite). So keys the user never touches remain preset values — **no provenance bit distinguishes "user kept it" from "never touched"**.
- Draft preview (`previewFrame` → `renderEngine` mode `'preview'`) additionally injects `_examples` reviews when `reviews.items` absent.
- Published sites (`SiteController::renderEngineSite` mode `'live'`) render `user_templates.content` = paid draft content → same fictional values persist if the buyer never cleared them.
- Legacy renderer (`renderTemplate` → `normalize_template_content`) has its own `_preview`-aware `template_testimonial_items` (live → []) — engine path lacks an equivalent for non-reviews keys.

## 6. Consent flow

- `funnel/create.php` step `save`: `<input id="cbConsent" checked>` — **checked by default** (Muse's finding #4 confirmed). Legacy `build.php` step-4 checkbox is already unchecked.
- `saveEmail()`: `$consent = (bool) getPost('consent')` → `upsertLead()` writes `leads.marketing_consent`; never downgrades existing `1`. No consent timestamp/version columns — logged as outstanding item (schema lacks them; no migration approved).
- `funnel_events` records `email_captured` with `consent` flag.

## 7. Preview & editor access

- `site_drafts.code`: 12 chars × 56-char alphabet via `random_bytes` ⇒ **~69.6 bits entropy** (≥64 ✓).
- `save_token`: 24 random bytes → 48 hex, bcrypt-hashed server-side; resume link only emailed.
- Draft preview `/create/{code}/preview` is read-only render; edit mutations live under POST routes guarded by CSRF + code. No revocation beyond `expires_at`/status (`isLive`).
- No `X-Robots-Tag`/`noindex`/`Referrer-Policy` on preview responses currently.
- Editor `/create/{code}` itself is bearer-code (no further auth) — by design for funnel; codes only minted server-side. Documented, not redesigned.

## 8. Existing security controls

- Throttles: `service('throttler')` per-key on saveEmail (5/min), upload (15/min), `/my-site/login` (5/min/IP), quote path.
- CSRF filter on `create*/checkout*/account*/staff*/login*/set-password*`.
- `secureheaders` filter on all routes.
- Honeypot filter registered but disabled globally; honeypot config defaults.
- StaffAuth per-request role/cap re-read; onboarding gate; admin-only team management.
- No staff-login failure audit; no IP allowlist mechanism.
- Uploads: `UploadService::storeDraftImage` (type/size-gated, resized WebP under `uploads/drafts/{code}/`).

## 9. Tests

- 160 unit tests under `tests/unit/` (template engine, promos, alignment, etc.); Playwright specs `tests/e2e/{engine,builder,funnel,checkout-promo}.spec.js` (engine.spec covers all slugs × viewports).
- Gaps: no test asserting draft preview excludes preset fiction; no consent-default test; no preview-link UI test; no staff-auth negative tests per capability; no honeypot test.

## 10. Gap table

| Requirement | Status | Where |
|---|---|---|
| B1 preview link copy buttons | Missing | `create.php` save step, `staff/leads.php`, `ProspectsController::preview` copy_text |
| B1 preview security headers | Missing | `previewFrame`/`renderEngine` |
| B2 demo-content isolation | Missing (leak confirmed) | `createDraft`, `previewFrame` mode, `shop/grid.php`, `withPreviewExtras` |
| B3 consent unchecked | **Present in legacy build.php; BUG in create.php** (`checked` attr) | `funnel/create.php:150` |
| B4 items + IG DM fields | Missing | `Schema::SECTIONS` (no `items`/`socials`), `BuilderSteps`, `Section` partials |
| B5 IG recency rule | Doc only | runbook |
| A1–A4 Muse provisioning | Missing | new spark command + prod run (gated) |
| C1 staff audit/IP allowlist | Missing | `StaffAuth`, `AccountAuth` login path |
| C2 honeypot + funnel throttles | Partial (throttles on save/upload only) | `Filters.php`, `FunnelController` |

## 11. Production risks & open questions

- Muse identifiers (username/email) — **USER ANSWERED**: generate them; prod only; creds pasted back to user in chat (user-approved delivery channel; never committed or logged).
- Legacy drafts in prod already contain merged preset — render-time normalization must handle them; provenance for legacy rows is unknowable → decision needed (see decision-log D-1).
- `user_templates.content` for already-published sites contains preset fiction too — out-of-scope to rewrite; live render normalization covers it (B2 rules apply to published renders).
- Staging exists (`new.kfdigitals.com`); prod = same host/app (kfdigitals.com) — deployment via `deploy-staging.sh` for staging; prod deploy process needs admin confirmation at gate.
- Cache backend: default file cache (no special config found).
