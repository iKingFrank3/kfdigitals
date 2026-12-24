# Template authoring guide

How to build a new template line for the schema-driven template engine. Written
as a contract plus a recipe — every rule below points at the file that enforces
it. Follow it end to end and the result passes tests, renders in the builder,
and is sellable on staging.

Working example in-repo: the **Counsel** line (`counsel` / `counsel-full`),
built verbatim from §C.

---

## A. Mental model

**One template line = two theme directories.** `app/Templates/Themes/{slug}` is
the landing page, `{slug}-full` is the multi-page site. Each directory holds:

- `manifest.php` — returns the manifest array (sections, variants, pages).
- `preset.php` — returns content-v2 seed data copied into every new draft.
- `shared.php` — optional; data shared by the pair (industry, palettes, fonts,
  style). `Manifest::load` merges it under the manifest via
  `array_replace_recursive`, so manifest keys win. Each of the two dirs keeps
  its own identical copy.

**Render path** (`app/Services/TemplateRenderer.php`):
`render(slug, content, mode, page)` → `Manifest::load` (validates; throws on
problems) → `resolvePage` maps the URL to a page key → each entry in
`pages.{slug}.sections` renders `app/Templates/Sections/{key}/{variant}.php`
with the `$S` context → wrapped in document chrome: nav, footer, `--c-*` body
vars, Google-font link, `site.css`, and `siteScript()` (nav burger, delegated
form fake-success, chat pill — emitted on **every** render, live and preview).

**The builder is driven by the same manifest.**
`BuilderSteps::for(manifest)` walks `pages.*.sections` in first-use order,
maps sections to steps (`SECTION_ORDER`), and `fieldsFor` intersects the
schema's field list with what the section actually renders (manifest
`sections.*.fields`, then `VariantCapabilities`). **The template decides what
the buyer is asked for** — no manifest entry, no step.

**Content v2 is the single source of truth** (`Schema::SECTIONS` in
`app/Templates/Schema.php`). Templates never invent content keys: if a value
isn't in the schema, there is no input that can produce it. `Schema::sanitize`
drops unknown keys server-side anyway.

---

## B. Contracts

### B.1 Manifest keys

Enforced by `Schema::validateManifest` (called inside `Manifest::load` — an
invalid manifest throws at render time, and `TemplateEngineTest` fails first).

| Key | Required | Notes |
|---|---|---|
| `name` | yes | Display name shown in the gallery/nav fallback. |
| `industry` | yes | Free-form slug (`'hvac'`, `'legal'`); feeds `KFChatbotData.industry`. |
| `type` | yes | `'landing'` or `'full'`. |
| `palettes` | yes | `name => {label, bg, ink, primary, on_primary, accent, surface, muted}` — all 7 slots must be `#rrggbb`. First palette is the fallback. |
| `fonts` | yes | Keys allowed: `heading`, `body`, `import` only. |
| `pages` | yes | `slug => {title, nav?, banner?, sections[]}`. At least one page. `''` is home. |
| `sections` | yes in practice | `key => {variant, fields?}`. Every section key used in `pages` **must** be declared here (validator checks). |
| `tier` | no | `'standard'` / `'premium'` — pricing/docs signal. |
| `sections.*.fields` | no | Restrict which schema fields the builder asks. Omit = all fields (subject to `VariantCapabilities`). |
| `features` | no | `blog`/`shop` => `'included'` \| `'optional'` \| `'unavailable'` (default unavailable). Gated by `SiteFeatures` vs the plan's feature list. |
| `style.radius` | no | Becomes `--t-radius` (buttons, cards, photos). |
| `style.nav`, `style.tone` | no | **Declared but not consumed by the renderer.** Don't rely on them. |
| `builder` | no | Ordered step override for `BuilderSteps` — almost never needed. |

### B.2 Palette slots — what each paints

The renderer writes `--c-{slot}` on `<body>`; `templates.css` consumes them.
Your palette is the entire color story — partials never hardcode hex.

| Slot | Paints |
|---|---|
| `bg` | Page background, nav background. |
| `ink` | Headings, body text, nav links, burger lines. |
| `primary` | Primary buttons, nav mark, link hover, stats band + CTA band backgrounds. |
| `on_primary` | Text/icons sitting on `primary` (button labels, stats/CTA band text). |
| `accent` | Stars, numbered-row indices, stat numbers (`minimal`), arrows. |
| `surface` | `.t-alt` sections, cards, forms, banner borders. |
| `muted` | Secondary text: subheadings, prose, card text, captions. |

