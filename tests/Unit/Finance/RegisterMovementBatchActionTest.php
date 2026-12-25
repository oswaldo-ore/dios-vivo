<?php

declare(strict_types=1);

use App\Modules\Finance\Application\Movements\Actions\RegisterMovementAction;
use App\Modules\Finance\Application\Movements\Actions\RegisterMovementBatchAction;
use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchDTO;
use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchResultDTO;
use App\Modules\Finance\Application\Movements\Services\MovementBatchIdempotency;
use App\Modules\Finance\Domain\Contracts\BookRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\CategoryRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\IdempotencyRepositoryInterface;
use App\Modules\Finance\Domain\Enums\FinanceOperation;
use App\Modules\Finance\Domain\Enums\MovementType;
use App\Modules\Finance\Domain\Exceptions\BusinessBalanceUnavailable;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->originalFacadeApp = Facade::getFacadeApplication();
    $container = new Container;
    $container->instance('validator', new Factory(new Translator(new ArrayLoader, 'en')));
    Validator::clearResolvedInstance('validator');
    Facade::setFacadeApplication($container);
});

afterEach(function (): void {
    Validator::clearResolvedInstance('validator');
    Facade::setFacadeApplication($this->originalFacadeApp);
});

function batchMovement(array $overrides = []): array
{
    return array_replace([
        'type' => 'ingreso', 'date' => '2024-02-29', 'category_id' => 7, 'amount' => '000.10', 'description' => ' memo ',
    ], $overrides);
}

function batchDto(array $movements, string $actor = '42', ?string $key = 'batch:1'): RegisterMovementBatchDTO
{
    return RegisterMovementBatchDTO::from(['user_id' => $actor, 'movements' => $movements, 'idempotency_key' => $key]);
}

function batchRepositories(): array
{
    $books = Mockery::mock(BookRepositoryInterface::class);
    $business = Mockery::mock(BusinessRepositoryInterface::class);
    $categories = Mockery::mock(CategoryRepositoryInterface::class);
    $receipts = Mockery::mock(IdempotencyRepositoryInterface::class);

    return [
        new RegisterMovementBatchAction(new RegisterMovementAction($books), $business, $categories, new MovementBatchIdempotency($receipts)),
        $books, $business, $categories, $receipts,
    ];
}

function batchTransaction(Mockery\MockInterface $business, ?string $id = '5'): void
{
    $business->shouldReceive('run')->once()->with(Mockery::type(Closure::class))
        ->andReturnUsing(fn (Closure $work): mixed => $work())->globally()->ordered();
    $business->shouldReceive('lockFirst')->once()->andReturn($id)->globally()->ordered();
}

function batchNormalized(array $overrides = []): array
{
    return array_replace([
        'type' => 'ingreso', 'date' => '2024-02-29', 'category_id' => 7, 'amount' => '0.10', 'description' => 'memo', 'details' => [],
    ], $overrides);
}

