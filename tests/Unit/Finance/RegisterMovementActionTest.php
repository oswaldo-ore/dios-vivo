<?php

declare(strict_types=1);

use App\Modules\Finance\Application\Movements\Actions\RegisterExpenseAction;
use App\Modules\Finance\Application\Movements\Actions\RegisterIncomeAction;
use App\Modules\Finance\Application\Movements\DTOs\RegisterExpenseDTO;
use App\Modules\Finance\Application\Movements\DTOs\RegisterIncomeDTO;
use App\Modules\Finance\Domain\Contracts\BusinessLedgerTransactionInterface;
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

it('registers each fixed direction in one required singleton transaction with canonical hash', function (
    string $type, FinanceOperation $operation, string $balance, string $actionClass, string $dtoClass
): void {
    $actor = registerMovementActor();
    $amount = MovementAmount::parse('1.20');
    $description = "café / ñ\nline\u{2028}separator";
    $hash = hash('sha256', '{"amount":"1.20","category_id":7,"date":"2024-02-29","description":"café / ñ\nline separator"}');
    $result = ['movement_id' => '88', 'date' => '2024-02-29', 'category_id' => 7,
        'type' => $type, 'amount' => '1.20', 'balance' => $balance];
    $insideTransaction = false;
    $repository = Mockery::mock(BookRepositoryInterface::class);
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
    $businesses = Mockery::mock(BusinessRepositoryInterface::class);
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
    $transaction = Mockery::mock(BusinessLedgerTransactionInterface::class);
    $transaction->shouldReceive('run')->once()->with(Mockery::type(Closure::class), true)
        ->andReturnUsing(function (Closure $operation, bool $required) use (&$insideTransaction): array {
            expect($required)->toBeTrue();
            $insideTransaction = true;
            try {
                return $operation('9');
            } finally {
                $insideTransaction = false;
            }
        });
    $dto = new $dtoClass($actor, 'key', '2024-02-29', $amount, $description, 7);
    expect((new $actionClass($transaction, $repository, $businesses, $categories, $idempotency))->execute($dto))->toBe($result);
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
    $businesses = Mockery::mock(BusinessRepositoryInterface::class);
    $businesses->shouldNotReceive('changeBalance');
    $repository->shouldNotReceive('insertMovement');
    $transaction = transactionCalling('5');
    $dto = new RegisterExpenseDTO($actor, 'key', '2024-01-01', $amount, 'memo', 3);
    expect((new RegisterExpenseAction($transaction, $repository, $businesses, $categories, $idempotency))->execute($dto))->toBe($result);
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
    $businesses = Mockery::mock(BusinessRepositoryInterface::class);
    $businesses->shouldNotReceive('changeBalance');
    $repository->shouldNotReceive('insertMovement');
    $idempotency->shouldNotReceive('storeReceipt');
    $dto = new RegisterIncomeDTO(registerMovementActor(), 'key', '2024-01-01', MovementAmount::parse('0.10'), 'memo', 3);
    expect(fn () => (new RegisterIncomeAction(transactionCalling('5'), $repository, $businesses, $categories, $idempotency))->execute($dto))
        ->toThrow(MovementWriteRejected::class);
});

it('aborts before transaction for an invalid actor', function (): void {
    $transaction = Mockery::mock(BusinessLedgerTransactionInterface::class);
    $transaction->shouldNotReceive('run');
    $repository = Mockery::mock(BookRepositoryInterface::class);
    $businesses = Mockery::mock(BusinessRepositoryInterface::class);
    $categories = Mockery::mock(CategoryRepositoryInterface::class);
    $idempotency = Mockery::mock(IdempotencyRepositoryInterface::class);
    $dto = new RegisterIncomeDTO(registerMovementActor('0'), 'key', '2024-01-01', MovementAmount::parse('0.10'), 'memo', 3);
    expect(fn () => (new RegisterIncomeAction($transaction, $repository, $businesses, $categories, $idempotency))->execute($dto))
        ->toThrow(MovementWriteRejected::class);
});

