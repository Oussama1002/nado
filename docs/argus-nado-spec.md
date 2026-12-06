# Argus Nado — Implementation Spec

**Status:** ready for implementation
**Owner:** TBD
**Depends on:** `App\Services\Valuation\*` (already built), `price_history` table (already migrated)
**Domain:** nado.ma (FR primary, AR mirror)

This spec is intentionally self-contained. An agent should be able to read only this file + `AGENTS.md` and ship. Where behavior is ambiguous, follow the **Decisions** box in each section — do not re-litigate.

---

## 0. Why we're building this

Moroccan buyers and sellers have no trusted public price reference for used cars. Argus Nado becomes that reference: a free, SEO-indexed section of nado.ma that tells anyone what any car model should cost, powered by live Nado listings and the existing `VehicleValuationService` engine.

**Business goals**
1. Rank #1 on Google for "prix {modèle} occasion Maroc" long-tail queries.
2. Feed the vente funnel: estimator → pre-filled listing.
3. Give pros a reason to upgrade (Pro insights behind plan).

**Non-goals (for v1)**
- No user accounts required — Argus is 100 % public.
- No trim-level breakdown in v1 (model + year + km bands only).
- No regional pages in v1 beyond the city-breakdown tile on the model page.
- No external price feeds — pure Nado data.

---

## 1. Architecture at a glance

```
┌────────────────────────────────────────────────────────────┐
│  Public pages  (Blade + inline CSS/JS per project rules)   │
│  /argus · /argus/{brand} · /argus/{brand}/{model}          │
│  /argus/estimation (3-step wizard)                         │
└────────────────┬───────────────────────────────────────────┘
                 │
                 ▼
┌────────────────────────────────────────────────────────────┐
│  ArgusController          (thin — view composition)        │
│  ArgusEstimationController (wizard + estimate endpoint)    │
└────────┬────────────────────────┬──────────────────────────┘
         │                        │
         ▼                        ▼
┌─────────────────────┐    ┌──────────────────────────────┐
│ ArgusAggregator     │    │ VehicleValuationService      │
│  (NEW service)      │    │  (EXISTING, reuse as-is)     │
│  medians, bands,    │    │  returns detailed valuation  │
│  trend, by-ville    │    │  via calculate(...)          │
└────────┬────────────┘    └──────────────────────────────┘
         │
         ▼
┌─────────────────────────────────────────┐
│ MySQL                                   │
│  annonces · price_history ·             │
│  argus_snapshots (NEW, 1 new migration) │
└─────────────────────────────────────────┘

Nightly cron: argus:refresh  →  recomputes top-N models, writes snapshots,
                                primes cache, regenerates sitemap-argus.xml
```

**Design principles**
- **Thin controllers, fat services.** All aggregation lives in `ArgusAggregator`.
- **Everything cacheable.** Model-page SQL fires at most once per hour per (brand, model).
- **Pure-function valuation.** The estimator endpoint is stateless, no DB writes.
- **Feature-flagged.** `argus.enabled` kill-switch routes 404 and hides nav.
- **Follow the project style**: inline CSS/JS in Blade, no new `public/` assets (avoids the separate-docroot copy — see AGENTS.md §4.2).

---

## 2. Routes

Add to `routes/web.php` under a `feature:argus.enabled` middleware group:

```php
Route::middleware('feature:argus.enabled')->group(function () {
    Route::get('/argus', [ArgusController::class, 'index'])->name('argus.index');
    Route::get('/argus/estimation', [ArgusEstimationController::class, 'show'])->name('argus.estimation');
    Route::post('/argus/estimation/compute', [ArgusEstimationController::class, 'compute'])
        ->middleware('throttle:30,1')->name('argus.estimation.compute');

    Route::get('/argus/quick-estimate', [ArgusController::class, 'quickEstimate'])
        ->middleware('throttle:60,1')->name('argus.quick');

    Route::get('/argus/{brand}', [ArgusController::class, 'brand'])->name('argus.brand');
    Route::get('/argus/{brand}/{model}', [ArgusController::class, 'model'])->name('argus.model');
    Route::get('/argus/{brand}/{model}/{year}', [ArgusController::class, 'modelYear'])
        ->where('year', '[0-9]{4}')->name('argus.model.year');

    Route::get('/argus/comparer', [ArgusController::class, 'compare'])->name('argus.compare');
});
```

