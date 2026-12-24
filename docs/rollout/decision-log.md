# Decision Log — Muse VA Rollout

Defaults chosen where the plan left a choice open.

| # | Decision | Choice | Rationale |
|---|---|---|---|
| D-1 | Provenance for legacy prod drafts (preset already merged into `content`) | Render-time "preset-subtraction": for non-demo renders, values identical to the theme's preset are treated as unset. | Only available signal for rows written before provenance existed; per-key compare means user-typed differences always win. Edge case (user verbatim-copies a demo value) documented — impossible to distinguish without a touched-map. |
| D-2 | Provenance for new drafts | `content` starts EMPTY (`'{}'`); preset never enters the draft. | Supersedes earlier `_demo` idea — preset is deterministically re-derivable from `template_id`, so nothing to store/strip and zero downstream risk (build/preview/checkout never see fiction). |
| D-3 | `_examples` keys in `content` | Treated as demo-only namespace; `Schema::sanitize`/strippers drop them; injected by renderer in demo mode only. | Matches existing preset.php comments ("never copied into buyer drafts"). |
| D-4 | Draft-preview render mode | Keep `mode='preview'` (URL handling, chat, nav) but add `$opts['demo']` flag; demo extras only when `demo=true`. | Minimal change: demo frame sets `demo=true`; draft preview and live default to false. `withPreviewExtras`, `shop/grid.php`, blog examples all gate on the flag. |
| D-5 | Max items per draft | 12 (plan default) | Plan §B4 decision defaults. |
| D-6 | Item fields | `{title:req, price:free-text≤20, image:https-only}` | Plan §B4 decision defaults; plain-text display price, no cart/stock. |
| D-7 | Consent audit columns (timestamp/version/source) | Not added — schema lacks them, no migration approved | Logged as outstanding item; `leads.marketing_consent` + `funnel_events` meta already capture value + time of the event. |
| D-8 | Muse credential delivery | `va:provision-muse --commit` prints the generated password ONCE to the operator's terminal; delivery via approved secure channel only. | Revised plan's secure-delivery gate supersedes the earlier paste-back request; never committed/logged/stored in repo; provisioning is blocked if no secure channel exists. |
| D-9 | IP allowlist for /staff | Implemented but OFF by default (env `staff.allowedIPs`) | Plan 0.2 prohibits enabling a restrictive allowlist in prod; mechanism ships disabled. |
| D-10 | Honeypot scope | `create*` AND `checkout*` (as the plan specifies). | CI4 `hasContent()` only rejects when the POST actually contains a non-empty `honeypot` field — Stripe session posts don't send it, so they pass untouched. |
