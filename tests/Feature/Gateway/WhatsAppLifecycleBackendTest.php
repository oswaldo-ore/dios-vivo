<?php

declare(strict_types=1);

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Contracts\GatewayLifecycleLock;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException as RemoteFailure;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\Actions\DisconnectWhatsAppAction;
use App\Modules\Gateway\Application\WhatsApp\Actions\GetWhatsAppStatusAction;
use App\Modules\Gateway\Application\WhatsApp\Actions\ReconnectWhatsAppAction;
use App\Modules\Gateway\Application\WhatsApp\Actions\RenewWhatsAppQrAction;
use App\Modules\Gateway\Application\WhatsApp\Actions\ShowWhatsAppQrAction;
use App\Modules\Gateway\Application\WhatsApp\Actions\StartWhatsAppConnectionAction;
use App\Modules\Gateway\Application\WhatsApp\DTOs\DisconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Application\WhatsApp\DTOs\ReconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\StartWhatsAppConnectionDTO;
use App\Modules\Gateway\Infrastructure\Adapters\FileGatewayLifecycleLock;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

const DV01_PHONE = '+12025550123';
const DV01_PROJECT = 'synthetic-project-id';
const DV01_ACCOUNT = '00000000-0000-4000-8000-000000000003';
const DV01_CORRELATION = '00000000-0000-4000-8000-000000000004';

beforeEach(function () {
    // Use a disposable, already migrated database; this suite does not run DDL.
    expect(Schema::hasColumn('gateway_integrations', 'provider'))->toBeTrue();
    expect(GatewayIntegration::query()->count())->toBe(0);
    $this->fixture = null;

    $this->testPath = sys_get_temp_dir().'/dv01-whatsapp-'.Str::uuid();
    config([
        'gateway.lifecycle_path' => $this->testPath.'/lifecycle',
        'cache.stores.file.path' => $this->testPath.'/cache',
    ]);
    $this->app->bind(GatewayLifecycleLock::class, FileGatewayLifecycleLock::class);

    Http::preventStrayRequests();
    $this->client = Mockery::mock(GatewayAssistantClient::class);
    $this->instance(GatewayAssistantClient::class, $this->client);
    $this->seedAssistant = function (bool $selected = true, array $overrides = []): GatewayIntegration {
        $this->fixture = GatewayIntegration::query()->create([
            'project_key' => 'synthetic-project-key',
            'provider' => $selected ? 'evolution' : null,
            'admin_bearer' => 'synthetic-bearer',
            'gateway_project_id' => $selected ? DV01_PROJECT : null,
            'gateway_account_id' => $selected ? DV01_ACCOUNT : null,
            ...$overrides,
        ]);

        return $this->fixture;
    };
});

afterEach(function () {
    try {
        ($this->fixture ?? null)?->delete();
    } finally {
        if (isset($this->testPath)) {
            File::deleteDirectory($this->testPath);
        }
    }
});

function dv01Lifecycle(string $state, int $generation): array
{
    return [
        'projectId' => DV01_PROJECT,
        'channelAccountId' => DV01_ACCOUNT,
        'status' => $state,
        'connectionGeneration' => $generation,
    ];
}

function dv01Response(string $state, int $generation): array
{
    return dv01Lifecycle($state, $generation) + ['provider' => 'evolution', 'connectionMethod' => 'qr'];
}

function dv01Created(): array
{
    return dv01Response('CONNECTING', 5);
}

function dv01AccountConnection(string $state, int $generation): array
{
    return ['state' => $state, 'generation' => $generation, 'provider' => 'evolution', 'connection_method' => 'qr'];
}

function dv01ExpectFailure(Closure $work, string $reason, ?string $correlation_id = null): void
{
    try {
        $work();
    } catch (Failure $error) {
        expect($error->reason)->toBe($reason)
            ->and($error->correlation_id)->toBe($correlation_id)
            ->and($error->getPrevious())->toBeNull()
            ->and((string) $error)->not->toContain(DV01_PHONE, 'synthetic-bearer', 'synthetic-qr');

        return;
    }

    test()->fail('Expected a safe lifecycle failure: '.$reason);
}

