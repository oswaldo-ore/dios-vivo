<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Models\Category;

trait SeedsCategories
{
    /** @return array{Category, Category} */
    protected function seedParentCategories(): array
    {
        // Legacy queries distinguish the income and expense roots by ID.
        return [
            Category::forceCreate(['id' => 1, 'name' => 'ingreso']),
            Category::forceCreate(['id' => 2, 'name' => 'egreso']),
        ];
    }
}