it('aborts on missing business before receipt lookup', function (): void {
    $repository = Mockery::mock(BookRepositoryInterface::class);
    $businesses = Mockery::mock(BusinessRepositoryInterface::class);
    $businesses->shouldNotReceive('changeBalance');
    $categories = Mockery::mock(CategoryRepositoryInterface::class);
    $idempotency = Mockery::mock(IdempotencyRepositoryInterface::class);
    $idempotency->shouldNotReceive('findReceipt');
    $transaction = transactionCalling(null);
    $dto = new RegisterIncomeDTO(registerMovementActor(), 'key', '2024-01-01', MovementAmount::parse('0.10'), 'memo', 3);
    expect(fn () => (new RegisterIncomeAction($transaction, $repository, $businesses, $categories, $idempotency))->execute($dto))
        ->toThrow(BusinessBalanceUnavailable::class);
});

it('aborts after category lookup without inserting when category is missing', function (): void {
    $repository = Mockery::mock(BookRepositoryInterface::class);
    $idempotency = Mockery::mock(IdempotencyRepositoryInterface::class);
    $idempotency->shouldReceive('findReceipt')->once()->andReturn(null);
    $categories = Mockery::mock(CategoryRepositoryInterface::class);
    $categories->shouldReceive('lockCategory')->once()->with(3)->andReturn(false);
    $businesses = Mockery::mock(BusinessRepositoryInterface::class);
    $businesses->shouldNotReceive('changeBalance');
    $repository->shouldNotReceive('insertMovement');
    $idempotency->shouldNotReceive('storeReceipt');
    $dto = new RegisterIncomeDTO(registerMovementActor(), 'key', '2024-01-01', MovementAmount::parse('0.10'), 'memo', 3);
    expect(fn () => (new RegisterIncomeAction(transactionCalling('5'), $repository, $businesses, $categories, $idempotency))->execute($dto))
        ->toThrow(MovementWriteRejected::class);
});

it('propagates late receipt failure from the one transaction', function (): void {
    $repository = Mockery::mock(BookRepositoryInterface::class);
    $idempotency = Mockery::mock(IdempotencyRepositoryInterface::class);
    $idempotency->shouldReceive('findReceipt')->once()->andReturn(null);
    $categories = Mockery::mock(CategoryRepositoryInterface::class);
    $categories->shouldReceive('lockCategory')->once()->andReturn(true);
    $businesses = Mockery::mock(BusinessRepositoryInterface::class);
    $businesses->shouldReceive('changeBalance')->once()->andReturn('0.10');
    $repository->shouldReceive('insertMovement')->once()->andReturn('1');
    $idempotency->shouldReceive('storeReceipt')->once()->andThrow(new RuntimeException('synthetic failure'));
    $calls = 0;
    $transaction = Mockery::mock(BusinessLedgerTransactionInterface::class);
    $transaction->shouldReceive('run')->once()->with(Mockery::type(Closure::class), true)
        ->andReturnUsing(function (Closure $operation, bool $required) use (&$calls): array {
            $calls++;
            expect($required)->toBeTrue();
            return $operation('5');
        });
    $dto = new RegisterIncomeDTO(registerMovementActor(), 'key', '2024-01-01', MovementAmount::parse('0.10'), 'memo', 3);
    expect(fn () => (new RegisterIncomeAction($transaction, $repository, $businesses, $categories, $idempotency))->execute($dto))
        ->toThrow(RuntimeException::class, 'synthetic failure');
    expect($calls)->toBe(1);
});

function transactionCalling(?string $businessId): BusinessLedgerTransactionInterface
{
    $transaction = Mockery::mock(BusinessLedgerTransactionInterface::class);
    $transaction->shouldReceive('run')->once()->with(Mockery::type(Closure::class), true)
        ->andReturnUsing(fn (Closure $operation): mixed => $operation($businessId));
    return $transaction;
}
