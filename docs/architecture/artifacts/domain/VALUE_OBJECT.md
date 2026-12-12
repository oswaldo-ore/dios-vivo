# VALUE OBJECT

## Layer and location
domain. `app/Modules/{Module}/Domain/ValueObjects/`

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