it('uses stored project and provider, persists the creation key before transport and reconciles only an explicit retry', function () {
    $row = ($this->seedAssistant)(false);
    $key = null;
    $this->client->shouldReceive('create')->once()->ordered()->andReturnUsing(
        function (GatewayAssistantConfiguration $scope, string $phone, string $sentKey) use (&$key, $row): array {
            expect($scope->project_key)->toBe('synthetic-project-key')
                ->and($scope->provider)->toBe('evolution')
                ->and($scope->admin_bearer->getValue())->toBe('synthetic-bearer')
                ->and($scope->gateway_project_id)->toBeNull()
                ->and($scope->gateway_account_id)->toBeNull()
                ->and($phone)->toBe(DV01_PHONE)
                ->and(DB::transactionLevel())->toBe(0)
                ->and(Str::isUuid($sentKey))->toBeTrue()
                ->and($row->fresh()->only(['provider', 'assistant_creation_key']))
                ->toBe(['provider' => 'evolution', 'assistant_creation_key' => $sentKey]);
            $key = $sentKey;

            throw new RemoteFailure(RemoteFailure::UNAVAILABLE, DV01_CORRELATION);
        }
    );
    $action = $this->app->make(StartWhatsAppConnectionAction::class);
    dv01ExpectFailure(fn () => $action->execute(new StartWhatsAppConnectionDTO(DV01_PHONE, 'evolution')), Failure::OUTCOME_UNKNOWN, DV01_CORRELATION);
    expect($row->fresh()->gateway_project_id)->toBeNull()
        ->and($row->fresh()->gateway_account_id)->toBeNull();

    $this->client->shouldReceive('create')->once()->ordered()->withArgs(
        fn (GatewayAssistantConfiguration $scope, string $phone, string $newKey) => $scope->gateway_account_id === null
            && $phone === '+12025550124' && $newKey === $key
    )->andThrow(new RemoteFailure(RemoteFailure::CONFLICT, DV01_CORRELATION));
    dv01ExpectFailure(fn () => $action->execute(new StartWhatsAppConnectionDTO('+12025550124', 'evolution')), RemoteFailure::CONFLICT, DV01_CORRELATION);

    $this->client->shouldReceive('create')->once()->ordered()->withArgs(
        fn (GatewayAssistantConfiguration $scope, string $phone, string $retryKey) => $scope->gateway_account_id === null
            && $phone === DV01_PHONE && $retryKey === $key
    )->andReturn(dv01Created());
    $this->client->shouldReceive('status')->once()->ordered()->andReturnUsing(
        function (GatewayAssistantConfiguration $scope) use ($row, $key): array {
            expect($scope->gateway_project_id)->toBe(DV01_PROJECT)
                ->and($scope->gateway_account_id)->toBe(DV01_ACCOUNT)
                ->and($row->fresh()->only(['gateway_project_id', 'gateway_account_id', 'assistant_creation_key']))
                ->toBe(['gateway_project_id' => DV01_PROJECT, 'gateway_account_id' => DV01_ACCOUNT, 'assistant_creation_key' => $key]);

            return dv01Response('CONNECTING', 5);
        }
    );
    expect($action->execute(new StartWhatsAppConnectionDTO(DV01_PHONE, 'evolution')))->toBe(dv01AccountConnection('CONNECTING', 5))
        ->and($action->execute(new StartWhatsAppConnectionDTO('+12025550124', 'evolution')))->toBe(dv01AccountConnection('CONNECTING', 5))
        ->and(json_encode($row->fresh()->getAttributes()))->not->toContain(DV01_PHONE, 'synthetic-bearer');
});

it('rejects a different provider on a pending reservation without overwriting the provider or creation key', function () {
    $key = (string) Str::uuid();
    $row = ($this->seedAssistant)(false, ['provider' => 'another-provider', 'assistant_creation_key' => $key]);
    $action = $this->app->make(StartWhatsAppConnectionAction::class);

    dv01ExpectFailure(fn () => $action->execute(new StartWhatsAppConnectionDTO(DV01_PHONE, 'evolution')), RemoteFailure::CONFLICT);
    expect($row->fresh()->only(['provider', 'assistant_creation_key']))
        ->toBe(['provider' => 'another-provider', 'assistant_creation_key' => $key]);
});

it('does not overwrite a configuration change while a create request is in flight', function () {
    $row = ($this->seedAssistant)(false);
    $this->client->shouldReceive('create')->once()->andReturnUsing(function () use ($row): array {
        expect(DB::transactionLevel())->toBe(0);
        $row->update(['project_key' => 'other-authoritative-project']);

        return dv01Created();
    });
    $action = $this->app->make(StartWhatsAppConnectionAction::class);
    dv01ExpectFailure(fn () => $action->execute(new StartWhatsAppConnectionDTO(DV01_PHONE, 'evolution')), Failure::OUTCOME_UNKNOWN);
    expect($row->fresh()->gateway_account_id)->toBeNull()
        ->and($row->fresh()->project_key)->toBe('other-authoritative-project')
        ->and(Str::isUuid($row->fresh()->assistant_creation_key))->toBeTrue();
});

