<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Database\Seeders\GatewayIntegrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SeedsRoles;

uses(RefreshDatabase::class, SeedsRoles::class);

beforeEach(function () {
    $this->seedRoles();
    $this->admin = $this->createAdminUser()->refresh();

    config([
        'gateway.origin' => 'https://gateway.example.test',
        'gateway.allowed_hosts' => ['gateway.example.test'],
        'gateway.allowed_ips' => ['192.0.2.17'],
        'gateway.project_token' => 'synthetic-whatsapp-panel-project-token',
    ]);
    Http::preventStrayRequests();

    $this->app->instance(VerifyCsrfToken::class, new class($this->app, $this->app['encrypter']) extends VerifyCsrfToken
    {
        // Exercise the real CSRF middleware without Laravel's test-only bypass.
        protected function runningUnitTests(): bool
        {
            return false;
        }
    });
});

it('requires a web session for the panel and the password-confirmation form', function () {
    $this->get(route('admin.gateway.whatsapp.index'))->assertRedirect(route('login'));
    $this->get(route('password.confirm'))->assertRedirect(route('login'));
});

it('does not flash a credential on native panel validation failure', function () {
    $panel = route('admin.gateway.whatsapp.index');

    $this->actingAs($this->admin)->from($panel)
        ->get(route('admin.gateway.whatsapp.index', [
            'tab' => 'unknown',
            'technical_credential' => 'synthetic-write-only-credential',
        ]))
        ->assertRedirect($panel)
        ->assertSessionHasErrors('tab')
        ->assertSessionMissingInput('technical_credential');
});

it('denies panel access and hides the menu item for ineligible authenticated users', function (?int $role, bool $enabled, bool $deleted = false) {
    $this->admin->forceFill(['rol_id' => $role, 'is_enabled' => $enabled])->save();
    if ($deleted) {
        $this->admin->delete();
    }

    $this->actingAs($this->admin)
        ->get(route('admin.gateway.whatsapp.index'))
        ->assertForbidden();

    $this->view('layout.parts.aside-menu')->assertDontSee('menu-gateway-whatsapp', false);
})->with([
    'role 2' => [2, true],
    'staff' => [3, true],
    'unassigned' => [null, true],
    'disabled super admin' => [1, false],
    'disabled admin' => [2, false],
    'deleted super admin' => [1, true, true],
]);

it('renders only WhatsApp and MCP with WhatsApp selected for the enabled admin', function () {
    $response = $this->actingAs($this->admin)
        ->get(route('admin.gateway.whatsapp.index', ['project_key' => 'ignore-browser-value']))
        ->assertOk()
        ->assertViewIs('admin.gateway.whatsapp.index')
        ->assertViewHas('panel', ['configured' => false, 'account_selected' => false, 'tab' => 'whatsapp', 'state' => 'UNKNOWN'])
        ->assertDontSee('id="gateway-login-tab"', false)
        ->assertSee('id="whatsapp-integration-tab"', false)
        ->assertSee('id="gateway-mcp-tab"', false)
        ->assertDontSee('id="gateway-catalog-tab"', false)
        ->assertDontSee('id="gateway-agent-tab"', false)
        ->assertSee('aria-current="page"', false)
        ->assertSee('href="'.route('admin.gateway.whatsapp.index', ['tab' => 'whatsapp']).'"', false)
        ->assertSee('Configuración de WhatsApp no disponible.')
        ->assertSee('Sin configurar')
        ->assertDontSee('Sin seleccionar')
        ->assertSee('href="'.route('admin.gateway.whatsapp.index').'"', false)
        ->assertSee('fab fa-whatsapp', false)
        ->assertDontSee('ignore-browser-value');

    $this->assertSame(1, substr_count($response->getContent(), 'id="whatsapp-integration-panel"'));
    $this->assertDatabaseCount('gateway_integrations', 0);
    $this->assertDatabaseCount('businesses', 0);
    Http::assertNothingSent();
});

