# REPOSITORY CONTRACT

## Quick Contract

- **Layer / location:** Domain / `app/Modules/{Module}/Domain/Contracts/`.
- **Purpose:** Define persistence needs as framework-independent ports.
- **Input / output:** Domain entities and typed criteria/results.
- **Dependencies:** Domain types and framework-free PHP only.
- **Allowed:** Cohesive aggregate/resource persistence contracts and specialized search ports where appropriate.
- **Forbidden:** Eloquent, Application DTOs, Laravel, SQL/query-builder APIs or transport pagination types.
- **Implementation:** Infrastructure implements and composition roots bind the contracts.
- **Special:** A search port specific to an Application use case may instead live in `Application/Contracts/`.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
domain. `app/Modules/{Module}/Domain/Contracts/`

## Naming Convention

- **File / interface:** `{Resource}RepositoryInterface.php` / `{Resource}RepositoryInterface`; search contracts use `{Resource}SearchRepositoryInterface`.
- **Namespace:** `App\Modules\{Module}\Domain\Contracts`; a use-case-specific search port may use `...\Application\Contracts`.
- **Methods:** Use persistence-intent names and framework-free domain/criteria types; follow the general naming standard.
- **Rule:** New interfaces carry the `Interface` suffix; preserve established legacy/external names.

## Rules
- Define domain persistence needs, not Eloquent query APIs.
- Group by aggregate or cohesive persistence responsibility. Use `{Resource}RepositoryInterface` for general persistence and `{Resource}SearchRepositoryInterface` for specialized searches. Contracts use framework-free typed data, including criteria maps where appropriate; do not depend on Application DTOs, Eloquent, or transport pagination types.
- Place a search port in `Application/Contracts/` when it belongs specifically to an Application use case. Bind concrete implementations in a composition root.

## Example
`ExpenseRepositoryInterface.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;
use App\Modules\Finance\Domain\Entities\Expense;

interface ExpenseRepositoryInterface {
    public function save(Expense $expense): void;
    public function findById(string $id): ?Expense;
}
```

## Testing
Verify implementation contract.
