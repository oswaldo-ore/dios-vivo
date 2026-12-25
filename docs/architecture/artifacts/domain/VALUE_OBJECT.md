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
- **Properties:** Use camelCase names that describe the value. Do not append `Model` or `DTO` to the class name.

## Rules
- Immutable value with validated invariants; this example is expense-specific.
- Create a Value Object when a concept has domain invariants or value semantics that must hold across use cases. Do not introduce one solely to name an input field or wrap a Laravel validation rule.
- Represent money with exact decimal strings or integer minor units where the range fits. Accept and emit decimal strings at boundaries that need to preserve precision, and reuse the domain conversion rather than implementing it in each adapter.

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
