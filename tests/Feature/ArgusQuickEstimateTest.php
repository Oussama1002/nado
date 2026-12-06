<?php

namespace Tests\Feature;

use App\Models\Setting;
use Tests\TestCase;

/**
 * Validation + 404 contract for the quick-estimate JSON endpoint.
 * Does not assert on the computed median itself — that is covered by
 * the unit-level aggregator tests against seeded listings.
 */
class ArgusQuickEstimateTest extends TestCase
{
    private function enableArgus(): void
    {
        Setting::updateOrCreate(
            ['key' => 'argus.enabled'],
            ['value' => '1', 'type' => 'bool', 'group' => 'argus'],
        );
        app('cache')->forget('setting.argus.enabled');
    }

    public function test_missing_fields_422(): void
    {
        $this->enableArgus();
        $resp = $this->getJson('/argus/quick-estimate');
        $resp->assertStatus(422);
    }

    public function test_year_out_of_range_422(): void
    {
        $this->enableArgus();
        $resp = $this->getJson('/argus/quick-estimate?brand=dacia&model=logan&year=1800&km=90000');
        $resp->assertStatus(422);
    }

    public function test_unknown_brand_slug_422(): void
    {
        $this->enableArgus();
        $resp = $this->getJson('/argus/quick-estimate?brand=xxxx-nope-xxxx&model=yyyy&year=2019&km=90000');
        // Validation passes (strings), aggregator can't resolve → 422.
        $resp->assertStatus(422);
    }

    public function test_endpoint_404s_when_flag_off(): void
    {
        Setting::updateOrCreate(
            ['key' => 'argus.enabled'],
            ['value' => '0', 'type' => 'bool', 'group' => 'argus'],
        );
        app('cache')->forget('setting.argus.enabled');
        $this->getJson('/argus/quick-estimate?brand=a&model=b&year=2019&km=1')->assertStatus(404);
    }
}