Contrast rules (WCAG AA, enforced by eye — no automated check):

- `on_primary` on `primary` ≥ 4.5:1.
- `muted` on `bg` ≥ 4.5:1; `ink` on `bg` ≥ 7:1.
- `accent` on `bg` ≥ 3:1 (it renders small text).
- If a palette is dark, `surface` must still read as a panel against `bg`.

Ship 2–4 palettes with distinct moods, not 4 shades of the same idea.

### B.3 Fonts

```php
'fonts' => [
    'heading' => 'Playfair Display, Georgia, serif',      // CSS family stack
    'body'    => 'Source Serif 4, Georgia, serif',
    'import'  => 'https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Source+Serif+4:ital,wght@0,400;0,600;1,400&display=swap',
],
```

- `import` becomes the `<link>` in the document head — always end with
  `display=swap`.
- `heading`/`body` become `--f-heading`/`--f-body`. Buttons and nav use the
  body stack, so a display face that's illegible at 14px will hurt.

### B.4 Pages

- `''` is home. Every other key is a path segment (`'about'`, `'services'`).
- `'nav' => false` keeps a page routable but out of the header/footer nav.
- `'banner' => false` suppresses the automatic title banner the renderer
  prints on non-home pages (home never gets one anyway).
- Parameter pages: `'services/{service}'` matches `services/ac-repair` and
  puts `params.service = 'ac-repair'` in `$S`. Parameterized pages are always
  excluded from nav (`Manifest::navPages`).
- Per-page variant override: a page entry may be
  `['section' => 'services', 'variant' => 'detail']` instead of the string
  `'services'` — same content, different partial (this is how
  `services/{service}` pages render `services/detail`).
- A section may appear on several pages; the builder asks its fields once.

### B.5 Features

`features` declares what a line *can* do, not what it does. `SiteFeatures::for`
combines manifest mode with the plan's feature list:

- `included` — always on for this template (e.g. `blog` on full sites).
- `optional` — on only when the plan qualifies **and** the buyer opted in.
- `unavailable` (or undeclared) — never renders; feature partials early-return.

### B.6 Section partial contract

Partials live at `app/Templates/Sections/{key}/{variant}.php` and receive
`$S` (see `Section.php` docblock):

| `$S` key | Contents |
|---|---|
| `data` | This section's slice of content (`$c['services']`). |
| `c` | The whole content array (`$S['c']['brand']['phone']`). |
| `manifest` | The merged manifest. |
| `palette` | Resolved palette map. |
| `features` | Resolved feature flags. |
| `preview` | `true` in previews (examples allowed), `false` live. |
| `page` / `page_def` / `params` | Resolved page slug, page def, URL params. |
| `url` | `callable(slug)` → page URL (respects preview-iframe `?page=` links). |
| `index` | Position of the section on the page. |

Helpers on `App\Templates\Section` (alias as `H`):

- `H::h($v)` — HTML-escape. **`H::v($data,'path')` — escaped dot-path read.**
- `H::bind('path')` — `data-bind` attribute marking where a schema path
  renders. **Every user-visible value must carry it** — the drift test and
  the preview's scroll/highlight rely on it. Item fields use indexed paths:
  `H::bind("team.items.{$i}.name")`.
- `H::link($cta, 'hero.primary_cta', $class, $fallbackUrl)` — schema-driven
  `<a>` (renders '' when label empty; URL passed through `Schema::safeUrl`).
- `H::tel($phone, $class)` / `H::mailto($email, $class)` — contact links.
- `H::icon($key)` — glyph from `Schema::ICONS`.
- `H::stars($n)` — ★ rating markup. `H::img($src,$alt,$class,$bind)` — lazy
  `<img>` or ''. `H::paras($text)` — multi-line text → `<p>`s.
- `H::slugify($title)` — must match the `{service}` URL segment.

Hard rules for partials:

1. **Escape everything** through `H::*` — content is user input.
2. **Skip empty items** (`if ($title === '') continue;`) — the preset ships
   full data, buyers don't.
3. **No per-section `<script>`** — it dies in the builder's postMessage
   `innerHTML` swap. Interactive behavior belongs in
   `TemplateRenderer::siteScript()` (delegated listeners).
4. **Honor the `_examples` flag** — review partials badge
   `$S['data']['_examples']` items as "Example"; they never reach live.
5. **Empty sections hide on live automatically** — the renderer calls
   `sectionHasContent`; a partial that always emits markup when its data is
   empty still won't render live. Don't fight it.

