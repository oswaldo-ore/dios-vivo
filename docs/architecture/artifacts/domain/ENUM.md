# ENUM

## Quick Contract

- **Layer / location:** Domain / `app/Modules/{Module}/Domain/Enums/`.
- **Purpose:** Represent a stable finite set of domain values.
- **Input / output:** Backed scalar value / typed enum case.
- **Allowed:** Backed enums for stable domain values.
- **Forbidden:** Transport or persistence behavior in the enum.
- **Special:** Preserve existing persisted values and serialization compatibility.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
domain. `app/Modules/{Module}/Domain/Enums/`

## Naming Convention

- **File / enum:** `{Concept}.php` / `{Concept}` (for example, `TransactionType.php` / `TransactionType`).
- **Namespace:** `App\Modules\{Module}\Domain\Enums`.
- **Cases:** PascalCase case names; backed values preserve established persisted/serialized strings exactly.

## Rules
- Use backed enums for stable finite domain values.
- Reuse an existing enum for the same concept. Preserve existing persisted and serialized values exactly.
- Use `label()` for an established display label when callers need it. Keep transport formatting and persistence mapping outside the enum.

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
