<?php

declare(strict_types=1);

use App\Mcp\Presentation\Servers\McpServer;
use App\Mcp\Presentation\Tools\Finance\RegisterIncomeTool;
use App\Models\Business;
use App\Models\Category;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Tests\Concerns\SeedsRoles;

uses(RefreshDatabase::class, SeedsRoles::class);

final class GatewayActorHttpProbe
{
    /** @var list<array{request: Request, actor: ?string, guard: string, globally_authenticated: bool}> */
    public array $calls = [];

    public ?Closure $during = null;

    public bool $fail = false;
}

final class GatewayActorHttpProbeServer extends McpServer
{
    protected array $tools = [GatewayActorHttpProbeTool::class, RegisterIncomeTool::class];
}

#[Name('get_balance')]
final class GatewayActorHttpProbeTool extends Tool
{
    public function handle(GatewayActorHttpProbe $probe): Response
    {
        $request = request();
        $actor = $request->attributes->get(GatewayFinancialActor::class);
        $id = $actor instanceof GatewayFinancialActor ? $actor->gatewayActorId() : null;
        $probe->calls[] = [
            'request' => $request,
            'actor' => $id,
            'guard' => Auth::getDefaultDriver(),
            'globally_authenticated' => Auth::check(),
        ];

        $during = $probe->during;
        $probe->during = null;
        $during?->__invoke($request);

        if ($probe->fail) {
            throw new RuntimeException('Synthetic SDK probe failure.');
        }

        return Response::text($id ?? 'no actor');
    }
}

