# WORKFLOW

## Layer and location
application. `app/Modules/{Module}/Application/Workflows/`

## Rules
- Coordinate related operations; define partial failure and retry semantics.
- Use a dispatcher port for queued orchestration, not direct framework calls.

## Example
`ImportExpensesWorkflow.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Application\Workflows;
use App\Modules\Finance\Application\Expenses\Actions\CreateExpenseAction;
use App\Modules\Finance\Application\Expenses\DTOs\CreateExpenseDTO;

final readonly class ImportExpensesWorkflow {
    public function __construct(private CreateExpenseAction $create) {}
    public function execute(CreateExpenseDTO ...$items): void {
        foreach ($items as $item) {
            $this->create->execute($item);
        }
    }
}
```

## Testing
Verify ordering and failure behavior.
