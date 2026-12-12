# TOOL

## Layer and location
presentation. `app/Mcp/Presentation/Tools/{Context}/`

## Rules
- Constructor injection required where SDK supports it; verify construction and parent initialization in D04. Document SDK-required exceptions.
- One Tool per capability; use SDK schema, validation and response APIs.
- Trusted identity only; call one Action, no queries or business rules.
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

## Testing
Test discovery, schema, identity, errors and execution.


## Gateway integration boundary (separately gated)

See the [Dios Vivo/Gateway integration plan](../../../plans/mcp-gateway/README.md) and [actor-authentication contract](../../../plans/mcp-gateway/CONTRACT.md).

For Gateway-originated tools/call requests, authentication middleware—not the Tool—must verify the signed actor assertion and resolve its externalSubject to the existing enabled Laravel User in request scope. The Tool reads that resolved user from the SDK request context and invokes its single Action. Never trust user_id/actor_id in tool arguments, never use the Gateway technical token owner as the financial actor, and never cache actor context across concurrent requests. Implement only after DV04 verifies MCP metadata transport against the installed SDK.
