# CONTROLLER

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Http/Controllers/`

## Rules
- Inject Actions through the constructor; method parameters are request/route data.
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
    public function __construct(private readonly CreateExpenseAction $createAction) {}

    public function store(CreateExpenseRequest $request): ExpenseResource {
        $data = $request->validated();
        return new ExpenseResource($this->createAction->execute(CreateExpenseDTO::from([
            'actor_id' => (string) $request->user()->id,
            'account_id' => $data['account_id'],
            'amount' => (int) $data['amount'],
            'currency' => $data['currency'],
        ])));
    }
    // index, show, update and destroy may each invoke their own Action.
}
```

## Testing
Test each HTTP endpoint and authorization.
