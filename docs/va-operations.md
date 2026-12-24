# VA Operations — Phase 1

Per-user capabilities let VAs run the revenue workflow without ever
touching customer billing or becoming the customer.

## Capability model

- Registry: `app/Config/StaffCapabilities.php` — 10 Phase-1 caps
  (enforced) + Phase-2 declarations (`customers.view`, `inbox.manage`,
  `funnel.view`) that exist so the model supports them but nothing
  checks them yet.
- Grants live in `staff_capabilities (user_id, capability)`.
  Admins pass every check implicitly — no rows needed.
- The `staff` filter accepts `cap:{capability}` route arguments and
  re-reads the table **every request**, so revoking a grant fails the
  next request: `['filter' => 'staff:cap:sites.edit_assigned']`.
- `StaffBase::can()`, `requireCap()`, `leadOwned()`, `assignedTo()`
  compose capability + ownership/assignment — the plan's rule: the
  two checks combine, never replace each other.
- `staff_audit` rows (+ warning log) are written by `StaffBase::audit()`
  on every staff state change.

## Lead lifecycle

`new → contacted → responded → qualified → preview_sent → proposal_sent →
checkout_sent → negotiation → won | lost | needs_template | not_interested`

- `won` is **payment-only** — set by `CheckoutController::provision`,
  never selectable in the UI (`LeadsController::CHOOSABLE` omits it).
- Ownership: `leads.owner_va_id`. A VA may touch leads they own or
  unowned (claimable) leads; admins reassign via `leads/owner`
  (`staff:admin`).
- `lead_interactions` logs call/email/meeting/note + follow-up dates;
  the send-stage transitions auto-log notes.

## Staff-minted funnel links

- `POST /staff/prospects/preview` (`sites.create_preview`): creates a
  `site_drafts` row (manifest preset, `utm_source=staff`,
  `created_by_staff_id`), links it to the lead, logs an interaction,
  moves the lead to `preview_sent`. Serves via the existing public
  `/create/{code}` builder.
- `POST /staff/prospects/checkout` (`checkout.create_link`): returns
  `/checkout/{code}` for a live draft → `checkout_sent`. **No price
  input exists in the request surface** — checkout renders catalog
  prices from `template_prices`/`hosting_plans`, so there is no
  discounting surface to abuse.

## Scoped site editing (no impersonation)

`CustomersController::impersonate` swaps the whole session user —
billing, password, every account route. Phase-1 editing instead uses
`$_SESSION['staff_edit'] = {va_id, user_id, site_id, at}` (8h TTL):

- `sites/enter` requires `sites.edit_assigned` **and** an
  `va_user_assignments` row (admins pass via `assignedTo()`).
- save/render/layout/upload go through `SiteEditorService` — writes
  land in `user_templates.draft_content` only. **There is no staff
  publish/discard route**; the customer publishes from `/account/site`.
- Uploads write under the customer's own `a{user_id}` namespace.
- `sites/submit-review` (`sites.submit_review`) flips the site's
  production task to `ready_for_review` and emails the customer to
  review + publish.
- Every scoped request re-checks cap + assignment — a revoked grant or
  unassignment closes the session immediately. `stopImpersonating`
  also clears `staff_edit`.

## Production queue

- `production_tasks` is created inside the paid-webhook transaction —
  unique `(user_id, draft_id)` makes Stripe retries exactly-once.
- The lead's `owner_va_id` becomes the build VA (auto-assign on
  conversion inserts a `va_user_assignments` row too); no owner →
  unassigned lane on the admin dashboard.
- Statuses: `pending → in_progress → awaiting_customer →
  ready_for_review → completed`. `waiting_on` surfaces who's blocking.

## Phase 2 — scoped surfaces

**Customer visibility.** `/staff/customers` (`customers.view`): VAs see
only customers with a `va_user_assignments` row; admins see everyone.
Customer detail requires the assignment — and the row's flags now gate
sections: `can_edit_templates` is required for `sites/enter` (scoped
edit), `can_view_analytics` reveals the billing/purchases card.
`can_manage_subscription` remains admin-only.

**Inbox.** `/staff/inbox` (`inbox.manage`): VAs see tickets/contacts
assigned to them *or unassigned*. Moving an unassigned row's status
auto-claims it. `inbox/assign` lets a VA claim to self only; assigning
to another staff user is admin-only. `contact_submissions.assigned_to`
was added by the VaPhase2 migration (`support_tickets.assigned_to`
already existed). Admins get `?scope=mine|unassigned` chips + a
reassign select.

**Lead claim.** `POST /staff/leads/claim` (`leads.assign`, VA-only):
takes `owner_va_id` on an *unowned* lead. Reassigning owned leads stays
`staff:admin` via `leads/owner`. The drawer shows a "Claim lead" button
on unowned rows for VAs holding the cap.

**Funnel.** `/staff/funnel` requires `funnel.view` (gate, not a scope).

**Reports.** `/staff/reports` (`reports.view`): interactions/day by
kind, follow-ups due, pipeline snapshot, send-stage conversion, and
production throughput — VA sees own stats, admin gets a per-VA selector
+ whole-team aggregate. `GET /staff/reports/data` is the JSON twin.
No new tables — metrics derive from `lead_interactions`,
`leads.owner_va_id`, and `production_tasks`. **Not seeded** for
existing VAs (new surface); grant via Team UI.

## Admin ops

- `/staff/team` → per-VA expandable capability checkboxes; save diffs
  grant/revoke (each change audited). Phase-2 caps show an amber `P2`
  badge and are grantable. New VAs get
  `StaffCapabilities::defaultVaSet()` (Phase-1 only).
- `/staff/leads?mine=1` scopes the list to the VA's leads.
- Dashboard shows "My production queue" (VA) + "Unassigned tasks" (admin).
- The VaPhase2 migration seeds `customers.view`, `inbox.manage` and
  `funnel.view` for existing VAs so nothing regresses on deploy.

## Verification

```bash
vendor/bin/phpunit --no-coverage        # 121 tests green
php spark migrate                      # VaOperations
php spark routes | grep staff          # cap: filters visible
VA_EMAIL=… VA_PASSWORD=… FUNNEL_BASE=… npx playwright test va-ops
```
