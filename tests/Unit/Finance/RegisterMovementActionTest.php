<?php

declare(strict_types=1);

use App\Modules\Finance\Application\Movements\Actions\RegisterExpenseAction;
use App\Modules\Finance\Application\Movements\Actions\RegisterIncomeAction;
use App\Modules\Finance\Application\Movements\DTOs\RegisterExpenseDTO;
use App\Modules\Finance\Application\Movements\DTOs\RegisterIncomeDTO;
use App\Modules\Finance\Domain\Contracts\BookRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\CategoryRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\IdempotencyRepositoryInterface;
use App\Modules\Finance\Domain\Enums\FinanceOperation;
use App\Modules\Finance\Domain\Exceptions\BusinessBalanceUnavailable;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use App\Modules\Finance\Domain\ValueObjects\MovementAmount;
use App\Modules\Finance\Domain\ValueObjects\FinancialActor;

function registerMovementActor(string $id = '42'): FinancialActor { return new FinancialActor($id); }

function businessRepositoryCalling(?string $businessId): Mockery\MockInterface
{
    $businesses = Mockery::mock(BusinessRepositoryInterface::class);
    $businesses->shouldReceive('run')->once()->with(Mockery::type(Closure::class))
        ->andReturnUsing(fn (Closure $operation): mixed => $operation());
    $businesses->shouldReceive('lockFirst')->once()->andReturn($businessId);

    return $businesses;
}

