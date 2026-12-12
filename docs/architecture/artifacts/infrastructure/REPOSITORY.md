# REPOSITORY

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Repositories/`

## Rules
- Own Eloquent queries and writes; implement contracts.
- Scope user-facing queries by authorized ownership; unscoped example is internal only.
- No business authorization decisions; avoid N+1 and unbounded lists.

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