it('locks all categories before ordered writes and stores exact net and normalized receipt in the same transaction', function (): void {
    [$action, $books, $business, $categories, $receipts] = batchRepositories();
    $details = [['nombre' => 'first', 'precio' => '91.20'], ['nombre' => 'second', 'precio' => '0.01']];
    $entries = [
        batchNormalized(['details' => $details]),
        batchNormalized(['type' => 'egreso', 'date' => '2024-01-01', 'category_id' => 3, 'amount' => '0.31']),
        batchNormalized(),
    ];
    $hash = hash('sha256', json_encode($entries, JSON_THROW_ON_ERROR));
    $result = ['movement_ids' => ['18446744073709551613', '20', '21'], 'balance' => '-4.11'];
    $inside = false;
    $business->shouldReceive('run')->once()->andReturnUsing(function (Closure $work) use (&$inside): RegisterMovementBatchResultDTO {
        $inside = true;
        try {
            return $work();
        } finally {
            $inside = false;
        }
    })->globally()->ordered();
    $business->shouldReceive('lockFirst')->once()->andReturn('5')->globally()->ordered();
    $receipts->shouldReceive('findReceipt')->once()->with('5', '42', FinanceOperation::RegisterMovements, 'batch:1')
        ->andReturnNull()->globally()->ordered();
    $categories->shouldReceive('lockCategory')->once()->with(3)->andReturnTrue()->globally()->ordered();
    $categories->shouldReceive('lockCategory')->once()->with(7)->andReturnTrue()->globally()->ordered();
    $books->shouldReceive('assertMovementTransaction')->once()->globally()->ordered();
    $books->shouldReceive('insertBatchMovement')->once()
        ->with('42', 'ingreso', '2024-02-29', 7, '0', '0.10', '0.10', 'memo')
        ->andReturn($result['movement_ids'][0])->globally()->ordered();
    $books->shouldReceive('insertMovementDetails')->once()->with($result['movement_ids'][0], $details)->globally()->ordered();
    $books->shouldReceive('assertMovementTransaction')->once()->globally()->ordered();
    $books->shouldReceive('insertBatchMovement')->once()
        ->with('42', 'egreso', '2024-01-01', 3, '0.31', '0', '0.31', 'memo')->andReturn('20')->globally()->ordered();
    $books->shouldReceive('insertMovementDetails')->once()->with('20', [])->globally()->ordered();
    $books->shouldReceive('assertMovementTransaction')->once()->globally()->ordered();
    $books->shouldReceive('insertBatchMovement')->once()
        ->with('42', 'ingreso', '2024-02-29', 7, '0', '0.10', '0.10', 'memo')->andReturn('21')->globally()->ordered();
    $books->shouldReceive('insertMovementDetails')->once()->with('21', [])->globally()->ordered();
    $business->shouldReceive('applyNetBalanceAndRead')->once()->with('5', '-0.11')->andReturn('-4.11')->globally()->ordered();
    $receipts->shouldReceive('storeReceipt')->once()->with('5', '42', FinanceOperation::RegisterMovements, 'batch:1', $hash, $result)
        ->andReturnUsing(function () use (&$inside): void {
            expect($inside)->toBeTrue();
        })->globally()->ordered();

    expect($action->execute(batchDto([
        batchMovement(['more_description' => [['name' => ' first ', 'price' => '0091.2'], ['name' => 'second', 'price' => '0.01']]]),
        batchMovement(['type' => 'egreso', 'date' => '2024-01-01', 'category_id' => 3, 'amount' => '0.31']),
        batchMovement(['more_description' => []]),
    ]))->toArray())->toBe(['movement_ids' => $result['movement_ids'], 'net' => '-0.11', 'balance' => '-4.11'])
        ->and($inside)->toBeFalse();
});

it('replays equivalent normalized values before categories or writes and conflicts on changed detail values or order', function (string $change): void {
    [$action, , $business, , $receipts] = batchRepositories();
    batchTransaction($business);
    $expected = [
        batchNormalized(['details' => [['nombre' => 'first', 'precio' => '1.00'], ['nombre' => 'second', 'precio' => '2.00']]]),
        batchNormalized(),
    ];
    $result = ['movement_ids' => ['9', '10'], 'balance' => '20.00'];
    $receipts->shouldReceive('findReceipt')->once()->with('5', '42', FinanceOperation::RegisterMovements, 'batch:1')
        ->andReturn(['payload_hash' => hash('sha256', json_encode($expected, JSON_THROW_ON_ERROR)), 'result' => $result]);
    $details = [['name' => ' first ', 'price' => '01'], ['name' => 'second', 'price' => '2.0']];
    match ($change) {
        'name' => $details[0]['name'] = 'changed',
        'price' => $details[0]['price'] = '1.01',
        'details order' => $details = array_reverse($details),
        default => null,
    };
    $movements = [batchMovement(['more_description' => $details]), batchMovement(['more_description' => []])];
    if ($change === 'movement order') {
        $movements = array_reverse($movements);
    }
    if ($change === 'none') {
        expect($action->execute(batchDto($movements))->toArray())
            ->toBe(['movement_ids' => ['9', '10'], 'net' => '0.20', 'balance' => '20.00']);
    } else {
        expect(fn () => $action->execute(batchDto($movements)))->toThrow(MovementWriteRejected::class, 'idempotency_conflict');
    }
})->with(['none', 'name', 'price', 'details order', 'movement order']);

