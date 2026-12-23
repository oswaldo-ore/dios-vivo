# TOOL

## Quick Contract

- **Layer / location:** Presentation / `app/Mcp/Presentation/Tools/{Context}/`.
- **Purpose:** Adapt one MCP capability to one Application use case.
- **Input / output:** MCP schema/arguments and authenticated context / MCP response.
- **Dependencies:** Constructor-injected single Action, DTO and SDK protocol APIs.
- **Allowed:** Schema, transport validation, trusted actor mapping and response adaptation.
- **Forbidden:** Queries, business rules, direct persistence, caller-supplied actor identity or operation enum.
- **Consumers:** MCP client; same Action/DTO may be used by other transport adapters.
- **Special:** Respect SDK lifecycle/parent-constructor exceptions; MCP middleware authenticates both credentials before Tool dispatch.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
presentation. `app/Mcp/Presentation/Tools/{Context}/`

## Naming Convention

- **File / class:** `{Capability}Tool.php` / `{Capability}Tool` (for example, `CreateExpenseTool`).
- **Namespace:** `App\Mcp\Presentation\Tools\{Context}`.
- **SDK methods:** Preserve the installed SDK's exact lifecycle method names/signatures (for example, `schema()` and `handle()`); verify against the Composer-locked version.
- **Tool arguments/schema keys:** snake_case; never include caller-controlled actor identity or operation enum fields.

## Rules
- Constructor injection required where SDK supports it; verify construction and parent initialization in D04. Document SDK-required exceptions.
- One Tool per capability. Retain the SDK schema, protocol checks and response APIs; use the input DTO's `from()` for unvalidated arguments under [BaseDTO](../shared/BASE_DTO.md), rather than duplicating semantic rules in the Tool.
- Preserve protocol distinctions that PHP arrays erase, such as JSON objects versus lists. The protocol check does not replace validation by the [input DTO](../application/DTO.md#rules).
- Trusted identity only; call one Action, no queries or business rules.
- For Finance, derive the user ID string from the verified request context, then invoke the shared Action and DTO contract. Do not accept user IDs or `FinanceOperation` as tool arguments. The Action selects the operation and applies business policy.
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
        $actor = $request->user();
        abort_unless($actor, 401);
        $expense = $this->action->execute(CreateExpenseDTO::from([
            'user_id' => (string) $actor->id,
            ...array_intersect_key($request->all(), array_flip(['account_id', 'amount', 'currency'])),
        ]));
        return Response::text(json_encode(['id' => $expense->id], JSON_THROW_ON_ERROR));
    }
}
```

## Finance write adapter example

The protocol decoder preserves JSON object/list distinctions. Caller arguments contain no actor or operation enum. The DTO validates and maps the shared input.

```php
$gatewayActor = $httpRequest->attributes->get(GatewayFinancialActor::class);
if (! $gatewayActor instanceof GatewayFinancialActor) {
    return Response::error('actor_required');
}

$arguments = MovementWriteInput::decodeArguments($request->all(), $httpRequest->getContent());
if ($arguments === null || array_diff_key($arguments, ['idempotency_key' => true, 'movements' => true]) !== []) {
    return Response::error('invalid_arguments');
}

try {
    $input = RegisterMovementBatchDTO::from(['user_id' => $gatewayActor->gatewayActorId()] + $arguments);
} catch (ValidationException) {
    return Response::error('invalid_arguments');
}

$result = $this->action->execute($input);
return Response::structured(['movement_ids' => $result->movement_ids, 'balance' => $result->balance]);
```

The web batch controller calls the same `RegisterMovementBatchAction` with the DTO built by `RegisterMovementBatchRequest::toDto()`. The Request maps the validated `movements` JSON collection and the authenticated session user's ID.

## Testing
Test discovery, schema, identity, errors and execution.


## Gateway integration boundary

See the [Dios Vivo/Gateway integration plan](../../../plans/mcp-gateway/README.md) and [actor-authentication contract](../../../plans/mcp-gateway/CONTRACT.md).

For Gateway-originated `tools/call` requests, MCP middleware validates the technical credential and resolves the delegated PAT through Sanctum to an existing enabled Laravel User. The Tool obtains the verified actor from the current HTTP request and passes it explicitly through its DTO to its single Action. Tool arguments and the Gateway technical principal are not actor sources. Actor state must never persist across requests.
