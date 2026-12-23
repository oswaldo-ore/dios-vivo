# APPLICATION SERVICE

## Quick Contract

- **Layer / location:** Application / `app/Modules/{Module}/Application/{Context}/Services/` or module-level `Application/Services/` when shared across contexts.
- **Purpose:** Implement one narrow, justified application capability distinct from a use case.
- **Dependencies:** Domain concepts and framework-free Application ports.
- **Allowed:** Reusable capability composed by use cases; focused calculation or coordination helper.
- **Forbidden:** Eloquent, DB, transport, direct persistence, or owning/forwarding an entire use-case flow.
- **Ownership:** Action retains use-case sequence, decisions, transaction boundary and result.
- **Special:** Prefer focused private Action methods; reusability or line-count reduction alone does not justify extraction.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
application. Use `app/Modules/{Module}/Application/{Context}/Services/` for a service scoped to an existing application context, or `app/Modules/{Module}/Application/Services/` for a module-level service shared across contexts.

## Naming Convention

- **File / class:** `{Capability}Service.php` / `{Capability}Service` (for example, `ExpenseSummaryService`).
- **Namespace:** `App\Modules\{Module}\Application\{Context}\Services` or module-level `...\Application\Services` when shared across contexts.
- **Methods:** Use camelCase names that describe the capability; use `execute()` only if that is the service's established operation, not as a second Action entry point.

## Rules
- Use only for a narrow, justified application capability shared by or composed within use cases. Reusability or reducing a method's line count alone does not justify extraction.
- Keep the use-case sequence, decisions, transaction boundary, and result in the Action. A Service may implement a distinct capability but must not merely accept a use case and perform its entire flow; prefer private Action methods for local decomposition.
- Remove the source of duplicated validation or transport parsing. A Service is not a substitute for an existing validator, a simpler wire contract, or a focused mapping.
- Follow Application dependency rules: depend on Domain and framework-free application ports, never Eloquent, DB, or transport. Infrastructure persistence belongs behind repository/application contracts.
- Example assumes already validated same-currency inputs; do not sum mixed currencies.
- No direct persistence or transport.

## Review criteria
- Does this class own one clearly named capability rather than duplicate or conceal an Action?
- Would a focused private method keep local logic clearer without creating a new abstraction?
- Are dependencies permitted for Application, and is persistence still performed by Infrastructure?

## Example
`ExpenseSummaryService.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Application\Services;
use App\Modules\Finance\Domain\Entities\Expense;

final class ExpenseSummaryService {
    public function totalMinorUnits(Expense ...$expenses): int {
        return array_sum(array_map(
            static fn (Expense $expense): int => $expense->amount->minorUnits,
            $expenses
        ));
    }
}
```

Incorrect: a Service that is only a second entry point for the same use case:

```php
final readonly class RegistrationService {
    public function __construct(private RegistrationRepositoryInterface $registrations) {}
    public function execute(RegisterDTO $dto): Result {
        // authorization, transaction, decisions and every use-case step moved here
    }
}
```

## Testing
Verify aggregation and input assumptions.
