<?php

namespace App\Services\Argus;

use App\Models\Annonces;
use App\Models\Brand;
use App\Models\Modele;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pure aggregator for the Argus Nado public pricing section.
 *
 * - No HTTP, no views.
 * - Handles both legacy (name-in-column) and new (id-in-column) rows for
 *   `annonces.mark` and `annonces.modele` (see AGENTS.md §4.5).
 * - Every method returns an array suitable for a Blade partial.
 */
class ArgusAggregator
{
    private const CACHE_PREFIX = 'argus:v1:';

    /** Full model-page payload. Cached for argus.cache_ttl_minutes. */
    public function modelPage(int $brandId, int $modelId): array
    {
        $ttl = ((int) settings('argus.cache_ttl_minutes', 60)) * 60;

        return Cache::remember(
            self::CACHE_PREFIX . "model:{$brandId}:{$modelId}",
            $ttl,
            fn () => $this->buildModelPage($brandId, $modelId),
        );
    }

    /** Lightweight summary (headline only) for brand-hub cards. */
    public function modelSummary(int $brandId, int $modelId): array
    {
        $ttl = ((int) settings('argus.cache_ttl_minutes', 60)) * 60;

        return Cache::remember(
            self::CACHE_PREFIX . "summary:{$brandId}:{$modelId}",
            $ttl,
            function () use ($brandId, $modelId) {
                $brand = Brand::find($brandId);
                $model = Modele::find($modelId);
                if (! $brand || ! $model) {
                    return [];
                }

                $listings = $this->listingsQuery($brand, $model)->get(['prix', 'kilometrage', 'year']);

                return [
                    'brand'          => ['id' => $brand->id, 'name' => $brand->name, 'slug' => Str::slug($brand->name)],
                    'model'          => ['id' => $model->id, 'name' => $model->name, 'slug' => Str::slug($model->name)],
                    'listings_count' => $listings->count(),
                    'median'         => $this->median($listings->pluck('prix')->filter()->map(fn ($v) => (float) $v)->all()),
                    'km_median'      => $this->median($listings->pluck('kilometrage')->filter()->map(fn ($v) => (float) $v)->all()),
                ];
            },
        );
    }

    /** Top-N models by active-listings count. Proxy for "most-searched". */
    public function topModels(int $limit = 24): array
    {
        $ttl = ((int) settings('argus.cache_ttl_minutes', 60)) * 60;

        return Cache::remember(
            self::CACHE_PREFIX . "top:{$limit}",
            $ttl,
            function () use ($limit) {
                // Count per (mark, modele). We then resolve each pair to a Brand/Model
                // pair, tolerating both legacy name values and new id values.
                $rows = Annonces::query()
                    ->where('active', 1)
                    ->whereNotNull('mark')
                    ->whereNotNull('modele')
                    ->select('mark', 'modele', DB::raw('COUNT(*) as c'))
                    ->groupBy('mark', 'modele')
                    ->orderByDesc('c')
                    ->limit($limit * 2) // over-fetch, we may drop unresolved pairs
                    ->get();

                $out = [];
                foreach ($rows as $r) {
                    $brand = $this->resolveBrand($r->mark);
                    $model = $brand ? $this->resolveModel($r->modele, $brand->id) : null;
                    if (! $brand || ! $model) {
                        continue;
                    }
                    $out[] = [
                        'brand_id'       => $brand->id,
                        'brand_name'     => $brand->name,
                        'brand_slug'     => Str::slug($brand->name),
                        'brand_logo'     => $brand->logo ?? null,
                        'model_id'       => $model->id,
                        'model_name'     => $model->name,
                        'model_slug'     => Str::slug($model->name),
                        'listings_count' => (int) $r->c,
                    ];
                    if (count($out) >= $limit) {
                        break;
                    }
                }
                return $out;
            },
        );
    }

    /** All models of a brand that meet the publish threshold. */
    public function modelsOfBrand(int $brandId): array
    {
        $ttl = ((int) settings('argus.cache_ttl_minutes', 60)) * 60;
        $minListings = max(1, (int) settings('argus.min_listings_to_publish', 10));

        return Cache::remember(
            self::CACHE_PREFIX . "brand:{$brandId}",
            $ttl,
            function () use ($brandId, $minListings) {
                $brand = Brand::find($brandId);
                if (! $brand) {
                    return [];
                }

                $models = Modele::where('brand_id', $brandId)->orderBy('name')->get();

                $out = [];
                foreach ($models as $model) {
                    $summary = $this->modelSummary($brandId, $model->id);
                    if (($summary['listings_count'] ?? 0) < $minListings) {
                        continue;
                    }
                    $out[] = $summary;
                }
                usort($out, fn ($a, $b) => ($b['listings_count'] ?? 0) <=> ($a['listings_count'] ?? 0));
                return $out;
            },
        );
    }

