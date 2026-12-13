# ADAPTER

## Quick Contract

- **Layer / location:** Infrastructure / `app/Modules/{Module}/Infrastructure/Adapters/`.
- **Purpose:** Implement Application technical ports using framework or external systems.
- **Dependencies:** Application port contracts and relevant infrastructure/framework APIs.
- **Injection:** Constructor injection; bind implementation in composition root.
- **Allowed:** Translate technical operations and errors at the infrastructure boundary.
- **Forbidden:** Business use-case orchestration, transport response shaping or leaking credentials/secrets.

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Adapters/`

## Rules
- Implement application ports using framework or external systems.
- Translate technical errors without leaking secrets.

## Example
`LaravelTransactionManager.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Adapters;
use App\Modules\Finance\Application\Contracts\TransactionManagerInterface;
use Closure;
use Illuminate\Support\Facades\DB;

final class LaravelTransactionManager implements TransactionManagerInterface {
    public function run(Closure $operation): mixed {
        return DB::transaction($operation);
    }
}
```

## Testing
Test rollback and commit.
