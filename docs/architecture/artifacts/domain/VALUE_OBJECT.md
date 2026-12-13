# VALUE OBJECT

## Quick Contract

- **Layer / location:** Domain / `app/Modules/{Module}/Domain/ValueObjects/`.
- **Purpose:** Represent an immutable value with validated domain invariants.
- **Input / output:** Typed value data / immutable valid value.
- **Dependencies:** Domain concepts and framework-free PHP.
- **Allowed:** Constructor validation and value semantics.
- **Forbidden:** Identity-based mutable state, Eloquent, persistence, Laravel or transport dependencies.
- **Special:** Never use floating point for monetary persistence; the existing example is expense-specific.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
domain. `app/Modules/{Module}/Domain/ValueObjects/`

## Naming Convention

- **File / class:** `{ValueConcept}.php` / `{ValueConcept}` (for example, `Money.php` / `Money`).
- **Namespace:** `App\Modules\{Module}\Domain\ValueObjects`.
- **Properties:** Use value-language names and do not append `Model` or `DTO`; follow the general naming standard.

## Rules
- Immutable value with validated invariants; this example is expense-specific.
- Never use floating point for monetary persistence.

## Example
`Money.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Domain\ValueObjects;
use InvalidArgumentException;

final readonly class Money {
    public function __construct(public int $minorUnits, public string $currency) {
        if ($minorUnits <= 0 || !preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw new InvalidArgumentException('Invalid expense amount.');
        }
    }
}
```

## Testing
Verify valid and invalid values.
