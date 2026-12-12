# ENTITY

## Layer and location
domain. `app/Modules/{Module}/Domain/Entities/`

## Rules
- Represent identity and domain invariants.
- Do not depend on Eloquent or transport.

## Example
`Expense.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Domain\Entities;
use App\Modules\Finance\Domain\ValueObjects\Money;

final readonly class Expense {
    public function __construct(
        public string $id,
        public string $accountId,
        public Money $amount,
    ) {}
}
```

## Testing
Verify identity and invariants.
