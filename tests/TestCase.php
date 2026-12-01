<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Each test boots a new application; close its MySQL connections so the
        // shared Development server does not run out of connection slots.
        $this->beforeApplicationDestroyed(function () {
            foreach ($this->app['db']->getConnections() as $connection) {
                $connection->disconnect();
            }
        });
    }
}
