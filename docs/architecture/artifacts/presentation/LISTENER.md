# LISTENER

## Quick Contract

- **Layer / location:** Presentation / `app/Modules/{Module}/Presentation/Listeners/`.
- **Purpose:** Adapt one event delivery to a focused follow-up responsibility.
- **Input / output:** Event / delegated handling result.
- **Dependencies:** Event and constructor-injected collaborators where required.
- **Allowed:** One event-handling responsibility and delegation to approved follow-up use case.
- **Forbidden:** Business orchestration duplication or unguarded duplicate side effects.
- **Special:** Handle after-commit delivery where needed.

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
