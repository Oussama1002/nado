<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Annonces;
use App\Models\ArgusSnapshot;
use App\Models\Brand;
use App\Models\Modele;
use App\Services\Argus\ArgusAggregator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Admin dashboard for Argus Nado (/admin/argus).
 *
 * Shows refresh status, counts, thin-data opportunities, and lets ops
 * force a cache flush or queue an ad-hoc refresh.
 */
class ArgusAdminController extends Controller
{
    public function __construct(private ArgusAggregator $agg) {}

    /** GET /admin/argus — dashboard. */
    public function index()
    {
        $minListings = max(1, (int) settings('argus.min_listings_to_publish', 10));
        $counts = $this->counts($minListings);

        $recentSnapshots = ArgusSnapshot::query()
            ->orderByDesc('snapshot_at')
            ->limit(20)
            ->get();

        $lastRefreshAt   = ArgusSnapshot::max('snapshot_at');
        $totalSnapshots  = ArgusSnapshot::count();

        return view('admin.argus.index', [
            'counts'          => $counts,
            'recentSnapshots' => $recentSnapshots,
            'lastRefreshAt'   => $lastRefreshAt,
            'totalSnapshots'  => $totalSnapshots,
            'enabled'         => (bool) feature_on('argus.enabled'),
            'minListings'     => $minListings,
        ]);
    }

    /** GET /admin/argus/thin — models BELOW the publish threshold. */
    public function thin(Request $request)
    {
        $minListings = max(1, (int) settings('argus.min_listings_to_publish', 10));

        $rows = Annonces::query()
            ->where('active', 1)
            ->whereNotNull('mark')
            ->whereNotNull('modele')
            ->select('mark', 'modele', DB::raw('COUNT(*) as c'))
            ->groupBy('mark', 'modele')
            ->having('c', '<', $minListings)
            ->orderByDesc('c')
            ->limit(200)
            ->get();

        $models = Modele::all()->keyBy('id');
        $brands = Brand::all()->keyBy('id');

        $thin = [];
        foreach ($rows as $r) {
            // Best-effort resolution (ids or names).
            $brand = is_numeric($r->mark) ? $brands->get((int) $r->mark) : Brand::where('name', $r->mark)->first();
            if (! $brand) continue;
            $model = is_numeric($r->modele) ? $models->get((int) $r->modele) : Modele::where('brand_id', $brand->id)->where('name', $r->modele)->first();
            if (! $model) continue;

            $thin[] = [
                'brand' => $brand->name,
                'model' => $model->name,
                'count' => (int) $r->c,
                'needed'=> max(0, $minListings - (int) $r->c),
                'url'   => route('argus.model', ['brand' => Str::slug($brand->name), 'model' => Str::slug($model->name)]),
            ];
        }

        return view('admin.argus.thin', [
            'thin'        => $thin,
            'minListings' => $minListings,
        ]);
    }

    /** POST /admin/argus/flush-cache — purge all argus cache keys. */
    public function flush()
    {
        $this->agg->flushAll();
        return back()->with('success', 'Cache Argus purgé.');
    }

    /** POST /admin/argus/refresh-now — run the refresh command synchronously. */
    public function refresh(Request $request)
    {
        $limit = (int) $request->input('limit', 50);
        $limit = max(1, min(500, $limit));

        Artisan::call('nado:argus-refresh', ['--limit' => $limit]);
        $out = Artisan::output();

        return back()->with('success', "Refresh terminé (limit={$limit}). " . trim($out));
    }

    private function counts(int $minListings): array
    {
        $rows = Annonces::query()
            ->where('active', 1)
            ->whereNotNull('mark')
            ->whereNotNull('modele')
            ->select('mark', 'modele', DB::raw('COUNT(*) as c'))
            ->groupBy('mark', 'modele')
            ->get();

        $models    = $rows->count();
        $qualifies = $rows->filter(fn ($r) => (int) $r->c >= $minListings)->count();
        $thin      = $models - $qualifies;
        $listings  = Annonces::where('active', 1)->count();

        return [
            'models_total'    => $models,
            'models_indexable'=> $qualifies,
            'models_thin'     => $thin,
            'listings_active' => $listings,
        ];
    }
}