it('preserves confirmed selection if the first status read fails', function () {
    $row = ($this->seedAssistant)(false);
    $this->client->shouldReceive('create')->once()->ordered()->andReturn(dv01Created());
    $this->client->shouldReceive('status')->once()->ordered()->andThrow(new RemoteFailure(RemoteFailure::UNAVAILABLE, DV01_CORRELATION));
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('CONNECTED', 5));
    $action = $this->app->make(StartWhatsAppConnectionAction::class);

    $dto = new StartWhatsAppConnectionDTO(DV01_PHONE, 'evolution');
    expect($action->execute($dto))->toBe(dv01AccountConnection('CONNECTING', 5));
    dv01ExpectFailure(fn () => $action->execute($dto), RemoteFailure::UNAVAILABLE, DV01_CORRELATION);
    expect($row->fresh()->gateway_account_id)->toBe(DV01_ACCOUNT)
        ->and($action->execute($dto))->toBe(dv01AccountConnection('CONNECTED', 5));
});

it('polls actual status and returns only transient QR fields for display and renewal', function () {
    $row = ($this->seedAssistant)();
    $before = $row->fresh()->getAttributes();
    $this->client->shouldReceive('status')->twice()->andReturn(dv01Response('UNKNOWN', 6), dv01Response('CONNECTED', 7));
    $this->client->shouldReceive('requestQr')->once()->andReturn([
        'projectId' => DV01_PROJECT, 'channelAccountId' => DV01_ACCOUNT,
        'status' => 'CONNECTING', 'qr' => 'synthetic-qr', 'expiresAt' => null,
    ]);
    $this->client->shouldReceive('renewQr')->once()->andReturn([
        'projectId' => DV01_PROJECT, 'channelAccountId' => DV01_ACCOUNT,
        'status' => 'CONNECTING', 'qr' => 'synthetic-qr-renewed', 'expiresAt' => '2026-12-12T14:15:00Z',
    ]);
    $status = $this->app->make(GetWhatsAppStatusAction::class);

    expect($status->execute())->toBe(dv01AccountConnection('UNKNOWN', 6))
        ->and($this->app->make(ShowWhatsAppQrAction::class)->execute())->toBe(['qr' => 'synthetic-qr', 'state' => 'CONNECTING', 'expires_at' => null])
        ->and($this->app->make(RenewWhatsAppQrAction::class)->execute())
        ->toBe(['qr' => 'synthetic-qr-renewed', 'state' => 'CONNECTING', 'expires_at' => '2026-12-12T14:15:00Z'])
        ->and($status->execute())->toBe(dv01AccountConnection('CONNECTED', 7))
        ->and($row->fresh()->getAttributes())->toBe($before);
});

it('reports missing configuration or selection without Gateway requests', function () {
    dv01ExpectFailure(fn () => $this->app->make(StartWhatsAppConnectionAction::class)->execute(new StartWhatsAppConnectionDTO(DV01_PHONE, 'evolution')), Failure::NOT_CONFIGURED);
    dv01ExpectFailure(fn () => $this->app->make(GetWhatsAppStatusAction::class)->execute(), Failure::NOT_CONFIGURED);
    ($this->seedAssistant)(false);
    dv01ExpectFailure(fn () => $this->app->make(GetWhatsAppStatusAction::class)->execute(), Failure::ACCOUNT_NOT_SELECTED);
    dv01ExpectFailure(fn () => $this->app->make(ShowWhatsAppQrAction::class)->execute(), Failure::ACCOUNT_NOT_SELECTED);
    dv01ExpectFailure(fn () => $this->app->make(RenewWhatsAppQrAction::class)->execute(), Failure::ACCOUNT_NOT_SELECTED);
    dv01ExpectFailure(fn () => $this->app->make(DisconnectWhatsAppAction::class)->execute(new DisconnectWhatsAppDTO(0)), Failure::ACCOUNT_NOT_SELECTED);
    dv01ExpectFailure(fn () => $this->app->make(ReconnectWhatsAppAction::class)->execute(new ReconnectWhatsAppDTO(0)), Failure::ACCOUNT_NOT_SELECTED);
});

