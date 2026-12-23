<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\Services;

use App\Modules\Finance\Application\Movements\DTOs\MovementDTO;
use App\Modules\Finance\Application\Movements\DTOs\MovementDetailDTO;
use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchResultDTO;
use App\Modules\Finance\Domain\Contracts\IdempotencyRepositoryInterface;
use App\Modules\Finance\Domain\Enums\FinanceOperation;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use SensitiveParameter;

final readonly class MovementBatchIdempotency
{
    public function __construct(private IdempotencyRepositoryInterface $receipts) {}

    /** @param list<MovementDTO> $movements */
    public function fingerprint(#[SensitiveParameter] array $movements): string
    {
        // This exact property order, detail field naming and escaping are part of existing receipts.
        $entries = array_map(static fn (MovementDTO $movement): array => [
            'type' => $movement->type->value,
            'date' => $movement->date,
            'category_id' => $movement->category_id,
            'amount' => $movement->amount,
            'description' => $movement->description,
            'details' => array_map(
                static fn (MovementDetailDTO $detail): array => ['nombre' => $detail->name, 'precio' => $detail->price],
                $movement->details,
            ),
        ], $movements);

        return hash('sha256', json_encode($entries, JSON_THROW_ON_ERROR));
    }

    /** Called only within the owning transaction, after locking the business. */
    public function replay(
        string $businessId,
        string $userId,
        #[SensitiveParameter] string $key,
        string $hash,
        string $net,
    ): ?RegisterMovementBatchResultDTO {
        $receipt = $this->receipts->findReceipt($businessId, $userId, FinanceOperation::RegisterMovements, $key);
        if ($receipt === null) {
            return null;
        }
        if (! hash_equals($receipt['payload_hash'], $hash)) {
            throw MovementWriteRejected::idempotencyConflict();
        }

        return new RegisterMovementBatchResultDTO($receipt['result']['movement_ids'], $net, $receipt['result']['balance']);
    }

    /** @param non-empty-list<string> $movementIds */
    public function store(
        string $businessId,
        string $userId,
        #[SensitiveParameter] string $key,
        string $hash,
        array $movementIds,
        string $balance,
    ): void {
        $this->receipts->storeReceipt($businessId, $userId, FinanceOperation::RegisterMovements, $key, $hash, [
            'movement_ids' => $movementIds,
            'balance' => $balance,
        ]);
    }
}
