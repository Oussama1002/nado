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
}
