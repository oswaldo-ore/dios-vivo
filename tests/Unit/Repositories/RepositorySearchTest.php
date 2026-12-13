<?php

declare(strict_types=1);

use App\Shared\Infrastructure\Repositories\BaseSearchRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\LazyCollection;

beforeEach(function (): void {
    $this->originalResolver = Model::getConnectionResolver();
    $pdo = new PDO('sqlite::memory:');
    $pdo->exec('PRAGMA query_only = ON');
    $connection = new class($pdo) extends SQLiteConnection
    {
        public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
        {
            return parent::select(<<<SQL
                WITH search_items(id, label, active, group_id, parent_id, rank) AS (
                    VALUES (1, 'alpha', 1, 1, NULL, 10), (2, 'beta', 0, 1, 1, 10),
                        (3, 'alpine', 1, 2, 1, 7), (4, 'gamma', 1, 2, NULL, 10),
                        (5, '', 1, 2, NULL, 8)
                ), search_groups(id, name) AS (VALUES (1, 'One'), (2, 'Two'))
                $query
                SQL, $bindings, $useReadPdo, $fetchUsing);
        }
    };
    $resolver = new ConnectionResolver(['synthetic' => $connection]);
    $resolver->setDefaultConnection('synthetic');
    Model::setConnectionResolver($resolver);
    $this->search = new FixtureSearchRepository;
});

afterEach(function (): void {
    if ($this->originalResolver === null) {
        Model::unsetConnectionResolver();
    } else {
        Model::setConnectionResolver($this->originalResolver);
    }
});

it('queries Eloquent models and ignores unregistered criteria and sorts', function (): void {
    $page = $this->search->read();
    $unknown = $this->search->read(['read' => 'anything'], ['label; desc' => 'arbitrary']);

    expect($page)->toBeInstanceOf(LengthAwarePaginator::class)
        ->and($page->getCollection()->first())->toBeInstanceOf(SearchFixtureModel::class)
        ->and($page->getCollection()->modelKeys())->toBe([1, 2, 4, 5, 3])
        ->and($unknown->getCollection()->modelKeys())->toBe([1, 2, 4, 5, 3]);
});

it('keeps absent, null, empty and false filters distinct', function (): void {
    $keys = fn (array $filters): array => $this->search->read($filters)->getCollection()->modelKeys();

    expect($keys([]))->toBe([1, 2, 4, 5, 3])
        ->and($keys(['parent_id' => null]))->toBe([1, 4, 5])
        ->and($keys(['parent_id' => 1]))->toBe([2, 3])
        ->and($keys(['label' => '']))->toBe([5])
        ->and($keys(['active' => false]))->toBe([2]);
});

it('combines registered filters with AND and supports grouped OR, lists and ranges', function (): void {
    $keys = fn (array $filters): array => $this->search->read($filters)->getCollection()->modelKeys();

    expect($keys(['term' => 'al']))->toBe([1, 2, 3])
        ->and($keys(['term' => 'al', 'active' => false]))->toBe([2])
        ->and($keys(['group_ids' => [1, 2]]))->toBe([1, 2, 4, 5, 3])
        ->and($keys(['group_ids' => []]))->toBe([])
        ->and($keys(['rank_range' => ['from' => 7, 'to' => 8]]))->toBe([5, 3])
        ->and($keys(['group_ids' => [2], 'rank_range' => ['from' => 7, 'to' => 10], 'term' => 'al']))->toBe([3]);
});

it('orders by registered criteria in request order and breaks ties across pages', function (): void {
    $first = $this->search->read(sort: ['rank' => 'desc'], perPage: 2);
    $second = $this->search->read(sort: ['rank' => 'desc'], page: 2, perPage: 2);
    $multiple = $this->search->read(sort: ['active' => 'desc', 'id' => 'desc', 'unknown' => 'asc']);

    expect($first->getCollection()->modelKeys())->toBe([1, 2])
        ->and($second->getCollection()->modelKeys())->toBe([4, 5])
        ->and($second->total())->toBe(5)
        ->and($multiple->getCollection()->modelKeys())->toBe([5, 4, 3, 1, 2]);
});

it('bounds non-paginated collections and reuses the search order when chunking', function (): void {
    $results = $this->search->read(['active' => true], paginate: false);
    $chunks = $this->search->batches(['active' => true], ['rank' => 'asc']);

    expect($results)->toBeInstanceOf(Collection::class)
        ->and($results->modelKeys())->toBe([1, 4, 5, 3])
        ->and($chunks)->toBeInstanceOf(LazyCollection::class)
        ->and($chunks->pluck('id')->all())->toBe([3, 5, 1, 4])
        ->and(fn () => $this->search->read(paginate: false))->toThrow(LengthException::class);
});

