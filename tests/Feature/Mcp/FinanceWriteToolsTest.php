<?php

declare(strict_types=1);

use App\Mcp\Presentation\Servers\McpServer;
use App\Mcp\Presentation\Tools\Finance\RegisterMovementsTool;
use App\Models\Business;
use App\Models\Category;
use App\Models\User;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\SeedsRoles;

uses(DatabaseTransactions::class, SeedsRoles::class);

final class FinanceWriteSdkTestServer extends McpServer
{
    protected array $tools = [RegisterMovementsTool::class];
}

function financeWriteArguments(int $category, array $overrides = []): array
{
    return [
        'idempotency_key' => $overrides['idempotency_key'] ?? 'fixture:write-1',
        'movements' => [financeWriteMovement($category, array_diff_key($overrides, ['idempotency_key' => true]))],
    ];
}

function financeWriteMovement(int $category, array $overrides = []): array
{
    return $overrides + [
        'type' => 'ingreso',
        'date' => '2024-02-29',
        'amount' => '0.10',
        'description' => 'Synthetic receipt description',
        'category_id' => $category,
    ];
}

function financeWriteBalance(int $id): string
{
    return DB::table('businesses')->where('id', $id)->value(DB::raw('CAST(saldo_total AS CHAR)'));
}

function financeWriteScopedActor(Request $request, User $actor): void
{
    $request->attributes->set(GatewayFinancialActor::class, $actor);
}

beforeEach(function (): void {
    $this->seedRoles();
    $this->webUser = $this->createAdminUser('finance-web@example.test', '910001');
    $this->actor = $this->createAdminUser('finance-actor@example.test', '910002');
    $this->business = Business::query()->create(['saldo_total' => '0.00']);
    $this->category = Category::query()->create(['name' => 'Fixture disabled category', 'is_enabled' => false]);

    $this->mcpRequest = Request::create('/mcp/dios-vivo', 'POST');
    financeWriteScopedActor($this->mcpRequest, $this->actor);
    $this->app->instance('request', $this->mcpRequest);
    // Keep tests runnable while only the production registration/provider owner works on the wiring.
});

it('advertises one idempotent SDK tool with a closed nested batch schema', function (): void {
    FinanceWriteSdkTestServer::tools()->assertRegistered([RegisterMovementsTool::class]);

    $tool = $this->app->make(RegisterMovementsTool::class)->toArray();
    $input = $tool['inputSchema'];
    $list = $input['properties']['movements'];
    $item = $list['items'];
    $detail = $item['properties']['more_description']['items'];
    expect($tool['name'])->toBe('register_movements')
        ->and($tool['annotations']['idempotentHint'])->toBeTrue()
        ->and($input['required'])->toEqualCanonicalizing(['idempotency_key', 'movements'])
        ->and($input['additionalProperties'])->toBeFalse()
        ->and($list['type'])->toBe('array')
        ->and($list['minItems'])->toBe(1)
        ->and($item['required'])->toEqualCanonicalizing(['type', 'date', 'amount', 'category_id'])
        ->and($item['additionalProperties'])->toBeFalse()
        ->and($item['properties']['amount']['type'])->toBe('string')
        ->and($item['properties']['category_id']['type'])->toBe('integer')
        ->and($detail['required'])->toEqualCanonicalizing(['name', 'price'])
        ->and($detail['additionalProperties'])->toBeFalse()
        ->and($detail['properties']['price']['type'])->toBe('string')
        ->and($tool['outputSchema']['required'])->toEqualCanonicalizing(['movement_ids', 'balance'])
        ->and($tool['outputSchema']['properties']['movement_ids']['items']['type'])->toBe('string');
});

