<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use App\Modules\Gateway\Application\Contracts\GatewayLoginCompletionClaimInterface;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Database\Seeders\GatewayIntegrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

uses(RefreshDatabase::class, SeedsRoles::class);

beforeEach(function (): void {
    config([
        'gateway.integration_id' => '00000000-0000-4000-8000-000000000002',
        'session.driver' => 'file',
        'session.files' => sys_get_temp_dir(),
        'cache.default' => 'array',
        'gateway.origin' => 'https://gateway.example.test',
        'gateway.project_token' => str_repeat('project-secret-', 4),
        'gateway.allowed_hosts' => ['gateway.example.test'],
        'gateway.allowed_ips' => ['192.0.2.17'],
    ]);
    Http::preventStrayRequests()->fake([
        'https://gateway.example.test/api/v1/auth/callbacks/00000000-0000-4000-8000-000000000002'
            => Http::response('', 204),
    ]);

    $this->seedRoles();
    $this->user = $this->createAdminUser('gateway-login@test.local', '12345')->refresh();
    $this->seed(GatewayIntegrationSeeder::class);
    GatewayIntegration::query()->findOrFail(1)->update([
        'gateway_project_id' => '00000000-0000-4000-8000-000000000001',
    ]);
    $this->app->instance(VerifyCsrfToken::class, new class($this->app, $this->app['encrypter']) extends VerifyCsrfToken
    {
        protected function runningUnitTests(): bool { return false; }
    });
});

function validGatewayLinkToken(array $replace = []): string
{
    $parts = array_replace([
        'gw1',
        '00000000-0000-4000-8000-000000000001',
        '00000000-0000-4000-8000-000000000002',
        '00000000-0000-4000-8000-000000000003',
        '00000000-0000-4000-8000-000000000004',
        rtrim(strtr(base64_encode(str_repeat('x', 32)), '+/', '-_'), '='),
    ], $replace);

    return implode('.', $parts);
}

function receiveGatewayLink(TestCase $test, ?string $token = null)
{
    return $test->withSession(['_token' => 'test-csrf'])
        ->get('/gateway/link?'.http_build_query(['token' => $token ?? validGatewayLinkToken()]));
}

it('stores the encrypted challenge on GET without HTTP calls or PAT and redirects to fixed clean login', function (): void {
    $response = receiveGatewayLink($this);
    $response->assertRedirect('/admin/login')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('Referrer-Policy', 'no-referrer');
    $ciphertext = session()->get('gateway.login.pending_context');
    expect($ciphertext)->toBeString()->not->toContain(str_repeat('x', 32));
    $payload = json_decode(Crypt::decryptString($ciphertext), true, 512, JSON_THROW_ON_ERROR);
    expect($payload['challenge'])->toBe(rtrim(strtr(base64_encode(str_repeat('x', 32)), '+/', '-_'), '='))
        ->and($payload['expires_at'] - $payload['received_at'])->toBe(600);
    $this->assertDatabaseCount('personal_access_tokens', 0);
    Http::assertNothingSent();
});

it('switches only the pending login form to the CSRF endpoint and retains ordinary form behavior', function (): void {
    $this->get('/admin/login')->assertOk()
        ->assertSee('action="'.route('login').'"', false)
        ->assertDontSee('gateway-context')
        ->assertDontSee('window.location.hash');

    receiveGatewayLink($this)->assertRedirect('/admin/login');
    $response = $this->get('/admin/login');
    $response->assertOk()
        ->assertSee('action="'.route('gateway.login').'"', false)
        ->assertDontSee('gateway-context')
        ->assertDontSee('window.location.hash')
        ->assertDontSee('gateway/complete');
});

it('preserves context on credential failure, uses Laravel login guard and delivers after CSRF success', function (): void {
    receiveGatewayLink($this)->assertRedirect('/admin/login');
    $context = session()->get('gateway.login.pending_context');
    $this->withSession(['_token' => 'test-csrf'])->withHeader('X-CSRF-TOKEN', 'test-csrf')
        ->from('/admin/login')->post('/gateway/login', ['ci' => '12345', 'password' => 'wrong'])
        ->assertRedirect('/admin/login')->assertSessionHasErrors('ci');
    expect(session()->get('gateway.login.pending_context'))->toBe($context);
    $this->assertDatabaseCount('personal_access_tokens', 0);

    $this->withHeader('X-CSRF-TOKEN', 'test-csrf')->post('/gateway/login', [
        'ci' => '12345',
        'password' => 'password',
        '_token' => 'test-csrf',
    ])->assertRedirect();
    $this->assertAuthenticatedAs($this->user);
    $this->assertDatabaseCount('personal_access_tokens', 1);
    Http::assertSentCount(1);
});

it('does not complete a pending context when the ordinary admin login POST is used', function (): void {
    receiveGatewayLink($this)->assertRedirect('/admin/login');
    $pending = session()->get('gateway.login.pending_context');

    $this->withHeader('X-CSRF-TOKEN', 'test-csrf')->post('/admin/login', [
        '_token' => 'test-csrf',
        'ci' => '12345',
        'password' => 'password',
    ])->assertRedirect();

    $this->assertAuthenticatedAs($this->user);
    $this->assertDatabaseCount('personal_access_tokens', 0);
    expect(session()->get('gateway.login.pending_context'))->toBe($pending);
    Http::assertNothingSent();
});

