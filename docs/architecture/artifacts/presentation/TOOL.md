# TOOL

## Quick Contract

- **Layer / location:** Presentation / `app/Mcp/Presentation/Tools/{Context}/`.
- **Purpose:** Adapt one MCP capability to one Application use case.
- **Input / output:** MCP schema/arguments and authenticated context / MCP response.
- **Dependencies:** Constructor-injected single Action, DTO and SDK protocol APIs.
- **Allowed:** Schema, transport validation, trusted actor mapping and response adaptation.
- **Forbidden:** Queries, business rules, direct persistence, caller-supplied actor identity or operation enum.
- **Consumers:** MCP client; same Action/DTO may be used by other transport adapters.
- **Special:** Respect SDK lifecycle/parent-constructor exceptions; Gateway actor assertion is verified by middleware before Tool dispatch.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
presentation. `app/Mcp/Presentation/Tools/{Context}/`

## Naming Convention

- **File / class:** `{Capability}Tool.php` / `{Capability}Tool` (for example, `CreateExpenseTool`).
- **Namespace:** `App\\Mcp\\Presentation\\Tools\\{Context}`.
- **SDK methods:** Preserve the installed SDK's exact lifecycle method names/signatures (for example, `schema()` and `handle()`); verify against the Composer-locked version.
- **Tool arguments/schema keys:** snake_case; never include caller-controlled actor identity or operation enum fields.

## Rules
- Constructor injection required where SDK supports it; verify construction and parent initialization in D04. Document SDK-required exceptions.
- One Tool per capability; use SDK schema, validation and response APIs.
- Trusted identity only; call one Action, no queries or business rules.
- For Finance, map authenticated context to neutral `FinancialActor`, then invoke the same Action and DTO contract available to possible HTTP and Job consumers. Do not accept actor ID or `FinanceOperation` as tool arguments. The Action selects the operation; preserve existing business policy.
- Illustrative SDK API must be verified against installed version; use structured response and persistent idempotency for production writes.

## Example
`CreateExpenseTool.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Mcp\Presentation\Tools\Expenses;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use App\Modules\Finance\Application\Expenses\Actions\CreateExpenseAction;
use App\Modules\Finance\Application\Expenses\DTOs\CreateExpenseDTO;

final class CreateExpenseTool extends Tool {
    public function __construct(private readonly CreateExpenseAction $action) {}
    public function schema(JsonSchema $schema): array {
        return ['account_id' => $schema->string()->required(),
            'amount' => $schema->integer()->required(),
            'currency' => $schema->string()->required()];
    }
    public function handle(Request $request): Response {
        $data = $request->validate([
            'account_id' => 'required|string', 'amount' => 'required|integer|min:1',
            'currency' => 'required|string|size:3',
        ]);
        $actor = $request->user();
        abort_unless($actor, 401);
        $expense = $this->action->execute(CreateExpenseDTO::from([
            'actor_id' => (string) $actor->id, 'account_id' => $data['account_id'],
            'amount' => (int) $data['amount'], 'currency' => $data['currency'],
        ]));
        return Response::text(json_encode(['id' => $expense->id], JSON_THROW_ON_ERROR));
    }
}
```

## Finance write adapter example

This excerpt reflects the existing MCP actor mapping and names. The validation result represents typed normalized values from the shared write-input mapper; caller arguments contain no actor or operation enum.

```php
$gatewayActor = $httpRequest->attributes->get(GatewayFinancialActor::class);
if (! $gatewayActor instanceof GatewayFinancialActor) {
    return Response::error('actor_required');
}

$arguments = MovementWriteInput::validate($request->all());
if ($arguments === null) {
    return Response::error('invalid_arguments');
}

return Response::structured($this->action->execute(
    new RegisterIncomeDTO(
        new FinancialActor($gatewayActor->gatewayActorId()),
        ...$arguments,
    ),
));
```

The same `RegisterIncomeAction` and `RegisterIncomeDTO` are used by possible HTTP/Job adapters (examples: [Controller](CONTROLLER.md), [Job](JOB.md)); those are illustrative consumers, not current production callers. Authentication/actor derivation is transport-specific, while business policy remains as currently defined.

## Testing
Test discovery, schema, identity, errors and execution.


## Gateway integration boundary

See the [Dios Vivo/Gateway integration plan](../../../plans/mcp-gateway/README.md) and [actor-authentication contract](../../../plans/mcp-gateway/CONTRACT.md).

For Gateway-originated `tools/call` requests, DV02 middleware verifies the signed actor assertion before SDK dispatch and resolves its `externalSubject` to an existing enabled Laravel User. The Tool obtains the verified actor from the current HTTP request and passes it explicitly through its DTO to its single Action. Tool arguments and the Gateway technical principal are not actor sources. Actor state must never persist across requests. DV04 verifies client compatibility after the five Tools are registered.
