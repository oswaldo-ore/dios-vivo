# ACTION

## Quick Contract

- **Layer / location:** Application / `app/Modules/{Module}/Application/{Context}/Actions/`.
- **Purpose:** Execute one complete application use case.
- **Input / output:** Feature DTO / use-case result.
- **Dependencies:** Constructor-injected Domain repository contracts and framework-free Application ports.
- **Required method:** One public `execute()`.
- **Allowed:** Use-case decisions, ordering, authorization invocation, transaction boundary, focused private methods, persistence through ports.
- **Forbidden:** Model, Eloquent, DB facade, raw SQL, transport types, generic CRUD wrappers, or moving the complete use case into a Service.
- **Consumers:** Presentation adapters (HTTP, MCP, Jobs) invoke the same Action through channel-neutral DTOs.
- **Special:** Finance write Actions select their own operation and preserve shared-ledger, trusted-actor, idempotency and same-connection rules; see full specification and dependency standards.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
application. `app/Modules/{Module}/Application/{Context}/Actions/`

## Naming Convention

- **File / class:** `{Feature}Action.php` / `{Feature}Action`.
- **Public method:** Exactly `execute()`; keep helper methods private.
- **Namespace:** `App\\Modules\\{Module}\\Application\\{Context}\\Actions`.
- **Variables and parameters:** camelCase; follow the general naming standard.

## Rules
- One Action file per feature; one public execute method.
- An Action is the application entry point for one complete use case: it owns the use-case steps, their ordering, decisions, and transaction scope, and returns the use-case result. Use a transaction port where needed; do not move the use case into a helper Service or repository.
- Inject repository contracts through the constructor; NEVER query Model, Eloquent, DB facade or raw SQL.
- Repositories perform persistence; an Action decides when and why to call them. A thin Action that validates/adapts a read and calls one repository port is legitimate when that is the complete use case.
- Use domain invariants, trusted actor authorization and transaction ports.
- Prefer focused private methods for decomposition. Extract a collaborator only for a distinct capability with a clear boundary; sharing helper implementation or invariant/shape methods is acceptable, but a helper must not become another use-case entry point or own the whole flow. Avoid generic CRUD Actions.
- Enforce persistent idempotency for retryable writes; example omits its implementation and is not production-ready.
- Keep Finance write Actions channel-independent. The existing `RegisterIncomeAction` takes `RegisterIncomeDTO`, whose `FinancialActor` is trusted identity, not authorization. The Action selects its `FinanceOperation` internally; adapters never choose an operation enum. Preserve existing shared-ledger behavior and policy.
- The Action decides write ordering and owns the complete transaction. All participating write ports must use that transaction's connection. `BusinessRepositoryInterface::run()` opens the shared ledger transaction and `lockFirst()` locks the single active business row inside it; category locking is separate persistence work. `BookRepositoryInterface` writes the ledger movement in `books`; the separate `IdempotencyRepositoryInterface` handles receipts.
- `Search{PluralResource}Action` receives the validated search DTO and passes its criteria to repository contracts. Keep use-case decisions, such as the effective movement period, in the Action; criteria mapping belongs in the DTO and query composition in the repository.

## Review criteria
- Can the use-case ordering and decisions be understood from the Action?
- Is transaction scope explicit at the use-case boundary, with persistence mechanics left to Infrastructure?
- Does each collaborator provide a distinct capability, rather than forwarding the entire use case?
- Is a one-port Action the natural complete read use case, rather than an unnecessary wrapper around a sibling Service?

## Example
`CreateExpenseAction.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Application\Expenses\Actions;
use App\Modules\Finance\Application\Expenses\DTOs\CreateExpenseDTO;
use App\Modules\Finance\Application\Contracts\ExpenseAuthorizerInterface;
use App\Modules\Finance\Application\Contracts\IdGeneratorInterface;
use App\Modules\Finance\Application\Contracts\TransactionManagerInterface;
use App\Modules\Finance\Domain\Contracts\ExpenseRepositoryInterface;
use App\Modules\Finance\Domain\Entities\Expense;
use App\Modules\Finance\Domain\ValueObjects\Money;

final readonly class CreateExpenseAction {
    public function __construct(
        private ExpenseRepositoryInterface $expenses,
        private ExpenseAuthorizerInterface $authorizer,
        private IdGeneratorInterface $ids,
        private TransactionManagerInterface $transactions,
    ) {}
    public function execute(CreateExpenseDTO $dto): Expense {
        return $this->transactions->run(function () use ($dto): Expense {
            $this->authorizer->authorizeCreation($dto->actor_id, $dto->account_id);
            $expense = $this->buildExpense($dto);
            $this->expenses->save($expense);
            return $expense;
        });
    }
    private function buildExpense(CreateExpenseDTO $dto): Expense {
        return new Expense($this->ids->generate(), $dto->account_id,
            new Money($dto->amount, $dto->currency));
    }
}
```

## Finance channel-independent writes

The existing `RegisterIncomeAction` accepts `RegisterIncomeDTO` and returns the existing movement result. The Action owns ordering and chooses `FinanceOperation::RegisterIncome`; adapters pass the same typed DTO shape and never select the enum. See the actual MCP mapping in [Tool](../presentation/TOOL.md), plus illustrative possible HTTP and Job consumers in [Controller](../presentation/CONTROLLER.md) and [Job](../presentation/JOB.md). Those examples do not imply deployed routes or jobs. Preserve the existing shared ledger behavior; do not infer or introduce authorization policy from this example. See [dependency rules](../../DEPENDENCY_RULES.md) for layer boundaries.

Infrastructure alone maps neutral Finance operation values to the historical `mcp_idempotency_records.tool` representation (the concrete design uses `MySqlIdempotencyRepository`). Preserve historical key behavior and schema; the transport-specific column is not a core contract.

Moving the whole use case to a Service is prohibited:

```php
final readonly class RegisterAction {
    public function __construct(private RegistrationService $service) {}
    public function execute(RegisterDTO $dto): Result {
        return $this->service->execute($dto); // hides the Action's entire use case
    }
}
```

## Testing
Test success, denial, invariants, rollback and duplicate writes when applicable.
