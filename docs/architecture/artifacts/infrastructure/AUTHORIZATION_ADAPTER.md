# AUTHORIZATION ADAPTER

## Quick Contract

- **Layer / location:** Infrastructure / `app/Modules/{Module}/Infrastructure/Authorization/`.
- **Purpose:** Adapt trusted actor context to the existing business authorization mechanism.
- **Dependencies:** Injected authorization framework/API and Application authorization port.
- **Allowed:** Verify existing permissions and ownership for a trusted actor.
- **Forbidden:** Parse Gateway assertions, validate HMACs, trust raw external subjects, or bypass existing business policy.
- **Special:** Gateway authentication/context resolution occurs in MCP Presentation middleware; keep technical principal distinct from resolved human actor.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Authorization/`

## Naming Convention

- **File / class:** `{Technology}{Resource}Authorizer.php` / matching class (for example, `LaravelExpenseAuthorizer`).
- **Namespace:** `App\Modules\{Module}\Infrastructure\Authorization`.
- **Methods:** Use the authorization operation names defined by the Application port (for example, `authorizeCreation()`); parameters and properties follow the general naming standard.

## Rules
- Reuse existing business permissions; policy must verify trusted actor and ownership.
- Resolve authenticated principal consistently for HTTP, MCP and jobs; example ability must be implemented and audited.

## Example
`LaravelExpenseAuthorizer.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Authorization;
use App\Modules\Finance\Application\Contracts\ExpenseAuthorizerInterface;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class LaravelExpenseAuthorizer implements ExpenseAuthorizerInterface {
    public function __construct(private Gate $gate) {}
    public function authorizeCreation(string $actorId, string $accountId): void {
        $this->gate->authorize('create-expense-for-actor', [$actorId, $accountId]);
    }
}
```

## Testing
Test cross-user denial.


## Gateway actor authentication boundary

See the [Dios Vivo/Gateway integration plan](../../../plans/mcp-gateway/README.md) and [actor-authentication contract](../../../plans/mcp-gateway/CONTRACT.md).

The Gateway signed actor assertion is an authentication/context input, not a business permission. Verify it in the MCP HTTP authentication/context middleware, map the signed externalSubject to the existing enabled Laravel User, then pass that resolved actor to the normal business authorization adapter. The adapter must not parse Gateway metadata, validate HMACs, accept raw external subjects from Tools or bypass existing business policies. Keep the technical integration principal distinct from the resolved human actor.
