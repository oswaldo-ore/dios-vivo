<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\Actions;

use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchDTO;
use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchResultDTO;
use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementDTO;
use App\Modules\Finance\Application\Movements\Services\MovementBatchIdempotency;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\CategoryRepositoryInterface;
use App\Modules\Finance\Domain\Enums\MovementType;
use App\Modules\Finance\Domain\Exceptions\BusinessBalanceUnavailable;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use Brick\Math\BigDecimal;
use SensitiveParameter;

final readonly class RegisterMovementBatchAction
{
    public function __construct(
        private RegisterMovementAction $registerMovement,
        private BusinessRepositoryInterface $businesses,
        private CategoryRepositoryInterface $categories,
        private MovementBatchIdempotency $idempotency,
    ) {}

    public function execute(
        #[SensitiveParameter] RegisterMovementBatchDTO $dto,
        bool $allowMissingBusiness = false,
    ): RegisterMovementBatchResultDTO
    {
        $userId = $dto->user_id;
        $key = $dto->idempotency_key;
        $entries = $dto->movements;
        $total = BigDecimal::zero();
        foreach ($entries as $entry) {
            $total = $entry->type === MovementType::Income ? $total->plus($entry->amount) : $total->minus($entry->amount);
        }
        $net = (string) $total->toScale(2);
        $hash = $key === null ? null : $this->idempotency->fingerprint($entries);

        return $this->businesses->run(function () use ($allowMissingBusiness, $entries, $userId, $key, $hash, $net): RegisterMovementBatchResultDTO {
            $businessId = $this->businesses->lockFirst();
            if ($businessId === null && ($key !== null || ! $allowMissingBusiness)) {
                throw BusinessBalanceUnavailable::uninitialized();
            }

            if ($key !== null && $hash !== null && $businessId !== null) {
                $replay = $this->idempotency->replay($businessId, $userId, $key, $hash, $net);
                if ($replay !== null) {
                    return $replay;
                }
            }

            $categoryIds = array_unique(array_column($entries, 'category_id'));
            sort($categoryIds);
            foreach ($categoryIds as $categoryId) {
                if (! $this->categories->lockCategory($categoryId)) {
                    throw MovementWriteRejected::categoryNotFound();
                }
            }

            $ids = [];
            foreach ($entries as $entry) {
                $ids[] = $this->registerMovement->execute(RegisterMovementDTO::withoutValidation([
                    'user_id' => $userId,
                    'movement' => $entry,
                ]));
            }

            if ($key !== null && $hash !== null && $businessId !== null) {
                $balance = $this->businesses->applyNetBalanceAndRead($businessId, $net);
                $this->idempotency->store($businessId, $userId, $key, $hash, $ids, $balance);

                return new RegisterMovementBatchResultDTO($ids, $net, $balance);
            }

            if ($businessId !== null) {
                $this->businesses->applyNetBalance($businessId, $net);
            }

            return new RegisterMovementBatchResultDTO($ids, $net, null);
        });
    }
}
