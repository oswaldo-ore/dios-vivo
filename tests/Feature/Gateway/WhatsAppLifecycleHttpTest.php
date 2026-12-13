<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Concerns\SeedsRoles;

uses(RefreshDatabase::class, SeedsRoles::class);

const WHATSAPP_TEST_BASE = 'https://gateway.example.test/api/v1/projects/test-project/channels/accounts';
const WHATSAPP_TEST_ACCOUNT = '8f8b2d3f-e10a-4cd6-99cd-f1f6bbba1dc1';
const WHATSAPP_TEST_CSRF = 'csrf-token-for-gateway-feature';

function whatsAppGatewayUrl(string $operation): string
{
    return WHATSAPP_TEST_BASE.'/'.WHATSAPP_TEST_ACCOUNT.'/'.$operation;
}

function whatsAppGatewayScope(): array
{
    return [
        'projectId' => 'private-gateway-project-id',
        'channelAccountId' => WHATSAPP_TEST_ACCOUNT,
    ];
}

function whatsAppTestIntegration(bool $selected = true): GatewayIntegration
{
    return GatewayIntegration::query()->create([
        'project_key' => 'test-project',
        'provider' => $selected ? 'evolution' : null,
        'gateway_project_id' => $selected ? whatsAppGatewayScope()['projectId'] : null,
        'gateway_account_id' => $selected ? WHATSAPP_TEST_ACCOUNT : null,
        'admin_bearer' => 'synthetic-project-admin-bearer',
    ]);
}

beforeEach(function (): void {
    $this->seedRoles();
    $this->admin = $this->createAdminUser()->refresh();
    $this->lifecyclePath = storage_path('framework/testing/whatsapp-http-'.Str::uuid());
    config([
        'gateway.origin' => 'https://gateway.example.test',
        'gateway.allowed_hosts' => ['gateway.example.test'],
        'gateway.allowed_ips' => ['192.0.2.17'],
        'gateway.lifecycle_path' => $this->lifecyclePath,
    ]);

    $this->app->instance(VerifyCsrfToken::class, new class($this->app, $this->app['encrypter']) extends VerifyCsrfToken
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    });

    Http::preventStrayRequests();
});

afterEach(function (): void {
    File::deleteDirectory($this->lifecyclePath);
});

it('checks the enabled administrator role for every lifecycle endpoint', function (string $method, string $route): void {
    Http::fake([]);
    $this->admin->forceFill(['is_enabled' => false])->save();

    $this->actingAs($this->admin)
        ->withSession(['_token' => WHATSAPP_TEST_CSRF, 'auth.password_confirmed_at' => time()])
        ->json($method, route('admin.gateway.whatsapp.'.$route), [], ['X-CSRF-TOKEN' => WHATSAPP_TEST_CSRF])
        ->assertForbidden();

    Http::assertNothingSent();
})->with([
    ['POST', 'start'],
    ['GET', 'status'],
    ['POST', 'qr'],
    ['POST', 'qr.renew'],
    ['POST', 'disconnect'],
    ['POST', 'reconnect'],
]);

it('rejects mutations with a missing or invalid CSRF token', function (string $route, array $headers): void {
    Http::fake([]);

    $this->actingAs($this->admin)
        ->withSession(['_token' => WHATSAPP_TEST_CSRF, 'auth.password_confirmed_at' => time()])
        ->postJson(route('admin.gateway.whatsapp.'.$route), [], $headers)
        ->assertStatus(419);

    Http::assertNothingSent();
})->with(['start', 'qr', 'qr.renew', 'disconnect', 'reconnect'])
    ->with(['missing' => [[]], 'wrong' => [['X-CSRF-TOKEN' => 'invalid-token']]]);