### B.7 Builder interaction

- Step list: `basics` → `look` (palette+logo) → one step per rendered section
  in `BuilderSteps::SECTION_ORDER` (hero, services, about, gallery, reviews,
  team, faq) → `contact` (brand contact fields) → `save` → `launch`.
- A section becomes a step only if it's used in `pages` **and** has at least
  one field after filtering — `stats`, `cta`, `contact`, `blog`, `shop`, `seo`
  never become steps (not in `SECTION_ORDER`).
- `fieldsFor` asks for: manifest `sections.{key}.fields` if set → else
  `VariantCapabilities` `fields`/`item_fields` if mapped → else all schema
  fields. **Rule: if your variant doesn't render a field, declare it** (in the
  manifest or `VariantCapabilities`) or buyers get a dead input that saves
  but never displays.
- Preview vs live: preview shows `_examples` content (reviews/posts/products)
  and empty sections; live hides empty sections and never shows examples.
- `data-bind` + the renderer's `data-section="{key}"` wrapper are what make
  step changes scroll to and flash the right part of the preview.

### B.8 Preset rules

- `preset.php` returns content v2. It is **copied verbatim into every new
  draft**, so it must pass `Schema::sanitize` with zero errors —
  `TemplateEngineTest::testPresetsAreContentV2AndSanitizeClean` asserts this.
- Write real copy in the industry's voice. This is what the buyer sees
  rendered 5 seconds after picking the template — lorem kills the sale.
- `_examples` (`reviews`, `posts`, `products`) are preview-only fillers read
  via `Manifest::exampleReviews/examplePosts/exampleProducts`; the key itself
  is never copied into buyer drafts by sanitize (it's not in the schema).
- Images: remote stock URLs, `https://images.unsplash.com/{id}?w=1600&q=80&auto=format&fit=crop`
  (hero ~1600w, section ~1200w, cards ~800w). Pick art direction that fits the
  industry; every image needs a working `alt` via the title/heading.

---

## C. Recipe

Numbered, in order. Counsel (§D) followed this verbatim.

1. **Scaffold** — `php spark templates:make {slug} --industry=legal --name="Counsel"`
   creates `Themes/{slug}/` + `Themes/{slug}-full/` (copy `--from={slug}` to
   fork an existing line) and prints the remaining checklist.
2. **Choose variants per section** — see the catalog in C.1. Only add a new
   variant if no existing one delivers the look (C.2).
3. **Palettes, fonts, radius** — in `shared.php` (B.2/B.3).
4. **Pages** — landing: one `''` page. Full: home + interior pages; include
   `services/{service}` if you want per-service detail pages, `blog` if
   `features.blog` is `included`.
5. **Presets** — write `preset.php` in each dir (full can
   `require __DIR__.'/../{slug}/preset.php'` and extend, as Comfort Pro does).
6. **DB rows** — migration that renames/inserts `templates` rows (slug **must**
   equal the dir name) and a `template_prices` row per type
   ($199 landing / $499 full for standard, $299/$599 premium).
7. **Build CSS** — `npm run build:css` (deploy-staging.sh also runs it).
8. **Verify** — `php -l` every new file →
   `./vendor/bin/phpunit tests/unit/TemplateEngineTest.php` →
   `php spark templates:fixture {slug}` → open the printed builder URL →
   Playwright (`tests/e2e/engine.spec.js`) → the §D checklist.

### C.1 Variant catalog

| Section | Variant | Look |
|---|---|---|
| hero | `centered` | Centered column over optional full-bleed photo. |
| hero | `refined` | Split copy/image, editorial type (Climate Luxe). |
| hero | `urgent` | Bold max-width headline, pill kicker, phone CTA (Comfort Pro). |
| services | `cards` | Icon cards; titles link to detail pages when declared. |
| services | `list` | Numbered rows, quiet editorial. |
| services | `columns` | Two-column practice-area list, serif titles, no icons (Counsel). |
| services | `detail` | Single-service page body for `services/{service}`. |
| stats | `band` | White-on-primary strip. |
| stats | `minimal` | Inline figures, accent numbers. |
| gallery | `grid` | Uniform photo grid with captions. |
| gallery | `masonry` | CSS-columns portfolio wall, natural ratios, hover captions (Atelier). |
| reviews | `cards` | Starred quote cards. |
| reviews | `quote` | Large pull-quotes with giant “ mark. |
| about | `split` | Copy left, photo right. |
| faq | `list` | Native `<details>` accordions, no JS. |
| team | `grid` | Round-photo member cards. |
| cta | `band` | Primary-color strip with buttons. |
| cta | `elegant` | Quiet centered prompt. |
| contact | `split` | Info column + quote form (+ booking when the plan allows). |
| blog | `grid` | Post cards; feature-gated, example posts in preview. |
| shop | `grid` | Product cards; feature-gated. |
| seo | `default` | Renders nothing; feeds document head. |

### C.2 Adding a variant (only when the catalog can't do it)

1. `app/Templates/Sections/{key}/{variant}.php` — follow B.6 (`$S`, `H::*`,
   `data-bind` on everything, no `<script>`).
2. CSS in `resources/css/templates.css` — **tokens only**
   (`var(--c-*)`, `var(--f-*)`, `var(--t-radius)`), never hex. New classes get
   `t-` prefixes matching the existing naming.
3. `VariantCapabilities` entry — declare `fields`/`item_fields` so the builder
   doesn't ask for inputs the variant ignores (e.g. `services/columns` drops
   `icon`).
