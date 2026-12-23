# CONTROLLER

## Quick Contract

- **Layer / location:** Presentation / `app/Modules/{Module}/Presentation/Http/Controllers/`.
- **Purpose:** Adapt an HTTP endpoint to an Application use case.
- **Input:** Route/method data and a separate FormRequest.
- **Output:** HTTP response, normally through a Resource.
- **Dependencies:** Constructor-injected Actions; Request/route parameters are method data.
- **Required:** One Action per endpoint method. Use `$request->toDto()` for typed input and a Resource for structured HTTP representations when appropriate.
- **Forbidden:** Queries, persistence, transactions, business rules or multiple Actions in one endpoint method.
- **Special:** A resource Controller may expose multiple related endpoint methods.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Http/Controllers/`

## Naming Convention

- **File / class:** `{Resource}Controller.php` / `{Resource}Controller` (for example, `ExpenseController`).
- **Namespace:** `App\Modules\{Module}\Presentation\Http\Controllers`.
- **Endpoint methods:** Use conventional camelCase resource/action names (for example, `index`, `show`, `store`, `update`, `destroy`); each endpoint method invokes one Action.
- **Dependencies:** Name injected Action properties in camelCase; Request and Resource classes use their own documented suffix conventions.

## Rules
- Inject Actions through the constructor; method parameters are request/route data.
- Group related endpoints by resource; multiple methods allowed.
- Exactly one Action per endpoint method. The Request constructs the input DTO in `toDto()`; the Controller passes it to the Action.
- No queries, transactions or business rules.
- Map expected application failures to the public HTTP contract. Do not render unexpected exception messages, database errors, or bound values in responses or session flashes.
- The Finance web batch Controller passes the DTO returned by its Request to the same Action as MCP. The Request derives the trusted user ID from the authenticated user. Never accept user IDs or `FinanceOperation` as request input.

## Example
`ExpenseController.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Presentation\Http\Controllers;
use App\Modules\Finance\Presentation\Http\Requests\CreateExpenseRequest;
use App\Modules\Finance\Presentation\Http\Resources\ExpenseResource;
use App\Modules\Finance\Application\Expenses\Actions\CreateExpenseAction;

final class ExpenseController {
    public function __construct(private readonly CreateExpenseAction $createAction) {}

    public function store(CreateExpenseRequest $request): ExpenseResource {
        return new ExpenseResource($this->createAction->execute($request->toDto()));
    }
    // index, show, update and destroy may each invoke their own Action.
}
```

## Testing
Test each HTTP endpoint and authorization.
