<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        if ($app['config']->get('database.connections.mysql.database') !== 'landlord_test') {
            throw new \RuntimeException('Tests require the dedicated landlord_test database. Clear cached configuration.');
        }

        $app->make(Kernel::class)->call('migrate', [
            '--database' => 'mysql',
            '--path' => 'database/migrations/landlord',
            '--force' => true,
        ]);
        $tenant = \App\Models\Tenant::query()->firstOrCreate(
            ['domain' => 'localhost'],
            ['name' => 'test', 'database' => 'tenant_test']
        );
        $tenant->makeCurrent();

        return $app;
    }
}
