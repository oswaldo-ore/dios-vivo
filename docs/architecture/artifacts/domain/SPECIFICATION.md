# SPECIFICATION

## Quick Contract

- **Layer / location:** Domain / `app/Modules/{Module}/Domain/Specifications/`.
- **Purpose:** Encapsulate a reusable business predicate when reuse justifies it.
- **Input / output:** Domain value/entity / satisfaction result.
- **Dependencies:** Domain concepts only.
- **Allowed:** Deterministic business predicate evaluation.
- **Forbidden:** Database queries, persistence, framework or transport dependencies.
- **Special:** Do not introduce a Specification for a one-off predicate without a reuse need.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
domain. `app/Modules/{Module}/Domain/Specifications/`

## Naming Convention

- **File / class:** `{BusinessPredicate}.php` / `{BusinessPredicate}` (for example, `ExpenseWithinLimit.php` / `ExpenseWithinLimit`).
- **Namespace:** `App\Modules\{Module}\Domain\Specifications`.
- **Evaluation method:** Use `isSatisfiedBy()` for the predicate check; other methods follow the general naming standard.

## Rules
- Encapsulate reusable business predicate only when needed.
- No queries.

## Example
`ExpenseWithinLimit.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Domain\Specifications;
use App\Modules\Finance\Domain\ValueObjects\Money;

final readonly class ExpenseWithinLimit {
    public function __construct(private Money $limit) {}
    public function isSatisfiedBy(Money $amount): bool {
        return $amount->currency === $this->limit->currency
            && $amount->minorUnits <= $this->limit->minorUnits;
    }
}
```

## Testing
Test boundary cases.
