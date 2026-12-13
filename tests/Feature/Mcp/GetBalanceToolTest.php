<?php

declare(strict_types=1);

use App\Mcp\Presentation\Servers\McpServer;
use App\Mcp\Presentation\Tools\Finance\GetBalanceTool;
use App\Models\Business;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SeedsRoles;

uses(RefreshDatabase::class, SeedsRoles::class);

final class GetBalanceSdkTestServer extends McpServer
{
    protected array $tools = [GetBalanceTool::class];
}

/** @return list<string> */
function getBalanceToolQueries(Closure $invoke): array
{
    $connection = DB::connection();
    $connection->flushQueryLog();
    $connection->enableQueryLog();

    try {
        $invoke();

        return array_column($connection->getQueryLog(), 'query');
    } finally {
        $connection->disableQueryLog();
        $connection->flushQueryLog();
    }
}

beforeEach(function (): void {
    $this->seedRoles();
    $this->balanceActor = $this->createAdminUser('get-balance@example.test', '9881');
    $this->balanceRequest = Request::create('/mcp/dios-vivo', 'POST');
    $this->balanceRequest->attributes->set(GatewayFinancialActor::class, $this->balanceActor);
    $this->app->instance('request', $this->balanceRequest);
});

it('advertises the tool and its empty input and structured string output schemas through the SDK', function (): void {
    GetBalanceSdkTestServer::tools()->assertRegistered(GetBalanceTool::class);
    $schema = $this->app->make(GetBalanceTool::class)->toArray();

    expect($schema['name'])->toBe('get_balance')
        ->and($schema['annotations']['readOnlyHint'])->toBeTrue()
        ->and($schema['inputSchema']['type'])->toBe('object')
        ->and($schema['inputSchema']['additionalProperties'])->toBeFalse()
        ->and((array) $schema['inputSchema']['properties'])->toBe([])
        ->and($schema['outputSchema']['required'])->toBe(['balance', 'currency'])
        ->and($schema['outputSchema']['properties']['balance']['type'])->toBe('string')
        ->and($schema['outputSchema']['properties']['currency']['type'])->toBe('string');
});

it('returns a two-place decimal string and the stored currency, with exactly one bounded read', function (
    string $stored,
    string $expected,
): void {
    $deleted = Business::query()->create([
        'currency' => 'wrong currency',
        'saldo_total' => '900.25',
        'whatsapp_instance' => 'deleted',
    ]);
    $deleted->delete();
    Business::query()->create(['currency' => 'us dollars', 'saldo_total' => $stored]);

    $queries = getBalanceToolQueries(fn () => GetBalanceSdkTestServer::tool(GetBalanceTool::class)
        ->assertOk()
        ->assertHasNoErrors()
        ->assertStructuredContentPaths(['balance' => $expected, 'currency' => 'us dollars']));

    expect($queries)->toHaveCount(1)
        ->and(strtolower($queries[0]))->toStartWith('select ')
        ->and($queries[0])->toContain('`businesses`.`deleted_at` is null', 'limit 1');
    expect(Business::withTrashed()->count())->toBe(2);
})->with([
    'negative with trailing zero' => ['-12.4', '-12.40'],
    'sixteen integral digits' => ['1000000000000000.5', '1000000000000000.50'],
]);

it('returns the schema default balance and currency when the existing business uses both defaults', function (): void {
    Business::query()->create([]);

    GetBalanceSdkTestServer::tool(GetBalanceTool::class)
        ->assertOk()
        ->assertStructuredContentPaths(['balance' => '0.00', 'currency' => 'Bs.']);
});

it('returns business_uninitialized with no fallback insert when only a deleted business exists', function (): void {
    Business::query()->create(['currency' => 'old'])->delete();

    $queries = getBalanceToolQueries(fn () => GetBalanceSdkTestServer::tool(GetBalanceTool::class)
        ->assertHasErrors(['business_uninitialized']));

    expect($queries)->toHaveCount(1)->and(strtolower($queries[0]))->toStartWith('select ');
    expect(Business::withTrashed()->count())->toBe(1)->and(Business::query()->count())->toBe(0);
});

