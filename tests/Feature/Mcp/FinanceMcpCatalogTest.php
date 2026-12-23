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
        'gateway_project_id' => '94d65d33-5ca1-4bd2-9fc2-04ba30f753f0',
    ]);
    $pat = $integration->createToken('synthetic-finance-catalog', [
        GatewayIntegration::MCP_DISCOVER,
        GatewayIntegration::MCP_CALL,
    ])->plainTextToken;
    $this->incomePat = $this->incomeActor->createToken('gateway-mcp', ['mcp:execute'], now()->addHours(23))->plainTextToken;
    $this->expensePat = $this->expenseActor->createToken('gateway-mcp', ['mcp:execute'], now()->addHours(23))->plainTextToken;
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
        'HTTP_X_GATEWAY_MCP_TOKEN' => explode('|', $pat, 2)[1],
        'HTTP_AUTHORIZATION' => 'Bearer '.$this->incomePat,
        'HTTP_ACCEPT' => 'application/json, text/event-stream',
        'HTTP_MCP_PROTOCOL_VERSION' => '2025-11-25',
        'CONTENT_TYPE' => 'application/json',
    ];
    $this->financeCall = function (string $name, User $actor, array $arguments, int $sequence): array {
        $this->financeMcpHeaders['HTTP_AUTHORIZATION'] = 'Bearer '.(
            $actor->is($this->incomeActor) ? $this->incomePat : $this->expensePat
        );

        $params = [
            'name' => $name,
            'arguments' => (object) $arguments,
        ];
        if ($name === 'create_category' || str_starts_with($name, 'register_')) {
            $params['_meta'] = ['gateway/managed-idempotency-key' => true];
        }

        return $params;
    };
});

afterEach(function (): void {
    Date::setTestNow();
});

it('creates an expense category once and rejects a changed replay without writing a movement', function (): void {
    $business = Business::query()->create(['saldo_total' => '12.00']);
    Category::query()->create(['id' => 2, 'name' => 'Egreso', 'is_enabled' => true]);
    $arguments = ['name' => '  Alimentación ', 'type' => 'egreso', 'idempotency_key' => 'category-creation-1'];
    $post = $this->postFinanceMcp;
    $call = $this->financeCall;

    $first = $post('tools/call', $call('create_category', $this->incomeActor, $arguments, 1), 1)
        ->assertOk()->assertJsonPath('result.structuredContent.name', 'Alimentación')
        ->assertJsonPath('result.structuredContent.type', 'egreso');
    $id = $first->json('result.structuredContent.category_id');
    expect($id)->toMatch('/\A[1-9][0-9]*\z/');

    $post('tools/call', $call('create_category', $this->incomeActor, [
        ...$arguments, 'name' => 'Alimentación',
    ], 2), 2)->assertOk()->assertJsonPath('result.structuredContent.category_id', $id);
    $post('tools/call', $call('create_category', $this->incomeActor, [
        ...$arguments, 'name' => 'Transporte',
    ], 3), 3)->assertOk()->assertJsonPath('result.content.0.text', 'idempotency_conflict');
    $post('tools/call', $call('create_category', $this->incomeActor, [
        ...$arguments, 'idempotency_key' => 'category-creation-2',
    ], 4), 4)->assertOk()->assertJsonPath('result.structuredContent.category_id', $id);
    $post('tools/call', $call('create_category', $this->incomeActor, [
        ...$arguments, 'type' => 'ingreso', 'idempotency_key' => 'category-creation-3',
    ], 5), 5)->assertOk()->assertJsonPath('result.content.0.text', 'category_parent_unavailable');
    $post('tools/call', $call('create_category', $this->incomeActor, [
        ...$arguments, 'actor_id' => 1,
    ], 6), 6)->assertOk()->assertJsonPath('result.content.0.text', 'invalid_arguments');

    $this->assertDatabaseHas('categories', ['id' => $id, 'name' => 'Alimentación', 'category_id' => 2, 'is_enabled' => true]);
    $this->assertDatabaseCount('categories', 2);
    $this->assertDatabaseCount('category_creation_receipts', 2);
    $this->assertDatabaseCount('books', 0);
    expect($business->fresh()->getRawOriginal('saldo_total'))->toBe('12.00');
});

