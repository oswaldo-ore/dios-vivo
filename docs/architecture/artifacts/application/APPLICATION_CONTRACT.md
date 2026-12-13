# APPLICATION CONTRACT

## Layer and location
application. `app/Modules/{Module}/Application/Contracts/`

## Rules
- Define technical ports needed by use cases.
- No framework types in ports.
- Repository-search framework behavior belongs in Infrastructure; Application ports stay framework-free and expose only use-case needs.
- An Application transaction port exposes the use-case boundary (for example, `run(Closure $operation): mixed`); its Infrastructure adapter manages the database transaction and any required technical locks. Actions own the steps inside the callback. Repositories own SQL and lock mechanics, not use-case transaction orchestration.

## Example
`TransactionManagerInterface.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Application\Contracts;
use Closure;

interface TransactionManagerInterface {
    public function run(Closure $operation): mixed;
}
```

The `BusinessLedgerTransactionInterface` contract preserves legacy selection by default: it runs with the first active business row, or null when none exists. With `requireSingleton: true`, it requires exactly one eligible row and reports the defined error otherwise. The MySQL adapter implements this contract using a database transaction and row lock; those are adapter mechanics, not port semantics.

## Testing
Verify adapter behavior.
