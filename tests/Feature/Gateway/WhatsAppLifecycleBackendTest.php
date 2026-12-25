<?php

declare(strict_types=1);

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException as RemoteFailure;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\Actions\DisconnectWhatsAppAction;
use App\Modules\Gateway\Application\WhatsApp\Actions\GetWhatsAppStatusAction;
use App\Modules\Gateway\Application\WhatsApp\Actions\ReconnectWhatsAppAction;
use App\Modules\Gateway\Application\WhatsApp\Actions\ShowWhatsAppQrAction;
use App\Modules\Gateway\Application\WhatsApp\Actions\StartWhatsAppConnectionAction;
use App\Modules\Gateway\Application\WhatsApp\DTOs\DisconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Application\WhatsApp\DTOs\ReconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppQrResultDTO;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

const DV01_PROJECT = 'synthetic-project-id';
const DV01_ACCOUNT = '00000000-0000-4000-8000-000000000003';
const DV01_CORRELATION = '00000000-0000-4000-8000-000000000004';

beforeEach(function () {
    // Use a disposable, already migrated database; this suite does not run DDL.
    expect(Schema::hasColumn('gateway_integrations', 'provider'))->toBeTrue();
    expect(GatewayIntegration::query()->count())->toBe(0);
    Http::preventStrayRequests();
    $this->client = Mockery::mock(GatewayAssistantClient::class);
    $this->instance(GatewayAssistantClient::class, $this->client);
    $this->seedAssistant = function (bool $selected = true, array $overrides = []): GatewayIntegration {
        $fixture = GatewayIntegration::query()->create([
            'provider' => $selected ? 'evolution' : null,
            'gateway_project_id' => $selected ? DV01_PROJECT : null,
            'gateway_account_id' => $selected ? DV01_ACCOUNT : null,
            ...$overrides,
        ]);
        $key = $fixture->getKey();
        $createdAt = $fixture->getRawOriginal('created_at');
        // Register cleanup only after this test inserted the fixture. Keep the reservation test unwrapped.
        $this->beforeApplicationDestroyed(static function () use ($fixture, $key, $createdAt): void {
            $fixture->newQuery()->whereKey($key)->where('created_at', $createdAt)->delete();
        });

        return $fixture;
    };
});

function dv01Account(string $state = 'CONNECTING'): array
{
    return ['id' => DV01_ACCOUNT, 'status' => $state, 'phoneE164' => null];
}

function dv01ExpectFailure(Closure $work, string $reason, ?string $correlationId = null): void
{
    try {
        $work();
    } catch (Failure $error) {
        expect($error->reason)->toBe($reason)
            ->and($error->correlation_id)->toBe($correlationId)
            ->and($error->getPrevious())->toBeNull()
            ->and((string) $error)->not->toContain('synthetic-bearer', 'synthetic-qr');

        return;
    }

    test()->fail('Expected a safe lifecycle failure: '.$reason);
}

function dv01ExpectObservations(Mockery\MockInterface $client, string &$state, int $count, int $readOnly = 0): void
{
    $sameScope = Mockery::on(fn (GatewayAssistantConfiguration $configuration): bool
        => $configuration->gateway_project_id === DV01_PROJECT && $configuration->gateway_account_id === DV01_ACCOUNT);
    $client->shouldReceive('projectIdentity')->with($sameScope)->times($count - $readOnly)->andReturn(['id' => DV01_PROJECT]);
    $client->shouldReceive('status')->with($sameScope)->times($count)->andReturnUsing(function () use (&$state) {
        return dv01Account($state);
    });
}

it('checks identity and discovers an existing account before reserving creation', function () {
    $integration = ($this->seedAssistant)(false);
    $this->client->shouldReceive('projectIdentity')->once()->ordered()->andReturn(['id' => DV01_PROJECT]);
    $this->client->shouldReceive('account')->once()->ordered()->andReturn(dv01Account('PROVISIONING'));

    expect(app(StartWhatsAppConnectionAction::class)->execute())->toBe(WhatsAppAccountStatus::Provisioning)
        ->and($integration->refresh()->gateway_project_id)->toBe(DV01_PROJECT)
        ->and($integration->gateway_account_id)->toBe(DV01_ACCOUNT)
        ->and($integration->assistant_creation_key)->toBeNull();
});

