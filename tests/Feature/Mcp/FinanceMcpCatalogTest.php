<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\Category;
use App\Models\User;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SeedsRoles;

uses(DatabaseTransactions::class, SeedsRoles::class);

beforeEach(function (): void {
    $this->seedRoles();
    $this->incomeActor = $this->createAdminUser('mcp-catalog-income@example.test', '911001');
    $this->expenseActor = $this->createAdminUser('mcp-catalog-expense@example.test', '911002');
    $integration = GatewayIntegration::query()->create([
        'gateway_project_id' => 'mcp-catalog-project-id',
    ]);
    $pat = $integration->createToken('synthetic-finance-catalog', [
        GatewayIntegration::MCP_DISCOVER,
        GatewayIntegration::MCP_CALL,
    ])->plainTextToken;

    $key = str_repeat("\x7b", 32);
    $encode = static fn (string $raw): string => rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    $audience = 'https://catalog.example.test/mcp/dios-vivo';
    $connection = 'mcp-catalog-connection';
    config([
        'gateway.mcp.audience' => $audience,
        'gateway.mcp.connection_id' => $connection,
        'gateway.mcp.assertion_key' => $encode($key),
    ]);
    Date::setTestNow(Carbon::parse('2026-12-13T12:00:00Z'));

    $this->postFinanceMcp = function (string $method, object|array $params, int $id): TestResponse {
        return $this->call('POST', '/mcp/dios-vivo', [], [], [], $this->financeMcpHeaders, json_encode([
            'jsonrpc' => '2.0',
            'id' => $id,
            'method' => $method,
            'params' => $params,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    };
    $this->financeMcpHeaders = [
        'HTTP_AUTHORIZATION' => 'Bearer '.$pat,
        'HTTP_ACCEPT' => 'application/json, text/event-stream',
        'HTTP_MCP_PROTOCOL_VERSION' => '2025-11-25',
        'CONTENT_TYPE' => 'application/json',
    ];
    $this->signedFinanceCall = function (string $name, User $actor, array $arguments, int $sequence) use (
        $encode, $key, $audience, $connection, $integration,
    ): array {
        // These fixtures are flat ASCII-keyed objects with scalar values. Sort independently
        // of the application canonicalizer, and preserve {} rather than [] for empty args.
        $sorted = $arguments;
        ksort($sorted, SORT_STRING);
        $rawArguments = json_encode((object) $sorted, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS);
        $hash = hash('sha256', $rawArguments);
        if ($arguments === ['include_disabled' => false]) {
            // Golden hash from Node crypto over JSON.stringify({include_disabled:false}).
            expect($hash)->toBe('369e74b9b6be32d0e1c7736e6d4b8cdc653e8eb2241327493a210629faca98d0');
        }

        $now = Date::now()->getTimestamp();
        $write = str_starts_with($name, 'register_');
        $claim = [
            'argumentsHash' => $hash,
            'aud' => $audience,
            'connectionId' => $connection,
            'executionKey' => $write ? $arguments['idempotency_key'] : 'read-'.$sequence,
            'exp' => $now + 60,
            'externalSubject' => 'dios-vivo:user:'.$actor->gatewayActorId(),
            'iat' => $now,
            'iss' => 'gateway',
            'jti' => sprintf('b54668d4-13db-4768-91c7-%012d', $sequence),
            'projectId' => $integration->gateway_project_id,
            'scopes' => [$write ? 'finance:write' : 'finance:read'],
            'sessionId' => 'mcp-catalog-session-'.$actor->gatewayActorId(),
            'sub' => 'mcp-catalog-subject-'.$actor->gatewayActorId(),
            'tool' => $name,
        ];
        $signed = 'v1.'.$encode(json_encode($claim, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        return [
            'name' => $name,
            'arguments' => (object) $arguments,
            '_meta' => ['gateway/actor-assertion' => $signed.'.'.$encode(hash_hmac('sha256', $signed, $key, true))],
        ];
    };
});

afterEach(function (): void {
    Date::setTestNow();
});

it('reports a failed signed read without logging the underlying query failure', function (): void {
    Log::spy();
    DB::connection()->beforeExecuting(static function (string $query): void {
        if (str_contains(strtolower($query), 'from `categories`')) {
            throw new QueryException('mysql', $query, [], new RuntimeException('synthetic private query detail'));
        }
    });

    $params = ($this->signedFinanceCall)('list_categories', $this->incomeActor, [], 21);
    $response = ($this->postFinanceMcp)('tools/call', $params, 21)
        ->assertOk()->assertJsonPath('result.isError', true)
        ->assertJsonPath('result.content.0.text', 'finance_read_unavailable')
        ->assertDontSee('synthetic private query detail');

    Log::shouldHaveReceived('warning')->once()->with('mcp.tool_failed', [
        'mcp_correlation_id' => $response->json('result._meta.correlation_id'),
        'tool' => 'list_categories',
        'reason' => 'finance_read_unavailable',
    ]);
    Log::shouldNotHaveReceived('error');
});

it('rolls back a signed write on the canonical route when its receipt cannot be persisted', function (): void {
    $business = Business::query()->create(['saldo_total' => '0.00']);
    $category = Category::query()->create(['name' => 'Synthetic rollback category']);
    $attempted = false;
    DB::connection()->beforeExecuting(static function (string $query) use (&$attempted): void {
        if (str_starts_with(strtolower($query), 'insert into `mcp_idempotency_records`')) {
            $attempted = true;
            throw new QueryException('mysql', $query, [], new RuntimeException('synthetic receipt failure'));
        }
    });

    $params = ($this->signedFinanceCall)('register_income', $this->incomeActor, [
        'date' => '2026-12-13', 'amount' => '0.10', 'category_id' => $category->id,
        'description' => 'Synthetic rollback description', 'idempotency_key' => 'wire:rollback',
    ], 20);
    $response = ($this->postFinanceMcp)('tools/call', $params, 20)
        ->assertOk()->assertJsonPath('result.isError', true)
        ->assertJsonPath('result.content.0.text', 'movement_write_unavailable')
        ->assertDontSee('synthetic receipt failure')->assertDontSee('Synthetic rollback description');

    expect($attempted)->toBeTrue()
        ->and(Illuminate\Support\Str::isUuid($response->json('result._meta.correlation_id')))->toBeTrue()
        ->and($business->fresh()->getRawOriginal('saldo_total'))->toBe('0.00');
    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('mcp_idempotency_records', 0);
    $this->assertDatabaseCount('mcp_actor_replays', 1);
});

it('negotiates the legacy profile and discovers exactly the five production finance schemas', function (): void {
    ($this->postFinanceMcp)('initialize', [
        'protocolVersion' => '2025-11-25',
        'capabilities' => new stdClass,
        'clientInfo' => ['name' => 'finance-catalog-fixture', 'version' => '1.0.0'],
    ], 1)->assertOk()->assertJsonPath('result.protocolVersion', '2025-11-25');

    $response = ($this->postFinanceMcp)('tools/list', new stdClass, 2)->assertOk()->assertJsonCount(5, 'result.tools');
    $tools = array_column($response->json('result.tools'), null, 'name');
    expect(array_keys($tools))->toEqualCanonicalizing([
        'list_categories', 'get_balance', 'list_movements', 'register_income', 'register_expense',
    ]);

    $categories = $tools['list_categories']['inputSchema'];
    expect(array_keys($categories['properties']))->toBe(['include_disabled'])
        ->and($categories['properties']['include_disabled']['type'])->toBe('boolean')
        ->and($categories['properties']['include_disabled']['default'])->toBeFalse()
        ->and($categories['required'] ?? [])->toBe([]);

    $balance = $tools['get_balance']['inputSchema'];
    expect($balance['type'])->toBe('object')
        ->and($balance['properties'])->toBe([])
        ->and($balance['required'] ?? [])->toBe([])
        ->and($balance['additionalProperties'])->toBeFalse();

    $movements = $tools['list_movements']['inputSchema'];
    $arguments = $movements['properties'];
    expect(array_keys($arguments))->toEqualCanonicalizing(['date_start', 'date_end', 'category_id', 'type', 'page', 'per_page'])
        ->and($movements['required'] ?? [])->toBe([])
        ->and($arguments['date_start']['format'])->toBe('date')
        ->and($arguments['date_end']['format'])->toBe('date')
        ->and($arguments['category_id']['default'])->toBe(0)
        ->and($arguments['type']['enum'])->toBe(['ingreso', 'egreso'])
        ->and($arguments['page']['default'])->toBe(1)
        ->and($arguments['page']['maximum'])->toBe(1000)
        ->and($arguments['per_page']['default'])->toBe(25)
        ->and($arguments['per_page']['maximum'])->toBe(100);

    foreach (['register_income', 'register_expense'] as $name) {
        $schema = $tools[$name]['inputSchema'];
        $fields = ['idempotency_key', 'date', 'amount', 'description', 'category_id'];
        expect($schema['required'])->toEqualCanonicalizing($fields)
            ->and(array_keys($schema['properties']))->toEqualCanonicalizing($fields)
            ->and($schema['additionalProperties'])->toBeFalse()
            ->and($schema['properties']['idempotency_key']['maxLength'])->toBe(128)
            ->and($schema['properties']['date']['format'])->toBe('date')
            ->and($schema['properties']['amount']['type'])->toBe('string')
            ->and($schema['properties']['category_id']['type'])->toBe('integer')
            ->and($schema['properties']['category_id']['minimum'])->toBe(1)
            ->and($tools[$name]['annotations']['idempotentHint'])->toBeTrue()
            ->and($tools[$name]['_meta']['gateway/managed-idempotency-key'])->toBeTrue();
    }
    expect($tools['list_categories']['_meta'] ?? [])->not->toHaveKey('gateway/managed-idempotency-key')
        ->and($tools['get_balance']['_meta'] ?? [])->not->toHaveKey('gateway/managed-idempotency-key')
        ->and($tools['list_movements']['_meta'] ?? [])->not->toHaveKey('gateway/managed-idempotency-key');
});

it('executes all five finance tools on the canonical route with one technical PAT and two signed actors', function (): void {
    $business = Business::query()->create(['currency' => 'Bs.', 'saldo_total' => '0.00']);
    $root = Category::query()->create(['name' => 'Fixture ledger']);
    $child = Category::query()->create(['name' => 'Fixture movements', 'category_id' => $root->id]);
    Category::query()->create(['name' => 'Hidden disabled', 'category_id' => $root->id, 'is_enabled' => false]);
    Category::query()->create(['name' => 'Hidden deleted', 'category_id' => $root->id])->delete();

    $post = $this->postFinanceMcp;
    $sign = $this->signedFinanceCall;
    $success = static fn (array $params, int $id): TestResponse => $post('tools/call', $params, $id)
        ->assertOk()->assertJsonPath('id', $id)->assertJsonPath('result.isError', false);

    $success($sign('list_categories', $this->incomeActor, ['include_disabled' => false], 1), 1)
        ->assertJsonCount(1, 'result.structuredContent.items')
        ->assertJsonPath('result.structuredContent.items.0.id', $root->id)
        ->assertJsonCount(1, 'result.structuredContent.items.0.children')
        ->assertJsonPath('result.structuredContent.items.0.children.0.id', $child->id);
    $success($sign('get_balance', $this->expenseActor, [], 2), 2)
        ->assertJsonPath('result.structuredContent', ['balance' => '0.00', 'currency' => 'Bs.']);

    $incomeArgs = [
        'idempotency_key' => 'wire:income',
        'description' => " Aporte sintético / válido \n",
        'date' => '2026-12-12',
        'category_id' => $child->id,
        'amount' => '00010.5',
    ];
    $initialIncome = $sign('register_income', $this->incomeActor, $incomeArgs, 3);
    $incomeResult = $success($initialIncome, 3)
        ->assertJsonPath('result.structuredContent.type', 'ingreso')
        ->assertJsonPath('result.structuredContent.amount', '10.50')
        ->assertJsonPath('result.structuredContent.balance', '10.50')
        ->assertJsonMissingPath('result.structuredContent.description')
        ->json('result.structuredContent');

    $expenseArgs = [
        'idempotency_key' => 'wire:expense',
        'description' => 'Egreso sintético',
        'date' => '2026-12-13',
        'category_id' => $child->id,
        'amount' => '12.25',
    ];
    $expenseResult = $success($sign('register_expense', $this->expenseActor, $expenseArgs, 4), 4)
        ->assertJsonPath('result.structuredContent.type', 'egreso')
        ->assertJsonPath('result.structuredContent.amount', '12.25')
        ->assertJsonPath('result.structuredContent.balance', '-1.75')
        ->json('result.structuredContent');

    // A reused signed assertion is blocked; a fresh JTI with the same normalized payload
    // instead returns the immutable original result, even after the intervening expense.
    $post('tools/call', $initialIncome, 5)->assertForbidden()->assertJsonPath('error.code', -32602);
    $retry = ['amount' => '10.50', 'description' => 'Aporte sintético / válido'] + $incomeArgs;
    $success($sign('register_income', $this->incomeActor, $retry, 6), 6)
        ->assertJsonPath('result.structuredContent', $incomeResult);

    $injected = ['user_id' => $this->incomeActor->id, 'idempotency_key' => 'wire:injected'] + $expenseArgs;
    $post('tools/call', $sign('register_expense', $this->expenseActor, $injected, 7), 7)
        ->assertOk()->assertJsonPath('result.isError', true)
        ->assertJsonPath('result.content.0.text', 'invalid_arguments');

    $success($sign('list_movements', $this->incomeActor, [], 8), 8)
        ->assertJsonPath('result.structuredContent.page', 1)
        ->assertJsonPath('result.structuredContent.per_page', 25)
        ->assertJsonPath('result.structuredContent.total', 2)
        ->assertJsonPath('result.structuredContent.items.0.id', (int) $expenseResult['movement_id'])
        ->assertJsonPath('result.structuredContent.items.0.amount', '12.25')
        ->assertJsonPath('result.structuredContent.items.1.id', (int) $incomeResult['movement_id'])
        ->assertJsonPath('result.structuredContent.items.1.amount', '10.50');
    $success($sign('get_balance', $this->expenseActor, [], 9), 9)
        ->assertJsonPath('result.structuredContent', ['balance' => '-1.75', 'currency' => 'Bs.']);

    $this->assertDatabaseHas('books', [
        'id' => $incomeResult['movement_id'], 'user_id' => $this->incomeActor->id, 'type' => 'ingreso',
        'category_id' => $child->id, 'debe' => '0.00', 'haber' => '10.50', 'saldo' => '10.50',
    ])->assertDatabaseHas('books', [
        'id' => $expenseResult['movement_id'], 'user_id' => $this->expenseActor->id, 'type' => 'egreso',
        'category_id' => $child->id, 'debe' => '12.25', 'haber' => '0.00', 'saldo' => '12.25',
    ])->assertDatabaseCount('books', 2)
        ->assertDatabaseCount('mcp_idempotency_records', 2);
    $this->assertDatabaseHas('businesses', ['id' => $business->id, 'saldo_total' => '-1.75']);
    expect(DB::table('mcp_actor_replays')->count())->toBe(8)
        ->and(auth()->id())->toBeNull();
});
