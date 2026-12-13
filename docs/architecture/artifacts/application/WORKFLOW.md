# WORKFLOW

## Quick Contract

- **Layer / location:** Application / `app/Modules/{Module}/Application/Workflows/`.
- **Purpose:** Coordinate multiple meaningful use-case executions (including repeated execution for a batch).
- **Input / output:** Workflow-specific data / orchestration result.
- **Dependencies:** Application Actions and framework-free dispatch ports, injected by constructor.
- **Allowed:** Define ordering, partial-failure and retry semantics across operations.
- **Forbidden:** Replace a standalone Action, hide one use case in a forwarding wrapper, or call framework queue APIs directly.
- **Special:** Dispatch through a port; retain each use case's own Action boundary.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
application. `app/Modules/{Module}/Application/Workflows/`

## Naming Convention

- **File / class:** `{Purpose}Workflow.php` / `{Purpose}Workflow` (for example, `ImportExpensesWorkflow`).
- **Namespace:** `App\Modules\{Module}\Application\Workflows`.
- **Public entry point:** `execute()`; other methods and variables follow the general naming standard.
- **Collaborators:** Refer to Actions by their declared class names; do not invent alternate use-case suffixes.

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
