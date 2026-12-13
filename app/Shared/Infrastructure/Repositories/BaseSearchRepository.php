<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Repositories;

use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;
use LengthException;
use LogicException;
use ReflectionMethod;

abstract class BaseSearchRepository extends BaseRepository
{
    /** @return array<string, string> External filter names mapped to protected methods. */
    protected function filters(): array
    {
        return [];
    }

    /** @return array<string, string> External sort names mapped to protected methods. */
    abstract protected function sorts(): array;

    /** @return array<string, 'asc'|'desc'> */
    protected function defaultSort(): array
    {
        return [];
    }

    /** @return non-empty-array<string, 'asc'|'desc'> Registered keys that uniquely order the result. */
    abstract protected function stableSort(): array;

    /** @param array<string, mixed> $filters Registered criteria supplied by the caller. */
    protected function newSearchQuery(array $filters): Builder
    {
        return $this->newQuery();
    }

    protected function maxUnpaginatedResults(): int
    {
        return 500;
    }

    final protected function search(
        array $filters = [],
        array $sort = [],
        bool $paginate = true,
        int $page = 1,
        int $perPage = 20,
        ?Closure $scope = null,
    ): Collection|LengthAwarePaginator {
        $query = $this->prepareSearch($filters, $sort, $scope);
        if ($paginate) {
            return $query->paginate($perPage, page: $page);
        }

        $limit = $this->maxUnpaginatedResults();
        if ($limit < 1 || $limit === PHP_INT_MAX) {
            throw new LogicException('Invalid unpaginated search limit.');
        }

        $results = $query->limit($limit + 1)->get();
        if ($results->count() > $limit) {
            throw new LengthException('Unpaginated search result limit exceeded.');
        }

        return $results;
    }

    final protected function searchInChunks(
        array $filters = [],
        array $sort = [],
        int $chunkSize = 500,
        ?Closure $scope = null,
    ): LazyCollection {
        return $this->prepareSearch($filters, $sort, $scope)->lazy($chunkSize);
    }

    private function prepareSearch(array $filters, array $sort, ?Closure $scope): Builder
    {
        $registeredFilters = $this->filters();
        $registeredSorts = $this->sorts();
        $this->validateRegistration($registeredFilters);
        $this->validateRegistration($registeredSorts);

        $filters = array_intersect_key($filters, $registeredFilters);
        $query = $this->newSearchQuery($filters);
        $scope?->__invoke($query);
        foreach ($filters as $key => $value) {
            $method = $registeredFilters[$key];
            $query->where(function (Builder $group) use ($method, $value): void {
                $this->{$method}($group, $value);
            });
        }

        $defaults = $this->defaultSort();
        $stable = $this->stableSort();
        if ($stable === [] || array_diff_key($defaults + $stable, $registeredSorts) !== []) {
            throw new LogicException('Default and stable sort keys must be registered, with at least one stable key.');
        }

        $sort = array_intersect_key($sort, $registeredSorts);
        $query->reorder();
        foreach (($sort ?: $defaults) + $stable as $key => $direction) {
            if (!in_array($direction, ['asc', 'desc'], true)) {
                throw new LogicException('Search sort directions must be validated before use.');
            }

            $this->{$registeredSorts[$key]}($query, $direction);
        }

        return $query;
    }

    private function validateRegistration(array $registration): void
    {
        foreach ($registration as $method) {
            if (!is_string($method) || !method_exists($this, $method) || !is_callable([$this, $method])) {
                throw new LogicException('Search registrations must name callable protected methods.');
            }

            $reflection = new ReflectionMethod($this, $method);
            $declaringClass = $reflection->getDeclaringClass()->getName();
            if (!$reflection->isProtected() || $reflection->isStatic()
                || in_array($declaringClass, [self::class, BaseRepository::class], true)) {
                throw new LogicException('Search registrations must name protected instance methods on the specialized repository.');
            }
        }
    }
}