it('commits the project reservation before POST and reconciles a 409 without another POST', function () {
    $integration = ($this->seedAssistant)(false);
    $this->client->shouldReceive('projectIdentity')->once()->ordered()->andReturn(['id' => DV01_PROJECT]);
    $this->client->shouldReceive('account')->once()->ordered()->andThrow(new RemoteFailure(RemoteFailure::NOT_FOUND));
    $this->client->shouldReceive('create')->once()->ordered()->andReturnUsing(function (GatewayAssistantConfiguration $configuration) use ($integration) {
        expect(DB::transactionLevel())->toBe(0)
            ->and($configuration->gateway_project_id)->toBe(DV01_PROJECT)
            ->and($integration->refresh()->gateway_project_id)->toBe(DV01_PROJECT)
            ->and($integration->gateway_account_id)->toBeNull()
            ->and(Str::isUuid($integration->assistant_creation_key))->toBeTrue();

        throw new RemoteFailure(RemoteFailure::CONFLICT, DV01_CORRELATION);
    });
    $this->client->shouldReceive('account')->once()->ordered()->andReturn(dv01Account());

    expect(app(StartWhatsAppConnectionAction::class)->execute())->toBe(WhatsAppAccountStatus::Connecting)
        ->and($integration->refresh()->gateway_account_id)->toBe(DV01_ACCOUNT);
});

it('only reconciles creation after a timeout and 404 across fresh Actions', function () {
    $integration = ($this->seedAssistant)(false);
    $this->client->shouldReceive('projectIdentity')->times(3)->andReturn(['id' => DV01_PROJECT]);
    $lookups = 0;
    $this->client->shouldReceive('account')->times(4)->andReturnUsing(function () use (&$lookups) {
        if (++$lookups < 4) {
            throw new RemoteFailure(RemoteFailure::NOT_FOUND);
        }

        return dv01Account('DISCONNECTED');
    });
    $this->client->shouldReceive('create')->once()->andThrow(new RemoteFailure(RemoteFailure::UNAVAILABLE, DV01_CORRELATION));

    dv01ExpectFailure(fn () => app(StartWhatsAppConnectionAction::class)->execute(), Failure::OUTCOME_UNKNOWN, DV01_CORRELATION);
    $key = $integration->refresh()->assistant_creation_key;
    dv01ExpectFailure(fn () => app(StartWhatsAppConnectionAction::class)->execute(), Failure::OUTCOME_UNKNOWN);
    expect($integration->refresh()->assistant_creation_key)->toBe($key)
        ->and($integration->gateway_account_id)->toBeNull()
        ->and(app(StartWhatsAppConnectionAction::class)->execute())->toBe(WhatsAppAccountStatus::Disconnected)
        ->and($integration->refresh()->gateway_account_id)->toBe(DV01_ACCOUNT);
});

it('preserves an earlier reservation with no project binding and never retries creation', function () {
    $key = (string) Str::uuid();
    $integration = ($this->seedAssistant)(false, ['assistant_creation_key' => $key, 'provider' => 'evolution']);
    $this->client->shouldReceive('projectIdentity')->once()->andReturn(['id' => DV01_PROJECT]);
    $this->client->shouldReceive('account')->once()->andThrow(new RemoteFailure(RemoteFailure::NOT_FOUND));

    dv01ExpectFailure(fn () => app(StartWhatsAppConnectionAction::class)->execute(), Failure::OUTCOME_UNKNOWN);
    expect($integration->refresh()->assistant_creation_key)->toBe($key)
        ->and($integration->gateway_project_id)->toBeNull();
});

it('does not overwrite a configuration change while creation is in flight', function () {
    $integration = ($this->seedAssistant)(false);
    $this->client->shouldReceive('projectIdentity')->once()->andReturn(['id' => DV01_PROJECT]);
    $this->client->shouldReceive('account')->once()->andThrow(new RemoteFailure(RemoteFailure::NOT_FOUND));
    $this->client->shouldReceive('create')->once()->andReturnUsing(function () use ($integration) {
        $integration->forceFill(['gateway_project_id' => 'other-project'])->save();

        return dv01Account();
    });

    dv01ExpectFailure(fn () => app(StartWhatsAppConnectionAction::class)->execute(), Failure::OUTCOME_UNKNOWN);
    expect($integration->refresh()->gateway_project_id)->toBe('other-project')
        ->and($integration->gateway_account_id)->toBeNull();
});

it('keeps verified binding intact when status fails and does not provision again', function () {
    $integration = ($this->seedAssistant)();
    $this->client->shouldReceive('projectIdentity')->once()->andReturn(['id' => DV01_PROJECT]);
    $this->client->shouldReceive('status')->once()->andThrow(new RemoteFailure(RemoteFailure::UNAVAILABLE));

    dv01ExpectFailure(fn () => app(StartWhatsAppConnectionAction::class)->execute(), RemoteFailure::UNAVAILABLE);
    expect($integration->refresh()->gateway_account_id)->toBe(DV01_ACCOUNT);
});

it('reports missing configuration or selection without Gateway requests', function () {
    dv01ExpectFailure(fn () => app(StartWhatsAppConnectionAction::class)->execute(), Failure::NOT_CONFIGURED);
    ($this->seedAssistant)(false);
    dv01ExpectFailure(fn () => app(GetWhatsAppStatusAction::class)->execute(), Failure::ACCOUNT_NOT_SELECTED);
    dv01ExpectFailure(fn () => app(ShowWhatsAppQrAction::class)->execute(), Failure::ACCOUNT_NOT_SELECTED);
});

