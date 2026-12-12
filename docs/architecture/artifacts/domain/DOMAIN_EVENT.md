# DOMAIN EVENT

## Layer and location
domain. `app/Modules/{Module}/Domain/Events/`

## Rules
- Represent a past domain fact.
- Dispatch externally only after successful commit when applicable.

## Example
`ExpenseCreated.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Domain\Events;


final readonly class ExpenseCreated {
    public function __construct(public string $expenseId) {}
}
```

## Testing
Verify event data and emission conditions.
