# MAPPER

## Quick Contract

- **Layer / location:** Infrastructure / `app/Modules/{Module}/Infrastructure/Mappers/`.
- **Purpose:** Translate persistence representations to/from domain representations.
- **Input / output:** Existing persistence/domain object / mapped counterpart.
- **Dependencies:** Infrastructure Models and Domain types.
- **Allowed:** Explicit field/value mapping and validation failures for invalid persisted data.
- **Forbidden:** Database queries, silent data loss, business orchestration or transport logic.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Mappers/`

## Naming Convention

- **File / class:** `{Resource}Mapper.php` / `{Resource}Mapper` (for example, `ExpenseMapper`).
- **Namespace:** `App\Modules\{Module}\Infrastructure\Mappers`.
- **Mapping methods:** Use explicit directional names such as `toDomain()`; methods and properties follow the general naming standard.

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
