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

it('renders a read-only unconfigured panel and navigation link with an icon for the enabled admin', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.gateway.whatsapp.index', ['project_key' => 'ignore-browser-value']))
        ->assertOk()
        ->assertViewIs('admin.gateway.whatsapp.index')
        ->assertViewHas('panel', ['configured' => false, 'account_selected' => false])
        ->assertSee('Sin configurar')
        ->assertSee('Sin seleccionar')
        ->assertSee('href="'.route('admin.gateway.whatsapp.index').'"', false)
        ->assertSee('fab fa-whatsapp', false)
        ->assertDontSee('ignore-browser-value');

    $this->assertDatabaseCount('gateway_integrations', 0);
    $this->assertDatabaseCount('businesses', 0);
});

it('seeds the initial configuration without replacing an existing assistant', function () {
    config([
        'gateway.initial_integration.project_key' => 'synthetic-project',
        'gateway.initial_integration.admin_bearer' => 'synthetic-bearer',
    ]);

    $this->seed(GatewayIntegrationSeeder::class);

    $integration = GatewayIntegration::query()->findOrFail(1);
    expect($integration->admin_bearer)->toBe('synthetic-bearer')
        ->and($integration->getRawOriginal('admin_bearer'))->not->toBe('synthetic-bearer')
        ->and($integration->provider)->toBeNull()
        ->and($integration->gateway_account_id)->toBeNull();

    $this->actingAs($this->admin)
        ->get(route('admin.gateway.whatsapp.index'))
        ->assertOk()
        ->assertSee('name="provider"', false)
        ->assertSee('value="" selected disabled', false)
        ->assertSee('value="evolution"', false)
        ->assertDontSee('name="server_id"', false)
        ->assertViewHas('panel', ['configured' => true, 'account_selected' => false]);

    $integration->update(['gateway_account_id' => 'synthetic-account']);
    config(['gateway.initial_integration.admin_bearer' => 'synthetic-replacement']);
    $this->seed(GatewayIntegrationSeeder::class);

    expect($integration->refresh()->gateway_account_id)->toBe('synthetic-account')
        ->and($integration->admin_bearer)->toBe('synthetic-bearer');
    $this->assertDatabaseCount('gateway_integrations', 1);
});

it('renders only booleans for a configured integration and requires both confirmed identifiers for selection', function (?string $projectId, ?string $accountId, bool $selected) {
    $integration = GatewayIntegration::query()->create([
        'project_key' => 'synthetic-private-project-key',
        'provider' => $selected ? 'evolution' : null,
        'gateway_project_id' => $projectId,
        'gateway_account_id' => $accountId,
        'assistant_creation_key' => '00000000-0000-4000-8000-000000000001',
        'admin_bearer' => 'synthetic-private-bearer',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.gateway.whatsapp.index'))
        ->assertOk()
        ->assertViewHas('panel', ['configured' => true, 'account_selected' => $selected])
        ->assertSee($selected ? 'Seleccionada' : 'Sin seleccionar')
        ->assertSee($selected ? 'Consultando proveedor.' : 'Sin seleccionar')
        ->assertSee('data-operation="qr" hidden disabled', false)
        ->assertDontSee([
            'synthetic-private-project-key',
            'synthetic-private-project-id',
            'synthetic-private-account-id',
            '00000000-0000-4000-8000-000000000001',
            'synthetic-private-bearer',
            $integration->getRawOriginal('admin_bearer'),
        ]);
    $this->assertDatabaseCount('gateway_integrations', 1);
    $this->assertDatabaseCount('businesses', 0);
})->with([
    'no confirmed IDs' => [null, null, false],
    'only account confirmed' => [null, 'synthetic-private-account-id', false],
    'only project confirmed' => ['synthetic-private-project-id', null, false],
    'both confirmed' => ['synthetic-private-project-id', 'synthetic-private-account-id', true],
]);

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
