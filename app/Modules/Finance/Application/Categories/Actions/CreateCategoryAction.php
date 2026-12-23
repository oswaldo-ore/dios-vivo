<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Categories\Actions;

use App\Modules\Finance\Application\Categories\DTOs\CreateCategoryDTO;
use App\Modules\Finance\Application\Categories\DTOs\CreateCategoryResultDTO;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\CategoryRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\IdempotencyRepositoryInterface;
use App\Modules\Finance\Domain\Enums\MovementType;
use App\Modules\Finance\Domain\Exceptions\CategoryCreationRejected;
use SensitiveParameter;

final readonly class CreateCategoryAction
{
    public function __construct(
        private BusinessRepositoryInterface $businesses,
        private CategoryRepositoryInterface $categories,
        private IdempotencyRepositoryInterface $idempotency,
    ) {}

    public function execute(#[SensitiveParameter] CreateCategoryDTO $dto): CreateCategoryResultDTO
    {
        $userId = $dto->user_id;

        // The established Finance roots are seeded as Ingreso (1) and Egreso (2).
        $parentId = match ($dto->type) {
            MovementType::Income => 1,
            MovementType::Expense => 2,
        };
        $name = $dto->name;
        $hash = hash('sha256', $dto->type->value."\0".$name);

        return $this->businesses->run(function () use ($dto, $userId, $parentId, $name, $hash): CreateCategoryResultDTO {
            if ($this->businesses->lockFirst() === null) {
                throw new CategoryCreationRejected('category_write_unavailable');
            }

            $receipt = $this->idempotency->findCategoryReceipt($userId, $dto->idempotency_key);
            if ($receipt !== null) {
                if (! hash_equals($receipt['payload_hash'], $hash)) {
                    throw new CategoryCreationRejected('idempotency_conflict');
                }

                $stored = $receipt['result'];

                return new CreateCategoryResultDTO($stored['category_id'], $stored['name'], $stored['type']);
            }

            if (! $this->categories->lockEnabledRoot($parentId)) {
                throw new CategoryCreationRejected('category_parent_unavailable');
            }

            $existing = $this->categories->findChild($parentId, $name);
            if ($existing !== null && ! $existing['enabled']) {
                throw new CategoryCreationRejected('category_disabled');
            }

            $result = new CreateCategoryResultDTO(
                category_id: $existing['id'] ?? $this->categories->insertChild($parentId, $name),
                name: $existing['name'] ?? $name,
                type: $dto->type->value,
            );
            $this->idempotency->storeCategoryReceipt($userId, $dto->idempotency_key, $hash, $result->toArray());

            return $result;
        });
    }
}
