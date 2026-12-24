# KF Digitals — Sales Funnel & Customer Journey

Complete walkthrough of the self-serve funnel: marketing site → template gallery →
7-step builder → checkout → Stripe → auto-provisioned live website → customer dashboard.

Implemented in `FunnelController`, `CheckoutController`, `SiteController`, the legacy
dashboard (`app/Legacy/main/user/`), `PricingService`, `DraftModel`, `DomainProvisioner`,
and the `funnel/` views. Everything below reflects the code as it stands.

---

## 1. Goal

Turn a cold visitor into a paying customer with a **live website** in minutes,
with zero sales calls:

- Show the product before asking for anything (live template previews).
- Build the site *with* them in a split-screen builder — the live preview sells it.
- Capture email mid-funnel so abandonment is recoverable (magic link + nudges).
- Charge once for the template + monthly for hosting; provision automatically
  after payment (account, published site, subdomain/custom domain).
- Keep them post-purchase with a login dashboard for content CRUD, upgrades,
  add-ons — and a clean no-checkout downgrade that blocks the site.

## 2. Journey Map

```
/  (marketing home)
 └─ /templates                    gallery of live previews, grouped by industry
     └─ /templates/{slug}         full live preview + "Start Customizing" CTA
         └─ POST /create          mint site_drafts row (12-char code, 24h TTL, UTM)
             └─ /create/{code}    7-step builder + live iframe preview
                 │  steps 1–3: content autosaves as they type
                 │  step 4:    email gate → lead + magic link + 30-day TTL
                 │  steps 5–6: contact + social proof
                 │  step 7:    hosting tier + web address + add-ons
                 └─ /checkout/{code}     itemized order review (first real total)
                     └─ POST /checkout/{code}/session → Stripe Checkout
                         ├─ success → /checkout/success → Stripe webhook provisions
                         └─ cancel  → back to /checkout/{code}
                 post-payment: account + published site + subdomain/custom domain
                     └─ /login → dashboard: edit site, CRUD items, manage plan/add-ons
```

Abandonment recovery runs in parallel: `funnel:nudge` cron emails saved drafts at
~1h, ~24h, ~72h; unsaved drafts expire in 24h, saved drafts in 30 days; an
exit-intent modal intercepts unsaved visitors.

---

## 3. Top of Funnel

### `/` — Marketing home (`FunnelController::home`)
Hero, template gallery teaser, pricing **ranges only** (cheapest template + free
hosting … most expensive + premium, via `PricingService::publicRanges()`).
No real totals appear until checkout — by design.

### `/templates` — Gallery (`gallery()`)
All active `templates` joined to `industries`, grouped by industry then
`template_type` (`landing-page` vs `full-site`). Each card links to a live preview.

### `/templates/{slug}` — Live preview (`template()`)
Full-page live render inside `/templates/{slug}/frame` — the real template file
(`app/Legacy/sales/templates/{dir}/{landing-page|full-site}.php`) with default
content, plus mock blog/shop data injected so feature sections render.
Full-site previews showcase every feature; landing pages hide shop/blog nav.
CTA: **Start Customizing** → `POST /create` (template slug + optional
`utm_source/medium/campaign`).

### `POST /create` — Draft mint (`start()`)
- Throttled: 10 drafts/min/IP.
- Creates `site_drafts` row: unguessable 12-char base62 `code` (no 0/1/o/l/i),
  `status=active`, `step=1`, `expires_at = +24h`, UTM stored.
- Logs `funnel_events: draft_created` → redirect to `/create/{code}`.

The code is the only public identifier — replaces the old sequential
`prospect_id` IDOR vector.

---

## 4. The Builder — `/create/{code}`

Split screen. **Left:** progressive 7-step form. **Right:** live iframe at
`/create/{code}/preview-content` that re-renders the actual template with the
draft's content on every save (900ms debounced autosave while typing + explicit
save on each Continue). A step-dot progress bar and an expiry countdown
(`unsaved · Nh Mm left` → `saved` after email) sit on top.

Every step `POST /create/{code}/step` → `stepToContent()` maps fields onto the
template content schema (`branding`, `meta`, `contact`, `hero`, `services.items`,
`testimonials.items`, `why_choose_us.items`, `about`) → `applyStep()` merges
into `site_drafts.content` → `funnel_events: step_N_saved`.

### Step 1 — "What's your business called?"
- **Business name** (required — continue blocked + red border if empty)
- **Industry** (e.g. Plumbing, Legal, Salon)
- Writes `branding.business_name`, `meta.business_name`, `meta.industry`, `about.name`.

### Step 2 — "Make it yours"
- **Tagline** (e.g. "Fast, honest plumbing since 1998")
- **Hero headline** (optional)
- **Brand color** (color picker, default `#6366f1`)
- **Logo URL** (optional)
- Writes `branding.tagline/primary_color/logo_url`, `hero.tagline/headline`.

### Step 3 — "What do you offer?"
- Repeatable **service name + short description** pairs (3 shown initially,
  **+ Add service** up to **6**)
- Writes `services.items[]` (title, description, default icon, empty features).

