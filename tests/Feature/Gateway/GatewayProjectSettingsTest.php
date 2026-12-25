<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

const SETTINGS_API = 'https://gateway.example.test/api/v1';
const SETTINGS_PROJECT_TOKEN = 'synthetic-settings-project-token-0123456789abcdef';
const SETTINGS_TECHNICAL_TOKEN = 'synthetic-technical-only-secret';
const SETTINGS_CSRF = 'synthetic-gateway-settings-csrf';

beforeEach(function (): void {
    $this->admin = (new User)->forceFill(['id' => 1, 'name' => 'Test Administrator', 'rol_id' => 1, 'is_enabled' => true]);
    $this->mock(GatewayIntegrationRepositoryInterface::class)
        ->allows('configurationState')->andReturn(['configured' => false, 'account_selected' => false]);
    DB::connection()->beforeExecuting(static fn () => throw new LogicException('Settings tests must not use local storage.'));
    config([
        'gateway.origin' => 'https://gateway.example.test',
        'gateway.allowed_hosts' => ['gateway.example.test'],
        'gateway.allowed_ips' => ['192.0.2.17'],
        'gateway.project_token' => SETTINGS_PROJECT_TOKEN,
    ]);
    // Tests\CreatesApplication fails on unmatched requests even if production catches transport errors.

    $this->app->instance(VerifyCsrfToken::class, new class($this->app, $this->app['encrypter']) extends VerifyCsrfToken
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    });
});

