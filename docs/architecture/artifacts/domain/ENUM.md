# ENUM

## Layer and location
domain. `app/Modules/{Module}/Domain/Enums/`

## Rules
- Use backed enums for stable finite domain values.
- Preserve existing persisted values.

## Example
`TransactionType.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Domain\Enums;


enum TransactionType: string {
    case Income = 'income';
    case Expense = 'expense';
}
```

## Testing
Verify serialization and legacy compatibility.
