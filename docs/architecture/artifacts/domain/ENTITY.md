# ENTITY

## Quick Contract

- **Layer / location:** Domain / `app/Modules/{Module}/Domain/Entities/`.
- **Purpose:** Represent an object with domain identity and invariants.
- **Input / output:** Domain values / valid entity state and behavior.
- **Dependencies:** Domain entities and value objects only.
- **Allowed:** Enforce invariants and identity-related behavior.
- **Forbidden:** Eloquent, persistence, Laravel, Application, Infrastructure or transport dependencies.
- **Testing:** Verify identity and invariants.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
domain. `app/Modules/{Module}/Domain/Entities/`

## Naming Convention

- **File / class:** `{Entity}.php` / `{Entity}` (for example, `Expense.php` / `Expense`).
- **Namespace:** `App\Modules\{Module}\Domain\Entities`.
- **Identity and properties:** Use domain-language names; do not append `Model` to a Domain entity. Follow the general naming standard.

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