it('reports a failed delegated read without logging the underlying query failure', function (): void {
    Log::spy();
    DB::connection()->beforeExecuting(static function (string $query): void {
        if (str_contains(strtolower($query), 'from `categories`')) {
            throw new QueryException('mysql', $query, [], new RuntimeException('synthetic private query detail'));
        }
    });

    $params = ($this->financeCall)('list_categories', $this->incomeActor, [], 21);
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

it('rolls back a delegated write on the canonical route when its receipt cannot be persisted', function (): void {
    $business = Business::query()->create(['saldo_total' => '0.00']);
    $category = Category::query()->create(['name' => 'Synthetic rollback category']);
    $attempted = false;
    DB::connection()->beforeExecuting(static function (string $query) use (&$attempted): void {
        if (str_starts_with(strtolower($query), 'insert into `mcp_idempotency_records`')) {
            $attempted = true;
            throw new QueryException('mysql', $query, [], new RuntimeException('synthetic receipt failure'));
        }
    });

    $params = ($this->financeCall)('register_movements', $this->incomeActor, [
        'idempotency_key' => 'wire:rollback',
        'movements' => [[
            'type' => 'ingreso', 'date' => '2026-12-13', 'amount' => '0.10', 'category_id' => $category->id,
            'description' => 'Synthetic rollback description', 'more_description' => [['name' => 'Probe', 'price' => '0.01']],
        ], [
            'type' => 'egreso', 'date' => '2026-12-14', 'amount' => '0.01', 'category_id' => $category->id,
            'description' => 'Synthetic second movement',
        ]],
    ], 20);
    $response = ($this->postFinanceMcp)('tools/call', $params, 20)
        ->assertOk()->assertJsonPath('result.isError', true)
        ->assertJsonPath('result.content.0.text', 'movement_write_unavailable')
        ->assertJsonMissingPath('result.structuredContent')
        ->assertDontSee('synthetic receipt failure')->assertDontSee('Synthetic rollback description');

    expect($attempted)->toBeTrue()
        ->and(Illuminate\Support\Str::isUuid($response->json('result._meta.correlation_id')))->toBeTrue()
        ->and($business->fresh()->getRawOriginal('saldo_total'))->toBe('0.00');
    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('more_description_books', 0);
    $this->assertDatabaseCount('mcp_idempotency_records', 0);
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
        'list_categories', 'create_category', 'get_balance', 'list_movements', 'register_movements',
    ]);

    $creation = $tools['create_category'];
    expect($creation['inputSchema']['required'])->toEqualCanonicalizing(['name', 'type', 'idempotency_key'])
        ->and($creation['inputSchema']['properties']['type']['enum'])->toBe(['ingreso', 'egreso'])
        ->and($creation['inputSchema']['additionalProperties'])->toBeFalse()
        ->and($creation['annotations']['readOnlyHint'] ?? false)->toBeFalse()
        ->and($creation['_meta']['gateway/managed-idempotency-key'])->toBeTrue();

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

    $write = $tools['register_movements'];
    $schema = $write['inputSchema'];
    $item = $schema['properties']['movements']['items'];
    expect($schema['required'])->toEqualCanonicalizing(['idempotency_key', 'movements'])
        ->and(array_keys($schema['properties']))->toEqualCanonicalizing(['idempotency_key', 'movements'])
        ->and($schema['additionalProperties'])->toBeFalse()
        ->and($schema['properties']['idempotency_key']['maxLength'])->toBe(128)
        ->and($schema['properties']['movements']['minItems'])->toBe(1)
        ->and($item['additionalProperties'])->toBeFalse()
        ->and($item['properties']['date']['format'])->toBe('date')
        ->and($item['properties']['amount']['type'])->toBe('string')
        ->and($item['properties']['category_id']['type'])->toBe('integer')
        ->and($item['properties']['category_id']['minimum'])->toBe(1)
        ->and($item['properties']['more_description']['items']['additionalProperties'])->toBeFalse()
        ->and($write['annotations']['idempotentHint'])->toBeTrue()
        ->and($write['_meta']['gateway/managed-idempotency-key'])->toBeTrue();
    expect($tools['list_categories']['_meta'] ?? [])->not->toHaveKey('gateway/managed-idempotency-key')
        ->and($tools['get_balance']['_meta'] ?? [])->not->toHaveKey('gateway/managed-idempotency-key')
        ->and($tools['list_movements']['_meta'] ?? [])->not->toHaveKey('gateway/managed-idempotency-key');
});

