<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Modules\Gateway\Application\Contracts\GatewayLifecycleLock;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Concerns\SeedsRoles;
use Tests\Support\InMemoryGatewayLifecycleLock;

uses(RefreshDatabase::class, SeedsRoles::class);

const WHATSAPP_TEST_BASE = 'https://gateway.example.test/api/v1';
const WHATSAPP_TEST_PROJECT = 'private-gateway-project-id';
const WHATSAPP_TEST_ACCOUNT = '8f8b2d3f-e10a-4cd6-99cd-f1f6bbba1dc1';
const WHATSAPP_TEST_CSRF = 'csrf-token-for-gateway-feature';
const WHATSAPP_TEST_TOKEN = 'synthetic-dios-vivo-project-token-32chars';

function whatsAppGatewayUrl(string $suffix = ''): string
{
    return WHATSAPP_TEST_BASE.'/whatsapp/account'.$suffix;
}

function whatsAppAccount(string $state, string $id = WHATSAPP_TEST_ACCOUNT): array
{
    return ['data' => ['id' => $id, 'status' => $state, 'phoneE164' => '+12025550123']];
}

function whatsAppTestIntegration(bool $selected = true): GatewayIntegration
{
    return GatewayIntegration::query()->create([
        'provider' => $selected ? 'evolution' : null,
        'gateway_project_id' => $selected ? WHATSAPP_TEST_PROJECT : null,
        'gateway_account_id' => $selected ? WHATSAPP_TEST_ACCOUNT : null,
    ]);
}

beforeEach(function (): void {
    $this->seedRoles();
    $this->admin = $this->createAdminUser()->refresh();
    $this->csrf = ['X-CSRF-TOKEN' => WHATSAPP_TEST_CSRF];
    config([
        'gateway.origin' => 'https://gateway.example.test',
        'gateway.project_token' => WHATSAPP_TEST_TOKEN,
        'gateway.allowed_hosts' => ['gateway.example.test'],
        'gateway.allowed_ips' => ['192.0.2.17'],
    ]);
    $this->instance(GatewayLifecycleLock::class, new InMemoryGatewayLifecycleLock);

    $this->app->instance(VerifyCsrfToken::class, new class($this->app, $this->app['encrypter']) extends VerifyCsrfToken
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    });

    Http::preventStrayRequests();
});

it('checks the enabled administrator role for every lifecycle endpoint', function (string $method, string $route): void {
    Http::fake([]);
    $this->admin->forceFill(['is_enabled' => false])->save();

    $this->actingAs($this->admin)
        ->withSession(['_token' => WHATSAPP_TEST_CSRF, 'auth.password_confirmed_at' => time()])
        ->json($method, route('admin.gateway.whatsapp.'.$route), [], $this->csrf)
        ->assertForbidden();

    Http::assertNothingSent();
})->with([
    ['POST', 'start'], ['GET', 'status'], ['POST', 'qr'], ['POST', 'disconnect'], ['POST', 'reconnect'],
]);

it('rejects mutations with a missing or invalid CSRF token', function (string $route, array $headers): void {
    Http::fake([]);

    $this->actingAs($this->admin)
        ->withSession(['_token' => WHATSAPP_TEST_CSRF, 'auth.password_confirmed_at' => time()])
        ->postJson(route('admin.gateway.whatsapp.'.$route), [], $headers)
        ->assertStatus(419);

    Http::assertNothingSent();
})->with(['start', 'qr', 'disconnect', 'reconnect'])
    ->with(['missing' => [[]], 'wrong' => [['X-CSRF-TOKEN' => 'invalid-token']]]);

it('requires recent password confirmation and separate explicit confirmation', function (string $operation): void {
    Http::fake([]);
    $route = route('admin.gateway.whatsapp.'.$operation);
    $this->actingAs($this->admin)
        ->withSession(['_token' => WHATSAPP_TEST_CSRF, 'auth.password_confirmed_at' => time() - 361])
        ->postJson($route, ['confirmed' => true], $this->csrf)
        ->assertStatus(423)
        ->assertSessionHas('url.intended', route('admin.gateway.whatsapp.index'));

    $this->withSession(['auth.password_confirmed_at' => time()])
        ->postJson($route, [], $this->csrf)
        ->assertUnprocessable()
        ->assertExactJson(['code' => 'invalid_request']);
    $this->postJson($route, ['confirmed' => true, 'expected_generation' => 1], $this->csrf)
        ->assertUnprocessable()
        ->assertExactJson(['code' => 'invalid_request']);

    Http::assertNothingSent();
})->with(['disconnect', 'reconnect']);

it('rejects browser-supplied legacy fields without forwarding or echoing them', function (array $input): void {
    Http::fake([]);
    $integration = whatsAppTestIntegration(false);

    $this->actingAs($this->admin)->withSession(['_token' => WHATSAPP_TEST_CSRF])
        ->postJson(route('admin.gateway.whatsapp.start'), $input, $this->csrf)
        ->assertUnprocessable()
        ->assertExactJson(['code' => 'invalid_request']);

    expect($integration->refresh()->assistant_creation_key)->toBeNull()
        ->and($integration->provider)->toBeNull();
    Http::assertNothingSent();
})->with([
    [['phone_e164' => '+12025550123']], [['provider' => 'evolution']],
    [['project_key' => 'untrusted']], [['account_id' => 'untrusted']], [['serverId' => 'untrusted']],
]);

