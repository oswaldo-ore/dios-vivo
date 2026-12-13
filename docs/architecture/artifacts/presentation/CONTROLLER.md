# CONTROLLER

## Quick Contract

- **Layer / location:** Presentation / `app/Modules/{Module}/Presentation/Http/Controllers/`.
- **Purpose:** Adapt an HTTP endpoint to an Application use case.
- **Input:** Route/method data and a separate FormRequest.
- **Output:** HTTP response, normally through a Resource.
- **Dependencies:** Constructor-injected Actions; Request/route parameters are method data.
- **Required:** Exactly one Action per endpoint method; separate Request and Resource; map validated data to DTO.
- **Forbidden:** Queries, persistence, transactions, business rules or multiple Actions in one endpoint method.
- **Special:** A resource Controller may expose multiple related endpoint methods.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Http/Controllers/`

## Naming Convention

- **File / class:** `{Resource}Controller.php` / `{Resource}Controller` (for example, `ExpenseController`).
- **Namespace:** `App\Modules\{Module}\Presentation\Http\Controllers`.
- **Endpoint methods:** Use conventional resource/action names (for example, `index`, `show`, `store`, `update`, `destroy`); each endpoint method invokes one Action. Follow the general naming standard.
- **Dependencies:** Name injected Action properties in camelCase; Request and Resource classes use their own documented suffix conventions.

## Rules
- Inject Actions through the constructor; method parameters are request/route data.
- Group related endpoints by resource; multiple methods allowed.
- Exactly one Action per endpoint method. Separate Request and Resource; map to DTO.
- No queries, transactions or business rules.
- A possible Finance HTTP consumer can derive `FinancialActor` through an authenticated-principal mapper, map validated typed fields into `RegisterIncomeDTO`, and invoke the same `RegisterIncomeAction` used by MCP. This is illustrative only; it does not claim a deployed route or caller. Never accept actor ID or `FinanceOperation` from request input.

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

Possible HTTP consumer (illustrative only, not a deployed route); mapper resolves the authenticated principal to trusted identity, while the validated request mapper supplies only typed business fields:

```php
public function store(
    RegisterIncomeRequest $request,
    AuthenticatedPrincipalToFinancialActor $actors,
    RegisterIncomeAction $action,
): array {
    $actor = $actors->map($request->user());
    $data = $request->validatedTypedData();

    return $action->execute(new RegisterIncomeDTO(
        actor: $actor,
        idempotency_key: $data->idempotencyKey,
        date: $data->date,
        amount: $data->amount,
        description: $data->description,
        category_id: $data->categoryId,
    ));
}
```

This is the same Action/DTO as the existing [MCP adapter](TOOL.md); the example introduces no authorization rule or route.

## Testing
Test each HTTP endpoint and authorization.
