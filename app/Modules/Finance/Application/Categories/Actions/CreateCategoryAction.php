<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Categories\Actions;

use App\Modules\Finance\Application\Categories\DTOs\CreateCategoryDTO;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\CategoryRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\IdempotencyRepositoryInterface;
use App\Modules\Finance\Domain\Exceptions\CategoryCreationRejected;
use SensitiveParameter;

final readonly class CreateCategoryAction
{
    public function __construct(
        private BusinessRepositoryInterface $businesses,
        private CategoryRepositoryInterface $categories,
        private IdempotencyRepositoryInterface $idempotency,
    ) {}

    /** @return array{category_id: string, name: string, type: string} */
    public function execute(#[SensitiveParameter] CreateCategoryDTO $dto): array
    {
        $userId = $dto->actor->userId;
        if (preg_match('/\A[1-9][0-9]{0,19}\z/', $userId) !== 1
            || (strlen($userId) === 20 && strcmp($userId, '18446744073709551615') > 0)) {
            throw new CategoryCreationRejected('actor_required');
        }

        // The established Finance roots are seeded as Ingreso (1) and Egreso (2).
        $parentId = match ($dto->type) {
            'ingreso' => 1,
            'egreso' => 2,
            default => throw new CategoryCreationRejected('invalid_arguments'),
        };
        $name = preg_replace('/\A[\s\p{Z}]+|[\s\p{Z}]+\z/u', '', $dto->name);
        if ($name === null || $name === '' || mb_strlen($name, 'UTF-8') > 255
            || preg_match('/[\p{Cc}\p{Cf}]/u', $name) !== 0
            || preg_match('/\A[A-Za-z0-9._:-]{1,128}\z/', $dto->idempotency_key) !== 1) {
            throw new CategoryCreationRejected('invalid_arguments');
        }
        $hash = hash('sha256', $dto->type."\0".$name);

        return $this->businesses->run(function () use ($dto, $userId, $parentId, $name, $hash): array {
            if ($this->businesses->lockFirst() === null) {
                throw new CategoryCreationRejected('category_write_unavailable');
            }

            $receipt = $this->idempotency->findCategoryReceipt($userId, $dto->idempotency_key);
            if ($receipt !== null) {
                if (! hash_equals($receipt['payload_hash'], $hash)) {
                    throw new CategoryCreationRejected('idempotency_conflict');
                }

                return $receipt['result'];
            }

            if (! $this->categories->lockEnabledRoot($parentId)) {
                throw new CategoryCreationRejected('category_parent_unavailable');
            }

            $existing = $this->categories->findChild($parentId, $name);
            if ($existing !== null && ! $existing['enabled']) {
                throw new CategoryCreationRejected('category_disabled');
            }

            $result = [
                'category_id' => $existing['id'] ?? $this->categories->insertChild($parentId, $name),
                'name' => $existing['name'] ?? $name,
                'type' => $dto->type,
            ];
            $this->idempotency->storeCategoryReceipt($userId, $dto->idempotency_key, $hash, $result);

            return $result;
        });
    }
}
