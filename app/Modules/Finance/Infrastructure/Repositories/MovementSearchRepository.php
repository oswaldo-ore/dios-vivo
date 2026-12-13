<?php

declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Repositories;

use App\Models\Book;
use App\Models\Category;
use App\Modules\Finance\Domain\Contracts\MovementSearchRepositoryInterface;
use App\Modules\Finance\Domain\Exceptions\MovementResultLimit;
use App\Shared\Infrastructure\Repositories\BaseSearchRepository;
use Illuminate\Database\Eloquent\Builder;

final class MovementSearchRepository extends BaseSearchRepository implements MovementSearchRepositoryInterface
{
    public function listPage(
        string $dateStart,
        string $dateEnd,
        array $filters,
        int $page,
        int $perPage,
    ): array {
        $paginator = $this->search(
            filters: $filters,
            page: $page,
            perPage: $perPage,
            scope: static fn (Builder $query): Builder => $query->whereBetween('books.date', [$dateStart, $dateEnd]),
        );

        return [
            'items' => $paginator->getCollection()->map(static function (Book $book): array {
                if ($book->description === null) {
                    throw new MovementResultLimit;
                }

                return [
                    'id' => $book->getRawOriginal('id'),
                    'date' => $book->date,
                    'type' => $book->type,
                    'category_id' => $book->getRawOriginal('category_id'),
                    'description' => $book->description,
                    'amount' => (string) $book->amount,
                ];
            })->all(),
            'total' => $paginator->total(),
        ];
    }

    protected function modelClass(): string
    {
        return Book::class;
    }

    protected function newSearchQuery(array $filters): Builder
    {
        return $this->newQuery()
            ->select(['books.id', 'books.date', 'books.type', 'books.category_id'])
            ->selectRaw('CASE WHEN OCTET_LENGTH(books.description) <= 262144 THEN books.description END AS description')
            ->selectRaw("CAST(CASE WHEN books.type = 'ingreso' THEN books.haber ELSE books.debe END AS DECIMAL(20,2)) AS amount");
    }

    protected function filters(): array
    {
        return [
            'category_id' => 'filterByCategory',
            'type' => 'filterByType',
        ];
    }

    protected function sorts(): array
    {
        return ['date' => 'sortByDate', 'id' => 'sortById'];
    }

    protected function defaultSort(): array
    {
        return ['date' => 'desc'];
    }

    protected function stableSort(): array
    {
        return ['id' => 'desc'];
    }

    protected function filterByCategory(Builder $query, mixed $value): void
    {
        if ($value === null || $value === 0) {
            return;
        }

        $category = Category::query()->find($value, ['id', 'category_id']);
        if ($category === null) {
            $query->whereRaw('1 = 0');
        } elseif ($category->category_id === null) {
            $query->whereIn('books.category_id', Category::query()->select('id')->where('category_id', $value));
        } else {
            $query->where('books.category_id', $value);
        }
    }

    protected function filterByType(Builder $query, mixed $value): void
    {
        if ($value !== null) {
            $query->where('books.type', $value);
        }
    }

    protected function sortByDate(Builder $query, string $direction): void
    {
        $query->orderBy('books.date', $direction);
    }

    protected function sortById(Builder $query, string $direction): void
    {
        $query->orderBy('books.id', $direction);
    }
}