it('preserves projections, joined aggregates and eager loading', function (): void {
    $repository = new class extends FixtureSearchRepository
    {
        protected function newSearchQuery(array $filters): Builder
        {
            return $this->newQuery()
                ->join('search_groups', 'search_groups.id', '=', 'search_items.group_id')
                ->select('search_items.group_id')
                ->selectRaw('COUNT(*) as item_count')
                ->groupBy('search_items.group_id')
                ->with('group:id,name');
        }

        protected function sorts(): array
        {
            return ['group_id' => 'sortByGroup'];
        }

        protected function defaultSort(): array
        {
            return ['group_id' => 'desc'];
        }

        protected function stableSort(): array
        {
            return ['group_id' => 'asc'];
        }

        protected function sortByGroup(Builder $query, string $direction): void
        {
            $query->orderBy('search_items.group_id', $direction);
        }
    };

    $page = $repository->read(perPage: 1);
    $item = $page->getCollection()->first();

    expect($page->total())->toBe(2)
        ->and($item->getAttributes())->toBe(['group_id' => 2, 'item_count' => 3])
        ->and($item->relationLoaded('group'))->toBeTrue()
        ->and($item->group->name)->toBe('Two');
});

it('rejects registrations that do not name a callable protected instance method', function (string $method): void {
    $repository = new class($method) extends FixtureSearchRepository
    {
        public function __construct(private readonly string $method) {}

        protected function filters(): array
        {
            return ['bad' => $this->method];
        }
    };

    expect(fn () => $repository->read())->toThrow(LogicException::class);
})->with(['notDeclared', 'read', 'newQuery']);

class FixtureSearchRepository extends BaseSearchRepository
{
    public function read(
        array $filters = [],
        array $sort = [],
        bool $paginate = true,
        int $page = 1,
        int $perPage = 20,
    ): Collection|LengthAwarePaginator {
        return $this->search($filters, $sort, $paginate, $page, $perPage);
    }

    public function batches(array $filters, array $sort): LazyCollection
    {
        return $this->searchInChunks($filters, $sort, 2);
    }

    protected function modelClass(): string
    {
        return SearchFixtureModel::class;
    }

    protected function filters(): array
    {
        return [
            'active' => 'filterByActive',
            'label' => 'filterByLabel',
            'parent_id' => 'filterByParent',
            'term' => 'filterByTerm',
            'group_ids' => 'filterByGroups',
            'rank_range' => 'filterByRankRange',
        ];
    }

    protected function sorts(): array
    {
        return ['rank' => 'sortByRank', 'id' => 'sortById', 'active' => 'sortByActive'];
    }

    protected function defaultSort(): array
    {
        return ['rank' => 'desc'];
    }

    protected function stableSort(): array
    {
        return ['id' => 'asc'];
    }

    protected function maxUnpaginatedResults(): int
    {
        return 4;
    }

    protected function filterByActive(Builder $query, mixed $value): void
    {
        $query->where('active', $value);
    }

    protected function filterByLabel(Builder $query, mixed $value): void
    {
        $query->where('label', $value);
    }

    protected function filterByParent(Builder $query, mixed $value): void
    {
        $query->where('parent_id', $value);
    }

    protected function filterByTerm(Builder $query, mixed $value): void
    {
        $query->where(static function (Builder $alternative) use ($value): void {
            $alternative->where('label', 'like', "$value%")->orWhere('label', 'beta');
        });
    }

    protected function filterByGroups(Builder $query, mixed $value): void
    {
        $query->whereIn('group_id', $value);
    }

    protected function filterByRankRange(Builder $query, mixed $value): void
    {
        $query->whereBetween('rank', [$value['from'], $value['to']]);
    }

    protected function sortByRank(Builder $query, string $direction): void
    {
        $query->orderBy('rank', $direction);
    }

    protected function sortById(Builder $query, string $direction): void
    {
        $query->orderBy('id', $direction);
    }

    protected function sortByActive(Builder $query, string $direction): void
    {
        $query->orderBy('active', $direction);
    }
}

final class SearchFixtureModel extends Model
{
    protected $table = 'search_items';

    public function group(): BelongsTo
    {
        return $this->belongsTo(SearchFixtureGroup::class, 'group_id');
    }
}

final class SearchFixtureGroup extends Model
{
    protected $table = 'search_groups';
}