it('uses the scoped actor, accepts a stored disabled category, and keeps credit and debit exact', function (): void {
    $this->actingAs($this->webUser);
    $second = Category::query()->create(['name' => 'Second synthetic category']);
    $expenseDescription = str_repeat('ñ', 1000);
    $input = [
        'idempotency_key' => str_repeat('k', 128),
        'movements' => [
            financeWriteMovement($this->category->id, [
                'description' => "  Aporte único \n",
                'more_description' => [['name' => 'Second', 'price' => '5.60'], ['name' => 'First', 'price' => '0.01']],
            ]),
            financeWriteMovement($second->id, ['type' => 'egreso', 'date' => '2024-03-01',
                'amount' => '0.29', 'description' => " \t{$expenseDescription}  "]),
        ],
    ];
    $response = FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $input)
        ->assertOk()->assertDontSee('Aporte único');

    $ledger = DB::table('books')->orderBy('id')->get([
        'id', 'user_id', 'category_id', 'type', 'description', 'date',
        DB::raw('CAST(debe AS CHAR) AS debe'), DB::raw('CAST(haber AS CHAR) AS haber'), DB::raw('CAST(saldo AS CHAR) AS saldo'),
    ]);
    expect($ledger)->toHaveCount(2)
        ->and((string) $ledger[0]->user_id)->toBe($this->actor->gatewayActorId())
        ->and((string) $ledger[1]->user_id)->toBe($this->actor->gatewayActorId())
        ->and((array) $ledger[0])->toMatchArray([
            'debe' => '0.00', 'haber' => '0.10', 'saldo' => '0.10', 'type' => 'ingreso',
            'date' => '2024-02-29', 'category_id' => $this->category->id, 'description' => 'Aporte único',
        ])->and((array) $ledger[1])->toMatchArray([
            'debe' => '0.29', 'haber' => '0.00', 'saldo' => '0.29', 'type' => 'egreso', 'description' => $expenseDescription,
            'date' => '2024-03-01', 'category_id' => $second->id,
        ])->and(financeWriteBalance($this->business->id))->toBe('-0.19')
        ->and(auth()->id())->toBe($this->webUser->id);
    $response->assertStructuredContentPaths(['movement_ids' => [(string) $ledger[0]->id, (string) $ledger[1]->id], 'balance' => '-0.19']);
    $details = DB::table('more_description_books')->where('book_id', $ledger[0]->id)->orderBy('id')->get(['nombre', 'precio']);
    expect($details->pluck('nombre')->all())->toBe(['Second', 'First'])
        ->and($details->pluck('precio')->all())->toBe(['5.600000', '0.010000']);
    $this->assertDatabaseCount('more_description_books', 2);
    $this->assertDatabaseCount('mcp_idempotency_records', 1);
});

it('treats movement and detail ordering as part of the idempotency fingerprint', function (): void {
    $input = financeWriteArguments($this->category->id, [
        'more_description' => [['name' => 'B', 'price' => '0.01'], ['name' => 'A', 'price' => '0.02']],
    ]);
    $input['movements'][] = financeWriteMovement($this->category->id, ['type' => 'egreso', 'amount' => '0.03']);
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $input)->assertOk();

    $reordered = $input;
    $reordered['movements'] = array_reverse($reordered['movements']);
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $reordered)->assertHasErrors(['idempotency_conflict']);
    $reordered = $input;
    $reordered['movements'][0]['more_description'] = array_reverse($reordered['movements'][0]['more_description']);
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $reordered)->assertHasErrors(['idempotency_conflict']);

    $this->assertDatabaseCount('books', 2);
    $this->assertDatabaseCount('more_description_books', 2);
    $this->assertDatabaseCount('mcp_idempotency_records', 1);
});