it('seeds the non-human integration singleton without requiring REST credentials', function () {
    $this->seed(GatewayIntegrationSeeder::class);

    $integration = GatewayIntegration::query()->findOrFail(1);
    expect($integration->provider)->toBeNull()
        ->and($integration->gateway_account_id)->toBeNull();

    $this->actingAs($this->admin)
        ->get(route('admin.gateway.whatsapp.index'))
        ->assertOk()
        ->assertSee('id="gateway-whatsapp-start"', false)
        ->assertSee('Conectar WhatsApp')
        ->assertSee('css/gateway-whatsapp.css', false)
        ->assertSee('js/gateway-whatsapp.js', false)
        ->assertDontSee('name="provider"', false)
        ->assertDontSee('name="phone_e164"', false)
        ->assertDontSee('name="server_id"', false)
        ->assertViewHas('panel', ['configured' => true, 'account_selected' => false, 'tab' => 'whatsapp', 'state' => 'UNKNOWN']);
    Http::assertNothingSent();

    $integration->update(['gateway_account_id' => 'synthetic-account']);
    $this->seed(GatewayIntegrationSeeder::class);

    expect($integration->refresh()->gateway_account_id)->toBe('synthetic-account');
    $this->assertDatabaseCount('gateway_integrations', 1);
});

