# APPLICATION SERVICE

## Layer and location
application. `app/Modules/{Module}/Application/Services/`

## Rules
- Use only for cohesive reusable application collaboration.
- Example assumes already validated same-currency inputs; do not sum mixed currencies.
- No direct persistence or transport.

## Example
`ExpenseSummaryService.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Application\Services;
use App\Modules\Finance\Domain\Entities\Expense;

final class ExpenseSummaryService {
    public function totalMinorUnits(Expense ...$expenses): int {
        return array_sum(array_map(
            static fn (Expense $expense): int => $expense->amount->minorUnits,
            $expenses
        ));
    }
}
```

## Testing
Verify aggregation and input assumptions.
