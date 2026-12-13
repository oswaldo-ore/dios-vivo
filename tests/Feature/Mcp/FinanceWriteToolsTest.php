<?php

declare(strict_types=1);

use App\Mcp\Presentation\Servers\McpServer;
use App\Mcp\Presentation\Tools\Finance\RegisterExpenseTool;
use App\Mcp\Presentation\Tools\Finance\RegisterIncomeTool;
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
    protected array $tools = [RegisterIncomeTool::class, RegisterExpenseTool::class];
}

function financeWriteArguments(int $category, array $overrides = []): array
{
    return $overrides + [
        'idempotency_key' => 'fixture:write-1',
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

it('advertises independent idempotent SDK tools with the same closed write schema', function (): void {
    FinanceWriteSdkTestServer::tools()->assertRegistered([RegisterIncomeTool::class, RegisterExpenseTool::class]);

    foreach ([RegisterIncomeTool::class => 'register_income', RegisterExpenseTool::class => 'register_expense'] as $class => $name) {
        $tool = $this->app->make($class)->toArray();
        expect($tool['name'])->toBe($name)
            ->and($tool['annotations']['idempotentHint'])->toBeTrue()
            ->and($tool['inputSchema']['required'])->toBe(['idempotency_key', 'date', 'amount', 'description', 'category_id'])
            ->and($tool['inputSchema']['additionalProperties'])->toBeFalse()
            ->and($tool['inputSchema']['properties']['amount']['type'])->toBe('string')
            ->and($tool['inputSchema']['properties']['category_id']['type'])->toBe('integer')
            ->and($tool['outputSchema']['required'])->toBe(['movement_id', 'date', 'category_id', 'type', 'amount', 'balance']);
    }
});

it('uses the scoped actor, accepts a stored disabled category, and keeps credit and debit exact', function (): void {
    $this->actingAs($this->webUser);
    $input = financeWriteArguments($this->category->id, ['description' => "  Aporte único \n"]);
    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, $input)
        ->assertOk()
        ->assertStructuredContentPaths([
            'date' => '2024-02-29', 'category_id' => $this->category->id,
            'type' => 'ingreso', 'amount' => '0.10', 'balance' => '0.10',
        ])->assertDontSee('Aporte único');
    $expenseDescription = str_repeat('ñ', 1000);
    $expense = financeWriteArguments($this->category->id, [
        'idempotency_key' => str_repeat('k', 128), 'amount' => '0.29', 'description' => " \t{$expenseDescription}  ",
    ]);
    FinanceWriteSdkTestServer::tool(RegisterExpenseTool::class, $expense)
        ->assertOk()
        ->assertStructuredContentPaths(['type' => 'egreso', 'amount' => '0.29', 'balance' => '-0.19']);

    $ledger = DB::table('books')->orderBy('id')->get([
        'user_id', 'category_id', 'type', 'description', 'date',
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
        ])->and(financeWriteBalance($this->business->id))->toBe('-0.19')
        ->and(auth()->id())->toBe($this->webUser->id);
    $this->assertDatabaseCount('mcp_idempotency_records', 2);
});

it('preserves an exact cent at a balance where DOUBLE would lose it and rejects overflow atomically', function (): void {
    $this->business->forceFill(['saldo_total' => '1000000000000000.00'])->save();
    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, financeWriteArguments($this->category->id, ['amount' => '0.01']))
        ->assertOk()->assertStructuredContentPaths(['balance' => '1000000000000000.01']);
    expect(financeWriteBalance($this->business->id))->toBe('1000000000000000.01');

    $this->business->forceFill(['saldo_total' => '9999999999999999.99'])->save();
    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, financeWriteArguments($this->category->id, [
        'amount' => '0.01', 'idempotency_key' => 'overflow',
    ]))->assertHasErrors(['balance_out_of_range']);
    expect(financeWriteBalance($this->business->id))->toBe('9999999999999999.99');
    $this->assertDatabaseCount('books', 1);
    $this->assertDatabaseCount('mcp_idempotency_records', 1);
});