it('reads only MCP settings when the MCP tab is selected', function () {
    Http::fake([
        SETTINGS_API.'/mcp/connections' => Http::response([
            'url' => null, 'credentialConfigured' => false, 'technicalCredential' => SETTINGS_TECHNICAL_TOKEN,
        ], 200, ['ETag' => '"mcp-1"']),
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.gateway.whatsapp.index', ['tab' => 'mcp']))
        ->assertOk()
        ->assertViewHas('panel', ['configured' => false, 'account_selected' => false, 'tab' => 'mcp', 'state' => 'UNKNOWN'])
        ->assertViewHas('settings', ['mcp' => ['url' => null, 'credentialConfigured' => false, 'etag' => '"mcp-1"']])
        ->assertSee('id="kt_content_container" class="container-fluid"', false)
        ->assertSee('Servidor MCP')->assertSee('¿Qué es MCP?')
        ->assertSee('/mcp/dios-vivo')->assertSee('Streamable HTTP')->assertSee('2025-11-25')
        ->assertSee('X-Gateway-MCP-Token')->assertSee('Authorization: Bearer')
        ->assertSee('list_categories')->assertSee('create_category')->assertSee('get_balance')
        ->assertSee('list_movements')->assertSee('register_movements')
        ->assertSee('Clientes compatibles')->assertSee('Estado del servicio')
        ->assertDontSee('name="url"', false)->assertDontSee('name="technical_credential"', false)
        ->assertDontSee(SETTINGS_TECHNICAL_TOKEN)->assertDontSee(SETTINGS_PROJECT_TOKEN);
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === SETTINGS_API.'/mcp/connections'
        && $request->method() === 'GET'
        && $request->hasHeader('Authorization', 'Bearer '.SETTINGS_PROJECT_TOKEN)
        && Str::isUuid($request->header('X-Correlation-ID')[0] ?? '')
        && $request->body() === '');
});

it('opens WhatsApp for a removed tab in an old link or session without reading removed settings', function (string $tab) {
    $this->actingAs($this->admin);
    foreach ([$tab, null] as $requestedTab) {
        $this->withSession(['gateway_settings_tab' => $tab])
            ->get(route('admin.gateway.whatsapp.index', ['tab' => $requestedTab]))
            ->assertOk()
            ->assertViewHas('panel', fn (array $panel): bool => $panel['tab'] === 'whatsapp');
    }
    Http::assertNothingSent();
})->with(['login', 'catalog', 'agent']);

it('rejects invalid tab values without sending a Gateway request', function () {
    $this->actingAs($this->admin)->getJson(route('admin.gateway.whatsapp.index', ['tab' => 'unknown']))
        ->assertUnprocessable()->assertJsonValidationErrors('tab');
    Http::assertNothingSent();
});

it('keeps server information visible when Gateway MCP settings are unavailable', function (string $body, string $etag, int $status = 200) {
    Http::fake([
        SETTINGS_API.'/mcp/connections' => Http::response($body, $status, [
            'ETag' => $etag, 'Content-Type' => 'application/json',
        ]),
    ]);

    $this->actingAs($this->admin)->get(route('admin.gateway.whatsapp.index', ['tab' => 'mcp']))
        ->assertOk()->assertViewHas('settings', ['mcp' => null])
        ->assertSee('Información del servidor')
        ->assertSee('Esta pantalla no verifica la disponibilidad del servidor MCP ni el estado de conexión de un cliente.')
        ->assertDontSee('Configuración MCP no disponible.')
        ->assertDontSee('name="technical_credential"', false);
    Http::assertSentCount(1);
})->with([
    'invalid JSON' => ['invalid JSON', '"mcp-3"'],
    'weak revision' => ['{"url":null,"credentialConfigured":false}', 'W/"mcp-3"'],
    'unauthorized' => ['{}', '"mcp-3"', 401],
    'unavailable' => ['{}', '"mcp-3"', 503],
]);

it('writes the exact allowed MCP payload once without asking the administrator to confirm their password', function (array $fields, array $wire, array $saved) {
    Http::fake([SETTINGS_API.'/mcp/connections' => Http::response($saved, 200, ['ETag' => '"mcp-18"'])]);

    $response = $this->actingAs($this->admin)
        ->withSession(['_token' => SETTINGS_CSRF])
        ->post(route('admin.gateway.settings.mcp.update'), [
            '_method' => 'PUT', '_token' => SETTINGS_CSRF, 'etag' => '"mcp-17"', ...$fields,
        ])
        ->assertStatus(303)
        ->assertRedirect(route('admin.gateway.whatsapp.index'))
        ->assertSessionHas('gateway_settings_status', 'saved')
        ->assertSessionHas('gateway_settings_tab', 'mcp')
        ->assertSessionMissing('_old_input');

    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === SETTINGS_API.'/mcp/connections'
        && $request->method() === 'PUT'
        && $request->hasHeader('If-Match', '"mcp-17"')
        && $request->hasHeader('Authorization', 'Bearer '.SETTINGS_PROJECT_TOKEN)
        && $request->data() === $wire);
})->with([
    'mcp credential only' => [['url' => '', 'technical_credential' => SETTINGS_TECHNICAL_TOKEN],
        ['technicalCredential' => SETTINGS_TECHNICAL_TOKEN], ['url' => 'https://example.test/mcp', 'credentialConfigured' => true]],
    'mcp token68 at byte limit' => [
        ['technical_credential' => str_repeat('a', 8182).'-._~+/Ab=='],
        ['technicalCredential' => str_repeat('a', 8182).'-._~+/Ab=='],
        ['url' => 'https://example.test/mcp', 'credentialConfigured' => true],
    ],
    'mcp url only' => [['url' => 'https://example.test/mcp', 'technical_credential' => ''],
        ['url' => 'https://example.test/mcp'], ['url' => 'https://example.test/mcp', 'credentialConfigured' => false]],
]);

