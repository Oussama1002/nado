<?php

namespace Tests\Feature;

use App\Models\Setting;
use Tests\TestCase;

/**
 * nado:argus-refresh command smoke tests.
 *
 * We test the shape the operator relies on:
 *  - flag OFF => no-op, exit 0, "nothing to do" message
 *  - flag ON  => runs to completion on whatever data the DB holds, exit 0
 *
 * We DO NOT assert on the number of snapshot rows — the test DB may be
 * empty on CI and well-populated on local — only that the command returns
 * success in both cases (acceptance criterion §17.3).
 */
class ArgusRefreshCommandTest extends TestCase
{
    public function test_command_is_noop_when_flag_off(): void
    {
        Setting::updateOrCreate(
            ['key' => 'argus.enabled'],
            ['value' => '0', 'type' => 'bool', 'group' => 'argus'],
        );
        app('cache')->forget('setting.argus.enabled');

        $this->artisan('nado:argus-refresh', ['--limit' => 5])
             ->expectsOutputToContain('nothing to do')
             ->assertExitCode(0);
    }

    public function test_command_returns_success_with_flag_on(): void
    {
        Setting::updateOrCreate(
            ['key' => 'argus.enabled'],
            ['value' => '1', 'type' => 'bool', 'group' => 'argus'],
        );
        app('cache')->forget('setting.argus.enabled');

        $this->artisan('nado:argus-refresh', ['--limit' => 2])
             ->assertExitCode(0);
    }
}
