# QUEUE DISPATCHER

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Queue/`

## Rules
- Implement a dispatcher port when called by Application.
- Dispatch after commit where needed; no business orchestration.

## Example
`LaravelExpenseDispatcher.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Queue;
use App\Modules\Finance\Presentation\Jobs\ImportExpenseJob;
use App\Modules\Finance\Application\Expenses\DTOs\CreateExpenseDTO;

final class LaravelExpenseDispatcher {
    public function dispatch(CreateExpenseDTO $dto): void {
        ImportExpenseJob::dispatch($dto)->afterCommit();
    }
}
```

## Testing
Test dispatch and rollback behavior.
