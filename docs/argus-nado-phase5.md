# Argus Nado — Phase 5 polish

What this phase shipped and what still needs a human pass.

## Shipped

- **Compare page** `/argus/comparer` (`ArgusController@compare`, `argus/compare.blade.php`).
  Accepts `?a=brand/model&b=brand/model`. Unknown picks render an empty column
  (never 404) so the page always loads. Includes `noindex,follow` (compare pages
  are not SEO targets).
- **Feature tests** under `tests/Feature/`:
  - `ArgusRoutesTest` — flag on/off contract for hub, estimation, compare, and
    unknown brand slug.
  - `ArgusQuickEstimateTest` — validation + 404-when-flag-off for the JSON
    endpoint.
- **AR + FR lang namespace** `argus` seeded with the keys the compare page and
  nav use plus placeholders for the model page SEO title and thin-data banner.

## Follow-ups (not blocking Phase 5 sign-off)

- **Retrofit `__('argus.*')` into the Phase 1–4 views** (`index.blade.php`,
  `brand.blade.php`, `model.blade.php`, `estimation.blade.php`, all `_partials/*`).
  The spec (§7) calls for every string to go through the namespace; Phases 1–4
  shipped with hard-coded FR copy. The namespace + AR mirror is now in place, so
  this is a search-and-replace sweep. Review AR copy with a native speaker before
  flipping `argus.enabled` for the public.
- **Lighthouse / axe audit**: cannot be automated locally without Chrome + CLI
  tooling set up on the dev box. Manual checklist for the model page
  (`/argus/dacia/logan`) in Chrome DevTools Lighthouse (desktop profile):
  - Performance ≥ 90, SEO ≥ 95 (acceptance criterion §17.6).
  - Verify JSON-LD (`Product`, `AggregateOffer`, `Vehicle`, `FAQPage`) with
    [Google Rich Results Test](https://search.google.com/test/rich-results).
  - Verify `<meta name="viewport">` is present (regression after reprise bug).
  - Verify `html[dir="rtl"]` layout for AR (table, trend chart, ville tile).
  - Verify `rel=canonical` and both `hreflang` alternates on every Argus page.
  - axe DevTools pass — color contrast on `.arg-tile-median` (blue on white is
    fine) and on the Pro insights tile.
- **Nav entry retrofit**: a "Prix" / "الأسعار" item still needs adding to the 6
  navbar copies (AGENTS.md §4.1). Use `__('argus.nav.label')` to keep it
  bilingual. Still not automated (per spec §7 note "don't block on consolidating").
- **Cache purge**: when flipping `argus.enabled = true` for public, purge
  LiteSpeed page cache (AGENTS.md §2) — the homepage is page-cached and will not
  show the new nav entry otherwise.

## Running the new tests

Locally (PHP CLI on PATH):

```powershell
$env:Path = "C:\xampp2\php;" + $env:Path
php vendor/bin/phpunit --filter Argus
```

These tests do not need a seeded DB — they rely on `Setting::updateOrCreate`
through the app's existing settings store.
