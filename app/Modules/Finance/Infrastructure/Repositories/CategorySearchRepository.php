<?php

declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Repositories;

use App\Models\Category;
use App\Modules\Finance\Domain\Contracts\CategorySearchRepositoryInterface;
use App\Modules\Finance\Domain\Exceptions\CategoryResultLimit;
use App\Shared\Infrastructure\Repositories\BaseSearchRepository;
use Illuminate\Database\Eloquent\Builder;
use LengthException;

final class CategorySearchRepository extends BaseSearchRepository implements CategorySearchRepositoryInterface
{
    public function listTree(array $filters): array
    {
        // Bound the combined root/child set in one snapshot, before building the tree.
        try {
            $categories = $this->search($filters, paginate: false);
        } catch (LengthException) {
            throw new CategoryResultLimit;
        }

        $roots = [];
        $children = [];
        foreach ($categories as $category) {
            $item = [
                'id' => $category->getRawOriginal('id'),
                'name' => $category->name,
                'enabled' => (bool) $category->is_enabled,
                'children' => [],
            ];
            $parentId = $category->getRawOriginal('category_id');

            if ($parentId === null) {
                $roots[] = $item;
            } else {
                $children[$parentId][] = $item;
            }
        }

        foreach ($roots as $index => $root) {
            $roots[$index]['children'] = $children[$root['id']] ?? [];
        }

        return $roots;
    }

    protected function modelClass(): string
    {
        return Category::class;
    }

    protected function newSearchQuery(array $filters): Builder
    {
        $query = $this->newQuery()
            ->select(['categories.id', 'categories.category_id', 'categories.name', 'categories.is_enabled'])
            ->leftJoin('categories as root', 'root.id', '=', 'categories.category_id')
            ->where(static function (Builder $visible): void {
                $visible->whereNull('categories.category_id')
                    ->orWhere(static function (Builder $child): void {
                        $child->whereNotNull('root.id')
                            ->whereNull('root.category_id')
                            ->whereNull('root.deleted_at');
                    });
            });

        if (!array_key_exists('include_disabled', $filters)) {
            $this->requireEnabledCategories($query);
        }

        return $query;
    }

    protected function filters(): array
    {
        return ['include_disabled' => 'filterByIncludeDisabled'];
    }

    protected function sorts(): array
    {
        return ['id' => 'sortById'];
    }

    protected function stableSort(): array
    {
        return ['id' => 'asc'];
    }

    protected function maxUnpaginatedResults(): int
    {
        return CategoryResultLimit::MAX_ITEMS;
    }

    protected function filterByIncludeDisabled(Builder $query, mixed $value): void
    {
        if ($value !== true) {
            $this->requireEnabledCategories($query);
        }
    }

    protected function sortById(Builder $query, string $direction): void
    {
        $query->orderBy('categories.id', $direction);
    }

    private function requireEnabledCategories(Builder $query): void
    {
        $query->where('categories.is_enabled', true)
            ->where(static function (Builder $root): void {
                $root->whereNull('categories.category_id')->orWhere('root.is_enabled', true);
            });
    }
}
