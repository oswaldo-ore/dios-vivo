# DTO

## Layer and location
application. `app/Modules/{Module}/Application/{Context}/DTOs/`

## Rules
- One DTO per feature/use case; share only identical semantic contracts.
- Use readonly typed fields; inheritance only for genuine substitutable shared contracts (base cannot be final). Prefer composition.
- No Request, Model or transport dependency.

## Example
`CreateExpenseDTO.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Application\Expenses\DTOs;


final readonly class CreateExpenseDTO {
    public function __construct(
        public string $actorId,
        public string $accountId,
        public int $minorUnits,
        public string $currency,
    ) {}
}
```

## Testing
Test mapping and nontrivial normalization.
