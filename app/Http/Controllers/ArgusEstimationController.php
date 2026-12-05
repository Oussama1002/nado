<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Modele;
use App\Services\Argus\ArgusAggregator;
use App\Services\Valuation\ValuationBaseResolver;
use App\Services\Valuation\ValuationRules;
use App\Services\Valuation\VehicleValuationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Argus Nado — public estimation entry points.
 *
 * - GET  /argus/estimation            → 3-step wizard view (brand/model → year/km → details)
 * - POST /argus/estimation/compute    → full decomposed valuation (JSON)
 * - GET  /argus/quick-estimate        → lightweight sync estimate (JSON)
 *
 * The compute endpoint returns a signed `prefill_token` so the result page
 * can hand the valuation off to the vente modal without putting the raw
 * data in the URL (see VenteController::form).
 */
class ArgusEstimationController extends Controller
{
    private const PREFILL_TTL_MINUTES = 15;

    public function __construct(private ArgusAggregator $agg) {}

    /** GET /argus/estimation. */
    public function show()
    {
        $brands = Brand::orderBy('name')->get(['id', 'name']);
        return view('argus.estimation', ['brands' => $brands]);
    }

    /** GET /argus/quick-estimate — sync JSON, throttled upstream. */
    public function quickEstimate(Request $request)
    {
        $data = $request->validate([
            'brand' => 'required|string|max:80',
            'model' => 'required|string|max:120',
            'year'  => 'required|integer|min:1990|max:' . ((int) date('Y') + 1),
            'km'    => 'required|integer|min:0|max:500000',
            'ville' => 'nullable|string|max:80',
        ]);

        [$brand, $model] = $this->agg->resolveSlugs($data['brand'], $data['model']);
        if (! $brand || ! $model) {
            return response()->json(['error' => 'Marque ou modèle inconnu.'], 422);
        }

        $estimate = $this->agg->quickEstimate(
            $brand->id,
            $model->id,
            (int) $data['year'],
            (int) $data['km'],
            $data['ville'] ?? null,
        );

        return response()->json($estimate);
    }

    /** POST /argus/estimation/compute — full wizard submission. */
    public function compute(Request $request)
    {
        $data = $request->validate([
            'brand_id'             => 'required|integer|exists:brands,id',
            'model_id'             => 'required|integer|exists:models,id',
            'first_registration'   => 'required|date|after_or_equal:1990-01-01|before_or_equal:today',
            'km'                   => 'required|integer|min:0|max:1500000',
            'fuel'                 => 'required|string',
            'condition_mechanical' => 'required|string',
            'condition_body'       => 'required|string',
            'condition_interior'   => 'required|string',
            'maintenance'          => 'required|string',
            'accident'             => 'required|string',
            'owners'               => 'nullable|string',
            'city'                 => 'nullable|string|max:80',
            'options'              => 'nullable|array',
            'options.*'            => 'string|max:40',
        ]);

        $brand = Brand::findOrFail($data['brand_id']);
        $model = Modele::findOrFail($data['model_id']);

        $firstReg = new \DateTimeImmutable($data['first_registration']);
        $today    = new \DateTimeImmutable('today');
        if ($firstReg > $today) {
            $firstReg = $today;
        }
        $year = (int) $firstReg->format('Y');

        $rules    = ValuationRules::load();
        $engine   = new VehicleValuationService($rules['values']);
        $resolver = new ValuationBaseResolver($engine);
        $base     = $resolver->resolve($brand->name, $model->name, $year);

        $vehicle = [
            'fuel'                 => $this->normalizeFuel($data['fuel']),
            'km'                   => (int) $data['km'],
            'first_registration'   => $firstReg,
            'brand_tier'           => $resolver->brandTier($brand->name),
            'condition_mechanical' => $data['condition_mechanical'],
            'condition_body'       => $data['condition_body'],
            'condition_interior'   => $data['condition_interior'],
            'maintenance'          => $data['maintenance'],
            'owners'               => $data['owners'] ?? '1',
            'accident'             => $data['accident'],
            'options'              => $data['options'] ?? [],
        ];

        $valuation = $engine->calculate($vehicle, $base, (int) ($base['comparables'] ?? 0), $today);

        // Prefill token — carried to /vente?prefill=... to populate the modal.
        $payload = [
            'brand_id'  => $brand->id,
            'model_id'  => $model->id,
            'year'      => $year,
            'first_reg' => $firstReg->format('Y-m-d'),
            'km'        => (int) $data['km'],
            'city'      => $data['city'] ?? null,
            'price'     => (int) $valuation['final_value'],
            'nonce'     => bin2hex(random_bytes(6)),
            'exp'       => now()->addMinutes(self::PREFILL_TTL_MINUTES)->getTimestamp(),
        ];
        $token = Crypt::encryptString(json_encode($payload));

        return response()->json([
            'ok'            => true,
            'brand'         => $brand->name,
            'model'         => $model->name,
            'valuation'     => $valuation,
            'prefill_token' => $token,
            'vente_url'     => route('vente.form') . '?prefill=' . urlencode($token),
        ]);
    }

    private function normalizeFuel(string $fuel): string
    {
        $fuel = strtolower(trim($fuel));
        return match ($fuel) {
            'diesel', 'gasoil' => 'diesel',
            'hybride'          => 'hybride',
            'electrique', 'électrique', 'elec' => 'electrique',
            default            => 'essence',
        };
    }
}
