# DOMAIN EVENT

## Quick Contract

- **Layer / location:** Domain / `app/Modules/{Module}/Domain/Events/`.
- **Purpose:** Represent a fact that has already occurred in the domain.
- **Input / output:** Immutable fact data / event instance.
- **Dependencies:** Domain values and framework-free types.
- **Allowed:** Carry the minimum data describing the past fact.
- **Forbidden:** Transport, persistence or infrastructure behavior.
- **Dispatch:** Publish externally only after successful commit when applicable.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
domain. `app/Modules/{Module}/Domain/Events/`

## Naming Convention

- **File / class:** `{PastTenseDomainFact}.php` / `{PastTenseDomainFact}` (for example, `ExpenseCreated.php` / `ExpenseCreated`).
- **Namespace:** `App\Modules\{Module}\Domain\Events`.
- **Properties:** Name event data in the domain language and use immutable typed data; follow the general naming standard.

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
