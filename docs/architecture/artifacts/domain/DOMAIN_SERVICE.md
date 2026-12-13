# DOMAIN SERVICE

## Quick Contract

- **Layer / location:** Domain / `app/Modules/{Module}/Domain/Services/`.
- **Purpose:** Express a pure business capability that does not naturally belong to one entity.
- **Dependencies:** Domain concepts only.
- **Allowed:** Narrow domain calculations/rules spanning multiple concepts.
- **Forbidden:** Application, Infrastructure, Laravel, persistence, transport, repository calls, authorization orchestration or transaction handling.
- **Decision:** Prefer an Entity when the behavior naturally belongs there; do not move use-case sequencing into Domain.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
domain. `app/Modules/{Module}/Domain/Services/`

## Naming Convention

- **File / class:** `{DomainCapability}Service.php` / `{DomainCapability}Service` (for example, `ExpenseLimitService`).
- **Namespace:** `App\Modules\{Module}\Domain\Services`.
- **Methods:** Express the domain operation (for example, `allows()`); prefer entity behavior when it belongs there and follow the general naming standard.

## Rules
- Pure business collaboration that does not naturally belong to one entity.
- No infrastructure or orchestration.
- Keep it narrow and justified by a domain capability that spans concepts or does not belong to one entity. Do not move application use-case sequencing into the Domain.
- Depend only on Domain concepts; it must not depend on Application, Infrastructure, Laravel, persistence, or transport.

## Review criteria
- Is this a domain rule/capability rather than a use-case step or technical operation?
- Could the behavior belong naturally to an entity instead?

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

Do not put repository calls, authorization orchestration, or transaction handling in a Domain Service.

## Testing
Test business rule.
