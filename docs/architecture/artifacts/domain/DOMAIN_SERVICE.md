# DOMAIN SERVICE

## Layer and location
domain. `app/Modules/{Module}/Domain/Services/`

## Rules
- Pure business collaboration that does not naturally belong to one entity.
- No infrastructure or orchestration.

## Example
`ExpenseLimitService.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Domain\Services;
use App\Modules\Finance\Domain\ValueObjects\Money;

final class ExpenseLimitService {
    public function allows(Money $amount, Money $limit): bool {
        return $amount->currency === $limit->currency
            && $amount->minorUnits <= $limit->minorUnits;
    }
}
```

## Testing
Test business rule.
