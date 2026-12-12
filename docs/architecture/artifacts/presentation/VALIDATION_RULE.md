# VALIDATION RULE

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Http/Rules/`

## Rules
- Reusable transport validation only; domain invariants still enforced.
- Prefer built-in rules when sufficient.

## Example
`CurrencyCodeRule.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Presentation\Http\Rules;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class CurrencyCodeRule implements ValidationRule {
    public function validate(string $attribute, mixed $value, Closure $fail): void {
        if (!is_string($value) || !preg_match('/^[A-Z]{3}$/D', $value)) {
            $fail('Invalid currency code.');
        }
    }
}
```

## Testing
Test malformed values.
