<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\Actions;

use App\Modules\Finance\Application\Movements\DTOs\RegisterExpenseDTO;
use App\Modules\Finance\Domain\Contracts\IdempotencyRepositoryInterface;
use App\Modules\Finance\Domain\Enums\FinanceOperation;
use App\Modules\Finance\Domain\Exceptions\BusinessBalanceUnavailable;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use SensitiveParameter;

/** @phpstan-import-type MovementResult from IdempotencyRepositoryInterface */
final readonly class RegisterExpenseAction extends AbstractRegisterMovementAction
{
    private const TYPE = 'egreso';

    /** @return MovementResult */
    public function execute(#[SensitiveParameter] RegisterExpenseDTO $dto): array
    {
        $userId = $this->validateActor($dto->actor->userId);
        $hash = $this->payloadHash(
            $dto->amount->decimal,
            $dto->category_id,
            $dto->date,
            $dto->description,
        );

        return $this->businesses->run(function () use ($dto, $userId, $hash): array {
            $businessId = $this->businesses->lockFirst();
            if ($businessId === null) {
                throw BusinessBalanceUnavailable::uninitialized();
            }

            $existing = $this->idempotency->findReceipt($businessId, $userId, FinanceOperation::RegisterExpense, $dto->idempotency_key);
            if ($existing !== null) {
                return $this->replayOrReject($existing, $hash);
            }

            if (! $this->categories->lockCategory($dto->category_id)) {
                throw MovementWriteRejected::categoryNotFound();
            }

            $id = $this->movements->insertMovement($userId, self::TYPE, $dto->date, $dto->category_id, $dto->amount, $dto->description);
            $balance = $this->businesses->changeBalance($businessId, self::TYPE, $dto->amount);

            $result = [
                'movement_id' => $id,
                'date' => $dto->date,
                'category_id' => $dto->category_id,
                'type' => self::TYPE,
                'amount' => $dto->amount->decimal,
                'balance' => $balance,
            ];

            $this->idempotency->storeReceipt($businessId, $userId, FinanceOperation::RegisterExpense, $dto->idempotency_key, $hash, $result);

            return $result;
        });
    }
}
