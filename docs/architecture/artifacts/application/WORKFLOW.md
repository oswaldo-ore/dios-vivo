# WORKFLOW

## Layer and location
application. `app/Modules/{Module}/Application/Workflows/`

## Rules
- Coordinate multiple use-case executions; repeated execution of the same Action (for example, a batch) qualifies. Define ordering, partial-failure, and retry semantics.
- A Workflow coordinates multiple meaningful Actions, such as a batch/import. It is not a replacement name for a standalone use case, nor a wrapper whose only purpose is to move one Action's complete flow elsewhere.
- Use a dispatcher port for queued orchestration, not direct framework calls.

## Review criteria
- Does the workflow coordinate distinct use-case operations and define their ordering/failure behavior?
- If it invokes one Action, is there a real orchestration concern (for example, iterating a batch) rather than a single-use-case forwarding wrapper?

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
