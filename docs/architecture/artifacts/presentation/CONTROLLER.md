# CONTROLLER

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Http/Controllers/`

## Rules
- Group related endpoints by resource; multiple methods allowed.
- Exactly one Action per endpoint method. Separate Request and Resource; map to DTO.
- No queries, transactions or business rules.

## Example
`ExpenseController.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Presentation\Http\Controllers;
use App\Modules\Finance\Presentation\Http\Requests\CreateExpenseRequest;
use App\Modules\Finance\Presentation\Http\Resources\ExpenseResource;
use App\Modules\Finance\Application\Expenses\Actions\CreateExpenseAction;
use App\Modules\Finance\Application\Expenses\DTOs\CreateExpenseDTO;

final class ExpenseController {
    public function store(CreateExpenseRequest $request, CreateExpenseAction $action): ExpenseResource {
        $data = $request->validated();
        return new ExpenseResource($action->execute(new CreateExpenseDTO(
            (string) $request->user()->id, $data['account_id'],
            (int) $data['amount'], $data['currency']
        )));
    }
    // index, show, update and destroy may each invoke their own Action.
}
```

## Testing
Test each HTTP endpoint and authorization.
