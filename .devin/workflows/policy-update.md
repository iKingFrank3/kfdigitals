---
description: how to publish a legal-policy update safely
---

# Publishing a legal-policy update

Follow this exactly — legal versions are immutable evidence.

1. Read `docs/SAAS_COMPLIANCE.md` section 2 first.

2. Decide materiality: does the edit change user rights, obligations, pricing,
   data practices, or liability? Yes = material. Typos/formatting/clarifications
   that don't change meaning = non-material. When unsure, treat as material.

3. Edit the policy source file `app/Compliance/Views/policies/{slug}.php`.
   Available slugs: terms, privacy, subscription-terms, refund-policy,
   acceptable-use, cookie-policy, accessibility, copyright.
   Use `{{company}}`, `{{email}}`, `{{address}}` placeholders — never hardcode.

4. Lint: `php -l app/Compliance/Views/policies/{slug}.php`

5. Render-check locally — start the dev server and load the CURRENT public
   page; note the publish does not change it until step 6:
   // turbo
   ```
   env 'app.baseURL=http://localhost:8080/' php spark serve --host 127.0.0.1 --port 8080 &
   ```

6. Publish a NEW version (never edit seeded rows):
   ```
   php spark compliance:publish {slug} {version} [--material]
   ```
   Version numbering: bump minor for edits (1.0 → 1.1), major for rewrites.
   Material publishes prompt for confirmation — type the version number.

7. Verify the public page shows the new version: `curl -s https://new.kfdigitals.com/{slug} | grep -o 'Version [0-9.]*'`

8. Run the compliance readiness checks:
   ```
   php spark readiness:check
   ```
   All Compliance-category checks must pass.

9. If material: confirm the reacceptance gate engages — log into a test
   account that accepted the older version; `/account` should redirect to
   `/account/reaccept` listing the updated document.

10. NEVER: edit rows in `legal_document_versions` directly, reuse a version
    number, or backfill `user_legal_acceptances`. Evidence is append-only.
