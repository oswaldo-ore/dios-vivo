# REPOSITORY CONTRACT

## Layer and location
domain. `app/Modules/{Module}/Domain/Contracts/`

## Rules
- Define domain persistence needs, not Eloquent query APIs.
- Group by aggregate or cohesive persistence responsibility.

## Example
`ExpenseRepositoryInterface.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;
use App\Modules\Finance\Domain\Entities\Expense;

interface ExpenseRepositoryInterface {
    public function save(Expense $expense): void;
    public function findById(string $id): ?Expense;
}
```

## Testing
Verify implementation contract.