it('replays normalized retries from the durable receipt without mutating the ledger and rejects changed payloads', function (): void {
    $input = financeWriteArguments($this->category->id, ['amount' => '00012.3', 'description' => " receipt note \n"]);
    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, $input)->assertOk();
    $record = DB::table('mcp_idempotency_records')->sole();
    $result = json_decode($record->stored_result, true, flags: JSON_THROW_ON_ERROR);
    $expectedHash = hash('sha256', '{"amount":"12.30","category_id":'.$this->category->id
        .',"date":"2024-02-29","description":"receipt note"}');
    expect($record->payload_hash)->toBe($expectedHash)
        ->and((string) $record->user_id)->toBe($this->actor->gatewayActorId())
        ->and((string) $record->business_id)->toBe((string) $this->business->id)
        ->and($result)->toMatchArray(['amount' => '12.30', 'balance' => '12.30'])
        ->and(array_keys($result))->toEqualCanonicalizing(['movement_id', 'date', 'category_id', 'type', 'amount', 'balance'])
        ->and($result['movement_id'])->toBe((string) DB::table('books')->sole()->id);

    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, financeWriteArguments($this->category->id, [
        'idempotency_key' => 'later-write', 'amount' => '1.00',
    ]))->assertOk();
    $this->category->delete();

    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, financeWriteArguments($this->category->id, [
        'amount' => '12.30', 'description' => 'receipt note',
    ]))->assertOk()->assertStructuredContentPaths($result);
    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, financeWriteArguments($this->category->id, [
        'amount' => '12.31', 'description' => 'receipt note',
    ]))->assertHasErrors(['idempotency_conflict']);

    expect(financeWriteBalance($this->business->id))->toBe('13.30')
        ->and(DB::table('mcp_idempotency_records')->where('idempotency_key', $input['idempotency_key'])->sole()->stored_result)
        ->toBe($record->stored_result);
    $this->assertDatabaseCount('books', 2);
    $this->assertDatabaseCount('mcp_idempotency_records', 2);
});

it('scopes case-sensitive keys independently by business, actor and tool', function (): void {
    $input = financeWriteArguments($this->category->id, ['idempotency_key' => 'Scoped-Key']);
    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, $input)->assertOk();
    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, ['idempotency_key' => 'scoped-key'] + $input)->assertOk();
    FinanceWriteSdkTestServer::tool(RegisterExpenseTool::class, $input)->assertOk();
    FinanceWriteSdkTestServer::tool(RegisterExpenseTool::class, $input)
        ->assertOk()->assertStructuredContentPaths(['type' => 'egreso', 'balance' => '0.10']);

    financeWriteScopedActor($this->mcpRequest, $this->webUser);
    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, $input)->assertOk();
    expect(financeWriteBalance($this->business->id))->toBe('0.20');

    $this->business->delete();
    $otherBusiness = Business::query()->create(['whatsapp_instance' => 'otherbiz']);
    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, $input)->assertOk();
    expect(financeWriteBalance($otherBusiness->id))->toBe('0.10')
        ->and(DB::table('mcp_idempotency_records')->where('business_id', $this->business->id)->count())->toBe(4)
        ->and(DB::table('mcp_idempotency_records')->where('business_id', $otherBusiness->id)->count())->toBe(1);
    $this->assertDatabaseCount('books', 5);
});

it('fails explicitly for missing or soft-deleted categories and a missing business', function (): void {
    FinanceWriteSdkTestServer::tool(RegisterExpenseTool::class, financeWriteArguments($this->category->id + 1))
        ->assertHasErrors(['category_not_found']);
    $this->category->delete();
    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, financeWriteArguments($this->category->id))
        ->assertHasErrors(['category_not_found']);

    $this->business->delete();
    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, financeWriteArguments($this->category->id))
        ->assertHasErrors(['business_uninitialized']);

    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('mcp_idempotency_records', 0);
    expect(Business::query()->count())->toBe(0);
});