it('returns the first active business by id when several exist, without writing', function (): void {
    $first = Business::query()->create(['whatsapp_instance' => 'first', 'saldo_total' => '10.00']);
    foreach (['second', 'third'] as $instance) {
        Business::query()->create(['whatsapp_instance' => $instance, 'saldo_total' => '20.00']);
    }

    $queries = getBalanceToolQueries(fn () => GetBalanceSdkTestServer::tool(GetBalanceTool::class)
        ->assertOk()
        ->assertStructuredContentPaths(['balance' => '10.00', 'currency' => 'Bs.']));

    expect($queries)->toHaveCount(1)
        ->and(strtolower($queries[0]))->toStartWith('select ')
        ->and($queries[0])->toContain('limit 1');
    expect(Business::query()->count())->toBe(3)
        ->and($first->fresh()->saldo_total)->toBe('10.00');
});

it('returns a safe error rather than guessing a blank currency', function (): void {
    Business::query()->create(['currency' => '   ']);

    GetBalanceSdkTestServer::tool(GetBalanceTool::class)->assertHasErrors(['business_balance_unavailable']);
});

it('returns a safe error for an overflowing balance in a legacy DOUBLE schema', function (): void {
    // Shadow the migrated table only on this connection; never downgrade the test ledger.
    DB::statement('CREATE TEMPORARY TABLE businesses (
        id BIGINT UNSIGNED PRIMARY KEY,
        currency VARCHAR(255) NOT NULL,
        saldo_total DOUBLE NOT NULL,
        deleted_at TIMESTAMP NULL
    ) ENGINE=InnoDB');
    try {
        DB::table('businesses')->insert(['id' => 1, 'currency' => 'Bs.', 'saldo_total' => '1e120']);

        GetBalanceSdkTestServer::tool(GetBalanceTool::class)->assertHasErrors(['business_balance_unavailable']);
    } finally {
        DB::statement('DROP TEMPORARY TABLE businesses');
    }
});

it('passes the exact request actor through the DTO and Action to the repository port', function (): void {
    $repository = Mockery::mock(BusinessRepositoryInterface::class);
    $repository->shouldReceive('getFirst')->once()->withArgs(
        fn (FinancialActor $actor): bool => $actor->userId === $this->balanceActor->gatewayActorId(),
    )
        ->andReturn(['balance' => '1.20', 'currency' => 'Bs.']);
    $this->app->instance(BusinessRepositoryInterface::class, $repository);

    GetBalanceSdkTestServer::tool(GetBalanceTool::class)
        ->assertOk()
        ->assertStructuredContentPaths(['balance' => '1.20', 'currency' => 'Bs.']);
});

it('rejects injected arguments or an absent request actor before performing any database query', function (): void {
    Business::query()->create([]);
    $this->actingAs($this->balanceActor);

    $queries = getBalanceToolQueries(function (): void {
        GetBalanceSdkTestServer::tool(GetBalanceTool::class, ['actor_id' => 999])
            ->assertHasErrors(['invalid_arguments']);
        GetBalanceSdkTestServer::tool(GetBalanceTool::class, ['unknown' => null])
            ->assertHasErrors(['invalid_arguments']);
        $this->balanceRequest->attributes->remove(GatewayFinancialActor::class);
        GetBalanceSdkTestServer::tool(GetBalanceTool::class)->assertHasErrors(['actor_required']);
    });

    expect($queries)->toBe([]);
});

it('maps a balance query failure to a redacted SDK tool error', function (): void {
    DB::connection()->beforeExecuting(function (string $query): void {
        if (str_contains($query, '`businesses`')) {
            throw new QueryException('synthetic-connection', $query, [], new RuntimeException('private schema detail'));
        }
    });

    GetBalanceSdkTestServer::tool(GetBalanceTool::class)
        ->assertHasErrors(['business_balance_unavailable'])
        ->assertDontSee('private schema detail');
});
