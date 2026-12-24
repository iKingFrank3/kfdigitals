# SaaS Compliance Module

KF Digitals' reusable compliance layer: versioned legal documents, clickwrap
consent evidence, billing authorization records, lifecycle notices, privacy
self-service, content-report intake, and a staff operations dashboard.

Everything lives in-app under `app/Compliance/` + the touchpoints it wires
into — no external SaaS dependency, no per-seat cost, and the whole module
is extractable to another CI4 app by copying the namespace, the migration,
and the documented touchpoints.

---

## 1. Architecture

```
app/Compliance/
  Config/Compliance.php          org profile + document registry + touchpoint matrix
  Services/
    LegalDocuments.php           versioned document CRUD, acceptance queries
    ConsentRecorder.php          clickwrap evidence + append-only consent events
    Suppressions.php             central do-not-contact list (hashed storage)
    ComplianceNotifier.php       deduplicated lifecycle notification sends
    Clickwrap.php                canonical consent-language strings
  Controllers/
    LegalController.php          public /terms, /privacy, … rendering
    PrivacyController.php        /privacy/preferences + /privacy/request intake
    ReportController.php         /report content-report intake
  Views/policies/                the 8 policy bodies (v1 seeds)

Touchpoints wired into existing code:
  app/Controllers/FunnelController.php     save-step gate + unsubscribe + upload evidence
  app/Controllers/CheckoutController.php   checkout gates + billing authorization + webhook notices
  app/Controllers/Account/BillingController.php  self-service cancel/resume
  app/Controllers/Account/*                upload-rights evidence (AccountBase helper)
  app/Controllers/Staff/EmailController.php  marketing audience suppression filter
  app/Controllers/Staff/ComplianceController.php  ops dashboard
  app/Commands/FunnelNudge.php             nudge suppression filter
  app/Commands/ComplianceRenewalScan.php   yearly renewal advance notices
  app/Commands/CompliancePriceChange.php   price-change advance notices
  app/Filters/ReacceptanceFilter.php       material-change reaccept gate
```

Nine tables (migration `2026-12-02-000000_ComplianceFoundation`):

| table | purpose |
|---|---|
| `legal_documents` | document registry (slug, title, enabled) |
| `legal_document_versions` | immutable versions — body, sha256, material flag |
| `user_legal_acceptances` | clickwrap evidence per subject+version |
| `billing_authorizations` | recurring-payment authorization evidence |
| `consent_events` | append-only grant/withdrawal log per purpose |
| `compliance_notifications` | dedupe registry for lifecycle notices |
| `privacy_requests` | access/correction/deletion workflow |
| `communication_suppressions` | central do-not-contact list |
| `content_reports` | DMCA/abuse/accessibility report queue |

---

## 2. Legal documents — how versioning works

Public pages render from the database, not files: `/terms`, `/privacy`,
`/subscription-terms`, `/refund-policy`, `/acceptable-use`, `/cookie-policy`,
`/accessibility`, `/copyright` (+ `/cookies` legacy redirect). Each page shows
its version, effective date, and links to archived versions.

**Editing a policy:** never edit the seeded row. Publish a new version:

```
php spark compliance:publish terms 1.1 --material
php spark compliance:publish privacy 1.1            # non-material
```

- `--material` flags substantive changes. Accounts that accepted an older
  version are gated by the reacceptance interstitial on next portal visit.
- Non-material publishes (typos, formatting) update the public page without
  re-gating anyone — `LegalDocuments::pendingAcceptances` compares against
  the latest material version, not the latest version.
- Old versions are immutable. The sha256 of the body is recorded at publish;
  acceptance rows reference the version id, which pins the hash — evidence
  is provable forever.

The policy *source files* in `app/Compliance/Views/policies/` are the v1
seed bodies. After v1, the database is canonical — treat the files as
initial drafts and edit through publish commands.

---

## 3. Consent evidence — what gets recorded where

| touchpoint | gate | evidence |
|---|---|---|
| funnel save (`saveEmail`) | required checkbox (server-enforced) | terms+privacy acceptance rows, bound to lead email + draft |
| checkout (`createSession`) | required legal + billing-auth checkboxes (server-enforced) | terms+privacy+subscription-terms acceptance rows + `billing_authorizations` row with the exact disclosure text |
| account activation (provision) | — | pre-account evidence linked to the new user id |
| portal reacceptance | `reaccept` filter gates account routes when material versions are pending | acceptance rows with touchpoint `reaccept` |
| media uploads | inline notice at every upload control | one `upload_rights` consent event per subject |
| marketing opt-in/opt-out | unchecked-by-default checkboxes, preferences page, unsubscribe link | `marketing_email` consent events |
| analytics cookies | preferences page | `analytics_cookies` consent events |

Evidence rows capture: subject (user id and/or email), document version
(pinned hash), exact consent text shown, method, IP, user agent, timestamp.
Staff export: `/staff/compliance` → lookup → CSV.