**Slug handling:** `{brand}` and `{model}` are kebab-case slugs computed from `Brand::name` / `Modele::name` with `Str::slug($name)`. Resolve inside the controller (do NOT rely on route-model-binding because names are not slugs in the DB). On miss → 404. If the brand is correct but the model is unknown, redirect to `/argus/{brand}` with a flash message.

**Query string knobs** on `/argus/{brand}/{model}`:
- `?year=2019` → scrolls to that row in the table
- `?ville=casablanca` → shades the ville tile
- `?km=85000` → pre-fills the quick estimator

---

## 3. Data model

### 3.1 New migration

`database/migrations/2026_12_05_000001_create_argus_snapshots_table.php`

```php
Schema::create('argus_snapshots', function (Blueprint $table) {
    $table->id();
    $table->string('brand_slug', 80)->index();
    $table->string('model_slug', 120);
    $table->unsignedSmallInteger('year')->nullable()->comment('NULL = all years');
    $table->string('city_slug', 80)->nullable()->comment('NULL = national');
    $table->unsignedInteger('listings_count');
    $table->decimal('price_median', 12, 2)->nullable();
    $table->decimal('price_p25', 12, 2)->nullable();
    $table->decimal('price_p75', 12, 2)->nullable();
    $table->decimal('km_median', 10, 0)->nullable();
    $table->timestamp('snapshot_at')->index();
    $table->timestamps();

    $table->index(['brand_slug', 'model_slug', 'year', 'city_slug', 'snapshot_at'], 'argus_lookup');
});
```

- Idempotent (`Schema::hasTable` guard like other migrations in this repo).
- Run in prod per AGENTS.md §2 with `--path=... --force`.

### 3.2 Reused tables (no changes)

- `annonces` — source of listings. Filter: `status = 'approved'` (or whatever the current "visible" flag is — verify with `AnnoncesController@index`), `deleted_at IS NULL`.
- `price_history` — trend chart data.
- `brands`, `models` — taxonomy. **Watch out**: `annonces.mark` / `annonces.modele` hold **IDs** on new rows but **names** on legacy rows (AGENTS.md §4.5). The aggregator MUST handle both:
  ```sql
  WHERE (annonces.mark = :brand_id OR annonces.mark = :brand_name)
    AND (annonces.modele = :model_id OR annonces.modele = :model_name)
  ```
- `villes` — city breakdown.
- `settings` — feature flag + tuning knobs.
- `owner_reviews`, `model_guides` — surfaced on the model page.

### 3.3 Settings seeded (in `database/seeders/SettingsSeeder.php`)

Add under group `argus`:

| Key | Type | Default | Description |
|---|---|---|---|
| `argus.enabled` | bool | `true` | Master kill-switch (routes 404 if off) |
| `argus.min_listings_to_publish` | int | `10` | Below this, show "données insuffisantes" and `noindex` |
| `argus.cache_ttl_minutes` | int | `60` | Hot-cache TTL |
| `argus.show_pro_insights` | bool | `true` | Gate the Pro tile on Pro Plus |
| `argus.snapshot_top_n` | int | `200` | Nightly job rebuilds top-N models |
| `argus.price_band_pct` | int | `8` | +/- % around median for the "bonne affaire / cher" gauge |

Add an entry in `SettingsController::GROUPS`:
```php
'argus' => ['label' => 'Argus Nado', 'icon' => 'bi-graph-up-arrow'],
```

---

## 4. Services

### 4.1 `App\Services\Argus\ArgusAggregator` (NEW)

Pure aggregator. No HTTP, no views. Every method returns an array suitable for a Blade partial.