it('executes all five finance tools on the canonical route with one technical and two user PATs', function (): void {
    $business = Business::query()->create(['currency' => 'Bs.', 'saldo_total' => '0.00']);
    $root = Category::query()->create(['name' => 'Fixture ledger']);
    $child = Category::query()->create(['name' => 'Fixture movements', 'category_id' => $root->id]);
    Category::query()->create(['name' => 'Hidden disabled', 'category_id' => $root->id, 'is_enabled' => false]);
    Category::query()->create(['name' => 'Hidden deleted', 'category_id' => $root->id])->delete();

    $post = $this->postFinanceMcp;
    $call = $this->financeCall;
    $success = static fn (array $params, int $id): TestResponse => $post('tools/call', $params, $id)
        ->assertOk()->assertJsonPath('id', $id)->assertJsonPath('result.isError', false);

    $success($call('list_categories', $this->incomeActor, ['include_disabled' => false], 1), 1)
        ->assertJsonCount(1, 'result.structuredContent.items')
        ->assertJsonPath('result.structuredContent.items.0.id', $root->id)
        ->assertJsonCount(1, 'result.structuredContent.items.0.children')
        ->assertJsonPath('result.structuredContent.items.0.children.0.id', $child->id);
    $success($call('get_balance', $this->expenseActor, [], 2), 2)
        ->assertJsonPath('result.structuredContent', ['balance' => '0.00', 'currency' => 'Bs.']);

    $incomeArgs = [
        'idempotency_key' => 'wire:income',
        'movements' => [[
            'type' => 'ingreso', 'description' => " Aporte sintético / válido \n",
            'date' => '2026-12-12', 'category_id' => $child->id, 'amount' => '00010.5',
        ]],
    ];
    $initialIncome = $call('register_movements', $this->incomeActor, $incomeArgs, 3);
    $incomeResult = $success($initialIncome, 3)
        ->assertJsonCount(1, 'result.structuredContent.movement_ids')
        ->assertJsonPath('result.structuredContent.balance', '10.50')
        ->assertJsonMissingPath('result.structuredContent.description')
        ->json('result.structuredContent');

    $expenseArgs = [
        'idempotency_key' => 'wire:expense',
        'movements' => [[
            'type' => 'egreso', 'description' => 'Egreso sintético', 'date' => '2026-12-13',
            'category_id' => $child->id, 'amount' => '12.25',
        ]],
    ];
    $expenseResult = $success($call('register_movements', $this->expenseActor, $expenseArgs, 4), 4)
        ->assertJsonCount(1, 'result.structuredContent.movement_ids')
        ->assertJsonPath('result.structuredContent.balance', '-1.75')
        ->json('result.structuredContent');

    // The delegated user PAT is reusable; the existing business receipt makes a retry safe.
    $post('tools/call', $call('register_movements', $this->incomeActor, $incomeArgs, 5), 5)
        ->assertOk()->assertJsonPath('result.structuredContent', $incomeResult);
    $retry = $incomeArgs;
    $retry['movements'][0] = ['amount' => '10.50', 'description' => 'Aporte sintético / válido', 'more_description' => []]
        + $retry['movements'][0];
    $success($call('register_movements', $this->incomeActor, $retry, 6), 6)
        ->assertJsonPath('result.structuredContent', $incomeResult);

    $injected = ['user_id' => $this->incomeActor->id, 'idempotency_key' => 'wire:injected'] + $expenseArgs;
    $post('tools/call', $call('register_movements', $this->expenseActor, $injected, 7), 7)
        ->assertOk()->assertJsonPath('result.isError', true)
        ->assertJsonPath('result.content.0.text', 'invalid_arguments');

    $success($call('list_movements', $this->incomeActor, [], 8), 8)
        ->assertJsonPath('result.structuredContent.page', 1)
        ->assertJsonPath('result.structuredContent.per_page', 25)
        ->assertJsonPath('result.structuredContent.total', 2)
        ->assertJsonPath('result.structuredContent.items.0.id', (int) $expenseResult['movement_ids'][0])
        ->assertJsonPath('result.structuredContent.items.0.amount', '12.25')
        ->assertJsonPath('result.structuredContent.items.1.id', (int) $incomeResult['movement_ids'][0])
        ->assertJsonPath('result.structuredContent.items.1.amount', '10.50');
    $success($call('get_balance', $this->expenseActor, [], 9), 9)
        ->assertJsonPath('result.structuredContent', ['balance' => '-1.75', 'currency' => 'Bs.']);

    $this->assertDatabaseHas('books', [
        'id' => $incomeResult['movement_ids'][0], 'user_id' => $this->incomeActor->id, 'type' => 'ingreso',
        'category_id' => $child->id, 'debe' => '0.00', 'haber' => '10.50', 'saldo' => '10.50',
    ])->assertDatabaseHas('books', [
        'id' => $expenseResult['movement_ids'][0], 'user_id' => $this->expenseActor->id, 'type' => 'egreso',
        'category_id' => $child->id, 'debe' => '12.25', 'haber' => '0.00', 'saldo' => '12.25',
    ])->assertDatabaseCount('books', 2)
        ->assertDatabaseCount('mcp_idempotency_records', 2);
    $this->assertDatabaseHas('businesses', ['id' => $business->id, 'saldo_total' => '-1.75']);
    expect(auth()->id())->toBeNull();
});
