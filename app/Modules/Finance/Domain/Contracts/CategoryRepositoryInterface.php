<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;

interface CategoryRepositoryInterface
{
    public function lockCategory(int $categoryId): bool;

    public function lockEnabledRoot(int $categoryId): bool;

    /** @return array{id: string, name: string, enabled: bool}|null */
    public function findChild(int $parentId, string $name): ?array;

    public function insertChild(int $parentId, string $name): string;
}