4. `npm run build:css`, then the drift test
   (`testEveryManifestSectionHasAPartial`) and a `data-bind` sanity check.

Worked example: `Sections/services/columns.php` was added for Counsel — a
serif two-column index of practice areas with rules between items, which
neither `cards` (icons, boxes) nor `list` (numbered, single column) delivered.

---

## D. Quality bar — "Claude Fable High"

Before calling a line done, review the rendered preview (all palettes, 375px
and desktop):

- **Hierarchy**: headline is unmistakably the largest element; section
  headings share one scale; nothing competes with the primary CTA.
- **Spacing rhythm**: sections breathe consistently; a visitor can tell where
  one section ends and the next begins without reading.
- **Contrast**: run the B.2 checks on every palette — especially `muted` and
  `on_primary`.
- **Mobile at 375px**: no horizontal scroll, hero copy doesn't collide with
  the image, buttons are thumb-sized, nav collapses correctly.
- **Copy tone**: preset text sounds like a real business in that industry —
  concrete claims, not adjectives. No lorem, no "Your headline here".
- **Image art direction**: consistent subject/mood across all images in a
  line; they're placeholders but they sell the design.
- **Distinctness**: put it next to its sibling lines — if swapping the logo
  makes it indistinguishable, the variant/palette/font choices aren't doing
  their job.
- **States**: preview with empty sections, with 1 item, with max items —
  nothing should collapse or look broken.

---

## E. Gotchas

- **slug == dir == templates.slug.** `Manifest::exists` checks the dir;
  `templates:fixture` requires the DB row. All three must match exactly.
- **Wildcard paths.** `Schema::fieldList` emits `items.*.field` paths for the
  drift guard; partials bind indexed paths (`items.0.title`). Don't bind
  `items.*.*` in markup.
- **External drive write corruption.** Multi-part writes to `/Volumes/onn.
  Drive` occasionally garble file tails — `php -l` every PHP file after
  editing, `sed -n` spot-check the end of heredoc-heavy files.
- **`._` AppleDouble files.** macOS drops them everywhere; phpunit and the
  loader can trip on them — delete before committing/testing.
- **site.css is version-pinned** (`?v=filemtime`) but staging serves assets
  with `max-age=604800` — unversioned CSS links strand fixes for a week.
- **CSRF on `create*`/`checkout*`.** Any new POST in the builder needs
  `csrf_test_name` or it 403s.
- **`brand.city` appears in two builder steps** (basics + contact) — e2e
  locators must scope to `.cb-step.on`.
- **Local hosts are exempt from the custom-domain router** — if a funnel
  route 404s on localhost, check `Routes.php` host handling first.
- **`style.nav` / `style.tone` are read by nothing** — declared for future
  use; don't design around them.

### Known limitation

Builder step titles and field labels are global constants
(`BuilderSteps::SECTION_ORDER`, `Schema::SECTIONS[*].label`). Counsel renders
"practice areas" but the builder still titles the step "Your services". A
`sections.*.labels` manifest override is a possible follow-up — until then,
keep preset copy clear about what each field becomes.

---

## F. Verification checklist

```bash
php -l app/Templates/Themes/{slug}/manifest.php       # every new file
./vendor/bin/phpunit tests/unit/TemplateEngineTest.php
php spark templates:fixture {slug}                   # prints builder/preview URLs
npm run build:css
FUNNEL_BASE=http://localhost:8080 npx playwright test tests/e2e/engine.spec.js
./deploy-staging.sh                                  # full deploy when a migration is involved
```
