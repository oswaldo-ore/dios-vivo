<?php

declare(strict_types=1);

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\Actions\DisconnectWhatsAppAction;
use App\Modules\Gateway\Application\WhatsApp\DTOs\DisconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\Services\ChangeWhatsAppConnection;
use App\Modules\Gateway\Application\WhatsApp\Services\GatewayAssistantContext;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;
use App\Modules\Gateway\Domain\Entities\GatewayAssistantRegistration;
use App\Modules\Gateway\Infrastructure\Adapters\FileGatewayLifecycleLock;
use Illuminate\Cache\FileStore;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;

beforeEach(function (): void {
    $this->files = new Filesystem;
    $this->root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'gateway-lifecycle-'.bin2hex(random_bytes(12));
    $this->directory = $this->root.'/lifecycle';
    $this->files->ensureDirectoryExists($this->directory, 0700);
    $this->config = new Repository(['gateway' => ['lifecycle_path' => $this->directory]]);
    $this->scope = hash('sha256', "fixture-project\0fixture-account");
    $this->recordPath = $this->directory.'/'.$this->scope.'.json';

    $this->previousContainer = Container::getInstance();
    $container = new class($this->root) extends Container
    {
        public function __construct(private readonly string $root) {}

        public function storagePath(string $path): string
        {
            return $this->root.'/'.$path;
        }
    };
    Container::setInstance($container);
});

afterEach(function (): void {
    try {
        if (isset($this->root)) {
            $this->files->deleteDirectory($this->root);
        }
    } finally {
        if (isset($this->previousContainer)) {
            Container::setInstance($this->previousContainer);
        }
    }
});

function lifecycleDirectorySupportsSync(string $path): bool
{
    return withSuppressedLifecycleWarnings(function () use ($path): bool {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }

        try {
            return @fsync($handle);
        } finally {
            fclose($handle);
        }
    });
}

function withSuppressedLifecycleWarnings(Closure $work): mixed
{
    // The adapter and capability probe deliberately suppress expected native I/O warnings.
    $previous = null;
    $previous = set_error_handler(static function (int $level, string $message, string $file, int $line) use (&$previous): bool {
        if ((error_reporting() & $level) === 0) {
            return true;
        }

        return $previous === null ? false : $previous($level, $message, $file, $line) !== false;
    }, E_WARNING);
    try {
        return $work();
    } finally {
        restore_error_handler();
    }
}

function expectFileLifecycleFailure(Closure $work, string $reason): void
{
    try {
        $work();
    } catch (Failure $failure) {
        expect($failure->reason)->toBe($reason)
            ->and($failure->correlation_id)->toBeNull()
            ->and($failure->getPrevious())->toBeNull();

        return;
    }

    test()->fail('Expected lifecycle failure: '.$reason);
}

it('serializes independent lock adapters and releases the stable lock for the next worker', function (): void {
    $first = new FileGatewayLifecycleLock($this->config);
    $second = new FileGatewayLifecycleLock($this->config);

    $first->synchronized(fn () => expectFileLifecycleFailure(
        fn () => $second->synchronized(fn () => test()->fail('Contended callback ran.')),
        Failure::BUSY,
    ));

    expect($second->synchronized(fn () => 'acquired'))->toBe('acquired')
        ->and(is_file($this->directory.'/lifecycle.lock'))->toBeTrue();
});

it('persists pending records across fresh adapters and Laravel file-cache clearing', function (): void {
    if (! lifecycleDirectorySupportsSync($this->directory)) {
        $this->markTestSkipped('The fixture filesystem does not support directory fsync.');
    }

    $first = new FileGatewayLifecycleLock($this->config);
    $first->synchronized(fn () => $first->markPending($this->scope, 'reconnect', 'DISCONNECTED'));

    $cache = new FileStore($this->files, $this->root.'/cache');
    expect($cache->put('synthetic', 1, 60))->toBeTrue()
        ->and($cache->flush())->toBeTrue()
        ->and($cache->get('synthetic'))->toBeNull();

    $second = new FileGatewayLifecycleLock($this->config);
    expect($second->synchronized(fn () => $second->pending($this->scope)))
        ->toBe(['operation' => 'reconnect', 'before' => 'DISCONNECTED', 'acknowledged' => false]);

    $second->synchronized(fn () => $second->clearPending($this->scope));
    expect($first->synchronized(fn () => $first->pending($this->scope)))->toBeNull();
});

it('reads an unresolved legacy generation record without altering it', function (): void {
    $body = '{"generation":42,"operation":"reconnect"}';
    $this->files->put($this->recordPath, $body);
    $lock = new FileGatewayLifecycleLock($this->config);

    expect($lock->synchronized(fn () => $lock->pending($this->scope)))
        ->toBe(['generation' => 42, 'operation' => 'reconnect'])
        ->and($this->files->get($this->recordPath))->toBe($body);
});

it('fails closed for malformed records and an unavailable coordination directory', function (bool $corruptMarker): void {
    $lock = new FileGatewayLifecycleLock($this->config);
    if ($corruptMarker) {
        $this->files->put($this->recordPath, '{"operation":"qr"}');
        $work = fn () => $lock->pending($this->scope);
    } else {
        $this->config->set('gateway.lifecycle_path', $this->root.'/not-a-directory');
        $this->files->put($this->root.'/not-a-directory', 'synthetic');
        $work = fn () => test()->fail('Callback ran without a coordination directory.');
    }

    expectFileLifecycleFailure(
        fn () => withSuppressedLifecycleWarnings(fn () => $lock->synchronized($work)),
        Failure::COORDINATION_UNAVAILABLE,
    );
})->with([true, false]);

it('never sends a disconnect when the actual filesystem cannot sync the marker directory', function (): void {
    $supported = lifecycleDirectorySupportsSync($this->directory);
    $lock = new FileGatewayLifecycleLock($this->config);
    $integrations = Mockery::mock(GatewayIntegrationRepositoryInterface::class);
    $integrations->shouldReceive('assistantRegistration')->once()
        ->andReturn(new GatewayAssistantRegistration('evolution', 'fixture-project', 'fixture-account', null));
    $client = Mockery::mock(GatewayAssistantClient::class);
    $client->shouldReceive('projectIdentity')->once()->andReturn(['id' => 'fixture-project']);
    $client->shouldReceive('status')->once()->andReturn(['status' => 'CONNECTED']);
    $context = new GatewayAssistantContext($integrations, $client);
    $action = new DisconnectWhatsAppAction(new ChangeWhatsAppConnection($context, $lock), $client);

    if ($supported) {
        $client->shouldReceive('disconnect')->once()->andReturnUsing(function (): array {
            expect($this->files->get($this->recordPath))
                ->toBe('{"operation":"disconnect","before":"CONNECTED","acknowledged":false}');

            return ['status' => 'disconnecting'];
        });
        expect($action->execute(new DisconnectWhatsAppDTO(true)))->toBe('disconnecting');
    } else {
        $client->shouldNotReceive('disconnect');
        expectFileLifecycleFailure(
            fn () => withSuppressedLifecycleWarnings(fn () => $action->execute(new DisconnectWhatsAppDTO(true))),
            Failure::COORDINATION_UNAVAILABLE,
        );
    }
});