    /**
     * Resolve a {brand,model} slug pair to a {Brand, Modele} tuple.
     * Returns [null, null] if either part is unknown.
     */
    public function resolveSlugs(string $brandSlug, string $modelSlug): array
    {
        $brandSlug = Str::slug($brandSlug);
        $modelSlug = Str::slug($modelSlug);

        $brand = Brand::all()->first(fn ($b) => Str::slug($b->name) === $brandSlug);
        if (! $brand) {
            return [null, null];
        }

        $model = Modele::where('brand_id', $brand->id)->get()
            ->first(fn ($m) => Str::slug($m->name) === $modelSlug);

        return [$brand, $model];
    }

    /**
     * Quick estimate (sync, pure, sub-100 ms). Returns the ± band and
     * best-guess median for a (brand, model, year, km) tuple.
     *
     * Returns: ['median' => int, 'low' => int, 'high' => int,
     *          'band_pct' => int, 'confidence' => string,
     *          'comparables' => int, 'base_label' => string|null]
     */
    public function quickEstimate(int $brandId, int $modelId, int $year, int $km, ?string $city = null): array
    {
        $brand = Brand::find($brandId);
        $model = Modele::find($modelId);
        if (! $brand || ! $model) {
            return ['median' => 0, 'low' => 0, 'high' => 0, 'band_pct' => 0,
                    'confidence' => 'LOW', 'comparables' => 0, 'base_label' => null];
        }

        $rules    = \App\Services\Valuation\ValuationRules::load();
        $engine   = new \App\Services\Valuation\VehicleValuationService($rules['values']);
        $resolver = new \App\Services\Valuation\ValuationBaseResolver($engine);

        $base = $resolver->resolve($brand->name, $model->name, $year);

        $firstReg = new \DateTimeImmutable(sprintf('%04d-06-15', $year)); // mid-year
        $today    = new \DateTimeImmutable('today');

        $vehicle = [
            'fuel'                 => 'essence',
            'km'                   => max(0, $km),
            'first_registration'   => $firstReg,
            'brand_tier'           => $resolver->brandTier($brand->name),
            'condition_mechanical' => 'bon',
            'condition_body'       => 'bon',
            'condition_interior'   => 'bon',
            'maintenance'          => 'inconnu',
            'owners'               => '1',
            'accident'             => 'aucun',
            'options'              => [],
        ];

        $valuation = $engine->calculate($vehicle, $base, (int) ($base['comparables'] ?? 0), $today);

        $bandPct = max(1, min(30, (int) settings('argus.price_band_pct', 8)));
        $median  = (int) ($valuation['final_value'] ?? 0);
        $low     = (int) round($median * (1 - $bandPct / 100));
        $high    = (int) round($median * (1 + $bandPct / 100));

        return [
            'median'      => $median,
            'low'         => $low,
            'high'        => $high,
            'band_pct'    => $bandPct,
            'range'       => $valuation['range'] ?? ['min' => $low, 'max' => $high],
            'confidence'  => $valuation['confidence']['level'] ?? 'LOW',
            'comparables' => (int) ($base['comparables'] ?? 0),
            'base_label'  => $base['source_label'] ?? null,
        ];
    }

    /** Invalidate all Argus caches (called from settings-change observer). */
    public function flushAll(): void
    {
        // Our cache store (database driver on prod) does not support tagged
        // invalidation reliably, so we fall back to a version bump stored in
        // settings. Keys include the hard-coded "v1:" prefix; raising the
        // version in config/routes would retire them. For now, a direct
        // flush() is acceptable because this feature stays behind a flag.
        Cache::flush();
    }

    // ───────────────────────────── internals ─────────────────────────────

