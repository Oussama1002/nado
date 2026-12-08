<?php

namespace Tests\Feature;

use App\Services\Argus\ArgusAggregator;
use Tests\TestCase;

/**
 * Lightweight tests for ArgusAggregator that don't mutate the DB.
 *
 * The aggregator's heavy lift (medians over listings, by-year breakdown) is
 * exercised at runtime by the data on prod; these tests guard the thin-shell
 * behaviors that would otherwise 500 a public page without warning:
 *  - unknown-slug resolution returns [null, null] (callers rely on this for 404)
 *  - quickEstimate on an unresolvable pair returns a zeroed shape (never throws)
 *  - topModels() returns an array, even on an empty DB
 */
class ArgusAggregatorTest extends TestCase
{
    private function agg(): ArgusAggregator
    {
        return app(ArgusAggregator::class);
    }

    public function test_resolve_slugs_returns_nulls_for_unknown_brand(): void
    {
        [$brand, $model] = $this->agg()->resolveSlugs('this-brand-xyz-nope', 'anything');
        $this->assertNull($brand);
        $this->assertNull($model);
    }

    public function test_quick_estimate_on_unknown_ids_returns_zero_shape(): void
    {
        // Pick IDs that are overwhelmingly unlikely to exist.
        $out = $this->agg()->quickEstimate(999_999, 999_998, 2019, 90_000);

        $this->assertIsArray($out);
        $this->assertSame(0, $out['median']);
        $this->assertSame(0, $out['low']);
        $this->assertSame(0, $out['high']);
        $this->assertSame('LOW', $out['confidence']);
        $this->assertSame(0, $out['comparables']);
    }

    public function test_top_models_returns_array(): void
    {
        $this->assertIsArray($this->agg()->topModels(3));
    }
}
