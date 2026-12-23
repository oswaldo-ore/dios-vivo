<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class MovementSearchResultDTO extends BaseDTO
{
    /** @param list<array{id: int|string, date: string, type: string, category_id: int|string, description: string, amount: string}> $items */
    public function __construct(
        public array $items,
        public int $page,
        public int $per_page,
        public int $total,
    ) {}
}