it('replays a historical digest that pins property order and JSON escaping', function (): void {
    [$action, , $business, , $receipts] = batchRepositories();
    batchTransaction($business);
    $receipts->shouldReceive('findReceipt')->once()->with('5', '42', FinanceOperation::RegisterMovements, 'batch:1')
        ->andReturn([
            'payload_hash' => '6201a33393a774666e504069f569544ac935c5361acf08fb11066d0bde945b7c',
            'result' => ['movement_ids' => ['99'], 'balance' => '7.80'],
        ]);

    $result = $action->execute(batchDto([batchMovement([
        'type' => 'egreso', 'date' => '2026-12-20', 'amount' => '1.20',
        'description' => "Café / luz\u{2028}hoy",
        'more_description' => [['name' => 'Café / detalle', 'price' => '0.10']],
    ])]));

    expect($result->toArray())->toBe(['movement_ids' => ['99'], 'net' => '-1.20', 'balance' => '7.80']);
});

it('rejects a missing category before inserting even the first valid movement', function (bool $keyed): void {
    [$action, , $business, $categories, $receipts] = batchRepositories();
    batchTransaction($business);
    $input = ['user_id' => '42', 'movements' => [batchMovement(['category_id' => 3]), batchMovement()]];
    if ($keyed) {
        $input['idempotency_key'] = 'batch:1';
        $receipts->shouldReceive('findReceipt')->once()->andReturnNull()->globally()->ordered();
    }
    $categories->shouldReceive('lockCategory')->once()->with(3)->andReturnTrue()->globally()->ordered();
    $categories->shouldReceive('lockCategory')->once()->with(7)->andReturnFalse()->globally()->ordered();

    expect(fn () => $action->execute(RegisterMovementBatchDTO::from($input)))
        ->toThrow(MovementWriteRejected::class, 'category_not_found');
})->with(['keyed' => [true], 'unkeyed' => [false]]);

it('validates the entire batch before opening a transaction', function (array $overrides): void {
    [$action] = batchRepositories();
    expect(fn () => $action->execute(batchDto([batchMovement(), batchMovement($overrides)])))
        ->toThrow(ValidationException::class);
})->with([
    [['type' => 'income']],
    [['date' => '2025-02-29']],
    [['category_id' => '7.0']],
    [['amount' => 1]],
    [['amount' => '0']],
    [['amount' => '10000000000000000']],
    [['amount' => '1.001']],
    [['description' => "bad\0description"]],
    [['description' => str_repeat('é', 1001)]],
    [['actor' => '999']],
    [['more_description' => null]],
    [['more_description' => '']],
    [['more_description' => false]],
    [['more_description' => [2 => ['name' => 'detail', 'price' => '1']]]],
    [['more_description' => [['name' => str_repeat('é', 256), 'price' => '1']]]],
    [['more_description' => [['name' => '   ', 'price' => '1']]]],
    [['more_description' => [['name' => 'detail', 'price' => '1e3']]]],
    [['more_description' => [['name' => 'detail', 'price' => '1', 'extra' => true]]]],
]);

it('requires a trusted actor, a safe key and a nonempty list', function (): void {
    [$action] = batchRepositories();
    expect(fn () => $action->execute(batchDto([batchMovement()], actor: '18446744073709551616')))
        ->toThrow(ValidationException::class)
        ->and(fn () => $action->execute(batchDto([batchMovement()], key: null)))->toThrow(ValidationException::class)
        ->and(fn () => $action->execute(batchDto([batchMovement()], key: 'bad key')))->toThrow(ValidationException::class)
        ->and(fn () => $action->execute(batchDto([])))->toThrow(ValidationException::class)
        ->and(fn () => $action->execute(batchDto([1 => batchMovement()])))->toThrow(ValidationException::class);
});

it('rejects typed objects on the raw keyed validation path', function (): void {
    expect(fn () => batchDto([new stdClass]))->toThrow(ValidationException::class)
        ->and(fn () => batchDto(['']))->toThrow(ValidationException::class);
});

it('hydrates raw keyed input as ordered value objects with normalized decimal strings', function (): void {
    $dto = batchDto([batchMovement(['more_description' => [['name' => ' detail ', 'price' => '02.2']]])]);
    expect($dto->movements[0]->type)->toBe(MovementType::Income)
        ->and($dto->movements[0]->amount)->toBe('0.10')
        ->and($dto->movements[0]->description)->toBe('memo')
        ->and($dto->movements[0]->details[0]->toArray())->toBe(['name' => 'detail', 'price' => '2.20']);

    expect(batchDto([batchMovement(['more_description' => []])])->movements[0]->details)->toBe([]);
});