it('starts one assistant from empty input after identity and absence checks, then returns observed status', function (): void {
    $integration = whatsAppTestIntegration(false);
    Http::fake(fn (Request $request) => match ($request->url()) {
        WHATSAPP_TEST_BASE.'/integration/project' => Http::response(['id' => WHATSAPP_TEST_PROJECT]),
        whatsAppGatewayUrl() => Http::response([], 404),
        whatsAppGatewayUrl('s') => Http::response(whatsAppAccount('PROVISIONING'), 201),
        whatsAppGatewayUrl('/status') => Http::response(whatsAppAccount('CONNECTING')),
        default => throw new LogicException('Unexpected URL'),
    });

    $this->actingAs($this->admin)->withSession(['_token' => WHATSAPP_TEST_CSRF])
        ->postJson(route('admin.gateway.whatsapp.start'), [], $this->csrf)
        ->assertOk()
        ->assertExactJson(['data' => ['state' => 'PROVISIONING']]);
    $this->getJson(route('admin.gateway.whatsapp.status'))
        ->assertOk()
        ->assertExactJson(['data' => ['state' => 'CONNECTING', 'pending' => null]]);

    expect($integration->refresh()->gateway_account_id)->toBe(WHATSAPP_TEST_ACCOUNT)
        ->and($integration->gateway_project_id)->toBe(WHATSAPP_TEST_PROJECT)
        ->and(Str::isUuid($integration->assistant_creation_key))->toBeTrue();
    Http::assertSent(fn (Request $request) => $request->url() === whatsAppGatewayUrl('s')
        && $request->method() === 'POST' && $request->body() === ''
        && !$request->hasHeader('Idempotency-Key') && $request->hasHeader('Authorization', 'Bearer '.WHATSAPP_TEST_TOKEN));
    Http::assertSentCount(4);
});

it('sends one scoped Gateway GET per explicit JSON status request', function (): void {
    whatsAppTestIntegration();
    Http::fake([whatsAppGatewayUrl('/status') => Http::sequence()
        ->push(whatsAppAccount('CONNECTING'))
        ->push(whatsAppAccount('CONNECTED'))
        ->push(whatsAppAccount('CONNECTED', 'foreign-account'))]);

    $this->actingAs($this->admin)->getJson(route('admin.gateway.whatsapp.status'))
        ->assertOk()->assertExactJson(['data' => ['state' => 'CONNECTING', 'pending' => null]]);
    Http::assertSentCount(1);
    $this->getJson(route('admin.gateway.whatsapp.status'))
        ->assertOk()->assertExactJson(['data' => ['state' => 'CONNECTED', 'pending' => null]]);
    Http::assertSentCount(2);
    $this->getJson(route('admin.gateway.whatsapp.status'))
        ->assertStatus(502)->assertJsonPath('code', 'gateway_invalid_response')->assertDontSee('foreign-account');
    Http::assertSentCount(3);
    Http::assertSent(fn (Request $request) => $request->url() === whatsAppGatewayUrl('/status')
        && $request->method() === 'GET' && $request->hasHeader('Authorization', 'Bearer '.WHATSAPP_TEST_TOKEN));
});

it('rejects wrong identity or status scope before any QR or mutation side effect', function (bool $wrongProject, string $route): void {
    whatsAppTestIntegration();
    Http::fake([
        WHATSAPP_TEST_BASE.'/integration/project' => Http::response(['id' => $wrongProject ? 'foreign-project' : WHATSAPP_TEST_PROJECT]),
        whatsAppGatewayUrl('/status') => Http::response(whatsAppAccount('DISCONNECTED', 'foreign-account')),
    ]);

    $this->actingAs($this->admin)->withSession(['_token' => WHATSAPP_TEST_CSRF, 'auth.password_confirmed_at' => time()])
        ->postJson(route('admin.gateway.whatsapp.'.$route), $route === 'qr' ? [] : ['confirmed' => true], $this->csrf)
        ->assertStatus(502)
        ->assertJsonPath('code', 'gateway_invalid_response')
        ->assertDontSee(['foreign-project', 'foreign-account', WHATSAPP_TEST_TOKEN]);
    Http::assertSentCount($wrongProject ? 1 : 2);
})->with([true, false])->with(['qr', 'disconnect', 'reconnect']);

