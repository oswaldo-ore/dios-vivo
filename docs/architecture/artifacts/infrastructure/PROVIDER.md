# PROVIDER

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Providers/`

## Rules
- Register dependencies explicitly using Laravel container.
- Register provider through supported Laravel mechanism; no business execution.

## Example
`FinanceServiceProvider.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Providers;
use Illuminate\Support\ServiceProvider;
use App\Modules\Finance\Domain\Contracts\ExpenseRepositoryInterface;
use App\Modules\Finance\Infrastructure\Repositories\ExpenseRepository;
use App\Modules\Finance\Application\Contracts\TransactionManagerInterface;
use App\Modules\Finance\Infrastructure\Adapters\LaravelTransactionManager;

final class FinanceServiceProvider extends ServiceProvider {
    public function register(): void {
        $this->app->bind(ExpenseRepositoryInterface::class, ExpenseRepository::class);
        $this->app->bind(TransactionManagerInterface::class, LaravelTransactionManager::class);
    }
}
```

## Testing
Verify bindings resolve.
