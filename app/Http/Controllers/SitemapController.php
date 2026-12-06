<?php

namespace App\Http\Controllers;

use App\Models\Annonces;
use App\Models\Article;
use App\Models\Brand;
use App\Models\Modele;
use App\Models\ModelGuide;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Sitemap XML : pages statiques + annonces actives + articles + guides modèles.
 * Léger, sans dépendance. Les tables récentes sont testées (hasTable) pour ne
 * jamais échouer avant une migration.
 */
class SitemapController extends Controller
{
    public function index()
    {
        $urls = [];
        $add = function ($loc, $lastmod = null, $priority = '0.6') use (&$urls) {
            $urls[] = ['loc' => $loc, 'lastmod' => $lastmod, 'priority' => $priority];
        };

        // Pages clés.
        $add(route('index'), null, '1.0');
        $add(route('achat.index'), null, '0.9');
        if (app('router')->has('guides.index') && feature_on('community.model_guides')) {
            $add(route('guides.index'), null, '0.8');
        }
        if (app('router')->has('articles.index')) {
            $add(route('articles.index'), null, '0.7');
        }

        // Annonces actives (limite raisonnable).
        Annonces::where('active', 1)->latest()->limit(2000)->get(['id', 'mark', 'modele', 'updated_at'])
            ->each(function ($a) use ($add) {
                $add(route('achat.detail', [
                    'marque' => str_replace(' ', '', $a->mark),
                    'modele' => str_replace(' ', '', $a->modele),
                    'id'     => $a->id,
                ]), optional($a->updated_at)->toAtomString(), '0.6');
            });

        // Articles.
        Article::where('is_active', 1)->latest()->limit(1000)->get(['slug', 'updated_at'])
            ->each(function ($art) use ($add) {
                if (app('router')->has('articles.show')) {
                    $add(route('articles.show', $art->slug), optional($art->updated_at)->toAtomString(), '0.6');
                }
            });

        // Guides modèles.
        if (Schema::hasTable('model_guides') && app('router')->has('guides.show')) {
            ModelGuide::where('is_active', 1)->latest()->limit(1000)->get(['slug', 'updated_at'])
                ->each(function ($g) use ($add) {
                    $add(route('guides.show', $g->slug), optional($g->updated_at)->toAtomString(), '0.7');
                });
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>' . htmlspecialchars($u['loc'], ENT_XML1) . '</loc>'
                . ($u['lastmod'] ? '<lastmod>' . $u['lastmod'] . '</lastmod>' : '')
                . '<priority>' . $u['priority'] . '</priority></url>' . "\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    /**
     * /sitemap-argus.xml — one URL per argus model page that meets the
     * publish threshold, plus the hub and each brand page. Served live
     * (not cached as a file) to stay in sync with annonce changes.
     */
    public function argus()
    {
        if (! feature_on('argus.enabled')) {
            abort(404);
        }

        $minListings = max(1, (int) settings('argus.min_listings_to_publish', 10));

        $urls = [[
            'loc'      => route('argus.index'),
            'lastmod'  => now()->toAtomString(),
            'priority' => '0.9',
        ]];

        // Count active listings per (mark, modele) in one query.
        $counts = Annonces::query()
            ->where('active', 1)
            ->whereNotNull('mark')
            ->whereNotNull('modele')
            ->select('mark', 'modele', DB::raw('COUNT(*) as c'))
            ->groupBy('mark', 'modele')
            ->get();

        $brands = Brand::all()->keyBy('id');
        $brandByName = Brand::all()->keyBy(fn ($b) => strtolower($b->name));
        $models = Modele::all()->keyBy('id');
        $modelByBrandName = [];
        foreach ($models as $m) {
            $modelByBrandName[$m->brand_id][strtolower($m->name)] = $m;
        }

        $brandUrls = [];
        $perModel  = [];
        foreach ($counts as $row) {
            if ((int) $row->c < $minListings) {
                continue;
            }

            // Resolve brand/model tolerating both id and name in the column.
            $brand = null;
            if (is_numeric($row->mark)) {
                $brand = $brands->get((int) $row->mark);
            }
            $brand = $brand ?: $brandByName->get(strtolower((string) $row->mark));
            if (! $brand) {
                continue;
            }

            $model = null;
            if (is_numeric($row->modele)) {
                $model = $models->get((int) $row->modele);
                if ($model && (int) $model->brand_id !== (int) $brand->id) {
                    $model = null;
                }
            }
            $model = $model ?: ($modelByBrandName[$brand->id][strtolower((string) $row->modele)] ?? null);
            if (! $model) {
                continue;
            }

            $key = $brand->id . ':' . $model->id;
            $perModel[$key] = ($perModel[$key] ?? 0) + (int) $row->c;
            $brandUrls[$brand->id] = $brand;
        }

        foreach ($brandUrls as $brand) {
            $urls[] = [
                'loc'      => route('argus.brand', ['brand' => Str::slug($brand->name)]),
                'lastmod'  => null,
                'priority' => '0.7',
            ];
        }

        foreach ($perModel as $key => $count) {
            [$bId, $mId] = array_map('intval', explode(':', $key));
            $brand = $brandUrls[$bId] ?? null;
            $model = $models->get($mId);
            if (! $brand || ! $model) {
                continue;
            }
            $urls[] = [
                'loc'      => route('argus.model', [
                    'brand' => Str::slug($brand->name),
                    'model' => Str::slug($model->name),
                ]),
                'lastmod'  => null,
                'priority' => '0.8',
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>' . htmlspecialchars($u['loc'], ENT_XML1) . '</loc>'
                . ($u['lastmod'] ? '<lastmod>' . $u['lastmod'] . '</lastmod>' : '')
                . '<priority>' . $u['priority'] . '</priority></url>' . "\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }
}
