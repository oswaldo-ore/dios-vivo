<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;

interface CategoryRepositoryInterface
{
    public function lockCategory(int $categoryId): bool;
}
