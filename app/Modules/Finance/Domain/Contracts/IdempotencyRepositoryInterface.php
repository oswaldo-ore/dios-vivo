<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;

use App\Modules\Finance\Domain\Enums\FinanceOperation;
use SensitiveParameter;

/**
 * @phpstan-type MovementResult array{movement_id: string, date: string, category_id: int, type: string, amount: string, balance: string}
 * @phpstan-type BatchResult array{movement_ids: non-empty-list<string>, balance: string}
 */
interface IdempotencyRepositoryInterface
{
    /** @return ($operation is FinanceOperation::RegisterMovements ? array{payload_hash: string, result: BatchResult}|null : array{payload_hash: string, result: MovementResult}|null) */
    public function findReceipt(string $businessId, string $userId, FinanceOperation $operation, #[SensitiveParameter] string $key): ?array;
    /** @param MovementResult|BatchResult $result */
    public function storeReceipt(string $businessId, string $userId, FinanceOperation $operation, #[SensitiveParameter] string $key, string $hash, array $result): void;

    /** @return array{payload_hash: string, result: array{category_id: string, name: string, type: string}}|null */
    public function findCategoryReceipt(string $userId, #[SensitiveParameter] string $key): ?array;

    /** @param array{category_id: string, name: string, type: string} $result */
    public function storeCategoryReceipt(string $userId, #[SensitiveParameter] string $key, string $hash, array $result): void;
}