```php
namespace App\Services\Argus;

class ArgusAggregator
{
    public function __construct(
        private \App\Services\Valuation\VehicleValuationService $valuation,
        private \App\Services\Valuation\ValuationBaseResolver $base
    ) {}

    /**
     * Full model page payload.
     * @return array{
     *   brand: array{id, name, slug, logo},
     *   model: array{id, name, slug},
     *   headline: array{median, listings_count, sales_count_12m, updated_at},
     *   by_year: array<int, array{year, median, p25, p75, count, km_median}>,
     *   by_year_km_band: array<int, array<string, array{median, count}>>,  // km bands: lt30k / 30-60k / 60-100k / gt100k
     *   trend_12m: array<int, array{month, median, count}>,
     *   by_ville: array<int, array{city, median, count, delta_pct}>,
     *   options_impact: array<int, array{key, label, pct}>,
     *   similar_models: array<int, array{brand, model, median, count}>,
     *   live_listings: array<int, Annonces>,
     *   owner_reviews: array<int, OwnerReview>,
     *   confidence: string, // HIGH|MEDIUM|LOW
     * }
     */
    public function modelPage(int $brandId, int $modelId): array;

    /** Just the headline + table — used by brand hub page cards. */
    public function modelSummary(int $brandId, int $modelId): array;

    /** Quick-estimate (sync, pure, sub-100ms). */
    public function quickEstimate(int $brandId, int $modelId, int $year, int $km, ?string $city = null): array;

    /** Returns N most-searched models for the /argus hub. Uses listings_count desc as a proxy. */
    public function topModels(int $limit = 24): array;

    /** For the brand page: all models of a brand with minimum listings. */
    public function modelsOfBrand(int $brandId): array;

    /** For the ville tile: nationwide median vs city median → delta %. */
    public function cityBreakdown(int $brandId, int $modelId): array;
}
```

**Caching strategy** (inside the service, not controllers):
- `modelPage` → `Cache::remember("argus:v1:model:{$brandId}:{$modelId}", $ttl, ...)` with `$ttl = settings('argus.cache_ttl_minutes') * 60`.
- `quickEstimate` is **not cached** — too many inputs; the valuation engine is pure and fast.
- Flush keys from `Setting::saved()` observer when any `argus.*` changes.
- Flush keys from a `Annonces::saved()` observer, but ONLY for the touched model (narrow key). Add a `tags(['argus'])` tag so the admin can purge the whole namespace from `/admin/settings/argus`.

### 4.2 `App\Services\Valuation\VehicleValuationService` (REUSE, no changes)

The constructor needs `ValuationRules::load()['values']` — follow the existing pattern in whatever already wires this (likely `EstimationController` or similar). Bind in `AppServiceProvider` if not already bound:
```php
$this->app->singleton(VehicleValuationService::class, function () {
    return new VehicleValuationService(\App\Services\Valuation\ValuationRules::load()['values']);
});
```

`quickEstimate` calls it with:
```php
$vehicle = [
    'fuel' => 'essence',           // default — the UI collects it only in the full wizard
    'km' => (int) $request->km,
    'first_registration' => Carbon::create($year, 1, 1),
    'brand_tier' => $this->tierFor($brand),  // mapping table, see 4.4
    'condition_mechanical' => 'bon',          // defaults in quick mode
    'condition_body' => 'bon',
    'condition_interior' => 'bon',
    'maintenance' => 'inconnu',
    'owners' => '1',
    'accident' => 'aucun',
    'options' => [],
];
```

### 4.3 `App\Services\Valuation\ValuationBaseResolver` (REUSE)

Call `resolve($brandName, $modelName, $year)` — it already handles comparable-listing counting and confidence.

### 4.4 Brand tier mapping

Add `config/argus_brand_tiers.php`:
```php
return [
    'budget'     => ['dacia', 'renault', 'peugeot', /* ... */],
    'mainstream' => ['volkswagen', 'ford', 'hyundai', /* ... */],
    'premium'    => ['bmw', 'audi', 'mercedes', /* ... */],
    'luxury'     => ['porsche', 'maserati'],
    'ultra'      => ['ferrari', 'lamborghini', 'rolls-royce'],
];
```
If a brand isn't listed → tier `mainstream` (the Valuation service's default).

---

## 5. Controllers

### 5.1 `App\Http\Controllers\ArgusController`

