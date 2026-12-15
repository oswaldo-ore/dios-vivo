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

it('reads only C01 settings and distinguishes unset, empty and unavailable without suppressing WhatsApp', function () {
    Http::fake([
        SETTINGS_API.'/authentication/config' => Http::response(['loginUrl' => null], 200, ['ETag' => '"login-1"']),
        SETTINGS_API.'/mcp/connections' => Http::response([
            'url' => null, 'credentialConfigured' => false, 'technicalCredential' => SETTINGS_TECHNICAL_TOKEN,
        ], 200, ['ETag' => '"mcp-1"']),
        SETTINGS_API.'/mcp/tools' => Http::response(['status' => 'not_discovered', 'tools' => []]),
        SETTINGS_API.'/agent' => Http::response(['debug' => SETTINGS_TECHNICAL_TOKEN], 503),
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.gateway.whatsapp.index'))
        ->assertOk()
        ->assertViewHas('panel', ['configured' => false, 'account_selected' => false])
        ->assertViewHas('settings', [
            'login' => ['loginUrl' => null, 'etag' => '"login-1"'],
            'mcp' => ['url' => null, 'credentialConfigured' => false, 'etag' => '"mcp-1"'],
            'catalog' => ['status' => 'not_discovered', 'tools' => []],
            'agent' => null,
        ])->assertDontSee(SETTINGS_TECHNICAL_TOKEN)->assertDontSee(SETTINGS_PROJECT_TOKEN);
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    Http::assertSentCount(4);
    foreach (['/authentication/config', '/mcp/connections', '/mcp/tools', '/agent'] as $path) {
        Http::assertSent(fn (Request $request): bool => $request->url() === SETTINGS_API.$path
            && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer '.SETTINGS_PROJECT_TOKEN)
            && Str::isUuid($request->header('X-Correlation-ID')[0] ?? '')
            && $request->body() === '');
    }
});

it('isolates invalid ETags and invalid JSON while retaining the read-only cached schema and agent', function () {
    Http::fake([
        SETTINGS_API.'/authentication/config' => Http::response(['loginUrl' => null], 200, ['ETag' => 'W/"login-1"']),
        SETTINGS_API.'/mcp/connections' => Http::response('invalid JSON', 200, [
            'ETag' => '"mcp-3"', 'Content-Type' => 'application/json',
        ]),
        SETTINGS_API.'/mcp/tools' => Http::response(['status' => 'ready', 'tools' => [[
            'name' => 'list_categories', 'description' => null, 'inputSchema' => (object) [], 'executionKey' => 'not-public',
        ]]]),
        SETTINGS_API.'/agent' => Http::response([
            'name' => 'Test helper', 'prompt' => 'Test prompt', 'model' => 'not-public',
        ], 200, ['ETag' => '"agent-14"']),
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.gateway.whatsapp.index'))->assertOk();
    $settings = $response->viewData('settings');
    expect($settings['login'])->toBeNull()
        ->and($settings['mcp'])->toBeNull()
        ->and($settings['agent'])->toBe(['name' => 'Test helper', 'prompt' => 'Test prompt', 'etag' => '"agent-14"'])
        ->and(json_encode($settings['catalog']))->toBe(
            '{"status":"ready","tools":[{"name":"list_categories","description":null,"inputSchema":{}}]}',
        );
    $response->assertDontSee('not-public');
    Http::assertSentCount(4);
});

it('writes the exact allowed payload and quoted If-Match once', function (string $tab, string $path, array $fields, array $wire, array $saved) {
    Http::fake([SETTINGS_API.$path => Http::response($saved, 200, ['ETag' => '"'.$tab.'-18"'])]);

    $response = $this->actingAs($this->admin)
        ->withSession(['_token' => SETTINGS_CSRF, 'auth.password_confirmed_at' => time()])
        ->post(route('admin.gateway.settings.'.$tab.'.update'), [
            '_method' => 'PUT', '_token' => SETTINGS_CSRF, 'etag' => '"'.$tab.'-17"', ...$fields,
        ])
        ->assertStatus(303)
        ->assertRedirect(route('admin.gateway.whatsapp.index'))
        ->assertSessionHas('gateway_settings_status', 'saved')
        ->assertSessionHas('gateway_settings_tab', $tab)
        ->assertSessionMissing('_old_input');

    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === SETTINGS_API.$path
        && $request->method() === 'PUT'
        && $request->hasHeader('If-Match', '"'.$tab.'-17"')
        && $request->hasHeader('Authorization', 'Bearer '.SETTINGS_PROJECT_TOKEN)
        && $request->data() === $wire);
})->with([
    'login' => ['login', '/authentication/config', ['login_url' => 'https://example.test/gateway/link'],
        ['loginUrl' => 'https://example.test/gateway/link'], ['loginUrl' => 'https://example.test/gateway/link']],
    'mcp credential only' => ['mcp', '/mcp/connections', ['url' => '', 'technical_credential' => SETTINGS_TECHNICAL_TOKEN],
        ['technicalCredential' => SETTINGS_TECHNICAL_TOKEN], ['url' => 'https://example.test/mcp', 'credentialConfigured' => true]],
    'mcp token68 at byte limit' => [
        'mcp', '/mcp/connections', ['technical_credential' => str_repeat('a', 8182).'-._~+/Ab=='],
        ['technicalCredential' => str_repeat('a', 8182).'-._~+/Ab=='],
        ['url' => 'https://example.test/mcp', 'credentialConfigured' => true],
    ],
    'mcp url only' => ['mcp', '/mcp/connections', ['url' => 'https://example.test/mcp', 'technical_credential' => ''],
        ['url' => 'https://example.test/mcp'], ['url' => 'https://example.test/mcp', 'credentialConfigured' => false]],
    'agent prompt only' => ['agent', '/agent', ['prompt' => 'New prompt'],
        ['prompt' => 'New prompt'], ['name' => 'Test helper', 'prompt' => 'New prompt']],
]);

it('renders saved feedback and the newly read revision after saving', function () {
    $savedConfig = ['loginUrl' => 'https://example.test/gateway/link'];
    Http::fake([
        SETTINGS_API.'/authentication/config' => Http::sequence()
            ->push($savedConfig, 200, ['ETag' => '"login-2"'])
            ->push($savedConfig, 200, ['ETag' => '"login-2"']),
        SETTINGS_API.'/mcp/connections' => Http::response(['url' => null, 'credentialConfigured' => false], 200, ['ETag' => '"mcp-1"']),
        SETTINGS_API.'/mcp/tools' => Http::response(['status' => 'not_discovered', 'tools' => []]),
        SETTINGS_API.'/agent' => Http::response(['name' => null, 'prompt' => null], 200, ['ETag' => '"agent-1"']),
    ]);

    $this->actingAs($this->admin)
        ->withSession(['_token' => SETTINGS_CSRF, 'auth.password_confirmed_at' => time()])
        ->put(route('admin.gateway.settings.login.update'), [
            '_token' => SETTINGS_CSRF, 'etag' => '"login-1"', 'login_url' => $savedConfig['loginUrl'],
        ])->assertStatus(303)->assertRedirect(route('admin.gateway.whatsapp.index'));
    $this->get(route('admin.gateway.whatsapp.index'))->assertOk()
        ->assertSee('Configuración guardada.')
        ->assertSee('name="etag" value="&quot;login-2&quot;"', false)
        ->assertSee('value="https://example.test/gateway/link"', false);

    Http::assertSentCount(5);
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
        SETTINGS_API.'/authentication/config' => Http::response(['loginUrl' => null], 200, ['ETag' => '"login-1"']),
        SETTINGS_API.'/mcp/connections' => Http::sequence()
            ->push(['detail' => SETTINGS_TECHNICAL_TOKEN], 412)
            ->push(['url' => 'https://example.test/new-mcp', 'credentialConfigured' => true], 200, ['ETag' => '"mcp-9"']),
        SETTINGS_API.'/mcp/tools' => Http::response([], 429),
        SETTINGS_API.'/agent' => Http::response(['name' => null, 'prompt' => null], 200, ['ETag' => '"agent-1"']),
    ]);

    $this->actingAs($this->admin)
        ->withSession(['_token' => SETTINGS_CSRF, 'auth.password_confirmed_at' => time()])
        ->put(route('admin.gateway.settings.mcp.update'), [
            '_token' => SETTINGS_CSRF, 'etag' => '"mcp-8"', 'technical_credential' => SETTINGS_TECHNICAL_TOKEN,
        ])->assertStatus(303)->assertRedirect(route('admin.gateway.whatsapp.index'))
        ->assertSessionHas('gateway_settings_status', 'conflict');

    $response = $this->get(route('admin.gateway.whatsapp.index'))->assertOk()
        ->assertSee('Revisa los valores actuales y vuelve a intentarlo.')
        ->assertSee('name="etag" value="&quot;mcp-9&quot;"', false)
        ->assertDontSee(SETTINGS_TECHNICAL_TOKEN);
    expect($response->viewData('settings')['mcp'])->toBe([
        'url' => 'https://example.test/new-mcp', 'credentialConfigured' => true, 'etag' => '"mcp-9"',
    ])->and($response->viewData('settings')['catalog'])->toBeNull();

    Http::assertSentCount(5);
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

it('requires authentication, enabled administration, CSRF and recent password confirmation for each write', function (string $tab) {
    $url = route('admin.gateway.settings.'.$tab.'.update');
    $this->withSession(['_token' => SETTINGS_CSRF])->put($url, ['_token' => SETTINGS_CSRF])->assertRedirect(route('login'));
    $this->admin->forceFill(['is_enabled' => false]);
    $denied = $this->actingAs($this->admin)->put($url, ['_token' => SETTINGS_CSRF])->assertForbidden();
    expect($denied->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    $this->admin->forceFill(['is_enabled' => true]);
    $this->actingAs($this->admin)->put($url)->assertStatus(419);
    $response = $this->withSession(['auth.password_confirmed_at' => time() - 301])
        ->from(route('admin.gateway.whatsapp.index'))->put($url, ['_token' => SETTINGS_CSRF])
        ->assertRedirect(route('password.confirm'));
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    Http::assertNothingSent();
})->with(['login', 'mcp', 'agent']);
