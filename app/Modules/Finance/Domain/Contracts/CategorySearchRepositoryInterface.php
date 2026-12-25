<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;

use App\Modules\Finance\Domain\Exceptions\CategoryResultLimit;

/**
 * @phpstan-type CategoryTreeItem array{id: int|string, name: string, enabled: bool, children: list<array{id: int|string, name: string, enabled: bool, children: array{}}>}
 */
interface CategorySearchRepositoryInterface
{
    /**
     * @param array{include_disabled?: bool|null} $filters
     * @return list<CategoryTreeItem>
     *
     * @throws CategoryResultLimit
     */
    public function listTree(array $filters): array;
}