it('uses the current Gateway state after a disconnect acknowledgement', function () {
    ($this->seedAssistant)();
    $state = 'CONNECTED';
    dv01ExpectObservations($this->client, $state, 3, readOnly: 1);
    $this->client->shouldReceive('disconnect')->once()->andReturn(['status' => 'disconnecting']);

    expect(app(DisconnectWhatsAppAction::class)->execute(new DisconnectWhatsAppDTO(true)))->toBe('disconnecting')
        ->and(app(GetWhatsAppStatusAction::class)->execute())->toBe(WhatsAppAccountStatus::Connected);
    $state = 'DISCONNECTED';
    expect(app(DisconnectWhatsAppAction::class)->execute(new DisconnectWhatsAppDTO(true)))->toBe('already_disconnected');
});

it('requests an ordinary QR independently of reconnect', function () {
    ($this->seedAssistant)();
    $state = 'DISCONNECTED';
    dv01ExpectObservations($this->client, $state, 3, readOnly: 1);
    $this->client->shouldReceive('reconnect')->once()->andReturn(['outcome' => 'pending']);
    $this->client->shouldReceive('requestQr')->once()->andReturn(['outcome' => 'pending']);

    expect(app(ReconnectWhatsAppAction::class)->execute(new ReconnectWhatsAppDTO(true)))->toEqual(new WhatsAppQrResultDTO('pending', null))
        ->and(app(ShowWhatsAppQrAction::class)->execute())->toEqual(new WhatsAppQrResultDTO('pending', null));
    $state = 'CONNECTING';
    expect(app(GetWhatsAppStatusAction::class)->execute())->toBe(WhatsAppAccountStatus::Connecting);
});

it('reports an uncertain reconnect and uses verified status for the next action', function (string $reason) {
    ($this->seedAssistant)();
    $state = 'DISCONNECTED';
    dv01ExpectObservations($this->client, $state, 3, readOnly: 1);
    $this->client->shouldReceive('reconnect')->once()->andThrow(new RemoteFailure($reason, DV01_CORRELATION));

    dv01ExpectFailure(fn () => app(ReconnectWhatsAppAction::class)->execute(new ReconnectWhatsAppDTO(true)), Failure::OUTCOME_UNKNOWN, DV01_CORRELATION);
    expect(app(GetWhatsAppStatusAction::class)->execute())->toBe(WhatsAppAccountStatus::Disconnected);
    $state = 'CONNECTED';
    expect(app(ReconnectWhatsAppAction::class)->execute(new ReconnectWhatsAppDTO(true)))->toEqual(new WhatsAppQrResultDTO('already_connected', null));
})->with([RemoteFailure::UNAVAILABLE, RemoteFailure::PROVIDER_FAILURE, RemoteFailure::INVALID_RESPONSE]);

it('can request a new QR explicitly after an uncertain response and an unchanged status', function () {
    $integration = ($this->seedAssistant)();
    $before = $integration->refresh()->getAttributes();
    $state = 'CONNECTING';
    dv01ExpectObservations($this->client, $state, 3, readOnly: 1);
    $this->client->shouldReceive('requestQr')->once()->ordered()->andThrow(new RemoteFailure(RemoteFailure::UNAVAILABLE));
    $this->client->shouldReceive('requestQr')->once()->ordered()->andReturn(['outcome' => 'pending']);

    dv01ExpectFailure(fn () => app(ShowWhatsAppQrAction::class)->execute(), Failure::OUTCOME_UNKNOWN);
    expect(app(GetWhatsAppStatusAction::class)->execute())->toBe(WhatsAppAccountStatus::Connecting)
        ->and(app(ShowWhatsAppQrAction::class)->execute())->toEqual(new WhatsAppQrResultDTO('pending', null))
        ->and($integration->refresh()->getAttributes())->toEqual($before);
});

it('reports a definitive rejection without preventing further status checks', function () {
    ($this->seedAssistant)();
    $state = 'CONNECTED';
    dv01ExpectObservations($this->client, $state, 2, readOnly: 1);
    $this->client->shouldReceive('disconnect')->once()->andThrow(new RemoteFailure(RemoteFailure::UNAUTHORIZED, DV01_CORRELATION));

    dv01ExpectFailure(fn () => app(DisconnectWhatsAppAction::class)->execute(new DisconnectWhatsAppDTO(true)), RemoteFailure::UNAUTHORIZED, DV01_CORRELATION);
    expect(app(GetWhatsAppStatusAction::class)->execute())->toBe(WhatsAppAccountStatus::Connected);
});