it('rejects stale, unknown, or failed preflight status without mutation', function () {
    ($this->seedAssistant)();
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('CONNECTED', 11));
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('UNKNOWN', 10));
    $this->client->shouldReceive('status')->once()->ordered()->andThrow(new RemoteFailure(RemoteFailure::UNAVAILABLE, DV01_CORRELATION));
    $action = $this->app->make(DisconnectWhatsAppAction::class);
    $dto = new DisconnectWhatsAppDTO(10);

    dv01ExpectFailure(fn () => $action->execute($dto), Failure::STALE_GENERATION);
    dv01ExpectFailure(fn () => $action->execute($dto), Failure::UNKNOWN_STATE);
    dv01ExpectFailure(fn () => $action->execute($dto), RemoteFailure::UNAVAILABLE, DV01_CORRELATION);
});

it('performs one disconnect and reconnect, then does not replay either mutation', function () {
    ($this->seedAssistant)();
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('CONNECTED', 10));
    $this->client->shouldReceive('disconnect')->once()->ordered()->andReturn(dv01Lifecycle('DISCONNECTED', 10));
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 10));
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 11));
    $this->client->shouldReceive('reconnect')->once()->ordered()->andReturn(dv01Lifecycle('CONNECTING', 12));
    $this->client->shouldReceive('status')->twice()->ordered()->andReturn(dv01Response('CONNECTED', 12));
    $disconnect = $this->app->make(DisconnectWhatsAppAction::class);
    $reconnect = $this->app->make(ReconnectWhatsAppAction::class);

    expect($disconnect->execute(new DisconnectWhatsAppDTO(10)))->toBe(['state' => 'DISCONNECTED', 'generation' => 10])
        ->and($disconnect->execute(new DisconnectWhatsAppDTO(10)))->toBe(['state' => 'DISCONNECTED', 'generation' => 10])
        ->and($reconnect->execute(new ReconnectWhatsAppDTO(11)))->toBe(['state' => 'CONNECTING', 'generation' => 12]);
    dv01ExpectFailure(fn () => $reconnect->execute(new ReconnectWhatsAppDTO(11)), Failure::STALE_GENERATION);
    expect($reconnect->execute(new ReconnectWhatsAppDTO(12)))->toBe(['state' => 'CONNECTED', 'generation' => 12]);
});

it('returns success on an ambiguous reconnect only when status shows target state and a newer generation', function () {
    ($this->seedAssistant)();
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 10));
    $this->client->shouldReceive('reconnect')->once()->ordered()->andThrow(new RemoteFailure(RemoteFailure::INVALID_RESPONSE, DV01_CORRELATION));
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('CONNECTING', 11));

    expect($this->app->make(ReconnectWhatsAppAction::class)->execute(new ReconnectWhatsAppDTO(10)))
        ->toBe(['state' => 'CONNECTING', 'generation' => 11]);
});

it('treats a successful HTTP reply without confirmed lifecycle state as ambiguous', function () {
    ($this->seedAssistant)();
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 10));
    $this->client->shouldReceive('reconnect')->once()->ordered()->andReturn(dv01Lifecycle('CONNECTING', 10));
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 11));
    $action = $this->app->make(ReconnectWhatsAppAction::class);

    dv01ExpectFailure(fn () => $action->execute(new ReconnectWhatsAppDTO(10)), Failure::OUTCOME_UNKNOWN);
});

it('preserves the lock and pending record across Laravel cache clearing and new adapters', function () {
    $scope = hash('sha256', DV01_PROJECT."\0".DV01_ACCOUNT);
    $first = $this->app->make(GatewayLifecycleLock::class);
    $second = $this->app->make(GatewayLifecycleLock::class);
    expect($first)->not->toBe($second);
    $cache = Cache::store('file');
    $cache->forever('synthetic-cache-item', 'can-be-cleared');

    $first->synchronized(function () use ($scope, $first, $second, $cache): void {
        $first->markPending($scope, 10, 'reconnect');
        expect($cache->flush())->toBeTrue()->and($cache->get('synthetic-cache-item'))->toBeNull();
        dv01ExpectFailure(fn () => $second->synchronized(fn () => null), Failure::BUSY);
    });

    expect($second->synchronized(fn () => $second->pending($scope)))
        ->toBe(['generation' => 10, 'operation' => 'reconnect']);
    $marker = File::get(config('gateway.lifecycle_path').'/'.$scope.'.json');
    expect($marker)->not->toContain(DV01_ACCOUNT, DV01_PROJECT, DV01_PHONE, 'synthetic-bearer', 'synthetic-qr');
});