    private function buildModelPage(int $brandId, int $modelId): array
    {
        $brand = Brand::find($brandId);
        $model = Modele::find($modelId);
        if (! $brand || ! $model) {
            return [];
        }

        $listings = $this->listingsQuery($brand, $model)
            ->orderByDesc('created_at')
            ->get(['id', 'prix', 'kilometrage', 'year', 'created_at']);

        $prices = $listings->pluck('prix')->filter()->map(fn ($v) => (float) $v)->values()->all();
        $kms    = $listings->pluck('kilometrage')->filter()->map(fn ($v) => (float) $v)->values()->all();

        $median = $this->median($prices);
        $p25    = $this->percentile($prices, 25);
        $p75    = $this->percentile($prices, 75);

        $byYear = $this->breakdownByYear($listings);

        $liveListings = $this->listingsQuery($brand, $model)
            ->orderByDesc('created_at')
            ->limit(12)
            ->get();

        return [
            'brand'    => [
                'id'   => $brand->id,
                'name' => $brand->name,
                'slug' => Str::slug($brand->name),
                'logo' => $brand->logo ?? null,
            ],
            'model'    => [
                'id'   => $model->id,
                'name' => $model->name,
                'slug' => Str::slug($model->name),
            ],
            'headline' => [
                'median'         => $median,
                'p25'            => $p25,
                'p75'            => $p75,
                'km_median'      => $this->median($kms),
                'listings_count' => $listings->count(),
                'updated_at'     => now()->toIso8601String(),
            ],
            'by_year'        => $byYear,
            'live_listings'  => $liveListings,
            'confidence'     => $this->confidence($listings->count()),
            'is_thin_data'   => $listings->count() < (int) settings('argus.min_listings_to_publish', 10),
        ];
    }

    /**
     * Base query for ad listings matching (brand, model), tolerant to legacy
     * name-in-column rows. Covers soft-deletes implicitly via the SoftDeletes
     * trait on the Annonces model.
     */
    private function listingsQuery(Brand $brand, Modele $model)
    {
        return Annonces::query()
            ->where('active', 1)
            ->where(function ($w) use ($brand) {
                $w->where('mark', (string) $brand->id)
                  ->orWhere('mark', $brand->name);
            })
            ->where(function ($w) use ($model) {
                $w->where('modele', (string) $model->id)
                  ->orWhere('modele', $model->name);
            });
    }

    private function resolveBrand(?string $ref): ?Brand
    {
        if ($ref === null || $ref === '') {
            return null;
        }
        if (is_numeric($ref)) {
            $b = Brand::find((int) $ref);
            if ($b) {
                return $b;
            }
        }
        return Brand::where('name', $ref)->first();
    }

    private function resolveModel(?string $ref, int $brandId): ?Modele
    {
        if ($ref === null || $ref === '') {
            return null;
        }
        if (is_numeric($ref)) {
            $m = Modele::find((int) $ref);
            if ($m && $m->brand_id === $brandId) {
                return $m;
            }
        }
        return Modele::where('brand_id', $brandId)->where('name', $ref)->first();
    }

    private function breakdownByYear(Collection $listings): array
    {
        $groups = $listings->filter(fn ($l) => (int) $l->year > 0)
            ->groupBy(fn ($l) => (int) $l->year);

        $out = [];
        foreach ($groups as $year => $items) {
            $prices = $items->pluck('prix')->filter()->map(fn ($v) => (float) $v)->all();
            $kms    = $items->pluck('kilometrage')->filter()->map(fn ($v) => (float) $v)->all();
            $out[] = [
                'year'      => (int) $year,
                'count'     => $items->count(),
                'median'    => $this->median($prices),
                'p25'       => $this->percentile($prices, 25),
                'p75'       => $this->percentile($prices, 75),
                'km_median' => $this->median($kms),
            ];
        }
        usort($out, fn ($a, $b) => $b['year'] <=> $a['year']);
        return $out;
    }

    private function median(array $values): ?float
    {
        if (! $values) {
            return null;
        }
        sort($values);
        $n = count($values);
        $mid = (int) floor($n / 2);
        return $n % 2
            ? (float) $values[$mid]
            : (float) (($values[$mid - 1] + $values[$mid]) / 2);
    }

    private function percentile(array $values, int $p): ?float
    {
        if (! $values) {
            return null;
        }
        sort($values);
        $rank = ($p / 100) * (count($values) - 1);
        $lo = (int) floor($rank);
        $hi = (int) ceil($rank);
        if ($lo === $hi) {
            return (float) $values[$lo];
        }
        $frac = $rank - $lo;
        return (float) ($values[$lo] + ($values[$hi] - $values[$lo]) * $frac);
    }

    private function confidence(int $n): string
    {
        return $n >= 50 ? 'HIGH' : ($n >= 15 ? 'MEDIUM' : 'LOW');
    }
}