it('renders only booleans for a configured integration and requires both confirmed identifiers for selection', function (?string $projectId, ?string $accountId, bool $selected) {
    GatewayIntegration::query()->create([
        'provider' => $selected ? 'evolution' : null,
        'gateway_project_id' => $projectId,
        'gateway_account_id' => $accountId,
        'assistant_creation_key' => '00000000-0000-4000-8000-000000000001',
    ]);
    $statusUrl = 'https://gateway.example.test/api/v1/whatsapp/account/status';
    if ($selected) {
        Http::fake([$statusUrl => Http::response(['data' => ['id' => $accountId, 'status' => 'CONNECTING', 'phoneE164' => null]])]);
    }

    $this->actingAs($this->admin)
        ->get(route('admin.gateway.whatsapp.index'))
        ->assertOk()
        ->assertViewHas('panel', [
            'configured' => true, 'account_selected' => $selected, 'tab' => 'whatsapp',
            'state' => $selected ? 'CONNECTING' : 'UNKNOWN',
        ])
        ->assertDontSee('Seleccionada')->assertDontSee('Sin seleccionar')
        ->assertSee($selected ? 'En proceso' : 'Sin vincular')
        ->assertSee($selected ? 'data-state="CONNECTING"' : 'data-state="UNKNOWN"', false)
        ->assertDontSee('data-pending=', false)
        ->assertSee($selected ? 'class="btn btn-primary"  data-operation="qr">Mostrar QR' : 'hidden disabled  data-operation="qr"', false)
        ->assertSee('data-operation="close" hidden disabled>Cerrar QR', false)
        ->assertSee('data-qr="'.route('admin.gateway.whatsapp.qr', absolute: false).'"', false)
        ->assertDontSee('data-renew=', false)
        ->assertDontSee('data-operation="renew"', false)
        ->assertDontSee('data-operation="reconnect"', false)
        ->assertDontSee('gateway-whatsapp-provider-label', false)
        ->assertDontSee([
            'synthetic-private-project-id',
            'synthetic-private-account-id',
            '00000000-0000-4000-8000-000000000001',
        ]);
    $this->assertDatabaseCount('gateway_integrations', 1);
    $this->assertDatabaseCount('businesses', 0);
    Http::assertSentCount($selected ? 1 : 0);
    if ($selected) {
        Http::assertSent(fn (Request $request) => $request->url() === $statusUrl && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer synthetic-whatsapp-panel-project-token'));
    }
})->with([
    'no confirmed IDs' => [null, null, false],
    'only account confirmed' => [null, 'synthetic-private-account-id', false],
    'only project confirmed' => ['synthetic-private-project-id', null, false],
    'both confirmed' => ['synthetic-private-project-id', 'synthetic-private-account-id', true],
]);

it('renders the connected account and its action in the initial HTML', function (): void {
    GatewayIntegration::query()->create([
        'provider' => 'evolution', 'gateway_project_id' => 'private-project', 'gateway_account_id' => 'private-account',
    ]);
    Http::fake(['https://gateway.example.test/api/v1/whatsapp/account/status' => Http::response([
        'data' => ['id' => 'private-account', 'status' => 'CONNECTED', 'phoneE164' => null],
    ])]);

    $this->actingAs($this->admin)->get(route('admin.gateway.whatsapp.index'))
        ->assertOk()
        ->assertSee('<h2 id="gateway-whatsapp-title" class="fs-3 fw-bolder mb-2">WhatsApp conectado</h2>', false)
        ->assertSee('class="btn btn-danger"  data-operation="disconnect">Desconectar', false)
        ->assertDontSee('>Conecta tu WhatsApp</h2>', false);
    Http::assertSentCount(1);
});

it('renders safe UNKNOWN after an unavailable or mismatched status without fetching QR or settings', function (int $status) {
    GatewayIntegration::query()->create([
        'provider' => 'evolution', 'gateway_project_id' => 'private-project', 'gateway_account_id' => 'private-account',
    ]);
    Http::fake(['https://gateway.example.test/api/v1/whatsapp/account/status' => Http::response([
        'data' => ['id' => 'foreign-account', 'status' => 'CONNECTED', 'phoneE164' => null], 'secret' => 'private-error',
    ], $status)]);

    $this->actingAs($this->admin)->get(route('admin.gateway.whatsapp.index'))
        ->assertOk()->assertSee('data-state="UNKNOWN"', false)->assertSee('Estado no disponible')
        ->assertDontSee(['foreign-account', 'private-error', 'private-account']);
    Http::assertSentCount(1);
})->with([200, 401, 404, 503]);

it('shows server information without rendering client settings or restoring old input', function () {
    GatewayIntegration::query()->create([
        'provider' => 'evolution', 'gateway_project_id' => 'private-project', 'gateway_account_id' => 'private-account',
    ]);
    Http::fake(['https://gateway.example.test/api/v1/mcp/connections' => Http::response([
        'url' => 'https://saved.example/mcp', 'credentialConfigured' => true,
    ], 200, ['ETag' => '"mcp-1"'])]);
    $this->actingAs($this->admin)
        ->withSession([
            'gateway_settings_status' => 'conflict',
            'gateway_settings_tab' => 'mcp',
            '_old_input' => [
                'url' => 'https://untrusted-old.example',
                'technical_credential' => 'synthetic-secret',
            ],
        ])
        ->withViewErrors([])
        ->get(route('admin.gateway.whatsapp.index'))
        ->assertOk()
        ->assertSee('id="whatsapp-integration-tab"', false)
        ->assertSee('Información del servidor')
        ->assertSee('/mcp/dios-vivo')
        ->assertDontSee('id="whatsapp-integration-panel"', false)
        ->assertDontSee('js/gateway-whatsapp.js', false)
        ->assertDontSee('name="technical_credential"', false)
        ->assertDontSee('La configuración cambió. Revisa los valores actuales y vuelve a intentarlo.')
        ->assertDontSee('https://saved.example/mcp')
        ->assertDontSee('synthetic-secret')
        ->assertDontSee('https://untrusted-old.example');
    Http::assertSentCount(1);
});

it('renders Laravel’s confirmation form with a session CSRF token', function () {
    $url = route('password.confirm');

    $this->actingAs($this->admin)
        ->withSession(['_token' => 'synthetic-session-csrf-token'])
        ->get($url)
        ->assertOk()
        ->assertViewIs('auth.passwords.confirm')
        ->assertSee('action="'.$url.'"', false)
        ->assertSee('name="_token" value="synthetic-session-csrf-token"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSessionMissing('auth.password_confirmed_at');
    $this->assertDatabaseCount('businesses', 0);
});

it('rejects password confirmation with missing or invalid CSRF', function (array $csrf) {
    $this->actingAs($this->admin)
        ->withSession(['_token' => 'synthetic-session-csrf-token'])
        ->post(route('password.confirm'), ['password' => 'password', ...$csrf])
        ->assertStatus(419)
        ->assertSessionMissing('auth.password_confirmed_at');
})->with([
    'missing' => [[]],
    'invalid' => [['_token' => 'wrong-csrf-token']],
]);

it('rejects an incorrect password without recording confirmation', function () {
    $url = route('password.confirm');

    $this->actingAs($this->admin)
        ->withSession(['_token' => 'synthetic-session-csrf-token'])
        ->from($url)
        ->post($url, ['password' => 'wrong-password', '_token' => 'synthetic-session-csrf-token'])
        ->assertRedirect($url)
        ->assertSessionHasErrors('password')
        ->assertSessionMissing('auth.password_confirmed_at');
});

it('records successful password confirmation in the Laravel session and returns to the intended page', function () {
    $panel = route('admin.gateway.whatsapp.index');

    $this->actingAs($this->admin)
        ->withSession(['_token' => 'synthetic-session-csrf-token', 'url.intended' => $panel])
        ->post(route('password.confirm'), ['password' => 'password', '_token' => 'synthetic-session-csrf-token'])
        ->assertRedirect($panel)
        ->assertSessionHas('auth.password_confirmed_at', fn ($timestamp) => is_int($timestamp) && abs(time() - $timestamp) <= 5);
});