```php
public function index()         // /argus         — hub, top models, top brands, CTA estimator
public function brand($slug)    // /argus/{brand} — brand page with grid of models
public function model($bs, $ms) // /argus/{brand}/{model} — THE money page
public function modelYear(...)  // same, scrolled & filtered to year
public function compare()       // /argus/comparer?a=slug1&b=slug2 — side-by-side (v1: 2 models max)
public function quickEstimate(Request $r) // GET json: {brand,model,year,km,ville?} → {low, median, high, band}
```

Each `view()` call uses the `argus.*` Blade namespace (`resources/views/argus/`).

Validation on `quickEstimate`:
```php
$validated = $request->validate([
    'brand' => 'required|string|max:80',
    'model' => 'required|string|max:120',
    'year'  => 'required|integer|min:1990|max:' . (date('Y') + 1),
    'km'    => 'required|integer|min:0|max:500000',
    'ville' => 'nullable|string|max:80',
]);
```

### 5.2 `App\Http\Controllers\ArgusEstimationController`

```php
public function show()                    // GET /argus/estimation — 3-step wizard view
public function compute(Request $r)       // POST /argus/estimation/compute — returns full valuation
```

The compute response includes the decomposition (every step from `VehicleValuationService::calculate`) so the Blade can render the "base → age → km → condition → options" waterfall.

Two primary CTAs in the result view:
1. "Publier cette annonce maintenant" → redirects to `/vente/formulaire?prefill=<signed-token>`
   The token is a `Crypt::encryptString(json_encode($payload))` with a 15-min TTL, decoded by `VenteController@form` to pre-fill the modal. **Do NOT put raw data in the URL.**
2. "Recevoir une offre instantanée" → `/reprise/formulaire` (existing).

---

## 6. Views

File tree (new):
```
resources/views/argus/
├── index.blade.php          # /argus hub
├── brand.blade.php          # /argus/{brand}
├── model.blade.php          # /argus/{brand}/{model}    ← biggest template
├── compare.blade.php        # /argus/comparer
├── estimation.blade.php     # /argus/estimation wizard
├── _partials/
│   ├── headline.blade.php
│   ├── price_table.blade.php
│   ├── trend_chart.blade.php     (inline SVG, no external chart lib)
│   ├── ville_breakdown.blade.php
│   ├── options_impact.blade.php
│   ├── quick_estimator.blade.php (JS calls /argus/quick-estimate)
│   ├── similar_models.blade.php
│   ├── live_listings.blade.php
│   ├── owner_reviews.blade.php
│   ├── faq.blade.php             (+ FAQPage JSON-LD)
│   ├── jsonld_product.blade.php
│   └── pro_insights.blade.php    (@if admin_can('argus_pro') or client is Pro Plus)
```

### 6.1 Rendering rules (per AGENTS.md)