### Step 4 — Email gate — "Looking good!" ⭐ *the conversion hinge*
- "Save your progress — we'll email you a link back. Unsaved drafts expire in 24 hours."
- **Email** (validated; required to save)
- **Marketing consent checkbox** (optional, default checked)
- **Save & Continue** → `POST /create/{code}/save`:
  - `upsertLead()` — creates/updates `leads` (email, business name, phone,
    `source=self_serve`, `funnel_stage=saved`, UTM, consent). Re-capture never
    downgrades consent or stage.
  - `saveWithEmail()` — mints 48-char resume token (bcrypt-hashed at rest),
    status `active→saved`, **expiry 24h → 30 days**.
  - Sends the **magic-link email** (`email_resume.php`).
  - `funnel_events: email_captured`.
- **"skip for now — I might lose my progress"** — goes to step 5, draft stays 24h.

### Step 5 — "How do customers reach you?"
- **Your name** (owner), **Phone**, **Public email**, **Street address**,
  **City / ST / ZIP**, **Hours** (e.g. Mon–Fri 8am–6pm)
- Writes `contact.*` + `branding.owner_name`.

### Step 6 — "Show off a little" *(optional)*
- **Testimonials**: repeatable customer name + quote pairs (2 shown)
- **Why choose you?**: 3 bullet fields, up to 6 kept (e.g. "15+ years experience")
- Writes `testimonials.items[]` (rating defaults 5) and `why_choose_us.items[]`
  (star icon + label).

### Step 7 — "Pick your web address" ⭐ *the pricing decision*
Three hosting tiers (`hosting_plans` table) shown as radio cards with the
address format spelled out:

| Tier | Price | Address format | What the user picks |
|------|-------|----------------|---------------------|
| **free** | $0/mo | `kfdigitals.com/<b>you</b>` | page-name handle |
| **pro** | monthly | `<b>you</b>.kfdigitals.com` | subdomain handle |
| **premium** | monthly | `<b>you</b>.com` | their own domain |

- Address picker adapts to tier: `kfdigitals.com/` prefix for free, bare
  subdomain handle for pro, full domain for premium.
- **Availability probe** (free/pro only): debounced `GET /create/{code}/check/{username}`
  → `usernameAvailable()` — 3–30 chars `[a-z0-9._-]`, reserved-word blocklist
  (`login`, `api`, `admin`, `templates`, …), unique across `users` + `leads`.
  Premium domains skip the probe but must match a domain regex.
- **Add-ons** checkboxes from the `addons` table (chatbot, ecommerce, blog,
  admin-booking, …), monthly or one-time priced.
- **Review & Checkout** → `POST /create/{code}/address`: validates tier +
  address, stores `hosting_tier`/`web_address`/`addons`, status → `checkout`,
  lead `funnel_stage` → `checkout`, `funnel_events: address_chosen` →
  redirect `/checkout/{code}`.

### Exit-intent modal (unsaved drafts only)
Mouse leaves viewport top → "Don't lose your website":
- **Buy it now** → jumps to step 7
- **Save my progress** → jumps to step 4 (email gate)
- **lose my progress** → dismiss

### Magic-link resume — `/create/{code}/resume/{token}`
Verifies the bcrypt token + live draft → drops them back into the builder at
their last step. (Draft keeps its `step`, so `START_STEP` restores position.)

---

## 5. Checkout — `/checkout/{code}`

**First place the customer sees a real total** (per the funnel design).

- Left: "{biz} is ready to go live", live preview iframe, address recap
  (`kfdigitals.com/you` / `you.kfdigitals.com` / `you.com`).
- Right: order summary built by `PricingService::buildOrder()`:
  - **One-time**: template price (`template_prices`) + one-time add-ons.
  - **Monthly**: hosting tier + recurring add-ons (free tier shows a $0 line).
  - **Due today** / **Then monthly** / **First-year total**.
- **Set your account password** (8+ chars) — hashed and stashed on the draft
  until the webhook creates the account. "Logging in as {draft email}."
- **Pay & Go Live** → `POST /checkout/{code}/session`:
  - Builds a Stripe Checkout Session with **inline `price_data`** (no
    hardcoded price IDs): `mode=subscription` when recurring > $0, else
    `mode=payment`. $0 recurring lines are skipped.
  - Metadata: `draft_id`, `template_id`, `hosting_tier`, `web_address`,
    `addons`, `lead_id`.
  - `funnel_events: checkout_started` → redirects to Stripe-hosted checkout.
- Stripe `success_url` → `/checkout/success` ("{biz} is going live!" + sign-in
  CTA); `cancel_url` → back to `/checkout/{code}`.

## 6. Post-Payment Provisioning — `POST /stripe/webhook`

`checkout.session.completed` → `provision()` (idempotent — skips `paid` drafts),
in one transaction:

1. **User account** — username derived from `web_address`/business name
   (deduped with a numeric suffix), email, stashed password hash, `role=user`,
   `hosting_tier`, `is_active=1`, `stripe_customer_id`,
   `stripe_subscription_id`.
