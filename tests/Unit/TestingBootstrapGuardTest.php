<?php

namespace Tests\Unit;

use Dompdf\Dompdf;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Process\PhpProcess;
use Tests\CreatesApplication;

// Run the real console boot sequence in a synthetic application in a separate PHP process.
// No DB provider or production configuration is loaded, even if the guard regresses.
function runTestingBootstrapProbe(string $case, array $overrides = [], array $environment = []): array
{
    $source = '<?php require '.var_export(dirname(__DIR__, 2).'/vendor/autoload.php', true).';'
        .' define("TESTING_BOOTSTRAP_PROBE", true); require '.var_export(__FILE__, true).';'
        .' echo json_encode(\Tests\Unit\testingBootstrapProbe('
        .var_export($case, true).', '.var_export($overrides, true).'));';
    $isolatedKeys = [
        'APP_BASE_PATH', 'APP_CONFIG_CACHE', 'APP_ENV', 'APP_KEY', 'DB_CONNECTION', 'DB_HOST', 'DB_PORT',
        'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD', 'DATABASE_URL', 'DB_SOCKET', 'LARAVEL_PARALLEL_TESTING',
    ];

    $process = new PhpProcess($source, null, $environment + array_fill_keys($isolatedKeys, false));
    $process->mustRun();

    return json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
}

function testingBootstrapProbe(string $case, array $overrides): array
{
    if ($case === 'alternate env') {
        $_SERVER['argv'][] = '--env=production';
    }

    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dios-vivo-guard-'.bin2hex(random_bytes(8));
    mkdir($root.'/bootstrap/cache', 0700, true);
    mkdir($root.'/config', 0700);

    try {
        if ($case === 'base path') {
            // Set the source the real bootstrap honors, but point it only at a synthetic path.
            $_ENV['APP_BASE_PATH'] = $root.'/must-not-be-used';
        }
        $env = "APP_ENV=testing\nDB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nDB_PORT=3306\n"
            ."DB_DATABASE=dios_vivo_testing\nDB_USERNAME=dios_vivo_test\n";
        if ($case === 'cache from dotenv') {
            $env .= "APP_CONFIG_CACHE=bootstrap/cache/alternate.php\n";
        }
        if ($case !== 'missing env') {
            file_put_contents($root.'/.env.testing', $env);
        }
        // Laravel's normal bootstrap could choose this if allowed to append APP_ENV again.
        file_put_contents($root.'/.env.testing.testing', "DB_HOST=unexpected.invalid\n");
        if ($case === 'default cache' || $case === 'cache from dotenv') {
            $name = $case === 'default cache' ? 'config.php' : 'alternate.php';
            file_put_contents($root.'/bootstrap/cache/'.$name, '<?php throw new LogicException("Cache was loaded");');
        }
        file_put_contents($root.'/config/app.php', "<?php return ['env' => env('APP_ENV'), 'providers' => []];");
        file_put_contents($root.'/config/database.php', '<?php return [
            "default" => env("DB_CONNECTION"),
            "connections" => [
                "mysql" => array_replace([
                    "driver" => "mysql", "host" => env("DB_HOST"), "port" => env("DB_PORT"),
                    "database" => env("DB_DATABASE"), "username" => env("DB_USERNAME"),
                    "url" => env("DATABASE_URL"), "unix_socket" => env("DB_SOCKET"), "options" => [],
                ], '.var_export($overrides, true).'),
                "other" => ["driver" => "mysql", "host" => "unexpected.invalid"],
            ],
        ];');

        $application = new Application($root);
        $application->singleton(Kernel::class, ConsoleKernel::class);
        $providersReached = false;
        $connections = [];
        $application->beforeBootstrapping(RegisterProviders::class, static function (Application $app) use (&$providersReached, &$connections) {
            $providersReached = true;
            $connections = array_keys($app['config']->get('database.connections'));
        });

        $harness = new class {
            use CreatesApplication;

            public $teardown;

            public function start(Application $application): Application
            {
                return $this->bootstrapTestingApplication($application);
            }

            protected function beforeApplicationDestroyed(callable $callback): void
            {
                $this->teardown = $callback;
            }
        };

        try {
            $app = $case === 'base path' ? $harness->createApplication() : $harness->start($application);
        } catch (RuntimeException $failure) {
            return ['providersReached' => $providersReached, 'failure' => $failure->getMessage()];
        }

        if ($case !== 'safe fixture') {
            return ['providersReached' => $providersReached, 'failure' => null];
        }

        $app->bind('dompdf', static fn () => new Dompdf(['enable_remote' => true]));
        $remotePdf = $app->make('dompdf')->getOptions()->isRemoteEnabled();
        // A nonexistent protocol makes the probe network-free even if the HTTP fixture fails.
        Http::fake(['guard-probe://matched' => Http::response(['ok' => true], 202)]);
        $matched = Http::get('guard-probe://matched')->status();
        ($harness->teardown)(); // Matched responses do not poison teardown.
        try {
            Http::get('guard-probe://unmatched');
            $unmatched = null;
        } catch (RuntimeException $failure) {
            $unmatched = $failure->getMessage();
        }
        try {
            ($harness->teardown)();
            $swallowed = null;
        } catch (RuntimeException $failure) {
            $swallowed = $failure->getMessage();
        }

        return compact('providersReached', 'connections', 'remotePdf', 'matched', 'unmatched', 'swallowed');
    } finally {
        (new Filesystem())->deleteDirectory($root);
    }
}

