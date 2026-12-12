# SPECIFICATION

## Layer and location
domain. `app/Modules/{Module}/Domain/Specifications/`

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