it('requires a business for a keyed batch even with legacy opt-in', function (): void {
    [$action, , $business] = batchRepositories();
    batchTransaction($business, null);
    $dto = batchDto([batchMovement()]);
    expect(fn () => $action->execute($dto, allowMissingBusiness: true))
        ->toThrow(BusinessBalanceUnavailable::class);
});

it('requires a business for an unkeyed batch unless the caller opts in', function (): void {
    [$action, , $business] = batchRepositories();
    batchTransaction($business, null);
    $dto = RegisterMovementBatchDTO::from(['user_id' => '42', 'movements' => [batchMovement()]]);
    expect(fn () => $action->execute($dto))->toThrow(BusinessBalanceUnavailable::class);
});

it('locks categories for an unkeyed batch and writes both sides of a zero net without a receipt', function (?string $businessId): void {
    [$action, $books, $business, $categories] = batchRepositories();
    batchTransaction($business, $businessId);
    $categories->shouldReceive('lockCategory')->once()->with(2)->andReturnTrue()->globally()->ordered();
    $categories->shouldReceive('lockCategory')->once()->with(4)->andReturnTrue()->globally()->ordered();
    $books->shouldReceive('assertMovementTransaction')->once()->globally()->ordered();
    $books->shouldReceive('insertBatchMovement')->once()
        ->with('42', 'egreso', '2024-01-01', 4, '1.20', '0', '1.20', 'memo')->andReturn('1')->globally()->ordered();
    $books->shouldReceive('insertMovementDetails')->once()
        ->with('1', [['nombre' => 'detail', 'precio' => '3.123456']])->globally()->ordered();
    $books->shouldReceive('assertMovementTransaction')->once()->globally()->ordered();
    $books->shouldReceive('insertBatchMovement')->once()
        ->with('42', 'ingreso', '2024-01-02', 2, '0', '1.20', '1.20', 'memo')->andReturn('2')->globally()->ordered();
    $books->shouldReceive('insertMovementDetails')->once()->with('2', [])->globally()->ordered();
    if ($businessId !== null) {
        $business->shouldReceive('applyNetBalance')->once()->with($businessId, '0.00')->globally()->ordered();
    }
    $dto = RegisterMovementBatchDTO::from(['user_id' => '42', 'movements' => [
        batchMovement([
            'type' => 'egreso', 'date' => '2024-01-01', 'category_id' => 4, 'amount' => '1.20',
            'more_description' => [['name' => ' detail ', 'price' => '3.123456']],
        ]),
        batchMovement(['date' => '2024-01-02', 'category_id' => 2, 'amount' => '1.20']),
    ]]);

    expect($action->execute($dto, allowMissingBusiness: true)->toArray())
        ->toBe(['movement_ids' => ['1', '2'], 'net' => '0.00', 'balance' => null]);
})->with([['5'], [null]]);

it('rejects an empty batch without an idempotency key', function (): void {
    expect(fn () => RegisterMovementBatchDTO::from(['user_id' => '42', 'movements' => []]))
        ->toThrow(ValidationException::class);
});

it('lets late detail or receipt failures escape the transaction for rollback', function (bool $receiptFailure): void {
    [$action, $books, $business, $categories, $receipts] = batchRepositories();
    $rolledBack = false;
    $business->shouldReceive('run')->once()->andReturnUsing(function (Closure $work) use (&$rolledBack): mixed {
        try {
            return $work();
        } catch (RuntimeException $failure) {
            $rolledBack = true;
            throw $failure;
        }
    });
    $business->shouldReceive('lockFirst')->once()->andReturn('5');
    $receipts->shouldReceive('findReceipt')->once()->andReturnNull();
    $categories->shouldReceive('lockCategory')->once()->with(7)->andReturnTrue();
    $books->shouldReceive('assertMovementTransaction')->once();
    $books->shouldReceive('insertBatchMovement')->once()->andReturn('1');
    $details = $books->shouldReceive('insertMovementDetails')->once();
    if ($receiptFailure) {
        $business->shouldReceive('applyNetBalanceAndRead')->once()->with('5', '0.10')->andReturn('20.10');
        $receipts->shouldReceive('storeReceipt')->once()->andThrow(new RuntimeException('synthetic late failure'));
    } else {
        $details->andThrow(new RuntimeException('synthetic late failure'));
    }

    expect(fn () => $action->execute(batchDto([batchMovement()])))->toThrow(RuntimeException::class, 'synthetic late failure')
        ->and($rolledBack)->toBeTrue();
})->with([true, false]);
