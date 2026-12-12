# CONSOLE COMMAND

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
