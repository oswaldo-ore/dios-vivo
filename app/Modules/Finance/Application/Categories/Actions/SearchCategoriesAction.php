<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Categories\Actions;

use App\Modules\Finance\Application\Categories\DTOs\CategorySearchDTO;
use App\Modules\Finance\Domain\Contracts\CategorySearchRepositoryInterface;

final readonly class SearchCategoriesAction
{
    public function __construct(private CategorySearchRepositoryInterface $categories) {}

    public function execute(CategorySearchDTO $input): array
    {
        return $this->categories->listTree($input->filters);
    }
}