2. **Published site** — `user_templates` row (`status=published`, template +
   content) with `domain` set to the **resolvable host**:
   `username.kfdigitals.com` (pro) or the normalized custom domain (premium);
   free gets `NULL` (path-served).
3. **Subscription row** — `user_subscriptions` (`status=active`, plan =
   `hosting-{tier}`, Stripe sub id) so the dashboard + downgrade flow see it.
4. **Add-ons** — `user_addons` rows for each selected slug.
5. Draft → `paid`, `funnel_events: purchase_completed`, lead → `won`-side
   stage progression.
6. **Address provisioning** (`DomainProvisioner`) — the same docroot+symlink
   method used for `new.kfdigitals.com`:
   - pro → cPanel `uapi SubDomain::addsubdomain` for `{user}.kfdigitals.com`;
   - premium → `AddonDomain::addaddondomain` for the custom domain;
   - `{host}/public` symlinked to the shared app `public/`.
   - If `exec`/uapi is unavailable, the op queues to `domain_requests` and the
     `domains:process` Spark command (cron) drains it — checkout never blocks.
   - Premium customers just buy the domain and repoint nameservers; the parked
     addon domain + `Routes.php` custom-host dispatch → `domainSite()` do the
     rest. TLS via the host's AutoSSL.
7. **Welcome email** — site URL by tier + login credentials pointer.

### Where the site lives after payment

| Tier | URL | Resolved by |
|------|-----|-------------|
| free | `kfdigitals.com/{username}` | `SiteController::site` (username path) |
| pro | `{username}.kfdigitals.com` | `SiteController::subdomainSite` |
| premium | `https://customer-domain.com` | `SiteController::domainSite` via `user_templates.domain` |

## 7. Post-Purchase — Customer Dashboard (`/login` → `/user/dashboard.php`)

- **Edit Template** — the full editor (`user.js`): branding, hero, about,
  **dynamic services/testimonials/FAQ lists with add/remove** (`addSiteItem`/
  `removeSiteItem` — `item_N_*` fields map onto `items[]` via
  `getNestedVal`/`setNestedVal`), contact, FAQ, stats, custom pages, social
  links, footer. Saves via `save_user_template`. Paid tiers get the template
  switcher + analytics.
- **Preview / Open Live Site** — free tier resolves to `/{username}`.
- **Subscription page** — plan cards: paid plans go through Stripe checkout;
  **Downgrade to Free** and **Cancel Plan** call `cancel_subscription`
  directly — **no payment page**.
- **Add-on pages** — blog, e-commerce, booking, chatbot, analytics (tier-gated).

### Downgrade (the "no payment page" path)

`cancel_subscription` (dashboard) and the `customer.subscription.deleted`
webhook share one path (`downgradeUser`):

1. Cancel the Stripe subscription server-side (`\Stripe\Subscription::cancel`).
2. `user_subscriptions` → `cancelled`; `users.hosting_tier` → `free`,
   Stripe sub id cleared.
3. `user_templates` → `archived` — the public site renders **"Site Unavailable"**
   (blocked off), while login + content CRUD keep working.
4. `domain_requests` queues the subdomain/addon-domain vhost for removal
   (`domains:process`).

Upgrading again goes back through the normal paid plan cards → Stripe checkout.

## 8. Recovery & Data Layer

- **Draft lifecycle**: unsaved 24h → saved 30 days → `paid` | `expired` |
  `abandoned`. `funnel:nudge` cron (every 15 min) expires stale drafts and
  emails `nudge_1h` / `nudge_24h` / `nudge_72h` to saved-unpaid drafts
  (deduped via `funnel_events`).
- **Tracking**: `funnel_events` per draft/step/event
  (`draft_created`, `step_N_saved`, `email_captured`, `address_chosen`,
  `checkout_started`, `purchase_completed`, nudges) + UTM on the draft and lead.
- **Lead stage**: `leads.funnel_stage` progresses `saved → checkout → won`;
  transitions only move forward.
- **Emails**: magic-link resume, 3 abandoned-cart nudges, post-payment welcome.
- **Idempotency/safety**: webhook skips paid drafts; draft codes are
  unguessable; throttle on draft-create + email-gate; Stripe signature verified
  when `STRIPE_WEBHOOK_SECRET` is configured.

## 9. Path Choices Summary

| Decision point | Options | Consequence |
|----------------|---------|-------------|
| Template card | landing-page / full-site, by industry | Sets `templates` row + starting content |
| Step 3 services | 1–6 items | `services.items[]` on the live site |
| Step 4 email | Save (email) / skip | 30-day draft + lead + magic link vs 24h expiry |
| Step 6 social proof | fill / skip (optional) | testimonial + why-choose-us sections |
| Step 7 tier | free / pro / premium | path vs subdomain vs custom domain + price |
| Step 7 add-ons | any active addon slugs | monthly/one-time line items + feature flags |
| Exit intent | buy / save / lose | jump to step 7 / step 4 / dismiss |
| Checkout | pay / abandon | webhook provisions vs nudge email series |
| Dashboard plan | upgrade / downgrade-to-free / cancel | Stripe checkout vs instant site-block path |
| Nameservers (premium) | customer repoints DNS | custom domain serves the site via addon domain |