it('registers each fixed direction in one shared transaction with canonical hash', function (
    string $type, FinanceOperation $operation, string $balance, string $actionClass, string $dtoClass
): void {
    $actor = registerMovementActor();
    $amount = MovementAmount::parse('1.20');
    $description = "café / ñ\nline\u{2028}separator";
    $hash = hash('sha256', json_encode([
        'amount' => '1.20',
        'category_id' => 7,
        'date' => '2024-02-29',
        'description' => $description,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS));
    $result = ['movement_id' => '88', 'date' => '2024-02-29', 'category_id' => 7,
        'type' => $type, 'amount' => '1.20', 'balance' => $balance];
    $insideTransaction = false;
    $repository = Mockery::mock(BookRepositoryInterface::class);
    $businesses = Mockery::mock(BusinessRepositoryInterface::class);
    $businesses->shouldReceive('run')->once()->with(Mockery::type(Closure::class))
        ->andReturnUsing(function (Closure $operation) use (&$insideTransaction): array {
            expect($insideTransaction)->toBeFalse();
            $insideTransaction = true;
            try {
                return $operation();
            } finally {
                $insideTransaction = false;
            }
        })->globally()->ordered();
    $businesses->shouldReceive('lockFirst')->once()->andReturn('9')->globally()->ordered();
    $idempotency = Mockery::mock(IdempotencyRepositoryInterface::class);
    $idempotency->shouldReceive('findReceipt')->once()->with('9', '42', $operation, 'key')
        ->andReturnUsing(function () use (&$insideTransaction): null {
            expect($insideTransaction)->toBeTrue();
            return null;
        })->globally()->ordered();
    $categories = Mockery::mock(CategoryRepositoryInterface::class);
    $categories->shouldReceive('lockCategory')->once()->with(7)->andReturnUsing(function () use (&$insideTransaction): bool {
        expect($insideTransaction)->toBeTrue();
        return true;
    })->globally()->ordered();
    $repository->shouldReceive('insertMovement')->once()->with('42', $type, '2024-02-29', 7, $amount, $description)
        ->andReturnUsing(function () use (&$insideTransaction): string {
            expect($insideTransaction)->toBeTrue();
            return '88';
        })->globally()->ordered();
    $businesses->shouldReceive('changeBalance')->once()->with('9', $type, $amount)
        ->andReturnUsing(function () use (&$insideTransaction, $balance): string {
            expect($insideTransaction)->toBeTrue();
            return $balance;
        })->globally()->ordered();
    $idempotency->shouldReceive('storeReceipt')->once()->with('9', '42', $operation, 'key', $hash, $result)
        ->andReturnUsing(function () use (&$insideTransaction): null {
            expect($insideTransaction)->toBeTrue();
            return null;
        })->globally()->ordered();
    $dto = new $dtoClass($actor, 'key', '2024-02-29', $amount, $description, 7);
    expect((new $actionClass($repository, $businesses, $categories, $idempotency))->execute($dto))->toBe($result);
})->with([
    'income' => ['ingreso', FinanceOperation::RegisterIncome, '1.20', RegisterIncomeAction::class, RegisterIncomeDTO::class],
    'expense' => ['egreso', FinanceOperation::RegisterExpense, '-1.20', RegisterExpenseAction::class, RegisterExpenseDTO::class],
]);

it('replays matching expense receipt without writes', function (): void {
    $actor = registerMovementActor();
    $amount = MovementAmount::parse('0.10');
    $result = ['movement_id' => '89', 'date' => '2024-01-01', 'category_id' => 3,
        'type' => 'egreso', 'amount' => '0.10', 'balance' => '-0.10'];
    $hash = hash('sha256', '{"amount":"0.10","category_id":3,"date":"2024-01-01","description":"memo"}');
    $repository = Mockery::mock(BookRepositoryInterface::class);
    $idempotency = Mockery::mock(IdempotencyRepositoryInterface::class);
    $idempotency->shouldReceive('findReceipt')->once()->with('5', '42', FinanceOperation::RegisterExpense, 'key')->andReturn(['payload_hash' => $hash, 'result' => $result]);
    $idempotency->shouldNotReceive('storeReceipt');
    $categories = Mockery::mock(CategoryRepositoryInterface::class);
    $categories->shouldNotReceive('lockCategory');
    $businesses = businessRepositoryCalling('5');
    $businesses->shouldNotReceive('changeBalance');
    $repository->shouldNotReceive('insertMovement');
    $dto = new RegisterExpenseDTO($actor, 'key', '2024-01-01', $amount, 'memo', 3);
    expect((new RegisterExpenseAction($repository, $businesses, $categories, $idempotency))->execute($dto))->toBe($result);
});

it('rejects a changed receipt payload without writes', function (): void {
    $repository = Mockery::mock(BookRepositoryInterface::class);
    $idempotency = Mockery::mock(IdempotencyRepositoryInterface::class);
    $idempotency->shouldReceive('findReceipt')->once()->andReturn([
        'payload_hash' => str_repeat('0', 64),
        'result' => ['movement_id' => '1', 'date' => '2024-01-01', 'category_id' => 3, 'type' => 'ingreso', 'amount' => '0.10', 'balance' => '0.10'],
    ]);
    $categories = Mockery::mock(CategoryRepositoryInterface::class);
    $categories->shouldNotReceive('lockCategory');
    $businesses = businessRepositoryCalling('5');
    $businesses->shouldNotReceive('changeBalance');
    $repository->shouldNotReceive('insertMovement');
    $idempotency->shouldNotReceive('storeReceipt');
    $dto = new RegisterIncomeDTO(registerMovementActor(), 'key', '2024-01-01', MovementAmount::parse('0.10'), 'memo', 3);
    expect(fn () => (new RegisterIncomeAction($repository, $businesses, $categories, $idempotency))->execute($dto))
        ->toThrow(MovementWriteRejected::class);
});

it('aborts before the transaction for an invalid actor', function (): void {
    $businesses = Mockery::mock(BusinessRepositoryInterface::class);
    $businesses->shouldNotReceive('run');
    $repository = Mockery::mock(BookRepositoryInterface::class);
    $categories = Mockery::mock(CategoryRepositoryInterface::class);
    $idempotency = Mockery::mock(IdempotencyRepositoryInterface::class);
    $dto = new RegisterIncomeDTO(registerMovementActor('0'), 'key', '2024-01-01', MovementAmount::parse('0.10'), 'memo', 3);
    expect(fn () => (new RegisterIncomeAction($repository, $businesses, $categories, $idempotency))->execute($dto))
        ->toThrow(MovementWriteRejected::class);
});

it('aborts inside the transaction when no business exists before receipt lookup', function (): void {
    $repository = Mockery::mock(BookRepositoryInterface::class);
    $businesses = businessRepositoryCalling(null);
    $businesses->shouldNotReceive('changeBalance');
    $categories = Mockery::mock(CategoryRepositoryInterface::class);
    $idempotency = Mockery::mock(IdempotencyRepositoryInterface::class);
    $idempotency->shouldNotReceive('findReceipt');
    $dto = new RegisterIncomeDTO(registerMovementActor(), 'key', '2024-01-01', MovementAmount::parse('0.10'), 'memo', 3);
    expect(fn () => (new RegisterIncomeAction($repository, $businesses, $categories, $idempotency))->execute($dto))
        ->toThrow(BusinessBalanceUnavailable::class);
});

it('aborts after category lookup without inserting when category is missing', function (): void {
    $repository = Mockery::mock(BookRepositoryInterface::class);
    $idempotency = Mockery::mock(IdempotencyRepositoryInterface::class);
    $idempotency->shouldReceive('findReceipt')->once()->andReturn(null);
    $categories = Mockery::mock(CategoryRepositoryInterface::class);
    $categories->shouldReceive('lockCategory')->once()->with(3)->andReturn(false);
    $businesses = businessRepositoryCalling('5');
    $businesses->shouldNotReceive('changeBalance');
    $repository->shouldNotReceive('insertMovement');
    $idempotency->shouldNotReceive('storeReceipt');
    $dto = new RegisterIncomeDTO(registerMovementActor(), 'key', '2024-01-01', MovementAmount::parse('0.10'), 'memo', 3);
    expect(fn () => (new RegisterIncomeAction($repository, $businesses, $categories, $idempotency))->execute($dto))
        ->toThrow(MovementWriteRejected::class);
});

it('propagates late receipt failure from the one transaction', function (): void {
    $repository = Mockery::mock(BookRepositoryInterface::class);
    $idempotency = Mockery::mock(IdempotencyRepositoryInterface::class);
    $idempotency->shouldReceive('findReceipt')->once()->andReturn(null);
    $categories = Mockery::mock(CategoryRepositoryInterface::class);
    $categories->shouldReceive('lockCategory')->once()->andReturn(true);
    $businesses = businessRepositoryCalling('5');
    $businesses->shouldReceive('changeBalance')->once()->andReturn('0.10');
    $repository->shouldReceive('insertMovement')->once()->andReturn('1');
    $idempotency->shouldReceive('storeReceipt')->once()->andThrow(new RuntimeException('synthetic failure'));
    $dto = new RegisterIncomeDTO(registerMovementActor(), 'key', '2024-01-01', MovementAmount::parse('0.10'), 'memo', 3);
    expect(fn () => (new RegisterIncomeAction($repository, $businesses, $categories, $idempotency))->execute($dto))
        ->toThrow(RuntimeException::class, 'synthetic failure');
});