it('preserves an exact cent at a balance where DOUBLE would lose it and rejects overflow atomically', function (): void {
    $this->business->forceFill(['saldo_total' => '1000000000000000.00'])->save();
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, financeWriteArguments($this->category->id, ['amount' => '0.01']))
        ->assertOk()->assertStructuredContentPaths(['balance' => '1000000000000000.01']);
    expect(financeWriteBalance($this->business->id))->toBe('1000000000000000.01');

    $this->business->forceFill(['saldo_total' => '9999999999999999.99'])->save();
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, financeWriteArguments($this->category->id, [
        'amount' => '0.01', 'idempotency_key' => 'overflow',
    ]))->assertHasErrors(['balance_out_of_range']);
    expect(financeWriteBalance($this->business->id))->toBe('9999999999999999.99');
    $this->assertDatabaseCount('books', 1);
    $this->assertDatabaseCount('mcp_idempotency_records', 1);
});

it('stores the maximum movement amount and six-place detail and shares keyed replay with the admin route', function (): void {
    $input = financeWriteArguments($this->category->id, [
        'amount' => '9999999999999999.99',
        'more_description' => [['name' => ' precise detail ', 'price' => '1.123456']],
    ]);
    unset($input['movements'][0]['description']);

    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $input)->assertOk()
        ->assertStructuredContentPaths(['balance' => '9999999999999999.99']);
    $book = DB::table('books')->sole();
    expect($book->haber)->toBe('9999999999999999.99')
        ->and($book->saldo)->toBe('9999999999999999.99')
        ->and($book->description)->toBe('')
        ->and(DB::table('more_description_books')->value('precio'))->toBe('1.123456');

    $input['movements'][0]['description'] = ' ';
    $input['movements'][0]['category_id'] = (string) $this->category->id;
    $input['movements'][0]['more_description'][0]['name'] = 'precise detail';
    $this->actingAs($this->actor)->postJson('/admin/book', $input, ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()->assertJsonPath('data', '9999999999999999.99');

    $this->assertDatabaseCount('books', 1);
    $this->assertDatabaseCount('more_description_books', 1);
    $this->assertDatabaseCount('mcp_idempotency_records', 1);
});

it('replays normalized retries from the durable receipt without mutating the ledger and rejects changed payloads', function (): void {
    $input = financeWriteArguments($this->category->id, ['amount' => '00012.3', 'description' => " receipt note \n"]);
    $input['movements'][0]['more_description'] = [['name' => ' receipt detail ', 'price' => '0001.2']];
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $input)->assertOk();
    $record = DB::table('mcp_idempotency_records')->sole();
    $result = json_decode($record->stored_result, true, flags: JSON_THROW_ON_ERROR);
    expect($record->payload_hash)->toMatch('/\A[0-9a-f]{64}\z/')
        ->and($record->tool)->toBe('register_movements')
        ->and((string) $record->user_id)->toBe($this->actor->gatewayActorId())
        ->and((string) $record->business_id)->toBe((string) $this->business->id)
        ->and($result)->toEqual(['movement_ids' => [(string) DB::table('books')->sole()->id], 'balance' => '12.30']);

    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, financeWriteArguments($this->category->id, [
        'idempotency_key' => 'later-write', 'amount' => '1.00',
    ]))->assertOk();
    $this->category->delete();

    $retry = financeWriteArguments($this->category->id, [
        'amount' => '12.30', 'description' => 'receipt note',
        'more_description' => [['name' => 'receipt detail', 'price' => '1.200000']],
    ]);
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $retry)->assertOk()->assertStructuredContentPaths($result);
    $retry['movements'][0]['more_description'][0]['price'] = '1.21';
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $retry)->assertHasErrors(['idempotency_conflict']);
    $retry['movements'][0]['more_description'][0]['price'] = '1.20';
    $retry['movements'][0]['amount'] = '12.31';
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $retry)->assertHasErrors(['idempotency_conflict']);

    expect(financeWriteBalance($this->business->id))->toBe('13.30')
        ->and(DB::table('mcp_idempotency_records')->where('idempotency_key', $input['idempotency_key'])->sole()->stored_result)
        ->toBe($record->stored_result);
    $this->assertDatabaseCount('books', 2);
    $this->assertDatabaseCount('mcp_idempotency_records', 2);
});

