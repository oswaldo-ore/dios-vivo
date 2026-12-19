# REPOSITORY

## Quick Contract

- **Layer / location:** Infrastructure / `app/Modules/{Module}/Infrastructure/Repositories/`.
- **Purpose:** Implement persistence contracts and own query/write mechanics.
- **Dependencies:** Eloquent Models, Laravel persistence APIs, Domain repository contracts and framework-free Application ports.
- **Allowed:** SQL/query composition, writes, technical locks, connection/transaction mechanics and registered search filters/sorts.
- **Forbidden:** Use-case ordering, business authorization decisions, transport concerns, unsafe dynamic SQL/columns/method dispatch.
- **Consumers:** Application Actions call repository contracts; specialized search repositories extend Shared `BaseSearchRepository`.
- **Special:** Preserve same-connection transaction, Finance ledger/idempotency, stable sorting, pagination and result-cap rules in the full specification.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Repositories/`

## Naming Convention

- **File / class:** `{Resource}Repository.php` / `{Resource}Repository`; search implementations use `{Resource}SearchRepository`.
- **Namespace:** `App\Modules\{Module}\Infrastructure\Repositories`.
- **Special:** Technical-table SQL implementations use `MySql{Resource}Repository`; shared bases retain `BaseRepository` and `BaseSearchRepository`.
- **Methods:** Implement the declared contract names and follow the general naming standard. Registry methods use `filters()`, `sorts()`, `defaultSort()`, `stableSort()` and `newSearchQuery()` as defined in the detailed rules.
- **Rule:** Name implementations after the resource, never the ORM.

## Rules
- Own Eloquent queries and writes; implement contracts.
- Repositories own persistence mechanics (SQL/query composition, writes, and technical locking). They do not decide use-case ordering or authorization; the Action owns the use case and calls `run()` on a participating repository to wrap its steps in one transaction.
- Fixed-purpose model-backed repositories may extend `BaseRepository` to anchor their model query. Specialized repositories still own their distinct behavior; direct connection/query-builder access is appropriate for transaction/locking or technical-table operations where model semantics do not apply.
- Scope user-facing queries by authorized ownership; unscoped example is internal only.
- No business authorization decisions; avoid N+1 and unbounded lists.
- Keep Finance write persistence, search persistence, and receipt persistence behind separate ports/implementations. The business repository owns balance and ledger-row locking as database mechanics; category locking remains separate. Dios Vivo has one shared business: select or lock the first active row ordered by id and require it to exist for writes; do not add multi-business selection or ambiguity policy. IdempotencyRepository is the sole translation boundary from neutral `FinanceOperation` values to historical `mcp_idempotency_records.tool`; preserve historical keys/schema, and keep that column name out of core contracts. Every write port used by one Action transaction must use the same connection.
- `BaseRepository` anchors scoped Eloquent queries with `modelClass()` and `newQuery()`, and offers `run()` for a generic transaction on its connection. Repository SQL should use `connection()` so reads, locks and transactions share the same connection; override it only when a repository must deliberately use a different connection. Add common persistence operations only when they have actual callers with the same semantics. Keep specialized queries, including complex ones, with their persistence responsibility.
- Every `{Resource}SearchRepository` extends `BaseSearchRepository` in `app/Shared/Infrastructure/Repositories/`. `search()` takes filter and ordered sort maps, `paginate`, `page` and `perPage`, and returns an Eloquent `Collection` or a `LengthAwarePaginator` internally. Adapt results to framework-free port types before returning to Application.
- Customize `newSearchQuery(array $filters): Builder` for columns, eager loads, joins, grouping or aggregates. The hook receives only supplied registered filters. Use the optional `scope` closure for required use-case constraints separate from user filters, such as the resolved movement period. Keep ordering in the sort registry.
- `filters()` and `sorts()` map external keys to separate protected instance methods. Use `Illuminate\Database\Eloquent\Builder` for Eloquent, and `Illuminate\Database\Query\Builder` only for direct Query Builder operations. The base checks that registered methods exist and are callable; never dispatch user-supplied method names, column names, or SQL.
- The base ignores unregistered keys and invokes only supplied registered filters, including explicit null and empty values. Predicates are grouped and combined with AND; group OR alternatives explicitly in the filter method. Filters may interpret lists and compound values. Scope and visibility constraints still apply when no filters are supplied.
- Validate directions (`asc` or `desc`) and numeric pagination inputs before calling the repository. The base applies registered sorts in requested order; if none are recognized, it uses `defaultSort()`. It appends missing registered `stableSort()` keys in order. Together the stable keys must uniquely identify result rows or groups.
- Non-paginated `search()` fetches at most `maxUnpaginatedResults() + 1` rows (default limit: 500) and raises `LengthException` if the cap is exceeded. Translate it at the specialized boundary when the contract defines a result-limit error. `searchInChunks()` returns a `LazyCollection` with the same filter and sort semantics for large reads. It uses offset batches, so use it on stable data or against a consistent snapshot when concurrent changes could affect traversal.

Registry excerpt (`Builder` is Eloquent):
```php
protected function sorts(): array
{
    return ['date' => 'sortByDate', 'id' => 'sortById'];
}

protected function sortByDate(Builder $query, string $direction): void
{
    $query->orderBy('books.date', $direction);
}

protected function sortById(Builder $query, string $direction): void
{
    $query->orderBy('books.id', $direction);
}
```

Complete examples: [CategorySearchRepository](../../../../app/Modules/Finance/Infrastructure/Repositories/CategorySearchRepository.php) uses a bounded collection to assemble a tree. [MovementSearchRepository](../../../../app/Modules/Finance/Infrastructure/Repositories/MovementSearchRepository.php) pages by date and descending ID, preserving SQL projections and the effective period.

## Example
`ExpenseRepository.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Repositories;
use App\Modules\Finance\Domain\Contracts\ExpenseRepositoryInterface;
use App\Modules\Finance\Domain\Entities\Expense;
use App\Modules\Finance\Infrastructure\Models\ExpenseModel;
use App\Modules\Finance\Infrastructure\Mappers\ExpenseMapper;

final class ExpenseRepository implements ExpenseRepositoryInterface {
    public function save(Expense $expense): void {
        ExpenseModel::query()->create([
            'id' => $expense->id, 'account_id' => $expense->accountId,
            'amount' => $expense->amount->minorUnits,
            'currency' => $expense->amount->currency,
        ]);
    }
    public function findById(string $id): ?Expense {
        $model = ExpenseModel::query()->find($id);
        return $model ? ExpenseMapper::toDomain($model) : null;
    }
}
```

## Testing
Test isolated persistence, ownership filters and concurrency as needed.
See [search test coverage](../../TESTING_STRATEGY.md).

## Persistence and data naming clarification
Use snake_case for plural table names, columns, persisted Eloquent attributes, DTO fields, validated request fields and owned API resource keys. Use camelCase for methods and local variables; preserve external contracts and map explicitly. Use Eloquent ORM and Laravel Schema Builder for models, relationships, queries, transactions and migrations. Repositories own persistence; Actions and Controllers must not query models directly. Prefer Eloquent/query builder; raw SQL requires a documented technical reason and parameter binding. Never concatenate untrusted input into SQL.

```php
return ChannelAccount::query()->where('project_id', $projectId)->get();
```
Illustrative naming example, not authorization to add a table or feature.