it('keeps an ambiguous reconnect marker across new adapters and refuses same-generation repeats', function () {
    $row = ($this->seedAssistant)();
    $scope = hash('sha256', DV01_PROJECT."\0".DV01_ACCOUNT);
    $lock = $this->app->make(GatewayLifecycleLock::class);
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 10));
    $this->client->shouldReceive('reconnect')->once()->ordered()->andReturnUsing(function () use ($scope, $lock): array {
        expect($lock->pending($scope))->toBe(['generation' => 10, 'operation' => 'reconnect']);
        throw new RemoteFailure(RemoteFailure::UNAVAILABLE, DV01_CORRELATION);
    });
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 10));
    $dto = new ReconnectWhatsAppDTO(10);
    $this->instance(GatewayLifecycleLock::class, $lock);
    dv01ExpectFailure(fn () => $this->app->make(ReconnectWhatsAppAction::class)->execute($dto), Failure::OUTCOME_UNKNOWN, DV01_CORRELATION);

    $this->app->forgetInstance(GatewayLifecycleLock::class);
    $this->client->shouldReceive('status')->twice()->ordered()->andReturn(dv01Response('DISCONNECTED', 10), dv01Response('CONNECTING', 10));
    dv01ExpectFailure(fn () => $this->app->make(ReconnectWhatsAppAction::class)->execute($dto), Failure::OUTCOME_UNKNOWN);
    dv01ExpectFailure(fn () => $this->app->make(DisconnectWhatsAppAction::class)->execute(new DisconnectWhatsAppDTO(10)), Failure::OUTCOME_UNKNOWN);

    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 11));
    $this->client->shouldReceive('reconnect')->once()->ordered()->andReturn(dv01Lifecycle('CONNECTING', 12));
    $anotherWorker = $this->app->make(GatewayLifecycleLock::class);
    expect($this->app->make(ReconnectWhatsAppAction::class)->execute(new ReconnectWhatsAppDTO(11)))
        ->toBe(['state' => 'CONNECTING', 'generation' => 12])
        ->and($anotherWorker->synchronized(fn () => $anotherWorker->pending($scope)))->toBe(['generation' => 11, 'operation' => 'reconnect'])
        ->and($row->fresh()->gateway_account_id)->toBe(DV01_ACCOUNT);
});

it('serializes QR operations with reconnect and blocks QR POSTs until a newer generation is observed', function () {
    ($this->seedAssistant)();
    $show = $this->app->make(ShowWhatsAppQrAction::class);
    $renew = $this->app->make(RenewWhatsAppQrAction::class);
    $reconnect = $this->app->make(ReconnectWhatsAppAction::class);
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 10));
    $this->client->shouldReceive('reconnect')->once()->ordered()->andReturnUsing(function () use ($show, $renew): array {
        dv01ExpectFailure(fn () => $show->execute(), Failure::BUSY);
        dv01ExpectFailure(fn () => $renew->execute(), Failure::BUSY);
        throw new RemoteFailure(RemoteFailure::UNAVAILABLE, DV01_CORRELATION);
    });
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 10));
    dv01ExpectFailure(fn () => $reconnect->execute(new ReconnectWhatsAppDTO(10)), Failure::OUTCOME_UNKNOWN, DV01_CORRELATION);

    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('CONNECTING', 10));
    dv01ExpectFailure(fn () => $show->execute(), Failure::OUTCOME_UNKNOWN);
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 9));
    dv01ExpectFailure(fn () => $renew->execute(), Failure::OUTCOME_UNKNOWN);
    $this->client->shouldReceive('status')->once()->ordered()->andThrow(new RemoteFailure(RemoteFailure::UNAVAILABLE, DV01_CORRELATION));
    dv01ExpectFailure(fn () => $renew->execute(), Failure::OUTCOME_UNKNOWN, DV01_CORRELATION);

    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('CONNECTING', 11));
    $this->client->shouldReceive('renewQr')->once()->ordered()->andReturn([
        'status' => 'CONNECTING', 'qr' => 'synthetic-qr', 'expiresAt' => null,
    ]);
    expect($renew->execute())->toBe(['qr' => 'synthetic-qr', 'state' => 'CONNECTING', 'expires_at' => null]);
});

