<?php

namespace App\Console\Commands;

use App\Models\ArgusSnapshot;
use App\Services\Argus\ArgusAggregator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Nightly refresh of Argus Nado hot caches + snapshot history.
 *
 * - No-op when argus.enabled is off, so turning the feature on/off also
 *   controls whether we burn CPU on it.
 * - Writes one row per processed (brand, model) to argus_snapshots so we
 *   can later chart "how did the medians move over months".
 * - Primes modelPage cache for each top-N model so the first public visit
 *   is a cache hit.
 */
class ArgusRefresh extends Command
{
    protected $signature = 'nado:argus-refresh {--limit=}';
    protected $description = 'Argus Nado — rebuild hot caches and write snapshots';

    public function handle(ArgusAggregator $agg): int
    {
        if (! feature_on('argus.enabled')) {
            $this->info('argus.enabled is OFF — nothing to do.');
            return self::SUCCESS;
        }

        $limit = (int) ($this->option('limit') ?: settings('argus.snapshot_top_n', 200));
        $limit = max(1, min(1000, $limit));

        // Force a fresh top-list by bypassing its cache.
        Cache::forget('argus:v1:top:' . $limit);
        $top = $agg->topModels($limit);
        $processed = 0;
        $failed    = 0;
        $started   = microtime(true);

        $this->info("Refreshing top {$limit} models…");
        $bar = $this->getOutput()->createProgressBar(count($top));

        foreach ($top as $m) {
            try {
                // Bust the model-level caches so modelPage() recomputes.
                Cache::forget('argus:v1:model:' . $m['brand_id'] . ':' . $m['model_id']);
                Cache::forget('argus:v1:summary:' . $m['brand_id'] . ':' . $m['model_id']);
                Cache::forget('argus:v1:trend:' . $m['brand_id'] . ':' . $m['model_id']);
                Cache::forget('argus:v1:city:' . $m['brand_id'] . ':' . $m['model_id']);
                Cache::forget('argus:v1:options:' . $m['brand_id'] . ':' . $m['model_id']);
                Cache::forget('argus:v1:similar:' . $m['brand_id'] . ':' . $m['model_id']);

                $payload = $agg->modelPage($m['brand_id'], $m['model_id']);
                if (empty($payload)) {
                    $failed++;
                    continue;
                }

                $head = $payload['headline'] ?? [];
                ArgusSnapshot::create([
                    'brand_slug'     => $m['brand_slug'],
                    'model_slug'     => $m['model_slug'],
                    'year'           => null,
                    'city_slug'      => null,
                    'listings_count' => (int) ($head['listings_count'] ?? 0),
                    'price_median'   => $head['median'] ?? null,
                    'price_p25'      => $head['p25']    ?? null,
                    'price_p75'      => $head['p75']    ?? null,
                    'km_median'      => $head['km_median'] ?? null,
                    'snapshot_at'    => now(),
                ]);
                $processed++;
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('ArgusRefresh failed for model', [
                    'brand_id' => $m['brand_id'] ?? null,
                    'model_id' => $m['model_id'] ?? null,
                    'error'    => $e->getMessage(),
                ]);
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        $elapsed = round(microtime(true) - $started, 1);
        $this->info("Done — {$processed} snapshots written, {$failed} skipped, in {$elapsed}s.");

        return self::SUCCESS;
    }
}
