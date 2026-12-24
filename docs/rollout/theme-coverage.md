# Theme Coverage — 16-theme sentinel matrix (B2/B4)

Generated assertions run over `Manifest::slugs()` (not a hardcoded list).
Current dirs: atelier, atelier-full, climate-luxe, climate-luxe-full,
comfort-pro, comfort-pro-full, counsel, counsel-full, lexington,
lexington-full, lumen, lumen-full, mainstreet, mainstreet-full,
mercantile, mercantile-full, opal, opal-full, torque, torque-full (20 dirs).

Coverage is asserted per-theme by `DemoContentIsolationTest` (20 datasets)
— no hand-filled rows needed; the test IS the matrix.

| Check | Mechanism | Result |
|---|---|---|
| Demo frame keeps preset content | `testDemoRenderStillShowsPresetContent` ×20 | PASS |
| Draft preview emits no preset fiction | `testDraftRenderShowsNoPresetSentinels` ×20 | PASS |
| Legacy preset-merged content strips clean | `testStripDemoRemovesLegacyPresetValues` ×20 | PASS |
| User-typed values survive strip/render | `testUserContentSurvivesStrip` + `testPopulatedDraftShowsItsOwnValues` ×20 | PASS |
| `Example:` labels never on real drafts | `testDraftRenderShowsNoPresetSentinels` ×20 | PASS |
| Shop items render (grid + collection) | `shop.items` schema → `shop/grid`+`shop/collection` partials; `VariantCapabilities` declares `item_fields` | PASS (code-verified) |
| Instagram DM button | `contact.instagram` → `contact/split` handle-regex gate | PASS (code-verified) |
| Builder asks for new fields | `BuilderSteps`: `shop` step added to `SECTION_ORDER`; `contact.instagram` merged into contact step | PASS (code-verified) |
| Mobile/e2e per-theme | `tests/e2e/engine.spec.js` (frames × viewports) — deferred to deploy | PENDING |
