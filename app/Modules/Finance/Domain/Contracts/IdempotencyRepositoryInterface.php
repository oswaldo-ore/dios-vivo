<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;

use App\Modules\Finance\Domain\Enums\FinanceOperation;
use SensitiveParameter;

/** @phpstan-type MovementResult array{movement_id: string, date: string, category_id: int, type: string, amount: string, balance: string} */
interface IdempotencyRepositoryInterface
{
    /** @return array{payload_hash: string, result: MovementResult}|null */
    public function findReceipt(string $businessId, string $userId, FinanceOperation $operation, #[SensitiveParameter] string $key): ?array;
    /** @param MovementResult $result */
    public function storeReceipt(string $businessId, string $userId, FinanceOperation $operation, #[SensitiveParameter] string $key, string $hash, array $result): void;
}
