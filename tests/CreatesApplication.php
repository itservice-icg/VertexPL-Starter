<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use RuntimeException;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // RefreshDatabase wipes every table; never let it touch the Development database.
        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");
        if ($app->environment() !== 'testing' || $connection !== 'mysql' || $database !== 'vertex_pl_test') {
            throw new RuntimeException("Tests must run on MySQL vertex_pl_test in the testing environment (got {$connection}/{$database}).");
        }

        return $app;
    }
}
