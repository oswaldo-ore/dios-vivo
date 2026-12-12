# JOB

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Jobs/`

## Rules
- Serialization exception: constructor receives payload only; Laravel resolves services in handle(). Never serialize repositories or service objects.
- One job per responsibility; delegate to Action.
- Coordinator belongs in Application/Workflows; dispatch through port.
- Reauthorize trusted actor on execution; define retry and persistent idempotency before enabling writes.

## Example
`ImportExpenseJob.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Presentation\Jobs;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Modules\Finance\Application\Expenses\Actions\CreateExpenseAction;
use App\Modules\Finance\Application\Expenses\DTOs\CreateExpenseDTO;

final class ImportExpenseJob implements ShouldQueue {
    use Queueable;
    public function __construct(public CreateExpenseDTO $dto) {}
    public function handle(CreateExpenseAction $action): void {
        $action->execute($this->dto);
    }
}
```

## Testing
Test dispatch, retry and duplicate delivery.
