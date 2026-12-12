# MAPPER

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Mappers/`

## Rules
- Translate persistence to domain without queries.
- Do not silently discard invalid data.

## Example
`ExpenseMapper.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Mappers;
use App\Modules\Finance\Domain\Entities\Expense;
use App\Modules\Finance\Domain\ValueObjects\Money;
use App\Modules\Finance\Infrastructure\Models\ExpenseModel;

final class ExpenseMapper {
    public static function toDomain(ExpenseModel $model): Expense {
        return new Expense((string) $model->id, (string) $model->account_id,
            new Money((int) $model->amount, $model->currency));
    }
}
```

## Testing
Verify round-trip mapping.
