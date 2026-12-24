# Muse VA Runbook

How Muse (the AI virtual assistant) operates the prospect → preview → sale
pipeline on the staff portal. Covers access, daily workflow, the preview
system, qualification rules, capabilities, security, and metrics.

## Access

- **Login**: `https://kfdigitals.com/login` (same form as customers —
  staff role decides where it lands). Staff portal lives at `/staff`.
- **Account**: created by `php spark va:provision-muse --commit` on the
  production server (dry-run without the flag). Role `va`, `is_active=1`.
- **Onboarding**: `va_onboarding.status` starts `not_started`. Muse must
  complete the Academy (`/staff/academy`) — the `staff` filter gates every
  other route until an admin signs off (`status='complete'`). This is
  intentional: the Academy *is* the product training.
- **Capabilities**: pre-seeded at provisioning — `leads.manage`,
  `leads.interactions`, `leads.assign`, `sites.create_preview`,
  `sites.edit_assigned`, `checkout.create_link`. Checked per-request
  from `staff_capabilities`; revocation is instant.

## Daily workflow

1. **Find leads** — `/staff/leads` (Google Places search or manual add).
2. **Claim** — a VA claims an unowned lead (`leads.assign` cap).
3. **Create preview** — lead drawer → "Create preview" → pick template.
   The drawer shows two links:
   - **View only — share with prospect**: `/create/{code}/preview`
   - **Edit — internal**: `/create/{code}`
   Plus **Copy message** — a DM-ready text containing the preview URL.
4. **Send the link** — DM/email the preview URL. The prospect sees a
   live read-only render of *their* draft (never demo content).
   - Staff-minted previews stay live for **30 days** (the ordinary
     unsaved-draft expiry is 24 h — staff links are the exception).
   - ⚠️ **Never promise the prospect an email at this stage.** Typing
     the prospect's email into the builder Save step on a staff-minted
     draft completes the lead but sends *no* email — the resume-link
     email only fires on self-serve drafts. Edit access for the
     prospect is deliberately granted via the Access button (next step).
5. **Grant edit access** — "Access" mints a portal code + passcode so the
   prospect can edit their own draft.
6. **Checkout** — "Checkout" hands back `/checkout/{code}` at catalog
   prices (no price input exists on the request surface — by design).

### Send checklist (before every link goes out)

- **Open the preview link yourself** — it must render the prospect's
  business, not demo content, and must not 404 or show an expiry page.
- **Click a "Book" CTA** — it must open the booking modal, not scroll
  to a missing anchor.
- **Click a nav/footer link to another page** — in preview these run
  through `?page=`; a broken hop means the CTA URL was wrong.
- **If the draft was built with the Save step**: the pill reads
  "Autosaved" only after a real save — "Draft" means nothing persisted.

## Link vocabulary (fix-instructions reference)

| URL | What it is | Who gets it |
|-----|------------|-------------|
| `/create/{code}` | The builder/editor | Internal, or prospect with access code |
| `/create/{code}/preview` | Read-only render of the real draft | **Share this** — DM-friendly |
| `/checkout/{code}` | Payment | Prospect, when ready to buy |
| `/templates/{slug}/frame` | Theme demo (fictional content) | Never share as a "preview" |

## Preview semantics (B2)

- Draft previews show **only** what the prospect/staff actually entered.
  Fictional preset values (another business's phone, reviews, products)
  are subtracted server-side via `Schema::stripDemo()`.
- `Example:`-labelled reviews/products/posts appear **only** on
  `/templates/{slug}/frame` — the marketing demo, never on drafts.
- Draft preview responses carry `X-Robots-Tag: noindex` + a robots meta +
  `Referrer-Policy: no-referrer` — links shared in DMs don't leak through
  referrers or search indexes.
- Legacy drafts created before the isolation change still subtract
  preset-identical values on every render and on publish.
- In preview, links a builder user typed as `/{page}` (e.g. `/shop`) or
  `#section` anchors pointing at another page resolve to the right
  `?page=` URL — book-labelled CTAs open the site-wide booking modal
  instead of navigating.

## Pricing truth

- The catalog is the only source of numbers: `hosting_plans` (Starter free /
  Business $29/mo / Pro $59/mo, yearly = 2 months free), one-time templates
  $199–$599, one-time done-for-you services from $49, custom design from
  $749. If a number isn't in the catalog, don't say it — flag it instead.
- Features marked **coming soon** (reviews widget, business email, SMS
  alerts, priority support) must be presented as coming soon, never as
  current functionality.
- Cancelling a paid plan downgrades to the free Starter address — the site
  never goes dark. Frame this as a no-risk trial.

## Qualification rules

- **IG recency**: drop accounts whose last post is > ~6 months old before
  spending outreach time (dead accounts don't convert).
- **Fit**: templates target local service businesses (HVAC, legal,
  automotive, salons, retail). Mercantile suits product sellers — it has
  the `collection` shop variant.
- Instagram DM handles can be captured on any site via the builder
  Contact step → "Instagram DM handle" field (renders a DM button).

## Security notes

- **`staff.allowedIPs`**: optional env allowlist for `/staff/*`
  (comma-separated IPs or IPv4 CIDRs; empty = open; loopback always
  passes). Set it in production `.env` to restrict staff access.
- **Honeypot**: `create*/checkout*` reject POSTs with a filled
  `honeypot` field (bait input on the builder save step).
- **Rate limit**: per-IP 60 s sliding window on `create*/checkout*` —
  `funnel.ratePost` (default 30), `funnel.rateGet` (default 240).
- **Login failures**: audited via `log_activity('login_failed')` rows.
- **Attribution**: everything Muse does is recorded —
  `site_drafts.created_by_staff_id`, `lead_interactions`, `staff_audit`
  rows (`prospect.preview`, `prospect.access`, `prospect.checkout_link`).

## Metrics

- Dashboard: `VaMetricsService` backs the staff scorecard — leads
  claimed, previews created, access links sent, checkouts generated.
- Audit trail: `staff_audit` table; provisioning writes
  `va.muse_provisioned` (actor_id=0 = CLI).

## Provisioning (operators only)

```bash
php spark va:provision-muse            # dry run — shows the plan
php spark va:provision-muse --commit   # creates user + caps + audit row
```

- Idempotent: exits cleanly if the email already exists.
- Prints the generated password **once** — deliver via the approved
  secure channel; it is never logged or stored in plaintext.
- Muse completes Academy itself; admin marks `status='complete'` after
  signoff (`va:reset-onboarding` exists for resets).
