# Funnel Release Runbook — new.kfdigitals.com → kfdigitals.com

## Compliance

The legal/consent/billing compliance module is documented in
[SAAS_COMPLIANCE.md](SAAS_COMPLIANCE.md) — policy publishing, consent
evidence, cancellation flow, lifecycle notices, privacy requests, and the
`/staff/compliance` ops dashboard. Operational must-knows:

```sh
php spark compliance:renewal-scan --commit   # weekly cron — yearly renewal advance notices
php spark compliance:publish terms 1.1 --material  # policy updates — never edit DB rows
php spark readiness:check                     # Compliance category must pass pre-launch
```

## Flags & env

| Key | Default | Effect |
|---|---|---|
| `FEATURE_EXPRESS` | unset | `1` = express 3-stage builder becomes the default variant (still overridable per-visitor via `?v=legacy` / `?v=express`, remembered on `kf_variant` cookie) |
| `STRIPE_WEBHOOK_SECRET` | required in prod | Unsigned webhook payloads are **rejected in production**; dev-only bypass |
| `app.baseURL` | required | Drives magic links, unsubscribe links, set-password links, live-site URLs |

Cookies the funnel sets: `kf_sid` (1y — session measurement), `kf_variant` (90d — A/B stickiness).

## Deploy

```sh
./deploy-staging.sh          # rsync + composer --no-dev + spark migrate (staging)
```

Full deploys run migrations; `--files` skips them (code-only rollouts).

## Go-live gate (enterprise readiness)

Run before switching to real users. Any blocker failure exits non-zero.

```sh
vendor/bin/phpunit tests/unit/EnterpriseReadinessTest.php
php spark readiness:check --profile=production
READINESS_BASE=https://kfdigitals.com npx playwright test readiness --project=desktop
```

Check registry lives in `app/Services/Readiness/ReadinessAudit.php` —
`blocker` severities fail the gate, `warning` severities report only.
`--profile=production` additionally asserts `CI_ENVIRONMENT`,
`APP_DEBUG`, `app.baseURL` https and required env keys on the host it
runs on (run it on the server post-deploy).

### Health & monitoring

- `GET /health` — JSON liveness probe (`status`, `db`, `writable`,
  `environment`); point uptime monitors / LB health checks here.
- `GET /staff/health` — admin-only scorecard page rendering the same
  `ReadinessAudit` results; watch it for new blockers after changes.

### Credential rotation (post-exposure)

Stripe keys and three account passwords were previously committed to
the repo (`.env.example`, `README.md`). They are scrubbed now, but
scrubbing does not revoke them — rotate in the Stripe Dashboard and
reset the passwords before real users.

## Pre-release verification

```sh
php spark migrate              # confirm all migrations applied
vendor/bin/phpunit --no-coverage
for f in app/Controllers/FunnelController.php app/Controllers/CheckoutController.php \
         app/Views/funnel/*.php; do php -l "$f"; done
FUNNEL_BASE=https://new.kfdigitals.com npx playwright test --project=desktop
php spark funnel:report 7      # event pipeline sanity
```

## Post-deploy smoke

1. `GET /templates` — exact `$N one-time` on every card
2. `POST /create` (CSRF token from a template page) → lands on `/create/{code}`
3. `/create/{code}?v=express` → 3-stage shell; `?v=legacy` → 7-step
4. `POST /create/{code}/quote` → itemized `due_today` / `then_monthly` / `first_year`
5. `POST /checkout/{code}/session` → `checkout_url` (Stripe test-mode ok)
6. Webhook: `stripe listen --forward-to https://new.kfdigitals.com/stripe/webhook` + `stripe trigger checkout.session.completed`
7. `php spark funnel:report 1` — `purchase_completed` + `site_published` rows appear

## Rollback

- **Code:** `git checkout <prev> && ./deploy-staging.sh --files`
- **Flag-off express:** remove `FEATURE_EXPRESS` from `.env` — all visitors fall back to legacy immediately (cookie `?v=` overrides still honored)
- **Schema:** all funnel migrations are forward-only additive (new columns/tables) — a code rollback leaves no broken reads

## Webhook failures

- Events dedupe on `stripe_events.event_id` — a duplicate delivery exits early by design.
- A failed first delivery is NOT lost: the event id is not persisted until insert succeeds… **but** if provision throws after the dedupe insert, Stripe's own retry hits the dedupe and exits. Check `writable/logs` for `Provisioning failed for draft` and `spark funnel:report` for `purchases ≠ paid drafts`. **Known follow-up** (M6+): move the dedupe claim after provisioning or add a replay path.
- Manual replay: `spark` → re-deliver via Stripe Dashboard → Webhooks → Resend, or insert the row into `stripe_events` handling yourself.

## Domain queue

`spark domains:process` drains `domain_requests` where `status='pending'` (runs when uapi/exec unavailable at provision time). Failures → `status='failed'` + detail; re-queue manually after fixing uapi. The success page shows `domain_pending` while a create row is undelivered — the site is still reachable at the free `/{username}` path.

## Incident quick map

| Symptom | Where to look |
|---|---|
| Pay button does nothing | `writable/logs` Stripe session error; `funnel_events.checkout_error` |
| Paid but no site | `funnel:report` reconciliation; `domain_requests`; webhook signature |
| Site live but wrong address | `user_templates.domain`, `domain_requests` queue, `domains:process` |
| Set-password link 410s | `users.set_password_expires` (48h TTL) — re-provision by clearing `site_drafts.status` back from `paid` only via manual row edit + resend welcome |
| Nudge emails not sending | cron `spark funnel:nudge`, `leads.unsubscribed_at`, `funnel_events.nudge_*` |
