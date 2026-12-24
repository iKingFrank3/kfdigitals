# Customer Portal (`/account`)

The customer dashboard lives at `/account`. The legacy
`/user/dashboard.php` SPA is retired — `Routes.php` issues a 301 to
`/account` and login/legacy links point there too.

## Structure

| Route | Controller | Purpose |
| --- | --- | --- |
| `GET /account` | `Account\PortalController::index` | Overview: site status, plan, leads, checklist |
| `GET /account/settings` | `PortalController::settings` | Profile + password, Stripe Connect status |
| `GET /account/site` | `Account\SiteEditorController::index` | Multi-page site editor (content + structure) |
| `GET /account/plan` | `Account\BillingController::index` | Plan & billing |
| `GET /account/leads` | `Account\LeadsController::index` | Lead inbox (`booking_requests`) |
| `GET /account/bookings` | `Account\BookingsController::index` | Booking requests + form settings |
| `GET /account/blog` | `Account\BlogController::index` | Posts CRUD (`blog_posts`) |
| `GET /account/shop` | `Account\ShopController::index` | Products, orders, Stripe Connect |
| `GET /account/analytics` | `Account\AnalyticsController::index` | Activity summary + upsells |

Auth: `App\Filters\AccountAuth` boots the legacy `kfdigitals_session`
PHP session and requires `$_SESSION['user']['id']`. All `/account` POSTs
pass through CI4 CSRF (`csrf_test_name`); the layout injects
`window.ACCOUNT.csrf{,Name}` and `acctPost()`/`acctToast()` helpers.

`AccountBase` loads user + latest `user_templates` row + template
manifest once, resolves `SiteFeatures`, and provides `accountView()`,
`requireFeature()` (returns the plan-gate upsell view), `ok()`/`bad()`.

## Site editor

`SiteEditorController` keeps published content in
`user_templates.content` and the working copy in
`draft_content` (new nullable column — see
`Database/Migrations/2026-11-02-000000_CustomerPortal.php`). Endpoints:

- `POST /account/site/save` — sanitized draft (`Schema::sanitize`)
- `POST /account/site/render` — `TemplateRenderer::renderParts()` for
  live preview swaps (iframe `postMessage`)
- `POST /account/site/layout` — per-page `layout.pages.{slug}.{order,hidden}`
  via `Schema::sanitizeLayout()` (manifest-whitelisted)
- `POST /account/site/publish|discard` — publish copies draft → content
  and sets `status=published`; discard clears the draft
- `POST /account/site/upload` — `UploadService::storeDraftImage()`
- `GET /account/site/frame` — full iframe render

Fields are rendered by `App\Services\FieldRenderer` (shared with the
funnel builder). Structure overrides are applied by
`TemplateRenderer::orderedSections()` at render time — they affect the
live site, not just the editor. Legacy (non-manifest) sites get the
`site_legacy` notice.

## Billing

- **Plan change** — existing Stripe sub: `priceFor()` finds/creates a
  Price on the plan's Product (`hosting_plans.stripe_product_id`, lazily
  created) and swaps the subscription item with prorations. No sub:
  Checkout Session in `subscription` mode. Downgrade to `starter`:
  `cancel_at_period_end`, then the `customer.subscription.deleted`
  webhook downgrades.
- **Billing Portal** — `POST /account/billing-portal` →
  `Stripe\BillingPortal\Session` (cards, invoices, cancel).
- **DFY services** — `POST /account/services/checkout` (one-time
  `payment` mode), recorded in `service_purchases` + merged into
  `user_templates.purchased_services`.
- **Landing → full** — `POST /account/upgrade-full/checkout` swaps
  `user_templates.template_id` to the `{slug}-full` sibling (content is
  schema-compatible across the pair).

### Webhook

`CheckoutController::webhook()` routes portal sessions by
`metadata.account_user_id` to `applyAccountPurchase()` (kinds: `plan`,
`services`, `upgrade_full`) — `service_purchases.stripe_session_id` is
unique so redelivery can't double-apply. `customer.subscription.updated`
syncs plan/cycle from subscription metadata. `applyPlanLocal()` writes
the NEW slug to `user_templates.plan` and the LEGACY slug to
`users.hosting_tier` (`starter→free, business→pro, pro→premium`) — never
run a `plan` value through `SiteFeatures::planSlug()`.

## Plan-gated tools

`requireFeature('booking'|'blog'|'shop'|...)` returns the upsell view
when the plan lacks the feature (`SiteFeatures`). Leads work on every
plan — `booking_requests.lead_status` (`new|contacted|won|lost`) +
`lead_notes` power the inbox. Bookings additionally uses
`booking_settings` (form title, services, availability, notify email).
Shop checkout pays out via the customer's own Stripe account
(`shop/connect` → OAuth → `shop/callback`); legacy
`stripe_oauth_callback.php` still works and redirects to
`/account/shop`. Stripe Connect requires `STRIPE_CONNECT_CLIENT_ID` +
`STRIPE_SECRET_KEY` env vars.

## Tests

`tests/unit/CustomerPortalTest.php` covers `Schema::sanitizeLayout`
edge cases (unknown pages/sections, partial order, hide-all),
`FieldRenderer` output, and `TemplateRenderer::orderedSections()`
override application.

## Known gaps

- No site-traffic table yet — analytics aggregates leads/orders/posts
  only.
- `invoice.payment_failed` isn't handled; `customer.subscription.deleted`
  covers final cancellation.
- Migration is additive (`down()` is a no-op per forward-only policy).
