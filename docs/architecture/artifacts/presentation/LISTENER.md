# LISTENER

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Listeners/`

## Rules
- One event-handling responsibility; delegate business work.
- Avoid duplicate side effects and handle after-commit delivery where needed.

## Example
`ExpenseCreatedListener.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Presentation\Listeners;
use App\Modules\Finance\Domain\Events\ExpenseCreated;

final class ExpenseCreatedListener {
    public function handle(ExpenseCreated $event): void {
        // Delegate to an approved follow-up Action when required.
    }
}
```

## Testing
Test event handling and duplicate delivery.
