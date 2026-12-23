<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Categories\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class CreateCategoryResultDTO extends BaseDTO
{
    public function __construct(
        public string $category_id,
        public string $name,
        public string $type,
    ) {}
}
