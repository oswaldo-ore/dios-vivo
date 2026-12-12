<?php

namespace Tests;

use Dotenv\Dotenv;
use Dotenv\Exception\InvalidFileException;
use Dotenv\Exception\InvalidPathException;
use GuzzleHttp\HandlerStack;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Foundation\Application as ApplicationContract;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Env;
use RuntimeException;

trait CreatesApplication
{
    public function createApplication()
    {
        // bootstrap/app.php honors APP_BASE_PATH before returning an application.
        if ($this->hasEnvironmentOverride('APP_BASE_PATH')) {
            throw new RuntimeException('APP_BASE_PATH is not supported by the test bootstrap.');
        }

        return $this->bootstrapTestingApplication(require __DIR__.'/../bootstrap/app.php');
    }

    protected function bootstrapTestingApplication(Application $app): Application
    {
        foreach ($_SERVER['argv'] ?? [] as $argument) {
            // Reject Laravel's environment override option before loading any app configuration.
            if (strpos($argument, '--env') === 0) {
                throw new RuntimeException('The test bootstrap does not accept --env.');
            }
        }

        $file = $app->basePath('.env.testing');
        if (!is_file($file) || !is_readable($file) || is_link($file)) {
            throw new RuntimeException('Tests require a readable, standalone .env.testing file.');
        }

        $this->assertUncachedTestingConfiguration($app);
        $app->useEnvironmentPath($app->basePath())->loadEnvironmentFrom('.env.testing');

        // Load exactly one file, once. Never use Laravel's environment selection or fallback.
        $app->instance(LoadEnvironmentVariables::class, new class extends LoadEnvironmentVariables {
            public function bootstrap(ApplicationContract $app)
            {
                try {
                    Dotenv::create(Env::getRepository(), $app->environmentPath(), $app->environmentFile())->load();
                } catch (InvalidFileException | InvalidPathException $exception) {
                    throw new RuntimeException('Unable to load .env.testing.');
                }
            }
        });

        // Recheck after dotenv can supply APP_CONFIG_CACHE, before Laravel requires any cache file.
        $app->beforeBootstrapping(LoadConfiguration::class, function (Application $app) {
            if ($this->hasEnvironmentOverride('APP_BASE_PATH')) {
                throw new RuntimeException('APP_BASE_PATH is not supported by the test bootstrap.');
            }

            $this->assertUncachedTestingConfiguration($app);
        });
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app) {
            if (!empty($_SERVER['LARAVEL_PARALLEL_TESTING'])) {
                throw new RuntimeException('Parallel database testing is not supported.');
            }

            $this->assertIsolatedTestingConfiguration($app);
            $config = $app->make('config');
            // Explicit connection names must not bypass the verified default.
            $config->set('database.connections', ['mysql' => $config->get('database.connections.mysql')]);
        });

        // Dompdf defaults to allowing remote assets in the locked wrapper. Keep local assets usable.
        $app->resolving('dompdf', static function ($dompdf) {
            $dompdf->getOptions()->setIsRemoteEnabled(false);
        });
        $this->blockUnmatchedLaravelHttp($app);

        $app->make(Kernel::class)->bootstrap();
        $this->assertIsolatedTestingConfiguration($app);
        if (array_keys($app->make('config')->get('database.connections')) !== ['mysql']) {
            throw new RuntimeException('Unexpected database connection registered during test bootstrap.');
        }

        return $app;
    }

    private function hasEnvironmentOverride(string $name): bool
    {
        return isset($_ENV[$name]) || isset($_SERVER[$name]) || getenv($name) !== false;
    }

    private function assertUncachedTestingConfiguration(Application $app): void
    {
        if ($this->hasEnvironmentOverride('APP_CONFIG_CACHE')
            || file_exists($app->bootstrapPath('cache/config.php'))) {
            throw new RuntimeException('Tests require uncached configuration without APP_CONFIG_CACHE.');
        }
    }

    private function assertIsolatedTestingConfiguration(Application $app): void
    {
        $config = $app->make('config');
        $connection = $config->get('database.connections.mysql');

        if (!$app->environment('testing')
            || $config->get('app.env') !== 'testing'
            || $config->get('database.default') !== 'mysql'
            || !is_array($connection)
            || ($connection['driver'] ?? null) !== 'mysql'
            || ($connection['database'] ?? null) !== 'dios_vivo_testing'
            || ($connection['username'] ?? null) !== 'dios_vivo_test'
            || ($connection['host'] ?? null) !== '127.0.0.1'
            || !in_array($connection['port'] ?? null, ['3306', 3306], true)
            || !in_array($connection['url'] ?? null, [null, ''], true)
            || !in_array($connection['unix_socket'] ?? null, [null, ''], true)
            || ($connection['options'] ?? []) !== []
            || array_key_exists('read', $connection)
            || array_key_exists('write', $connection)) {
            throw new RuntimeException('Unsafe test database configuration.');
        }
    }

    private function blockUnmatchedLaravelHttp(Application $app): void
    {
        $unmatched = 0;
        $deny = static function () use (&$unmatched) {
            ++$unmatched;
            throw new RuntimeException('Unexpected Laravel HTTP request; register an explicit fake.');
        };

        // Keep the deny handler below Laravel's normal fakes so explicit matched stubs still work.
        // Replace the handler below Laravel's normal fakes so matched requests still work.
        $app->instance(Factory::class, new class($app, $deny) extends Factory {
            private $deny;

            public function __construct(Application $app, callable $deny)
            {
                parent::__construct($app->make('events'));
                $this->deny = $deny;
            }

            protected function newPendingRequest()
            {
                return new class($this, $this->deny) extends PendingRequest {
                    private $deny;

                    public function __construct(Factory $factory, callable $deny)
                    {
                        parent::__construct($factory);
                        $this->deny = $deny;
                    }

                    public function buildHandlerStack()
                    {
                        return $this->pushHandlers(HandlerStack::create($this->deny));
                    }
                };
            }
        });

        $this->beforeApplicationDestroyed(static function () use (&$unmatched) {
            if ($unmatched !== 0) {
                throw new RuntimeException('Unexpected Laravel HTTP requests were attempted, even if caught by the application.');
            }
        });
    }
}