function gatewayActorHttpB64(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

function gatewayActorHttpKey(): string
{
    return str_repeat("\x59", 32);
}

function gatewayActorHttpJti(int $sequence): string
{
    return sprintf('b54668d4-13db-4768-91c7-%012d', $sequence);
}

function gatewayActorHttpAssertion(string $subject, int $sequence, array $overrides = [], bool $includeScope = true): string
{
    $claims = $overrides + [
        'iss' => 'gateway',
        'aud' => 'https://dios-vivo.example.test/mcp/dios-vivo',
        'projectId' => 'persisted-project-id',
        'connectionId' => 'fixture-connection-id',
        'sessionId' => 'fixture-session-id',
        'sub' => 'fixture-gateway-user-id',
        'externalSubject' => $subject,
        'tool' => 'get_balance',
        'scopes' => ['finance:read'],
        'executionKey' => 'fixture-execution-key',
        'argumentsHash' => hash('sha256', '{}'),
        'iat' => 1_800_000_000,
        'exp' => 1_800_000_060,
        'jti' => gatewayActorHttpJti($sequence),
    ];
    if (! $includeScope) {
        unset($claims['scopes']);
    }

    $payload = json_encode($claims, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
    $input = 'v1.'.gatewayActorHttpB64($payload);

    return $input.'.'.gatewayActorHttpB64(hash_hmac('sha256', $input, gatewayActorHttpKey(), true));
}

function gatewayActorHttpBody(?string $assertion, int $id = 1, string $tool = 'get_balance', ?array $arguments = null): string
{
    $parameters = ['name' => $tool, 'arguments' => (object) ($arguments ?? [])];
    if ($assertion !== null) {
        $parameters['_meta'] = ['gateway/actor-assertion' => $assertion];
    }

    return json_encode(['jsonrpc' => '2.0', 'id' => $id, 'method' => 'tools/call', 'params' => $parameters], JSON_THROW_ON_ERROR);
}

function gatewayActorHttpTelemetry(string $event): ArrayObject
{
    $logged = new ArrayObject;
    Log::listen(static function (MessageLogged $entry) use ($event, $logged): void {
        if ($entry->message === $event) {
            $logged[] = $entry->context;
        }
    });

    return $logged;
}

function gatewayActorHttpRequest(string $pat, string $body): Request
{
    return Request::create('/mcp/dios-vivo', 'POST', server: [
        'HTTP_AUTHORIZATION' => 'Bearer '.$pat,
        'HTTP_ACCEPT' => 'application/json, text/event-stream',
        'HTTP_MCP_PROTOCOL_VERSION' => '2025-11-25',
        'CONTENT_TYPE' => 'application/json',
    ], content: $body);
}

function gatewayActorHttpDispatch(Request $request): TestResponse
{
    $kernel = app(Kernel::class);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);

    return TestResponse::fromBaseResponse($response, $request);
}

function gatewayActorHttpAssertDenied(TestResponse $response, int $id = 1): void
{
    $response->assertForbidden()
        ->assertJsonPath('jsonrpc', '2.0')
        ->assertJsonPath('id', $id)
        ->assertJsonPath('error.code', -32602)
        ->assertJsonPath('error.message', 'MCP actor is not authorized.');

    expect(Str::isUuid($response->json('error.data.correlation_id')))->toBeTrue();
}

beforeEach(function (): void {
    $this->seedRoles();
    $this->actor = $this->createAdminUser('mcp-http-first@example.test', '111111');
    $this->subject = 'dios-vivo:user:'.$this->actor->gatewayActorId();
    $integration = GatewayIntegration::query()->create([
        'project_key' => 'different-from-persisted-project-id',
        'gateway_project_id' => 'persisted-project-id',
        'admin_bearer' => 'synthetic-admin-bearer',
    ]);
    $this->pat = $integration->createToken('synthetic-mcp', [GatewayIntegration::MCP_CALL])->plainTextToken;

    config([
        'gateway.mcp.audience' => 'https://dios-vivo.example.test/mcp/dios-vivo',
        'gateway.mcp.connection_id' => 'fixture-connection-id',
        'gateway.mcp.assertion_key' => gatewayActorHttpB64(gatewayActorHttpKey()),
    ]);
    Date::setTestNow(Carbon::createFromTimestampUTC(1_800_000_000));

    // The route and SDK stay real; only the server resolved by Registrar::startServer is replaced.
    $this->app->bind(McpServer::class, GatewayActorHttpProbeServer::class);
    $this->probe = new GatewayActorHttpProbe;
    $this->app->instance(GatewayActorHttpProbe::class, $this->probe);
});

afterEach(function (): void {
    Date::setTestNow();
});

it('dispatches signed calls for two overlapping request objects under one PAT without changing global Auth', function (): void {
    $secondActor = $this->createAdminUser('mcp-http-second@example.test', '222222');
    $firstId = $this->actor->gatewayActorId();
    $secondId = $secondActor->gatewayActorId();
    $outer = gatewayActorHttpRequest($this->pat, gatewayActorHttpBody(gatewayActorHttpAssertion($this->subject, 1)));
    $inner = gatewayActorHttpRequest($this->pat, gatewayActorHttpBody(gatewayActorHttpAssertion('dios-vivo:user:'.$secondId, 2), 2));
    $guard = Auth::getDefaultDriver();
    $observations = [];
    $innerResponse = null;

    $this->probe->during = function (Request $active) use ($inner, &$observations, &$innerResponse): void {
        $observations[] = $active->attributes->get(GatewayFinancialActor::class)?->gatewayActorId();
        try {
            $innerResponse = gatewayActorHttpDispatch($inner);
            $observations[] = $active->attributes->get(GatewayFinancialActor::class)?->gatewayActorId();
            $observations[] = $inner->attributes->has(GatewayFinancialActor::class);
        } finally {
            // A single Laravel test container is re-entered synchronously; restore its outer HTTP request.
            app()->instance('request', $active);
        }
    };

    gatewayActorHttpDispatch($outer)->assertOk()
        ->assertJsonPath('id', 1)
        ->assertJsonPath('result.isError', false)
        ->assertJsonPath('result.content.0.text', $firstId);
    $innerResponse->assertOk()
        ->assertJsonPath('id', 2)
        ->assertJsonPath('result.isError', false)
        ->assertJsonPath('result.content.0.text', $secondId);

    expect($this->probe->calls)->toBe([
        ['request' => $outer, 'actor' => $firstId, 'guard' => $guard, 'globally_authenticated' => false],
        ['request' => $inner, 'actor' => $secondId, 'guard' => $guard, 'globally_authenticated' => false],
    ])->and($observations)->toBe([$firstId, $firstId, false])
        ->and($outer->attributes->has(GatewayFinancialActor::class))->toBeFalse()
        ->and($inner->attributes->has(GatewayFinancialActor::class))->toBeFalse()
        ->and(Auth::getDefaultDriver())->toBe($guard)
        ->and(Auth::check())->toBeFalse();
    $this->assertDatabaseCount('mcp_actor_replays', 2);
});

it('clears the current request actor when the downstream SDK tool fails', function (): void {
    $logs = gatewayActorHttpTelemetry('mcp.tool_failed');
    $this->probe->fail = true;
    $request = gatewayActorHttpRequest($this->pat, gatewayActorHttpBody(gatewayActorHttpAssertion($this->subject, 1)));

    $response = gatewayActorHttpDispatch($request)->assertOk()->assertJsonPath('result.isError', true);
    $correlationId = $response->json('result._meta.correlation_id');

    expect(Str::isUuid($correlationId))->toBeTrue()
        ->and($logs->getArrayCopy())->toBe([[
            'mcp_correlation_id' => $correlationId,
            'tool' => 'get_balance',
            'reason' => 'unknown',
        ]])
        ->and($this->probe->calls)->toHaveCount(1)
        ->and($this->probe->calls[0]['actor'])->toBe($this->actor->gatewayActorId())
        ->and($request->attributes->has(GatewayFinancialActor::class))->toBeFalse()
        ->and(Auth::check())->toBeFalse();
    $this->assertDatabaseCount('mcp_actor_replays', 1);
});

it('rejects invalid assertion inputs before SDK dispatch or replay writes', function (string $state): void {
    $logs = gatewayActorHttpTelemetry('mcp.actor_assertion_failed');
    $overrides = match ($state) {
        'wrong-scope' => ['scopes' => ['finance:write']],
        'expired', 'forged-expired' => ['iat' => 1_799_999_940, 'exp' => 1_800_000_000],
        'expired-wrong-binding' => ['iat' => 1_799_999_940, 'exp' => 1_800_000_000, 'argumentsHash' => str_repeat('1', 64)],
        'session-expired-early' => ['iat' => 1_799_999_990, 'exp' => 1_800_000_000],
        'future' => ['iat' => 1_800_000_006],
        'too-long' => ['exp' => 1_800_000_061],
        'wrong-project' => ['projectId' => 'different-from-persisted-project-id'],
        'wrong-connection' => ['connectionId' => 'some-other-connection'],
        default => [],
    };
    $assertion = gatewayActorHttpAssertion($this->subject, 1, $overrides, includeScope: $state !== 'missing-scope');
    if (in_array($state, ['forged', 'forged-expired'], true)) {
        $parts = explode('.', $assertion);
        $parts[2][0] = $parts[2][0] === 'A' ? 'B' : 'A';
        $assertion = implode('.', $parts);
    }
    $body = gatewayActorHttpBody(match ($state) {
        'absent', 'invalid-object-property' => null,
        'malformed' => 'obviously-not-an-assertion',
        default => $assertion,
    });
    $body = match ($state) {
        'duplicate-json' => str_replace('"arguments":{}', '"arguments":{},"arg\\u0075ments":{}', $body),
        'changed-arguments' => str_replace('"arguments":{}', '"arguments":{"page":2}', $body),
        'metadata-in-wrong-place' => str_replace('"_meta":', '"meta":', $body),
        // PHP object decoding rejects this key, but the SDK decodes into associative arrays.
        'invalid-object-property' => substr($body, 0, -1).',"\\u0000invalid":true}',
        default => $body,
    };
    $request = gatewayActorHttpRequest($this->pat, $body);

    $response = gatewayActorHttpDispatch($request);
    gatewayActorHttpAssertDenied($response);
    $reason = in_array($state, ['expired', 'session-expired-early'], true) ? 'expired' : 'rejected';
    expect($logs->getArrayCopy())->toBe([[
        'mcp_correlation_id' => $response->json('error.data.correlation_id'),
        'reason' => $reason,
    ]])->and($this->probe->calls)->toBeEmpty()
        ->and($request->attributes->has(GatewayFinancialActor::class))->toBeFalse();
    $this->assertDatabaseCount('mcp_actor_replays', 0);
})->with([
    'absent', 'malformed', 'forged', 'missing-scope', 'wrong-scope', 'expired', 'session-expired-early', 'future', 'too-long',
    'duplicate-json', 'changed-arguments', 'metadata-in-wrong-place', 'wrong-project', 'wrong-connection',
    'invalid-object-property', 'forged-expired', 'expired-wrong-binding',
]);

it('rejects unknown, noncanonical, disabled and deleted subjects without claiming a replay', function (): void {
    $disabled = $this->createAdminUser('mcp-http-disabled@example.test', '333333');
    $disabled->forceFill(['is_enabled' => false])->save();
    $deleted = $this->createAdminUser('mcp-http-deleted@example.test', '444444');
    $deleted->delete();
    $subjects = [
        'dios-vivo:user:18446744073709551615',
        'dios-vivo:user:0'.$this->actor->gatewayActorId(),
        'dios-vivo:user:'.$disabled->gatewayActorId(),
        'dios-vivo:user:'.$deleted->gatewayActorId(),
    ];

    foreach ($subjects as $index => $subject) {
        $request = gatewayActorHttpRequest($this->pat, gatewayActorHttpBody(gatewayActorHttpAssertion($subject, $index + 1)));
        gatewayActorHttpAssertDenied(gatewayActorHttpDispatch($request));
        expect($request->attributes->has(GatewayFinancialActor::class))->toBeFalse();
    }

    expect($this->probe->calls)->toBeEmpty();
    $this->assertDatabaseCount('mcp_actor_replays', 0);
});

it('rejects reused JTIs but accepts a fresh assertion for the same arguments and actor', function (): void {
    $logs = gatewayActorHttpTelemetry('mcp.actor_assertion_failed');
    $first = gatewayActorHttpBody(gatewayActorHttpAssertion($this->subject, 1));
    gatewayActorHttpDispatch(gatewayActorHttpRequest($this->pat, $first))->assertOk()->assertJsonPath('result.isError', false);
    $this->assertDatabaseHas('mcp_actor_replays', [
        'integration_id' => 1,
        'jti' => gatewayActorHttpJti(1),
        'expires_at' => gmdate('Y-m-d H:i:s', 1_800_000_060),
    ]);

    $replay = gatewayActorHttpDispatch(gatewayActorHttpRequest($this->pat, $first));
    gatewayActorHttpAssertDenied($replay);
    expect($logs->getArrayCopy())->toBe([[
        'mcp_correlation_id' => $replay->json('error.data.correlation_id'),
        'reason' => 'replayed',
    ]])->and($this->probe->calls)->toHaveCount(1);
    $this->assertDatabaseCount('mcp_actor_replays', 1);

    $fresh = gatewayActorHttpBody(gatewayActorHttpAssertion($this->subject, 2), 2);
    gatewayActorHttpDispatch(gatewayActorHttpRequest($this->pat, $fresh))->assertOk()->assertJsonPath('result.isError', false);
    expect($this->probe->calls)->toHaveCount(2);
    $this->assertDatabaseCount('mcp_actor_replays', 2);
});

it('fails closed and redacts a replay database failure without treating it as a duplicate', function (): void {
    $assertion = gatewayActorHttpAssertion($this->subject, 1);
    $sqlAttempted = false;
    DB::connection()->beforeExecuting(function (string $query) use ($assertion, &$sqlAttempted): void {
        if (str_starts_with(strtolower($query), 'insert into `mcp_actor_replays`')) {
            $sqlAttempted = true;
            throw new QueryException('synthetic-connection', $query, [$assertion], new RuntimeException('synthetic SQL failure'));
        }
    });
    $logged = new ArrayObject;
    Log::listen(function (MessageLogged $event) use ($logged): void {
        $logged[] = [$event->message, $event->context];
    });
    $request = gatewayActorHttpRequest($this->pat, gatewayActorHttpBody($assertion, 3));

    $response = gatewayActorHttpDispatch($request)->assertStatus(503)
        ->assertJsonPath('id', 3)
        ->assertJsonPath('error.code', -32603)
        ->assertJsonPath('error.message', 'Something went wrong while processing the request.')
        ->assertDontSee($assertion)
        ->assertDontSee($this->pat)
        ->assertDontSee('mcp_actor_replays')
        ->assertDontSee('synthetic SQL failure');
    $correlationId = $response->json('error.data.correlation_id');

    expect($sqlAttempted)->toBeTrue()
        ->and(Str::isUuid($correlationId))->toBeTrue()
        ->and($this->probe->calls)->toBeEmpty()
        ->and($request->attributes->has(GatewayFinancialActor::class))->toBeFalse()
        ->and($logged->getArrayCopy())->toBe([
            ['mcp.request_failed', ['mcp_correlation_id' => $correlationId, 'jsonrpc_method' => 'tools/call', 'error_code' => -32603]],
            ['mcp.actor_assertion_failed', ['mcp_correlation_id' => $correlationId, 'reason' => 'unavailable']],
        ]);
    $this->assertDatabaseCount('mcp_actor_replays', 0);
});

it('counts recognized finance failures without logging descriptions, SQL, credentials or repeating writes', function (): void {
    $private = 'synthetic private ledger description';
    $business = Business::query()->create(['saldo_total' => '0.00']);
    $category = Category::query()->create(['name' => 'Fixture counter category']);
    $input = ['amount' => '5.00', 'category_id' => $category->id, 'date' => '2026-12-13', 'description' => $private,
        'idempotency_key' => 'synthetic-write-counter-key'];
    $logs = gatewayActorHttpTelemetry('mcp.tool_failed');
    $call = function (array $arguments, int $id): TestResponse {
        ksort($arguments, SORT_STRING);
        $assertion = gatewayActorHttpAssertion($this->subject, $id, [
            'tool' => 'register_income',
            'scopes' => ['finance:write'],
            'executionKey' => $arguments['idempotency_key'],
            'argumentsHash' => hash('sha256', json_encode($arguments, JSON_THROW_ON_ERROR)),
        ]);

        return gatewayActorHttpDispatch(gatewayActorHttpRequest(
            $this->pat,
            gatewayActorHttpBody($assertion, $id, 'register_income', $arguments),
        ));
    };
    $call($input, 1)->assertOk()->assertJsonPath('result.isError', false);

    // A failing telemetry sink must not replace the original tool error or repeat execution.
    Log::listen(static function (MessageLogged $entry): void {
        if ($entry->message === 'mcp.tool_failed' && $entry->context['reason'] === 'idempotency_conflict') {
            throw new RuntimeException('synthetic counter sink failure');
        }
    });
    $conflict = $call(['amount' => '6.00'] + $input, 2)->assertOk()
        ->assertJsonPath('result.isError', true)->assertJsonPath('result.content.0.text', 'idempotency_conflict');

    $attempts = 0;
    DB::connection()->beforeExecuting(static function (string $sql, array $bindings) use (&$attempts, $private): void {
        if (str_starts_with(strtolower($sql), 'update `businesses`') && ++$attempts === 1) {
            throw new QueryException('synthetic-ledger', $sql, $bindings, new RuntimeException($private));
        }
    });
    $failure = $call(['idempotency_key' => 'synthetic-write-counter-failed'] + $input, 3)->assertOk()
        ->assertJsonPath('result.isError', true)->assertJsonPath('result.content.0.text', 'movement_write_unavailable')
        ->assertDontSee($private)->assertDontSee('synthetic-ledger');
    expect($attempts)->toBe(1);
    $this->assertDatabaseHas('businesses', ['id' => $business->id, 'saldo_total' => '5.00']);
    $business->forceFill(['saldo_total' => '9999999999999999.99'])->save();
    $overflow = $call(['idempotency_key' => 'synthetic-write-counter-overflow'] + $input, 4)->assertOk()
        ->assertJsonPath('result.isError', true)->assertJsonPath('result.content.0.text', 'balance_out_of_range');

    $expected = [];
    foreach (['idempotency_conflict' => $conflict, 'movement_write_unavailable' => $failure, 'balance_out_of_range' => $overflow] as $reason => $response) {
        $id = $response->json('result._meta.correlation_id');
        expect(Str::isUuid($id))->toBeTrue();
        $expected[] = ['mcp_correlation_id' => $id, 'tool' => 'register_income', 'reason' => $reason];
    }
    expect($logs->getArrayCopy())->toBe($expected);
    $this->assertDatabaseCount('books', 1)->assertDatabaseCount('mcp_idempotency_records', 1);
    $this->assertDatabaseHas('businesses', ['id' => $business->id, 'saldo_total' => '9999999999999999.99']);
});
