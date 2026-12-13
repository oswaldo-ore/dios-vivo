<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;

interface MovementSearchRepositoryInterface
{
    /**
     * @param array{category_id?: int|null, type?: string|null} $filters
     * @return array{items: list<array{id: int|string, date: string, type: string, category_id: int|string, description: string, amount: string}>, total: int}
     */
    public function listPage(
        string $dateStart,
        string $dateEnd,
        array $filters,
        int $page,
        int $perPage,
    ): array;
}