- All CSS inline inside `<style>` blocks at the top of each view (no new files in `public/`).
- Use Lucide icons already loaded by `layouts.app`.
- **Add a `<meta name="viewport">`** if any view is standalone (don't repeat the reprise bug).
- RTL: `html[dir="rtl"]` overrides for any flex row that includes a chart or table.
- Font Awesome is also already loaded.
- No Tailwind — these pages extend `layouts.app`.

### 6.2 `model.blade.php` sections (top to bottom)

1. Breadcrumb: Accueil · Argus · Dacia · Logan
2. Hero `_partials/headline.blade.php`
3. Trend chart (`_partials/trend_chart.blade.php`) — inline SVG, 12 points
4. Quick estimator tile (`_partials/quick_estimator.blade.php`)
5. Price table year × km band (`_partials/price_table.blade.php`)
6. Ville breakdown (`_partials/ville_breakdown.blade.php`)
7. Options impact (`_partials/options_impact.blade.php`)
8. Similar models (`_partials/similar_models.blade.php`)
9. Owner reviews (`_partials/owner_reviews.blade.php`) — if ≥ 3 reviews
10. Pro insights (`_partials/pro_insights.blade.php`) — @auth('client') @if($client->plan === 'pro_plus')
11. Live listings (`_partials/live_listings.blade.php`) — 12 cards
12. FAQ (`_partials/faq.blade.php`)
13. JSON-LD at end of body:
    - `@include('argus._partials.jsonld_product')`
    - `@include('argus._partials.faq')` already emits FAQPage LD-JSON

### 6.3 Thin-data fallback

If `listings_count < settings('argus.min_listings_to_publish')`:
- Still 200 OK (not 404).
- Show hero + a "données insuffisantes" banner.
- Emit `<meta name="robots" content="noindex,follow">`.
- Omit JSON-LD.

---

## 7. i18n

Add a new lang namespace **`argus`**:
- `lang/fr/argus.php`
- `lang/ar/argus.php`

Every string in the new views goes through `__('argus.key')`. Mirror AR strings 1:1 (fallback is FR for missing — AGENTS.md §4.3).

**Key naming convention:** `argus.hero.title`, `argus.table.year`, `argus.table.km_lt30`, `argus.table.km_30_60`, `argus.cta.publish_now`, etc.

**Arabic section label:** "الأسعار" (prices).

**Nav entry label:** FR "Prix" · AR "الأسعار" — insert between "Achat" and "Vente" in **all 6 navbar copies** (see ISSUES-AND-FIXES #11 — don't block on consolidating the navbars; just update all six for now).

---

## 8. SEO

### 8.1 URLs
Already clean (`/argus/dacia/logan`). Always lower-case, kebab-case slugs. 301 redirect from any uppercase/space variant to the canonical.

### 8.2 `<title>` and `<meta description>`

Per `model.blade.php`:
```blade
@section('title', __('argus.seo.model_title', [
    'model' => $model['name'],
    'brand' => $brand['name'],
    'median' => number_format($headline['median'], 0, ',', ' '),
]))
```
Example FR: *"Prix d'une Dacia Logan d'occasion au Maroc — 95 400 MAD médian | Nado Argus"*
AR mirror in `lang/ar/argus.php`.

### 8.3 JSON-LD (critical)

`_partials/jsonld_product.blade.php` emits:
- `Product`
- `AggregateOffer` (lowPrice, highPrice, offerCount, priceCurrency MAD)
- `Brand`
- `Vehicle` (Schema.org `Car`)

`_partials/faq.blade.php` emits a `FAQPage` with 5–8 common questions per model (auto-generated from a template in `argus.faq.model.*`).

### 8.4 Sitemap

Extend `App\Http\Controllers\SitemapController`:
- Add `/sitemap-argus.xml` with every (brand, model) combo that has ≥ `argus.min_listings_to_publish` listings.
- Sitemap generated inside the nightly `argus:refresh` command, saved to `storage/app/public/sitemap-argus.xml`, exposed at `/sitemap-argus.xml`.
- Reference it from `/sitemap.xml` (sitemap index).

### 8.5 Canonical + hreflang

Every Argus page:
```html
<link rel="canonical" href="{{ url()->current() }}">
<link rel="alternate" hreflang="fr" href="{{ route(..., ['lang' => 'fr']) }}">
<link rel="alternate" hreflang="ar" href="{{ route(..., ['lang' => 'ar']) }}">
```

---

## 9. The nightly refresh job

`app/Console/Commands/ArgusRefresh.php`:

```php
protected $signature = 'nado:argus-refresh {--limit=200}';
protected $description = 'Rebuild Argus Nado hot caches, snapshots, sitemap.';

public function handle(ArgusAggregator $agg): int
{
    if (! feature_on('argus.enabled')) return 0;

    $limit = (int) $this->option('limit') ?: (int) settings('argus.snapshot_top_n', 200);

    // 1) Top-N models by active-listing count
    $top = $agg->topModels($limit);

    // 2) For each, (a) write a snapshot row, (b) prime cache
    foreach ($top as $m) {
        $payload = $agg->modelPage($m['brand_id'], $m['model_id']);
        ArgusSnapshot::create([
            'brand_slug' => $m['brand_slug'],
            'model_slug' => $m['model_slug'],
            'listings_count' => $payload['headline']['listings_count'],
            'price_median' => $payload['headline']['median'],
            'price_p25' => $payload['by_year'][0]['p25'] ?? null,  // compute global p25/p75 separately
            'price_p75' => $payload['by_year'][0]['p75'] ?? null,
            'km_median' => ...,
            'snapshot_at' => now(),
        ]);
    }

    // 3) Regenerate sitemap
    $this->call('nado:argus-sitemap');  // sub-command or inline

    return 0;
}
```

Register in `App\Console\Kernel::schedule`:
```php
$schedule->command('nado:argus-refresh')->dailyAt('03:00')->withoutOverlapping();
```

**Why 3 AM:** quiet traffic, Gmail SMTP quiet, matches the shared-hosting cron window used by the other commands.

---

## 10. Pro insights (behind Pro Plus)

Rendered inside `_partials/pro_insights.blade.php` only if `admin_can('argus_pro')` OR authenticated client has an active `plan = pro_plus` on their account.

Contents:
- Days-to-sell curve: price band → median days-on-market (from `price_history` closed/sold flag — check if `annonces.sold_at` exists; if not, note as follow-up).
- Competitors who have this model listed this week: `COUNT(DISTINCT seller)` with the `type = flotte&enchere`.
- Suggested buy price = median × (1 - `argus.pro.resale_margin_pct`) — add that key.
- "Export CSV" button → uses `Admin\ExportController` with a new `module = argus_pro_model` export class.

---

## 11. Admin side

Add in `app/Http/Controllers/Admin/ArgusAdminController.php`:
- `index()` — `/admin/argus` — table of snapshots, last refresh time, # models indexed, # thin-data models.
- `thin()` — `/admin/argus/thin` — models below the publish threshold (opportunity list).
- `flush()` — `POST /admin/argus/flush-cache` — purge argus cache tag.
- `refresh()` — `POST /admin/argus/refresh-now` — queue an ad-hoc `nado:argus-refresh --limit=...` run.

Sidebar entry under "Modules" or similar. Guard with `admin_can('argus')`.

In the existing `/admin/settings/argus` group page (automatic via `SettingsController::GROUPS`), the new settings from §3.3 are auto-rendered by the existing dynamic form.

---

## 12. Vente modal integration

In `App\Http\Controllers\VenteController@form`:
1. If `request('prefill')` is present:
2. `$data = json_decode(Crypt::decryptString($token), true);` — wrap in try/catch, bail silently on bad/expired token.
3. Pass `$prefill = $data` to the vente blade.
4. In `vente/vente.blade.php`, fill the form fields from `$prefill` when present.

Token payload (set by the estimation wizard):
```json
{
  "mark_id": 5,
  "modele_id": 42,
  "year": 2019,
  "km": 85000,
  "city": "Rabat",
  "price": 86000,
  "nonce": "...",
  "exp": 1733500000
}
```

TTL: 15 minutes. Signed with `Crypt` (not `URL::signedRoute` — we need to carry structured data, not just URL hashes).

---

## 13. Observability

- `Log::info('argus.cache_hit', ['model' => ...])` and `argus.cache_miss` at service level for a week post-launch.
- Metrics (via log aggregator later): refresh runtime, number of models processed, sitemap size.
- Fail loud if `VehicleValuationService` throws in quickEstimate — return `422 Unprocessable` with a user-safe message.

---

## 14. Testing

Add to `tests/Feature/` (fits the "grow the suite" goal from ISSUES-AND-FIXES #19):

1. `ArgusRoutesTest`
   - all routes return 200 with `argus.enabled = true`
   - all routes 404 with `argus.enabled = false`
   - thin-data model page returns 200 but has `noindex` meta

2. `ArgusAggregatorTest`
   - with seeded annonces, `modelPage()` returns expected median/count
   - handles both legacy (name) and new (id) `annonces.mark/modele`
   - respects `status` and soft-delete filters

3. `ArgusQuickEstimateTest`
   - valid input returns `{low, median, high, band}`
   - invalid input returns 422
   - throttle at 60/min

4. `ArgusEstimationPrefillTest`
   - estimation compute returns a prefill token
   - vente form decodes it
   - expired token is ignored silently

5. `ArgusRefreshCommandTest`
   - runs without error on empty DB (0 models processed)
   - writes snapshot rows for seeded models
   - regenerates sitemap XML

---

## 15. Rollout plan

### Phase 1 — Skeleton (Week 1)
- Migration `argus_snapshots`.
- Settings seeded under `argus` group.
- Routes + `ArgusController` (model page only).
- `ArgusAggregator::modelPage` + `modelSummary`.
- Minimal Blade `model.blade.php`: hero + price table + live listings.
- Feature flag wired.
- No charts, no estimator yet.
- **Ship to prod behind `argus.enabled = false` by default.** Enable for staff only via settings on prod.

### Phase 2 — Estimator (Week 2)
- `ArgusEstimationController` + 3-step wizard.
- `quickEstimate` endpoint.
- Vente form prefill token handshake.
- `_partials/quick_estimator.blade.php` on model page.
- Nav entry "Prix" in all 6 navbars.

### Phase 3 — Content & SEO (Week 3)
- Trend chart (inline SVG).
- Ville breakdown, options impact, similar models.
- JSON-LD partials.
- Sitemap extension.
- Hub page `/argus` and brand page `/argus/{brand}`.

### Phase 4 — Operations (Week 4)
- `nado:argus-refresh` command + schedule.
- Admin page `/admin/argus`.
- OwnerReview surfacing.
- `argus_pro` tile.

### Phase 5 — Polish (Week 5)
- Compare page `/argus/comparer`.
- FAQ content generation.
- Final i18n pass (AR translations reviewed).
- Lighthouse / axe accessibility audit.
- Feature flag flipped ON for the public (purge LiteSpeed cache — AGENTS.md §2).

---

## 16. Explicit "do not do" list

- **Do not** introduce Tailwind on Argus pages. Use inline CSS matching the rest of the public site.
- **Do not** expose raw JSON endpoints beyond `/argus/quick-estimate` and `/argus/estimation/compute`. No public API for v1.
- **Do not** compute medians in PHP after `SELECT *` — use MySQL window functions or `ORDER BY price LIMIT OFFSET` for medians. For percentiles, use `PERCENT_RANK()`/`PERCENTILE_CONT` where supported, else an app-level approximation on a capped (≤ 2000) row set.
- **Do not** break if `annonces.mark` holds a name instead of an ID. Handle both or the page is empty for legacy inventory.
- **Do not** add new files under `public/`. See AGENTS.md §2 (separate docroot on prod).
- **Do not** downgrade POST → GET if CSRF trips. Use the `/csrf-token` refetch pattern.
- **Do not** cache `quickEstimate` results. Each call is cheap; caching introduces stale results for seller-facing numbers.
- **Do not** index thin-data pages. Respect `argus.min_listings_to_publish`.
- **Do not** scrape competitor sites for base prices. Use `car_tarifiers` (admin-managed) and comparables only.
- **Do not** send WhatsApp/email notifications from Argus pages in v1 — out of scope.

---

## 17. Acceptance criteria

v1 ships when:
1. `/argus/dacia/logan` returns 200 in FR and AR with a real median, a filled price table, a trend chart, a ville tile, options impact, 12 live listings, FAQ, and valid JSON-LD (verified with Google's Rich Results Test).
2. `/argus/estimation` wizard produces a decomposed valuation that pre-fills the vente modal end-to-end.
3. `nado:argus-refresh --limit=50` runs green on prod and writes 50 snapshot rows.
4. `argus.enabled = false` returns 404 on every Argus route and hides every "Prix" nav entry.
5. All 5 feature tests in §14 pass.
6. Lighthouse SEO score ≥ 95 on `/argus/dacia/logan` (desktop).
7. `php -l` clean, `pint` clean on every new/changed PHP file.

---

## 18. Open questions (flag to product owner before coding)

1. Do we have a reliable `annonces.sold_at` or similar "sold" flag for days-to-sell computation? If not, approximate with "listing closed without being deleted for admin reason".
2. Are the brand tier mappings in §4.4 accurate for the Moroccan context, or does the business want to tune them?
3. Should the "Recevoir une offre instantanée de Nado" CTA be gated behind an actual Reprise Instantanée product (D7 in IDEAS-TO-ADD.md)? If the product doesn't exist yet, the CTA links to the current `/reprise` page, which is fine but less punchy.
4. In AR, do we flip the trend chart x-axis? (Today the product doesn't — numbers stay LTR, which is standard.)

---

*Hand this file to the implementing agent along with `AGENTS.md`. The spec is deliberately prescriptive — deviations should be called out in the PR description, not silently applied.*
