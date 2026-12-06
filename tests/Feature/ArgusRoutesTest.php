<?php

namespace Tests\Feature;

use App\Models\Setting;
use Tests\TestCase;

/**
 * Smoke tests for the public Argus Nado routes under the argus.enabled flag.
 *
 * These cover the acceptance criterion §17.4: with the flag OFF every Argus
 * URL 404s, and with the flag ON the thin-info pages still return 200 so SEO
 * can index what little exists.
 */
class ArgusRoutesTest extends TestCase
{
    private function setFlag(bool $on): void
    {
        Setting::updateOrCreate(
            ['key' => 'argus.enabled'],
            ['value' => $on ? '1' : '0', 'type' => 'bool', 'group' => 'argus'],
        );
        app('cache')->forget('setting.argus.enabled');
    }

    public function test_hub_is_200_when_flag_on(): void
    {
        $this->setFlag(true);
        $this->get('/argus')->assertStatus(200);
    }

    public function test_compare_page_is_200_when_flag_on(): void
    {
        $this->setFlag(true);
        $this->get('/argus/comparer')->assertStatus(200);
    }

    public function test_hub_404s_when_flag_off(): void
    {
        $this->setFlag(false);
        $this->get('/argus')->assertStatus(404);
    }

    public function test_compare_404s_when_flag_off(): void
    {
        $this->setFlag(false);
        $this->get('/argus/comparer')->assertStatus(404);
    }

    public function test_estimation_page_404s_when_flag_off(): void
    {
        $this->setFlag(false);
        $this->get('/argus/estimation')->assertStatus(404);
    }

    public function test_unknown_brand_slug_is_404_when_flag_on(): void
    {
        $this->setFlag(true);
        $this->get('/argus/this-brand-does-not-exist-xyz')->assertStatus(404);
    }

    public function test_compare_renders_even_without_picks(): void
    {
        $this->setFlag(true);
        $resp = $this->get('/argus/comparer');
        $resp->assertStatus(200);
        $resp->assertSee('Argus Nado', false);
    }
}