it('keeps client configuration out of the server tab after an existing write redirects', function () {
    $savedConfig = ['url' => 'https://example.test/mcp/dios-vivo', 'credentialConfigured' => false];
    Http::fake([
        SETTINGS_API.'/mcp/connections' => Http::sequence()
            ->push($savedConfig, 200, ['ETag' => '"mcp-2"'])
            ->push($savedConfig, 200, ['ETag' => '"mcp-2"']),
    ]);

    $this->actingAs($this->admin)
        ->withSession(['_token' => SETTINGS_CSRF, 'auth.password_confirmed_at' => time()])
        ->put(route('admin.gateway.settings.mcp.update'), [
            '_token' => SETTINGS_CSRF, 'etag' => '"mcp-1"', 'url' => $savedConfig['url'],
        ])->assertStatus(303)->assertRedirect(route('admin.gateway.whatsapp.index'))
        ->assertSessionHas('gateway_settings_status', 'saved');
    $this->get(route('admin.gateway.whatsapp.index'))->assertOk()
        ->assertSee('Información del servidor')
        ->assertDontSee('Configuración guardada.')
        ->assertDontSee('name="etag"', false)
        ->assertDontSee('https://example.test/mcp/dios-vivo');

    Http::assertSentCount(2);
    expect(Http::recorded(fn (Request $request): bool => $request->method() === 'PUT'))->toHaveCount(1);
});

it('redirects stale or rejected changes with fixed feedback, no replay and no secret in flash or logs', function (int $status, string $feedback) {
    $logs = [];
    Log::listen(static function (MessageLogged $event) use (&$logs): void {
        $logs[] = [$event->message, $event->context];
    });
    Http::fake([SETTINGS_API.'/mcp/connections' => Http::response(
        ['detail' => SETTINGS_TECHNICAL_TOKEN], $status, ['X-Correlation-ID' => 'opaque-upstream-value'],
    )]);

    $response = $this->actingAs($this->admin)
        ->withSession(['_token' => SETTINGS_CSRF, 'auth.password_confirmed_at' => time()])
        ->put(route('admin.gateway.settings.mcp.update'), [
            '_token' => SETTINGS_CSRF, 'etag' => '"mcp-1"', 'technical_credential' => SETTINGS_TECHNICAL_TOKEN,
        ])
        ->assertStatus(303)
        ->assertRedirect(route('admin.gateway.whatsapp.index'))
        ->assertSessionHas('gateway_settings_status', $feedback)
        ->assertSessionMissing('_old_input')
        ->assertHeaderMissing('X-Correlation-ID')
        ->assertDontSee(SETTINGS_TECHNICAL_TOKEN);
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue()
        ->and(json_encode(session()->all()))->not->toContain(SETTINGS_TECHNICAL_TOKEN, 'opaque-upstream-value')
        ->and(json_encode($logs))->not->toContain(SETTINGS_TECHNICAL_TOKEN, SETTINGS_PROJECT_TOKEN, 'opaque-upstream-value');
    Http::assertSentCount(1);
})->with([[412, 'conflict'], [400, 'invalid'], [503, 'unavailable']]);

it('reloads the current revision after a stale write and does not replay or repopulate the submitted credential', function () {
    Http::fake([
        SETTINGS_API.'/mcp/connections' => Http::sequence()
            ->push(['detail' => SETTINGS_TECHNICAL_TOKEN], 412)
            ->push(['url' => 'https://example.test/new-mcp', 'credentialConfigured' => true], 200, ['ETag' => '"mcp-9"']),
    ]);

    $this->actingAs($this->admin)
        ->withSession(['_token' => SETTINGS_CSRF, 'auth.password_confirmed_at' => time()])
        ->put(route('admin.gateway.settings.mcp.update'), [
            '_token' => SETTINGS_CSRF, 'etag' => '"mcp-8"', 'technical_credential' => SETTINGS_TECHNICAL_TOKEN,
        ])->assertStatus(303)->assertRedirect(route('admin.gateway.whatsapp.index'))
        ->assertSessionHas('gateway_settings_status', 'conflict');

    $response = $this->get(route('admin.gateway.whatsapp.index'))->assertOk()
        ->assertSee('Información del servidor')
        ->assertDontSee('Revisa los valores actuales y vuelve a intentarlo.')
        ->assertDontSee('name="etag"', false)
        ->assertDontSee('https://example.test/new-mcp')
        ->assertDontSee(SETTINGS_TECHNICAL_TOKEN);
    expect($response->viewData('settings')['mcp'])->toBe([
        'url' => 'https://example.test/new-mcp', 'credentialConfigured' => true, 'etag' => '"mcp-9"',
    ])->and($response->viewData('settings'))->not->toHaveKey('catalog');

    Http::assertSentCount(2);
    expect(Http::recorded(fn (Request $request): bool => $request->method() === 'PUT'))->toHaveCount(1);
});