it('uses the first active business when several exist', function (): void {
    $other = Business::query()->create(['whatsapp_instance' => 'otherbiz']);

    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, financeWriteArguments($this->category->id))
        ->assertOk();

    expect(financeWriteBalance($this->business->id))->toBe('0.10')
        ->and(financeWriteBalance($other->id))->toBe('0.00');
    $this->assertDatabaseCount('books', 1);
});

it('rejects invalid arguments in both tools without persisting anything', function (array $invalid): void {
    $arguments = financeWriteArguments($this->category->id, $invalid);
    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, $arguments)->assertHasErrors(['invalid_arguments']);
    FinanceWriteSdkTestServer::tool(RegisterExpenseTool::class, $arguments)->assertHasErrors(['invalid_arguments']);

    expect(financeWriteBalance($this->business->id))->toBe('0.00');
    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('mcp_idempotency_records', 0);
})->with([
    'injected actor' => [['user_id' => 1]],
    'injected type' => [['type' => 'ingreso']],
    'key punctuation' => [['idempotency_key' => 'bad/key']],
    'too long key' => [['idempotency_key' => str_repeat('x', 129)]],
    'whitespace in key' => [['idempotency_key' => ' bad']],
    'date leap day' => [['date' => '2026-02-29']],
    'date width' => [['date' => '2024-2-09']],
    'date before MySQL years' => [['date' => '0999-12-31']],
    'date timestamp' => [['date' => '2024-02-29T01:00:00Z']],
    'float amount' => [['amount' => 1.2]],
    'exponent amount' => [['amount' => '0.10e2']],
    'amount range' => [['amount' => '1000000.00']],
    'unicode blank description' => [['description' => "\u{00a0} \n"]],
    'long description' => [['description' => str_repeat('ñ', 1001)]],
    'string category' => [['category_id' => '1']],
    'float category' => [['category_id' => 1.0]],
    'zero category' => [['category_id' => 0]],
]);

it('requires all five arguments and never falls back to the web actor', function (): void {
    $input = financeWriteArguments($this->category->id);
    foreach (array_keys($input) as $key) {
        FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, array_diff_key($input, [$key => true]))
            ->assertHasErrors(['invalid_arguments']);
    }

    $this->actingAs($this->webUser);
    $this->mcpRequest->attributes->remove(GatewayFinancialActor::class);
    FinanceWriteSdkTestServer::tool(RegisterExpenseTool::class, $input)->assertHasErrors(['actor_required']);
    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('mcp_idempotency_records', 0);
});

it('rolls back the inserted movement and updated balance when persisting the receipt fails', function (): void {
    config(['app.debug' => true]);
    $private = 'Synthetic private financial description';
    $input = financeWriteArguments($this->category->id, ['description' => $private, 'amount' => '12.34']);
    $businessId = $this->business->id;
    $during = [];
    $failOnce = true;
    DB::connection()->beforeExecuting(function (string $sql, array $bindings) use ($businessId, $private, &$during, &$failOnce): void {
        if ($failOnce && str_starts_with($sql, 'insert into `mcp_idempotency_records`')) {
            $failOnce = false;
            $during = [DB::table('books')->count(), financeWriteBalance($businessId)];
            throw new QueryException('synthetic', $sql, $bindings, new RuntimeException($private));
        }
    });
    $logs = new ArrayObject;
    Log::listen(function (MessageLogged $entry) use ($logs): void {
        $logs[] = [$entry->message, $entry->context];
    });
    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, $input)
        ->assertHasErrors(['movement_write_unavailable'])
        ->assertDontSee([$private, 'mcp_idempotency_records', $input['idempotency_key']]);

    expect($during)->toBe([1, '12.34'])
        ->and($logs->getArrayCopy())->toBe([])
        ->and(financeWriteBalance($businessId))->toBe('0.00');
    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('mcp_idempotency_records', 0);

    FinanceWriteSdkTestServer::tool(RegisterIncomeTool::class, $input)
        ->assertOk()->assertStructuredContentPaths(['balance' => '12.34']);
    $this->assertDatabaseCount('books', 1);
    $this->assertDatabaseCount('mcp_idempotency_records', 1);
});
