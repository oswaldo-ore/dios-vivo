# VALIDATION RULE

## Quick Contract

- **Layer / location:** Presentation / `app/Modules/{Module}/Presentation/Http/Rules/`.
- **Purpose:** Encapsulate reusable transport-level validation.
- **Input / output:** Attribute/value / validation pass or failure.
- **Dependencies:** Laravel validation contract and framework-free value checks.
- **Allowed:** Reusable input-shape/format rules.
- **Forbidden:** Replacing Domain invariant enforcement or introducing business authorization.
- **Special:** Prefer built-in validation rules when sufficient.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Http/Rules/`

## Naming Convention

- **File / class:** `{RuleName}Rule.php` / `{RuleName}Rule` (for example, `CurrencyCodeRule`).
- **Namespace:** `App\Modules\{Module}\Presentation\Http\Rules`.
- **Framework method:** Preserve `validate()` and the installed Laravel `ValidationRule` signature; parameter names follow the general naming standard.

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