if (!defined('TESTING_BOOTSTRAP_PROBE')) {
    test('rejects unsafe test bootstrap before configured providers', function ($case, $overrides, $environment, $failure) {
        expect(runTestingBootstrapProbe($case, $overrides, $environment))->toBe([
            'providersReached' => false,
            'failure' => $failure,
        ]);
    })->with([
        'missing testing env' => ['missing env', [], [], 'Tests require a readable, standalone .env.testing file.'],
        'base path override' => ['base path', [], [], 'APP_BASE_PATH is not supported by the test bootstrap.'],
        'CLI environment override' => ['alternate env', [], [], 'The test bootstrap does not accept --env.'],
        'default cache' => ['default cache', [], [], 'Tests require uncached configuration without APP_CONFIG_CACHE.'],
        'cache path in dotenv' => ['cache from dotenv', [], [], 'Tests require uncached configuration without APP_CONFIG_CACHE.'],
        'cache path from process' => ['override', [], ['APP_CONFIG_CACHE' => 'alternate.php'], 'Tests require uncached configuration without APP_CONFIG_CACHE.'],
        'application environment' => ['override', [], ['APP_ENV' => 'production'], 'Unsafe test database configuration.'],
        'database identity' => ['override', [], ['DB_DATABASE' => 'dios_vivo'], 'Unsafe test database configuration.'],
        'database account' => ['override', [], ['DB_USERNAME' => 'root'], 'Unsafe test database configuration.'],
        'remote DB host' => ['override', [], ['DB_HOST' => 'unexpected.invalid'], 'Unsafe test database configuration.'],
        'ambiguous local DB host' => ['override', [], ['DB_HOST' => 'localhost'], 'Unsafe test database configuration.'],
        'alternate DB port' => ['override', [], ['DB_PORT' => '3307'], 'Unsafe test database configuration.'],
        'alternate DB default' => ['override', [], ['DB_CONNECTION' => 'other'], 'Unsafe test database configuration.'],
        'different DB driver' => ['override', ['driver' => 'pgsql'], [], 'Unsafe test database configuration.'],
        'DB URL' => ['override', [], ['DATABASE_URL' => 'mysql://dummy:dummy@unexpected.invalid/db'], 'Unsafe test database configuration.'],
        'DB socket' => ['override', [], ['DB_SOCKET' => '/fixture/mysql.sock'], 'Unsafe test database configuration.'],
        'DB read split' => ['override', ['read' => ['host' => 'unexpected.invalid']], [], 'Unsafe test database configuration.'],
        'DB write split' => ['override', ['write' => ['host' => 'unexpected.invalid']], [], 'Unsafe test database configuration.'],
        'PDO options' => ['override', ['options' => [1002 => 'SELECT 1']], [], 'Unsafe test database configuration.'],
        'parallel DB tests' => ['override', [], ['LARAVEL_PARALLEL_TESTING' => '1'], 'Parallel database testing is not supported.'],
    ]);

    test('keeps only the test DB connection and preserves exact HTTP fakes without allowing unmatched calls', function () {
        expect(runTestingBootstrapProbe('safe fixture'))->toBe([
            'providersReached' => true,
            'connections' => ['mysql'],
            'remotePdf' => false,
            'matched' => 202,
            'unmatched' => 'Unexpected Laravel HTTP request; register an explicit fake.',
            'swallowed' => 'Unexpected Laravel HTTP requests were attempted, even if caught by the application.',
        ]);
    });
}
