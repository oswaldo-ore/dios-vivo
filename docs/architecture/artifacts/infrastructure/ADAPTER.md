# ADAPTER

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
