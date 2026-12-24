# Deviation Log — Muse VA Rollout

| # | Plan item | Deviation | Why / resulting behavior |
|---|---|---|---|
| DEV-1 | B2 new-draft provenance | Drafts store `'{}'`, not `content._demo` | Preset is re-derivable from `template_id` — empty content removes every downstream strip/stash burden. Decision log D-2 updated. |
| DEV-2 | B2 implementation location | `Schema::stripDemo()` (central helper) + `demo` render flag | One normalization point used by builder view, draft preview, renderInner, publish copy, and live render. |
| DEV-3 | B1 preview button location | Placed on `create.php` save step (engine builder), not `build.php` | All live themes are manifest-driven; `build.php` is the legacy path. |
| DEV-4 | B4 Instagram field name | `contact.instagram` (not `socials.instagram`/`instagram_dm`) | Contact section owns channel fields; DM button renders in `contact/split` + builder Contact step. |
| DEV-5 | B4 Mercantile variant | New `shop/collection.php` variant; mercantile + mercantile-full manifests point at it | Price-forward card row per plan's `items`/`collection` intent. |
| DEV-6 | C2 honeypot scope | Covers `create*` AND `checkout*` (not just `create*`) | CI4 `hasContent()` only trips on a *filled* honeypot field — Stripe session POSTs don't send it, so nothing legit is blocked. |
| DEV-7 | A3 `leads.view` capability | Grant `leads.manage` — no `leads.view` key exists in the registry | Plan said "(exact set pulled from StaffCapabilities.php)"; `leads.manage` is the real capability covering that surface. `StaffCapabilityRoutingTest` guards against typos. |
| DEV-8 | A1 provisioning mechanism | `php spark va:provision-muse` command (dry-run default) instead of raw SQL paste | Idempotent, transacted, audited (`va.muse_provisioned`), validates caps against the registry, prints password once to terminal for secure delivery. |
| DEV-9 | — | Repaired pre-existing corruption: `leads.php` JS string truncated at `r.preview_` (broke whole drawer script); `TemplateRenderer.php`/`BuilderSteps.php` mid-edit corruption on this drive | External-drive write-corruption gotcha; repaired + `php -l` verified. |
