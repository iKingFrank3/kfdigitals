# KF Digitals

Hosted website-builder SaaS running on CodeIgniter 4 at
**https://kfdigitals.com**. One app serves the marketing funnel, the
customer portal, the staff portal, and every published customer site.

Credentials live in the password manager — never commit secrets.

| Portal | URL | Role |
| ------ | --- | ---- |
| Public site + funnel | `kfdigitals.com` | anyone |
| Customer portal | `kfdigitals.com/account` | `user` |
| Staff portal | `kfdigitals.com/staff` | `va`, `admin` |
| Login | `kfdigitals.com/login` | all accounts |
| Health probe | `kfdigitals.com/health` | unauthenticated JSON |

---

## How each role interacts with the site

### Visitor / prospect (no account)

- Browses the marketing home (`/`) and template gallery (`/templates`)
  — 16 live previews across 7 design lines × landing/full-site.
- Clicks **Start Customizing** → a draft is minted → the progressive
  builder at `/create/{code}` captures business info step-by-step
  (branding, services, contact, address, media uploads, username pick).
- Can abandon and come back via the **magic resume link** emailed to
  them (`/create/{code}/resume/{token}`), or get nudge emails (signed
  `/unsubscribe` opt-out honored).
- Pays through itemized checkout (`/checkout/{code}` → Stripe),
  then receives a welcome email with a single-use
  `/set-password/{token}` link to activate their account.

### Customer (`role=user`)

Logs in → `/account`. Everything a customer can do is plan-gated —
free/starter unlocks the basics, business/pro unlocks the tools.

- **Dashboard** — site status, plan, quick links.
- **Site builder** (`/account/site`) — visual editor for their
  published site: sections, layout, images, live preview, publish /
  discard.
- **Plan & billing** (`/account/plan`) — upgrade/downgrade, yearly =
  2 months free, Stripe Billing Portal, one-time DFY add-ons
  (dfy-content, dfy-brand, dfy-domain), landing→full-site upgrade.
- **Leads** (`/account/leads`) — lead inbox from site contact forms,
  statuses, notes.
- **Bookings** (`/account/bookings`) — appointment requests + settings.
- **Blog** (`/account/blog`) — posts on their published site.
- **Shop** (`/account/shop`) — product listings, Stripe Connect
  onboarding (`/account/shop/connect` + OAuth callback) for payouts.
- **Domains** (`/account/domains`) — claim `{username}.kfdigitals.com`
  subdomain (pro), park a custom domain (premium).
- **Multi-site** — create/switch additional sites from one login.
- **Templates** (`/account/templates`) — switch design lines.
- **Chat widget settings** (`/account/chat`), **Analytics**
  (`/account/analytics`), **Support tickets** (`/account/support`),
  **Profile/password** (`/account/settings`).

### Staff VA (`role=va`)

Logs in → `/staff`. Operational day-to-day, read-mostly on customers.

- **Dashboard** — counts + pending queues + rough MRR.
- **Customers** — list/detail of every account and site.
- **Leads** — pipeline statuses, add leads.
- **Inbox** — inbound support/contact queue with statuses.
- **Domain requests** — review and resolve custom-domain requests.
- **DFY briefs** — service-purchase queue (requested → in_progress → done).
- **Funnel** — funnel conversion report.

### Staff admin (`role=admin`)

Everything a VA sees, plus (gated by the `staff:admin` filter):

- **Impersonate customer** — support login-as, with
  `/account/stop-impersonating` to return.
- **Set plan** on any account.
- **Team management** — create/toggle/reset-password/assign staff.
- **Email console** — test + send transactional email.
- **System health** (`/staff/health`) — live `ReadinessAudit`
  scorecard (same checks as `php spark readiness:check`).

### System actors

- **Stripe** — checkout sessions + webhooks (`/stripe/webhook`).
  Signature-verified in production, dedupe-claimed via
  `stripe_events`, claim rolled back on failure so retries reprocess.
- **Cron / nudge mailer** — magic-link resume emails, welcome +
  set-password emails, signed unsubscribe.

---

## Site delivery model

| Tier | Address | Mechanism |
| ---- | ------- | --------- |
| Free/starter | `kfdigitals.com/{username}` | catch-all route → `SiteController::site` |
| Pro | `{username}.kfdigitals.com` | wildcard subdomain → `SiteController::subdomainSite` |
| Premium | `custom-domain.com` | parked cPanel addon domain → `SiteController::domainSite` |

Published sites serve blog (`/api/blog`) and shop (`/api/shop`) APIs
same-origin; the shop runs on Stripe Connect with platform fees.

## Plans

`hosting_plans`: **starter / business / pro** (monthly; yearly = 2
months free). Template prices: standard $199/$499, premium
(climate-luxe, lexington) $299/$599 — one-time per site type.
DFY services are one-time add-ons.

## Ops

```sh
php spark serve                       # local dev (localhost:8080)
php spark migrate                     # run pending migrations
./deploy-staging.sh                   # full deploy (rsync+composer+migrate)
./deploy-staging.sh --files           # code-only deploy
php spark readiness:check             # readiness scorecard (dev profile)
php spark readiness:check --profile=production   # on the server
vendor/bin/phpunit --no-coverage      # unit + feature tests
READINESS_BASE=https://kfdigitals.com npx playwright test readiness --project=desktop
npm run build:css                     # rebuild public/assets/templates/site.css
```

- `GET /health` — JSON liveness (status, db, writable, env).
- `GET /staff/health` — admin scorecard page.
- Go-live gate + deploy/rollback runbook: `docs/funnel-release-runbook.md`.

## Stack & layout

- PHP 8.2+, CodeIgniter 4, MySQL (mysqli), Stripe SDK, Tailwind CDN
  + built `site.css`, FontAwesome.
- `app/Controllers/{Funnel,Checkout,Site,Page,Health,SalesApi,Api}Controller.php`
  — public funnel, provisioning, site serving.
- `app/Controllers/Account/*` — customer portal (extends `AccountBase`).
- `app/Controllers/Staff/*` — staff portal (extends `StaffBase`).
- `app/Legacy/*` — migrated auth + template code kept for compat.
- `app/Templates/` + `Themes/` + `Sections/` — template engine;
  authoring guide in `docs/template-authoring-guide.md`.
- `tests/unit`, `tests/e2e` — PHPUnit + Playwright gate.
