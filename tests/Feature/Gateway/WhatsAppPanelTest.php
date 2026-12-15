<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Database\Seeders\GatewayIntegrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;

uses(RefreshDatabase::class, SeedsRoles::class);

beforeEach(function () {
    $this->seedRoles();
    $this->admin = $this->createAdminUser()->refresh();

    // No REST operations belong to either the panel GET or password confirmation.
    $this->instance(GatewayAssistantClient::class, Mockery::mock(GatewayAssistantClient::class));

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

it('renders the five-tab panel with WhatsApp selected and navigation for the enabled admin', function () {
    $response = $this->actingAs($this->admin)
        ->get(route('admin.gateway.whatsapp.index', ['project_key' => 'ignore-browser-value']))
        ->assertOk()
        ->assertViewIs('admin.gateway.whatsapp.index')
        ->assertViewHas('panel', ['configured' => false, 'account_selected' => false])
        ->assertSee('id="gateway-login-tab"', false)
        ->assertSee('id="whatsapp-integration-tab"', false)
        ->assertSee('id="gateway-mcp-tab"', false)
        ->assertSee('id="gateway-catalog-tab"', false)
        ->assertSee('id="gateway-agent-tab"', false)
        ->assertSee('id="whatsapp-integration-tab"', false)
        ->assertSee('aria-selected="true">WhatsApp</button>', false)
        ->assertSee('Configuración de WhatsApp no disponible.')
        ->assertSee('Sin configurar')
        ->assertSee('Sin seleccionar')
        ->assertSee('href="'.route('admin.gateway.whatsapp.index').'"', false)
        ->assertSee('fab fa-whatsapp', false)
        ->assertDontSee('ignore-browser-value');

    $this->assertSame(1, substr_count($response->getContent(), 'id="whatsapp-integration-panel"'));
    $this->assertDatabaseCount('gateway_integrations', 0);
    $this->assertDatabaseCount('businesses', 0);
});

it('seeds the non-human integration singleton without requiring REST credentials', function () {
    $this->seed(GatewayIntegrationSeeder::class);

    $integration = GatewayIntegration::query()->findOrFail(1);
    expect($integration->provider)->toBeNull()
        ->and($integration->gateway_account_id)->toBeNull();

    $this->actingAs($this->admin)
        ->get(route('admin.gateway.whatsapp.index'))
        ->assertOk()
        ->assertDontSee('<select id="gateway-whatsapp-provider"', false)
        ->assertSee('value="evolution"', false)
        ->assertDontSee('name="server_id"', false)
        ->assertViewHas('panel', ['configured' => true, 'account_selected' => false]);

    $integration->update(['gateway_account_id' => 'synthetic-account']);
    $this->seed(GatewayIntegrationSeeder::class);

    expect($integration->refresh()->gateway_account_id)->toBe('synthetic-account');
    $this->assertDatabaseCount('gateway_integrations', 1);
});

it('renders only booleans for a configured integration and requires both confirmed identifiers for selection', function (?string $projectId, ?string $accountId, bool $selected) {
    $integration = GatewayIntegration::query()->create([
        'provider' => $selected ? 'evolution' : null,
        'gateway_project_id' => $projectId,
        'gateway_account_id' => $accountId,
        'assistant_creation_key' => '00000000-0000-4000-8000-000000000001',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.gateway.whatsapp.index'))
        ->assertOk()
        ->assertViewHas('panel', ['configured' => true, 'account_selected' => $selected])
        ->assertSee($selected ? 'Seleccionada' : 'Sin seleccionar')
        ->assertSee($selected ? 'Consultando proveedor.' : 'Sin seleccionar')
        ->assertSee('data-operation="qr" hidden disabled', false)
        ->assertDontSee([
            'synthetic-private-project-id',
            'synthetic-private-account-id',
            '00000000-0000-4000-8000-000000000001',
        ]);
    $this->assertDatabaseCount('gateway_integrations', 1);
    $this->assertDatabaseCount('businesses', 0);
})->with([
    'no confirmed IDs' => [null, null, false],
    'only account confirmed' => [null, 'synthetic-private-account-id', false],
    'only project confirmed' => ['synthetic-private-project-id', null, false],
    'both confirmed' => ['synthetic-private-project-id', 'synthetic-private-account-id', true],
]);

it('renders safe editable settings values, write-only credentials, and fixed feedback without restoring old input', function () {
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
        ->assertSee('role="alert"', false)
        ->assertSee('La configuración cambió. Revisa los valores actuales y vuelve a intentarlo.')
        ->assertDontSee('synthetic-secret')
        ->assertDontSee('https://untrusted-old.example');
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