it('keeps QR browser POST with CSRF and sends Gateway GET only after verified preflight', function (): void {
    whatsAppTestIntegration();
    Http::fake([
        WHATSAPP_TEST_BASE.'/integration/project' => Http::response(['id' => WHATSAPP_TEST_PROJECT]),
        whatsAppGatewayUrl('/status') => Http::response(whatsAppAccount('CONNECTING')),
        whatsAppGatewayUrl('/qr') => Http::response([
            'outcome' => 'qr_available',
            'qr' => ['code' => 'synthetic,opaque,pairing,payload', 'pairingCode' => 'not-for-admin'],
        ], 200, ['Cache-Control' => 'no-store']),
    ]);

    $response = $this->actingAs($this->admin)->withSession(['_token' => WHATSAPP_TEST_CSRF])
        ->postJson(route('admin.gateway.whatsapp.qr'), [], $this->csrf)
        ->assertOk()
        ->assertJsonPath('data.outcome', 'qr_available')
        ->assertJsonMissingPath('data.qr')
        ->assertJsonMissingPath('data.expires_at')
        ->assertDontSee(['synthetic,opaque,pairing,payload', 'not-for-admin', WHATSAPP_TEST_ACCOUNT, WHATSAPP_TEST_PROJECT]);

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->json('data.image'))->toStartWith('data:image/png;base64,iVBORw0KGgo');
    Http::assertSent(fn (Request $request) => $request->url() === whatsAppGatewayUrl('/qr') && $request->method() === 'GET');
    Http::assertSentCount(3);
});

it('redacts malformed QR and holds the pending guard even in debug mode', function (): void {
    whatsAppTestIntegration();
    config(['app.debug' => true]);
    Http::fake([
        WHATSAPP_TEST_BASE.'/integration/project' => Http::response(['id' => WHATSAPP_TEST_PROJECT]),
        whatsAppGatewayUrl('/status') => Http::response(whatsAppAccount('CONNECTING')),
        whatsAppGatewayUrl('/qr') => Http::response([
            'outcome' => 'qr_available', 'qr' => ['code' => 'data:image/svg+xml;base64,private-invalid-qr'],
        ], 200, ['Cache-Control' => 'no-store']),
    ]);

    $response = $this->actingAs($this->admin)->withSession(['_token' => WHATSAPP_TEST_CSRF])
        ->postJson(route('admin.gateway.whatsapp.qr'), [], $this->csrf)
        ->assertStatus(409)
        ->assertExactJson(['code' => 'outcome_unknown', 'correlation_id' => null])
        ->assertDontSee('private-invalid-qr');

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $this->getJson(route('admin.gateway.whatsapp.status'))->assertExactJson([
        'data' => ['state' => 'CONNECTING', 'pending' => 'qr'],
    ]);
    Http::assertSentCount(4);
});

it('returns disconnect acknowledgement separately from authoritative state', function (): void {
    whatsAppTestIntegration();
    Http::fake([
        WHATSAPP_TEST_BASE.'/integration/project' => Http::response(['id' => WHATSAPP_TEST_PROJECT]),
        whatsAppGatewayUrl('/status') => Http::sequence()
            ->push(whatsAppAccount('CONNECTED'))
            ->push(whatsAppAccount('CONNECTED'))
            ->push(whatsAppAccount('DISCONNECTED')),
        whatsAppGatewayUrl('/disconnect') => Http::response(['status' => 'disconnecting']),
    ]);

    $this->actingAs($this->admin)->withSession(['_token' => WHATSAPP_TEST_CSRF, 'auth.password_confirmed_at' => time()])
        ->postJson(route('admin.gateway.whatsapp.disconnect'), ['confirmed' => 'yes'], $this->csrf)
        ->assertOk()->assertExactJson(['data' => ['outcome' => 'disconnecting']]);

    $this->getJson(route('admin.gateway.whatsapp.status'))->assertExactJson(['data' => ['state' => 'CONNECTED', 'pending' => 'disconnect']]);
    $this->getJson(route('admin.gateway.whatsapp.status'))->assertExactJson(['data' => ['state' => 'DISCONNECTED', 'pending' => null]]);
    Http::assertSentCount(5);
});

it('returns a bounded image with a verified reconnect outcome', function (): void {
    whatsAppTestIntegration();
    Http::fake([
        WHATSAPP_TEST_BASE.'/integration/project' => Http::response(['id' => WHATSAPP_TEST_PROJECT]),
        whatsAppGatewayUrl('/status') => Http::response(whatsAppAccount('DISCONNECTED')),
        whatsAppGatewayUrl('/reconnect') => Http::response([
            'outcome' => 'qr_available', 'qr' => ['code' => 'synthetic-reconnect-qr'],
        ], 200, ['Cache-Control' => 'no-store']),
    ]);

    $response = $this->actingAs($this->admin)->withSession(['_token' => WHATSAPP_TEST_CSRF, 'auth.password_confirmed_at' => time()])
        ->postJson(route('admin.gateway.whatsapp.reconnect'), ['confirmed' => true], $this->csrf)
        ->assertOk()->assertJsonPath('data.outcome', 'qr_available')->assertJsonMissingPath('data.state')
        ->assertDontSee('synthetic-reconnect-qr');
    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->json('data.image'))->toStartWith('data:image/png;base64,iVBORw0KGgo');
    Http::assertSentCount(3);
});
