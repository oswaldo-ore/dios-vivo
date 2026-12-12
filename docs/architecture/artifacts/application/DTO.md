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


use App\Shared\DTOs\BaseDTO;

final readonly class CreateExpenseDTO extends BaseDTO {
    public function __construct(
        public string $actor_id,
        public string $account_id,
        public int $amount,
        public string $currency,
    ) {}
}
```

Use `CreateExpenseDTO::from($validatedData)` with trusted actor fields and explicitly normalized types. DTO properties are snake_case. See [BaseDTO](../shared/BASE_DTO.md).

## Testing
Test mapping and nontrivial normalization.
