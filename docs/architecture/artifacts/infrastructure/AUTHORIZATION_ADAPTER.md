# AUTHORIZATION ADAPTER

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Authorization/`

## Rules
- Reuse existing business permissions; policy must verify trusted actor and ownership.
- Resolve authenticated principal consistently for HTTP, MCP and jobs; example ability must be implemented and audited.

## Example
`LaravelExpenseAuthorizer.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Authorization;
use App\Modules\Finance\Application\Contracts\ExpenseAuthorizerInterface;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class LaravelExpenseAuthorizer implements ExpenseAuthorizerInterface {
    public function __construct(private Gate $gate) {}
    public function authorizeCreation(string $actorId, string $accountId): void {
        $this->gate->authorize('create-expense-for-actor', [$actorId, $accountId]);
    }
}
```

## Testing
Test cross-user denial.
