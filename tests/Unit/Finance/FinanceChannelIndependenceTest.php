<?php

declare(strict_types=1);

use App\Modules\Finance\Domain\Enums\FinanceOperation;
use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use App\Modules\Finance\Infrastructure\Repositories\MySqlIdempotencyRepository;
use Illuminate\Database\MySqlConnection;

it('keeps neutral Finance operations mapped to legacy scoped receipt names', function (): void {
    $pdo = new PDO('sqlite::memory:');
    $connection = new MySqlConnection($pdo, 'synthetic', '', ['driver' => 'mysql']);
    $repository = new MySqlIdempotencyRepository($connection);
    $actor = new FinancialActor('42');

    expect($actor->userId)->toBe('42');

    $queries = $connection->pretend(function () use ($repository): void {
        foreach ([
            [FinanceOperation::RegisterIncome, 'register_income'],
            [FinanceOperation::RegisterExpense, 'register_expense'],
        ] as [$operation]) {
            $repository->findReceipt('9', '42', $operation, 'receipt-key');
            $repository->storeReceipt('9', '42', $operation, 'receipt-key', str_repeat('a', 64), [
                'movement_id' => '88',
                'date' => '2024-02-29',
                'category_id' => 7,
                'type' => 'ingreso',
                'amount' => '1.20',
                'balance' => '1.20',
            ]);
        }
    });

    expect($queries)->toHaveCount(4);

    foreach ($queries as $query) {
        expect($query['bindings'])->toContain('9', '42', 'receipt-key');
    }

    expect($queries[0]['bindings'])->toContain('register_income')
        ->and($queries[1]['bindings'])->toContain('register_income')
        ->and($queries[2]['bindings'])->toContain('register_expense')
        ->and($queries[3]['bindings'])->toContain('register_expense');
});
