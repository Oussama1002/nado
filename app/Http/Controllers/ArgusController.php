<?php

namespace App\Http\Controllers;

use App\Services\Argus\ArgusAggregator;
use Illuminate\Support\Str;

/**
 * Public-facing Argus Nado pricing section — Phase 1 (skeleton):
 * hub, brand page, model page. Estimator, compare and JSON-LD land
 * in later phases (see docs/argus-nado-spec.md).
 *
 * All routes are gated by the `feature:argus.enabled` middleware; when the
 * flag is off every URL below 404s.
 */
class ArgusController extends Controller
{
    public function __construct(private ArgusAggregator $agg) {}

    /** GET /argus — hub with top models. */
    public function index()
    {
        return view('argus.index', [
            'topModels' => $this->agg->topModels(24),
        ]);
    }

    /** GET /argus/{brand} — brand page listing its models. */
    public function brand(string $brand)
    {
        [$brandModel] = $this->agg->resolveSlugs($brand, '');
        if (! $brandModel) {
            abort(404);
        }

        return view('argus.brand', [
            'brand'  => [
                'id'   => $brandModel->id,
                'name' => $brandModel->name,
                'slug' => Str::slug($brandModel->name),
                'logo' => $brandModel->logo ?? null,
            ],
            'models' => $this->agg->modelsOfBrand($brandModel->id),
        ]);
    }

    /** GET /argus/{brand}/{model} — the money page. */
    public function model(string $brand, string $model)
    {
        [$brandModel, $modelModel] = $this->agg->resolveSlugs($brand, $model);
        if (! $brandModel) {
            abort(404);
        }
        if (! $modelModel) {
            return redirect()
                ->route('argus.brand', ['brand' => Str::slug($brandModel->name)])
                ->with('warning', 'Modèle inconnu — voici la liste pour cette marque.');
        }

        $payload = $this->agg->modelPage($brandModel->id, $modelModel->id);

        return view('argus.model', $payload);
    }

    /**
     * GET /argus/comparer?a=brand-slug/model-slug&b=brand-slug/model-slug
     * Side-by-side comparison of up to 2 models. Unknown picks are shown as
     * empty columns so the page always renders (no 404 for bad querystring).
     */
    public function compare(\Illuminate\Http\Request $request)
    {
        $picks   = [];
        $summary = [];

        foreach (['a', 'b'] as $slot) {
            $raw = trim((string) $request->query($slot, ''));
            if ($raw === '') {
                $picks[$slot] = null;
                continue;
            }
            // Accept "brand/model" or "brand-model" separators.
            $parts = preg_split('#[/|,]#', $raw, 2) ?: [];
            if (count($parts) !== 2) {
                $picks[$slot] = null;
                continue;
            }
            [$brandSlug, $modelSlug] = array_map('trim', $parts);
            [$brand, $model] = $this->agg->resolveSlugs($brandSlug, $modelSlug);
            if (! $brand || ! $model) {
                $picks[$slot] = null;
                continue;
            }
            $picks[$slot] = [
                'brand_slug' => Str::slug($brand->name),
                'model_slug' => Str::slug($model->name),
                'brand_name' => $brand->name,
                'model_name' => $model->name,
            ];
            $summary[$slot] = $this->agg->modelSummary($brand->id, $model->id);
        }

        return view('argus.compare', [
            'picks'     => $picks,
            'summary'   => $summary,
            'topModels' => $this->agg->topModels(40),
        ]);
    }
}
