# VALIDATION RULE

## Quick Contract

- **Layer / location:** Owning Application context for DTO rules; Presentation for transport-only rules.
- **Purpose:** Encapsulate an input check that native Laravel rules do not express equivalently.
- **Input / output:** Attribute/value / validation pass or failure.
- **Dependencies:** Laravel validation contract and framework-free value checks.
- **Allowed:** Reusable input-shape/format rules.
- **Forbidden:** Replacing Domain invariant enforcement or introducing business authorization.
- **Special:** Prefer built-in validation rules when sufficient.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
Use `app/Modules/{Module}/Application/{Context}/Rules/` for a rule referenced by a DTO, or `Application/Rules/` when multiple contexts in the module share it. Use `Presentation/Http/Rules/` for an HTTP-specific rule. A DTO never imports a Presentation rule.

## Naming Convention

- **File / class:** `{RuleName}Rule.php` / `{RuleName}Rule` (for example, `CurrencyCodeRule`).
- **Namespace:** Match the owning layer and context.
- **Framework method:** Preserve `validate()` and the installed Laravel `ValidationRule` signature.

## Rules
- Follow the [DTO rule-selection strategy](../application/DTO.md#rules). Prefer a named Rule for a check that needs custom code; keep it focused and leave business policy in the Domain or Action.
- If a Rule checks a Domain value, delegate to its existing invariant rather than duplicating it. The consuming DTO owns custom input messages.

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
