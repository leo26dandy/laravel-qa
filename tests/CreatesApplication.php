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
        $connection = $app['config']['database.connections.'.$app['config']['database.default']];
        $database = (string) $connection['database'];

        if ($database !== ':memory:' && ! str_ends_with($database, '_test')) {
            throw new \RuntimeException("Refusing to run tests against database {$database}");
        }

        return $app;
    }
}
