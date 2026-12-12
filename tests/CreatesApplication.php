<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use RuntimeException;

trait CreatesApplication
{
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        if (!is_file($app->basePath('.env.testing')) || $app->configurationIsCached()) {
            throw new RuntimeException('Testing requires .env.testing and uncached configuration.');
        }

        // Check resolved configuration before providers or database test traits run.
        (new LoadEnvironmentVariables())->bootstrap($app);
        (new LoadConfiguration())->bootstrap($app);
        $this->assertIsolatedTestingConfiguration($app);

        $app->make(Kernel::class)->bootstrap();
        $this->assertIsolatedTestingConfiguration($app);

        return $app;
    }

    private function assertIsolatedTestingConfiguration($app)
    {
        $config = $app->make('config');
        $connection = $config->get('database.connections.mysql');

        if ($config->get('app.env') !== 'testing'
            || $config->get('database.default') !== 'mysql'
            || ($connection['database'] ?? null) !== 'dios_vivo_testing'
            || ($connection['username'] ?? null) !== 'dios_vivo_test'
            || !in_array($connection['host'] ?? null, ['127.0.0.1', 'localhost'], true)
            || !empty($connection['url'])
            || !empty($connection['unix_socket'])
            || isset($connection['read']) || isset($connection['write'])) {
            throw new RuntimeException('Unsafe test database configuration.');
        }
    }
}