it('requires recent password confirmation and a separate explicit confirmation for connect state changes', function (string $operation): void {
    Http::fake([]);
    $route = route('admin.gateway.whatsapp.'.$operation);
    $csrf = ['X-CSRF-TOKEN' => WHATSAPP_TEST_CSRF];

    $this->actingAs($this->admin)
        ->withSession(['_token' => WHATSAPP_TEST_CSRF, 'auth.password_confirmed_at' => time() - 361])
        ->postJson($route, ['confirmed' => true, 'expected_generation' => 1], $csrf)
        ->assertStatus(423)
        ->assertSessionHas('url.intended', route('admin.gateway.whatsapp.index'));

    $this->withSession(['auth.password_confirmed_at' => time()])
        ->postJson($route, ['expected_generation' => 1], $csrf)
        ->assertUnprocessable()
        ->assertExactJson(['code' => 'invalid_request']);

    Http::assertNothingSent();
})->with(['disconnect', 'reconnect']);

it('never uses browser-supplied Gateway scope or includes a rejected phone in the response', function (): void {
    Http::fake([]);
    whatsAppTestIntegration(false);

    $response = $this->actingAs($this->admin)
        ->withSession(['_token' => WHATSAPP_TEST_CSRF])
        ->postJson(route('admin.gateway.whatsapp.start'), [
            'provider' => 'evolution',
            'project_key' => 'browser-overridden-project',
            'phone_e164' => '+123',
        ], ['X-CSRF-TOKEN' => WHATSAPP_TEST_CSRF]);

    $response->assertUnprocessable()->assertExactJson(['code' => 'invalid_request']);
    $response->assertDontSee('+123');
    Http::assertNothingSent();
});

it('rejects unsupported or missing providers and browser-supplied infrastructure before calling Gateway', function (array $input): void {
    Http::fake([]);
    $integration = whatsAppTestIntegration(false);

    $this->actingAs($this->admin)
        ->withSession(['_token' => WHATSAPP_TEST_CSRF])
        ->postJson(route('admin.gateway.whatsapp.start'), ['phone_e164' => '+12025550123', ...$input], [
            'X-CSRF-TOKEN' => WHATSAPP_TEST_CSRF,
        ])
        ->assertUnprocessable()
        ->assertExactJson(['code' => 'invalid_request']);

    expect($integration->refresh()->assistant_creation_key)->toBeNull()
        ->and($integration->provider)->toBeNull();
    Http::assertNothingSent();
})->with([
    'missing provider' => [[]],
    'unsupported provider' => [['provider' => 'meta']],
    'legacy server ID' => [['provider' => 'evolution', 'serverId' => 'browser-overridden-server']],
    'account scope' => [['provider' => 'evolution', 'account_id' => 'browser-overridden-account']],
]);

it('starts one assistant using stored Gateway scope and discovers provider and method on the next status poll', function (): void {
    $integration = whatsAppTestIntegration(false);
    $created = whatsAppGatewayScope() + [
        'provider' => 'evolution',
        'connectionMethod' => 'qr',
        'status' => 'CONNECTING',
        'connectionGeneration' => 1,
    ];
    Http::fake([
        WHATSAPP_TEST_BASE => Http::response($created, 201),
        whatsAppGatewayUrl('status') => Http::response(whatsAppGatewayScope() + [
            'connectionGeneration' => 1,
            'status' => 'CONNECTING',
            'provider' => 'evolution',
            'connectionMethod' => 'pairing_code',
        ]),
    ]);

    $this->actingAs($this->admin)
        ->withSession(['_token' => WHATSAPP_TEST_CSRF])
        ->postJson(route('admin.gateway.whatsapp.start'), ['provider' => 'evolution', 'phone_e164' => '+12025550123'], ['X-CSRF-TOKEN' => WHATSAPP_TEST_CSRF])
        ->assertOk()
        ->assertExactJson(['data' => ['state' => 'CONNECTING', 'generation' => 1, 'provider' => 'evolution', 'connection_method' => 'qr']])
        ->assertDontSee(['+12025550123', 'synthetic-project-admin-bearer', WHATSAPP_TEST_ACCOUNT]);

    $integration->refresh();
    expect($integration->gateway_account_id)->toBe(WHATSAPP_TEST_ACCOUNT)
        ->and($integration->provider)->toBe('evolution')
        ->and(Str::isUuid($integration->assistant_creation_key))->toBeTrue();
    Http::assertSent(fn (Request $request) => $request->url() === WHATSAPP_TEST_BASE
        && $request->hasHeader('Idempotency-Key', $integration->assistant_creation_key)
        && $request->data() === ['provider' => 'evolution', 'phoneE164' => '+12025550123']);
    Http::assertSentCount(1);

    $this->getJson(route('admin.gateway.whatsapp.status'))
        ->assertOk()
        ->assertExactJson(['data' => ['state' => 'CONNECTING', 'generation' => 1, 'provider' => 'evolution', 'connection_method' => 'pairing_code']]);
});

