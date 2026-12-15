<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use App\Modules\Gateway\Application\Contracts\GatewayLoginCompletionClaimInterface;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;
use App\Modules\Gateway\Application\Login\Actions\CompleteGatewayLoginAction;
use App\Modules\Gateway\Application\Login\DTOs\GatewayLoginContextDTO;
use App\Modules\Gateway\Application\Login\DTOs\PendingGatewayLoginDTO;
use App\Modules\Gateway\Infrastructure\Adapters\EncryptedGatewayLoginContextStore;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use App\Modules\Gateway\Infrastructure\Adapters\SanctumGatewayDelegatedTokenStore;
use App\Modules\Gateway\Presentation\Http\Middleware\RejectGatewayDelegatedToken;
use Database\Seeders\GatewayIntegrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Session\EncryptedStore;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

uses(RefreshDatabase::class, SeedsRoles::class);

beforeEach(function (): void {
    config([
        'gateway.integration_id' => '00000000-0000-4000-8000-000000000002',
        'gateway.origin' => 'https://gateway.example.test',
        'gateway.project_token' => str_repeat('project-secret-', 4),
        'gateway.allowed_hosts' => ['gateway.example.test'],
        'gateway.allowed_ips' => ['192.0.2.17'],
        'session.driver' => 'file',
        'session.files' => sys_get_temp_dir(),
        'cache.default' => 'array',
    ]);
    Http::preventStrayRequests();

    $this->seedRoles();
    $this->user = $this->createAdminUser('gateway-delegation@test.local', '12345')->refresh();
    $this->seed(GatewayIntegrationSeeder::class);
    GatewayIntegration::query()->findOrFail(1)->update([
        'gateway_project_id' => '00000000-0000-4000-8000-000000000001',
    ]);

    $this->app->instance(VerifyCsrfToken::class, new class($this->app, $this->app['encrypter']) extends VerifyCsrfToken
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    });
});

function delegationContextPayload(array $overrides = []): array
{
    return array_replace([
        'projectId' => '00000000-0000-4000-8000-000000000001',
        'integrationId' => '00000000-0000-4000-8000-000000000002',
        'challengeId' => '00000000-0000-4000-8000-000000000003',
        'channelIdentityId' => '00000000-0000-4000-8000-000000000004',
        'challenge' => str_repeat('A', 43),
    ], $overrides);
}

function captureDelegationContext(TestCase $test): void
{
    $payload = delegationContextPayload();
    $token = implode('.', [
        'gw1',
        $payload['projectId'],
        $payload['integrationId'],
        $payload['challengeId'],
        $payload['channelIdentityId'],
        $payload['challenge'],
    ]);
    $test->withSession(['_token' => 'delegation-csrf'])
        ->get('/gateway/link?'.http_build_query(['token' => $token]))
        ->assertRedirect('/admin/login');
}

function submitDelegationLogin(TestCase $test)
{
    return $test->withHeader('X-CSRF-TOKEN', 'delegation-csrf')->post('/gateway/login', [
        'ci' => '12345',
        'password' => 'password',
        '_token' => 'delegation-csrf',
    ])->assertRedirect();
}

