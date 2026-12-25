<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // Runs before RefreshDatabase wipes anything: only in-memory sqlite or a *_test database.
        // Ask the connection, not the config: DB_URL overrides the configured name. This does not connect.
        $database = (string) $app['db']->connection()->getDatabaseName();

        if ($database !== ':memory:' && ! str_ends_with($database, '_test')) {
            throw new \RuntimeException("Refusing to run tests against database {$database}");
        }

        return $app;
    }
}