**Never fabricate or backfill acceptance rows.** If evidence doesn't exist,
the correct action is to gate the user at their next touchpoint — the
reacceptance filter does this automatically.

---

## 4. Billing safeguards

**Checkout disclosure.** Recurring totals are computed server-side and the
disclosure renders the actual amount, interval, cancellation path, and
refund terms before payment. The `billing_authorizations` row stores the
exact disclosure text version shown.

**Cancellation.** `/account/plan` → Cancel keeps access through the paid
period (`cancel_at_period_end=true`); the Stripe deletion webhook performs
the final downgrade. Resume reverses a pending cancellation. No dark
patterns: cancellation is self-service, two clicks, no retention interstitial.

**Lifecycle notices** (`ComplianceNotifier::sendOnce` — deduplicated):

| notice | trigger | timing |
|---|---|---|
| trial ending | `customer.subscription.trial_will_end` webhook | Stripe's built-in 3-day window |
| cancellation scheduled | `customer.subscription.updated` webhook | on schedule |
| yearly renewal advance | `php spark compliance:renewal-scan --commit` | ~30 days before renewal |
| price change | `php spark compliance:price-change --plan=X --old=Y --new=Z --effective=DATE --commit` | ≥30 days enforced |

Both commands are **dry-run by default** — `--commit` sends. Schedule the
renewal scan weekly in cron.

---

## 5. Privacy operations

- `/privacy/preferences` — analytics-cookie + marketing-email toggles.
  Marketing withdrawal writes a central suppression AND the consent event;
  opt-in lifts it. Works for anonymous visitors (any email).
- `/privacy/request` — access/correction/deletion intake with email
  verification (48h, single-use). Verified requests appear in the staff
  queue on a 30-day clock.
- Suppressions are the single do-not-contact list. Every send path must
  filter through `Suppressions` — currently wired: staff email blasts,
  funnel nudges, unsubscribe endpoint. **Transactional mail** (receipts,
  sign-in links, renewal/cancellation notices) is exempt by design — it
  is part of the service, not marketing.
- GPC: the preferences page honors the Global Privacy Control signal.

---

## 6. Content reports (DMCA/abuse/accessibility)

`/report` is the single intake. Copyright reports collect every element
17 U.S.C. §512(c)(3) requires — name-as-signature, address, sworn statement
— and cannot be submitted incomplete. Staff triage at `/staff/compliance`:

1. Valid complete copyright notice → disable/remove the content promptly,
   notify the site owner, record the action in notes, mark resolved.
2. Counter-notice → forward to complainant, restore after 10–14 business
   days unless the complainant files suit. (Process documented in the
   public `/copyright` policy — follow it exactly.)
3. Abuse reports → check against the Acceptable Use Policy, act per the
   enforcement ladder there.
4. Accessibility reports → acknowledge within 3 business days, fix or
   escalate, close the loop with the reporter.

Repeat-infringer termination is a Terms/AUP enforcement action — document
the count in the report notes before acting.

---

## 7. Staff dashboard

`/staff/compliance` (admin-only) — KPI strip, consent-evidence lookup with
CSV export, privacy-request queue, content-report queue, suppression
management. Every mutation writes `staff_audit` rows. Evidence tables are
append-only; the dashboard never edits or deletes consent records.

---

## 8. Testing

| layer | command |
|---|---|
| unit + feature | `vendor/bin/phpunit` |
| readiness gate (incl. Compliance category) | `php spark readiness:check` |
| accessibility (axe, WCAG 2.1 AA) | `FUNNEL_BASE=http://localhost:8080 npx playwright test tests/e2e/a11y.spec.js` |
| full e2e | `FUNNEL_BASE=http://localhost:8080 npx playwright test --workers=1` |

Local dev server for e2e:

```
env 'app.baseURL=http://localhost:8080/' 'funnel.ratePost=100000' \
  'funnel.rateGet=50000' 'PHP_CLI_SERVER_WORKERS=8' \
  php spark serve --host 127.0.0.1 --port 8080
```

---

## 9. Operational rules

1. **Deploy** — `./deploy-staging.sh` runs migrations; the compliance
   migration is idempotent and safe to re-run.
2. **Cron** — add weekly: `php spark compliance:renewal-scan --commit`.
3. **Policy edits** — always via `compliance:publish`, never DB edits.
   Material changes need legal review before publishing.
4. **Chargeback response** — `/staff/compliance` evidence export gives you
   the acceptance record + billing authorization with exact texts.
5. **Suppression hygiene** — never lift a suppression without a documented
   re-consent (the staff audit note is that documentation).
6. **Not legal advice** — this module implements the machinery; a licensed
   attorney should review the policy bodies for your specific risk profile
   before launch. Illinois/US federal baseline assumptions are baked in.