it('rolls back the Sanctum PAT when encrypted delivery persistence fails', function (): void {
    $tokens = app(SanctumGatewayDelegatedTokenStore::class);

    expect($tokens->issueWithPersistedDelivery(
        (string) $this->user->id,
        time() + 86_400,
        static fn (): bool => false,
    ))->toBeNull();

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('fails closed when an encrypted real session handler returns false without throwing', function (): void {
    config([
        'session.driver' => 'file',
        'session.encrypt' => true,
        'session.serialization' => 'php',
        'gateway.integration_id' => '00000000-0000-4000-8000-000000000002',
    ]);
    $handler = new class implements SessionHandlerInterface {
        public function open(string $path, string $name): bool { return true; }
        public function close(): bool { return true; }
        public function read(string $id): string|false { return false; }
        public function write(string $id, string $data): bool { return false; }
        public function destroy(string $id): bool { return true; }
        public function gc(int $max_lifetime): int|false { return 0; }
    };
    $session = new EncryptedStore('test-session', $handler, app('encrypter'), 'd02-failing-write');
    expect($session->start())->toBeTrue();

    $contexts = new EncryptedGatewayLoginContextStore(
        app('config'),
        app('encrypter'),
        $session,
        app(GatewayIntegrationRepositoryInterface::class),
    );
    $context = new GatewayLoginContextDTO(
        '00000000-0000-4000-8000-000000000001',
        '00000000-0000-4000-8000-000000000002',
        '00000000-0000-4000-8000-000000000003',
        '00000000-0000-4000-8000-000000000004',
        str_repeat('A', 43),
        time(),
        time() + 600,
    );
    expect($contexts->persist($context))->toBe('stored');

    $delivery = new PendingGatewayLoginDTO(
        $context->project_id,
        $context->integration_id,
        $context->challenge_id,
        $context->channel_identity_id,
        $context->challenge,
        $context->received_at,
        $context->expires_at,
        (string) $this->user->id,
        '1|'.str_repeat('a', 40),
        '1',
        time() + 86_400,
        '{"delegatedToken":"1|'.str_repeat('a', 40).'"}',
    );
    expect($contexts->persistDelivery($delivery))->toBeFalse();
});

it('rejects a stale encrypted delivery when persisting the incremented attempt silently fails', function (): void {
    config([
        'session.driver' => 'file',
        'session.encrypt' => true,
        'session.serialization' => 'php',
        'gateway.integration_id' => '00000000-0000-4000-8000-000000000002',
    ]);
    $state = (object) ['writes' => 0, 'payload' => null];
    $handler = new class($state) implements SessionHandlerInterface {
        public function __construct(private object $state) {}
        public function open(string $path, string $name): bool { return true; }
        public function close(): bool { return true; }
        public function read(string $id): string|false { return $this->state->payload ?? ''; }
        public function write(string $id, string $data): bool
        {
            $this->state->writes++;
            if ($this->state->writes === 2) {
                return false;
            }
            $this->state->payload = $data;

            return true;
        }
        public function destroy(string $id): bool { return true; }
        public function gc(int $max_lifetime): int|false { return 0; }
    };
    $session = new EncryptedStore('test-session', $handler, app('encrypter'), 'd02-stale-write');
    expect($session->start())->toBeTrue();
    $contexts = new EncryptedGatewayLoginContextStore(app('config'), app('encrypter'), $session, app(GatewayIntegrationRepositoryInterface::class));
    $context = new GatewayLoginContextDTO(
        '00000000-0000-4000-8000-000000000001',
        '00000000-0000-4000-8000-000000000002',
        '00000000-0000-4000-8000-000000000003',
        '00000000-0000-4000-8000-000000000004',
        str_repeat('A', 43),
        time(),
        time() + 600,
    );
    expect($contexts->persist($context))->toBe('stored');
    $delivery = new PendingGatewayLoginDTO(
        $context->project_id,
        $context->integration_id,
        $context->challenge_id,
        $context->channel_identity_id,
        $context->challenge,
        $context->received_at,
        $context->expires_at,
        (string) $this->user->id,
        '1|'.str_repeat('a', 40),
        '1',
        time() + 86_400,
        '{"delegatedToken":"1|'.str_repeat('a', 40).'"',
        0,
    );
    expect($contexts->persistDelivery($delivery))->toBeTrue();
    $incremented = new PendingGatewayLoginDTO(
        $delivery->project_id,
        $delivery->integration_id,
        $delivery->challenge_id,
        $delivery->channel_identity_id,
        $delivery->challenge,
        $delivery->received_at,
        $delivery->expires_at,
        $delivery->user_id,
        $delivery->delegated_token,
        $delivery->token_id,
        $delivery->delegated_token_expires_at,
        $delivery->request_body,
        1,
    );
    expect($contexts->persistDelivery($incremented))->toBeFalse();
});

it('retries three exact 503 deliveries and revokes the PAT when the budget is exhausted', function (): void {
    Http::fake([
        'https://gateway.example.test/api/v1/auth/callbacks/*' => Http::sequence()
            ->push('', 503)
            ->push('', 503)
            ->push('', 503),
    ]);

    captureDelegationContext($this);
    submitDelegationLogin($this);

    $requests = Http::recorded()->pluck(0)->all();
    expect($requests)->toHaveCount(3);
    $bodies = array_map(static fn ($request): string => $request->body(), $requests);
    expect(array_unique($bodies))->toHaveCount(1);
    foreach ($requests as $request) {
        expect($request->method())->toBe('POST')
            ->and($request->url())->toBe('https://gateway.example.test/api/v1/auth/callbacks/00000000-0000-4000-8000-000000000002')
            ->and($request->header('Authorization'))->toBe(['Bearer '.str_repeat('project-secret-', 4)])
            ->and(json_decode($request->body(), true, 512, JSON_THROW_ON_ERROR)['delegatedToken'])->toBeString();
    }

    $this->assertDatabaseCount('personal_access_tokens', 0);
    expect(session()->has('gateway.login.pending_context'))->toBeFalse()
        ->and(session()->has('gateway.login.pending_delivery'))->toBeFalse();
});

it('retries the exact callback after 503 and succeeds on 204 without reminting', function (): void {
    Http::fake([
        'https://gateway.example.test/api/v1/auth/callbacks/*' => Http::sequence()
            ->push('', 503)
            ->push('', 204),
    ]);

    captureDelegationContext($this);
    submitDelegationLogin($this);

    $requests = Http::recorded()->pluck(0)->all();
    expect($requests)->toHaveCount(2)
        ->and($requests[0]->body())->toBe($requests[1]->body());
    $this->assertDatabaseCount('personal_access_tokens', 1);
    expect(session()->has('gateway.login.pending_context'))->toBeFalse()
        ->and(session()->has('gateway.login.pending_delivery'))->toBeFalse();
});

it('revokes and clears on a definitive callback rejection and presents only a safe UI result', function (): void {
    Http::fake([
        'https://gateway.example.test/api/v1/auth/callbacks/*' => Http::response('', 401),
    ]);

    captureDelegationContext($this);
    $response = $this->withHeader('X-CSRF-TOKEN', 'delegation-csrf')->post('/gateway/login', [
        'ci' => '12345',
        'password' => 'password',
        '_token' => 'delegation-csrf',
    ]);

    $response->assertRedirect('/admin/login')
        ->assertSessionHas('gateway_login_result', 'rejected');
    $this->assertDatabaseCount('personal_access_tokens', 0);
    expect(session()->has('gateway.login.pending_context'))->toBeFalse()
        ->and(session()->has('gateway.login.pending_delivery'))->toBeFalse();
    Http::assertSentCount(1);
});

it('revokes and clears for invalid, consumed, and expired callback outcomes', function (int $status, string $result): void {
    Http::fake([
        'https://gateway.example.test/api/v1/auth/callbacks/*' => Http::response('', $status),
    ]);
    captureDelegationContext($this);
    $login_response = submitDelegationLogin($this);

    $this->assertDatabaseCount('personal_access_tokens', 0);
    expect(session()->has('gateway.login.pending_context'))->toBeFalse()
        ->and(session()->has('gateway.login.pending_delivery'))->toBeFalse();
    Http::assertSentCount(1);

    $login_response->assertSessionHas('gateway_login_result', $result);
})->with([
    'invalid' => [404, 'rejected'],
    'conflict' => [409, 'rejected'],
    'expired' => [410, 'expired'],
]);

it('retries synthetic transport timeouts with the same PAT and revokes after the bounded budget', function (): void {
    $attempts = 0;
    $bodies = [];
    Http::fake(static function ($request) use (&$attempts, &$bodies): never {
        $attempts++;
        $bodies[] = $request->body();
        throw new ConnectionException('synthetic timeout');
    });

    captureDelegationContext($this);
    submitDelegationLogin($this);

    expect($attempts)->toBe(3)
        ->and(array_unique($bodies))->toHaveCount(1);
    $this->assertDatabaseCount('personal_access_tokens', 0);
    expect(session()->has('gateway.login.pending_context'))->toBeFalse();
});

it('does not mint another PAT for an already-reserved challenge without its encrypted delivery', function (): void {
    captureDelegationContext($this);

    $claim = app(GatewayLoginCompletionClaimInterface::class);
    $context = delegationContextPayload();
    $held = $claim->acquire(
        $context['projectId'],
        $context['integrationId'],
        $context['challengeId'],
        (string) $this->user->id,
        600,
        false,
    );
    expect($held['status'])->toBe('acquired');
    $this->assertDatabaseCount('personal_access_tokens', 0);
    $claim->reserveIssuance(
        $context['projectId'],
        $context['integrationId'],
        $context['challengeId'],
        (string) $this->user->id,
        $held['owner'],
        600,
    );

    expect(app(CompleteGatewayLoginAction::class)->execute((string) $this->user->id)->value)
        ->toBe('pending');
    $claim->release(
        $context['projectId'],
        $context['integrationId'],
        $context['challengeId'],
        $held['owner'],
    );
    expect(app(CompleteGatewayLoginAction::class)->execute((string) $this->user->id)->value)
        ->toBe('pending');
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('rejects delegated PATs on human and general API boundaries without rejecting ordinary PATs', function (): void {
    $delegated = $this->user->createToken(
        'gateway-mcp',
        ['mcp:execute'],
        now()->addDay(),
    )->plainTextToken;

    $this->actingAs($this->user)
        ->withHeader('Authorization', 'Bearer '.$delegated)
        ->get('/api/user')
        ->assertForbidden();
    $this->actingAs($this->user)
        ->withHeader('Authorization', 'Bearer '.$delegated)
        ->get('/admin/')
        ->assertForbidden();

    $ordinary = $this->user->createToken('ordinary-human-client', ['*'])->plainTextToken;
    $this->withHeader('Authorization', 'Bearer '.$ordinary)
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('id', $this->user->id);
});

it('binds a completed challenge result to its authenticated user', function (): void {
    $claim = app(GatewayLoginCompletionClaimInterface::class);
    $held = $claim->acquire(
        '00000000-0000-4000-8000-000000000001',
        '00000000-0000-4000-8000-000000000002',
        '00000000-0000-4000-8000-000000000003',
        (string) $this->user->id,
        600,
        false,
    );
    expect($held['status'])->toBe('acquired');
    expect($claim->complete(
        '00000000-0000-4000-8000-000000000001',
        '00000000-0000-4000-8000-000000000002',
        '00000000-0000-4000-8000-000000000003',
        (string) $this->user->id,
        $held['owner'],
        600,
        true,
    ))->toBeTrue();

    expect($claim->acquire(
        '00000000-0000-4000-8000-000000000001',
        '00000000-0000-4000-8000-000000000002',
        '00000000-0000-4000-8000-000000000003',
        (string) ($this->user->id + 1),
        600,
        false,
    )['status'])->toBe('completed_rejected');
});

it('classifies the same effective bearer Laravel Sanctum parses and rejects ambiguous Authorization headers', function (): void {
    $delegated = $this->user->createToken('gateway-mcp', ['mcp:execute'], now()->addDay())->plainTextToken;
    $ordinary = $this->user->createToken('ordinary-human-client', ['*'])->plainTextToken;

    $delegated_request = Request::create('/api/user', 'GET', [], [], [], [
        'HTTP_AUTHORIZATION' => 'Bearer '.$delegated.', ignored-value',
    ]);
    $effective_delegated = $delegated_request->bearerToken();
    expect($effective_delegated)->toBe($delegated)
        ->and(PersonalAccessToken::findToken($effective_delegated)?->name)->toBe('gateway-mcp');
    $blocked = app(RejectGatewayDelegatedToken::class)->handle(
        $delegated_request,
        static fn () => response('', 204),
    );
    expect($blocked->getStatusCode())->toBe(403);

    $ordinary_request = Request::create('/api/user', 'GET', [], [], [], [
        'HTTP_AUTHORIZATION' => 'Bearer '.$ordinary.', ignored-value',
    ]);
    expect(PersonalAccessToken::findToken($ordinary_request->bearerToken())?->name)
        ->toBe('ordinary-human-client');
    $allowed = app(RejectGatewayDelegatedToken::class)->handle(
        $ordinary_request,
        static fn () => response('', 204),
    );
    expect($allowed->getStatusCode())->toBe(204);

    $ambiguous_request = Request::create('/api/user');
    $ambiguous_request->headers->set('Authorization', ['Bearer '.$delegated, 'Bearer '.$ordinary]);
    expect(app(RejectGatewayDelegatedToken::class)->handle(
        $ambiguous_request,
        static fn () => response('', 204),
    )->getStatusCode())->toBe(400);
});