it('scopes case-sensitive keys independently by business and actor while retaining historical tool receipts', function (): void {
    $input = financeWriteArguments($this->category->id, ['idempotency_key' => 'Scoped-Key']);
    DB::table('mcp_idempotency_records')->insert([
        'business_id' => $this->business->id, 'user_id' => $this->actor->id, 'tool' => 'register_income',
        'idempotency_key' => 'Scoped-Key', 'payload_hash' => str_repeat('a', 64), 'stored_result' => '{"movement_id":"1"}',
    ]);
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $input)->assertOk();
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, ['idempotency_key' => 'scoped-key'] + $input)->assertOk();
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $input)
        ->assertOk()->assertStructuredContentPaths(['balance' => '0.10']);

    financeWriteScopedActor($this->mcpRequest, $this->webUser);
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $input)->assertOk();
    expect(financeWriteBalance($this->business->id))->toBe('0.30');

    $this->business->delete();
    $otherBusiness = Business::query()->create(['whatsapp_instance' => 'otherbiz']);
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $input)->assertOk();
    expect(financeWriteBalance($otherBusiness->id))->toBe('0.10')
        ->and(DB::table('mcp_idempotency_records')->where('business_id', $this->business->id)->count())->toBe(4)
        ->and(DB::table('mcp_idempotency_records')->where('business_id', $otherBusiness->id)->count())->toBe(1);
    $this->assertDatabaseCount('books', 4);
});

it('fails explicitly for missing or soft-deleted categories and a missing business', function (): void {
    $writes = [];
    DB::connection()->beforeExecuting(static function (string $sql) use (&$writes): void {
        if (preg_match('/\A(insert into|update) `(?:books|more_description_books|businesses|mcp_idempotency_records)`/i', $sql)) {
            $writes[] = $sql;
        }
    });
    $batch = financeWriteArguments($this->category->id);
    $missing = (int) DB::table('categories')->max('id') + 1;
    $batch['movements'][] = financeWriteMovement($missing, ['type' => 'egreso']);
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $batch)
        ->assertHasErrors(['category_not_found']);
    $deleted = Category::query()->create(['name' => 'Deleted fixture']);
    $deleted->delete();
    $batch['movements'][1]['category_id'] = $deleted->id;
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $batch)
        ->assertHasErrors(['category_not_found']);
    expect($writes)->toBe([]);

    $this->business->delete();
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, financeWriteArguments($this->category->id))
        ->assertHasErrors(['business_uninitialized']);

    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('mcp_idempotency_records', 0);
    expect(Business::query()->count())->toBe(0);
});

it('uses the first active business when several exist', function (): void {
    $other = Business::query()->create(['whatsapp_instance' => 'otherbiz']);

    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, financeWriteArguments($this->category->id))
        ->assertOk();

    expect(financeWriteBalance($this->business->id))->toBe('0.10')
        ->and(financeWriteBalance($other->id))->toBe('0.00');
    $this->assertDatabaseCount('books', 1);
});

it('rejects invalid batch item arguments without persisting anything', function (array $invalid): void {
    $arguments = financeWriteArguments($this->category->id, $invalid);
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $arguments)->assertHasErrors(['invalid_arguments']);

    expect(financeWriteBalance($this->business->id))->toBe('0.00');
    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('mcp_idempotency_records', 0);
})->with([
    'injected actor' => [['user_id' => 1]],
    'unsupported type' => [['type' => 'transferencia']],
    'key punctuation' => [['idempotency_key' => 'bad/key']],
    'too long key' => [['idempotency_key' => str_repeat('x', 129)]],
    'whitespace in key' => [['idempotency_key' => ' bad']],
    'date leap day' => [['date' => '2026-02-29']],
    'date width' => [['date' => '2024-2-09']],
    'date before MySQL years' => [['date' => '0999-12-31']],
    'date timestamp' => [['date' => '2024-02-29T01:00:00Z']],
    'float amount' => [['amount' => 1.2]],
    'exponent amount' => [['amount' => '0.10e2']],
    'amount range' => [['amount' => '10000000000000000.00']],
    'long description' => [['description' => str_repeat('ñ', 1001)]],
    'string category' => [['category_id' => '1']],
    'float category' => [['category_id' => 1.0]],
    'boolean category' => [['category_id' => true]],
    'zero category' => [['category_id' => 0]],
    'unexpected detail key' => [['more_description' => [['name' => 'x', 'price' => '0.10', 'user_id' => 1]]]],
    'invalid detail price' => [['more_description' => [['name' => 'x', 'price' => 0.1]]]],
    'excess detail scale' => [['more_description' => [['name' => 'x', 'price' => '0.1234567']]]],
    'oversized detail name' => [['more_description' => [['name' => str_repeat('ñ', 256), 'price' => '0.10']]]],
]);