it('reconciles ambiguous disconnect by observing the target state', function () {
    ($this->seedAssistant)();
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('CONNECTING', 3));
    $this->client->shouldReceive('disconnect')->once()->ordered()->andThrow(new RemoteFailure(RemoteFailure::UNAVAILABLE, DV01_CORRELATION));
    $this->client->shouldReceive('status')->twice()->ordered()->andReturn(dv01Response('DISCONNECTED', 3));
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('CONNECTED', 3));
    $action = $this->app->make(DisconnectWhatsAppAction::class);
    $dto = new DisconnectWhatsAppDTO(3);

    expect($action->execute($dto))->toBe(['state' => 'DISCONNECTED', 'generation' => 3])
        ->and($action->execute($dto))->toBe(['state' => 'DISCONNECTED', 'generation' => 3]);
    dv01ExpectFailure(fn () => $action->execute($dto), Failure::OUTCOME_UNKNOWN);
});

it('blocks reconnect after an ambiguous disconnect until Gateway advances the generation', function () {
    ($this->seedAssistant)();
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('CONNECTED', 3));
    $this->client->shouldReceive('disconnect')->once()->ordered()->andThrow(new RemoteFailure(RemoteFailure::REJECTED, DV01_CORRELATION));
    $this->client->shouldReceive('status')->once()->ordered()->andThrow(new RemoteFailure(RemoteFailure::UNAVAILABLE));
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('CONNECTED', 3));
    $this->client->shouldReceive('status')->twice()->ordered()->andReturn(dv01Response('DISCONNECTED', 3));
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 4));
    $this->client->shouldReceive('reconnect')->once()->ordered()->andReturn(dv01Lifecycle('CONNECTING', 5));
    $disconnect = $this->app->make(DisconnectWhatsAppAction::class);
    $reconnect = $this->app->make(ReconnectWhatsAppAction::class);
    $dto = new DisconnectWhatsAppDTO(3);

    dv01ExpectFailure(fn () => $disconnect->execute($dto), Failure::OUTCOME_UNKNOWN, DV01_CORRELATION);
    dv01ExpectFailure(fn () => $disconnect->execute($dto), Failure::OUTCOME_UNKNOWN);
    expect($disconnect->execute($dto))->toBe(['state' => 'DISCONNECTED', 'generation' => 3]);
    dv01ExpectFailure(fn () => $reconnect->execute(new ReconnectWhatsAppDTO(3)), Failure::OUTCOME_UNKNOWN);
    expect($reconnect->execute(new ReconnectWhatsAppDTO(4)))->toBe(['state' => 'CONNECTING', 'generation' => 5]);
});

it('maps a known rejection without leaving a blocking pending attempt', function () {
    ($this->seedAssistant)();
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 3));
    $this->client->shouldReceive('reconnect')->once()->ordered()->andThrow(new RemoteFailure(RemoteFailure::RATE_LIMITED, DV01_CORRELATION));
    $this->client->shouldReceive('status')->once()->ordered()->andReturn(dv01Response('DISCONNECTED', 3));
    $this->client->shouldReceive('reconnect')->once()->ordered()->andReturn(dv01Lifecycle('CONNECTING', 4));
    $action = $this->app->make(ReconnectWhatsAppAction::class);
    $dto = new ReconnectWhatsAppDTO(3);

    dv01ExpectFailure(fn () => $action->execute($dto), RemoteFailure::RATE_LIMITED, DV01_CORRELATION);
    expect($action->execute($dto))->toBe(['state' => 'CONNECTING', 'generation' => 4]);
});

it('fails closed when the configured lifecycle directory cannot be used', function () {
    ($this->seedAssistant)();
    File::ensureDirectoryExists($this->testPath);
    File::put($this->testPath.'/not-a-directory', '');
    config(['gateway.lifecycle_path' => $this->testPath.'/not-a-directory']);
    dv01ExpectFailure(fn () => $this->app->make(DisconnectWhatsAppAction::class)->execute(new DisconnectWhatsAppDTO(2)), Failure::COORDINATION_UNAVAILABLE);
});

it('fails closed for a corrupt pending marker instead of issuing a QR POST', function () {
    ($this->seedAssistant)();
    $scope = hash('sha256', DV01_PROJECT."\0".DV01_ACCOUNT);
    $lock = $this->app->make(GatewayLifecycleLock::class);
    $lock->synchronized(function () use ($scope): void {
        File::put(config('gateway.lifecycle_path').'/'.$scope.'.json', '{invalid');
    });

    dv01ExpectFailure(fn () => $this->app->make(ShowWhatsAppQrAction::class)->execute(), Failure::COORDINATION_UNAVAILABLE);
});