it('returns a transient PNG and no opaque Gateway fields for QR and renewal', function (string $route, string $operation): void {
    whatsAppTestIntegration();
    Http::fake([
        whatsAppGatewayUrl($operation) => Http::response(whatsAppGatewayScope() + [
            'status' => 'CONNECTING',
            'qr' => 'synthetic,opaque,pairing,payload',
            'expiresAt' => null,
        ], 200, ['Cache-Control' => 'no-store']),
    ]);

    $response = $this->actingAs($this->admin)
        ->withSession(['_token' => WHATSAPP_TEST_CSRF])
        ->postJson(route('admin.gateway.whatsapp.'.$route), [], ['X-CSRF-TOKEN' => WHATSAPP_TEST_CSRF])
        ->assertOk()
        ->assertJsonPath('data.state', 'CONNECTING')
        ->assertJsonMissingPath('data.qr')
        ->assertDontSee(['synthetic,opaque,pairing,payload', WHATSAPP_TEST_ACCOUNT, 'private-gateway-instance-name']);

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    expect($response->json('data.image'))->toStartWith('data:image/png;base64,iVBORw0KGgo');
    Http::assertSentCount(1);
})->with([
    'show' => ['qr', 'qr'],
    'renew' => ['qr.renew', 'qr/renew'],
]);

it('redacts an invalid remote QR even when application debug is enabled', function (): void {
    whatsAppTestIntegration();
    config(['app.debug' => true]);
    Http::fake([
        whatsAppGatewayUrl('qr') => Http::response(whatsAppGatewayScope() + [
            'status' => 'CONNECTING',
            'qr' => 'data:image/svg+xml;base64,private-invalid-qr',
            'expiresAt' => null,
        ], 200, ['Cache-Control' => 'no-store']),
    ]);

    $response = $this->actingAs($this->admin)
        ->withSession(['_token' => WHATSAPP_TEST_CSRF])
        ->postJson(route('admin.gateway.whatsapp.qr'), [], ['X-CSRF-TOKEN' => WHATSAPP_TEST_CSRF])
        ->assertStatus(502)
        ->assertExactJson(['code' => 'gateway_invalid_response', 'correlation_id' => null])
        ->assertDontSee('private-invalid-qr');

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('disconnects and reconnects after valid confirmations and returns only the authoritative state', function (
    string $operation, string $initialState, string $targetState,
): void {
    whatsAppTestIntegration();
    $state = $initialState;
    $generation = 1;
    Http::fake([
        whatsAppGatewayUrl('status') => function () use (&$state, &$generation) {
            return Http::response(whatsAppGatewayScope() + [
                'connectionGeneration' => $generation,
                'status' => $state,
                'provider' => 'evolution',
                'connectionMethod' => 'qr',
            ]);
        },
        whatsAppGatewayUrl($operation) => function () use (&$state, &$generation, $targetState) {
            $state = $targetState;

            return Http::response(whatsAppGatewayScope() + [
                'connectionGeneration' => ++$generation,
                'status' => $state,
            ]);
        },
    ]);

    $this->actingAs($this->admin)
        ->withSession(['_token' => WHATSAPP_TEST_CSRF, 'auth.password_confirmed_at' => time()])
        ->postJson(route('admin.gateway.whatsapp.'.$operation), [
            'confirmed' => true, 'expected_generation' => 1,
        ], ['X-CSRF-TOKEN' => WHATSAPP_TEST_CSRF])
        ->assertOk()
        ->assertExactJson(['data' => ['state' => $targetState, 'generation' => 2]]);
})->with([
    ['disconnect', 'CONNECTED', 'DISCONNECTED'],
    ['reconnect', 'DISCONNECTED', 'CONNECTING'],
]);
