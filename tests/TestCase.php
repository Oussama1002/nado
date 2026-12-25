<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication {
        createApplication as baseCreateApplication;
    }

    /**
     * Safety net: tests use RefreshDatabase (drops every table) and .env holds
     * PRODUCTION credentials. Refuse to boot against anything but the in-memory
     * SQLite DB from phpunit.xml. Runs before RefreshDatabase is set up.
     */
    public function createApplication(): \Illuminate\Foundation\Application
    {
        $app = $this->baseCreateApplication();

        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.$connection.database");
        if ($connection !== 'sqlite' || $database !== ':memory:') {
            fwrite(STDERR, "\nRefusing to run tests: DB is [$connection:$database], expected sqlite :memory:.\n");
            exit(1);
        }

        return $app;
    }
}