it('rejects unknown fields and invalid versions before sending the credential', function (array $input) {
    $this->actingAs($this->admin)
        ->withSession(['_token' => SETTINGS_CSRF, 'auth.password_confirmed_at' => time()])
        ->put(route('admin.gateway.settings.mcp.update'), [
            '_token' => SETTINGS_CSRF, 'technical_credential' => SETTINGS_TECHNICAL_TOKEN, ...$input,
        ])
        ->assertStatus(303)
        ->assertRedirect(route('admin.gateway.whatsapp.index'))
        ->assertSessionHas('gateway_settings_status', 'invalid')
        ->assertSessionMissing('_old_input')
        ->assertDontSee(SETTINGS_TECHNICAL_TOKEN);
    Http::assertNothingSent();
})->with([
    'missing version' => [[]],
    'weak version' => [['etag' => 'W/"mcp-1"']],
    'wrong section' => [['etag' => '"agent-1"']],
    'unsupported field' => [['etag' => '"mcp-1"', 'model' => 'unexpected']],
]);

it('rejects invalid technical credentials without trimming, silently omitting or flashing them', function (string $credential) {
    $this->actingAs($this->admin)
        ->withSession(['_token' => SETTINGS_CSRF, 'auth.password_confirmed_at' => time()])
        ->post(route('admin.gateway.settings.mcp.update'), [
            '_method' => 'PUT',
            '_token' => SETTINGS_CSRF,
            'etag' => '"mcp-1"',
            'url' => 'https://example.test/mcp',
            'technical_credential' => $credential,
        ])->assertStatus(303)
        ->assertRedirect(route('admin.gateway.whatsapp.index'))
        ->assertSessionHas('gateway_settings_status', 'invalid')
        ->assertSessionMissing('_old_input')
        ->assertDontSee(SETTINGS_TECHNICAL_TOKEN);
    expect(json_encode(session()->all()))->not->toContain(SETTINGS_TECHNICAL_TOKEN);
    Http::assertNothingSent();
})->with([
    'leading space' => [' '.SETTINGS_TECHNICAL_TOKEN],
    'trailing tab and newline' => [SETTINGS_TECHNICAL_TOKEN."\t\n"],
    'internal whitespace' => [SETTINGS_TECHNICAL_TOKEN.' internal'],
    'whitespace only' => [" \t "],
    'pipe' => [SETTINGS_TECHNICAL_TOKEN.'|token'],
    'comma' => [SETTINGS_TECHNICAL_TOKEN.',token'],
    'embedded padding' => [SETTINGS_TECHNICAL_TOKEN.'=token'],
    'over 8192 bytes' => [SETTINGS_TECHNICAL_TOKEN.str_repeat('a', 8193 - strlen(SETTINGS_TECHNICAL_TOKEN))],
]);

it('requires authentication, enabled administration and CSRF for MCP settings writes', function () {
    $url = route('admin.gateway.settings.mcp.update');
    $this->withSession(['_token' => SETTINGS_CSRF])->put($url, ['_token' => SETTINGS_CSRF])->assertRedirect(route('login'));
    $this->admin->forceFill(['is_enabled' => false]);
    $denied = $this->actingAs($this->admin)->put($url, ['_token' => SETTINGS_CSRF])->assertForbidden();
    expect($denied->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    $this->admin->forceFill(['is_enabled' => true]);
    $this->actingAs($this->admin)->put($url)->assertStatus(419);
    Http::assertNothingSent();
});

it('does not expose former panel write routes or the delegated login handoff', function () {
    $this->actingAs($this->admin);
    foreach (['login', 'agent'] as $section) {
        $this->putJson('/admin/gateway/settings/'.$section)->assertNotFound();
    }

    $this->getJson('/gateway/link')->assertNotFound();
    $this->postJson('/gateway/login')->assertNotFound();
    Http::assertNothingSent();
});