it('requires a nonempty batch and all required item fields and never falls back to the web actor', function (): void {
    $input = financeWriteArguments($this->category->id);
    foreach (array_keys($input) as $key) {
        FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, array_diff_key($input, [$key => true]))
            ->assertHasErrors(['invalid_arguments']);
    }
    foreach (['type', 'date', 'amount', 'category_id'] as $key) {
        $incomplete = $input;
        unset($incomplete['movements'][0][$key]);
        FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $incomplete)->assertHasErrors(['invalid_arguments']);
    }
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, ['movements' => []] + $input)
        ->assertHasErrors(['invalid_arguments']);

    $this->actingAs($this->webUser);
    $this->mcpRequest->attributes->remove(GatewayFinancialActor::class);
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $input)->assertHasErrors(['actor_required']);

    $this->mcpRequest->attributes->set(GatewayFinancialActor::class, new class implements GatewayFinancialActor
    {
        public function gatewayActorId(): string
        {
            return '18446744073709551616';
        }
    });
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $input)->assertHasErrors(['actor_required']);

    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('mcp_idempotency_records', 0);
});

it('rolls back the inserted movement and updated balance when persisting the receipt fails', function (): void {
    config(['app.debug' => true]);
    $private = 'Synthetic private financial description';
    $input = financeWriteArguments($this->category->id, [
        'description' => $private, 'amount' => '12.34', 'more_description' => [['name' => 'Probe', 'price' => '0.01']],
    ]);
    $input['movements'][] = financeWriteMovement($this->category->id, ['type' => 'egreso', 'amount' => '0.10']);
    $businessId = $this->business->id;
    $during = [];
    $failOnce = true;
    DB::connection()->beforeExecuting(function (string $sql, array $bindings) use ($businessId, $private, &$during, &$failOnce): void {
        if ($failOnce && str_starts_with($sql, 'insert into `mcp_idempotency_records`')) {
            $failOnce = false;
            $during = [DB::table('books')->count(), DB::table('more_description_books')->count(), financeWriteBalance($businessId)];
            throw new QueryException('synthetic', $sql, $bindings, new RuntimeException($private));
        }
    });
    $logs = new ArrayObject;
    Log::listen(function (MessageLogged $entry) use ($logs): void {
        $logs[] = [$entry->message, $entry->context];
    });
    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $input)
        ->assertHasErrors(['movement_write_unavailable'])
        ->assertDontSee([$private, 'mcp_idempotency_records', $input['idempotency_key']]);

    expect($during)->toBe([2, 1, '12.24'])
        ->and($logs->getArrayCopy())->toBe([])
        ->and(financeWriteBalance($businessId))->toBe('0.00');
    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('more_description_books', 0);
    $this->assertDatabaseCount('mcp_idempotency_records', 0);

    FinanceWriteSdkTestServer::tool(RegisterMovementsTool::class, $input)
        ->assertOk()->assertStructuredContentPaths(['balance' => '12.24']);
    $this->assertDatabaseCount('books', 2);
    $this->assertDatabaseCount('mcp_idempotency_records', 1);
});