it('shows signed-in recipients the same login view and requires an explicit CSRF submit for that guard user', function (): void {
    $this->actingAs($this->user)->withSession([
        '_token' => 'test-csrf',
        'auth.password_confirmed_at' => now()->timestamp,
    ]);
    $response = receiveGatewayLink($this);
    $response
        ->assertRedirect('/admin/login')
        ->assertHeader('Cache-Control', 'no-store, private');
    expect(session('auth.password_confirmed_at'))->not->toBeNull();
    $this->assertDatabaseCount('personal_access_tokens', 0);
    Http::assertNothingSent();

    $form = $this->get('/admin/login');
    $form->assertOk()
        ->assertSee('action="'.route('gateway.login').'"', false)
        ->assertSee('name="confirm_gateway_link" value="1"', false)
        ->assertDontSee('name="password"', false)
        ->assertDontSee('name="ci"', false);

    $this->post('/gateway/login', ['confirm_gateway_link' => '1'])
        ->assertStatus(419);
    $this->assertDatabaseCount('personal_access_tokens', 0);

    $this->withHeader('X-CSRF-TOKEN', 'test-csrf')
        ->post('/gateway/login', ['confirm_gateway_link' => '1', '_token' => 'test-csrf'])
        ->assertRedirect('/admin');
    $this->assertAuthenticatedAs($this->user);
    $this->assertDatabaseCount('personal_access_tokens', 1);
    expect((int) DB::table('personal_access_tokens')->value('tokenable_id'))->toBe((int) $this->user->id);
    Http::assertSentCount(1);
});

it('preserves ordinary password-confirmation state when delegated completion is temporarily unavailable', function (): void {
    $this->actingAs($this->user)->withSession([
        '_token' => 'test-csrf',
        'auth.password_confirmed_at' => now()->timestamp,
    ]);
    receiveGatewayLink($this)->assertRedirect('/admin/login');
    $claim = Mockery::mock(GatewayLoginCompletionClaimInterface::class);
    $claim->shouldReceive('acquire')->once()->andReturn(['status' => 'unavailable']);
    $this->app->instance(GatewayLoginCompletionClaimInterface::class, $claim);

    $this->withHeader('X-CSRF-TOKEN', 'test-csrf')
        ->post('/gateway/login', ['confirm_gateway_link' => '1', '_token' => 'test-csrf'])
        ->assertRedirect('/admin/login')
        ->assertSessionHas('gateway_login_result', 'pending');

    expect(session('auth.password_confirmed_at'))->not->toBeNull();
    $this->assertDatabaseCount('personal_access_tokens', 0);
    Http::assertNothingSent();
});

it('sends an authenticated user without a pending context to the admin home', function (): void {
    $this->actingAs($this->user)->get('/admin/login')->assertRedirect('/admin');
    $this->assertDatabaseCount('personal_access_tokens', 0);
    Http::assertNothingSent();
});

it('does no project binding validation on GET but rejects it before first PAT issuance', function (): void {
    $bad_binding = validGatewayLinkToken([
        1 => '00000000-0000-4000-8000-000000000009',
    ]);
    receiveGatewayLink($this, $bad_binding)->assertRedirect('/admin/login');
    $this->withHeader('X-CSRF-TOKEN', 'test-csrf')->post('/gateway/login', [
        '_token' => 'test-csrf',
        'ci' => '12345',
        'password' => 'password',
    ])->assertRedirect('/admin/login');
    $this->assertDatabaseCount('personal_access_tokens', 0);
    Http::assertNothingSent();
});

it('keeps ordinary password confirmation independent from Gateway handoff', function (): void {
    $this->actingAs($this->user)->get('/admin/password/confirm')->assertOk();
    $this->withSession(['_token' => 'test-csrf'])->withHeader('X-CSRF-TOKEN', 'test-csrf')
        ->post('/admin/password/confirm', ['password' => 'password', '_token' => 'test-csrf'])
        ->assertRedirect();
    expect(session()->has('gateway.login.pending_context'))->toBeFalse();
    $this->assertDatabaseCount('personal_access_tokens', 0);
    Http::assertNothingSent();
});

it('rejects malformed links to a fixed path without reflecting or retaining token data', function (string $token): void {
    receiveGatewayLink($this, $token)
        ->assertRedirect('/admin/login')
        ->assertDontSee($token);
    expect(session()->has('gateway.login.pending_context'))->toBeFalse();
    $this->assertDatabaseCount('personal_access_tokens', 0);
    Http::assertNothingSent();
})->with([
    'extra segment' => [validGatewayLinkToken().'.extra'],
    'uppercase UUID' => [str_replace('00000000-0000-4000-8000-000000000001', '00000000-0000-4000-8000-00000000000A', validGatewayLinkToken())],
    'noncanonical challenge' => [substr(validGatewayLinkToken(), 0, -1).'B'],
]);

it('serializes same-session links and does not replace a live challenge', function (): void {
    $route = app('router')->getRoutes()->getByName('gateway.link');
    expect($route->locksFor())->toBe(10)->and($route->waitsFor())->toBe(5);
    receiveGatewayLink($this)->assertRedirect('/admin/login');
    $first = session()->get('gateway.login.pending_context');
    receiveGatewayLink($this, validGatewayLinkToken([
        3 => '00000000-0000-4000-8000-000000000005',
    ]))->assertRedirect('/admin/login');
    expect(session()->get('gateway.login.pending_context'))->toBe($first);
});
