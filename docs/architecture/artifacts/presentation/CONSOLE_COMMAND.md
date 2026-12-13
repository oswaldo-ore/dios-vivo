# CONSOLE COMMAND

## Quick Contract

- **Layer / location:** Presentation / `app/Modules/{Module}/Presentation/Console/Commands/`.
- **Purpose:** Adapt CLI input to one Application use case or Workflow.
- **Input / output:** Parsed CLI arguments/options / exit code and console output.
- **Dependencies:** Constructor-injected Action or Workflow; preserve required parent constructor.
- **Allowed:** Parse input, resolve/validate trusted actor and delegate.
- **Forbidden:** Business orchestration or direct persistence.

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Console/Commands/`

## Rules
- Parse input and delegate to one use case or workflow.
- Example intentionally fails closed until identity and input are wired.

## Example
`ImportExpensesCommand.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Presentation\Console\Commands;
use Illuminate\Console\Command;
use App\Modules\Finance\Application\Workflows\ImportExpensesWorkflow;

final class ImportExpensesCommand extends Command {
    protected $signature = 'expenses:import';
    public function __construct(private readonly ImportExpensesWorkflow $workflow) {
        parent::__construct();
    }
    public function handle(): int {
        // Resolve validated input and authorized actor before invoking workflow.
        return self::FAILURE;
    }
}
```

## Testing
Test exit codes and authorization.
